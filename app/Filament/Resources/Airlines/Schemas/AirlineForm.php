<?php

namespace App\Filament\Resources\Airlines\Schemas;

use App\Exceptions\AutosaveFailed;
use App\Features\Assets\AssetService;
use App\Filament\Resources\Airlines\Pages\EditAirline;
use App\Filament\Support\DeletedRecordMessage;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Asset;
use App\Services\ImageUploadService;
use App\Support\Countries;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class AirlineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('filament.airline_information'))
                    ->schema([
                        TextInput::make('icao')
                            ->unique(ignoreRecord: true)
                            ->mutateStateForValidationUsing(fn (?string $state): string => Str::upper((string) $state))
                            ->validationMessages(['unique' => fn (mixed $state): ?string => DeletedRecordMessage::for(Airline::class, 'icao', Str::upper((string) $state))])
                            ->label('ICAO')
                            ->required()
                            ->string()
                            ->maxLength(8),

                        TextInput::make('iata')
                            ->label('IATA')
                            ->string()
                            ->maxLength(8),

                        TextInput::make('callsign')
                            ->rule('max:255')
                            ->label(__('flights.callsign'))
                            ->string(),

                        TextInput::make('name')
                            ->rule('max:50')
                            ->label(__('common.name'))
                            ->required()
                            ->string(),

                        Select::make('country')
                            ->label(label: __('common.country'))
                            ->options(fn (?Model $record): Collection => Countries::getSelectList($record?->country))
                            ->searchable()
                            ->optionsLimit(300)
                            ->native(false),

                        Toggle::make('active')
                            ->label(label: __('common.active'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->inline()
                            ->onColor('success')
                            ->onIcon(Phosphor::CheckLight)
                            ->offColor('danger')
                            ->offIcon(Phosphor::XLight),

                        Toggle::make('low_cost')
                            ->label(__('filament.airline_low_cost'))
                            ->belowLabel(__('filament.airline_low_cost_hint'))
                            ->columnSpanFull()
                            ->inlineLabel()
                            ->inline()
                            ->onColor('success')
                            ->onIcon(Phosphor::CheckLight)
                            ->offColor('danger')
                            ->offIcon(Phosphor::XLight),

                        self::hubs(),
                    ])
                    ->aside()
                    ->description(__('filament.airline_information_description'))
                    ->columnSpanFull()
                    ->columns(3),

                Section::make(__('filament.airline_logo'))
                    ->schema([
                        self::logoUpload(),

                        Image::make(
                            url: fn (Get $get, ?Airline $record): string => (string) self::previewUrl($get('logo'), $record),
                            alt: __('filament.airline_logo'),
                        )
                            ->imageHeight('10rem')
                            ->alignCenter()
                            // Nothing to preview before the airline exists.
                            ->hiddenOn('create')
                            ->visible(fn (Get $get, ?Airline $record): bool => filled(self::previewUrl($get('logo'), $record))),
                    ])
                    // Both children are edit-only, so on create the section would
                    // be an empty heading.
                    ->hiddenWhenAllChildComponentsHidden()
                    ->aside()
                    ->description(__('filament.airline_logo_description'))
                    ->columnSpanFull()
                    ->columns(2),
            ]);
    }

    /**
     * Drag-and-drop logo upload. The file is stored and the record updated as
     * soon as it is dropped.
     *
     * Edit-only: the asset is keyed on the airline's ICAO, so there is nothing
     * to key an upload on until the record exists.
     */
    private static function logoUpload(): FileUpload
    {
        return FileUpload::make('logo')
            ->label('')
            ->hiddenOn('create')
            ->image()
            ->acceptedFileTypes(['image/png', 'image/svg+xml'])
            // The preview lives in the other column of this card, so the drop
            // zone stays a drop zone.
            ->previewable(false)
            // Staging only. persistLogo() moves the file into an `airline-logo`
            // asset and deletes it from here; the private disk keeps an
            // unreviewed upload out of reach in between.
            ->disk(Asset::STORAGE_LOCAL)
            ->directory(Asset::PATH_PREFIX.'/staging')
            // Deterministic staging name, so an abandoned upload is overwritten
            // by the next one rather than accumulating. The field is edit-only,
            // so the record always exists here.
            ->getUploadedFileNameForStorageUsing(
                fn (TemporaryUploadedFile $file, Airline $record): string => $record->id.'.'.strtolower($file->getClientOriginalExtension())
            )
            // Converts to WebP through the shared upload service instead of
            // storing whatever format was dropped; see ImageUploadService.
            ->saveUploadedFileUsing(
                fn (FileUpload $component, TemporaryUploadedFile $file): string => app(ImageUploadService::class)->storeFilamentUpload($component, $file)
            )
            // The column may hold an external URL, which has no file on our disk
            // for the default resolver to stat. Hand those to the preview as-is.
            ->getUploadedFileUsing(function (FileUpload $component, string $file): ?array {
                if (str_contains($file, '://') || str_starts_with($file, '//')) {
                    return [
                        'name' => basename((string) (parse_url($file, PHP_URL_PATH) ?: $file)),
                        'size' => 0,
                        'type' => null,
                        'url'  => $file,
                    ];
                }

                $disk = $component->getDisk();

                if (!$disk->exists($file)) {
                    return null;
                }

                return [
                    'name' => basename($file),
                    'size' => $disk->size($file),
                    'type' => rescue(fn (): ?string => $disk->mimeType($file) ?: null, null, report: false),
                    'url'  => $disk->url($file),
                ];
            })
            ->live()
            // The edit page is the only page this field renders on, and it
            // autosaves through AutosavesFields (its getState() dehydration
            // moves the upload onto the disk, and its re-entrancy guard absorbs
            // the refire that triggers).
            ->afterStateUpdated(fn (FileUpload $component, EditAirline $livewire) => $livewire->runAutosave($component));
    }

    /**
     * URL for the preview pane. The upload field's state is a keyed array while
     * a file is in flight, so unwrap it and fall back to the saved record when
     * there is nothing usable in the form yet.
     */
    private static function previewUrl(mixed $state, ?Airline $record): ?string
    {
        $staged = Arr::first(Arr::wrap($state));

        // A freshly dropped file is still in staging on the private disk, which
        // has no URL. The saved asset is the only thing that renders, so fall
        // through to it and let the autosave swap the preview a moment later.
        if (!is_string($staged) || blank($staged)) {
            return $record?->logo_url;
        }

        return $record?->refresh()->logo_url;
    }

    /**
     * Store the dropped logo as the airline's `airline-logo` asset, so an upload
     * does not wait on the form being submitted. Called from EditAirline's
     * persistAutosavedField (the trait notifies).
     */
    public static function persistLogo(Airline $record, ?string $staged): void
    {
        $assets = app(AssetService::class);

        // Clearing the field removes the mark outright — the row and its file
        // are one thing. The external-URL column is left alone; it is a
        // different way of having a logo, not this one.
        if (blank($staged)) {
            $assets->find(Asset::SLOT_AIRLINE_LOGO, $record->icao)?->delete();
            $record->unsetRelation('logoAsset');

            return;
        }

        $disk = Storage::disk(Asset::STORAGE_LOCAL);

        // A staged file that has gone missing reads as null; storing '' would
        // sniff as `application/x-empty` and throw out of the autosave request
        // instead of leaving the existing mark alone.
        $contents = $disk->get($staged);

        if (blank($contents)) {
            throw new AutosaveFailed(__('filament.airline_logo_save_failed'));
        }

        // ImageUploadService has already converted to WebP and sanitised any
        // SVG on the way into staging; AssetService decides where it lives.
        $assets->storeContents(
            $contents,
            Asset::SLOT_AIRLINE_LOGO,
            $record->icao,
            name: $record->icao,
            userId: auth()->id(),
            // Airline marks render on public flight pages, so they are fetched
            // without a session.
            storage: (string) config('filesystems.public_files'),
        );

        $disk->delete($staged);

        // The relation was resolved before the asset existed; drop the memo so
        // the preview reads the new one rather than the miss.
        $record->unsetRelation('logoAsset');
    }

    /**
     * Not a relationship field: the logo autosave resolves the whole form
     * state, which would save, or reset, choices the admin has not saved yet.
     * The pages call persistHubs() instead.
     */
    private static function hubs(): Select
    {
        return Select::make('hubs')
            ->label(__('filament.airline_hubs'))
            ->helperText(__('filament.airline_hubs_helper'))
            ->multiple()
            ->searchable()
            ->preload()
            ->native(false)
            ->options(fn (): array => Airport::query()
                ->byHub()
                ->orderByIcao()
                ->get(['id', 'icao', 'name'])
                ->mapWithKeys(fn (Airport $hub): array => [$hub->id => $hub->full_name])
                ->all())
            ->afterStateHydrated(fn (Select $component, ?Airline $record): Select => $component->state($record?->hubs()->pluck('airports.id')->all() ?? []))
            ->dehydrated(false)
            ->columnSpanFull();
    }

    /**
     * @param array<array-key, mixed> $airportIds
     */
    public static function persistHubs(Airline $airline, array $airportIds): void
    {
        $airline->hubs()->sync(Airport::query()->byHub()->whereKey($airportIds)->pluck('id'));
    }
}
