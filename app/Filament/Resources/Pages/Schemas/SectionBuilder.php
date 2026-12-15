<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;

/**
 * The page-sections Builder.
 *
 * The unavailable placeholder is a real block so a stored instance whose
 * provider is gone still renders, keeps its position and survives a save. It
 * must never be added by hand, so it is filtered out of the block picker --
 * the only place the editor offers blocks to add.
 */
class SectionBuilder extends Builder
{
    /**
     * @return array<Block>
     */
    public function getBlockPickerBlocks(): array
    {
        return array_values(array_filter(
            parent::getBlockPickerBlocks(),
            static fn (Block $block): bool => $block->getName() !== SectionFormState::UNAVAILABLE_BLOCK,
        ));
    }
}
