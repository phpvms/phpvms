<?php

declare(strict_types=1);

namespace App\Filament\Resources\FleetGroups\Pages;

use App\Features\Fleet\Actions\ApplyFleetGroupSuggestion;
use App\Features\Fleet\Data\FleetGroupSuggestion;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Exceptions\FleetGroupChanged;
use App\Features\Fleet\Queries\SuggestFleetGroups;
use App\Filament\Forms\Components\FleetPicker;
use App\Filament\Resources\FleetGroups\FleetGroupResource;
use App\Filament\Resources\FleetGroups\Schemas\FleetGroupForm;
use App\Models\Aircraft;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\Subfleet;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Exceptions\Halt;
use Illuminate\Contracts\Database\ConcurrencyErrorDetector;
use Illuminate\Database\DeadlockException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Override;
use Throwable;

class ListFleetGroups extends ListRecords
{
    private const int MAX_SUGGESTIONS = 50;

    protected static string $resource = FleetGroupResource::class;

    /**
     * What "Find groups" shows, by signature. Locked, so that the browser only
     * decides what is ticked and how it is named.
     *
     * @var array<string, array{contents: list<string>, flights: int, name: string|null, groupId: int|null}>
     */
    #[Locked]
    public array $groupSuggestions = [];

    #[Locked]
    public int $hiddenSuggestions = 0;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            $this->findGroupsAction(),

            CreateAction::make()
                ->icon(Phosphor::PlusCircleLight),
        ];
    }

    private function findGroupsAction(): Action
    {
        return Action::make('find_groups')
            // In a closure, because authorize('update', Flight::class) would
            // check this page's own model instead.
            ->authorize(fn (): bool => Gate::allows('create', FleetGroup::class) && Gate::allows('update', Flight::class))
            ->label(__('filament.fleet_groups.find.label'))
            ->icon(Phosphor::MagnifyingGlassLight)
            ->color('gray')
            ->modalWidth(Width::FiveExtraLarge)
            ->modalDescription(fn (): string => __($this->groupSuggestions === []
                ? 'filament.fleet_groups.find.empty'
                : 'filament.fleet_groups.find.description'))
            ->modalSubmitActionLabel(__('filament.fleet_groups.find.submit'))
            ->modalSubmitAction(fn (Action $action): Action|false => $this->groupSuggestions === [] ? false : $action)
            ->fillForm(function (SuggestFleetGroups $suggest): array {
                $this->scan($suggest);

                return ['suggestions' => collect($this->groupSuggestions)
                    ->map(fn (array $suggestion, string $signature): array => [
                        'signature' => $signature,
                        'selected'  => false,
                        'name'      => $suggestion['name'],
                    ])
                    ->values()
                    ->all()];
            })
            ->schema([
                $this->suggestionRows(),
                Text::make(fn (): string => trans_choice('filament.fleet_groups.find.more', $this->hiddenSuggestions))
                    ->visible(fn (): bool => $this->hiddenSuggestions > 0),
            ])
            ->action(fn (array $data) => $this->applySuggestions($data['suggestions'] ?? []));
    }

    private function suggestionRows(): Repeater
    {
        $suggestion = fn (Get $get): ?array => $this->groupSuggestions[$get('signature')] ?? null;
        $isNamed = fn (Get $get): bool => $get('selected') && ($suggestion($get)['groupId'] ?? null) === null;
        // One rule for all rows, so that the names are loaded once.
        $nameIsFree = FleetGroupForm::nameIsFree();

        return Repeater::make('suggestions')
            ->label(__('filament.fleet_groups.find.suggestions'))
            ->hiddenLabel()
            ->visible(fn (): bool => $this->groupSuggestions !== [])
            ->addable(false)
            ->deletable(false)
            ->reorderable(false)
            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                if (!collect($value)->contains('selected', true)) {
                    $fail(__('filament.fleet_groups.find.choose_one'));
                }
            })
            ->table([
                TableColumn::make(__('filament.fleet_groups.find.use'))->width('4rem'),
                TableColumn::make(__('filament.fleet_groups.find.contents')),
                TableColumn::make(trans_choice('common.flight', 2))->width('6rem'),
                TableColumn::make(__('filament.fleet_groups.find.name')),
            ])
            ->schema([
                Hidden::make('signature'),

                Checkbox::make('selected')
                    ->label(__('filament.fleet_groups.find.use')),

                TextEntry::make('contents')
                    ->label(__('filament.fleet_groups.find.contents'))
                    ->state(fn (Get $get): array => $suggestion($get)['contents'] ?? [])
                    ->listWithLineBreaks()
                    ->limitList(5)
                    ->expandableLimitedList(),

                TextEntry::make('flights')
                    ->label(trans_choice('common.flight', 2))
                    ->state(fn (Get $get): ?int => $suggestion($get)['flights'] ?? null),

                TextInput::make('name')
                    ->label(__('filament.fleet_groups.find.name'))
                    ->disabled(fn (Get $get): bool => ($suggestion($get)['groupId'] ?? null) !== null)
                    ->helperText(fn (Component $component): ?string => $component->isDisabled() ? __('filament.fleet_groups.find.existing') : null)
                    ->placeholder(__('filament.fleet_groups.find.name_hint'))
                    // Not required(): its HTML attribute would stay after the
                    // row is unticked, and the browser would refuse to submit.
                    ->rule('required', $isNamed)
                    ->trim()
                    ->maxLength(255)
                    ->rule(fn (): Closure => $nameIsFree, $isNamed)
                    ->rule(fn (Get $get): Closure => $this->nameIsNotRepeated($get('../../suggestions') ?? []), $isNamed),
            ]);
    }

    /**
     * @param array<array<string, mixed>> $rows
     */
    private function nameIsNotRepeated(array $rows): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($rows): void {
            $same = collect($rows)
                ->where('selected', true)
                ->filter(fn (array $row): bool => FleetGroup::normalizeName($row['name'] ?? null) === FleetGroup::normalizeName((string) $value));

            if ($same->count() > 1) {
                $fail(__('filament.fleet_groups.find.same_name'));
            }
        };
    }

    private function scan(SuggestFleetGroups $suggest): void
    {
        $repeated = $suggest->repeatedLists();
        $shown = $suggest->handle(array_slice($repeated, 0, self::MAX_SUGGESTIONS));
        $groupNames = FleetGroup::query()->whereKey($shown->pluck('existingGroupId')->filter())->pluck('name', 'id');
        $subfleets = $this->subfleetNames($shown->pluck('contents.subfleetIds')->flatten());
        $aircraft = $this->aircraftNames($shown->pluck('contents.aircraftIds')->flatten());

        $this->hiddenSuggestions = count($repeated) - $shown->count();
        $this->groupSuggestions = $shown
            ->mapWithKeys(fn (FleetGroupSuggestion $suggestion): array => [$suggestion->signature => [
                'contents' => [
                    ...$subfleets->only($suggestion->contents->subfleetIds)->values(),
                    ...$aircraft->only($suggestion->contents->aircraftIds)->values(),
                ],
                'flights' => $suggestion->flightCount,
                'name'    => $suggestion->existingGroupId === null
                    ? $suggestion->suggestedName
                    : $groupNames->get($suggestion->existingGroupId),
                'groupId' => $suggestion->existingGroupId,
            ]])
            ->all();
    }

    /**
     * @param  Collection<int, int>    $ids
     * @return Collection<int, string>
     */
    private function subfleetNames(Collection $ids): Collection
    {
        return Subfleet::withTrashed()->with('airline')->whereIntegerInRaw('id', $ids->unique())->get()
            ->mapWithKeys(function (Subfleet $subfleet): array {
                $name = FleetPicker::subfleetLabel($subfleet);

                return [$subfleet->id => $subfleet->trashed()
                    ? __('filament.fleet_groups.find.member_deleted', ['name' => $name])
                    : $name];
            });
    }

    /**
     * @param  Collection<int, int>    $ids
     * @return Collection<int, string>
     */
    private function aircraftNames(Collection $ids): Collection
    {
        return Aircraft::withTrashed()->with('subfleet')->whereIntegerInRaw('id', $ids->unique())->get()
            ->mapWithKeys(function (Aircraft $aircraft): array {
                $name = FleetPicker::aircraftLabel($aircraft);

                return [$aircraft->id => match (true) {
                    $aircraft->trashed()         => __('filament.fleet_groups.find.member_deleted', ['name' => $name]),
                    $aircraft->subfleet === null => __('filament.fleet_groups.find.subfleet_deleted', ['name' => $name]),
                    default                      => $name,
                }];
            });
    }

    /**
     * @param array<array<string, mixed>> $rows
     */
    private function applySuggestions(array $rows): void
    {
        $names = collect($rows)->where('selected', true)->pluck('name', 'signature');
        $ticked = collect($this->groupSuggestions)->intersectByKeys($names);

        try {
            // Together, so that a failure leaves no suggestion half applied.
            $converted = DB::transaction(fn (): Collection => $ticked->map(
                fn (array $suggestion, string $signature): int => app(ApplyFleetGroupSuggestion::class)->handle(
                    FleetSelection::fromSignature($signature),
                    (string) $names[$signature],
                    $suggestion['groupId'],
                ),
            ), attempts: 3);
        } catch (FleetGroupChanged) {
            $this->notifyFailure(__('filament.fleet_groups.find.group_changed'));

            return;
        } catch (UniqueConstraintViolationException) {
            $this->notifyFailure(__('filament.fleet_groups.find.name_taken'));

            // Keeps the window open to choose another name.
            throw new Halt();
        } catch (Throwable $exception) {
            if (!$exception instanceof DeadlockException && !app(ConcurrencyErrorDetector::class)->causedByConcurrencyError($exception)) {
                throw $exception;
            }

            report($exception);
            $this->notifyFailure(__('filament.fleet_groups.find.busy'));

            // Spelled out, because Rector fills a bare Halt with getCode(),
            // which is a string on a database error and not accepted here.
            throw new Halt('', 0, $exception);
        }

        // More flights than the scan found may match by now.
        $changed = $ticked->map(fn (array $suggestion, string $signature): int => max(0, $suggestion['flights'] - $converted[$signature]))->sum();

        Notification::make()
            ->title(trans_choice('filament.fleet_groups.find.converted', $converted->sum()))
            ->body($changed > 0 ? trans_choice('filament.fleet_groups.find.changed', $changed) : null)
            ->status($converted->sum() > 0 ? 'success' : 'warning')
            ->send();
    }

    private function notifyFailure(string $title): void
    {
        Notification::make()->title($title)->danger()->send();
    }
}
