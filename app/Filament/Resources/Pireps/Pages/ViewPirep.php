<?php

namespace App\Filament\Resources\Pireps\Pages;

use App\Enums\ExpenseUnit;
use App\Enums\PirepState;
use App\Features\AdminTabs\AdminTabs;
use App\Filament\Actions\Drawer;
use App\Filament\Resources\Pireps\Actions\AcceptAction;
use App\Filament\Resources\Pireps\Actions\ClearFlagAction;
use App\Filament\Resources\Pireps\Actions\RejectAction;
use App\Filament\Resources\Pireps\PirepResource;
use App\Models\Pirep;
use App\Models\PirepArchive;
use App\Models\PirepEvent;
use App\Services\Finance\PirepFinanceService;
use App\Services\Pirep\PerformanceChartService;
use App\Support\PirepView\PirepViewTabRegistry;
use BackedEnum;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Override;
use Throwable;

/**
 * @property Pirep $record
 */
class ViewPirep extends ViewRecord
{
    protected static string $resource = PirepResource::class;

    /**
     * Chart.js payload for the Performance card. Null when the PIREP has no
     * ACARS samples — blade switches to the empty stub.
     *
     * @var array<string, mixed>|null
     */
    public ?array $performance = null;

    /**
     * Sort direction for the Flight Log timeline. Toggled between 'asc'
     * (earliest first) and 'desc' (latest first) via wire:click.
     */
    public string $logSort = 'asc';

    /**
     * Custom blade view that renders the PIREP detail layout.
     * The page extends ViewRecord so Filament resolves the record from the
     * URL and applies policy checks; we just opt out of the default infolist
     * rendering and provide our own markup.
     */
    protected string $view = 'filament.pireps.pages.view-pirep';

    /**
     * Banner title row (direction E): mono ident, mono route and the state
     * chip, rendered by a partial so the markup stays out of the page class.
     */
    #[Override]
    public function getHeading(): string|Htmlable
    {
        return view('filament.pireps.partials.record-heading', ['record' => $this->record]);
    }

    /**
     * Banner extras under the title: "Back to list", the
     * "{pilot name} · filed {date} via {source}" line (mockup pirep.html:476)
     * and the route arc. Mirrors the source-label logic the old avatar-hero
     * header partial used to compute.
     */
    #[Override]
    public function getSubheading(): string|Htmlable|null
    {
        $record = $this->record;

        $filed = $record->submitted_at
            ? 'filed '.$record->submitted_at->format('j M H:i').'Z'
            : null;

        $sourceLabel = filled($record->source_name)
            ? $record->source?->getLabel().' · '.$record->source_name
            : $record->source?->getLabel();

        if (filled($sourceLabel)) {
            $filed = filled($filed) ? $filed.' via '.$sourceLabel : 'via '.$sourceLabel;
        }

        $parts = array_filter([$record->user?->name, $filed], filled(...));

        return view('filament.pireps.partials.record-banner', [
            'record'  => $record,
            'backUrl' => PirepResource::getUrl('index'),
            'filed'   => $parts === [] ? null : implode(' · ', $parts),
        ]);
    }

    /**
     * @return array<string>
     */
    #[Override]
    public function getPageClasses(): array
    {
        return [...parent::getPageClasses(), 'fi-pirep-record'];
    }

    #[Override]
    public function content(Schema $schema): Schema
    {
        // No default infolist — the custom blade renders the detail layout.
        return $schema->components([]);
    }

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function getViewData(): array
    {
        // Here, not in mount(): later requests skip mount(), and a service's
        // refresh() reloads relations one level deep only.
        //
        // Eager-load everything the detail blade and embedded relation managers
        // read. Lazy loading is disabled in non-production environments
        // (Model::preventLazyLoading in AppServiceProvider), so any nested
        // relation access from a blade column or RM closure must be preloaded
        // here or the request hard-fails.
        //
        // - 'user.rank' covers sidebar's $pilot->rank->name access.
        // - 'comments.user' covers CommentsRelationManager's user.name column.
        // - 'fares.fare' covers FaresRelationManager's fare column (PirepFare->fare).
        // - 'fares.pirep' + 'field_values.pirep' cover the `$record->pirep->read_only`
        //   guard inside the FaresRelationManager and FieldValuesRelationManager
        //   column `disabled` closures (fires when a user attempts to edit a row).
        // - 'transactions' covers TransactionsRelationManager listing.
        // - 'field_values' feeds the `fields` Attribute accessor used by the sidebar.
        // - 'fields' itself is an Attribute, not a relation — don't load it.
        $this->record->loadMissing([
            'user.rank',
            'aircraft',
            'dpt_airport',
            'arr_airport',
            'comments.user',
            'transactions.journal',
            'fares.fare',
            'fares.pirep',
            'field_values.pirep',
            'field_values',
            'metadata',
        ]);

        return [
            ...parent::getViewData(),
            'extensionTabs' => $this->extensionTabs(),
        ];
    }

    /**
     * Addon subtabs for this record (PirepViewTabRegistry, then
     * FilterAdminPageTabs): drop the ones whose `visible` closure says no, resolve label/badge, render each
     * panel to HTML.
     *
     * Panels are rendered HERE — from getViewData(), before the page view
     * starts rendering — and never from inside the blade. Laravel's
     * View::render() calls Factory::flushState() when a view throws, which
     * wipes the GLOBAL component/section stacks; a throwing addon view rendered
     * inside the page would take the surrounding <x-filament-panels::page>
     * component down with it (unwinding the output buffers is not enough).
     * Rendering to a string first keeps a failure inside its own panel.
     *
     * The addon view is passed ONLY the record, never the page's scope.
     *
     * Two independent failure modes, both contained: a throwing `visible`,
     * `label` or `badge` closure drops the whole tab (with no label there is
     * nothing to put on a button), while a throwing view keeps the tab and
     * shows fallback content in its panel. Both report the exception.
     *
     * `domId` is prefixed and hash-suffixed so it can neither collide with the
     * built-in `tab-*`/`t-*` ids nor with another addon whose id slugifies the
     * same way (`acme.a.b` and `acme.a-b` both slugify to `acme-a-b`).
     *
     * @return array<int, array{id: string, domId: string, label: string, badge: string|int|null, icon: string|BackedEnum|null, html: string}>
     */
    private function extensionTabs(): array
    {
        $record = $this->record;
        $resolve = static fn (mixed $value): mixed => $value instanceof Closure ? $value($record) : $value;

        $domId = static fn (string $id): string => 'ext-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $id).'-'.substr(md5($id), 0, 6);

        $tabs = [];

        foreach (app(PirepViewTabRegistry::class)->ordered() as $tab) {
            try {
                if (!$resolve($tab['visible'] ?? true)) {
                    continue;
                }

                $label = (string) $resolve($tab['label']);
                $badge = $resolve($tab['badge'] ?? null);
            } catch (Throwable $throwable) {
                report($throwable);

                continue;
            }

            try {
                $html = view($tab['view'], ['record' => $record])->render();
            } catch (Throwable $throwable) {
                report($throwable);
                $html = (string) AdminTabs::errorPanel();
            }

            $tabs[] = [
                'id'    => $tab['id'],
                'domId' => $domId($tab['id']),
                'label' => $label,
                'badge' => $badge,
                'icon'  => null,
                'html'  => $html,
            ];
        }

        // FilterAdminPageTabs follows the registry; a key already on the strip is skipped.
        $taken = ['flight', 'log', 'finances', 'archive', ...array_column($tabs, 'id')];

        foreach (AdminTabs::for(static::class, $record) as $key => $tab) {
            if (in_array($key, $taken, true)) {
                continue;
            }

            $tabs[] = [
                'id'    => $key,
                'domId' => $domId($key),
                'label' => $tab->label,
                'badge' => $tab->badge,
                'icon'  => $tab->iconOrDefault(),
                'html'  => (string) AdminTabs::render($tab),
            ];
        }

        return $tabs;
    }

    /**
     * Recalculate finances for this PIREP and refresh the page.
     */
    public function recalculateFinances(): void
    {
        abort_unless(auth()->user()?->can('update', $this->record) ?? false, 403);

        app(PirepFinanceService::class)->processFinancesForPirep($this->record);

        Notification::make()
            ->success()
            ->title(__('filament.finances_recalculated'))
            ->send();

        $this->dispatch('$refresh');
    }

    /**
     * The drawer for the stored prices. A posted journal is recalculated on save.
     */
    public function editPricesAction(): Action
    {
        $archive = PirepArchive::find($this->record->id);
        $prices = $archive?->finances;

        return Drawer::configure(
            Action::make('editPrices')
                ->label(__('filament.finance_prices.edit'))
                ->visible(fn (): bool => $prices !== null && (auth()->user()?->can('update', $this->record) ?? false))
                ->modalHeading(__('filament.finance_prices.edit'))
                ->modalDescription(__('filament.finance_prices.description'))
                ->modalSubmitActionLabel(__('filament.finance_prices.save'))
                ->fillForm($prices ?? [])
                ->action(function (array $data) use ($archive, $prices): void {
                    $archive->update(['finances' => array_replace_recursive($prices, $data)]);

                    if ($this->record->state === PirepState::ACCEPTED || $this->record->transactions()->exists()) {
                        $this->recalculateFinances();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title(__('filament.finance_prices.saved'))
                        ->send();
                }),
            $this->priceFields($prices ?? []),
        );
    }

    /**
     * One field per stored price the PIREP has
     *
     * @param  array<string, mixed> $prices
     * @return list<TextInput>
     */
    private function priceFields(array $prices): array
    {
        $currency = setting('units.currency');
        $field = fn (string $name, string $label): TextInput => TextInput::make($name)
            ->label($label)
            ->numeric()
            ->required()
            ->suffix($currency);

        $fields = [
            $field('fuel', __('filament.finance_prices.fuel', ['unit' => config('phpvms.internal_units.fuel')])),
            $field('ground_handling_departure', __('filament.finance_prices.ground_handling_departure')),
            $field('ground_handling_arrival', __('filament.finance_prices.ground_handling_arrival')),
        ];

        foreach (['block_hour', 'pilot_fixed', 'pilot_rate'] as $name) {
            if (isset($prices[$name])) {
                $fields[] = $field($name, __('filament.finance_prices.'.$name));
            }
        }

        // Per-tonne expenses are charged on it. Blank means the aircraft's current one.
        if (array_key_exists('mtow', $prices)) {
            $fields[] = $field('mtow', __('aircraft.weights.mtow'))->required(false)->minValue(0)->suffix('t');
        }

        foreach (['expenses', 'airport_expenses'] as $list) {
            foreach ($prices[$list] ?? [] as $i => $expense) {
                $unit = ExpenseUnit::tryFrom($expense['charged_per'] ?? '') ?? ExpenseUnit::FLIGHT;

                $fields[] = $field($list.'.'.$i.'.amount', $unit === ExpenseUnit::FLIGHT
                    ? $expense['memo']
                    : __('filament.finance_prices.per_unit', ['expense' => $expense['memo'], 'unit' => $unit->getLabel()]));
            }
        }

        return $fields;
    }

    /**
     * Computed getter for the Flight Log entries. Queries pirep_events rows
     * with a non-null log string, ordered by the current $logSort direction.
     *
     * @return Collection<int, PirepEvent>
     */
    #[Computed]
    public function logEntries(): Collection
    {
        return PirepEvent::query()
            ->where('pirep_id', $this->record->id)
            ->whereNotNull('log')
            ->orderBy('created_at', $this->logSort)
            ->get();
    }

    /**
     * Toggle the Flight Log sort direction between ascending and descending.
     */
    public function toggleLogSort(): void
    {
        $this->logSort = $this->logSort === 'asc' ? 'desc' : 'asc';
    }

    /**
     * Skip ViewRecord's default form/infolist fill. The page renders a custom
     * blade that reads $record directly, so we don't need (or want) Filament
     * to hydrate a form schema from the model attributes. Pirep has custom
     * value-object casts (Fuel, Distance) which break NumberStateCast.
     */
    #[Override]
    protected function fillForm(): void
    {
        // no-op
    }

    /**
     * Accept button for the record rail. Same action as the list and the
     * old header menu, so the visibility rule (pending only) is unchanged.
     */
    public function acceptAction(): Action
    {
        return AcceptAction::make()->record($this->record)->button()->size(Size::Medium);
    }

    /**
     * Reject button for the record rail; see acceptAction().
     */
    public function rejectAction(): Action
    {
        return RejectAction::make()->record($this->record)->button()->size(Size::Medium);
    }

    /**
     * Clear flag button in the "Flagged" notice; see acceptAction().
     */
    public function clearFlagAction(): Action
    {
        return ClearFlagAction::make()->record($this->record)->button()->size(Size::Medium);
    }

    /**
     * Destructive first (left-most, away from the primary flow), then Edit.
     * The state decision (Accept/Reject) lives in the record rail.
     */
    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->icon(Phosphor::TrashLight),
            ForceDeleteAction::make()->icon(Phosphor::TrashSimpleLight),
            RestoreAction::make()->icon(Phosphor::ArrowUUpLeftLight),
            /* Default EditAction color is primary, which takes the hero's
             * inverted-ink fill — too loud next to Delete. Neutral
             * field, intent in the icon tint, like its neighbours. */
            EditAction::make()
                ->icon(Phosphor::PencilSimpleLight)
                ->color('info'),
        ];
    }

    #[Override]
    public function mount(int|string $record): void
    {
        parent::mount($record);

        // Build chart payload (null when no ACARS data). Fail-soft: bad
        // samples should not break the page, just hide the chart. The route
        // map has no equivalent server-side build any more — it fetches its
        // own data client-side from GET api/map/pirep/{id}.
        try {
            $this->performance = app(PerformanceChartService::class)
                ->buildDatasets($this->record);
        } catch (Throwable $throwable) {
            Log::warning('PIREP performance chart build failed', [
                'pirep_id' => $this->record->id,
                'error'    => $throwable->getMessage(),
            ]);
            $this->performance = null;
        }
    }
}
