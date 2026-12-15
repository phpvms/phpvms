<?php

declare(strict_types=1);

use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;

/**
 * A minimal definition, so the registry can be exercised without core types.
 *
 * @param list<string> $audiences
 */
function sectionTypeDefinition(string $id, string $view = 'page-sections.news', array $audiences = []): SectionType
{
    return new class($id, $view, $audiences) extends SectionType
    {
        /**
         * @param list<string> $audiences
         */
        public function __construct(
            private readonly string $typeId,
            private readonly string $viewName,
            private readonly array $audiences,
        ) {}

        public function id(): string
        {
            return $this->typeId;
        }

        public function label(): string
        {
            return 'Probe '.$this->typeId;
        }

        public function view(): string
        {
            return $this->viewName;
        }

        public function audiences(): array
        {
            return $this->audiences === [] ? parent::audiences() : $this->audiences;
        }
    };
}

it('resolves a namespaced type id', function (): void {
    $registry = new SectionRegistry();
    $type = sectionTypeDefinition('acme.latest-news');

    expect($registry->register($type, 'acme'))->toBeTrue()
        ->and($registry->has('acme.latest-news'))->toBeTrue()
        ->and($registry->find('acme.latest-news'))->toBe($type)
        ->and(array_keys($registry->all()))->toBe(['acme.latest-news']);
});

it('reports a duplicate and preserves the first definition', function (): void {
    $registry = new SectionRegistry();
    $first = sectionTypeDefinition('core.news');
    $second = sectionTypeDefinition('core.news', 'page-sections.other-news');

    expect($registry->register($first, 'core'))->toBeTrue()
        ->and($registry->register($second, 'evil'))->toBeFalse()
        ->and($registry->find('core.news'))->toBe($first)
        ->and($registry->conflicts())->toBe(['core.news' => 'evil']);
});

it('returns no match for an unknown id', function (): void {
    $registry = new SectionRegistry();
    $registry->register(sectionTypeDefinition('core.news'));

    expect($registry->find('core.unknown'))->toBeNull()
        ->and($registry->has('core.unknown'))->toBeFalse();
});

it('rejects a definition whose view name is not a trusted view', function (): void {
    $registry = new SectionRegistry();

    expect($registry->register(sectionTypeDefinition('core.evil', '../../etc/passwd'), 'acme'))->toBeFalse()
        ->and($registry->register(sectionTypeDefinition('core.evil', '/tmp/evil'), 'acme'))->toBeFalse()
        ->and($registry->register(sectionTypeDefinition('not-namespaced'), 'acme'))->toBeFalse()
        ->and($registry->all())->toBe([]);
});

it('accepts a namespaced view name and keeps the rest of the batch', function (): void {
    $registry = new SectionRegistry();
    $namespaced = sectionTypeDefinition('acme.notice', 'acme::page-sections.notice');
    $plain = sectionTypeDefinition('acme.hero');

    expect($registry->registerAll([$namespaced, $plain], 'acme'))->toBeTrue()
        ->and($registry->find('acme.notice'))->toBe($namespaced)
        ->and($registry->find('acme.hero'))->toBe($plain);
});

it('registers a batch whole or not at all', function (): void {
    $registry = new SectionRegistry();
    $registry->register(sectionTypeDefinition('core.news'));

    expect($registry->registerAll([
        sectionTypeDefinition('acme.tours'),
        sectionTypeDefinition('core.news'),
    ], 'acme'))->toBeFalse();

    expect($registry->find('acme.tours'))->toBeNull()
        ->and($registry->find('core.news'))->not->toBeNull()
        ->and($registry->conflicts())->toBe(['core.news' => 'acme']);
});

it('filters definitions by page audience', function (): void {
    $registry = new SectionRegistry();
    $registry->register(sectionTypeDefinition('core.news'));
    $registry->register(sectionTypeDefinition('core.members', 'page-sections.members', [SectionType::AUDIENCE_PRIVATE]));

    expect(array_keys($registry->forAudience(SectionType::AUDIENCE_PUBLIC)))->toBe(['core.news'])
        ->and(array_keys($registry->forAudience(SectionType::AUDIENCE_PRIVATE)))->toBe(['core.news', 'core.members']);
});

it('resolves theme definitions only for the effective frontend theme', function (): void {
    $theme = 'alpha';
    $registry = new SectionRegistry(static function () use (&$theme): string {
        return $theme;
    });

    $registry->registerForTheme('alpha', [sectionTypeDefinition('alpha.hero')], 'alpha');
    $registry->registerForTheme('beta', [sectionTypeDefinition('beta.hero')], 'beta');

    expect($registry->find('alpha.hero'))->not->toBeNull()
        ->and($registry->find('beta.hero'))->toBeNull();

    $theme = 'beta';

    expect($registry->find('alpha.hero'))->toBeNull()
        ->and($registry->find('beta.hero'))->not->toBeNull();
});

it('keeps a core definition when the active theme claims the same id', function (): void {
    $registry = new SectionRegistry(static fn (): string => 'airside');
    $core = sectionTypeDefinition('core.news');
    $registry->register($core, 'core');

    $registry->registerForTheme('airside', [sectionTypeDefinition('core.news', 'page-sections.theme-news')], 'airside');

    expect($registry->find('core.news'))->toBe($core);
});

it('binds one registry for the whole request', function (): void {
    expect(app(SectionRegistry::class))->toBe(app(SectionRegistry::class));
});
