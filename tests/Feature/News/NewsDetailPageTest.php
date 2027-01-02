<?php

declare(strict_types=1);

use App\Models\News;
use App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;

beforeEach(function (): void {
    $this->withoutVite();
});

function useNewsTheme(string $theme): void
{
    updateSetting('general.theme', $theme);
    Theme::set($theme);
}

it('serves a published public news item on its own page in Airside', function (): void {
    useNewsTheme('airside');

    $news = News::factory()->create([
        'subject'      => 'Big Announcement',
        'body'         => '<p>All the details here.</p>',
        'public'       => true,
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('frontend.news.show', $news))
        ->assertOk()
        ->assertSee('Big Announcement')
        ->assertSee('All the details here.', false);
});

it('serves the detail page in the seven theme', function (): void {
    useNewsTheme('seven');

    $news = News::factory()->create([
        'subject'      => 'Seven Theme News',
        'body'         => '<p>Seven theme body text.</p>',
        'public'       => true,
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('frontend.news.show', $news))
        ->assertOk()
        ->assertSee('Seven Theme News')
        ->assertSee('Seven theme body text.');
});

it('returns just the article fragment when asked for the modal content', function (): void {
    useNewsTheme('airside');

    $news = News::factory()->create([
        'subject'      => 'Fragment Item',
        'body'         => '<p>Fragment body.</p>',
        'public'       => true,
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('frontend.news.show', $news).'?fragment=1')
        ->assertOk()
        ->assertSee('Fragment Item')
        ->assertSee('Fragment body.', false)
        ->assertDontSee('<!DOCTYPE')
        ->assertDontSee('<html');
});

it('404s a missing, draft or scheduled news item', function (): void {
    useNewsTheme('airside');

    $draft = News::factory()->create(['public' => true, 'published_at' => null]);
    $scheduled = News::factory()->create(['public' => true, 'published_at' => now()->addHour()]);

    $this->get('/news/no-such-slug')->assertNotFound();
    $this->get(route('frontend.news.show', $draft))->assertNotFound();
    $this->get(route('frontend.news.show', $scheduled))->assertNotFound();
});

it('redirects a guest from a private news item to login and lets a member read it', function (): void {
    useNewsTheme('airside');

    $news = News::factory()->create([
        'subject'      => 'Members Only News',
        'body'         => '<p>Private body.</p>',
        'public'       => false,
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('frontend.news.show', $news))->assertRedirect('login');

    $this->actingAs(User::factory()->create())
        ->get(route('frontend.news.show', $news))
        ->assertOk()
        ->assertSee('Members Only News')
        ->assertSee('Private body.', false);
});

it('builds the detail url from the slug', function (): void {
    $news = News::factory()->create(['subject' => 'Slug URL Item']);

    expect($news->slug)->toBe('slug-url-item')
        ->and(route('frontend.news.show', $news))->toBe(url('/news/slug-url-item'));
});

it('links back to the dashboard for members and to the home page for guests', function (): void {
    useNewsTheme('airside');

    $news = News::factory()->create(['public' => true, 'published_at' => now()->subDay()]);

    $this->get(route('frontend.news.show', $news))
        ->assertSee('href="'.route('frontend.home').'"', false)
        ->assertDontSee(__('airside.dashboard.back_to_dashboard'));

    $this->actingAs(User::factory()->create())
        ->get(route('frontend.news.show', $news))
        ->assertSee(__('airside.dashboard.back_to_dashboard'));
});

it('dates a news item by when it was published, not when it was written', function (): void {
    useNewsTheme('airside');

    $news = News::factory()->create(['public' => true, 'published_at' => now()->subDay()]);
    $news->forceFill(['created_at' => now()->subYear()])->save();

    $this->get(route('frontend.news.show', $news))
        ->assertSee(show_datetime($news->published_at))
        ->assertDontSee(show_datetime($news->created_at));
});
