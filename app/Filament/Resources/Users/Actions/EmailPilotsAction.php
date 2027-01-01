<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Actions;

use App\Features\Email\Actions\EmailPilots;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Closure;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Collection;

/**
 * Writes an email to one pilot (row, edit page) or to the selected ones (bulk).
 */
class EmailPilotsAction
{
    private const string PERMISSION = 'email-pilots';

    public static function make(): Action
    {
        return self::configure(Action::make('emailPilot'))
            ->label(__('filament.email_pilots.action'))
            ->modalHeading(fn (User $record): string => __('filament.email_pilots.heading_one', ['name' => $record->name]))
            ->visible(fn (User $record): bool => !$record->isDeletedAccount())
            ->schema(self::fields())
            ->action(fn (User $record, array $data) => self::send(new Collection([$record]), $data, true));
    }

    public static function bulk(): BulkAction
    {
        return self::configure(BulkAction::make('emailSelected'))
            ->label(__('filament.email_pilots.action_selected'))
            ->modalHeading(fn (BulkAction $action): string => trans_choice('filament.email_pilots.heading', $action->getSelectedRecordsQuery()->count()))
            ->modalDescription(__('filament.email_pilots.description'))
            ->schema(fn (BulkAction $action): array => [
                // Kept from when the form opened: a pilot deleted since must not
                // turn a message to several into a message to one.
                Hidden::make('one_pilot')
                    ->default(fn (ListUsers $livewire): bool => self::isOneSelected($action, $livewire)),
                ...self::fields(),
                self::optOutField(app(EmailPilots::class)->countOptedOut($action->getSelectedRecordsQuery())),
            ])
            ->action(fn (Collection $records, array $data) => self::send(
                $records,
                $data,
                ($data['one_pilot'] ?? false) || ($data['include_opted_out'] ?? false),
            ))
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Counts the ticked rows, not the loaded records: a pilot deleted after being
     * ticked is missing from those. With "select all" there are no ticked rows.
     */
    private static function isOneSelected(BulkAction $action, ListUsers $livewire): bool
    {
        return $livewire->isTrackingDeselectedTableRecords
            ? $action->getSelectedRecordsQuery()->count() === 1
            : count($livewire->selectedTableRecords) === 1;
    }

    /**
     * @template TAction of Action
     *
     * @param  TAction $action
     * @return TAction
     */
    private static function configure(Action $action): Action
    {
        return $action
            ->icon(Phosphor::EnvelopeLight)
            ->color('gray')
            ->authorize(fn (): bool => auth()->user()?->can(self::PERMISSION) ?? false)
            ->modalSubmitActionLabel(__('filament.email_pilots.send'));
    }

    /**
     * @return array<int, Component>
     */
    private static function fields(): array
    {
        return [
            TextInput::make('subject')
                ->label(__('filament.email_pilots.subject'))
                ->required()
                ->maxLength(200),

            // An uploaded image would be a link that mail clients may not open
            RichEditor::make('body')
                ->label(__('filament.email_pilots.body'))
                ->required()
                // required() only refuses a single empty paragraph
                ->rule(static fn (RichEditor $component): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                    $text = html_entity_decode(strip_tags((string) $component->getState()));

                    if (preg_replace('/[\s\x{00A0}]+/u', '', $text) === '') {
                        $fail('validation.required')->translate(['attribute' => $component->getValidationAttribute()]);
                    }
                })
                ->fileAttachments(false),
        ];
    }

    private static function optOutField(int $optedOut): Checkbox
    {
        return Checkbox::make('include_opted_out')
            ->label(trans_choice('filament.email_pilots.opted_out', $optedOut))
            ->helperText(__('filament.email_pilots.opted_out_hint'))
            ->visible(fn (Get $get): bool => $optedOut > 0 && !$get('one_pilot'));
    }

    /**
     * @param Collection<int, User> $pilots
     * @param array<string, mixed>  $data
     */
    private static function send(Collection $pilots, array $data, bool $includeOptedOut): void
    {
        /** @var User $sender */
        $sender = auth()->user();

        $result = app(EmailPilots::class)->handle(
            $sender,
            $pilots,
            $data['subject'],
            $data['body'],
            $includeOptedOut,
        );

        $notes = array_filter([
            $result['skipped'] > 0 ? trans_choice('filament.email_pilots.skipped', $result['skipped']) : null,
            $result['failed'] > 0 ? trans_choice('filament.email_pilots.failed', $result['failed']) : null,
        ]);

        Notification::make()
            ->title($result['sent'] > 0
                ? trans_choice('filament.email_pilots.sent', $result['sent'])
                : __('filament.email_pilots.none_sent'))
            ->body(implode(' ', $notes) ?: null)
            ->status(match (true) {
                $result['failed'] > 0 => 'danger',
                $result['sent'] === 0 => 'warning',
                default               => 'success',
            })
            ->send();
    }
}
