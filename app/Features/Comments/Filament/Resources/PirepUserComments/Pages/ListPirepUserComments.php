<?php

declare(strict_types=1);

namespace App\Features\Comments\Filament\Resources\PirepUserComments\Pages;

use App\Features\Comments\Filament\Resources\PirepUserComments\PirepUserCommentResource;
use App\Features\Hooks\Facades\Hooks;
use App\Hooks\Filters\FilterAdminListTabs;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ListPirepUserComments extends ListRecords
{
    protected static string $resource = PirepUserCommentResource::class;

    /**
     * @return array<string, Tab>
     */
    #[Override]
    public function getTabs(): array
    {
        return Hooks::filter(new FilterAdminListTabs(static::class, [
            'reported' => Tab::make(__('comments.reported'))
                ->icon(Phosphor::FlagLight)
                ->badge(fn (): ?string => PirepUserCommentResource::getNavigationBadge())
                ->modifyQueryUsing(fn (Builder $query): Builder => PirepUserCommentResource::reported($query)),
            'hidden' => Tab::make(__('comments.hidden'))
                ->icon(Phosphor::EyeSlashLight)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('deleted_at')->whereNotNull('hidden_at')),
            'deleted' => Tab::make(__('comments.deleted'))
                ->icon(Phosphor::TrashLight)
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('deleted_at')),
            'all' => Tab::make(__('comments.all'))
                ->icon(Phosphor::ListBulletsLight),
        ]));
    }
}
