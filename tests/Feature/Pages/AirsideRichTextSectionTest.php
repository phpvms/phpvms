<?php

declare(strict_types=1);

use Igaster\LaravelTheme\Facades\Theme;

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

    expect($html)->toContain('class="vms-landing-copy"')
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
