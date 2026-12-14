<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Str;

/**
 * The Airside override of the Rich text section.
 *
 * The owner saw authored copy flush against the viewport while the news
 * section sat in a padded container, so the theme's own view has to put the
 * HTML in the same landing column and give it prose typography.
 */
it('renders rich text in the landing content container with prose typography', function (): void {
    updateSetting('general.theme', 'airside');
    Theme::set('airside');

    $html = view('page-sections.rich-text', [
        'html' => '<p>Copy paragraph</p><h2>A heading</h2><ul><li>First item</li></ul>',
    ])->render();

    expect($html)->toContain('class="vms-landing-news vms-landing-copy"')
        ->and($html)->toContain('class="vms-prose"')
        // The stored HTML is data: it comes through unchanged and unescaped.
        ->and($html)->toContain('<p>Copy paragraph</p>')
        ->and($html)->toContain('<h2>A heading</h2>')
        ->and($html)->toContain('<li>First item</li>')
        ->and($html)->toContain('data-page-section="core.rich-text"');
});

it('renders nothing when the rich text is empty', function (): void {
    updateSetting('general.theme', 'airside');
    Theme::set('airside');

    expect(view('page-sections.rich-text', ['html' => ''])->render())->toBe('');
});

it("keeps the news section's content container when placed after a hero", function (): void {
    $this->withoutVite();
    updateSetting('general.theme', 'airside');
    Theme::set('airside');

    User::factory()->create();

    Page::factory()->published()->claiming('/')->create([
        'name'     => 'Home',
        'body'     => null,
        'sections' => [
            [
                'id'      => (string) Str::uuid(),
                'type'    => 'airside.hero',
                'enabled' => true,
                'options' => ['title' => 'Hero title', 'text' => 'Hero text', 'buttons' => []],
            ],
            [
                'id'      => (string) Str::uuid(),
                'type'    => 'core.rich-text',
                'enabled' => true,
                'options' => ['html' => '<p>Copy after the hero</p>'],
            ],
        ],
    ]);

    $html = (string) $this->get('/')->assertOk()->getContent();

    // The copy sits in the same landing container as the news section, so it
    // keeps the container and its horizontal padding next to a hero too.
    preg_match('/<section[^>]*data-page-section="core\.rich-text"[^>]*>/', $html, $matches);

    expect($matches[0] ?? '')->toContain('vms-landing-news')
        ->and($matches[0] ?? '')->toContain('vms-landing-copy');

    $css = (string) file_get_contents(base_path('modules/phpvms-airside-theme/resources/css/airside.css'));

    expect($css)->toMatch('/\.vms-landing-news,\s*\.vms-landing-copy\s*\{\s*padding:\s*110px 64px 0;/');
});
