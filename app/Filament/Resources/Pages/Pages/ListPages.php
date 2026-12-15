<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Services\PageService;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Validation\ValidationException;
use Override;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            $this->createHomepageAction(),
            CreateAction::make()
                ->icon(Phosphor::PlusCircleLight),
        ];
    }

    /**
     * A one-click start for the front page: a public draft claiming the root.
     *
     * Offered only while the root is free and the user may create pages. Both
     * are checked again when the action runs, because the list can be open
     * while someone else claims the root.
     */
    private function createHomepageAction(): Action
    {
        return Action::make('createHomepage')
            ->label(__('filament.page_section_editor.create_homepage'))
            ->icon(Phosphor::HouseLight)
            ->color('gray')
            ->visible(fn (): bool => $this->canCreateHomepage())
            ->action(fn () => $this->createHomepageDraft());
    }

    /**
     * Create the draft and open it.
     *
     * Public so the execution path can be re-run after the screen went stale:
     * the checks below are the ones that matter, not the ones that hid the
     * button when the page was rendered.
     */
    public function createHomepageDraft(): void
    {
        if (!$this->canCreateHomepage()) {
            Notification::make()
                ->title(__('filament.page_section_editor.homepage_claimed'))
                ->danger()
                ->send();

            return;
        }

        try {
            $page = app(PageService::class)->createHomepageDraft();
        } catch (ValidationException $validationException) {
            Notification::make()
                ->title(collect($validationException->errors())->flatten()->first() ?? __('filament.page_section_editor.homepage_claimed'))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title(__('filament.page_section_editor.homepage_created'))
            ->success()
            ->send();

        $this->redirect(PageResource::getUrl('edit', ['record' => $page]));
    }

    private function canCreateHomepage(): bool
    {
        return (auth()->user()?->can('create', Page::class) ?? false)
            && app(PageService::class)->pathIsAvailable(PageService::ROOT_PATH);
    }
}
