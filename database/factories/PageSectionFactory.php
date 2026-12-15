<?php

declare(strict_types=1);

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Database\Factories;

use App\Contracts\Factory;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use Illuminate\Support\Str;

/**
 * @extends Factory<PageSection>
 */
class PageSectionFactory extends Factory
{
    /**
     * @var class-string<PageSection>
     */
    protected $model = PageSection::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id'               => (string) Str::uuid(),
            'page_id'          => Page::factory(),
            'page_revision_id' => null,
            'stage'            => PageSection::STAGE_DRAFT,
            'type'             => 'core.news',
            'enabled'          => true,
            'sort_order'       => 0,
            'options'          => ['heading' => null, 'count' => 3],
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['stage' => PageSection::STAGE_DRAFT]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['stage' => PageSection::STAGE_PUBLISHED]);
    }

    public function revision(PageRevision|int|null $revision = null): static
    {
        return $this->state(fn (): array => [
            'stage'            => PageSection::STAGE_REVISION,
            'page_revision_id' => $revision instanceof PageRevision ? $revision->id : $revision,
        ]);
    }
}
