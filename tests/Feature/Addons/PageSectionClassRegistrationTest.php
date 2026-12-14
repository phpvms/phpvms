<?php

declare(strict_types=1);

use App\Contracts\Addons\AddonServiceProvider;
use App\Features\Addons\Models\AddonBootCache;
use App\Features\Addons\Support\BootCache;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\Addon;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Role;
use App\Models\User;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;

require_once __DIR__.'/../Pages/PageSectionTestSupport.php';

/**
 * A minimal section type a provider can hand over by class name.
 */
class ClassListedSection extends SectionType
{
    public function id(): string
    {
        return 'probe.listed';
    }

    public function label(): string
    {
        return 'Probe listed section';
    }

    public function view(): string
    {
        return 'page-sections.rich-text';
    }

    public function fields(): array
    {
        return [RichEditor::make('html')->json(false)->required()];
    }

    public function normalizeOptions(array $options): array
    {
        return ['html' => (string) ($options['html'] ?? '')];
    }

    public function renderData(array $options, bool $preview): array
    {
        return ['html' => (string) ($options['html'] ?? '')];
    }
}

/**
 * Declares its sections the way an addon does: a list of class names.
 */
class ClassListedProvider extends AddonServiceProvider
{
    /** @var list<class-string> */
    public static array $sections = [];

    protected function addonNamespace(): string
    {
        return 'probe-listed';
    }

    public function registerPageSections(): array
    {
        return self::$sections;
    }
}

/**
 * Put a provider in the enabled boot cache with an addon row behind it, so the
 * provider boots as third-party addon code and can be quarantined.
 */
function classListedAddon(string $provider): Addon
{
    $path = sys_get_temp_dir().'/page-section-class-'.uniqid('', true);
    File::ensureDirectoryExists($path);

    config(['probe.class_path' => $path]);

    app(BootCache::class)->write([AddonBootCache::fromArray([
        'name'          => 'Probe Listed',
        'alias'         => 'probe-listed',
        'type'          => 'module',
        'registry_id'   => 'acme/probe-listed',
        'version'       => '1.0.0',
        'namespace'     => 'ProbeAddon',
        'providers'     => [$provider],
        'path'          => $path,
        'autoload_path' => '',
        'layout'        => 'app',
        'enabled'       => true,
    ])]);

    $admin = User::factory()->create();
    $admin->assignRole(Role::create(['name' => Role::superAdminName(), 'guard_name' => 'web']));

    return Addon::factory()->create([
        'name'      => 'Probe Listed',
        'namespace' => 'ProbeAddon',
        'enabled'   => true,
    ]);
}

beforeEach(function (): void {
    ClassListedProvider::$sections = [];
});

it('registers the section types a provider lists by class name', function (): void {
    classListedAddon(ClassListedProvider::class);
    ClassListedProvider::$sections = [ClassListedSection::class];

    app()->register(ClassListedProvider::class);

    expect(app(SectionRegistry::class)->has('probe.listed'))->toBeTrue();
});

it('shows a class-registered section in the builder and renders it', function (): void {
    $this->withoutVite();
    classListedAddon(ClassListedProvider::class);
    ClassListedProvider::$sections = [ClassListedSection::class];

    app()->register(ClassListedProvider::class);

    $blocks = collect(SectionFormState::blocks())
        ->map(fn ($block): string => $block->getName())
        ->all();

    expect($blocks)->toContain(SectionFormState::blockName('probe.listed'));

    $page = Page::factory()->published()->claiming('/probe-section')->create(['body' => null]);

    createPageSectionRows($page, [[
        'type'    => 'probe.listed',
        'options' => ['html' => '<p>PROBE-SECTION-TEXT</p>'],
    ]], PageSection::STAGE_PUBLISHED);

    $this->get('/probe-section')->assertOk()->assertSee('PROBE-SECTION-TEXT');
});

it('quarantines the addon when a listed class is not a section type', function (): void {
    Notification::fake();

    $addon = classListedAddon(ClassListedProvider::class);
    ClassListedProvider::$sections = [stdClass::class];

    app()->register(ClassListedProvider::class);

    expect(app(SectionRegistry::class)->has('probe.listed'))->toBeFalse()
        ->and($addon->refresh()->enabled)->toBeFalse();

    Notification::assertSentTo(
        User::query()->firstOrFail(),
        DatabaseNotification::class,
        fn (DatabaseNotification $notification): bool => str_contains((string) $notification->toDatabase(User::query()->firstOrFail())['body'], 'registerPageSections'),
    );
});

it('registers none of the types when one class in the list is not a section type', function (): void {
    Notification::fake();

    classListedAddon(ClassListedProvider::class);
    ClassListedProvider::$sections = [ClassListedSection::class, stdClass::class];

    app()->register(ClassListedProvider::class);

    expect(app(SectionRegistry::class)->has('probe.listed'))->toBeFalse();
});
