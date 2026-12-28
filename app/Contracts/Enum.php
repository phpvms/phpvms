<?php

namespace App\Contracts;

/**
 * The phpvms 7 enum base, kept so 7.x add-ons still load.
 *
 * @deprecated fully removed in phpvms 8.1; use a native backed enum, as in App\Enums
 */
abstract class Enum
{
    protected static array $labels = [];

    public static function label($value): string // @pest-ignore-type
    {
        return isset(static::$labels[$value]) ? trans(static::$labels[$value]) : $value;
    }

    public static function select($add_blank = false): array // @pest-ignore-type
    {
        $labels = $add_blank ? [''] : [];

        foreach (static::$labels as $key => $label) {
            $labels[$key] = trans($label);
        }

        return $labels;
    }
}
