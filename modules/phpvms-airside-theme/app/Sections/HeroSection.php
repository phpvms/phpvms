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
            TextInput::make('eyebrow')
                ->label(__('filament.page_section_editor.hero_eyebrow'))
                ->helperText(__('filament.page_section_editor.hero_eyebrow_helper'))
                ->string()
                ->maxLength(80),

            // Multi-line and HTML so the second line can use the stock hero's
            // accent: a <span> inside the title, styled by the theme's
            // `.vms-landing-title span` rule.
            Textarea::make('title')
                ->label(__('filament.page_section_editor.hero_title'))
                ->helperText(__('filament.page_section_editor.hero_title_helper'))
                ->rows(3)
                ->maxLength(500),

            Textarea::make('text')
                ->label(__('filament.page_section_editor.hero_text'))
                ->helperText(__('filament.page_section_editor.hero_text_helper'))
                ->rows(3)
                ->maxLength(1000),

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
     * The eyebrow as plain text; title and text kept as the HTML the author
     * wrote; a list of usable buttons whatever keys the repeater submitted; and
     * no half-filled rows.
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
            'eyebrow' => trim(strip_tags((string) ($options['eyebrow'] ?? ''))),
            'title'   => trim((string) ($options['title'] ?? '')),
            'text'    => trim((string) ($options['text'] ?? '')),
            'buttons' => $buttons,
        ];
    }

    public function renderData(array $options, bool $preview): array
    {
        return [
            'eyebrow' => (string) ($options['eyebrow'] ?? ''),
            'title'   => (string) ($options['title'] ?? ''),
            'text'    => (string) ($options['text'] ?? ''),
            'buttons' => is_array($options['buttons'] ?? null) ? $options['buttons'] : [],
        ];
    }
}
