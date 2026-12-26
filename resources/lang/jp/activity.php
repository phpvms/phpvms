<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => '事前提出しました',
    'started'        => '開始しました',
    'arrived'        => '完了しました',
    'bid'            => '予約しました',
    'award'          => '獲得しました',
    'tour_started'   => 'ツアーを開始しました',
    'tour_completed' => 'ツアーを完了しました',
    'joined'         => '参加しました',

    'activity'  => 'アクティビティ',
    'permalink' => 'パーマリンク',
    'previous'  => '前へ',
    'next'      => '次へ',
    'time_ago'  => [
        'now'     => 'たった今',
        'minutes' => ':count分前',
        'hours'   => ':count時間前',
        'days'    => ':count日前',
        'months'  => ':countか月前',
        'years'   => ':count年前',
    ],
];
