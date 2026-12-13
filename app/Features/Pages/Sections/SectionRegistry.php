<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use Closure;
use Igaster\LaravelTheme\Facades\Theme;
use Throwable;

/**
 * The catalog of section types the editor and the renderer can use.
 *
 * Three sources feed it: core, enabled addons (through
 * `AddonServiceProvider::registerPageSections()`) and the active theme. Addon
 * and core definitions are global; theme definitions are keyed by the theme
 * that owns them and only resolve while that theme is the effective frontend
 * theme, so an installed-but-inactive theme cannot put its types in the editor
 * or the page.
 *
 * The first definition of an ID wins. A later claim is recorded as a conflict
 * and changes nothing: a bad provider must not be able to replace a working
 * type, and a batch of definitions is applied whole or not at all.
 *
 * Bound as a singleton for the life of a process. Enabling, disabling or
 * switching a provider restarts the workers, which is what re-runs the
 * registrations; {@see forgetOwner()} and {@see forgetTheme()} exist for that
 * boundary and for tests.
 */
final class SectionRegistry
{
    /**
     * Definitions available in every request.
     *
     * @var array<string, SectionType>
     */
    private array $definitions = [];

    /**
     * Definitions owned by one theme, resolved only for the effective theme.
     *
     * @var array<string, array<string, SectionType>>
     */
    private array $themeDefinitions = [];

    /**
     * Which provider registered a global definition.
     *
     * @var array<string, string>
     */
    private array $owners = [];

    /**
     * Rejected claims, by type ID, with the provider that made them.
     *
     * @var array<string, string>
     */
    private array $conflicts = [];

    /**
     * @param (Closure(): string)|null $themeName Resolves the effective frontend theme name.
     */
    public function __construct(private readonly ?Closure $themeName = null) {}

    /**
     * Register one definition. Returns false and records the conflict when the
     * ID is already claimed; the existing definition is left alone.
     */
    public function register(SectionType $type, string $owner = 'core'): bool
    {
        $id = $type->id();

        if (!$this->isValid($type)) {
            $this->conflicts[$id] = $owner;

            return false;
        }

        if (isset($this->definitions[$id])) {
            $this->conflicts[$id] = $owner;

            return false;
        }

        $this->definitions[$id] = $type;
        $this->owners[$id] = $owner;

        return true;
    }

    /**
     * Register a batch whole or not at all.
     *
     * @param array<int, mixed> $types
     */
    public function registerAll(array $types, string $owner = 'core'): bool
    {
        $batch = [];

        foreach ($types as $type) {
            if (!$type instanceof SectionType || !$this->isValid($type)) {
                $this->conflicts[$type instanceof SectionType ? $type->id() : 'invalid'] = $owner;

                return false;
            }

            $id = $type->id();

            if (isset($this->definitions[$id]) || isset($batch[$id])) {
                $this->conflicts[$id] = $owner;

                return false;
            }

            $batch[$id] = $type;
        }

        foreach ($batch as $id => $type) {
            $this->definitions[$id] = $type;
            $this->owners[$id] = $owner;
        }

        return true;
    }

    /**
     * Register definitions that belong to a theme. They resolve only while that
     * theme is the effective frontend theme, and they never replace a global
     * definition of the same ID.
     *
     * @param array<int, mixed> $types
     */
    public function registerForTheme(string $theme, array $types, ?string $owner = null): bool
    {
        $owner ??= $theme;
        $batch = [];

        foreach ($types as $type) {
            if (!$type instanceof SectionType || !$this->isValid($type)) {
                $this->conflicts[$type instanceof SectionType ? $type->id() : 'invalid'] = $owner;

                return false;
            }

            $id = $type->id();

            if (isset($this->definitions[$id]) || isset($this->themeDefinitions[$theme][$id]) || isset($batch[$id])) {
                $this->conflicts[$id] = $owner;

                return false;
            }

            $batch[$id] = $type;
        }

        foreach ($batch as $id => $type) {
            $this->themeDefinitions[$theme][$id] = $type;
        }

        return true;
    }

    /**
     * Drop every definition a provider contributed. A disable or an uninstall
     * lands here on the next process.
     */
    public function forgetOwner(string $owner): void
    {
        foreach ($this->owners as $id => $registeredOwner) {
            if ($registeredOwner === $owner) {
                unset($this->definitions[$id], $this->owners[$id]);
            }
        }
    }

    /**
     * Drop every definition registered for one theme.
     */
    public function forgetTheme(string $theme): void
    {
        unset($this->themeDefinitions[$theme]);
    }

    /**
     * The rejected claims, keyed by type ID.
     *
     * @return array<string, string>
     */
    public function conflicts(): array
    {
        return $this->conflicts;
    }

    /**
     * The effective frontend theme name, as the definition lookup sees it.
     */
    public function effectiveTheme(): string
    {
        if ($this->themeName instanceof Closure) {
            return (string) ($this->themeName)();
        }

        return self::resolveFrontendTheme();
    }

    /**
     * Every definition that resolves in this request, keyed by type ID.
     *
     * @return array<string, SectionType>
     */
    public function all(): array
    {
        return [...$this->definitions, ...$this->themeTypes()];
    }

    /**
     * The definitions that may appear in a page of this audience, keyed by ID.
     *
     * @return array<string, SectionType>
     */
    public function forAudience(string $audience): array
    {
        return array_filter(
            $this->all(),
            fn (SectionType $type): bool => $type->supportsAudience($audience),
        );
    }

    /**
     * The definition for an ID, or null when no enabled provider supplies it.
     */
    public function find(string $id): ?SectionType
    {
        return $this->definitions[$id] ?? $this->themeTypes()[$id] ?? null;
    }

    public function has(string $id): bool
    {
        return $this->find($id) instanceof SectionType;
    }

    /**
     * The resolved theme definitions, minus any ID a global definition already
     * holds (the core type keeps its data and validation contract).
     *
     * @return array<string, SectionType>
     */
    private function themeTypes(): array
    {
        $theme = $this->effectiveTheme();

        if ($theme === '' || !isset($this->themeDefinitions[$theme])) {
            return [];
        }

        return array_diff_key($this->themeDefinitions[$theme], $this->definitions);
    }

    /**
     * Structural checks every definition has to pass before it may join the
     * catalog: a namespaced ID and a plain-view-name view.
     */
    private function isValid(SectionType $type): bool
    {
        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*(?:\.[a-z0-9]+(?:-[a-z0-9]+)*)+$/', $type->id()) === 1
            && preg_match('/^[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*$/', $type->view()) === 1;
    }

    /**
     * The configured frontend theme in admin, the active one on the frontend.
     *
     * The admin panel must not change which types an author can pick based on
     * the admin theme, and a frontend request has already resolved its theme by
     * the time a page renders.
     */
    public static function resolveFrontendTheme(): string
    {
        $configured = (string) config('themes.default', '');

        try {
            if (filament()->isServing()) {
                return (string) setting('general.theme', $configured);
            }
        } catch (Throwable) {
            // No panel, no settings store: fall through to the active theme.
        }

        try {
            $active = (string) Theme::get();
        } catch (Throwable) {
            $active = '';
        }

        if ($active !== '') {
            return $active;
        }

        try {
            return (string) setting('general.theme', $configured);
        } catch (Throwable) {
            return $configured;
        }
    }
}
