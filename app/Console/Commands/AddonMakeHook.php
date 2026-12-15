<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\Models\AddonManifest;
use App\Features\Hooks\RenderHook;
use Illuminate\Console\Attributes\Signature;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:make-hook', description: 'Create an addon render-hook listener')]
#[Signature('addon:make-hook {registryId : The addon registry ID} {name : The listener class name} {hook : The render hook point class}')]
class AddonMakeHook extends AddonGeneratorCommand
{
    public function handle(): int
    {
        $addon = $this->addon();
        $class = $this->className();
        $hook = $this->targetClass('hook', RenderHook::class);

        if (!$addon instanceof AddonManifest || $class === null || $hook === null) {
            return self::FAILURE;
        }

        if ($this->write($addon, 'Hooks', $class, 'render-listener', ['{{ target }}' => $hook]) === null) {
            return self::FAILURE;
        }

        $this->refreshInstructions();

        return self::SUCCESS;
    }
}
