<?php

declare(strict_types=1);

namespace App\Filament\Actions;

/**
 * Keeps the arguments the page set, over any sent with the request.
 */
trait KeepsServerArguments
{
    /**
     * @param array<string, mixed> $arguments
     */
    public function mergeArguments(array $arguments): static
    {
        return $this->arguments([...$arguments, ...$this->arguments ?? []]);
    }
}
