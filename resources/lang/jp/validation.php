<?php

declare(strict_types=1);

return [
    /*
     * Validation Language Lines
     */

    'accepted'   => ':attributeを承認してください。',
    'active_url' => ':attributeは有効なURLではありません。',
    'after'      => ':attributeには :date より後の日付を指定してください。',
    'alpha'      => ':attributeには文字のみ使用できます。',
    'alpha_dash' => ':attributeには文字、数字、ハイフンのみ使用できます。',
    'alpha_num'  => ':attributeには文字と数字のみ使用できます。',
    'array'      => ':attributeは配列にしてください。',
    'before'     => ':attributeには :date より前の日付を指定してください。',
    'between'    => [
        'numeric' => ':attributeは :min から :max の間にしてください。',
        'file'    => ':attributeは :min から :max キロバイトの間にしてください。',
        'string'  => ':attributeは :min から :max 文字の間にしてください。',
        'array'   => ':attributeは :min から :max 個の間にしてください。',
    ],
    'boolean'        => ':attribute欄は true または false にしてください。',
    'confirmed'      => ':attributeの確認が一致しません。',
    'date'           => ':attributeは有効な日付ではありません。',
    'date_format'    => ':attributeは形式 :format と一致しません。',
    'different'      => ':attributeと :other には異なる値を指定してください。',
    'digits'         => ':attributeは :digits 桁にしてください。',
    'digits_between' => ':attributeは :min から :max 桁の間にしてください。',
    'dimensions'     => ':attributeの画像サイズが無効です。',
    'distinct'       => ':attribute欄の値が重複しています。',
    'email'          => ':attributeには有効なメールアドレスを指定してください。',
    'exists'         => '選択された :attribute は無効です。',
    'file'           => ':attributeはファイルにしてください。',
    'filled'         => '":attribute" は必須です。',
    'image'          => ':attributeは画像にしてください。',
    'in'             => '選択された :attribute は無効です。',
    'in_array'       => ':attribute欄は :other に存在しません。',
    'integer'        => ':attributeは整数にしてください。',
    'ip'             => ':attributeには有効なIPアドレスを指定してください。',
    'json'           => ':attributeは有効なJSON文字列にしてください。',
    'max'            => [
        'numeric' => ':attributeは :max 以下にしてください。',
        'file'    => ':attributeは :max キロバイト以下にしてください。',
        'string'  => ':attributeは :max 文字以内にしてください。',
        'array'   => ':attributeは :max 個以内にしてください。',
    ],
    'mimes' => ':attributeは次の種類のファイルにしてください: :values。',
    'min'   => [
        'numeric' => ':attributeは :min 以上にしてください。',
        'file'    => ':attributeは :min キロバイト以上にしてください。',
        'string'  => ':attributeは :min 文字以上にしてください。',
        'array'   => ':attributeは :min 個以上にしてください。',
    ],
    'not_in'               => '選択された :attribute は無効です。',
    'numeric'              => ':attributeは数値にしてください。',
    'present'              => ':attribute欄が存在する必要があります。',
    'regex'                => ':attributeの形式が無効です。',
    'required'             => '":attribute" 欄は必須です。',
    'required_if'          => ':other が :value の場合、:attribute欄は必須です。',
    'required_unless'      => ':other が :values のいずれかでない場合、:attribute欄は必須です。',
    'required_with'        => ':values がある場合、:attribute欄は必須です。',
    'required_with_all'    => ':values がある場合、:attribute欄は必須です。',
    'required_without'     => ':values がない場合、:attribute欄は必須です。',
    'required_without_all' => ':values がいずれもない場合、:attribute欄は必須です。',
    'same'                 => ':attributeと :other は一致する必要があります。',
    'size'                 => [
        'numeric' => ':attributeは :size にしてください。',
        'file'    => ':attributeは :size キロバイトにしてください。',
        'string'  => ':attributeは :size 文字にしてください。',
        'array'   => ':attributeは :size 個にしてください。',
    ],
    'string'   => ':attributeは文字列にしてください。',
    'timezone' => ':attributeには有効な時間帯を指定してください。',
    'unique'   => ':attributeはすでに使用されています。',
    'url'      => ':attributeの形式が無効です。',

    /*
     * Custom Validation Language Lines
     */

    'custom' => [
        'airline_id' => [
            'required' => 'エアラインは必須です',
            'exists'   => 'エアラインが存在しません',
        ],
        'aircraft_id' => [
            'required' => '機体は必須です',
            'exists'   => '機体が存在しません',
        ],
        'arr_airport_id' => [
            'required' => '到着空港は必須です',
        ],
        'dpt_airport_id' => [
            'required' => '出発空港は必須です',
        ],
        'flight_time' => [
            'required' => '飛行時間(分)は必須です',
            'integer'  => '飛行時間(分)は必須です',
        ],
        'planned_flight_time' => [
            'required' => '飛行時間(分)は必須です',
            'integer'  => '飛行時間(分)は必須です',
        ],
        'source_name' => [
            'required' => 'PIREPの資料は必須です',
        ],
        'g-recaptcha-response' => [
            'required' => 'ロボットではないことを確認してください。',
            'captcha'  => 'CAPTCHAエラーです。しばらくしてからもう一度試すか、サイト管理者にお問い合わせください。',
        ],
    ],

    /*
     * Custom Validation Attributes
     */

    'attributes' => [],

];
