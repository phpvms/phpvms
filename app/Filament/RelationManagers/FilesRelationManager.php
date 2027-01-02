<?php

namespace App\Filament\RelationManagers;

use App\Livewire\Filament\FileBuyers;
use App\Models\File;
use App\Services\FileService;
use App\Support\Money;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Override;
use RuntimeException;

class FilesRelationManager extends RelationManager
{
    use AuthorizesThroughOwner;

    protected static string $relationship = 'files';

    #[Override]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->rule('max:255')
                    ->label(__('common.name'))
                    ->required()
                    ->string(),

                TextInput::make('description')
                    ->rule('max:255')
                    ->label(__('common.description'))
                    ->string(),

                TextInput::make('url')
                    ->label('URL')
                    ->url()
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get): ?string => filled($get('url')) && (float) $get('price') > 0 ? __('filament.files.link_warning') : null)
                    ->required(fn (Get $get, ?File $record): bool => blank($get('file')) && (!$record instanceof File || $this->isLink($record))),

                FileUpload::make('file')
                    ->label(__('common.file'))
                    ->disk(File::uploadDisk())
                    ->directory('files')
                    ->rule('extensions:'.implode(',', config('phpvms.file_upload_extensions')))
                    ->helperText(fn (?File $record): ?string => $record instanceof File ? __('filament.files.keep_file') : null)
                    ->required(fn (Get $get, ?File $record): bool => blank($get('url')) && !$record instanceof File),

                TextInput::make('price')
                    ->label(__('filament.files.price'))
                    ->helperText(__('filament.files.price_help'))
                    ->numeric()
                    ->step(1 / $this->subunit())
                    ->minValue(0)
                    ->maxValue(9999999999)
                    ->live(onBlur: true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table->recordTitleAttribute('name')
            ->description(__('filament.files_description'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name')),

                TextColumn::make('price')
                    ->label(__('filament.files.price'))
                    ->formatStateUsing(fn (int $state): string => (string) new Money($state))
                    ->placeholder(__('filament.files.free')),

                TextColumn::make('purchases_count')
                    ->counts('purchases')
                    ->label(__('filament.files.buyers')),

                TextColumn::make('download_count')
                    ->label(trans_choice('common.download', 1)),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->icon(Phosphor::PlusCircleLight)
                    ->mutateDataUsing($this->fileData(...)),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make()
                        ->mutateRecordDataUsing(fn (array $data, File $record): array => [
                            ...$data,
                            'price' => $record->isPriced() ? $record->price / $this->subunit() : null,
                            'url'   => $this->isLink($record) ? $record->path : null,
                            'file'  => null,
                        ])
                        ->using($this->updateFile(...)),

                    Action::make('buyers')
                        ->icon(Phosphor::UsersLight)
                        ->label(__('filament.files.buyers'))
                        ->authorize(fn (File $record): bool => $this->getEditAuthorizationResponse($record)->allowed())
                        ->visible(fn (File $record): bool => (int) $record->getAttribute('purchases_count') > 0)
                        ->slideOver()
                        ->schema(fn (File $record): array => [Livewire::make(FileBuyers::class, ['file' => $record])])
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(__('common.close')),

                    Action::make('download')
                        ->icon(Phosphor::LinkLight)
                        ->label(__('common.link_to_file'))
                        ->action(fn (File $record) => Storage::disk($record->disk)->download($record->path, Str::kebab($record->name)))
                        ->visible(fn (File $record): bool => $record->disk && !str_contains((string) $record->path, 'http') && Storage::disk($record->disk)->exists($record->path)),

                    Action::make('view_file')
                        ->icon(Phosphor::LinkLight)
                        ->label(__('common.link_to_file'))
                        ->url(fn (File $record): string => $record->path, shouldOpenInNewTab: true)
                        ->hidden(fn (File $record): bool => $record->disk && !str_contains((string) $record->path, 'http') && Storage::disk($record->disk)->exists($record->path)),

                    DeleteAction::make()
                        ->modalDescription(fn (File $record): ?string => $this->boughtWarning((int) $record->getAttribute('purchases_count')))
                        ->before(function (File $record): void {
                            if ($record->disk && !str_contains((string) $record->path, 'http') && Storage::disk($record->disk)->exists($record->path)) {
                                Storage::disk($record->disk)->delete($record->path);
                            }
                        }),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription(fn (Collection $records): ?string => $this->boughtWarning((int) $records->loadCount('purchases')->sum('purchases_count')))
                        ->before(function (Collection $records): void {
                            /** @var Collection<int, File> $records */
                            $records->each(function (File $record): void {
                                if ($record->disk && !str_contains((string) $record->path, 'http') && Storage::disk($record->disk)->exists($record->path)) {
                                    Storage::disk($record->disk)->delete($record->path);
                                }
                            });
                        }),
                ]),
            ])
            ->emptyStateActions([
                CreateAction::make()->icon(Phosphor::PlusCircleLight)
                    ->mutateDataUsing($this->fileData(...)),
            ]);
    }

    #[Override]
    protected static function getModelLabel(): string
    {
        return __('common.file');
    }

    #[Override]
    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return str(__('common.file'))
            ->plural()
            ->toString();
    }

    /**
     * Turn the form's fields into the file's columns
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function fileData(array $data): array
    {
        $data['price'] = filled($data['price'] ?? null) ? Money::convertToSubunit($data['price']) : null;

        if (!empty($data['url'])) {
            $data['path'] = $data['url'];
        } elseif (!empty($data['file'])) {
            $data['path'] = $data['file'];
            $data['disk'] = File::uploadDisk();
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function updateFile(File $record, array $data, RelationManager $livewire): File
    {
        // The old link is still filled in when a file is uploaded to replace it
        if (!empty($data['file'])) {
            $data['url'] = null;
        }

        $attrs = $this->fileData($data);
        if (!empty($data['url'])) {
            $attrs['disk'] = null;
        }

        try {
            return app(FileService::class)->update($record, $attrs);
        } catch (RuntimeException $runtimeException) {
            report($runtimeException);

            throw ValidationException::withMessages([
                'mountedActions.'.array_key_last($livewire->mountedActions).'.data.price' => __('filament.files.move_failed'),
            ]);
        }
    }

    private function boughtWarning(int $buyers): ?string
    {
        return $buyers > 0 ? trans_choice('filament.files.delete_bought', $buyers) : null;
    }

    private function isLink(File $file): bool
    {
        return Str::startsWith((string) $file->path, 'http');
    }

    /**
     * How many of the smallest unit make one of the currency (100 for dollars, 1 for yen)
     */
    private function subunit(): int
    {
        return Money::convertToSubunit(1);
    }
}
