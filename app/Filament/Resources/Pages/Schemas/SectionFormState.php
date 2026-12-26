<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Schemas;

use App\Features\Pages\Sections\RichTextSection;
use App\Features\Pages\Sections\SectionOptions;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Models\Page;
use App\Models\PageSection;
use Closure;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Translates between the canonical section document stored on the Page and the
 * Filament Builder state the editor works with.
 *
 * The document is a list of `{id, type, enabled, options}` objects with the
 * array index as the only ordering. The Builder is a list of
 * `{type, data}` blocks whose type names must be field-safe, so a dotted type
 * ID is folded into a reversible block name and the instance UUID, visibility
 * and (for an unavailable type) the stored type ID travel inside the block's
 * data.
 *
 * Everything a client submits is checked here: instance IDs, type IDs, option
 * values and the shape of an unavailable placeholder. Server-owned payloads
 * (an unavailable type's options, a legacy body's exact bytes) are never taken
 * from the request.
 */
final readonly class SectionFormState
{
    public const string UNAVAILABLE_BLOCK = 'unavailable';

    public const string BLOCK_PREFIX = 'type__';

    public const string INSTANCE_KEY = '_instance_id';

    public const string ENABLED_KEY = '_enabled';

    public const string TYPE_KEY = '_type';

    public const string LEGACY_KEY = '_legacy';

    /**
     * @param array<int, mixed>|null $document   The saved draft document, null when the page is still body-only.
     * @param string|null            $legacyBody The saved draft body, the server-owned source for legacy text.
     */
    private function __construct(
        private ?array $document,
        private ?string $legacyBody,
        private SectionRegistry $registry,
    ) {}

    /**
     * Build the adapter from the record's saved draft rows and body.
     *
     * A new page, or one with no draft rows, is a body-only page: no document
     * and no legacy source beyond its draft body.
     */
    public static function forRecord(?Page $record): self
    {
        if (!$record instanceof Page) {
            return new self(null, null, app(SectionRegistry::class));
        }

        $rows = $record->draftSections()->get();

        return new self(
            $rows->isEmpty() ? null : PageSection::documentFromRows($rows),
            $record->draft_body,
            app(SectionRegistry::class),
        );
    }

    /**
     * @param array<int, mixed>|null $document
     */
    public static function fromDocument(?array $document, ?string $legacyBody = null, ?SectionRegistry $registry = null): self
    {
        return new self($document, $legacyBody, $registry ?? app(SectionRegistry::class));
    }

    /**
     * The reversible, field-safe Builder name for a dotted type ID.
     */
    public static function blockName(string $typeId): string
    {
        return self::BLOCK_PREFIX.str_replace('.', '__', $typeId);
    }

    /**
     * The type ID a Builder block name stands for, or null when it is not a type
     * block (an unknown block is rejected on save instead).
     */
    public static function typeIdForBlock(string $blockName): ?string
    {
        if (!str_starts_with($blockName, self::BLOCK_PREFIX)) {
            return null;
        }

        return str_replace('__', '.', Str::after($blockName, self::BLOCK_PREFIX));
    }

    /**
     * The Builder block definitions: one per registered type, plus the reserved
     * placeholder that keeps an unavailable instance visible.
     *
     * @return array<int, Block>
     */
    public static function blocks(string $audience = SectionType::AUDIENCE_PUBLIC): array
    {
        $registry = app(SectionRegistry::class);
        $blocks = [];

        foreach ($registry->forAudience($audience) as $type) {
            $blocks[] = Block::make(self::blockName($type->id()))
                ->label($type->label())
                ->schema([
                    Hidden::make(self::INSTANCE_KEY),
                    Toggle::make(self::ENABLED_KEY)
                        ->label(__('filament.page_section_editor.visible'))
                        ->helperText(__('filament.page_section_editor.hidden_helper'))
                        ->default(true),
                    ...$type->fields(),
                ]);
        }

        $blocks[] = Block::make(self::UNAVAILABLE_BLOCK)
            ->label(fn (?array $state): string => __('filament.page_section_editor.unavailable_section', [
                'type' => (string) ($state[self::TYPE_KEY] ?? ''),
            ]))
            ->schema([
                Hidden::make(self::INSTANCE_KEY),
                Hidden::make(self::TYPE_KEY),
                Toggle::make(self::ENABLED_KEY)
                    ->label(__('filament.page_section_editor.visible'))
                    ->default(true),
                Placeholder::make('unavailable_hint')
                    ->content(__('filament.page_section_editor.unavailable_helper')),
            ]);

        return $blocks;
    }

    /**
     * The Builder state for the saved draft.
     *
     * A body-only draft with content becomes one Rich text row, marked as the
     * legacy source; an edited or added sibling will carry its exact bytes into
     * the document. A body-only draft with no content, and an intentionally
     * empty document, both stay empty here.
     *
     * @return array<int, array{type: string, data: array<string, mixed>}>
     */
    public function builderState(): array
    {
        if ($this->document === null) {
            if (!filled($this->legacyBody)) {
                return [];
            }

            return [[
                'type' => self::blockName(RichTextSection::ID),
                'data' => [
                    self::INSTANCE_KEY => (string) Str::uuid(),
                    self::ENABLED_KEY  => true,
                    self::LEGACY_KEY   => true,
                    'html'             => $this->legacyBody,
                ],
            ]];
        }

        $state = [];

        foreach ($this->document as $instance) {
            if (!is_array($instance)) {
                continue;
            }

            $typeId = (string) ($instance['type'] ?? '');
            $type = $this->registry->find($typeId);
            $data = [
                self::INSTANCE_KEY => (string) ($instance['id'] ?? ''),
                self::ENABLED_KEY  => (bool) ($instance['enabled'] ?? true),
            ];

            if ($type instanceof SectionType) {
                $options = $instance['options'] ?? [];

                // A document saved before an option existed still shows the
                // field's own default for it.
                $state[] = [
                    'type' => self::blockName($typeId),
                    'data' => [...$data, ...SectionOptions::defaults($type), ...(is_array($options) ? $options : [])],
                ];

                continue;
            }

            // The provider is gone: show a named placeholder and keep the
            // server-owned payload out of the form entirely.
            $state[] = [
                'type' => self::UNAVAILABLE_BLOCK,
                'data' => [...$data, self::TYPE_KEY => $typeId],
            ];
        }

        return $state;
    }

    /**
     * The document this Builder state describes.
     *
     * Returns null when the page is still body-only and nothing about the
     * document changed: a metadata edit on an untouched legacy page must not
     * migrate it, and must not round-trip its HTML through the editor.
     *
     * @param array<int, mixed> $builderState
     *
     * @throws ValidationException
     */
    public function documentFrom(array $builderState): ?array
    {
        if ($this->document === null && $builderState === []) {
            // Deleting the only legacy row is an intentionally empty draft; a
            // page that never had one simply stays body-only.
            return filled($this->legacyBody) ? [] : null;
        }

        $instances = [];

        foreach ($builderState as $block) {
            if (!is_array($block)) {
                throw $this->invalid('filament.page_section_editor.invalid_document');
            }

            $blockName = $block['type'] ?? null;
            $data = $block['data'] ?? [];

            if (!is_string($blockName) || !is_array($data)) {
                throw $this->invalid('filament.page_section_editor.invalid_document');
            }

            $instances[] = $blockName === self::UNAVAILABLE_BLOCK
                ? $this->unavailableInstance($data)
                : $this->typedInstance($blockName, $data);
        }

        $this->assertUniqueInstances($instances);

        if ($this->document === null && $this->isUntouchedLegacy($instances)) {
            return null;
        }

        return $instances;
    }

    /**
     * Whether the submitted list still describes exactly the untouched legacy
     * page: one enabled Rich text row holding the server-owned bytes.
     *
     * @param array<int, array<string, mixed>> $instances
     */
    private function isUntouchedLegacy(array $instances): bool
    {
        if (!filled($this->legacyBody) || count($instances) !== 1) {
            return false;
        }

        $instance = $instances[0];

        return $instance['enabled'] === true
            && $instance['type'] === RichTextSection::ID
            && ($instance['options']['html'] ?? null) === $this->legacyBody;
    }

    /**
     * @param  array<string, mixed>                                                          $data
     * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
     */
    private function typedInstance(string $blockName, array $data): array
    {
        $typeId = self::typeIdForBlock($blockName);
        $type = $typeId === null ? null : $this->registry->find($typeId);

        // A new, invented type must never reach the document.
        if (!$type instanceof SectionType) {
            throw $this->invalid('filament.page_section_editor.unknown_type');
        }

        // A row the author just added has no identifier yet; one is minted
        // here rather than trusted from the browser.
        $id = $this->instanceId($data, required: false);
        $options = $this->formOptions(
            $type,
            Arr::except($data, [self::INSTANCE_KEY, self::ENABLED_KEY, self::TYPE_KEY, self::LEGACY_KEY]),
        );

        // An option the client left out is the field's default, exactly as the
        // editor would have submitted it.
        $options = [...SectionOptions::defaults($type), ...$options];

        $this->assertValidOptions($type, $options);

        return [
            'id'      => $id,
            'type'    => $type->id(),
            'enabled' => (bool) ($data[self::ENABLED_KEY] ?? true),
            'options' => $this->normalizeOptions($type, $options),
        ];
    }

    /**
     * An instance whose provider is unavailable keeps its server-owned payload,
     * position and visibility. The client may move it, hide it or remove it, and
     * nothing else.
     *
     * @param  array<string, mixed>                                                          $data
     * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
     */
    private function unavailableInstance(array $data): array
    {
        $id = $this->instanceId($data);
        $original = $this->originalInstance($id);

        if ($original === null) {
            throw $this->invalid('filament.page_section_editor.unknown_instance');
        }

        if (($data[self::TYPE_KEY] ?? null) !== $original['type']) {
            throw $this->invalid('filament.page_section_editor.unknown_instance');
        }

        // A placeholder carries no options. Anything extra is a payload the
        // client invented, and it is refused rather than merged.
        $extra = array_diff(array_keys($data), [self::INSTANCE_KEY, self::ENABLED_KEY, self::TYPE_KEY, self::LEGACY_KEY]);

        if ($extra !== []) {
            throw $this->invalid('filament.page_section_editor.unavailable_payload');
        }

        return [
            'id'      => $id,
            'type'    => $original['type'],
            'enabled' => (bool) ($data[self::ENABLED_KEY] ?? true),
            'options' => $original['options'],
        ];
    }

    /**
     * Bring the submitted option values into the shape the type stores.
     *
     * A RichEditor submits its own document tree rather than HTML, so it is
     * rendered to HTML here -- the one shape the sanitizer, the document and
     * the renderer all use.
     *
     * @param  array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function formOptions(SectionType $type, array $options): array
    {
        if ($type->id() === RichTextSection::ID && is_array($options['html'] ?? null)) {
            $options['html'] = RichContentRenderer::make($options['html'])->toHtml();
        }

        return $options;
    }

    /**
     * The saved instance with this ID, from this page's own draft.
     *
     * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}|null
     */
    private function originalInstance(string $id): ?array
    {
        foreach ($this->document ?? [] as $instance) {
            if (is_array($instance) && (string) ($instance['id'] ?? '') === $id) {
                $options = $instance['options'] ?? [];

                return [
                    'id'      => $id,
                    'type'    => (string) ($instance['type'] ?? ''),
                    'enabled' => (bool) ($instance['enabled'] ?? true),
                    'options' => is_array($options) ? $options : [],
                ];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function instanceId(array $data, bool $required = true): string
    {
        $id = $data[self::INSTANCE_KEY] ?? null;

        if ($id === null || $id === '') {
            if ($required) {
                throw $this->invalid('filament.page_section_editor.invalid_instance');
            }

            return (string) Str::uuid();
        }

        if (!is_string($id) || !Str::isUuid($id)) {
            throw $this->invalid('filament.page_section_editor.invalid_instance');
        }

        return $id;
    }

    /**
     * The rules are the fields' own, so the server checks what the editor
     * declares and nothing has to be restated on the type.
     *
     * @param array<string, mixed> $options
     *
     * @throws ValidationException
     */
    private function assertValidOptions(SectionType $type, array $options): void
    {
        $validator = Validator::make($options, SectionOptions::rules($type));

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'draft_sections' => collect($validator->errors()->all())->first() ?? __('filament.section_options_invalid'),
            ]);
        }

        // Only values the fields declare may reach the type's normalizer.
        if (array_diff(array_keys($options), SectionOptions::names($type)) !== []) {
            throw $this->invalid('filament.page_section_editor.invalid_options');
        }
    }

    /**
     * The exact server-owned bytes survive an untouched legacy row; anything
     * the author changed goes through the same normalizer as a new value.
     *
     * @param  array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function normalizeOptions(SectionType $type, array $options): array
    {
        if ($this->isGrandfathered($type, $options)) {
            return $options;
        }

        return $type->normalizeOptions($options);
    }

    /**
     * @param array<string, mixed> $options
     */
    private function isGrandfathered(SectionType $type, array $options): bool
    {
        return $this->document === null
            && $type->id() === RichTextSection::ID
            && filled($this->legacyBody)
            && ($options['html'] ?? null) === $this->legacyBody;
    }

    /**
     * @param array<int, array{id: string, type: string, enabled: bool, options: array<string, mixed>}> $instances
     */
    private function assertUniqueInstances(array $instances): void
    {
        $seen = [];

        foreach ($instances as $instance) {
            if (isset($seen[$instance['id']])) {
                throw $this->invalid('filament.page_section_editor.duplicate_instance');
            }

            $seen[$instance['id']] = true;
        }
    }

    private function invalid(string $translationKey): ValidationException
    {
        return ValidationException::withMessages([
            'draft_sections' => __($translationKey),
        ]);
    }

    /**
     * A rule that runs the whole submitted document through the adapter, for
     * the form to attach to its Builder field.
     */
    public static function validationRule(?Page $record): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
            try {
                self::forRecord($record)->documentFrom(is_array($value) ? $value : []);
            } catch (ValidationException $validationException) {
                $fail(collect($validationException->errors())->flatten()->first() ?? __('filament.page_section_editor.invalid_document'));
            }
        };
    }
}
