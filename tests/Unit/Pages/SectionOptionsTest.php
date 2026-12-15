<?php

declare(strict_types=1);

use App\Features\Pages\Sections\NewsSection;
use App\Features\Pages\Sections\RichTextSection;
use App\Features\Pages\Sections\SectionOptions;
use App\Features\Pages\Sections\SectionType;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * One Builder row for an available type.
 *
 * @param  array<string, mixed>                            $data
 * @return array{type: string, data: array<string, mixed>}
 */
function optionRow(string $typeId, array $data): array
{
    return ['type' => SectionFormState::blockName($typeId), 'data' => $data];
}

it('declares no option rules or defaults on the section type itself', function (string $type): void {
    expect(method_exists(SectionType::class, 'rules'))->toBeFalse()
        ->and(method_exists(SectionType::class, 'defaults'))->toBeFalse()
        ->and(method_exists($type, 'rules'))->toBeFalse()
        ->and(method_exists($type, 'defaults'))->toBeFalse();
})->with([
    'rich text' => RichTextSection::class,
    'news'      => NewsSection::class,
]);

it('takes the option defaults from the Filament fields', function (): void {
    expect(SectionOptions::defaults(new NewsSection()))->toBe([
        'heading' => null,
        'count'   => 3,
    ]);
});

it('takes the option rules from the Filament fields', function (): void {
    $rules = SectionOptions::rules(new NewsSection());

    expect($rules)->toHaveKeys(['heading', 'count'])
        ->and($rules['count'])->toContain('integer')
        ->and($rules['count'])->toContain('max:10')
        ->and($rules['count'])->toContain('min:1');
});

it('rejects a news count above the field maximum', function (): void {
    SectionFormState::fromDocument(null)->documentFrom([
        optionRow('core.news', [
            SectionFormState::INSTANCE_KEY => (string) Str::uuid(),
            SectionFormState::ENABLED_KEY  => true,
            'heading'                      => 'News',
            'count'                        => 11,
        ]),
    ]);
})->throws(ValidationException::class);

it('takes a missing option from the field default', function (): void {
    $saved = SectionFormState::fromDocument(null)->documentFrom([
        optionRow('core.news', [
            SectionFormState::INSTANCE_KEY => (string) Str::uuid(),
            SectionFormState::ENABLED_KEY  => true,
            'heading'                      => 'News',
        ]),
    ]);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]['options']['count'])->toBe(3)
        ->and($saved[0]['options']['heading'])->toBe('News');
});
