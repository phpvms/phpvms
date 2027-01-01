<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Events\NewsAdded;
use App\Events\NewsUpdated;
use App\Models\News;
use Throwable;

class NewsService extends Service
{
    /**
     * Add a news item
     */
    public function addNews(array $attrs): News
    {
        // A news item is published when added unless the caller explicitly
        // hands in a `published_at` (null for a draft, or a scheduled time).
        if (!array_key_exists('published_at', $attrs)) {
            $attrs['published_at'] = now();
        }

        $news = new News($attrs);
        $this->saveAndAnnounce($news, $attrs);

        return $news;
    }

    /**
     * Update a news
     *
     * `announcement_pending` is what the caller knew about the item, for a form
     * that was opened a while ago. It defaults to the stored flag.
     */
    public function updateNews(array $attrs): ?News
    {
        $news = News::find($attrs['id']);

        if (!$news) {
            return null;
        }

        $wasLive = $news->isLive();
        $pending = $attrs['announcement_pending'] ?? $news->notify_on_publish;

        $news->fill($attrs);
        $this->saveAndAnnounce($news, $attrs, $wasLive, $pending);

        return $news;
    }

    /**
     * Live news is announced at once. A draft or scheduled item remembers the
     * choice until it goes live. Without `send_notifications` in the attributes
     * the stored choice stays as it is.
     */
    private function saveAndAnnounce(News $news, array $attrs, bool $wasLive = false, bool $pending = false): void
    {
        $chosen = array_key_exists('send_notifications', $attrs);
        $notify = $chosen && get_truth_state($attrs['send_notifications']);
        $live = $news->isLive();

        // Live news that was waiting for its announcement: whoever clears the
        // flag sends it. Cron got there first when there is nothing to clear.
        if ($notify && $live && $pending && !$this->claimAnnouncement($news) && $wasLive) {
            $notify = false;
        }

        if ($chosen) {
            $news->notify_on_publish = $notify && !$live;
        }

        $news->save();

        if ($notify && $live) {
            event($wasLive && !$pending ? new NewsUpdated($news) : new NewsAdded($news));
        }
    }

    private function claimAnnouncement(News $news): bool
    {
        return News::query()
            ->whereKey($news->id)
            ->where('notify_on_publish', true)
            ->update(['notify_on_publish' => false]) === 1;
    }

    /**
     * Announce the live news that is still waiting for its announcement.
     *
     * Each item is claimed by clearing its flag before it is sent, so two runs
     * can't announce it twice. An item that fails to send is reported and not
     * retried, and does not hold back the others.
     *
     * @return int how many items were announced
     */
    public function announceDue(): int
    {
        $due = News::query()
            ->where('notify_on_publish', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());

        $announced = 0;

        foreach ((clone $due)->orderBy('id')->pluck('id') as $id) {
            if ((clone $due)->whereKey($id)->update(['notify_on_publish' => false]) !== 1) {
                continue;
            }

            try {
                event(new NewsAdded(News::findOrFail($id)));
                $announced++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $announced;
    }

    /**
     * Delete a news item. Idempotent — no-op if the id does not exist.
     *
     * @param int $id ID of the news row to delete
     */
    public function deleteNews(int $id): void
    {
        News::whereKey($id)->delete();
    }
}
