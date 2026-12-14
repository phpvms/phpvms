<?php

declare(strict_types=1);

use App\Features\Pages\Sections\SectionOptions;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use Illuminate\Support\Facades\Validator;

function richTextSection(): SectionType
{
    $type = app(SectionRegistry::class)->find('core.rich-text');

    if (!$type instanceof SectionType) {
        throw new RuntimeException('core.rich-text is not registered.');
    }

    return $type;
}

it('registers core.rich-text with a trusted view and RichEditor field', function (): void {
    $type = richTextSection();

    expect($type->view())->toBe('page-sections.rich-text')
        ->and($type->label())->not->toBe('')
        ->and($type->fields())->toHaveCount(1);
});

it('keeps allowed formatting in a changed rich text value', function (): void {
    $normalized = richTextSection()->normalizeOptions([
        'html' => '<p><strong>Bold</strong> and <em>italic</em></p><ul><li>Item</li></ul>',
    ]);

    expect($normalized['html'])->toContain('<strong>Bold</strong>')
        ->and($normalized['html'])->toContain('<em>italic</em>')
        ->and($normalized['html'])->toContain('<li>Item</li>');
});

it('removes unsafe markup from a changed rich text value', function (): void {
    $normalized = richTextSection()->normalizeOptions([
        'html' => '<p onclick="steal()">Hi</p><script>alert(1)</script><a href="javascript:alert(1)">click</a><iframe src="https://evil.test"></iframe>',
    ]);

    expect($normalized['html'])->toContain('Hi')
        ->and($normalized['html'])->not->toContain('<script')
        ->and($normalized['html'])->not->toContain('onclick')
        ->and($normalized['html'])->not->toContain('javascript:')
        ->and($normalized['html'])->not->toContain('<iframe');
});

it('validates that the rich text option is a string', function (): void {
    $rules = SectionOptions::rules(richTextSection());

    $valid = Validator::make(['html' => '<p>Fine</p>'], $rules);
    $invalid = Validator::make(['html' => ['<p>Nested</p>']], $rules);

    expect($valid->passes())->toBeTrue()
        ->and($invalid->fails())->toBeTrue()
        ->and($invalid->errors()->has('html'))->toBeTrue();
});

it('renders stored rich text and shows Blade-like text literally', function (): void {
    $normalized = richTextSection()->normalizeOptions([
        'html' => '<p>Hello <strong>crew</strong> {{ $name }} @if(true) x @endif</p>',
    ]);

    $rendered = view('page-sections.rich-text', richTextSection()->renderData($normalized, false))->render();

    // The sanitizer encodes the directive's `@`; what matters is that Blade
    // never runs it, so the text a browser shows is the text that was stored.
    expect($rendered)->toContain('<strong>crew</strong>')
        ->and($rendered)->toContain('{{ $name }}')
        ->and(html_entity_decode($rendered, ENT_QUOTES))->toContain('@if(true) x @endif')
        ->and($rendered)->not->toContain('&lt;strong&gt;');
});
