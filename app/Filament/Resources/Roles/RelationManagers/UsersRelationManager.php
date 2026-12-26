<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\RelationManagers;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Who holds the role. Only super admins may change it, as with the roles field
 * on the user form.
 */
class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    #[Override]
    public function isReadOnly(): bool
    {
        $user = Filament::auth()->user();

        return parent::isReadOnly()
            || !$user instanceof User
            || !$user->hasRole(Role::superAdminName());
    }

    public function table(Table $table): Table
    {
        return $table
            // ident is built from the airline's code
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('airline'))
            ->recordTitle(fn (User $record): string => $record->ident.' - '.$record->name)
            ->columns([
                TextColumn::make('ident')
                    ->label('ID')
                    ->searchable(['pilot_id'])
                    ->sortable(['pilot_id']),

                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label(__('common.email'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('state')
                    ->label(__('common.state'))
                    ->badge()
                    ->sortable(),
            ])
            ->defaultSort('name')
            ->checkIfRecordIsSelectableUsing(fn (User $record): bool => $this->canRemove($record))
            ->headerActions([
                AttachAction::make()
                    ->label(__('filament.role_add_users'))
                    ->modalHeading(__('filament.role_add_users'))
                    ->multiple()
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'email', 'pilot_id', 'callsign'])
                    // recordTitle() reads the airline off every option.
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => $query->with('airline')->orderBy('name')),
            ])
            ->recordActions([
                DetachAction::make()
                    ->label(__('filament.role_remove_user'))
                    ->visible(fn (User $record): bool => $this->canRemove($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make()
                        ->label(__('filament.role_remove_users')),
                ]),
            ]);
    }

    /**
     * Super admins cannot drop their own super admin role here, so the site
     * always keeps at least one.
     */
    private function canRemove(User $user): bool
    {
        $role = $this->getOwnerRecord();

        return !$role instanceof Role
            || !RoleResource::isSuperAdmin($role)
            || !$user->is(Filament::auth()->user());
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return trans_choice('common.user', 1);
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return trans_choice('common.user', 2);
    }
}
