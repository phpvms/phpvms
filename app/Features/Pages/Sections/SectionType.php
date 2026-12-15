<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use Filament\Forms\Components\Field;

/**
 * One kind of page section a provider can offer.
 *
 * A definition is PHP code, never data: it says what the type is called, which
 * options it accepts (as Filament fields, which carry the defaults and the
 * validation), how those options are normalised, and which trusted Blade view
 * renders it. The registry only ever hands out definitions
 * that came from core, an enabled addon or the active theme, so the view name
 * is server-owned and the renderer does not have to trust the stored document.
 */
abstract class SectionType
{
    public const string AUDIENCE_PUBLIC = 'public';

    public const string AUDIENCE_PRIVATE = 'private';

    /**
     * The stable, namespaced type ID stored in the document, e.g. `core.news`.
     */
    abstract public function id(): string;

    /**
     * The label the editor shows for this type.
     */
    abstract public function label(): string;

    /**
     * The trusted Blade view that renders this section.
     *
     * A theme may override the same view name through normal theme view
     * lookup; the definition and its options stay this type's. Core view paths
     * are the fallback when the active theme ships no override.
     */
    abstract public function view(): string;

    /**
     * The Filament fields for this type's options, keyed the way the options
     * object is keyed.
     *
     * The fields are also the option contract: their defaults are the values a
     * new instance starts with, and their validation rules are what the server
     * checks on save. A type does not declare either anywhere else.
     *
     * @return array<int, Field>
     */
    public function fields(): array
    {
        return [];
    }

    /**
     * Cast and clean validated options into the shape the view expects.
     *
     * @param  array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function normalizeOptions(array $options): array
    {
        return $options;
    }

    /**
     * The data the view receives, loaded at render time.
     *
     * @param  array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function renderData(array $options, bool $preview): array
    {
        return ['options' => $options];
    }

    /**
     * The page audiences this type may appear in. Public-capable types list
     * both; a type that only makes sense for signed-in visitors lists private.
     *
     * @return list<string>
     */
    public function audiences(): array
    {
        return [self::AUDIENCE_PUBLIC, self::AUDIENCE_PRIVATE];
    }

    public function supportsAudience(string $audience): bool
    {
        return in_array($audience, $this->audiences(), true);
    }
}
