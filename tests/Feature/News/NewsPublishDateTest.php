<?php

declare(strict_types=1);

use App\Features\Dashboard\Livewire\LatestNews;
use App\Models\News;

beforeEach(function (): void {
    // Written first, published last: the two dates disagree on the order.
    $this->newer = News::factory()->create(['created_at' => now()->subDays(5), 'published_at' => now()]);
    $this->older = News::factory()->create(['created_at' => now(), 'published_at' => now()->subDays(3)]);
});

it('orders the feed by publish date', function (): void {
    expect(LatestNews::items()->pluck('id')->all())->toBe([$this->newer->id, $this->older->id]);
});

it('orders the API by publish date', function (): void {
    expect($this->get('/api/news')->json('data.*.id'))->toBe([$this->newer->id, $this->older->id]);
});

it('shows the publish date on the news page', function (): void {
    $this->get(route('frontend.news.show', $this->newer))
        ->assertOk()
        ->assertSee(show_datetime($this->newer->published_at))
        ->assertDontSee(show_datetime($this->newer->created_at));
});
