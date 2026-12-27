<?php

declare(strict_types=1);

namespace App\Notifications\Channels;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Queue\SerializesAndRestoresModelIdentifiers;

/**
 * A model in the mail template arguments. SerializesModels only sees direct
 * properties, so without this the queue stores the model with its relations.
 */
final class QueuedModel
{
    use SerializesAndRestoresModelIdentifiers;

    public function __construct(public Model|Collection $value) {}

    public function __serialize(): array
    {
        $models = $this->value instanceof Model ? collect([$this->value]) : $this->value->toBase();

        // Unsaved, or a mix of classes: there is nothing to load it again from
        if ($models->contains(fn (Model $model): bool => !$model->exists) || $models->map(fn (Model $model): string => $model::class)->unique()->count() > 1) {
            return ['value' => $this->value];
        }

        // Changed in memory: keep the values, but not the relations
        if ($models->contains(fn (Model $model): bool => $model->isDirty())) {
            return [
                'value' => $this->value instanceof Model
                    ? $this->value->withoutRelations()
                    : $this->value->map->withoutRelations(),
                'relations' => $this->value->getQueueableRelations(),
            ];
        }

        return ['value' => $this->getSerializedPropertyValue($this->value)];
    }

    public function __unserialize(array $data): void
    {
        $this->value = $this->getRestoredPropertyValue($data['value']);

        if (isset($data['relations'])) {
            $this->value->loadMissing($data['relations']);
        }
    }
}
