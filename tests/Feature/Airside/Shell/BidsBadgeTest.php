<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Enums\NavigationTarget;
use App\Models\Bid;
use App\Models\NavigationItem;

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();

    NavigationItem::factory()->create([
        'name'         => 'Bids',
        'label'        => 'ui.nav_bids',
        'target_type'  => NavigationTarget::ROUTE,
        'target_value' => 'frontend.flights.bids',
        'public'       => false,
    ]);
});

/**
 * Each copy of the Bids item (the sidebar prints its slot for mobile and for
 * desktop), as whether the server hid it and the count in its badge.
 *
 * @return list<array{hidden: bool, badge: ?string}>
 */
function bidsItems(string $html): array
{
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8">'.$html);
    $xpath = new DOMXPath($dom);
    $items = [];

    foreach ($xpath->query('//*[@*[name()="x-on:bids-updated.window"]]/div') as $item) {
        if (!$item instanceof DOMElement) {
            continue;
        }

        $badge = $xpath->query('.//*[@x-text="count"]', $item)->item(0);
        $items[] = [
            'hidden' => str_contains($item->getAttribute('style'), 'display: none'),
            'badge'  => $badge === null ? null : trim($badge->textContent),
        ];
    }

    return $items;
}

it("shows the pilot's bid count on the Bids item", function (): void {
    Bid::factory()->count(3)->create(['user_id' => $this->pilot->id]);

    $items = bidsItems($this->actingAs($this->pilot)->get('/airside-probe/pilot')->assertOk()->getContent());

    expect($items)->not->toBeEmpty()
        ->and(array_unique(array_column(array_filter($items, fn (array $item): bool => !$item['hidden']), 'badge')))->toBe(['3']);
});

it('shows no badge without bids, but keeps it ready for the first one', function (): void {
    $items = bidsItems($this->actingAs($this->pilot)->get('/airside-probe/pilot')->assertOk()->assertSee('Bids')->getContent());
    $visible = array_filter($items, fn (array $item): bool => !$item['hidden']);

    expect($visible)->not->toBeEmpty()
        ->and(array_filter(array_column($visible, 'badge')))->toBe([])
        ->and(array_filter($items, fn (array $item): bool => $item['hidden'] && $item['badge'] !== null))->not->toBeEmpty();
});
