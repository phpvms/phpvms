<?php

namespace App\Support\Units;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Illuminate\Contracts\Support\Arrayable;
use Stringable;

class Time implements Arrayable, Stringable
{
    public int|float $hours;

    public int $minutes;

    public static function init(int|float|string|null $minutes, int|float|string|null $hours): self
    {
        return new self($minutes, $hours);
    }

    /**
     * Pass just minutes to figure out how many hours
     * Or both hours and minutes
     */
    public function __construct(int|float|string|null $minutes, int|float|string|null $hours = null)
    {
        $minutes = (int) $minutes;

        $this->hours = empty($hours) ? floor($minutes / 60) : (int) $hours;

        $this->minutes = $minutes % 60;
    }

    /**
     * Get the total number minutes, adding up the hours
     */
    public function getMinutes(): int|float
    {
        return ($this->hours * 60) + $this->minutes;
    }

    /**
     * Alias to getMinutes()
     *
     * @alias getMinutes()
     */
    public function asInt(): int|float
    {
        return $this->getMinutes();
    }

    /**
     * Return a time string
     */
    public function __toString(): string
    {
        return $this->hours.'h '.$this->minutes.'m';
    }

    public function toObject(): int|float
    {
        return $this->getMinutes();
    }

    /**
     * Get the instance as an array.
     */
    public function toArray(): float|int|array
    {
        return $this->getMinutes();
    }

    /**
     * @param int $minutes
     */
    public static function minutesToTimeParts(int|float|string|null $minutes): array
    {
        $hours = floor($minutes / 60);
        $minutes %= 60;

        return ['h' => $hours, 'm' => $minutes];
    }

    public static function minutesToTimeString(int|float|string|null $minutes): string
    {
        $hm = self::minutesToTimeParts($minutes);

        return $hm['h'].'h '.$hm['m'].'m';
    }

    /**
     * Convert seconds to an array of hours, minutes, seconds
     *
     * @param  int                                 $seconds
     * @return array{'h': int, 'm': int, 's': int}
     *
     * @throws Exception
     */
    public static function secondsToTimeParts(int|float|string $seconds): array
    {
        $dtF = new DateTimeImmutable('@0', new DateTimeZone('UTC'));
        $dtT = new DateTimeImmutable('@'.$seconds, new DateTimeZone('UTC'));

        $t = $dtF->diff($dtT);

        $retval = [];
        $retval['h'] = (int) $t->format('%h');
        $retval['m'] = (int) $t->format('%i');
        $retval['s'] = (int) $t->format('%s');

        return $retval;
    }

    /**
     * Convert seconds to HH MM format
     *
     * @param int $seconds
     *
     * @throws Exception
     */
    public static function secondsToTimeString(int|float|string $seconds, bool $incl_sec = false): string
    {
        $hms = self::secondsToTimeParts($seconds);
        $format = $hms['h'].'h '.$hms['m'].'m';
        if ($incl_sec) {
            $format .= ' '.$hms['s'].'s';
        }

        return $format;
    }

    public static function minutesToSeconds(int|float|string|null $minutes): int|float
    {
        return $minutes * 60;
    }

    /**
     * Convert the seconds to minutes and then round it up
     */
    public static function secondsToMinutes(int|float|string|null $seconds): float
    {
        return ceil($seconds / 60);
    }

    /**
     * Convert hours to minutes. Pretty complex
     */
    public static function minutesToHours(int|float|string|null $minutes): int|float
    {
        return $minutes / 60;
    }

    public static function hoursToMinutes(int|float $hours, int|float|null $minutes = null): int
    {
        $total = (int) $hours * 60;
        if ($minutes) {
            $total += (int) $minutes;
        }

        return $total;
    }
}
