<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\Models\AddonManifest;
use Illuminate\Console\Attributes\Signature;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:make-listener', description: 'Create an addon event listener')]
#[Signature('addon:make-listener {registryId : The addon registry ID} {name : The listener class name} {event : The event class}')]
class AddonMakeListener extends AddonGeneratorCommand
{
    public function handle(): int
    {
        $addon = $this->addon();
        $class = $this->className();
        $event = $this->targetClass('event');

        if (!$addon instanceof AddonManifest || $class === null || $event === null) {
            return self::FAILURE;
        }

        if ($this->write($addon, 'Listeners', $class, 'event-listener', ['{{ target }}' => $event]) === null) {
            return self::FAILURE;
        }

        $this->refreshInstructions();

        return self::SUCCESS;
    }
}
