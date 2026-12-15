<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Features\Addons\Models\AddonManifest;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'addon:make-policy', description: 'Create an addon model policy')]
#[Signature('addon:make-policy {registryId : The addon registry ID} {name : The policy class name} {model : The model class}')]
class AddonMakePolicy extends AddonGeneratorCommand
{
    public function handle(): int
    {
        $addon = $this->addon();
        $class = $this->className();
        $model = $this->targetClass('model', Model::class);

        if (!$addon instanceof AddonManifest || $class === null || $model === null) {
            return self::FAILURE;
        }

        if ($this->write($addon, 'Policies', $class, 'policy', ['{{ target }}' => $model]) === null) {
            return self::FAILURE;
        }

        $this->refreshInstructions();

        return self::SUCCESS;
    }
}
