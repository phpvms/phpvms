<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Features\Comments\Actions\DeleteComment;
use App\Features\Comments\Actions\HideComment;
use App\Features\Comments\Actions\PostComment;
use App\Features\Comments\Livewire\CommentThread;
use App\Features\Comments\Models\PirepUserComment;
use App\Models\Pirep;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

it('posts and replies on the PIREP page, and shows the throttle message', function (): void {
    $this->actingAs(User::factory()->create());
    $pirep = Pirep::factory()->create();

    $this->get(route('frontend.pireps.show', $pirep->id))->assertSeeHtml('wire:name="comments::comment-thread"');

    $thread = Livewire::test(CommentThread::class, ['pirep' => $pirep])
        ->set('body', 'Nice landing')->call('post')->assertHasNoErrors()->assertSee('Nice landing');

    $top = PirepUserComment::query()->sole();

    $thread->call('replyTo', $top->id)->set('reply', 'Thanks')->call('postReply')->assertSee('Thanks');

    expect(PirepUserComment::query()->where('parent_id', $top->id)->count())->toBe(1);

    foreach (range(3, PostComment::PER_MINUTE) as $i) {
        $thread->set('body', 'More '.$i)->call('post');
    }

    $thread->set('body', 'Too many')->call('post')->assertHasErrors('body')->assertSee('commenting too fast')
        ->call('replyTo', $top->id)->set('reply', 'Also too many')->call('postReply')->assertHasErrors('reply');
});

it('limits the menu actions to the author and staff', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    [$author, $other] = User::factory()->count(2)->create();
    $pirep = Pirep::factory()->create();
    $comment = app(PostComment::class)->handle($author, $pirep, 'Rude words');

    $this->actingAs($other);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->call('delete', $comment->id)->assertForbidden();
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->call('hide', $comment->id)->assertForbidden();
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->call('report', $comment->id);

    $this->actingAs($author);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->call('report', $comment->id)->assertForbidden();

    app(HideComment::class)->handle(createAdminUser(), $comment);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->assertSee('Hidden by staff');
    $this->actingAs($other);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->assertDontSee('Rude words');

    $this->actingAs(createAdminUser());
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->assertSee('Rude words')
        ->call('unhide', $comment->id)->call('delete', $comment->id)->assertDontSee('Rude words');

    expect($comment->reports()->count())->toBe(1)
        ->and($comment->refresh()->trashed())->toBeTrue();
});

it('lets guests read only while the setting is on, and never post', function (): void {
    $pirep = Pirep::factory()->create();
    app(PostComment::class)->handle(User::factory()->create(), $pirep, 'For members');

    Livewire::test(CommentThread::class, ['pirep' => $pirep])->assertDontSee('For members');

    updateSetting('activity_feed.guests_can_read_comments', true);

    Livewire::test(CommentThread::class, ['pirep' => $pirep])
        ->assertSee('For members')->assertDontSee('Add your comment')
        ->set('body', 'Guest post')->call('post')->assertForbidden();

    expect(PirepUserComment::query()->count())->toBe(1);
});

it('keeps the replies of a deleted or hidden top comment, behind a placeholder', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    [$author, $reader] = User::factory()->count(2)->create();
    $pirep = Pirep::factory()->create();
    $post = app(PostComment::class);
    $gone = $post->handle($author, $pirep, 'Deleted words');
    $hidden = $post->handle($author, $pirep, 'Hidden words');
    $post->handle($reader, $pirep, 'Reply under deleted', $gone);
    $post->handle($reader, $pirep, 'Reply under hidden', $hidden);

    $admin = createAdminUser();
    app(DeleteComment::class)->handle($author, $gone);
    app(HideComment::class)->handle($admin, $hidden);

    $this->actingAs($reader);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])
        ->assertSee(['This comment was deleted', 'This comment was hidden', 'Reply under deleted', 'Reply under hidden'])
        ->assertDontSee(['Deleted words', 'Hidden words'])
        ->call('replyTo', $gone->id)->set('reply', 'Still talking')->call('postReply')->assertSee('Still talking');

    $this->actingAs($admin);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->assertSee('Hidden words')->assertDontSee('Deleted words');
});

it('refuses a comment from a pilot who is not active', function (): void {
    $this->actingAs(User::factory()->create(['state' => UserState::SUSPENDED]));

    Livewire::test(CommentThread::class, ['pirep' => Pirep::factory()->create()])
        ->set('body', 'Hello')->call('post')->assertHasErrors('body')->assertSee('Only active pilots can comment.');

    expect(PirepUserComment::query()->count())->toBe(0);
});

it('drops a deleted or hidden top comment that has no replies', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    [$author, $reader] = User::factory()->count(2)->create();
    $pirep = Pirep::factory()->create();
    $gone = app(PostComment::class)->handle($author, $pirep, 'Deleted words');
    $hidden = app(PostComment::class)->handle($author, $pirep, 'Hidden words');
    $admin = createAdminUser();
    app(DeleteComment::class)->handle($author, $gone);
    app(HideComment::class)->handle($admin, $hidden);

    $this->actingAs($reader);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])
        ->assertDontSee(['This comment was deleted', 'This comment was hidden', 'Deleted words', 'Hidden words']);

    $this->actingAs($admin);
    Livewire::test(CommentThread::class, ['pirep' => $pirep])->assertSee('Hidden words')->assertDontSee('This comment was deleted');
});
