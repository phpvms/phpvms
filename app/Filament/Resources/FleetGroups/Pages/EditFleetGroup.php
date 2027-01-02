<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\Pages;

use App\Filament\Concerns\HasRelationManagerTabs;
use App\Filament\Concerns\HasSaveBar;
use App\Filament\Resources\FleetGroups\FleetGroupResource;
use App\Models\FleetGroup;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Text;
use Override;

class EditFleetGroup extends EditRecord
{
    use HasRelationManagerTabs;
    use HasSaveBar;

    protected static string $resource = FleetGroupResource::class;

    /** Ends on the group's name; Filament adds the page label, which the heading already says. */
    #[Override]
    public function getBreadcrumbs(): array
    {
        /** @var FleetGroup $record */
        $record = $this->getRecord();

        return [
            ...$this->getResourceBreadcrumbs(),
            $record->name,
        ];
    }

    /** Says why there is no delete button. */
    protected function contentHeader(): array
    {
        /** @var FleetGroup $record */
        $record = $this->getRecord();

        return [
            Text::make(__('filament.fleet_groups.in_use'))
                ->icon(Phosphor::InfoLight)
                ->visible(fn (): bool => $record->isInUse()),
        ];
    }

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }

    protected function saveBarDeleteAction(): ?Action
    {
        return DeleteAction::make()
            ->icon(Phosphor::TrashLight)
            ->hidden(fn (FleetGroup $record): bool => $record->isInUse());
    }
}
