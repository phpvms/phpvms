<?php

declare(strict_types=1);

namespace App\Livewire\Filament;

use App\Models\File;
use App\Models\Purchase;
use App\Services\PurchaseService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

use function Filament\get_authorization_response;

/**
 * The pilots who bought a file, with a refund for each. Whoever may change the
 * file's owner may use it.
 */
final class FileBuyers extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public File $file;

    /**
     * On every request, as permissions can change while the list is open
     */
    public function booted(): void
    {
        $owner = $this->file->owner()->withTrashed()->first();

        abort_if($owner === null, 403);
        get_authorization_response('update', $owner)->authorize();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Purchase::query()
                ->with('user')
                ->where('item_type', $this->file->getMorphClass())
                ->where('item_id', $this->file->id))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label(trans_choice('common.pilot', 1))
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label(__('filament.files.bought_at'))
                    ->date()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label(__('filament.files.paid'))
                    ->formatStateUsing(fn (Purchase $record): string => $this->paid($record)),
            ])
            ->recordActions([
                Action::make('refund')
                    ->label(__('filament.files.refund'))
                    ->icon(Phosphor::ArrowCounterClockwiseLight)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(fn (Purchase $record): string => __('filament.files.refund_confirm', [
                        'amount' => $this->paid($record),
                        'pilot'  => $record->user->name ?? '#'.$record->user_id,
                    ]))
                    ->action(function (Purchase $record): void {
                        app(PurchaseService::class)->refund($record);

                        Notification::make()
                            ->title(__('filament.files.refunded'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public function render(): View
    {
        return view('livewire.filament.file-buyers');
    }

    private function paid(Purchase $purchase): string
    {
        return money($purchase->amount, $purchase->currency)->format();
    }
}
