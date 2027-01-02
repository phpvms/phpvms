<?php

declare(strict_types=1);

namespace App\Notifications\Messages\Broadcast;

use App\Contracts\Notification;
use App\Features\Tour\Models\UserTour;
use App\Notifications\Concerns\BuildsDiscordEmbeds;
use App\Notifications\DiscordEmbedColor;
use Arthurpar06\DiscordNotifier\Embeds\DiscordEmbed;
use Arthurpar06\DiscordNotifier\Embeds\DiscordEmbedAuthor;
use Arthurpar06\DiscordNotifier\Messages\DiscordMessage;
use Illuminate\Support\Str;

/**
 * Tell the public channel that a pilot completed a tour.
 */
class TourCompleted extends Notification
{
    use BuildsDiscordEmbeds;

    public function __construct(private readonly UserTour $tour) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['discord'];
    }

    /**
     * Checked when the queued post is sent: its pilot may be deleted by then.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->tour->user?->isDeletedAccount() === false;
    }

    public function toDiscord(object $notifiable): DiscordMessage
    {
        $user = $this->tour->user;
        $discordId = $this->discordIdentityId($user);

        $embed = DiscordEmbed::make()
            ->color(DiscordEmbedColor::Success->resolve())
            // Str::limit appends its ellipsis after trimming, so leave room for it.
            ->title(Str::limit(__('notifications.discord.tour_completed', ['tour' => $this->tour->name]), DiscordEmbed::MAX_TITLE - 1, '…'))
            ->description($discordId
                ? __('notifications.discord.tour_completed_by', ['mention' => '<@'.$discordId.'>'])
                : null)
            ->thumbnail($this->discordAvatarUrl($user))
            ->author(DiscordEmbedAuthor::make($user->ident.' - '.$user->name_private)
                ->url(route('frontend.profile.show', [$user->id])))
            ->timestamp(now());

        if ($this->tour->bundle_id !== null) {
            $embed->url(route('frontend.tours.show', $this->tour->bundle_id));
        }

        return DiscordMessage::make()->embed($this->addDiscordFields($embed, [
            __('notifications.discord.fields.legs') => (string) $this->tour->legs_completed,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'user_tour_id' => $this->tour->id,
        ];
    }
}
