<?php

namespace App\Filament\Resources\Invites;

use App\Filament\Resources\Invites\Pages\ManageInvites;
use App\Filament\Resources\Invites\Schemas\InviteForm;
use App\Filament\Resources\Invites\Tables\InvitesTable;
use App\Models\Invite;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Override;

class InviteResource extends Resource
{
    protected static ?string $model = Invite::class;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::EnvelopeLight;

    protected static bool $shouldRegisterNavigation = false;

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return InviteForm::configure($schema);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return InvitesTable::configure($table);
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ManageInvites::route('/'),
        ];
    }

    #[Override]
    public static function canAccess(): bool
    {
        return parent::canAccess() && setting('general.invite_only_registrations', false);
    }

    #[Override]
    public static function getModelLabel(): string
    {
        return __('common.invite');
    }
}
