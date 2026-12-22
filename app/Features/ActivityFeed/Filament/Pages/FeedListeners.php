<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Filament\Pages;

use App\Enums\Ability;
use App\Enums\NavigationGroup;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\ActivityFeed\Models\FeedListener;
use App\Features\ActivityFeed\Queries\Feed;
use App\Filament\Concerns\AuthorizesAccess;
use App\Filament\Concerns\FormActionIcons;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Override;
use UnitEnum;

/**
 * Config → Feed Listeners: one on/off switch per feed key.
 *
 * Lists the core keys plus every key already recorded or switched, so an
 * addon's key shows here once it has written an entry.
 *
 * @property-read Schema $form
 */
class FeedListeners extends Page
{
    use AuthorizesAccess;
    use FormActionIcons;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Config;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::RssLight;

    /**
     * @return array<int, Ability>
     */
    public static function getPermissionAbilities(): array
    {
        return [Ability::View, Ability::Edit];
    }

    #[Override]
    public static function getNavigationLabel(): string
    {
        return __('filament.feed_listeners');
    }

    #[Override]
    public function getTitle(): string
    {
        return __('filament.feed_listeners');
    }

    public function mount(): void
    {
        $off = FeedListener::query()->where('enabled', false)->pluck('key')->all();

        $this->form->fill(collect($this->keys())->mapWithKeys(fn (string $key): array => [$this->field($key) => !in_array($key, $off, true)])->all());
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('filament.feed_listeners'))
                    ->description(__('filament.feed_listeners_description'))
                    ->icon(Phosphor::RssLight)
                    ->collapsible()
                    ->persistCollapsed()
                    ->schema(array_map(fn (string $key): Toggle => Toggle::make($this->field($key))
                        ->label($key)
                        ->columnSpanFull()
                        ->inlineLabel()
                        ->onColor('success'), $this->keys()))
                    ->footer([
                        Flex::make([
                            Actions::make($this->reversePrimaryButtons([
                                Action::make('save')
                                    ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
                                    ->submit('save')
                                    ->visible(static::canEdit())
                                    ->keyBindings(['mod+s']),
                            ]))->grow(false),
                        ])->grow()->alignment(Alignment::End),
                    ])
                    ->disabled(!static::canEdit()),
            ]);
    }

    public function save(): void
    {
        abort_unless(static::canEdit(), 403);

        $state = $this->form->getState();

        // Only known keys: the form state comes from the browser.
        foreach ($this->keys() as $key) {
            if (array_key_exists($this->field($key), $state)) {
                FeedListener::query()->updateOrCreate(['key' => $key], ['enabled' => (bool) $state[$this->field($key)]]);
            }
        }

        Notification::make()->success()->title(__('filament.feed_listeners_saved'))->send();
    }

    /**
     * The toggle's field name. Dot-free, because a dot nests the form state
     * and `addon.event` would collide with `addon.event.done`.
     */
    private function field(string $key): string
    {
        return 'k'.bin2hex($key);
    }

    /**
     * @return list<string>
     */
    private function keys(): array
    {
        return collect(array_keys(Feed::KEYS))
            ->merge(FeedEntry::query()->distinct()->orderBy('listener')->pluck('listener'))
            ->merge(FeedListener::query()->orderBy('key')->pluck('key'))
            ->unique()
            ->values()
            ->all();
    }
}
