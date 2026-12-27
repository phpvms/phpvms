<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Tables;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\Role;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('permissions_count')
                    ->label(trans_choice('common.permission', 2))
                    ->counts('permissions')
                    ->badge(),

                TextColumn::make('users_count')
                    ->label(trans_choice('common.user', 2))
                    ->counts('users')
                    ->badge()
                    ->sortable(),

                IconColumn::make('disable_activity_checks')
                    ->label(__('filament.disable_activity_checks'))
                    ->boolean(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make()
                        ->hidden(fn (Role $record): bool => RoleResource::isSuperAdmin($record)),
                ]),
            ]);
    }
}
