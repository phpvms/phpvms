<?php

declare(strict_types=1);

namespace App\Notifications\Messages\Broadcast;

use App\Contracts\Notification;
use App\Notifications\DiscordEmbedColor;
use Arthurpar06\DiscordNotifier\Embeds\DiscordEmbed;
use Arthurpar06\DiscordNotifier\Messages\DiscordMessage;
use Carbon\CarbonImmutable;

/**
 * Tell the staff channel what each airline earned and spent in a month.
 */
class MonthlyFinances extends Notification
{
    /**
     * @param string                                                                              $month In Y-m format
     * @param list<array{airline: string, currency: string, credits: int, debits: int, net: int}> $rows  Amounts in cents
     */
    public function __construct(
        private readonly string $month,
        private readonly array $rows,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['discord'];
    }

    public function toDiscord(object $notifiable): DiscordMessage
    {
        $month = CarbonImmutable::createFromFormat('!Y-m', $this->month)->translatedFormat('F Y');

        return DiscordMessage::make()->embed(
            DiscordEmbed::make()
                ->color(DiscordEmbedColor::Success->resolve())
                ->title(__('notifications.discord.monthly_finances', ['month' => $month]))
                ->description($this->description())
                ->timestamp(now())
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'month' => $this->month,
            'rows'  => $this->rows,
        ];
    }

    /**
     * One line per airline and currency. Lines that do not fit Discord's limit
     * are dropped whole, so an amount is never cut in half.
     */
    private function description(): string
    {
        $description = '';

        foreach ($this->rows as $row) {
            $line = __('notifications.discord.monthly_finances_line', [
                'airline' => $row['airline'],
                // Several currencies share a symbol, so the code is shown too.
                'currency' => $row['currency'],
                'credits'  => money($row['credits'], $row['currency'])->format(),
                'debits'   => money($row['debits'], $row['currency'])->format(),
                'net'      => money($row['net'], $row['currency'])->format(),
            ])."\n";

            // Keep one character free for the ellipsis.
            if (mb_strlen($description.$line) >= DiscordEmbed::MAX_DESCRIPTION) {
                return $description.'…';
            }

            $description .= $line;
        }

        return rtrim($description);
    }
}
