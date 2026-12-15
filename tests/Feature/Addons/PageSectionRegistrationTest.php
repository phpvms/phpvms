<?php

declare(strict_types=1);

use App\Contracts\Addons\AddonServiceProvider;
use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;

/**
 * A plain definition, so the test does not depend on the core types. Providers
 * declare classes, so the ID comes from the class rather than a constructor.
 */
class ProbePageSectionType extends SectionType
{
    public function id(): string
    {
        return 'probe.news';
    }

    public function label(): string
    {
        return 'Probe '.$this->id();
    }

    public function view(): string
    {
        return 'page-sections.news';
    }
}

class ProbeKeptSectionType extends ProbePageSectionType
{
    public function id(): string
    {
        return 'probe.kept';
    }
}

class ProbeHeroSectionType extends ProbePageSectionType
{
    public function id(): string
    {
        return 'probe.hero';
    }
}

class ProbeAlphaSectionType extends ProbePageSectionType
{
    public function id(): string
    {
        return 'alpha.hero';
    }
}

class ProbeBetaSectionType extends ProbePageSectionType
{
    public function id(): string
    {
        return 'beta.hero';
    }
}

/**
 * Stands in for an addon's provider. It has no manifest behind it, so it gives
 * itself a namespace instead of inferring one from a file path.
 */
trait ProbesPageSectionRegistration
{
    /*
     * Untyped on purpose: a provider is third-party code, and these tests feed
     * it a bad entry to prove the declaration is checked at run time.
     *
     * @var list<mixed>
     */
    public array $sectionTypes = [];

    protected function addonNamespace(): string
    {
        return 'probe-addon';
    }
}

class ProbePageSectionProvider extends AddonServiceProvider
{
    use ProbesPageSectionRegistration;

    public function registerPageSections(): array
    {
        return $this->sectionTypes;
    }
}

class ProbeDuplicatePageSectionProvider extends AddonServiceProvider
{
    use ProbesPageSectionRegistration;

    public function registerPageSections(): array
    {
        return [ProbeHeroSectionType::class, ProbeHeroSectionType::class];
    }
}

it('makes the section types an enabled addon declares available', function (): void {
    $provider = new ProbePageSectionProvider(app());
    $provider->sectionTypes = [ProbePageSectionType::class];
    $provider->boot();

    $registry = app(SectionRegistry::class);

    expect($registry->has('probe.news'))->toBeTrue()
        ->and($registry->find('probe.news'))->toBeInstanceOf(ProbePageSectionType::class);
});

it("drops an addon's types once it is disabled", function (): void {
    $provider = new ProbePageSectionProvider(app());
    $provider->sectionTypes = [ProbePageSectionType::class];
    $provider->boot();

    $registry = app(SectionRegistry::class);

    expect($registry->has('probe.news'))->toBeTrue();

    // Disabling an addon reloads the workers; this is the same catalog rebuilt
    // without that provider.
    $registry->forgetOwner('probe-addon');

    expect($registry->has('probe.news'))->toBeFalse();
});

it('registers no type when an addon declares a non-section entry', function (): void {
    $provider = new ProbePageSectionProvider(app());
    $provider->sectionTypes = [ProbeKeptSectionType::class, 'probe.broken'];
    $provider->boot();

    expect(app(SectionRegistry::class)->has('probe.kept'))->toBeFalse();
});

it('does not partially register a batch that holds a duplicate', function (): void {
    new ProbeDuplicatePageSectionProvider(app())->boot();

    $registry = app(SectionRegistry::class);

    expect($registry->has('probe.hero'))->toBeFalse()
        ->and($registry->conflicts())->toHaveKey('probe.hero');
});

it("resolves only the active theme's types", function (): void {
    $theme = 'alpha';

    app()->instance(SectionRegistry::class, new SectionRegistry(static function () use (&$theme): string {
        return $theme;
    }));

    $registry = app(SectionRegistry::class);
    $registry->registerForTheme('alpha', [ProbeAlphaSectionType::class], 'alpha');
    $registry->registerForTheme('beta', [ProbeBetaSectionType::class], 'beta');

    expect($registry->has('alpha.hero'))->toBeTrue()
        ->and($registry->has('beta.hero'))->toBeFalse();

    $theme = 'beta';

    expect($registry->has('alpha.hero'))->toBeFalse()
        ->and($registry->has('beta.hero'))->toBeTrue();
});
