<?php

declare(strict_types=1);

namespace App\Contracts;

use Illuminate\Database\Eloquent\Builder;

/**
 * @property mixed $id
 * @property bool  $skip_mutator
 *
 * @mixin Builder
 */
abstract class Model extends \Illuminate\Database\Eloquent\Model
{
    /**
     * Max length of ID for string columns
     */
    public const ID_MAX_LENGTH = 16; // @pest-ignore-type

    /**
     * Alphabet used to generate Nano ID primary keys
     */
    public const ID_ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyz'; // @pest-ignore-type

    /**
     * For the factories, skip the mutators. Only apply to one instance
     *
     * @var bool
     */
    public $skip_mutator = false; // @pest-ignore-type

    public static array $rules = [];
}
