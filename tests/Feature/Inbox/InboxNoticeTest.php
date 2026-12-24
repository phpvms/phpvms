<?php

declare(strict_types=1);

use App\Cron\Hourly\RemoveExpiredBids;
use App\Enums\PirepSource;
use App\Enums\PirepState;
use App\Events\CronHourly;
use App\Events\PirepFiled;
use App\Features\Bids\Actions\PlaceBid;
use App\Features\Bids\Actions\RemoveBid;
use App\Features\Inbox\Inbox;
use App\Features\Inbox\Livewire\InboxPage;
use App\Features\Inbox\Notifications\BidRemoved;
use App\Features\Inbox\Notifications\PirepAccepted;
use App\Features\Inbox\Notifications\PirepCommented;
use App\Features\Inbox\Notifications\PirepRejected;
use App\Filament\Resources\Bids\Pages\ListBids;
use App\Livewire\Filament\PirepCommentThread;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\User;
use App\Services\BidService;
use App\Services\PirepService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function (): void {
    tourSettingsBaseline();
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();
});

function pendingPirep(array $userAttrs = [], ?User $pilot = null): Pirep
{
    $pirep = createPirep($userAttrs, ['source' => PirepSource::MANUAL, 'state' => PirepState::PENDING]);

    if ($pilot instanceof User) {
        $pirep->user_id = $pilot->id;
    }

    $pirep->save();

    return $pirep;
}

/** @return list<string> the types in a pilot's inbox, oldest first */
function inboxTypes(User $pilot): array
{
    return Inbox::query($pilot)->oldest()->orderBy('type')->pluck('type')->all();
}

/** @return array{User, Flight, Bid} */
function plainBid(?User $pilot = null): array
{
    $pilot ??= User::factory()->create();
    $flight = Flight::factory()->create(['airline_id' => $pilot->airline_id]);

    return [$pilot, $flight, app(PlaceBid::class)->handle($flight, $pilot)];
}

function removeAsAdmin(Bid $bid): void
{
    Livewire::test(ListBids::class)->callAction(TestAction::make('remove')->table($bid));
}

it('gives no item for an auto-accepted PIREP, whoever or whatever submits it', function (): void {
    foreach ([null, 'pilot', 'admin'] as $actor) {
        $pirep = pendingPirep(['auto_accept_pireps' => true]);

        match ($actor) {
            'pilot' => $this->actingAs($pirep->user),
            'admin' => $this->actingAs(createAdminUser()),
            default => null,
        };

        app(PirepService::class)->submit($pirep);

        expect($pirep->refresh()->state)->toBe(PirepState::ACCEPTED)
            ->and(inboxTypes($pirep->user))->toBe([]);
        auth()->logout();
    }
});

it('tells the pilot when someone else decides a PIREP, not when they do it themselves', function (): void {
    $admin = createAdminUser();
    $pireps = app(PirepService::class);

    $pirep = pendingPirep();
    $this->actingAs($admin);
    $pireps->changeState($pirep, PirepState::ACCEPTED);
    $this->travel(1)->minutes();
    $pireps->changeState($pirep->refresh(), PirepState::REJECTED);
    expect(inboxTypes($pirep->user))->toBe([PirepAccepted::class, PirepRejected::class]);

    $own = pendingPirep(pilot: $admin);
    $pireps->changeState($own, PirepState::ACCEPTED);
    $pireps->changeState($own->refresh(), PirepState::REJECTED);

    expect(inboxTypes($admin))->toBe([]);
});

it('tells the pilot of an automatic rejection, even inside their own request', function (): void {
    $pirep = pendingPirep();
    Event::listen(PirepFiled::class, fn (PirepFiled $event) => $event->pirep->update(['state' => PirepState::REJECTED]));
    $this->actingAs($pirep->user);

    app(PirepService::class)->submit($pirep);

    expect(inboxTypes($pirep->user))->toBe([PirepRejected::class]);
});

it('delivers PIREP comments from the panel and the API in full, never the pilot own ones', function (): void {
    $admin = createAdminUser();
    $pirep = pendingPirep();
    $pilot = $pirep->user;
    $long = str_repeat('word ', 40)."<b>end</b>\nsecond line";

    $this->actingAs($admin);
    Livewire::test(PirepCommentThread::class, ['record' => $pirep])->set('newComment', $long)->call('addComment');
    // The API only takes a pilot's comment on their own PIREP, so it never makes an item
    app('auth')->forgetGuards();
    $this->withHeaders(['x-api-key' => $pilot->api_key])
        ->postJson('/api/pireps/'.$pirep->id.'/comments', ['comment' => 'My own'])->assertSuccessful();

    expect(inboxTypes($pilot))->toBe([PirepCommented::class]);

    app('auth')->forgetGuards();
    $this->actingAs($pilot);
    Livewire::test(InboxPage::class)
        ->assertSee(e($long), false)->assertDontSee('<b>end</b>', false)
        ->assertSeeHtml('whitespace-pre-line');

    PirepComment::query()->where('comment', $long)->delete();
    Livewire::test(InboxPage::class)->assertDontSee('second line')->assertSee('no longer available');
});

it('tells the pilot when an admin removes their bid, and links only to what they can open', function (): void {
    $admin = createAdminUser();
    [$pilot, $flight, $bid] = plainBid();
    [$gonePilot, $goneFlight, $goneBid] = plainBid();
    $goneFlight->delete();
    [, , $adminBid] = plainBid($admin);
    ['user' => $tourPilot, 'flights' => $legs, 'aircraft' => $aircraft] = makeTour(3);
    app(PlaceBid::class)->handle($legs[0], $tourPilot, $aircraft);
    $this->actingAs($admin);

    removeAsAdmin($bid);
    removeAsAdmin($goneBid);
    removeAsAdmin($adminBid);
    removeAsAdmin(Bid::query()->where('user_id', $tourPilot->id)->where('flight_id', $legs[1]->id)->sole());

    expect(inboxTypes($pilot))->toBe([BidRemoved::class])
        ->and(inboxTypes($gonePilot))->toBe([BidRemoved::class])
        ->and(inboxTypes($tourPilot))->toBe([BidRemoved::class])
        ->and(inboxTypes($admin))->toBe([]);

    $opens = fn (User $who) => $this->actingAs($who)->get(route('frontend.inbox.open', Inbox::query($who)->sole()->id));
    $opens($pilot)->assertRedirect(route('frontend.flights.show', $flight->id));
    $opens($gonePilot)->assertRedirect(route('frontend.flights.bids'));
    $opens($tourPilot)->assertRedirect(route('frontend.flights.bids'));

    $this->actingAs($pilot);
    Livewire::test(InboxPage::class)->assertSee($flight->ident)->assertSee($flight->dpt_airport_id.' - '.$flight->arr_airport_id);
});

it('says nothing when a bid goes any other way', function (): void {
    [$pilot, $flight] = plainBid();
    app(RemoveBid::class)->handle($pilot, $flight->id);

    [$filer, $filed] = plainBid();
    app(BidService::class)->removeBidForPirep(Pirep::factory()->create(['user_id' => $filer->id, 'flight_id' => $filed->id]));

    [$late] = plainBid();
    updateSetting('bids.expire_time', 1);
    $this->travel(2)->hours();
    app(RemoveExpiredBids::class)->handle(new CronHourly());

    expect(Bid::query()->count())->toBe(0)
        ->and(Inbox::query()->count())->toBe(0);
});

it('writes nothing before the commit and never fails the action it reports', function (): void {
    $this->actingAs(createAdminUser());
    $pirep = pendingPirep();

    DB::transaction(function () use ($pirep): void {
        app(PirepService::class)->changeState($pirep, PirepState::ACCEPTED);
        expect(Inbox::query()->count())->toBe(0);
    });
    expect(Inbox::query()->count())->toBe(1);

    Event::listen(NotificationSending::class, function (NotificationSending $event): void {
        throw_if(in_array($event->notification::class, Inbox::TYPES, true), RuntimeException::class, 'down');
    });
    [, , $bid] = plainBid();

    app(PirepService::class)->changeState($pirep->refresh(), PirepState::REJECTED);
    Livewire::test(PirepCommentThread::class, ['record' => $pirep])->set('newComment', 'Hi')->call('addComment');
    removeAsAdmin($bid);

    expect($pirep->refresh()->state)->toBe(PirepState::REJECTED)
        ->and(PirepComment::query()->count())->toBe(1)
        ->and(Bid::query()->count())->toBe(0)
        ->and(Inbox::query()->count())->toBe(1);
});
