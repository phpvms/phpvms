<?php

declare(strict_types=1);

return [
    'inbox'            => 'Inbox',
    'empty'            => 'Your inbox is empty',
    'new'              => 'New',
    'mark_read'        => 'Mark as read',
    'mark_all_read'    => 'Mark all as read',
    'clear'            => 'Clear inbox',
    'confirm_clear'    => 'Delete all notifications in your inbox?',
    'marked_read'      => 'Marked as read',
    'all_marked_read'  => 'All marked as read',
    'cleared'          => 'Inbox cleared',
    'unavailable'      => 'That item is no longer available.',
    'commented'        => ':name commented on your flight :ident',
    'replied'          => ':name replied to your comment on :ident',
    'reported'         => 'A comment on :ident was reported',
    'comment_gone'     => 'This comment is no longer available',
    'pirep_accepted'   => 'Your PIREP :ident was accepted',
    'pirep_rejected'   => 'Your PIREP :ident was rejected',
    'pirep_commented'  => ':name commented on your PIREP :ident',
    'pilot_replied'    => ':name replied in the staff comments on :ident',
    'bid_removed'      => 'Your bid on :ident (:route) was removed',
    'tour_bid_removed' => 'Your bids on the tour :tour were removed',
    'reacted'          => [
        'pirep'      => '{0} :name reacted to your PIREP :label|{1} :name and 1 other reacted to your PIREP :label|[2,*] :name and :count others reacted to your PIREP :label',
        'comment'    => '{0} :name reacted to your comment on :label|{1} :name and 1 other reacted to your comment on :label|[2,*] :name and :count others reacted to your comment on :label',
        'user_award' => '{0} :name reacted to your award :label|{1} :name and 1 other reacted to your award :label|[2,*] :name and :count others reacted to your award :label',
        'feed_entry' => '{0} :name reacted to your activity|{1} :name and 1 other reacted to your activity|[2,*] :name and :count others reacted to your activity',
    ],
    'previous'     => 'Previous',
    'next'         => 'Next',
    'today'        => 'Today',
    'earlier'      => 'Earlier',
    'unread_count' => '{0} All caught up|[1,*] :count unread',
];
