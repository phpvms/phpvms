<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Filesystem;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:make', description: 'Create a loadable phpVMS addon')]
#[Signature('addon:make {name : The addon name}')]
class AddonMake extends Command
{
    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));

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

        $root = (string) config('addons.paths.root');
        $path = $root.'/'.$slug;

        if (!Filesystem::isWithin($root, $path)) {
            $this->components->error('The generated path would escape the addon root.');

            return self::FAILURE;
        }

        if (File::exists($path)) {
            $this->components->error(sprintf('Refusing to overwrite existing addon [%s].', $path));

            return self::FAILURE;
        }

        $namespace = 'Modules\\'.$studly;
        $provider = $namespace.'\\Providers\\'.$studly.'ServiceProvider';
        $values = [
            '{{ name_json }}'             => json_encode($name, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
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
}
