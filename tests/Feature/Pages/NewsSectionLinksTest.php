<?php

declare(strict_types=1);

use App\Models\News;
use Igaster\LaravelTheme\Facades\Theme;

function useSectionNewsTheme(string $theme): void
{
    updateSetting('general.theme', $theme);
    Theme::set($theme);
}

it('links each news card to its detail page and renders the Airside modal', function (): void {
    useSectionNewsTheme('airside');

    $first = News::factory()->create([
        'subject'      => 'FIRST-CARD-ITEM',
        'body'         => '<p>First card body.</p>',
        'public'       => true,
        'published_at' => now()->subMinutes(2),
    ]);
    $second = News::factory()->create([
        'subject'      => 'SECOND-CARD-ITEM',
        'body'         => '<p>Second card body.</p>',
        'public'       => true,
        'published_at' => now()->subMinute(),
    ]);

    $html = view('page-sections.news', [
        'heading'   => 'News',
        'news'      => collect([$second, $first]),
        'preview'   => false,
        'sectionId' => '11111111-2222-3333-4444-555555555555',
    ])->render();

    expect($html)->toContain('href="'.route('frontend.news.show', $first).'"')
        ->and($html)->toContain('href="'.route('frontend.news.show', $second).'"')
        ->and($html)->toContain('role="dialog"')
        ->and($html)->toContain('aria-modal="true"')
        ->and($html)->toContain('id="news-modal-11111111"')
        // The modal loads its content from the detail route as a fragment.
        ->and($html)->toContain('fragment=1');
});

it('keeps a simple dialog and links in the seven theme', function (): void {
    useSectionNewsTheme('seven');

    $item = News::factory()->create([
        'subject'      => 'SEVEN-CARD-ITEM',
        'body'         => '<p>Seven card body.</p>',
        'public'       => true,
        'published_at' => now()->subMinute(),
    ]);

    $html = view('page-sections.news', [
        'heading' => 'News',
        'news'    => collect([$item]),
        'preview' => false,
    ])->render();

    expect($html)->toContain('href="'.route('frontend.news.show', $item).'"')
        ->and($html)->toContain('<dialog')
        ->and($html)->toContain('data-news-card-link')
        ->and($html)->toContain('fragment=1');
});

it('renders no wrapper or modal for an empty feed in either theme', function (string $theme): void {
    useSectionNewsTheme($theme);

    $html = view('page-sections.news', [
        'heading' => 'News',
        'news'    => collect(),
        'preview' => false,
    ])->render();

    expect($html)->toBe('');
})->with(['airside', 'seven']);
