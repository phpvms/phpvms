<?php

declare(strict_types=1);

namespace App\Features\Pages\Sections;

use Filament\Forms\Components\RichEditor;

/**
 * Editorial HTML.
 *
 * The editor writes HTML, but nothing about the submitted string is trusted:
 * every value that arrives as a change is run through the same sanitizer
 * Filament uses for its own rich content, and the view outputs the stored HTML
 * as data rather than compiling it.
 */
class RichTextSection extends SectionType
{
    public const string ID = 'core.rich-text';

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return __('filament.page_section_editor.rich_text');
    }

    public function view(): string
    {
        return 'page-sections.rich-text';
    }

    public function fields(): array
    {
        return [
            RichEditor::make('html')
                ->label(__('filament.page_section_editor.rich_text_content'))
                // The option is stored as HTML, not as the editor's JSON
                // document, so the renderer and the sanitizer see one shape.
                ->json(false)
                ->required(),
        ];
    }

    public function defaults(): array
    {
        return ['html' => ''];
    }

    public function rules(): array
    {
        return ['html' => ['required', 'string']];
    }

    /**
     * Sanitize a changed value with Filament's HTML sanitizer.
     *
     * The adapter keeps exact server-owned bytes for legacy content that was
     * never edited; this runs only on a deliberate change or a new value.
     */
    public function normalizeOptions(array $options): array
    {
        return [
            'html' => str((string) ($options['html'] ?? ''))->sanitizeHtml()->toString(),
        ];
    }

    public function renderData(array $options, bool $preview): array
    {
        return ['html' => (string) ($options['html'] ?? '')];
    }
}
