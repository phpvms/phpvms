<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

final class DeletedRecordMessage
{
    /**
     * Unique indexes also count deleted records, which lists hide.
     * Null keeps Filament's own "already taken" message.
     *
     * @param class-string<Model> $model
     */
    public static function for(string $model, string $column, mixed $value): ?string
    {
        $record = $model::query()->withoutGlobalScope(SoftDeletingScope::class)
            ->whereNotNull('deleted_at')->firstWhere($column, $value);

        return $record === null ? null : __('common.taken_by_deleted', ['name' => $record->getAttribute('name')]);
    }
}
