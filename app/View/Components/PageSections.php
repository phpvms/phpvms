<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Features\Pages\Sections\SectionOptions;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\PageService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;
use Illuminate\View\Factory as ViewFactory;
use Throwable;

/**
 * The one renderer for a page's sections, shared by every theme.
 *
 * It owns the decisions a theme must not have to repeat: a stage with no
 * section rows falls back to the stage's HTML body; disabled and unavailable
 * instances are skipped before any data is loaded; and the definitions are
 * resolved from the same catalog the editor uses.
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
    public static function wrapperFor(Page $page, bool $preview = false): string
    {
        if ($page->path !== PageService::ROOT_PATH) {
            return 'pages.index';
        }

        $hasRows = $preview
            ? $page->draftSections()->exists()
            : $page->publishedSections()->exists();

        if (!$hasRows) {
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
     * The section rows for the stage being rendered, in order.
     *
     * @return Collection<int, PageSection>
     */
    public function rows(): Collection
    {
        return $this->preview
            ? $this->page->draftSections()->get()
            : $this->page->publishedSections()->get();
    }

    /**
     * Whether this stage renders the HTML body instead of sections: a page with
     * no section rows keeps using the body of its stage.
     */
    public function usesBody(): bool
    {
        return $this->rows()->isEmpty();
    }

    /**
     * The HTML body of the stage being rendered.
     */
    public function body(): ?string
    {
        return $this->preview ? $this->page->draft_body : $this->page->body;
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
        $registry = app(SectionRegistry::class);
        $audience = $this->page->public ? SectionType::AUDIENCE_PUBLIC : SectionType::AUDIENCE_PRIVATE;
        $sections = collect();

        foreach ($this->rows() as $row) {
            if (!$row->enabled) {
                continue;
            }

            $type = $registry->find((string) $row->type);

            // Unknown means the provider was disabled or its theme replaced.
            if (!$type instanceof SectionType || !$type->supportsAudience($audience)) {
                continue;
            }

            $options = $row->options;

            // An option an older document never stored still renders with the
            // default its field declares.
            $options = [...SectionOptions::defaults($type), ...$options];

            $sections->push([
                'id'   => (string) $row->id,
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
