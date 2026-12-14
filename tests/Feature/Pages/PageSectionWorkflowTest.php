<?php

declare(strict_types=1);

use App\Contracts\Addons\AddonServiceProvider;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\NavigationItem;
use App\Models\News;
use App\Models\Page;
use App\Models\PageSection;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Forms\Components\TextInput;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Str;
use Livewire\Livewire;

require_once __DIR__.'/PageSectionTestSupport.php';

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

/**
 * A test-only provider definition, so a type can be switched off and back on in
 * one request.
 */
class WorkflowSectionType extends SectionType
{
    public function id(): string
    {
        return 'workflow.spotlight';
    }

    public function label(): string
    {
        return 'Workflow spotlight';
    }

    public function view(): string
    {
        return 'page-sections.news';
    }

    public function fields(): array
    {
        return [
            TextInput::make('heading')->string()->maxLength(120),
            TextInput::make('count')->integer()->minValue(1)->maxValue(5)->default(2),
        ];
    }

    public function normalizeOptions(array $options): array
    {
        return ['heading' => $options['heading'] ?? null, 'count' => (int) ($options['count'] ?? 2)];
    }
}

class WorkflowSectionProvider extends AddonServiceProvider
{
    protected function addonNamespace(): string
    {
        return 'workflow-probe';
    }

    public function registerPageSections(): array
    {
        return [WorkflowSectionType::class];
    }
}

/**
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function workflowSection(string $type, array $options, bool $enabled = true, ?string $id = null): array
{
    return [
        'id'      => $id ?? (string) Str::uuid(),
        'type'    => $type,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

/**
 * @return array<int, array{type: string, data: array<string, mixed>}>
 */
function workflowEditorState(Page $page): array
{
    /** @var array<int, array{type: string, data: array<string, mixed>}> $state */
    $state = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->get('data')['draft_sections'];

    return array_values($state);
}

it('takes the owner from a homepage draft to live news without another publish', function (): void {
    $this->withoutVite();
    updateSetting('general.theme', 'airside');
    Theme::set('airside');

    Livewire::test(ListPages::class)->call('createHomepageDraft')->assertHasNoActionErrors();

    $home = Page::where('path', '/')->sole();

    // Add a second News instance, so the draft has two independently configured
    // feeds plus the starter paragraph.
    $state = workflowEditorState($home);
    $state[] = ['type' => SectionFormState::blockName('core.news'), 'data' => [
        SectionFormState::INSTANCE_KEY => (string) Str::uuid(),
        SectionFormState::ENABLED_KEY  => true,
        'heading'                      => 'SECOND-FEED',
        'count'                        => 1,
    ]];

    Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
        ->fillForm(['draft_sections' => $state])
        ->call('save')
        ->assertHasNoFormErrors();

    $home->refresh();

    expect($home->draftSections()->count())->toBe(3);

    // Move the new feed above the starter one and hide the starter one.
    $state = workflowEditorState($home);
    $starter = $state[1];
    $starter['data'][SectionFormState::ENABLED_KEY] = false;
    $starter['data']['heading'] = 'HIDDEN-FEED';

    $state = [$state[0], $state[2], $starter];

    Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
        ->fillForm(['draft_sections' => $state])
        ->call('save')
        ->assertHasNoFormErrors();

    $home->refresh();
    $saved = $home->draftSections()->get();

    expect($saved[1]->options['heading'])->toBe('SECOND-FEED')
        ->and($saved[1]->enabled)->toBeTrue()
        ->and($saved[2]->options['heading'])->toBe('HIDDEN-FEED')
        ->and($saved[2]->enabled)->toBeFalse();

    // Preview shows the enabled feed's empty hint, and nothing from the hidden one.
    $this->get(route('frontend.pages.preview', ['page' => $home->id]))
        ->assertOk()
        ->assertSee('SECOND-FEED')
        ->assertSee(__('filament.page_section_editor.news_empty_preview'))
        ->assertDontSee('HIDDEN-FEED');

    // Publish, then add two news items: the next requests show both without
    // another publish.
    Livewire::test(EditPage::class, ['record' => $home->getRouteKey()])
        ->callAction('publish')
        ->assertNotified();

    News::factory()->create(['subject' => 'FIRST-LIVE-ITEM', 'body' => 'Body', 'created_at' => now()->subDay()]);

    auth()->logout();

    $this->get('/')->assertOk()->assertSee('SECOND-FEED')->assertSee('FIRST-LIVE-ITEM');

    News::factory()->create(['subject' => 'SECOND-LIVE-ITEM', 'body' => 'Body', 'created_at' => now()]);

    $this->get('/')->assertOk()->assertSee('SECOND-LIVE-ITEM');
});

it('keeps a published page reachable while its menu entry stays hidden', function (): void {
    $this->withoutVite();
    updateSetting('general.theme', 'airside');
    Theme::set('airside');

    $page = Page::factory()->published()->claiming('/about')->create([
        'name' => 'About',
        'body' => null,
    ]);

    createPageSectionRows($page, [
        workflowSection('core.rich-text', ['html' => '<p>ABOUT-TEXT</p>']),
    ], PageSection::STAGE_PUBLISHED);

    NavigationItem::factory()->forPage($page)->create(['label' => 'HIDDEN-MENU', 'visible' => false]);

    auth()->logout();

    $response = $this->get('/about')->assertOk()->assertSee('ABOUT-TEXT');

    expect($response->getContent())->not->toContain('HIDDEN-MENU');
});

it('restores an instance exactly when its provider comes back', function (): void {
    $registry = app(SectionRegistry::class);

    // The provider is enabled and the page is saved through the real editor.
    new WorkflowSectionProvider(app())->boot();

    expect($registry->has('workflow.spotlight'))->toBeTrue();

    $page = Page::factory()->create(['draft_body' => null]);

    $spotlightId = (string) Str::uuid();
    $newsId = (string) Str::uuid();

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['draft_sections' => [
            ['type' => SectionFormState::blockName('workflow.spotlight'), 'data' => [
                SectionFormState::INSTANCE_KEY => $spotlightId,
                SectionFormState::ENABLED_KEY  => true,
                'heading'                      => 'SPOTLIGHT',
                'count'                        => 3,
            ]],
            ['type' => SectionFormState::blockName('core.news'), 'data' => [
                SectionFormState::INSTANCE_KEY => $newsId,
                SectionFormState::ENABLED_KEY  => true,
                'heading'                      => 'NEWS',
                'count'                        => 2,
            ]],
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();
    $original = pageSectionDocument($page)[0];

    expect($original['type'])->toBe('workflow.spotlight')
        ->and($original['id'])->toBe($spotlightId)
        ->and($original['options'])->toBe(['heading' => 'SPOTLIGHT', 'count' => 3]);

    // The provider is disabled, as it would be on the next worker after a
    // disable: the instance becomes an unavailable placeholder.
    $registry->forgetOwner('workflow-probe');

    $state = workflowEditorState($page);

    expect($state[0]['type'])->toBe(SectionFormState::UNAVAILABLE_BLOCK)
        ->and($state[0]['data'][SectionFormState::TYPE_KEY])->toBe('workflow.spotlight');

    // Saving a change to the sibling must not touch the opaque instance.
    $state[1]['data']['heading'] = 'NEWS EDITED';

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['draft_sections' => $state])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();
    $saved = pageSectionDocument($page);

    expect($saved[0])->toBe($original)
        ->and($saved[1]['options']['heading'])->toBe('NEWS EDITED');

    // Reactivate the provider: the instance is editable again with its exact
    // options and its position.
    new WorkflowSectionProvider(app())->boot();

    $state = workflowEditorState($page);

    expect($state[0]['type'])->toBe(SectionFormState::blockName('workflow.spotlight'))
        ->and($state[0]['data'][SectionFormState::INSTANCE_KEY])->toBe($spotlightId)
        ->and($state[0]['data']['heading'])->toBe('SPOTLIGHT')
        ->and($state[0]['data']['count'])->toBe(3);
});
