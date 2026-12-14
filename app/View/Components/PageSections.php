<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Features\Pages\Sections\SectionOptions;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Models\Page;
use App\Services\PageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\Factory as ViewFactory;
use Throwable;

/**
 * The one renderer for a page's sections, shared by every theme.
 *
 * It owns the decisions a theme must not have to repeat: a null document means
 * "render the legacy body", an empty one means "render nothing"; disabled and
 * unavailable instances are skipped before any data is loaded; and the
 * definitions are resolved from the same catalog the editor uses.
 *
 * Nothing is cached. News is queried here, at render time, so a new item shows
 * up on the next request without another publish.
 */
class PageSections extends Component
{
    public function __construct(
        public readonly Page $page,
        public readonly bool $preview = false,
    ) {}

    /**
     * The page template to render in.
     *
     * A section-based Home uses the theme's landing shell when it ships one
     * (`pages.home`); every other page, and every theme without that shell,
     * keeps the ordinary page template. Body-only pages never change shape.
     */
    public static function wrapperFor(Page $page): string
    {
        if ($page->path !== PageService::ROOT_PATH || $page->sections === null) {
            return 'pages.index';
        }

        return self::themeShipsLandingShell() ? 'pages.home' : 'pages.index';
    }

    /**
     * Whether the active theme provides the landing-shell page template.
     *
     * Asked of the view finder rather than a fixed list, so a theme gains the
     * shell by shipping the template and nothing here has to know its name.
     */
    private static function themeShipsLandingShell(): bool
    {
        try {
            app(ViewFactory::class)->getFinder()->find('pages.home');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * The stored document for the stage being rendered.
     *
     * Preview stages the draft on the model in memory before the view is built;
     * this only reads it, so nothing is ever saved by rendering.
     *
     * @return array<int, mixed>|null
     */
    public function document(): ?array
    {
        return $this->preview ? $this->page->draft_sections : $this->page->sections;
    }

    /**
     * Whether this stage still renders the legacy body.
     */
    public function usesBody(): bool
    {
        return $this->document() === null;
    }

    /**
     * The instances that render here, in order, with their data already loaded.
     *
     * `availability` says a type's provider is gone and keeps a named
     * placeholder in the editor; on the public page the instance is skipped.
     *
     * @return Collection<int, array{id: string, type: SectionType, view: view-string, data: array<string, mixed>}>
     */
    public function sections(): Collection
    {
        $document = $this->document();

        if ($document === null) {
            return collect();
        }

        $registry = app(SectionRegistry::class);
        $audience = $this->page->public ? SectionType::AUDIENCE_PUBLIC : SectionType::AUDIENCE_PRIVATE;
        $sections = collect();

        foreach ($document as $instance) {
            if (!is_array($instance) || !(bool) ($instance['enabled'] ?? false)) {
                continue;
            }

            $id = (string) ($instance['type'] ?? '');
            $type = $registry->find($id);

            // Unknown means the provider was disabled or its theme replaced.
            if (!$type instanceof SectionType || !$type->supportsAudience($audience)) {
                continue;
            }

            $options = is_array($instance['options'] ?? null) ? $instance['options'] : [];

            // An option an older document never stored still renders with the
            // default its field declares.
            $options = [...SectionOptions::defaults($type), ...$options];

            $sections->push([
                'id'   => (string) ($instance['id'] ?? ''),
                'type' => $type,
                'view' => $type->view(),
                'data' => $type->renderData($options, $this->preview),
            ]);
        }

        return $sections;
    }

    public function render(): View
    {
        return view('components.page-sections');
    }
}
