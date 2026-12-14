<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use Illuminate\Support\Str;

/**
 * Create section rows for a page at one stage from canonical document arrays.
 *
 * @param  array<int, array{id?: string, type: string, enabled?: bool, options?: array<string, mixed>}> $document
 * @return list<PageSection>
 */
function createPageSectionRows(Page $page, array $document, string $stage = PageSection::STAGE_DRAFT, ?PageRevision $revision = null): array
{
    $rows = [];

    foreach (array_values($document) as $order => $instance) {
        $id = $instance['id'] ?? null;

        if (!is_string($id) || $id === '' || PageSection::query()->whereKey($id)->exists()) {
            $id = (string) Str::uuid();
        }

        $rows[] = PageSection::create([
            'id'               => $id,
            'page_id'          => $page->id,
            'page_revision_id' => $revision?->id,
            'stage'            => $stage,
            'type'             => $instance['type'],
            'enabled'          => $instance['enabled'] ?? true,
            'sort_order'       => $order,
            'options'          => $instance['options'] ?? [],
        ]);
    }

    return $rows;
}

/**
 * The document form of a page's rows for one stage.
 *
 * @return array<int, array{id: string, type: string, enabled: bool, options: array<string, mixed>}>
 */
function pageSectionDocument(Page $page, string $stage = PageSection::STAGE_DRAFT): array
{
    $rows = $stage === PageSection::STAGE_PUBLISHED
        ? $page->publishedSections()->get()
        : $page->draftSections()->get();

    return PageSection::documentFromRows($rows);
}

/**
 * The document form of a revision's rows.
 *
 * @return array<int, array{id: string, type: string, enabled: bool, options: array<string, mixed>}>
 */
function pageRevisionSectionDocument(PageRevision $revision): array
{
    return PageSection::documentFromRows($revision->sections()->get());
}

/**
 * A page's section content ignoring row ids: the shape copied by publish and
 * restore.
 *
 * @param  iterable<PageSection>                                                                    $rows
 * @return list<array{type: string, enabled: bool, sort_order: int, options: array<string, mixed>}>
 */
function pageSectionContent(iterable $rows): array
{
    $content = [];

    foreach ($rows as $row) {
        $content[] = [
            'type'       => $row->type,
            'enabled'    => (bool) $row->enabled,
            'sort_order' => $row->sort_order,
            'options'    => $row->options,
        ];
    }

    return $content;
}
