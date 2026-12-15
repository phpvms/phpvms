<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\Models\AddonManifest;
use App\Features\Hooks\FilterHook;
use Illuminate\Console\Attributes\Signature;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:make-filter', description: 'Create an addon filter-hook listener')]
#[Signature('addon:make-filter {registryId : The addon registry ID} {name : The listener class name} {filter : The filter hook point class}')]
class AddonMakeFilter extends AddonGeneratorCommand
{
    public function handle(): int
    {
        $addon = $this->addon();
        $class = $this->className();
        $filter = $this->targetClass('filter', FilterHook::class);

        if (!$addon instanceof AddonManifest || $class === null || $filter === null) {
            return self::FAILURE;
        }

        if ($this->write($addon, 'Hooks', $class, 'filter-listener', ['{{ target }}' => $filter]) === null) {
            return self::FAILURE;
        }

        $this->refreshInstructions();

        return self::SUCCESS;
    }
}
