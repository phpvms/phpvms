<?php

declare(strict_types=1);

use App\Features\Dashboard\Livewire\LatestNews;
use App\Features\Pages\Sections\SectionRegistry;
use App\Models\News;
use App\Models\User;
use App\Services\NewsService;

it('fills an empty slug from the subject and keeps it unique', function (): void {
    $user = User::factory()->create();

    $first = News::create(['user_id' => $user->id, 'subject' => 'Hello World', 'body' => 'One']);
    $second = News::create(['user_id' => $user->id, 'subject' => 'Hello World', 'body' => 'Two']);
    $third = News::create(['user_id' => $user->id, 'subject' => 'Hello World', 'body' => 'Three']);

    expect($first->slug)->toBe('hello-world')
        ->and($second->slug)->toBe('hello-world-2')
        ->and($third->slug)->toBe('hello-world-3');

    $explicit = News::create(['user_id' => $user->id, 'subject' => 'Other', 'body' => 'Four', 'slug' => 'custom-slug']);
    $duplicate = News::create(['user_id' => $user->id, 'subject' => 'Other', 'body' => 'Five', 'slug' => 'custom-slug']);

    expect($explicit->slug)->toBe('custom-slug')
        ->and($duplicate->slug)->toBe('custom-slug-2');
});

it('shows only published public news to guests', function (): void {
    $public = News::factory()->create(['public' => true, 'published_at' => now()->subMinute()]);
    $private = News::factory()->create(['public' => false, 'published_at' => now()->subMinute()]);
    $draft = News::factory()->create(['public' => true, 'published_at' => null]);
    $scheduled = News::factory()->create(['public' => true, 'published_at' => now()->addHour()]);

    expect(News::visible()->pluck('id')->all())->toBe([$public->id])
        ->and(News::visible()->pluck('id')->all())->not->toContain($private->id, $draft->id, $scheduled->id);
});

it('also shows published private news to a signed-in viewer', function (): void {
    $viewer = User::factory()->create();

    $public = News::factory()->create(['public' => true, 'published_at' => now()->subMinute()]);
    $private = News::factory()->create(['public' => false, 'published_at' => now()->subMinute()]);
    $draft = News::factory()->create(['public' => false, 'published_at' => null]);
    $scheduled = News::factory()->create(['public' => false, 'published_at' => now()->addHour()]);

    $this->actingAs($viewer);

    expect(News::visible()->pluck('id')->all())->toEqualCanonicalizing([$public->id, $private->id])
        ->and(News::visible()->pluck('id')->all())->not->toContain($draft->id, $scheduled->id);
});

it('uses the visible scope in the dashboard latest news widget', function (): void {
    $public = News::factory()->create(['public' => true, 'published_at' => now()->subMinutes(3)]);
    $private = News::factory()->create(['public' => false, 'published_at' => now()->subMinutes(2)]);
    $draft = News::factory()->create(['public' => true, 'published_at' => null]);
    $scheduled = News::factory()->create(['public' => true, 'published_at' => now()->addHour()]);

    // Guests see public items only.
    expect(LatestNews::items(10)->pluck('id')->all())->toBe([$public->id]);

    $this->actingAs(User::factory()->create());

    expect(LatestNews::items(10)->pluck('id')->all())->toEqualCanonicalizing([$public->id, $private->id])
        ->and(LatestNews::items(10)->pluck('id')->all())->not->toContain($draft->id, $scheduled->id);
});

it('uses the visible scope in the news section for guests and members', function (): void {
    $public = News::factory()->create(['public' => true, 'published_at' => now()->subMinute(), 'subject' => 'PUBLIC-SECTION-ITEM']);
    $private = News::factory()->create(['public' => false, 'published_at' => now()->subMinute(), 'subject' => 'PRIVATE-SECTION-ITEM']);
    $draft = News::factory()->create(['public' => true, 'published_at' => null, 'subject' => 'DRAFT-SECTION-ITEM']);

    $type = app(SectionRegistry::class)->find('core.news');
    $data = $type->renderData($type->normalizeOptions(['count' => 10]), false);

    expect($data['news']->pluck('id')->all())->toBe([$public->id]);

    $this->actingAs(User::factory()->create());
    $data = $type->renderData($type->normalizeOptions(['count' => 10]), false);

    expect($data['news']->pluck('id')->all())->toEqualCanonicalizing([$public->id, $private->id])
        ->and($data['news']->pluck('id')->all())->not->toContain($draft->id);
});

it('publishes news added through the service unless a draft is requested', function (): void {
    $author = User::factory()->create();

    $published = app(NewsService::class)->addNews([
        'user_id' => $author->id,
        'subject' => 'Service Announcement',
        'body'    => '<p>Body</p>',
        'public'  => true,
    ]);

    $draft = app(NewsService::class)->addNews([
        'user_id'      => $author->id,
        'subject'      => 'Service Draft',
        'body'         => '<p>Body</p>',
        'public'       => true,
        'published_at' => null,
    ]);

    expect($published->published_at)->not->toBeNull()
        ->and($published->published_at?->isFuture())->toBeFalse()
        ->and(News::visible()->whereKey($published->id)->exists())->toBeTrue()
        ->and($draft->published_at)->toBeNull()
        ->and(News::visible()->whereKey($draft->id)->exists())->toBeFalse();
});

it('normalizes a custom slug to a single URL-safe segment on save', function (): void {
    $news = News::create([
        'user_id' => User::factory()->create()->id,
        'subject' => 'Unrelated Subject',
        'body'    => '<p>Body</p>',
        'slug'    => 'Company/Update',
    ]);

    expect($news->slug)->toBe('companyupdate');
});
