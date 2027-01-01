<?php

declare(strict_types=1);

namespace App\Filament\Resources\News\Pages;

use App\Filament\Concerns\ReversePrimaryButtons;
use App\Filament\Resources\News\NewsResource;
use App\Filament\Resources\News\Schemas\NewsForm;
use App\Services\NewsService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Override;

class CreateNews extends CreateRecord
{
    use ReversePrimaryButtons;

    protected static string $resource = NewsResource::class;

    /** A third button does not fit the sidebar's footer. */
    protected static bool $canCreateAnother = false;

    /**
     * NewsService also announces the item, or stores that for later.
     */
    #[Override]
    protected function handleRecordCreation(array $data): Model
    {
        return app(NewsService::class)->addNews([
            ...NewsForm::toAttributes($data),
            'user_id' => Auth::id(),
        ]);
    }

    #[Override]
    protected function getFormActions(): array
    {
        return $this->reversePrimaryButtons(parent::getFormActions());
    }
}
