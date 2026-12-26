<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Models\AddonManifest;
use App\Features\Addons\Support\AddonRoots;
use App\Features\Addons\Support\ManifestParser;
use App\Models\Addon;
use App\Support\Filesystem;
use Composer\Package\Loader\ValidatingArrayLoader;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:make', description: 'Create a loadable phpVMS addon')]
#[Signature('addon:make {registryId : The registry ID (author/package)} {name : The addon display name}')]
class AddonMake extends Command
{
    public function __construct(
        private readonly AddonRegistry $addonRegistry,
        private readonly ManifestParser $manifestParser,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $registryId = (string) $this->argument('registryId');
        $name = trim((string) $this->argument('name'));

        $registryIdError = substr_count($registryId, '/') === 1
            ? ValidatingArrayLoader::hasPackageNamingError($registryId)
            : 'The registry ID must contain one author/package separator.';

        if ($registryIdError !== null) {
            $this->components->error('Invalid registry ID: '.$registryIdError);

            return self::FAILURE;
        }

        if ($name === '' || str_contains($name, '/') || str_contains($name, '\\') || str_contains($name, '..')) {
            $this->components->error('Addon names must not contain a path.');

            return self::FAILURE;
        }

        $slug = Str::kebab($name);
        $studly = Str::studly($name);

        if ($slug === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $studly) !== 1) {
            $this->components->error(sprintf('[%s] is not a valid addon name.', $name));

            return self::FAILURE;
        }

        $root = AddonRoots::root();
        $path = $root.'/'.keyed_str(strtolower($registryId));

        if (!Filesystem::isWithin($root, $path)) {
            $this->components->error('The generated path would escape the addon root.');

            return self::FAILURE;
        }

        if (File::exists($path)) {
            $this->components->error(sprintf('Refusing to overwrite existing addon [%s].', $path));

            return self::FAILURE;
        }

        $namespace = 'Modules\\'.$studly;
        $known = $this->knownAddons();

        if (in_array($registryId, array_column($known, 'registryId'), true)) {
            $this->components->error(sprintf('Addon registry ID [%s] already exists.', $registryId));

            return self::FAILURE;
        }

        // addons.namespace is unique, so a clash would break discovery.
        if (in_array(strtolower($namespace), array_map(strtolower(...), array_column($known, 'namespace')), true)) {
            $this->components->error(sprintf('Addon namespace [%s] is already used. Choose another name.', $namespace));

            return self::FAILURE;
        }

        $provider = $namespace.'\\Providers\\'.$studly.'ServiceProvider';
        $values = [
            '{{ name_json }}'             => json_encode($name, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            '{{ registry_id_json }}'      => json_encode($registryId, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            '{{ slug }}'                  => $slug,
            '{{ namespace }}'             => $namespace,
            '{{ namespace_prefix_json }}' => json_encode($namespace.'\\', JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            '{{ provider_json }}'         => json_encode($provider, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            '{{ class }}'                 => $studly.'ServiceProvider',
        ];

        foreach ([
            'manifest' => $path.'/manifest.json',
            'composer' => $path.'/composer.json',
            'provider' => $path.'/app/Providers/'.$studly.'ServiceProvider.php',
        ] as $stub => $target) {
            $source = resource_path('stubs/addons/'.$stub.'.stub');

            if (!File::isFile($source)) {
                $this->components->error(sprintf('Generator stub [%s] is missing.', $source));
                File::deleteDirectory($path);

                return self::FAILURE;
            }

            File::ensureDirectoryExists(dirname($target));
            File::put($target, str_replace(array_keys($values), array_values($values), File::get($source)));
        }

        $this->components->info(sprintf('Created addon [%s].', $path));
        $this->components->info('Next: open Admin > Add-ons, enable the addon, run `php artisan addons:cache`, then restart long-running workers.');

        return self::SUCCESS;
    }

    /**
     * @return list<array{registryId: ?string, namespace: string}>
     */
    private function knownAddons(): array
    {
        $known = $this->addonRegistry->all()
            ->map(fn (Addon $addon): array => ['registryId' => $addon->registry_id, 'namespace' => (string) $addon->namespace])
            ->values()
            ->all();

        foreach ([AddonRoots::root(), AddonRoots::bundledSource()] as $root) {
            foreach (is_dir($root) ? File::directories($root) : [] as $directory) {
                $manifest = $this->manifestParser->parse($directory);

                if ($manifest instanceof AddonManifest) {
                    $known[] = ['registryId' => $manifest->registryId, 'namespace' => $manifest->namespace];
                }
            }
        }

        return $known;
    }
}
