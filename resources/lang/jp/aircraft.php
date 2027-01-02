<?php

declare(strict_types=1);

return [
    'registration' => '登録記号',
    'last_landing' => '最終着陸',
    'hex_code'     => 'Hexコード',
    'use_subfleet' => '機体種の設定を使用',
    'duplicate'    => '複製',
    'duplicated'   => '機体を複製しました',
    'generate'     => [
        'registration' => '登録記号を生成',
        'selcal'       => 'SELCALを生成',
        'fin'          => 'FINを生成',
        'hex_code'     => 'Hexコードを生成',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'ホールド中の利用者',
    'available'     => '利用可能',
    'no_expiry'     => '期限なし',
    'hold_note'     => ':pilot 用 · :until まで',
    'release_hold'  => 'ホールドを解除',
    'hold_released' => 'ホールドを解除しました',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => '削除済みの機体 ":aircraft" ですでに使用されています。復元または完全に削除するには、機体種 ":subfleet" を開き、「削除済みレコード」フィルターを設定してください。',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => 'この航空会社には、次の FIN の機体がすでにあります: :fins',
    'hold_label' => [
        'bid'   => '予約: :flight (:pilot)',
        'ofp'   => 'フライトプラン: :flight (:pilot)',
        'pirep' => 'PIREP: :flight (:pilot)',
        'tour'  => 'ツアー: :name (:pilot)',
    ],
    'weights' => [
        'dow'  => '運航自重 (DOW/OEW)',
        'mzfw' => '最大零燃料重量 (MZFW)',
        'mtow' => '最大離陸重量 (MTOW)',
        'mlw'  => '最大着陸重量 (MLW)',
    ],
    'status' => [
        'active'      => '使用可能',
        'maintenance' => 'メンテナンス中',
        'stored'      => '倉庫にて管理中',
        'retired'     => '引退機体',
        'scrapped'    => '解体済み',
        'written'     => '解約済み',
    ],
    'state' => [
        'parked' => '地上',
        'in_use' => '使用中',
        'in_air' => '飛行中',
    ],
    'airframe_source' => [
        'internal' => 'カスタム',
    ],
    'held_by_holder'      => 'この機体は :holder がホールドしています',
    'held_by_another'     => 'この機体は別の利用者がホールドしています',
    'release_hold_denied' => '機体のホールドを解除できるのはスーパー管理者のみです。',
];
