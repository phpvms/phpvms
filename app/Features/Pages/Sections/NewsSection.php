<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use App\Features\Dashboard\Livewire\LatestNews;
use App\Models\News;
use Filament\Forms\Components\TextInput;
use Illuminate\Database\Eloquent\Collection;

/**
 * The current news feed.
 *
 * Nothing about the feed is stored with the page: the options say which items to
 * show, and the query runs at render time, so a new item appears on the next
 * request without another publish. The bounded query and the plain-text excerpt
 * are the dashboard widget's, so both surfaces read the same way.
 */
class NewsSection extends SectionType
{
    public const string ID = 'core.news';

    public const int DEFAULT_COUNT = 3;

    public const int MAX_COUNT = 10;

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return __('filament.page_section_editor.news');
    }

    public function view(): string
    {
        return 'page-sections.news';
    }

    public function fields(): array
    {
        return [
            TextInput::make('heading')
                ->label(__('filament.page_section_editor.news_heading'))
                ->helperText(__('filament.page_section_editor.news_heading_helper'))
                ->string()
                ->maxLength(120),

            TextInput::make('count')
                ->label(__('filament.page_section_editor.news_count'))
                ->helperText(__('filament.page_section_editor.news_count_helper'))
                ->integer()
                ->minValue(1)
                ->maxValue(self::MAX_COUNT)
                ->default(self::DEFAULT_COUNT),
        ];
    }

    public function defaults(): array
    {
        return [
            'heading' => null,
            'count'   => self::DEFAULT_COUNT,
        ];
    }

    public function rules(): array
    {
        return [
            'heading' => ['nullable', 'string', 'max:120'],
            'count'   => ['required', 'integer', 'min:1', 'max:'.self::MAX_COUNT],
        ];
    }

    /**
     * The heading is plain text and the count is a bounded integer regardless of
     * what a client posted.
     */
    public function normalizeOptions(array $options): array
    {
        $heading = trim(strip_tags((string) ($options['heading'] ?? '')));

        return [
            'heading' => $heading === '' ? null : $heading,
            'count'   => (int) ($options['count'] ?? self::DEFAULT_COUNT),
        ];
    }

    public function renderData(array $options, bool $preview): array
    {
        $count = (int) ($options['count'] ?? self::DEFAULT_COUNT);
        $count = min(max($count, 1), self::MAX_COUNT);

        return [
            'heading' => $options['heading'] ?? null,
            'news'    => $this->items($count),
            'preview' => $preview,
        ];
    }

    /**
     * @return Collection<int, News>
     */
    private function items(int $count): Collection
    {
        return LatestNews::items($count);
    }
}
