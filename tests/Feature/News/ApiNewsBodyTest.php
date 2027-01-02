<?php

declare(strict_types=1);

use App\Models\News;

it('cleans the news body in the API and keeps the formatting', function (): void {
    $kept = '<p style="text-align: center"><strong>Bold</strong> <a href="https://example.com">link</a></p>'
        .'<ul><li>item</li></ul><img src="/storage/a.png" />';
    $news = News::factory()->create(['body' => $kept.'<script>alert(1)</script>', 'public' => true]);

    expect($this->get('/api/news')->json('data.0.body'))->toBe($kept)
        ->and($news->fresh()->body)->toEndWith('</script>');
});
