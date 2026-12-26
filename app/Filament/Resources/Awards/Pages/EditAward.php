<?php

declare(strict_types=1);

namespace App\Filament\Resources\Awards\Pages;

use App\Filament\Actions\EditDetailsAction;
use App\Filament\Concerns\AutosavesFields;
use App\Filament\Concerns\HasSaveBar;
use App\Filament\Forms\Components\AssetImagePicker;
use App\Filament\Resources\Awards\AwardResource;
use App\Filament\Resources\Awards\Schemas\AwardForm;
use App\Models\Asset;
use App\Models\Award;
use App\Models\AwardRule;
use App\Models\User;
use App\Services\Awards\AwardRunService;
use App\Services\Awards\CriteriaCompilationFailed;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * Same identity → workspace split as the flight-bundle edit page: a read-only
 * overview (status, award type, recipients) sits above the criteria
 * workspace, and the award's identity, type and trigger are edited only
 * through the drawer opened from the overview's last card.
 *
 * The page form is the criteria builder. Its tree lives on the AwardRule row
 * rather than an awards column, so it is filled and saved by hand here.
 *
 * @extends EditRecord<Award>
 */
class EditAward extends EditRecord
{
    use AutosavesFields;
    use HasSaveBar {
        afterSave as saveBarAfterSave;
    }

    protected static string $resource = AwardResource::class;

    /**
     * Only the image control autosaves; the rest of the drawer saves on
     * submit. The picker wires itself through its own afterStateUpdated
     * hook, mounted inside the drawer rather than the page form — see
     * {@see AutosavesFields::autosaveSchema()}.
     *
     * @return list<string>
     */
    protected function autosaveKeys(): array
    {
        return AssetImagePicker::stateKeys(Asset::SLOT_AWARD);
    }

    protected function persistAutosavedField(string $key, mixed $value): void
    {
        AssetImagePicker::persist(
            Asset::SLOT_AWARD,
            $this->getRecord()->getKey(),
            AwardForm::imageDisk(),
            $key,
            $value,
        );
    }

    protected function autosaveNotificationTitle(): string
    {
        return __('filament.award_image_saved');
    }

    #[Override]
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('components.admin.overview')
                ->viewData([
                    'cards'      => $this->summaryCards(),
                    'ariaLabel'  => __('filament.awards_information'),
                    'editAction' => $this->editAction,
                ]),
            $this->getFormContentComponent(),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    /** The Edit trigger rendered inside the overview's last card. */
    public function editAction(): Action
    {
        return EditDetailsAction::make([
            ...AwardForm::infoFields(),
            ...AwardForm::typeFields(),
            AwardForm::enabledField(),
        ])
            ->modalHeading(__('filament.awards_information'))
            ->mutateRecordDataUsing(fn (array $data): array => AwardForm::injectTypeIntoFillData($data))
            ->mutateDataUsing(fn (array $data): array => AwardForm::mutateTypeFields($data))
            ->after(function (Award $record): void {
                // Switching to legacy retires the ruleset row (and its fact
                // pivot) — the two configurations are mutually exclusive.
                if ($record->ref_model_type !== null) {
                    $record->saveConditionsTree(null);
                }
            });
    }

    /**
     * The criteria tree is not an `awards` column — hydrate it from the
     * ruleset row.
     *
     * A tree the builder cannot read opens empty rather than fataling the
     * page: `Builder` assumes every node is an array and throws a TypeError on
     * anything else, which leaves the award uneditable and so unrepairable.
     * A malformed rule, one naming an unregistered constraint, or one whose
     * operator or settings cannot be applied would instead be dropped silently. Either way the admin is told, because saving from
     * here replaces what is stored.
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $tree = $this->getRecord()->rule->conditions ?? [];

        $constraintNames = array_keys(AwardForm::criteriaField($this->getRecord())->getConstraints());

        if (!AwardRule::isWellFormedTree($tree, $constraintNames) || !$this->treeCompiles($tree)) {
            Notification::make()
                ->warning()
                ->title(__('filament.award_conditions_unreadable'))
                ->body(__('filament.award_conditions_unreadable_body'))
                ->persistent()
                ->send();

            $tree = [];
        }

        $data['conditions'] = $tree;

        return $data;
    }

    /**
     * A rule whose operator or settings the builder cannot apply opens as an
     * empty rule; compiling the stored tree is what tells the two apart.
     *
     * @param array<string, mixed> $tree
     */
    private function treeCompiles(array $tree): bool
    {
        try {
            AwardRunService::assertCompiles($this->getRecord(), $tree);
        } catch (CriteriaCompilationFailed) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    #[Override]
    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset($data['conditions']);

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record->ref_model_type !== null) {
            $this->saveBarAfterSave();

            return;
        }

        // An empty tree retires the ruleset rather than storing a criteria-less
        // one: an empty tree compiles to an unfiltered users query, which would
        // grant the award to everybody.
        $tree = $this->data['conditions'] ?? [];

        $record->saveConditionsTree($tree === [] ? null : $tree);

        $this->saveBarAfterSave();
    }

    /** Legacy awards have no page-level form — everything lives in the drawer. */
    #[Override]
    protected function getFormActions(): array
    {
        if ($this->getRecord()->ref_model_type !== null) {
            return [];
        }

        return $this->reversePrimaryButtons(parent::getFormActions());
    }

    protected function saveBarDeleteAction(): ?Action
    {
        return DeleteAction::make();
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            // "Run test" lives in the criteria section's footer (AwardForm),
            // next to the tree it reports on.
            Action::make('runNow')
                ->label(__('filament.award_run_now'))
                ->icon(Phosphor::PlayLight)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(__('filament.award_run_now_confirm'))
                ->visible(fn (Award $record): bool => $record->rule !== null)
                ->action(fn (Award $record) => $this->runAward($record, grant: true)),

            // TODO(rules-based-awards §7): the JRE Export action lived here.
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    /**
     * Both run buttons: dry run reports who would be affected, run-now grants.
     * A tree that cannot be compiled fails closed in the service, so report the
     * failure rather than a misleading count of zero.
     */
    private function runAward(Award $award, bool $grant): void
    {
        try {
            $this->notifyRunResults(app(AwardRunService::class)->run($award, $grant));
        } catch (CriteriaCompilationFailed $criteriaCompilationFailed) {
            Notification::make()
                ->title(__('filament.award_run_failed'))
                ->body($criteriaCompilationFailed->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * One notification for both run buttons: how many users the award newly
     * affects, naming the first 25.
     *
     * @param Collection<int, User> $users
     */
    private function notifyRunResults(Collection $users): void
    {
        if ($users->isEmpty()) {
            Notification::make()
                ->title(__('filament.award_run_none'))
                ->send();

            return;
        }

        $names = $users->take(25)->map(fn (User $user): string => (string) $user->name);

        if ($users->count() > 25) {
            $names->push('… +'.($users->count() - 25));
        }

        Notification::make()
            ->title(__('filament.award_run_affected', ['count' => $users->count()]))
            ->body($names->implode(', '))
            ->send();
    }

    /**
     * @return array<int, array{icon: Phosphor, tint: string|null, label: string, value: string, note: string}>
     */
    protected function summaryCards(): array
    {
        $record = $this->getRecord();

        $isRules = $record->ref_model_type === null;
        $recipients = $record->users()->count();

        return [
            [
                'icon'  => Phosphor::PowerLight,
                'tint'  => null,
                'label' => __('common.status'),
                'value' => $record->active ? __('common.active') : __('common.inactive'),
                'note'  => filled($record->description)
                    ? Str::limit(strip_tags($record->description), 60)
                    : '',
            ],
            [
                'icon'  => Phosphor::TrophyLight,
                'tint'  => 'violet',
                'label' => __('filament.award_type'),
                'value' => $isRules ? __('filament.award_type_rules') : __('filament.award_type_legacy'),
                'note'  => $isRules
                    ? ''
                    : class_basename((string) $record->ref_model_type),
            ],
            [
                'icon'  => Phosphor::TargetLight,
                'tint'  => 'red',
                'label' => __('filament.award_trigger'),
                'value' => $record->trigger?->getLabel(),
                'note'  => $isRules
                    ? '  '
                    : class_basename((string) $record->ref_model_type),
            ],
            [
                'icon'  => Phosphor::UsersLight,
                'tint'  => 'teal',
                'label' => trans_choice('common.user', 2),
                'value' => number_format($recipients),
                'note'  => '',
            ],
        ];
    }
}
