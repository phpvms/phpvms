<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\Models\AddonManifest;
use Illuminate\Console\Attributes\Signature;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:make-settings', description: 'Create an addon settings class')]
#[Signature('addon:make-settings {registryId : The addon registry ID} {name : The settings class name}')]
class AddonMakeSettings extends AddonGeneratorCommand
{
    public function handle(): int
    {
        $addon = $this->addon();
        $class = $this->className();

        if (!$addon instanceof AddonManifest || $class === null) {
            return self::FAILURE;
        }

        if ($this->write($addon, 'Settings', $class, 'settings') === null) {
            return self::FAILURE;
        }

        $this->components->info(sprintf('Next: return [%s\\Settings\\%s::class] from the addon provider registerSettings() method.', $addon->namespace, $class));
        $this->refreshInstructions();

        return self::SUCCESS;
    }
}
