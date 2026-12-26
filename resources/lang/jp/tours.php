<?php

declare(strict_types=1);

return [
    'none_published' => '公開されたツアーはまだありません。',
    'in_progress'    => '進行中 · :total レグ中 :completed 完了',
    'completed'      => '完了',
    'flown'          => '飛行済み',
    'cancel_failed'  => 'ツアーをキャンセルできませんでした。もう一度お試しください。',
    'errors'         => [
        'no_legs'         => 'このツアーにはレグがないため、予約できません。',
        'missing_leg'     => 'このツアーはレグ :leg がないため、予約できません。',
        'duplicate_leg'   => 'このツアーはレグ :leg が複数あるため、予約できません。',
        'select_aircraft' => 'このツアーを開始する前に、対象機体を選択してください。',
        'leg_flown'       => 'このツアーのこのレグはすでに飛行済みです。',
    ],
];
