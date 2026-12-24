<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Features\Comments\Actions\DeleteComment;
use App\Features\Comments\Actions\EditComment;
use App\Features\Comments\Actions\HideComment;
use App\Features\Comments\Actions\PostComment;
use App\Features\Comments\Livewire\CommentThread;
use App\Models\Pirep;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->author = User::factory()->create();
    $this->pirep = Pirep::factory()->create();
    $this->comment = app(PostComment::class)->handle($this->author, $this->pirep, 'First words');
    $this->actingAs($this->author);
});

it('saves an edit and marks it edited, which hiding does not', function (): void {
    app(HideComment::class)->handle(createAdminUser(), $this->comment);
    app(HideComment::class)->handle(createAdminUser(), $this->comment, false);

    expect($this->comment->refresh()->edited_at)->toBeNull();

    Livewire::test(CommentThread::class, ['pirep' => $this->pirep])
        ->call('edit', $this->comment->id)->assertSet('editBody', 'First words')
        ->set('editBody', '   ')->call('saveEdit')->assertHasErrors('editBody')
        ->set('editBody', 'Second words')->call('saveEdit')->assertHasNoErrors()->assertSet('editingId', null);

    expect($this->comment->refresh())
        ->body->toBe('Second words')
        ->edited_at->not->toBeNull();
});

it('lets only the author edit, staff included', function (): void {
    foreach ([User::factory()->create(), createAdminUser()] as $other) {
        $this->actingAs($other);
        Livewire::test(CommentThread::class, ['pirep' => $this->pirep])
            ->call('edit', $this->comment->id)->assertForbidden();
    }
});

it('refuses a save once the comment is hidden', function (): void {
    $thread = Livewire::test(CommentThread::class, ['pirep' => $this->pirep])
        ->call('edit', $this->comment->id)->set('editBody', 'Sneaky');

    app(HideComment::class)->handle(createAdminUser(), $this->comment);

    $thread->call('saveEdit')->assertForbidden();
    expect($this->comment->refresh()->body)->toBe('First words');
});

it('never edits a deleted comment', function (): void {
    app(DeleteComment::class)->handle($this->author, $this->comment);

    expect(fn () => app(EditComment::class)->handle($this->author, $this->comment, 'Back again'))
        ->toThrow(AuthorizationException::class);
});

it('refuses a save from a pilot who may no longer post', function (): void {
    $thread = Livewire::test(CommentThread::class, ['pirep' => $this->pirep])
        ->call('edit', $this->comment->id)->set('editBody', 'While suspended');

    $this->author->update(['state' => UserState::SUSPENDED]);

    $thread->call('saveEdit')->assertHasErrors('editBody');
    expect($this->comment->refresh()->body)->toBe('First words');
});

it('keeps a cancelled reply for the next time that box opens', function (): void {
    $second = app(PostComment::class)->handle($this->author, $this->pirep, 'Another thread');

    Livewire::test(CommentThread::class, ['pirep' => $this->pirep])
        ->call('replyTo', $this->comment->id)->set('reply', 'Half written')->call('cancelReply')
        ->call('replyTo', $second->id)->assertSet('reply', '')
        ->call('replyTo', $this->comment->id)->assertSet('reply', 'Half written')
        ->call('postReply')
        ->call('replyTo', $this->comment->id)->assertSet('reply', '');
});

it('drops an old throttle error once a later post goes through', function (): void {
    $thread = Livewire::test(CommentThread::class, ['pirep' => $this->pirep]);

    foreach (range(2, PostComment::PER_MINUTE) as $i) {
        $thread->set('body', 'More '.$i)->call('post');
    }

    $thread->set('body', 'Too many')->call('post')->assertHasErrors('body')
        ->call('replyTo', $this->comment->id)->set('reply', 'Too many')->call('postReply')->assertHasErrors('reply');

    $this->travel(2)->minutes();

    $thread->call('post')->assertHasNoErrors('body')->call('postReply')->assertHasNoErrors('reply');
});
