<?php

declare(strict_types=1);

use App\Filament\Resources\Pireps\PirepResource;
use App\Filament\Resources\Pireps\RelationManagers\CommentsRelationManager;
use App\Filament\Resources\Pireps\RelationManagers\FaresRelationManager as PirepFaresRelationManager;
use App\Filament\Resources\Pireps\RelationManagers\FieldValuesRelationManager as PirepFieldValuesRelationManager;
use App\Filament\Resources\Pireps\RelationManagers\TransactionsRelationManager;
use App\Models\Airport;
use App\Models\Typerating;
use App\Models\User;
use App\Services\PermissionRegistry;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\Pages\ViewRecord;
use Filament\Resources\RelationManagers\RelationGroup;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\Contracts\Editable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/*
 * Every action a view-only admin can run must be named here because it changes
 * nothing. A new action fails this test until it checks a permission.
 */
const READ_ONLY_ACTIONS = [
    'checkUpdates', 'export', 'exportAllAircraft', 'exportAllFlights', 'exportCsv', 'download', 'view', 'view_file', 'peek',
    'repository', 'probe', 'overrides', 'userfields', 'invites', 'details', 'pirepfields',
    'cancel', 'openDocs', 'preview', 'reorderRecords', 'filter', 'applyFilters', 'resetFilters',
    'openColumnManager', 'applyTableColumnManager',
];

/**
 * @return list<string>|null what the current user can do, or null when the mount was refused
 */
function writableThings(?object $component): ?array
{
    if ($component === null) {
        return null;
    }

    $found = [];
    $actions = method_exists($component, 'getCachedHeaderActions') ? $component->getCachedHeaderActions() : [];

    if (method_exists($component, 'getTable')) {
        $table = $component->getTable();
        $record = $table->getRecords()->first();
        $actions = [...$actions, ...$table->getHeaderActions(), ...$table->getToolbarActions()];

        if ($record) {
            foreach ($table->getRecordActions() as $recordAction) {
                $actions[] = $recordAction->record($record);
            }

            foreach ($table->getColumns() as $column) {
                if ($column instanceof Column && $column instanceof Editable && !$column->record($record)->isDisabled()) {
                    $found[] = 'column '.$column->getName();
                }
            }
        }

        if ($table->isReorderable()) {
            $found[] = 'reorder';
        }
    }

    while ($actions !== []) {
        $action = array_shift($actions);

        if ($action instanceof ActionGroup) {
            $actions = [...$actions, ...array_values($action->getActions())];

            continue;
        }

        if (!in_array($action->getName(), READ_ONLY_ACTIONS, true) && $action->isAuthorized() && !$action->isHidden()) {
            $found[] = $action->getName();
        }
    }

    return $found;
}

it('offers a view-only admin nothing that changes data', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createPirep()->save();
    Airport::factory()->create();
    Typerating::create(['name' => 'B737', 'type' => 'B737']);

    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setServingStatus();
    Model::preventLazyLoading(false);

    $viewer = User::factory()->create();
    foreach (app(PermissionRegistry::class)->all() as $name) {
        if (str_starts_with($name, 'view:')) {
            $viewer->givePermissionTo($name);
        }
    }
    $this->actingAs($viewer->fresh());

    $panel = Filament::getPanel('admin');
    $targets = [];

    foreach ($panel->getPages() as $page) {
        $targets[] = [$page, []];
    }

    // Embedded by the PIREP view's own blade, so getRelations() does not list them.
    $managers = array_fill_keys([
        CommentsRelationManager::class, PirepFaresRelationManager::class,
        PirepFieldValuesRelationManager::class, TransactionsRelationManager::class,
    ], PirepResource::class);

    foreach ($panel->getResources() as $resource) {
        foreach ($resource::getPages() as $registration) {
            $page = $registration->getPage();

            if (!is_a($page, CreateRecord::class, true) && !is_a($page, EditRecord::class, true)) {
                $record = is_a($page, ViewRecord::class, true) ? $resource::getModel()::query()->first() : null;
                $targets[] = [$page, $record ? ['record' => $record->getKey()] : []];
            }
        }

        foreach ($resource::getRelations() as $relation) {
            foreach ($relation instanceof RelationGroup ? $relation->getManagers() : [$relation] as $manager) {
                $managers[is_string($manager) ? $manager : $manager->relationManager] = $resource;
            }
        }
    }

    foreach ($managers as $manager => $resource) {
        $owner = $resource::getModel()::query()->first() ?? $resource::getModel()::factory()->create();
        $pages = $resource::getPages();

        $targets[] = [$manager, ['ownerRecord' => $owner, 'pageClass' => ($pages['edit'] ?? $pages['view'])->getPage()]];
    }

    foreach ($panel->getResources() as $resource) {
        $model = $resource::getModel();

        if (!$model::query()->exists() && method_exists($model, 'factory')) {
            rescue(fn () => $model::factory()->create(), report: false);
        }
    }

    $writable = [];
    $mounted = 0;

    foreach ($targets as [$class, $parameters]) {
        if (method_exists($class, 'canAccess') && !is_a($class, ResourcePage::class, true) && !$class::canAccess()) {
            continue;
        }

        $things = writableThings(Livewire::test($class, $parameters)->instance());
        $mounted += $things === null ? 0 : 1;

        foreach ($things ?? [] as $thing) {
            $writable[] = class_basename($class).': '.$thing;
        }
    }

    expect($mounted)->toBeGreaterThan(40)
        ->and($writable)->toBe([]);
});
