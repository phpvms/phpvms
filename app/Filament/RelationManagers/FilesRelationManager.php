<?php

namespace App\Filament\RelationManagers;

use App\Models\File;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;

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
                    ->requiredWithout('file'),

                FileUpload::make('file')
                    ->label(__('common.file'))
                    ->disk(File::uploadDisk())
                    ->directory('files')
                    ->rule('extensions:'.implode(',', config('phpvms.file_upload_extensions')))
                    ->requiredWithout('url'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table->recordTitleAttribute('name')
            ->description(__('filament.files_description'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name')),

                TextColumn::make('download_count')
                    ->label(trans_choice('common.download', 1)),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->icon(Phosphor::PlusCircleLight)
                    ->mutateDataUsing(function (array $data): array {
                        if (!empty($data['url'])) {
                            $data['path'] = $data['url'];
                        } elseif (!empty($data['file'])) {
                            $data['path'] = $data['file'];
                            $data['disk'] = File::uploadDisk();
                        }

                        return $data;
                    }),
            ])
            ->recordActions([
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

                DeleteAction::make()->before(function (File $record): void {
                    if ($record->disk && !str_contains((string) $record->path, 'http') && Storage::disk($record->disk)->exists($record->path)) {
                        Storage::disk($record->disk)->delete($record->path);
                    }
                }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->before(function (Collection $records): void {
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
                    ->mutateDataUsing(function (array $data): array {
                        if (!empty($data['url'])) {
                            $data['path'] = $data['url'];
                        } elseif (!empty($data['file'])) {
                            $data['path'] = $data['file'];
                            $data['disk'] = File::uploadDisk();
                        }

                        return $data;
                    }),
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
}
