<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;

/**
 * Raw HTML.
 *
 * The option is edited in a code editor and rendered exactly as the author
 * stored it: no escaping and no Blade compilation. It exists so an operator can
 * build layout the section fields do not model, using the theme's vms-* hook
 * classes (which are in the stylesheet, not generated from scanned markup).
 *
 * A theme may override the view, as Airside does for rich text.
 */
class HtmlSection extends SectionType
{
    public const string ID = 'core.html';

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return __('filament.page_section_editor.html');
    }

    public function view(): string
    {
        return 'page-sections.html';
    }

    public function fields(): array
    {
        return [
            CodeEditor::make('html')
                ->label(__('filament.page_section_editor.html_content'))
                ->helperText(__('filament.page_section_editor.html_helper').' '.__('filament.page_section_editor.placeholders_helper'))
                ->language(Language::Html)
                ->default(''),
        ];
    }

    public function normalizeOptions(array $options): array
    {
        return ['html' => (string) ($options['html'] ?? '')];
    }

    public function renderData(array $options, bool $preview): array
    {
        return ['html' => Placeholders::fill((string) ($options['html'] ?? ''))];
    }
}
