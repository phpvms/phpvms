<?php

declare(strict_types=1);

use App\Filament\Resources\Pages\Schemas\SectionFormState;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * One Builder row for an available type.
 *
 * @param  array<string, mixed>                            $data
 * @return array{type: string, data: array<string, mixed>}
 */
function builderRow(string $typeId, array $data): array
{
    return ['type' => SectionFormState::blockName($typeId), 'data' => $data];
}

/**
 * A canonical document instance.
 *
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function documentInstance(string $typeId, array $options, bool $enabled = true, ?string $id = null): array
{
    return [
        'id'      => $id ?? (string) Str::uuid(),
        'type'    => $typeId,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

function newsRowData(string $id, string $heading, int $count): array
{
    return [
        SectionFormState::INSTANCE_KEY => $id,
        SectionFormState::ENABLED_KEY  => true,
        'heading'                      => $heading,
        'count'                        => $count,
    ];
}

it('round trips two news rows through reordered builder keys', function (): void {
    $first = documentInstance('core.news', ['heading' => 'First', 'count' => 2]);
    $second = documentInstance('core.news', ['heading' => 'Second', 'count' => 5], false);
    $document = [$first, $second];

    $state = SectionFormState::fromDocument($document)->builderState();

    expect($state)->toHaveCount(2)
        ->and($state[0]['type'])->toBe(SectionFormState::blockName('core.news'));

    $reordered = [$state[1], $state[0]];
    $saved = SectionFormState::fromDocument($document)->documentFrom($reordered);

    expect($saved)->toBe([$second, $first])
        ->and($saved[0]['id'])->toBe($second['id'])
        ->and($saved[1]['id'])->toBe($first['id']);
});

it('builds a document from builder rows for a new page', function (): void {
    $id = (string) Str::uuid();

    $saved = SectionFormState::fromDocument(null)->documentFrom([
        builderRow('core.rich-text', [
            SectionFormState::INSTANCE_KEY => $id,
            SectionFormState::ENABLED_KEY  => true,
            'html'                         => '<p>Hello</p>',
        ]),
    ]);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]['id'])->toBe($id)
        ->and($saved[0]['type'])->toBe('core.rich-text')
        ->and($saved[0]['enabled'])->toBeTrue()
        ->and($saved[0]['options']['html'])->toBe('<p>Hello</p>');
});

it('rejects duplicate instance ids', function (): void {
    $id = (string) Str::uuid();

    SectionFormState::fromDocument(null)->documentFrom([
        builderRow('core.news', newsRowData($id, 'One', 2)),
        builderRow('core.news', newsRowData($id, 'Two', 3)),
    ]);
})->throws(ValidationException::class);

it('rejects invalid options', function (string $typeId, array $data): void {
    SectionFormState::fromDocument(null)->documentFrom([builderRow($typeId, $data)]);
})->with([
    'zero count'     => ['core.news', newsRowData((string) Str::uuid(), 'News', 0)],
    'eleven count'   => ['core.news', newsRowData((string) Str::uuid(), 'News', 11)],
    'non-integer'    => ['core.news', ['heading' => 'News', 'count' => 'many']],
    'unknown option' => ['core.news', [...newsRowData((string) Str::uuid(), 'News', 2), 'style' => 'loud']],
])->throws(ValidationException::class);

it('rejects a fabricated type and a missing instance id', function (): void {
    SectionFormState::fromDocument(null)->documentFrom([
        ['type' => SectionFormState::blockName('core.invented'), 'data' => [SectionFormState::INSTANCE_KEY => (string) Str::uuid()]],
    ]);
})->throws(ValidationException::class);

it('mints an id for a row the author just added', function (): void {
    $saved = SectionFormState::fromDocument(null)->documentFrom([
        builderRow('core.news', ['heading' => 'News', 'count' => 2]),
    ]);

    expect($saved)->toHaveCount(1)
        ->and(Str::isUuid($saved[0]['id']))->toBeTrue();
});

// ─── Unavailable types ────────────────────────────────────────────────────────

/**
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function unavailableInstance(string $typeId = 'acme.vanished', array $options = ['slug' => 'opaque-payload'], bool $enabled = true): array
{
    return documentInstance($typeId, $options, $enabled);
}

it('preserves an opaque saved instance when a sibling changes', function (): void {
    $opaque = unavailableInstance();
    $news = documentInstance('core.news', ['heading' => 'Before', 'count' => 2]);
    $document = [$opaque, $news];

    $state = SectionFormState::fromDocument($document)->builderState();

    expect($state[0]['type'])->toBe(SectionFormState::UNAVAILABLE_BLOCK)
        ->and($state[0]['data'][SectionFormState::TYPE_KEY])->toBe('acme.vanished')
        // The payload is server-owned, so the form never shows it.
        ->and($state[0]['data'])->not->toHaveKey('slug');

    $state[1]['data']['heading'] = 'After';

    $saved = SectionFormState::fromDocument($document)->documentFrom($state);

    expect($saved)->toHaveCount(2)
        ->and($saved[0])->toBe($opaque)
        ->and($saved[1]['options']['heading'])->toBe('After');
});

it('keeps the placeholder visible with a named label', function (): void {
    $state = SectionFormState::fromDocument([unavailableInstance()])->builderState();
    $blocks = collect(SectionFormState::blocks())->keyBy(fn ($block): string => $block->getName());

    expect($blocks)->toHaveKey(SectionFormState::UNAVAILABLE_BLOCK)
        ->and($blocks[SectionFormState::UNAVAILABLE_BLOCK]->getLabel($state[0]['data']))
        ->toContain('acme.vanished');
});

it('retains visibility and order when the placeholder is hidden or moved', function (): void {
    $opaque = unavailableInstance(enabled: true);
    $news = documentInstance('core.news', ['heading' => 'News', 'count' => 2]);
    $document = [$opaque, $news];

    $state = SectionFormState::fromDocument($document)->builderState();
    $state[0]['data'][SectionFormState::ENABLED_KEY] = false;
    $state = [$state[1], $state[0]];

    $saved = SectionFormState::fromDocument($document)->documentFrom($state);

    expect($saved[0]['type'])->toBe('core.news')
        ->and($saved[1]['id'])->toBe($opaque['id'])
        ->and($saved[1]['options'])->toBe($opaque['options'])
        ->and($saved[1]['enabled'])->toBeFalse();
});

it('rejects a replacement payload for an unavailable instance', function (): void {
    $document = [unavailableInstance()];
    $state = SectionFormState::fromDocument($document)->builderState();
    $state[0]['data']['slug'] = 'other';

    SectionFormState::fromDocument($document)->documentFrom($state);
})->throws(ValidationException::class);

it('rejects a fabricated type on an unavailable instance', function (): void {
    $document = [unavailableInstance()];
    $state = SectionFormState::fromDocument($document)->builderState();
    $state[0]['data'][SectionFormState::TYPE_KEY] = 'acme.invented';

    SectionFormState::fromDocument($document)->documentFrom($state);
})->throws(ValidationException::class);

it('rejects a fabricated placeholder id', function (): void {
    $document = [unavailableInstance()];
    $state = SectionFormState::fromDocument($document)->builderState();
    $state[0]['data'][SectionFormState::INSTANCE_KEY] = (string) Str::uuid();

    SectionFormState::fromDocument($document)->documentFrom($state);
})->throws(ValidationException::class);

it('does not let another page lend its unavailable original', function (): void {
    $otherPageDocument = [unavailableInstance('acme.other', ['slug' => 'theirs'])];
    $thisPageDocument = [unavailableInstance('acme.mine', ['slug' => 'mine'])];

    $borrowed = SectionFormState::fromDocument($otherPageDocument)->builderState();

    SectionFormState::fromDocument($thisPageDocument)->documentFrom($borrowed);
})->throws(ValidationException::class);

it('supports explicit removal of an unavailable instance', function (): void {
    $opaque = unavailableInstance();
    $news = documentInstance('core.news', ['heading' => 'News', 'count' => 2]);
    $document = [$opaque, $news];

    $state = SectionFormState::fromDocument($document)->builderState();

    $saved = SectionFormState::fromDocument($document)->documentFrom([$state[1]]);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]['id'])->toBe($news['id']);
});

// ─── Legacy body ──────────────────────────────────────────────────────────────

/**
 * Markup the rich editor would normalise and the sanitizer would change, so a
 * test can tell exact server bytes from a round-tripped value.
 */
const LEGACY_BODY = '<p>Keep<br>me</p><marquee behavior="scroll">old</marquee>';

it('leaves the document null on a metadata-only edit of a legacy page', function (): void {
    $state = SectionFormState::fromDocument(null, LEGACY_BODY)->builderState();

    expect($state)->toHaveCount(1)
        ->and($state[0]['type'])->toBe(SectionFormState::blockName('core.rich-text'))
        ->and(SectionFormState::fromDocument(null, LEGACY_BODY)->documentFrom($state))->toBeNull();
});

it('carries the exact legacy bytes into the first row when a sibling is added', function (): void {
    $state = SectionFormState::fromDocument(null, LEGACY_BODY)->builderState();
    $state[] = builderRow('core.news', newsRowData((string) Str::uuid(), 'News', 2));

    $saved = SectionFormState::fromDocument(null, LEGACY_BODY)->documentFrom($state);

    expect($saved)->toHaveCount(2)
        ->and($saved[0]['type'])->toBe('core.rich-text')
        ->and($saved[0]['options']['html'])->toBe(LEGACY_BODY)
        ->and($saved[1]['type'])->toBe('core.news');
});

it('keeps the exact legacy bytes when visibility is the only change', function (): void {
    $state = SectionFormState::fromDocument(null, LEGACY_BODY)->builderState();
    $state[0]['data'][SectionFormState::ENABLED_KEY] = false;

    $saved = SectionFormState::fromDocument(null, LEGACY_BODY)->documentFrom($state);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]['enabled'])->toBeFalse()
        ->and($saved[0]['options']['html'])->toBe(LEGACY_BODY);
});

it('sanitizes an intentional edit of the legacy text', function (): void {
    $state = SectionFormState::fromDocument(null, LEGACY_BODY)->builderState();
    $state[0]['data']['html'] = '<p>Changed</p><script>alert(1)</script>';

    $saved = SectionFormState::fromDocument(null, LEGACY_BODY)->documentFrom($state);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]['options']['html'])->toContain('Changed')
        ->and($saved[0]['options']['html'])->not->toContain('<script');
});

it('does not grandfather bytes that differ from the server-owned original', function (): void {
    $state = SectionFormState::fromDocument(null, LEGACY_BODY)->builderState();
    $state[0]['data']['html'] = 'Prefix '.LEGACY_BODY;

    $saved = SectionFormState::fromDocument(null, LEGACY_BODY)->documentFrom($state);

    expect($saved[0]['options']['html'])->not->toBe('Prefix '.LEGACY_BODY);
});

it('treats deleting the final legacy row as an intentionally empty draft', function (): void {
    expect(SectionFormState::fromDocument(null, LEGACY_BODY)->documentFrom([]))->toBe([]);
});

it('keeps a body-only page with no text body-only', function (): void {
    expect(SectionFormState::fromDocument(null)->builderState())->toBe([])
        ->and(SectionFormState::fromDocument(null)->documentFrom([]))->toBeNull()
        ->and(SectionFormState::fromDocument([])->documentFrom([]))->toBe([]);
});
