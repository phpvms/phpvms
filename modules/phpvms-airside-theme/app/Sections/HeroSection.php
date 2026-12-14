<?php

declare(strict_types=1);

namespace Modules\PhpvmsAirsideTheme\Sections;

use App\Features\Pages\Sections\SectionType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * The landing hero: a title, a line of text and one or more calls to action.
 *
 * The section renders in the Airside home hero's own shell, so it inherits the
 * hero tokens (--vms-hero-*) and needs no colour choice of its own. Its options
 * live only in fields(): the defaults and the validation rules are the fields'
 * own, exactly like the core sections.
 */
class HeroSection extends SectionType
{
    public const string ID = 'airside.hero';

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return __('filament.page_section_editor.hero');
    }

    public function view(): string
    {
        return 'page-sections.hero';
    }

    public function fields(): array
    {
        return [
            TextInput::make('title')
                ->label(__('filament.page_section_editor.hero_title'))
                ->string()
                ->maxLength(120),

            Textarea::make('text')
                ->label(__('filament.page_section_editor.hero_text'))
                ->rows(3)
                ->maxLength(600),

            Repeater::make('buttons')
                ->label(__('filament.page_section_editor.hero_buttons'))
                ->helperText(__('filament.page_section_editor.hero_buttons_helper'))
                ->addActionLabel(__('filament.page_section_editor.hero_button_add'))
                ->default([])
                ->itemLabel(fn (array $state): ?string => filled($state['label'] ?? null)
                    ? (string) $state['label']
                    : null)
                ->schema([
                    TextInput::make('label')
                        ->label(__('filament.page_section_editor.hero_button_label'))
                        ->required()
                        ->maxLength(60),

                    TextInput::make('url')
                        ->label(__('filament.page_section_editor.hero_button_url'))
                        ->required()
                        ->maxLength(2048)
                        // Only a web address or a path on this site: a stored
                        // href must never be able to carry another scheme.
                        ->rules(['string', 'regex:~^(https?://|/)~i']),

                    Select::make('style')
                        ->label(__('filament.page_section_editor.hero_button_style'))
                        ->options([
                            'primary'   => __('filament.page_section_editor.hero_style_primary'),
                            'secondary' => __('filament.page_section_editor.hero_style_secondary'),
                        ])
                        ->default('primary')
                        ->required(),
                ]),
        ];
    }

    /**
     * Plain-text title and text, a list of usable buttons whatever keys the
     * repeater submitted, and no half-filled rows.
     */
    public function normalizeOptions(array $options): array
    {
        $buttons = [];

        foreach ((array) ($options['buttons'] ?? []) as $button) {
            if (!is_array($button)) {
                continue;
            }

            $label = trim(strip_tags((string) ($button['label'] ?? '')));
            $url = trim((string) ($button['url'] ?? ''));

            if ($label === '' || $url === '') {
                continue;
            }

            $buttons[] = [
                'label' => $label,
                'url'   => $url,
                'style' => ($button['style'] ?? 'secondary') === 'primary' ? 'primary' : 'secondary',
            ];
        }

        return [
            'title'   => trim(strip_tags((string) ($options['title'] ?? ''))),
            'text'    => trim(strip_tags((string) ($options['text'] ?? ''))),
            'buttons' => $buttons,
        ];
    }

    public function renderData(array $options, bool $preview): array
    {
        return [
            'title'   => (string) ($options['title'] ?? ''),
            'text'    => (string) ($options['text'] ?? ''),
            'buttons' => is_array($options['buttons'] ?? null) ? $options['buttons'] : [],
        ];
    }
}
