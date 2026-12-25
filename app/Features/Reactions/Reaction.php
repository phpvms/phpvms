<?php

declare(strict_types=1);

namespace App\Features\Reactions;

use App\Models\User;

/**
 * The reaction set, in picker order. The value is the stored key. A pilot's
 * airline logo is one more reaction, keyed `airline:{airline_id}`.
 */
enum Reaction: string
{
    case Upvote = 'upvote';
    case ThumbsUp = 'thumbs_up';
    case ThumbsDown = 'thumbs_down';
    case Laugh = 'laugh';
    case Hooray = 'hooray';
    case Confused = 'confused';
    case Heart = 'heart';
    case Rocket = 'rocket';
    case Eyes = 'eyes';

    public const string AIRLINE_PREFIX = 'airline:';

    /** The character, for alt text. Upvote is drawn as an icon. */
    public function emoji(): string
    {
        return match ($this) {
            self::Upvote     => '⬆️',
            self::ThumbsUp   => '👍',
            self::ThumbsDown => '👎',
            self::Laugh      => '😄',
            self::Hooray     => '🎉',
            self::Confused   => '😕',
            self::Heart      => '❤️',
            self::Rocket     => '🚀',
            self::Eyes       => '👀',
        };
    }

    public function image(): ?string
    {
        $code = match ($this) {
            self::Upvote     => null,
            self::ThumbsUp   => '1f44d',
            self::ThumbsDown => '1f44e',
            self::Laugh      => '1f604',
            self::Hooray     => '1f389',
            self::Confused   => '1f615',
            self::Heart      => '2764_fe0f',
            self::Rocket     => '1f680',
            self::Eyes       => '1f440',
        };

        return $code === null ? null : 'https://fonts.gstatic.com/s/e/notoemoji/latest/'.$code.'/512.png';
    }

    /**
     * The keys a pilot may add.
     *
     * @return list<string>
     */
    public static function keysFor(User $user): array
    {
        $keys = array_column(self::cases(), 'value');

        // The pilot may come from a list, where lazy loading is refused
        $user->loadMissing('airline.logoAsset');

        if (filled($user->airline?->logo_url)) {
            $keys[] = self::AIRLINE_PREFIX.$user->airline->id;
        }

        return $keys;
    }
}
