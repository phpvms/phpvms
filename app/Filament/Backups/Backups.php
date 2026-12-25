<?php

declare(strict_types=1);

namespace App\Filament\Backups;

use App\Enums\NavigationGroup;
use App\Filament\Concerns\AuthorizesAccess;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Override;
use ShuvroRoy\FilamentSpatieLaravelBackup\Pages\Backups as BaseBackups;
use UnitEnum;

class Backups extends BaseBackups
{
    use AuthorizesAccess;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::DatabaseLight;

    protected static ?int $navigationSort = 4;

    // Same permission as the button that calls this.
    #[Override]
    public function create(string $option = ''): void
    {
        abort_unless((bool) auth()->user()?->can('create-backup'), 403);

        parent::create($option);
    }

    #[Override]
    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return Phosphor::DatabaseLight;
    }

    #[Override]
    public static function getNavigationGroup(): UnitEnum
    {
        return NavigationGroup::System;
    }

    /**
     * The backup action permissions live alongside the page's `view` permission
     * in a single "Backups" group.
     *
     * @return array<int, array{name: string, ability: null, label: string}>
     */
    public static function extraPermissions(): array
    {
        return [
            ['name' => 'create-backup', 'ability' => null, 'label' => __('filament.backup_create')],
            ['name' => 'download-backup', 'ability' => null, 'label' => __('filament.backup_download')],
            ['name' => 'delete-backup', 'ability' => null, 'label' => __('filament.backup_delete')],
        ];
    }
}
