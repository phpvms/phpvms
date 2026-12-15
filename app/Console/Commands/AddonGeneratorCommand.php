<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Models\AddonManifest;
use App\Features\Addons\Support\ManifestParser;
use App\Models\Addon;
use App\Support\Filesystem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

abstract class AddonGeneratorCommand extends Command
{
    public function __construct(
        private readonly AddonRegistry $addonRegistry,
        private readonly ManifestParser $manifestParser,
    ) {
        parent::__construct();
    }

    protected function addon(string $argument = 'registryId'): ?AddonManifest
    {
        $registryId = (string) $this->argument($argument);
        $addon = $this->addonRegistry->all()
            ->first(fn (Addon $candidate): bool => $candidate->registry_id === $registryId);

        if (!$addon instanceof Addon) {
            $this->components->error(sprintf('Addon registry ID [%s] was not found.', $registryId));

            return null;
        }

        $manifest = $this->manifestParser->parse($addon->getPath());

        if (!$manifest instanceof AddonManifest) {
            $this->components->error(sprintf('Addon registry ID [%s] has no loadable manifest.json and composer.json.', $registryId));

            return null;
        }

        return $manifest;
    }

    protected function className(string $argument = 'name'): ?string
    {
        $input = trim((string) $this->argument($argument));

        if ($input === '' || str_contains($input, '/') || str_contains($input, '\\') || str_contains($input, '..')) {
            $this->components->error('Class names must not contain a path or namespace.');

            return null;
        }

        $class = Str::studly($input);

        if ($class === '' || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class) !== 1) {
            $this->components->error(sprintf('[%s] is not a valid class name.', $input));

            return null;
        }

        return $class;
    }

    /**
     * @param  class-string|''   $contract
     * @return class-string|null
     */
    protected function targetClass(string $argument, string $contract = ''): ?string
    {
        $class = ltrim(trim((string) $this->argument($argument)), '\\');

        if ($class === '' || !class_exists($class)) {
            $this->components->error(sprintf('Target class [%s] does not exist.', $class));

            return null;
        }

        if ($contract !== '' && !is_a($class, $contract, true)) {
            $this->components->error(sprintf('Target class [%s] must extend %s.', $class, $contract));

            return null;
        }

        return $class;
    }

    /**
     * @param array<string, string> $replacements
     */
    protected function write(AddonManifest $addon, string $directory, string $class, string $stub, array $replacements = []): ?string
    {
        $path = $addon->autoloadPath.'/'.$directory.'/'.$class.'.php';

        if (!Filesystem::isWithin($addon->path, $path)) {
            $this->components->error('The generated path would escape the addon directory.');

            return null;
        }

        if (File::exists($path)) {
            $this->components->error(sprintf('Refusing to overwrite existing file [%s].', $path));

            return null;
        }

        $stubPath = resource_path('stubs/addons/'.$stub.'.stub');

        if (!File::isFile($stubPath)) {
            $this->components->error(sprintf('Generator stub [%s] is missing.', $stubPath));

            return null;
        }

        $contents = File::get($stubPath);
        $values = [
            '{{ namespace }}' => $addon->namespace.'\\'.str_replace('/', '\\', $directory),
            '{{ class }}'     => $class,
            ...$replacements,
        ];

        $contents = str_replace(array_keys($values), array_values($values), $contents);

        // A class named like one of the stub's imports cannot be loaded.
        preg_match_all('/^use\s+([\w\\\\]+)(?:\s+as\s+(\w+))?;/m', $contents, $imports, PREG_SET_ORDER);

        foreach ($imports as $import) {
            $imported = ($import[2] ?? '') !== '' ? $import[2] : class_basename($import[1]);

            if (strcasecmp($imported, $class) === 0) {
                $this->components->error(sprintf('[%s] clashes with an import in the generated file. Choose another class name.', $class));

                return null;
            }
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $contents);

        $this->components->info(sprintf('Created [%s].', $path));

        return $path;
    }

    protected function refreshInstructions(): void
    {
        $this->components->info('Next: run `php artisan addons:cache`, then restart long-running workers.');
    }

    protected function addProvider(AddonManifest $addon, string $provider): bool
    {
        $path = ManifestParser::manifestPath($addon->path);

        if ($path === null) {
            $this->components->error('The addon manifest could not be found.');

            return false;
        }

        $data = File::json($path);
        $providers = array_values(array_filter((array) ($data['providers'] ?? []), is_string(...)));

        if (!in_array($provider, $providers, true)) {
            $data['providers'] = [...$providers, $provider];
            File::put($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
        }

        return true;
    }
}
