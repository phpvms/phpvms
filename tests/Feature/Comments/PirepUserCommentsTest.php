<?php

declare(strict_types=1);

use App\Features\Comments\Actions\DeleteComment;
use App\Features\Comments\Actions\HideComment;
use App\Features\Comments\Actions\PostComment;
use App\Features\Comments\Actions\ReportComment;
use App\Features\Comments\Filament\Resources\PirepUserComments\Pages\ListPirepUserComments;
use App\Features\Comments\Notifications\CommentReported;
use App\Models\Permission;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

it('threads a reply to a reply under the top comment, and only on the same PIREP', function (): void {
    $pilot = User::factory()->create();
    $pirep = Pirep::factory()->create();
    $post = app(PostComment::class);

    $top = $post->handle($pilot, $pirep, ' Nice landing ');
    $reply = $post->handle($pilot, $pirep, 'Thanks', $top);
    $nested = $post->handle($pilot, $pirep, 'Agreed', $reply);

    expect($top->body)->toBe('Nice landing')
        ->and($reply->parent_id)->toBe($top->id)
        ->and($nested->parent_id)->toBe($top->id)
        ->and(fn () => $post->handle($pilot, Pirep::factory()->create(), 'Wrong thread', $top))->toThrow(ValidationException::class);
});

it('notifies moderators once per reporter, and not other pilots', function (): void {
    Notification::fake();
    $this->seed(RolesPermissionsSeeder::class);
    $permission = Permission::findOrCreate('edit:pirep-user-comment');
    $moderator = User::factory()->create();
    $moderator->assignRole(Role::findOrCreate('comment-moderator')->givePermissionTo($permission));

    $admin = createAdminUser();
    $pilot = User::factory()->create();
    $reporter = User::factory()->create();
    $comment = app(PostComment::class)->handle($pilot, Pirep::factory()->create(), 'Spam');

    app(ReportComment::class)->handle($reporter, $comment, 'spam');
    app(ReportComment::class)->handle($reporter, $comment, 'spam again');

    expect($comment->reports()->count())->toBe(1);
    Notification::assertSentToTimes($moderator, CommentReported::class, 1);
    Notification::assertSentToTimes($admin, CommentReported::class, 1);
    Notification::assertNothingSentTo($pilot);
    Notification::assertNothingSentTo($reporter);
});

it('lets the author or staff delete, only staff hide, and queues reported comments', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $admin = createAdminUser();
    $author = User::factory()->create();
    $other = User::factory()->create();
    $pirep = Pirep::factory()->create();
    $post = app(PostComment::class);
    $reported = $post->handle($author, $pirep, 'Reported');
    $quiet = $post->handle($author, $pirep, 'Quiet');
    app(ReportComment::class)->handle($other, $reported);

    expect(fn () => app(DeleteComment::class)->handle($other, $quiet))->toThrow(AuthorizationException::class)
        ->and(fn () => app(HideComment::class)->handle($author, $quiet))->toThrow(AuthorizationException::class);

    app(HideComment::class)->handle($admin, $reported);
    app(DeleteComment::class)->handle($author, $quiet);

    expect($reported->refresh()->hidden_by)->toBe($admin->id)
        ->and($quiet->refresh()->trashed())->toBeTrue();

    $this->actingAs($admin);
    Livewire::test(ListPirepUserComments::class)
        ->assertCanSeeTableRecords([$reported])
        ->assertCanNotSeeTableRecords([$quiet]);
});

it('renders two reported comments and searches them by pilot name', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $reporter = User::factory()->create();
    $amy = User::factory()->create(['name' => 'Amy Pond']);
    $rory = User::factory()->create(['name' => 'Rory Williams']);
    $post = app(PostComment::class);
    $first = $post->handle($amy, Pirep::factory()->create(), 'First');
    $second = $post->handle($rory, Pirep::factory()->create(), 'Second');
    app(ReportComment::class)->handle($reporter, $first);
    app(ReportComment::class)->handle($reporter, $second);

    Livewire::test(ListPirepUserComments::class)
        ->assertCanSeeTableRecords([$first, $second])
        ->searchTable('Amy')
        ->assertCanSeeTableRecords([$first])
        ->assertCanNotSeeTableRecords([$second]);
});
