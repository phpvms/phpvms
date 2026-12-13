<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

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

            $options = $instance['options'] ?? [];
            $sections->push([
                'id'   => (string) ($instance['id'] ?? ''),
                'type' => $type,
                'view' => $type->view(),
                'data' => $type->renderData(is_array($options) ? $options : [], $this->preview),
            ]);
        }

        return $sections;
    }

    public function render(): View
    {
        return view('components.page-sections');
    }
}
