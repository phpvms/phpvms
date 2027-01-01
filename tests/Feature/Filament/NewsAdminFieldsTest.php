<?php

declare(strict_types=1);

use App\Filament\Resources\News\Pages\CreateNews;
use App\Filament\Resources\News\Pages\EditNews;
use App\Models\News;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('shows the slug, public and status fields on the news form', function (): void {
    Livewire::test(CreateNews::class)
        ->assertFormFieldExists('slug')
        ->assertFormFieldExists('public')
        ->assertFormFieldExists('status');
});

it('saves the slug, visibility and publish time from the admin form', function (): void {
    Livewire::test(CreateNews::class)
        ->fillForm([
            'subject' => 'Admin Created News',
            'body'    => '<p>Admin body.</p>',
            'slug'    => 'admin-created-news',
            'public'  => true,
            'status'  => 'published',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $news = News::where('subject', 'Admin Created News')->firstOrFail();

    expect($news->slug)->toBe('admin-created-news')
        ->and($news->public)->toBeTrue()
        ->and($news->published_at)->not->toBeNull()
        ->and($news->published_at->isPast())->toBeTrue();
});

it('fills the slug from the subject when the admin leaves it empty', function (): void {
    Livewire::test(CreateNews::class)
        ->fillForm([
            'subject' => 'Auto Slug Item',
            'body'    => '<p>Body.</p>',
            'slug'    => '',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $news = News::where('subject', 'Auto Slug Item')->firstOrFail();

    expect($news->slug)->toBe('auto-slug-item');
});

it('lets an admin edit the slug, visibility and publish time on an existing item', function (): void {
    $news = News::factory()->create([
        'subject'      => 'Editable News',
        'body'         => '<p>Old body.</p>',
        'slug'         => 'editable-news',
        'public'       => false,
        'published_at' => null,
    ]);

    Livewire::test(EditNews::class, ['record' => $news->getRouteKey()])
        ->fillForm([
            'subject' => 'Editable News',
            'body'    => '<p>Old body.</p>',
            'slug'    => 'editable-news-renamed',
            'public'  => true,
            'status'  => 'published',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $news->refresh();

    expect($news->slug)->toBe('editable-news-renamed')
        ->and($news->public)->toBeTrue()
        ->and($news->published_at)->not->toBeNull();
});

it('normalizes a custom slug to one URL-safe path segment', function (): void {
    Livewire::test(CreateNews::class)
        ->fillForm([
            'subject' => 'Slash Slug Item',
            'body'    => '<p>Body.</p>',
            'slug'    => 'Company/Update',
            'public'  => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $news = News::where('subject', 'Slash Slug Item')->firstOrFail();

    expect($news->slug)->toBe('companyupdate')
        ->and(route('frontend.news.show', $news))->toBe(url('/news/companyupdate'));
});

it('rejects a custom slug that has no URL-safe characters', function (): void {
    Livewire::test(CreateNews::class)
        ->fillForm([
            'subject' => 'Punctuation Slug Item',
            'body'    => '<p>Body.</p>',
            'slug'    => '!!!',
        ])
        ->call('create')
        ->assertHasFormErrors(['slug']);

    expect(News::where('subject', 'Punctuation Slug Item')->exists())->toBeFalse();
});
