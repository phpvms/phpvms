<?php

namespace App\Filament\Resources\Subfleets\Resources\Aircraft\Pages;

use App\Features\AircraftHolds\Actions\ForceReleaseAircraft;
use App\Filament\Actions\EditDetailsAction;
use App\Filament\Concerns\HasRelationManagerTabs;
use App\Filament\Concerns\HasSaveBar;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Resources\Aircraft\AircraftResource;
use App\Filament\Resources\Subfleets\Resources\Aircraft\Schemas\AircraftForm;
use App\Filament\Resources\Subfleets\SubfleetResource;
use App\Livewire\AircraftAddonTab;
use App\Models\Aircraft;
use App\Models\File;
use App\Models\Role;
use App\Models\User;
use App\Services\FileService;
use App\Support\AircraftView\AircraftViewTabRegistry;
use BackedEnum;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Override;
use Throwable;

use function Filament\Support\generate_icon_html;

/**
 * Same identity → workspace split as the flight edit page: name, registration,
 * ICAO and status are read in the overview and edited only through the drawer
 * it opens, leaving the page form for placement, identifiers and weights.
 */
class EditAircraft extends EditRecord
{
    use HasRelationManagerTabs;
    use HasSaveBar {
        isRelationManagerTabActive as isManagerTabActive;
    }

    protected static string $resource = AircraftResource::class;

    /** @var array<string, array{label: string, badge: string|null, icon: string|BackedEnum}>|null */
    private ?array $addonTabs = null;

    /** Addon tabs (AircraftViewTabRegistry) go after the relation managers. */
    #[Override]
    #[Unexposed]
    public function getTabComponents(): array
    {
        $tabs = parent::getTabComponents();

        foreach ($this->addonTabs() as $id => $tab) {
            // `+=` so an addon id can never replace a built-in tab.
            $tabs += [$id => Tab::make($tab['label'])
                ->icon($tab['icon'])
                ->badge($tab['badge'])
                ->schema([
                    Livewire::make(AircraftAddonTab::class, ['aircraft' => $this->getAircraftRecord(), 'tab' => $id])
                        ->key(AircraftAddonTab::class.'-'.$id),
                ])];
        }

        return $tabs;
    }

    /** An unknown or hidden `?relation=` falls back to Details. */
    #[Override]
    protected function getViewData(): array
    {
        $this->addonTabs = null;

        $active = (string) $this->activeRelationManager;

        if (!isset($this->getCachedRelationManagers()[$active]) && !isset($this->addonTabs()[$active])) {
            $this->activeRelationManager = null;
        }

        return parent::getViewData();
    }

    private function isRelationManagerTabActive(): bool
    {
        return $this->isManagerTabActive() || isset($this->addonTabs()[(string) $this->activeRelationManager]);
    }

    /**
     * The visible addon tabs, keyed by id. A `visible`, `label` or `badge` that
     * throws drops its tab; a bad icon only loses the icon.
     *
     * @return array<string, array{label: string, badge: string|null, icon: string|BackedEnum}>
     */
    private function addonTabs(): array
    {
        if ($this->addonTabs !== null) {
            return $this->addonTabs;
        }

        $record = $this->getAircraftRecord();
        $resolve = static fn (mixed $value): mixed => $value instanceof Closure ? $value($record) : $value;

        $this->addonTabs = [];

        foreach (app(AircraftViewTabRegistry::class)->ordered() as $tab) {
            try {
                if (!$resolve($tab['visible'] ?? true)) {
                    continue;
                }

                $label = (string) $resolve($tab['label']);
                $badge = $resolve($tab['badge'] ?? null);
                $badge = $badge === null ? null : (string) $badge;
            } catch (Throwable $throwable) {
                report($throwable);

                continue;
            }

            $icon = $tab['icon'] ?? Phosphor::ListBulletsLight;

            try {
                // An unknown icon name only throws once the tab bar draws it.
                generate_icon_html($icon);
            } catch (Throwable $throwable) {
                report($throwable);
                $icon = Phosphor::ListBulletsLight;
            }

            $this->addonTabs[$tab['id']] = ['label' => $label, 'badge' => $badge, 'icon' => $icon];
        }

        return $this->addonTabs;
    }

    #[Override]
    public function getHeading(): string|Htmlable
    {
        /** @var Aircraft $record */
        $record = $this->getRecord();

        return new HtmlString(sprintf(
            '<span class="fi-header-heading-ident">%s</span> <span class="id fi-header-heading-route">%s</span>',
            e($record->registration),
            e((string) $record->icao),
        ));
    }

    #[Override]
    public function getSubheading(): string|Htmlable|null
    {
        /** @var Aircraft $record */
        $record = $this->getRecord();

        return view('filament.shared.hero-subheading', [
            'meta' => implode(' · ', array_filter([
                $record->name,
                $record->airline?->name,
            ])),
            'chip'    => ['label' => $record->status->getLabel(), 'color' => $record->status->getColor()],
            'figures' => [
                ['value' => number_format(round(($record->flight_time ?? 0) / 60)), 'label' => __('flights.flighthours')],
                ['value' => number_format($record->pireps()->count()), 'label' => trans_choice('common.pirep', 2)],
            ],
        ]);
    }

    /**
     * `Subfleets › <type> - <name> › <registration> - <name>`.
     *
     * Filament's own chain reads "Subfleets › Subfleet › Aircraft › N852AL ›
     * Edit": the parent crumb falls back to the model label because
     * SubfleetResource has no `$recordTitleAttribute`, the nested resource adds
     * a crumb of its own that links to an index page it does not have, and the
     * page label repeats what the heading already says.
     */
    #[Override]
    public function getBreadcrumbs(): array
    {
        /** @var Aircraft $record */
        $record = $this->getRecord();
        $subfleet = $record->subfleet;

        // Nested pages have no sidebar entry, so the group comes from the parent.
        $breadcrumbs = [
            ...$this->getNavigationBreadcrumbs(SubfleetResource::class, SubfleetResource::getNavigationUrl(...)) ?? [],
            SubfleetResource::getUrl() => SubfleetResource::getBreadcrumb(),
        ];

        if ($subfleet !== null) {
            $breadcrumbs[SubfleetResource::getUrl('edit', ['record' => $subfleet])] = EditSubfleet::subfleetCrumb($subfleet);
        }

        $breadcrumbs[] = $record->registration.' - '.$record->name;

        return $breadcrumbs;
    }

    /** The identity overview sits at the top of the Details tab. */
    protected function contentHeader(): array
    {
        return [
            View::make('components.admin.overview')
                ->viewData([
                    'cards'      => $this->summaryCards(),
                    'ariaLabel'  => __('filament.aircraft_information'),
                    'editAction' => $this->editAction,
                ]),
        ];
    }

    /**
     * @return array<int, array{icon: Phosphor, tint: string|null, label: string, value: string, note: string}>
     */
    protected function summaryCards(): array
    {
        /** @var Aircraft $record */
        $record = $this->getRecord();

        return [
            [
                'icon'  => Phosphor::PowerLight,
                'tint'  => null,
                'label' => __('common.status'),
                'value' => $record->status->getLabel(),
                'note'  => $record->state->getLabel(),
            ],
            [
                'icon'  => Phosphor::HashLight,
                'tint'  => 'blue',
                'label' => __('aircraft.registration'),
                'value' => (string) $record->registration,
                'note'  => (string) $record->icao,
            ],
            [
                'icon'  => Phosphor::StackSimpleLight,
                'tint'  => 'teal',
                'label' => trans_choice('common.subfleet', 1),
                'value' => (string) $record->subfleet?->type,
                'note'  => (string) $record->subfleet?->name,
            ],
            [
                'icon'  => Phosphor::MapPinLight,
                'tint'  => 'violet',
                'label' => __('airports.current'),
                'value' => (string) ($record->airport?->icao ?: '—'),
                'note'  => (string) $record->home?->icao,
            ],
            [
                'icon'  => Phosphor::LockSimpleLight,
                'tint'  => 'amber',
                'label' => __('aircraft.held_by'),
                'value' => $record->holdLabel() ?? __('aircraft.available'),
                'note'  => $this->holdNote($record),
            ],
        ];
    }

    /** Who the hold is kept for and until when, empty when nobody holds the aircraft. */
    private function holdNote(Aircraft $record): string
    {
        if (!$record->isHeld()) {
            return '';
        }

        $until = $record->held_until === null
            ? __('aircraft.no_expiry')
            : show_datetime_format($record->held_until->copy(), 'M j, Y H:i');

        if ($record->heldFor === null) {
            return $until;
        }

        return __('aircraft.hold_note', ['pilot' => $record->heldFor->ident, 'until' => $until]);
    }

    /**
     * The Edit trigger rendered inside the overview's last card.
     *
     * Only the identity keys are handed to the drawer. Filling it from the
     * whole record would put the weights — Mass value objects — into Livewire's
     * state, which it cannot serialise, and the drawer would 500 on open.
     */
    public function editAction(): Action
    {
        $identityFields = AircraftForm::identityFields();

        $keys = array_map(
            fn (Field $field): string => $field->getName(),
            $identityFields,
        );

        return EditDetailsAction::make($identityFields)
            ->modalHeading(__('filament.aircraft_information'))
            ->mutateRecordDataUsing(fn (array $data): array => Arr::only($data, $keys));
    }

    /** The identity fields live in the drawer, not the page form. */
    #[Override]
    public function form(Schema $schema): Schema
    {
        return AircraftForm::configure($schema, withIdentity: false);
    }

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }

    protected function saveBarDeleteAction(): ?Action
    {
        return DeleteAction::make()->icon(Phosphor::TrashLight);
    }

    private function getAircraftRecord(): Aircraft
    {
        /** @var Aircraft $record */
        $record = $this->getRecord();

        return $record;
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            ForceDeleteAction::make()->icon(Phosphor::TrashSimpleLight)->before(function (Aircraft $record): void {
                $record->files()->each(function (File $file): void {
                    app(FileService::class)->removeFile($file);
                });
            }),
            RestoreAction::make()->icon(Phosphor::ArrowUUpLeftLight),
            Action::make('releaseHold')
                ->label(__('aircraft.release_hold'))
                ->icon(Phosphor::LockSimpleOpenLight)
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getAircraftRecord()->isHeld() && $this->isSuperAdmin())
                ->action(function (): void {
                    /** @var Aircraft $record */
                    $record = $this->getRecord();
                    /** @var User $user */
                    $user = auth()->user();

                    app(ForceReleaseAircraft::class)->handle($record, $user);
                    $record->refresh();

                    Notification::make()->title(__('aircraft.hold_released'))->success()->send();
                }),
        ];
    }

    private function isSuperAdmin(): bool
    {
        return auth()->user()?->hasRole(Role::superAdminName()) === true;
    }

    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['fuel_onboard'] = $data['fuel_onboard']->toUnit(setting('units.fuel'));

        $data['dow'] = round($data['dow']->toUnit(setting('units.weight')));
        $data['zfw'] = round($data['zfw']->toUnit(setting('units.weight')));
        $data['mtow'] = round($data['mtow']->toUnit(setting('units.weight')));
        $data['mlw'] = round($data['mlw']->toUnit(setting('units.weight')));

        return $data;
    }
}
