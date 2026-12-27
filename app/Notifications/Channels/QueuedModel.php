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
        return ['value' => $this->getSerializedPropertyValue($this->value)];
    }

    public function __unserialize(array $data): void
    {
        $this->value = $this->getRestoredPropertyValue($data['value']);
    }
}
