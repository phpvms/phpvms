<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use Filament\Schemas\Components\Component;

/**
 * One kind of page section a provider can offer.
 *
 * A definition is PHP code, never data: it says what the type is called, which
 * options it accepts, how those options are validated and normalised, and which
 * trusted Blade view renders it. The registry only ever hands out definitions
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
     * @return array<int, Component>
     */
    public function fields(): array
    {
        return [];
    }

    /**
     * The option values a new instance starts with.
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        return [];
    }

    /**
     * Laravel validation rules for the options object, keyed by option name.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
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
