<?php

declare(strict_types=1);

use App\Features\Pages\Sections\SectionOptions;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Models\News;
use Illuminate\Support\Facades\Validator;

function newsSection(): SectionType
{
    $type = app(SectionRegistry::class)->find('core.news');

    if (!$type instanceof SectionType) {
        throw new RuntimeException('core.news is not registered.');
    }

    return $type;
}

it('registers core.news with heading and count fields', function (): void {
    $type = newsSection();

    expect($type->view())->toBe('page-sections.news')
        ->and($type->label())->not->toBe('')
        ->and($type->fields())->toHaveCount(2);
});

it('starts a new instance with a count of three', function (): void {
    $type = newsSection();

    expect(SectionOptions::defaults($type)['count'])->toBe(3)
        ->and($type->normalizeOptions([])['count'])->toBe(3);
});

it('validates the count bounds and integer type', function (): void {
    $rules = SectionOptions::rules(newsSection());

    foreach ([0, 11, 'three', 3.5, -1] as $bad) {
        expect(Validator::make(['count' => $bad, 'heading' => 'News'], $rules)->fails())->toBeTrue();
    }

    foreach ([1, 5, 10, '4'] as $good) {
        expect(Validator::make(['count' => $good, 'heading' => 'News'], $rules)->passes())->toBeTrue();
    }
});

it('normalises the count to an integer and the heading to plain text', function (): void {
    $normalized = newsSection()->normalizeOptions(['count' => '4', 'heading' => '  <b>Dispatches</b>  ']);

    expect($normalized['count'])->toBe(4)
        ->and($normalized['heading'])->toBe('Dispatches');
});

it('renders the newest items with escaped subjects and plain-text excerpts', function (): void {
    News::factory()->create(['subject' => 'Oldest item', 'body' => 'Oldest body', 'created_at' => now()->subDays(3)]);
    News::factory()->create(['subject' => 'Newest <script>alert(1)</script>', 'body' => '<p>Newest <b>body</b> text</p>', 'created_at' => now()->subDay()]);
    News::factory()->create(['subject' => 'Middle item', 'body' => '<div>Middle body</div>', 'created_at' => now()->subDays(2)]);

    $type = newsSection();
    $data = $type->renderData($type->normalizeOptions(['heading' => 'Dispatches', 'count' => 2]), false);

    $rendered = view('page-sections.news', $data)->render();

    expect($rendered)->toContain('Dispatches')
        ->and($rendered)->toContain('Middle item')
        ->and($rendered)->toContain('Newest &lt;script&gt;alert(1)&lt;/script&gt;')
        ->and($rendered)->not->toContain('<script>alert(1)</script>')
        ->and($rendered)->not->toContain('<b>body</b>')
        ->and($rendered)->toContain('Middle body')
        // Two items only: the bound is applied, and it is mean to be the newest.
        ->and($rendered)->not->toContain('Oldest item');
});

it('omits an empty feed from the page and shows a preview hint instead', function (): void {
    $type = newsSection();
    $data = $type->renderData($type->normalizeOptions([]), false);

    $public = view('page-sections.news', $data)->render();
    $preview = view('page-sections.news', [...$data, 'preview' => true])->render();

    expect($public)->toBe('')
        ->and($preview)->toContain(__('filament.page_section_editor.news_empty_preview'))
        ->and($preview)->not->toContain('data-page-section="core.news"');
});

it('keeps two news instances on independent settings', function (): void {
    foreach (range(1, 4) as $i) {
        News::factory()->create(['subject' => 'Item '.$i, 'body' => 'Body '.$i, 'created_at' => now()->subDays($i)]);
    }

    $type = newsSection();

    $first = $type->renderData($type->normalizeOptions(['heading' => 'First', 'count' => 1]), false);
    $second = $type->renderData($type->normalizeOptions(['heading' => 'Second', 'count' => 4]), false);

    $firstHtml = view('page-sections.news', $first)->render();
    $secondHtml = view('page-sections.news', $second)->render();

    expect($firstHtml)->toContain('First')
        ->and($firstHtml)->not->toContain('Second')
        ->and($firstHtml)->not->toContain('Item 3')
        ->and($secondHtml)->toContain('Second')
        ->and($secondHtml)->toContain('Item 1')
        ->and($secondHtml)->not->toContain('First');
});
