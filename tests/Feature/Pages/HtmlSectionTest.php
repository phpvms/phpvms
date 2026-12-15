<?php

declare(strict_types=1);

use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\Page;
use App\Models\PageSection;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Str;

require_once __DIR__.'/PageSectionTestSupport.php';

function htmlSection(): SectionType
{
    $type = app(SectionRegistry::class)->find('core.html');

    if (!$type instanceof SectionType) {
        throw new RuntimeException('core.html is not registered.');
    }

    return $type;
}

/**
 * The three feature blocks the stock Airside home page shows under the hero.
 */
function featureBlocksMarkup(): string
{
    return <<<'HTML'
        <section class="vms-landing-stories" aria-label="Why fly with us">
            <article class="vms-story">
                <p class="vms-story-label">01 / Dispatch</p>
                <h3>Flight planning, built in.</h3>
                <p>Select routes, prep your flight, and follow the briefing to the runway.</p>
            </article>
            <article class="vms-story">
                <p class="vms-story-label">02 / Tracking</p>
                <h3>Every mile matters.</h3>
                <p>Track flights and build your pilot record through ACARS.</p>
            </article>
            <article class="vms-story">
                <p class="vms-story-label">03 / Community</p>
                <h3>Fly with a crew.</h3>
                <p>Group flights, events, and a worldwide pilot community.</p>
            </article>
        </section>
        HTML;
}

it('registers core.html with a single code editor field', function (): void {
    $type = htmlSection();

    expect($type->view())->toBe('page-sections.html')
        ->and($type->label())->not->toBe('')
        ->and($type->fields())->toHaveCount(1);

    $field = $type->fields()[0];

    expect($field)->toBeInstanceOf(CodeEditor::class);

    if (!$field instanceof CodeEditor) {
        throw new RuntimeException('core.html must edit its HTML in a code editor.');
    }

    expect($field->getName())->toBe('html')
        ->and($field->getLanguage())->toBe(Language::Html);

    $blocks = collect(SectionFormState::blocks())
        ->map(fn ($block): string => $block->getName())
        ->all();

    expect($blocks)->toContain(SectionFormState::blockName('core.html'));
});

it('saves an HTML section through the editor adapter', function (): void {
    $saved = SectionFormState::fromDocument(null)->documentFrom([[
        'type' => SectionFormState::blockName('core.html'),
        'data' => [
            SectionFormState::INSTANCE_KEY => (string) Str::uuid(),
            SectionFormState::ENABLED_KEY  => true,
            'html'                         => '<section class="vms-landing-stories">Raw</section>',
        ],
    ]]);

    expect($saved)->toHaveCount(1)
        ->and($saved[0]['type'])->toBe('core.html')
        ->and($saved[0]['options']['html'])->toBe('<section class="vms-landing-stories">Raw</section>');
});

it('renders the stored HTML as it is, unescaped and uncompiled', function (): void {
    $type = htmlSection();

    $markup = featureBlocksMarkup().'<script>window.probe = "{{ $nope }}";</script>';

    $data = $type->renderData($type->normalizeOptions(['html' => $markup]), false);
    $html = view($type->view(), $data)->render();

    expect($html)->toContain(featureBlocksMarkup())
        ->and($html)->toContain('<script>window.probe = "{{ $nope }}";</script>')
        ->and($html)->toContain('vms-story-label');
});

it('keeps the Airside feature block styles in the stylesheet, not just utilities', function (): void {
    $css = (string) file_get_contents(base_path('modules/phpvms-airside-theme/resources/css/airside.css'));

    // Stored HTML is never scanned by Tailwind, so anything the blocks need
    // has to live in the theme stylesheet as a vms-* hook.
    expect($css)->toContain('.vms-landing-stories')
        ->and($css)->toContain('.vms-story')
        ->and($css)->toContain('.vms-story-label')
        ->and($css)->toContain('.vms-story h3')
        ->and($css)->toContain('.vms-story p:not(.vms-story-label)');
});

it('shows pasted feature blocks on a published page under Airside', function (): void {
    $this->withoutVite();
    updateSetting('general.theme', 'airside');
    Theme::set('airside');

    $page = Page::factory()->published()->claiming('/features')->create(['body' => null]);

    createPageSectionRows($page, [[
        'type'    => 'core.html',
        'options' => ['html' => featureBlocksMarkup()],
    ]], PageSection::STAGE_PUBLISHED);

    $this->get('/features')
        ->assertOk()
        ->assertSee('01 / Dispatch')
        ->assertSee('02 / Tracking')
        ->assertSee('03 / Community')
        ->assertSee('vms-story-label', false);
});
