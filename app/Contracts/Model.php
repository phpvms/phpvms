<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Traits\SerializesDates;
use Illuminate\Database\Eloquent\Builder;

/**
 * @property mixed $id
 * @property bool  $skip_mutator
 *
 * @mixin Builder
 */
abstract class Model extends \Illuminate\Database\Eloquent\Model
{
    use SerializesDates;

    /**
     * Max length of ID for string columns
     */
    public const ID_MAX_LENGTH = 16;

    /**
     * Alphabet used to generate Nano ID primary keys
     */
    public const ID_ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyz';

    /**
     * For the factories, skip the mutators. Only apply to one instance
     */
    public $skip_mutator = false;

    public static array $rules = [];
}
