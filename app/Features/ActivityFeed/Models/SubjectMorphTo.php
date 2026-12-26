<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Override;

/**
 * `FeedEntry::subject()`: maps the feed's short type names when eager loading,
 * which resolves types on the base Model and never asks FeedEntry.
 *
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends MorphTo<TRelatedModel, TDeclaringModel>
 */
final class SubjectMorphTo extends MorphTo
{
    #[Override]
    public function createModelByType($type): Model
    {
        return parent::createModelByType(FeedEntry::TYPES[$type] ?? $type);
    }
}
