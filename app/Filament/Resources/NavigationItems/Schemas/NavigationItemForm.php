<?php

declare(strict_types=1);

namespace App\Filament\Resources\NavigationItems\Schemas;

use App\Enums\NavigationTarget;
use App\Enums\PageType;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Services\NavigationService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;

class NavigationItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.navigation_items.label'))
                    ->id('navigation-item')
                    ->aside()
                    ->description(__('filament.navigation_items_description'))
                    ->schema([
                        Grid::make()
                            ->schema([
                                TextInput::make('name')
                                    ->rule('max:255')
                                    ->label(__('filament.navigation_items.name'))
                                    ->helperText(__('filament.navigation_items.name_helper'))
                                    ->required()
                                    ->string(),

                                TextInput::make('label')
                                    ->rule('max:255')
                                    ->label(__('filament.navigation_items.label'))
                                    ->helperText(__('filament.navigation_items.label_helper'))
                                    ->required()
                                    ->string(),

                                TextInput::make('icon')
                                    ->label(__('common.icon'))
                                    ->helperText(__('filament.navigation_items.icon_helper'))
                                    ->regex(NavigationService::ICON_PATTERN)
                                    ->string(),
                            ])
                            ->columnSpanFull()
                            ->columns(2),

                        Select::make('parent_id')
                            ->label(__('filament.navigation_items.parent'))
                            ->placeholder(__('filament.navigation_items.parent_none'))
                            ->options(fn (?NavigationItem $record): array => self::parentOptions($record))
                            ->native(false)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make(__('filament.navigation_items.target_type'))
                    ->id('navigation-item-target')
                    ->aside()
                    ->description(__('filament.navigation_items_target_description'))
                    ->schema([
                        Select::make('target_type')
                            ->label(__('filament.navigation_items.target_type'))
                            ->options(NavigationTarget::class)
                            ->default(NavigationTarget::PAGE)
                            ->native(false)
                            ->required()
                            ->live(),

                        Select::make('target_value')
                            ->label(__('filament.navigation_items.target_page'))
                            ->options(fn (): array => Page::query()
                                ->where('type', PageType::PAGE)
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->native(false)
                            ->required()
                            ->visible(fn (Get $get): bool => $get('target_type') === NavigationTarget::PAGE->value
                                || $get('target_type') === NavigationTarget::PAGE),

                        Select::make('target_value')
                            ->label(__('filament.navigation_items.target_route'))
                            ->options(fn (): array => self::routeOptions())
                            ->searchable()
                            ->native(false)
                            ->required()
                            ->visible(fn (Get $get): bool => $get('target_type') === NavigationTarget::ROUTE->value
                                || $get('target_type') === NavigationTarget::ROUTE),

                        TextInput::make('target_value')
                            ->rule('max:255')
                            ->label(__('filament.navigation_items.target_url'))
                            ->url()
                            ->required()
                            ->visible(fn (Get $get): bool => $get('target_type') === NavigationTarget::URL->value
                                || $get('target_type') === NavigationTarget::URL),
                    ])
                    ->columnSpanFull(),

                Section::make(__('filament.navigation_items.options'))
                    ->id('navigation-item-options')
                    ->aside()
                    ->description(__('filament.navigation_items_options_description'))
                    ->schema([
                        Toggle::make('visible')
                            ->label(__('filament.navigation_items.visible'))
                            ->belowLabel(__('filament.navigation_items.visible_helper'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->default(true)
                            ->offIcon(Phosphor::XLight)
                            ->offColor('danger')
                            ->onIcon(Phosphor::CheckLight)
                            ->onColor('success'),

                        Toggle::make('public')
                            ->label(__('common.public'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->default(true)
                            ->offIcon(Phosphor::XLight)
                            ->offColor('danger')
                            ->onIcon(Phosphor::CheckLight)
                            ->onColor('success'),

                        Toggle::make('new_window')
                            ->label(__('filament.should_open_in_new_tab'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->offIcon(Phosphor::XLight)
                            ->offColor('danger')
                            ->onIcon(Phosphor::CheckLight)
                            ->onColor('success'),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Every item except this one and its own descendants — nesting an item under
     * its own child would orphan the branch from the menu root.
     *
     * @return array<int, string>
     */
    private static function parentOptions(?NavigationItem $record): array
    {
        return NavigationItem::query()
            ->when($record instanceof NavigationItem, fn (Builder $q) => $q->whereKeyNot($record->getKey()))
            ->ordered()
            ->get(['id', 'name', 'label'])
            ->mapWithKeys(fn (NavigationItem $item): array => [(int) $item->id => (string) ($item->name ?? $item->label)])
            ->reject(fn (string $name, int $id): bool => $record instanceof NavigationItem
                && self::descendsFrom($id, (int) $record->getKey()))
            ->all();
    }

    private static function descendsFrom(int $candidate, int $ancestor): bool
    {
        $item = NavigationItem::find($candidate);

        while ($item?->parent_id !== null) {
            if ($item->parent_id === $ancestor) {
                return true;
            }

            $item = $item->parent;
        }

        return false;
    }

    /**
     * Named GET routes an admin could plausibly link to.
     *
     * @return array<string, string>
     */
    private static function routeOptions(): array
    {
        $options = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $name = $route->getName();

            if ($name === null || !str_starts_with($name, 'frontend.')) {
                continue;
            }

            // A route with required parameters cannot be linked without them,
            // and a menu link is a GET.
            if ($route->parameterNames() !== [] || !in_array('GET', $route->methods(), true)) {
                continue;
            }

            $options[$name] = $name;
        }

        ksort($options);

        return $options;
    }
}
