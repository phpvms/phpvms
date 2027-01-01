<?php

declare(strict_types=1);

namespace App\Filament\Resources\News\Pages;

use App\Filament\Concerns\HasSaveBar;
use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\News\Schemas\NewsForm;
use App\Models\News;
use App\Services\NewsService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use Override;

class EditNews extends EditRecord
{
    use HasSaveBar {
        afterSave as saveBarAfterSave;
    }

    protected static string $resource = NewsResource::class;

    /** Whether the item was still waiting for its announcement when the form was filled. */
    #[Locked]
    public bool $announcementPending = false;

    #[Override]
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var News $record */
        $record = $this->getRecord();

        $this->announcementPending = $record->notify_on_publish;

        return [...$data, ...NewsForm::publishingState($record)];
    }

    /**
     * @param News $record
     */
    #[Override]
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $attributes = NewsForm::toAttributes($data, $record);

        // Cron announced the item while this page was open. The switch still
        // shows the old choice, which would send a second announcement.
        if ($this->announcementPending && $record->isLive() && !$record->notify_on_publish) {
            unset($attributes['send_notifications']);
        }

        app(NewsService::class)->updateNews([...$attributes, 'id' => $record->id]);

        return $record->refresh();
    }

    /**
     * Refilled so the status and the notification switch match what was saved.
     */
    protected function afterSave(): void
    {
        $this->fillForm();
        $this->saveBarAfterSave();
    }

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }

    protected function saveBarDeleteAction(): ?Action
    {
        return DeleteAction::make()->icon(Phosphor::TrashLight);
    }
}
