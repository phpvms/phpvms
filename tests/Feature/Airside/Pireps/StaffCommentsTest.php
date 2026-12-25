<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Enums\PirepState;
use App\Features\Comments\Livewire\StaffThread;
use App\Features\Inbox\Inbox;
use App\Features\Inbox\Livewire\InboxPage;
use App\Features\Inbox\Notifications\PirepCommented;
use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\User;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();

    $this->pirep = Pirep::factory()->create(['user_id' => $this->pilot->id]);
    Permission::firstOrCreate(['name' => 'edit:pirep', 'guard_name' => 'web']);
    $this->staff = User::factory()->create(['name' => 'Sam Staffer']);
    $this->staff->givePermissionTo('edit:pirep');

    $this->url = route('frontend.pireps.show', $this->pirep->id);
});

it('lets the pilot and staff talk, and notifies the pilot of staff posts alone', function (): void {
    $this->actingAs($this->staff);
    Livewire::test(StaffThread::class, ['pirep' => $this->pirep])
        ->set('body', "  <b>Check</b> the fuel\nnext time  ")->call('post')
        ->assertHasNoErrors()->assertSet('body', '');

    $this->travel(1)->minutes();
    $this->actingAs($this->pilot);
    Livewire::test(StaffThread::class, ['pirep' => $this->pirep])
        ->assertSee("&lt;b&gt;Check&lt;/b&gt; the fuel\nnext time", false)
        ->set('body', 'Will do')->call('post')
        ->assertSee('Will do');

    $this->actingAs($this->staff);
    Livewire::test(StaffThread::class, ['pirep' => $this->pirep])->assertSeeInOrder(['next time', 'Will do']);

    expect(PirepComment::query()->oldest()->pluck('comment')->all())->toBe(["<b>Check</b> the fuel\nnext time", 'Will do'])
        ->and(Inbox::query($this->pilot)->count())->toBe(1);

    $this->actingAs($this->pilot)->get(route('frontend.inbox.open', Inbox::query($this->pilot)->sole()->id))
        ->assertRedirect($this->url.'#staff-comments');
});

function staffNote(Pirep $pirep, User $author, string $text): PirepComment
{
    return PirepComment::create(['pirep_id' => $pirep->id, 'user_id' => $author->id, 'comment' => $text]);
}

function editor(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo('edit:pirep');

    return $user;
}

it('tells each staff member who wrote there about the pilot reply, and no other staff', function (): void {
    [$second, $bystander, $revoked] = [editor(), editor(), editor()];
    staffNote($this->pirep, $this->staff, 'First');
    staffNote($this->pirep, $this->staff, 'Again');
    staffNote($this->pirep, $second, 'Me too');
    staffNote($this->pirep, $revoked, 'Before I left');
    $revoked->revokePermissionTo('edit:pirep');

    staffNote($this->pirep, $this->pilot, 'Thanks');

    expect(Inbox::query($this->staff)->count())->toBe(1)
        ->and(Inbox::query($second)->count())->toBe(1)
        ->and(Inbox::query($bystander)->count())->toBe(0)
        ->and(Inbox::query($revoked)->count())->toBe(0);
});

it('stays silent for a pilot note that no staff comment came before', function (): void {
    staffNote($this->pirep, $this->pilot, 'ACARS note');

    expect(Inbox::query()->count())->toBe(0);
});

it('keeps posting and telling the others when one recipient fails', function (): void {
    $second = editor();
    staffNote($this->pirep, $this->staff, 'First');
    staffNote($this->pirep, $second, 'Me too');
    Event::listen(NotificationSending::class, function (NotificationSending $event): void {
        throw_if($event->notifiable->is($this->staff), RuntimeException::class, 'down');
    });

    staffNote($this->pirep, $this->pilot, 'Thanks');

    expect(PirepComment::query()->count())->toBe(3)
        ->and(Inbox::query($second)->count())->toBe(1);
});

it('words the message for staff, and hides its text once they lose the permission', function (): void {
    staffNote($this->pirep, $this->staff, 'First');
    staffNote($this->pirep, $this->pilot, 'My private answer');
    $item = Inbox::query($this->staff)->where('type', PirepCommented::class)->sole();

    $this->actingAs($this->staff);
    Livewire::test(InboxPage::class)
        // The view bolds the name and the ident, so they are not one run of text
        ->assertSeeInOrder([$this->pilot->name_private, 'replied in the staff comments on', $this->pirep->ident])
        ->assertSee('My private answer');
    $this->get(route('frontend.inbox.open', $item->id))->assertRedirect($this->url.'#staff-comments');

    $this->staff->revokePermissionTo('edit:pirep');
    Livewire::test(InboxPage::class)
        ->assertDontSee('My private answer')
        ->assertDontSee('replied in the staff comments')
        ->assertSee('This comment is no longer available');
});

it('gives the pilot and staff both tabs, even with nothing in them', function (string $who): void {
    $this->actingAs($who === 'pilot' ? $this->pilot : $this->staff)->get($this->url)
        ->assertOk()
        ->assertSee('id="staff-comments"', false)
        ->assertSee('staff-thread', false)
        ->assertSee('Only the pilot and staff can see these.');
})->with(['pilot', 'staff']);

it('shows anyone else the public thread alone', function (bool $guest): void {
    $this->pirep->update(['state' => PirepState::ACCEPTED]);
    PirepComment::create(['pirep_id' => $this->pirep->id, 'user_id' => $this->staff->id, 'comment' => 'Private remark']);
    updateSetting('activity_feed.guests_can_read_comments', true);

    if (!$guest) {
        $this->actingAs(User::factory()->create());
    }

    $this->get($this->url)
        ->assertOk()
        ->assertDontSee('Private remark')
        ->assertDontSee('Staff comments')
        ->assertDontSee('staff-comments')
        ->assertDontSee('staff-thread');
})->with(['another pilot' => false, 'a guest' => true]);

it('checks who is calling on every action', function (bool $guest): void {
    $this->actingAs($this->pilot);
    $thread = Livewire::test(StaffThread::class, ['pirep' => $this->pirep])->set('body', 'Sneaky');

    $guest ? auth()->logout() : $this->actingAs(User::factory()->create());

    $thread->call('post')->assertForbidden();
    expect(PirepComment::query()->count())->toBe(0);
})->with(['another pilot' => false, 'a guest' => true]);

it('says who can read a public comment', function (bool $guestsCanRead, string $note): void {
    updateSetting('activity_feed.guests_can_read_comments', $guestsCanRead);

    $this->actingAs($this->pilot)->get($this->url)->assertOk()->assertSee($note);
})->with([
    'members only'   => [false, 'Comments are public. All logged-in users can see them.'],
    'guests as well' => [true, 'Comments are public. Anyone can see them.'],
]);
