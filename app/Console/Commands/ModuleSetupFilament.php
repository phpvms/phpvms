<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\Models\AddonManifest;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Concerns\PromptsForMissingInput;
use Illuminate\Contracts\Console\PromptsForMissingInput as PromptsForMissingInputContract;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:setup-filament', description: 'Add Filament support to an addon')]
#[Signature('addon:setup-filament {registryId : The addon registry ID}')]
class ModuleSetupFilament extends AddonGeneratorCommand implements PromptsForMissingInputContract
{
    use PromptsForMissingInput;

    public function handle(): int
    {
        $addon = $this->addon();

        if (!$addon instanceof AddonManifest) {
            return self::FAILURE;
        }

        $class = 'AdminPanelProvider';
        $provider = $addon->namespace.'\\Providers\\Filament\\'.$class;

        if ($this->write($addon, 'Providers/Filament', $class, 'admin-panel-provider') === null) {
            return self::FAILURE;
        }

        if (!$this->addProvider($addon, $provider)) {
            return self::FAILURE;
        }

        $this->refreshInstructions();

        return self::SUCCESS;
    }
}
