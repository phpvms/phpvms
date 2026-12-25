<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\AssociateAction;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\ImportAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

use function Filament\get_authorization_response;

/**
 * Default permission checks for these Filament components. A column
 * or action that calls disabled()/authorize() itself replaces the default here.
 */
final class WriteGuards
{
    public static function register(): void
    {
        foreach ([CheckboxColumn::class, SelectColumn::class, TextInputColumn::class, ToggleColumn::class] as $class) {
            $class::configureUsing(static fn (Column $column): Column => $column->disabled(
                static fn (mixed $record, Component $livewire): bool => !self::mayWrite($livewire, $record)
            ));
        }

        foreach ([AssociateAction::class, AttachAction::class, DetachAction::class, DetachBulkAction::class, DissociateAction::class, DissociateBulkAction::class] as $class) {
            $class::configureUsing(static fn (Action $action): Action => $action->authorize(
                static fn (Component $livewire): bool => (!$livewire instanceof RelationManager || !$livewire->isReadOnly())
                    && self::mayWrite($livewire)
            ));
        }

        ImportAction::configureUsing(static fn (ImportAction $action): ImportAction => $action->authorize(
            static fn (): bool => Gate::allows('create', $action->getImporter()::getModel())
        ));
    }

    /**
     * On a relation manager the record being changed is the owner's; elsewhere it is the row.
     */
    private static function mayWrite(Component $livewire, mixed $record = null): bool
    {
        $subject = $livewire instanceof RelationManager ? $livewire->getOwnerRecord() : $record;

        return !$subject instanceof Model || get_authorization_response('update', $subject)->allowed();
    }
}
