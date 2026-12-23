<?php

declare(strict_types=1);

namespace App\Features\Comments\Filament\Resources\PirepUserComments;

use App\Enums\NavigationGroup;
use App\Features\Comments\Actions\HideComment;
use App\Features\Comments\Filament\Resources\PirepUserComments\Pages\ListPirepUserComments;
use App\Features\Comments\Models\PirepUserComment;
use App\Filament\Resources\Pireps\PirepResource;
use App\Models\User;
use BackedEnum;
use Filafly\Icons\Phosphor\Enums\Phosphor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Override;
use UnitEnum;

/**
 * The moderation queue for pilot comments on PIREPs. List only: staff hide,
 * resolve reports, delete and restore from the row.
 */
class PirepUserCommentResource extends Resource
{
    protected static ?string $model = PirepUserComment::class;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Operations;

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Phosphor::ChatsCircleLight;

    protected static ?string $slug = 'pirep-comments';

    /**
     * Comments with an open report; the Reported tab and the nav badge share it.
     *
     * @param  Builder<PirepUserComment> $query
     * @return Builder<PirepUserComment>
     */
    public static function reported(Builder $query): Builder
    {
        return $query->whereNull('deleted_at')->whereHas('reports', fn (Builder $report): Builder => $report->whereNull('resolved_at'));
    }

    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class])
            ->with(['user', 'pirep.airline', 'reports.user'])
            ->withCount(['reports as open_reports_count' => fn (Builder $report): Builder => $report->whereNull('resolved_at')]);
    }

    #[Override]
    public static function getNavigationBadge(): ?string
    {
        $count = self::reported(PirepUserComment::query())->count();

        return $count > 0 ? (string) $count : null;
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('body')->label(__('comments.comment'))->limit(80)->wrap(),
                // name_private is an accessor, so search the real columns behind it.
                TextColumn::make('user.name_private')->label(trans_choice('common.pilot', 1))->searchable(['name', 'pilot_id']),
                TextColumn::make('pirep.ident')
                    ->label(trans_choice('common.pirep', 1))
                    ->url(fn (PirepUserComment $record): string => PirepResource::getUrl('view', ['record' => $record->pirep_id])),
                TextColumn::make('open_reports_count')->label(__('comments.reports'))->badge()->color('danger'),
                TextColumn::make('created_at')->label(__('comments.posted'))->since()->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('hide')
                    ->label(fn (PirepUserComment $record): string => $record->hidden_at === null ? __('comments.hide') : __('comments.unhide'))
                    ->icon(fn (PirepUserComment $record): Phosphor => $record->hidden_at === null ? Phosphor::EyeSlashLight : Phosphor::EyeLight)
                    ->authorize('update')
                    ->hidden(fn (PirepUserComment $record): bool => $record->trashed())
                    ->action(fn (PirepUserComment $record) => app(HideComment::class)->handle(self::staff(), $record, $record->hidden_at === null)),
                Action::make('resolve')
                    ->label(__('comments.resolve'))
                    ->icon(Phosphor::CheckCircleLight)
                    ->authorize('update')
                    ->visible(fn (PirepUserComment $record): bool => $record->getAttribute('open_reports_count') > 0)
                    ->action(fn (PirepUserComment $record): int => $record->reports()->whereNull('resolved_at')->update([
                        'resolved_at' => now(),
                        'resolved_by' => self::staff()->id,
                    ])),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    /**
     * The View modal: the full comment and every report on it.
     */
    #[Override]
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('body')->label(__('comments.comment'))->columnSpanFull(),
            RepeatableEntry::make('reports')
                ->label(__('comments.reports'))
                ->schema([
                    TextEntry::make('user.name_private')->label(trans_choice('common.pilot', 1)),
                    TextEntry::make('reason')->label(__('comments.reason'))->placeholder('-'),
                    TextEntry::make('created_at')->label(__('comments.reported'))->since(),
                    TextEntry::make('resolved_at')->label(__('comments.resolved'))->since()->placeholder('-'),
                ])
                ->columns(4)
                ->columnSpanFull(),
        ]);
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ListPirepUserComments::route('/'),
        ];
    }

    #[Override]
    public static function getModelLabel(): string
    {
        return __('comments.comment');
    }

    #[Override]
    public static function getPluralModelLabel(): string
    {
        return __('comments.comments');
    }

    private static function staff(): User
    {
        $user = Filament::auth()->user();
        assert($user instanceof User);

        return $user;
    }
}
