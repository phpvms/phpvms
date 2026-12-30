<?php

namespace App\Filament\Resources\Subfleets\Pages;

use App\Features\AdminTabs\AdminTabs;
use App\Features\AdminTabs\Livewire\AddonTabPanel;
use App\Filament\Actions\Drawer;
use App\Filament\Actions\ExportAction;
use App\Filament\Actions\ImportAction;
use App\Filament\Exports\AircraftExporter;
use App\Filament\Exports\SubfleetExporter;
use App\Filament\Imports\SubfleetImporter;
use App\Filament\Resources\Subfleets\Schemas\SubfleetForm;
use App\Filament\Resources\Subfleets\SubfleetResource;
use App\Models\Aircraft;
use App\Models\Subfleet;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Override;

class ListSubfleets extends ListRecords
{
    protected static string $resource = SubfleetResource::class;

    /** The open addon tab; null is the list. `tab` is taken by the table's own tabs. */
    #[Url(as: 'addon')]
    public ?string $addonTab = null;

    /** With addon tabs (`FilterAdminPageTabs`), the list becomes the first tab. */
    #[Override]
    public function content(Schema $schema): Schema
    {
        $content = parent::content($schema);
        $addonTabs = AdminTabs::for(static::class);

        if ($addonTabs === []) {
            return $content;
        }

        // The '' key is what a null $addonTab selects.
        $tabs = ['' => Tab::make(trans_choice('common.subfleet', 2))
            ->icon(SubfleetResource::getNavigationIcon())
            ->extraAttributes(['class' => 'fi-sc-tabs-tab--flush'])
            ->schema($content->getComponents(withHidden: true))];

        foreach ($addonTabs as $key => $tab) {
            $tabs += [$key => Tab::make($tab->label)
                ->icon($tab->iconOrDefault())
                ->badge($tab->badge)
                ->schema([
                    Livewire::make(AddonTabPanel::class, ['page' => static::class, 'tab' => $key])
                        ->key(AddonTabPanel::class.'-'.$key),
                ])];
        }

        return $content->components([
            Tabs::make()
                ->key('addonTabs')
                ->livewireProperty('addonTab')
                ->contained(false)
                ->tabs($tabs),
        ]);
    }

    /** An unknown or hidden `?addon=` falls back to the list. */
    #[Override]
    protected function getViewData(): array
    {
        if (!isset(AdminTabs::for(static::class)[$this->addonTab ?? ''])) {
            $this->addonTab = null;
        }

        return parent::getViewData();
    }

    /** The table draws the action modals, so an addon tab needs its own for the header actions. */
    #[Override]
    public function getFooter(): ?View
    {
        return $this->addonTab === null ? null : view('filament.shared.action-modals');
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make('import')
                ->importer(SubfleetImporter::class),

            ExportAction::make('export')
                ->exporter(SubfleetExporter::class),

            ExportAction::make('exportAllAircraft')
                ->label(__('filament.export_all_aircraft'))
                ->modalHeading(__('filament.export_all_aircraft'))
                ->exporter(AircraftExporter::class)
                ->authorize(fn (): bool => Gate::allows('viewAny', Aircraft::class))
                // Without this the action would export the subfleet table.
                ->modifyQueryUsing(fn (): Builder => AircraftExporter::modifyQuery(Aircraft::query())),

            Drawer::configure(
                CreateAction::make()
                    ->modal()
                    ->createAnother(false)
                    ->icon(Phosphor::PlusCircleLight)
                    ->successRedirectUrl(fn (Subfleet $record): string => SubfleetResource::getUrl('edit', ['record' => $record])),
                SubfleetForm::createFields(),
            ),
        ];
    }
}
