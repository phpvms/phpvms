<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use App\Filament\Resources\Roles\RoleResource;
use App\Models\Role;
use App\Services\PermissionRegistry;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('filament.role_information'))
                ->description(__('filament.role_information_description'))
                ->schema([
                    TextInput::make('name')
                        ->label(__('common.name'))
                        ->required()
                        ->maxLength(255)
                        ->unique(modifyRuleUsing: fn (Unique $rule, ?Role $record): Unique => $rule
                            ->where('guard_name', $record->guard_name ?? config('roles.guard', 'web')))
                        ->disabled(fn (?Role $record): bool => RoleResource::isSuperAdmin($record))
                        ->columnSpan(1),

                    Toggle::make('disable_activity_checks')
                        ->label(__('filament.disable_activity_checks'))
                        ->belowLabel(__('filament.disable_activity_checks_help'))
                        ->default(false)
                        ->columnSpanFull()
                        ->inlineLabel(),
                ])
                ->aside()
                ->columnSpanFull()
                ->columns(),

            // Super-admins bypass every check, so their grants are not editable.
            Section::make(__('filament.role_permissions'))
                ->visible(fn (?Role $record): bool => RoleResource::isSuperAdmin($record))
                ->schema([
                    Text::make(__('filament.role_super_admin_notice'))
                        ->columnSpanFull(),
                ])
                ->aside()
                ->description(__('filament.role_super_admin_description'))
                ->columnSpanFull(),

            Section::make(__('filament.role_permissions'))
                ->description(__('filament.role_permissions_help'))
                ->hidden(fn (?Role $record): bool => RoleResource::isSuperAdmin($record))
                ->schema([
                    Tabs::make('permissions')
                        ->tabs(static::permissionTabs())
                        ->columnSpanFull(),
                ])
                ->aside()
                ->columnSpanFull(),
        ])->columns(1);
    }

    /**
     * One tab per scope (phpVMS core + each module), holding that scope's
     * permission matrix.
     *
     * @return list<Tab>
     */
    protected static function permissionTabs(): array
    {
        $scopes = [];

        foreach (RoleResource::scopePermissionGroups() as $group) {
            $key = $group['scope_key'];

            $scopes[$key] ??= [
                'label' => $key === PermissionRegistry::CORE_SCOPE
                    ? (string) __('filament.permissions_core_tab')
                    : $group['scope'],
                'groups' => [],
            ];

            $scopes[$key]['groups'][] = $group;
        }

        // Keep the core tab first, modules after.
        uksort($scopes, fn (string $a, string $b): int => match (true) {
            $a === PermissionRegistry::CORE_SCOPE => -1,
            $b === PermissionRegistry::CORE_SCOPE => 1,
            default                               => strcmp($a, $b),
        });

        $tabs = [];

        foreach ($scopes as $scope) {
            $tabs[] = Tab::make($scope['label'])
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2, 'xl' => 3])
                        ->schema(array_map(static::permissionFieldset(...), $scope['groups'])),
                ]);
        }

        // Permission-backed OAuth API scopes get their own tab, separate from the
        // admin permission matrix. Always present so the capability is
        // discoverable even before a module registers any.
        $tabs[] = static::apiScopeTab();

        return $tabs;
    }

    /**
     * The dedicated "API Scopes" tab: one fieldset per registering module, or an
     * empty-state hint when no API scopes are registered.
     */
    protected static function apiScopeTab(): Tab
    {
        $groups = RoleResource::apiPermissionGroups();

        if ($groups === []) {
            return Tab::make(__('filament.permissions_api_tab'))
                ->schema([
                    Placeholder::make('api_scopes_empty')
                        ->hiddenLabel()
                        ->content(__('filament.permissions_api_empty')),
                ]);
        }

        return Tab::make(__('filament.permissions_api_tab'))
            ->schema([
                Grid::make(['default' => 1, 'md' => 2, 'xl' => 3])
                    ->schema(array_map(static::permissionFieldset(...), $groups)),
            ]);
    }

    /**
     * A compact bordered fieldset for a single permission group.
     *
     * @param array{key: string, label: string, type: string, scope: string, scope_key: string, permissions: list<array{name: string, ability: ?string, label: string}>} $group
     */
    protected static function permissionFieldset(array $group): Fieldset
    {
        $options = [];

        foreach ($group['permissions'] as $permission) {
            $options[$permission['name']] = $permission['label'];
        }

        return Fieldset::make($group['label'])
            ->columnSpan(1)
            ->columns(1)
            ->schema([
                CheckboxList::make('permissions.'.RoleResource::safeKey($group['key']))
                    ->hiddenLabel()
                    ->options($options)
                    ->disableOptionWhen(fn (string $value): bool => !(Filament::auth()->user()?->can($value) ?? false))
                    ->helperText(match ($group['key']) {
                        'page:global-slot', 'page:theme'                                        => __('filament.permissions_trust_script'),
                        'resource:news', 'resource:page', 'resource:airport', 'resource:flight' => __('filament.permissions_trust_html'),
                        'custom:Developers'                                                     => __('filament.permissions_trust_logs'),
                        default                                                                 => null,
                    })
                    ->bulkToggleable()
                    ->columns(1),
            ]);
    }
}
