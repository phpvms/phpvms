<?php

declare(strict_types=1);

return [
    /*
     * Validation Language Lines
     */

    'accepted'   => ':attribute alanı kabul edilmelidir.',
    'active_url' => ':attribute alanı geçerli bir URL değil.',
    'after'      => ':attribute alanı :date tarihinden sonraki bir tarih olmalıdır.',
    'alpha'      => ':attribute alanı yalnızca harf içerebilir.',
    'alpha_dash' => ':attribute alanı yalnızca harf, rakam ve tire içerebilir.',
    'alpha_num'  => ':attribute alanı yalnızca harf ve rakam içerebilir.',
    'array'      => ':attribute alanı bir dizi olmalıdır.',
    'before'     => ':attribute alanı :date tarihinden önceki bir tarih olmalıdır.',
    'between'    => [
        'numeric' => ':attribute alanı :min ile :max arasında olmalıdır.',
        'file'    => ':attribute alanı :min ile :max kilobayt arasında olmalıdır.',
        'string'  => ':attribute alanı :min ile :max karakter arasında olmalıdır.',
        'array'   => ':attribute alanı :min ile :max arasında öğe içermelidir.',
    ],
    'boolean'        => ':attribute alanı doğru veya yanlış olmalıdır.',
    'confirmed'      => ':attribute alanının tekrarı eşleşmiyor.',
    'date'           => ':attribute alanı geçerli bir tarih değil.',
    'date_format'    => ':attribute alanı :format biçimine uymuyor.',
    'different'      => ':attribute ile :other alanları birbirinden farklı olmalıdır.',
    'digits'         => ':attribute alanı :digits basamaklı olmalıdır.',
    'digits_between' => ':attribute alanı :min ile :max basamak arasında olmalıdır.',
    'dimensions'     => ':attribute alanının görsel boyutları geçersiz.',
    'distinct'       => ':attribute alanında yinelenen bir değer var.',
    'email'          => ':attribute alanı geçerli bir e-posta adresi olmalıdır.',
    'exists'         => 'Seçili :attribute geçersiz.',
    'file'           => ':attribute alanı bir dosya olmalıdır.',
    'filled'         => '":attribute" alanı zorunludur.',
    'image'          => ':attribute alanı bir görsel olmalıdır.',
    'in'             => 'Seçili :attribute geçersiz.',
    'in_array'       => ':attribute alanı :other içinde mevcut değil.',
    'integer'        => ':attribute alanı bir tam sayı olmalıdır.',
    'ip'             => ':attribute alanı geçerli bir IP adresi olmalıdır.',
    'json'           => ':attribute alanı geçerli bir JSON dizesi olmalıdır.',
    'max'            => [
        'numeric' => ':attribute alanı :max değerinden büyük olmamalıdır.',
        'file'    => ':attribute alanı :max kilobayttan büyük olmamalıdır.',
        'string'  => ':attribute alanı :max karakterden uzun olmamalıdır.',
        'array'   => ':attribute alanında :max adetten fazla öğe olmamalıdır.',
    ],
    'mimes' => ':attribute alanı şu dosya türlerinden biri olmalıdır: :values.',
    'min'   => [
        'numeric' => ':attribute alanı en az :min olmalıdır.',
        'file'    => ':attribute alanı en az :min kilobayt olmalıdır.',
        'string'  => ':attribute alanı en az :min karakter olmalıdır.',
        'array'   => ':attribute alanında en az :min öğe olmalıdır.',
    ],
    'not_in'               => 'Seçili :attribute geçersiz.',
    'numeric'              => ':attribute alanı bir sayı olmalıdır.',
    'present'              => ':attribute alanı mevcut olmalıdır.',
    'regex'                => ':attribute alanının biçimi geçersiz.',
    'required'             => '":attribute" alanı zorunludur.',
    'required_if'          => ':other alanı :value olduğunda :attribute alanı zorunludur.',
    'required_unless'      => ':other alanı :values içinde olmadıkça :attribute alanı zorunludur.',
    'required_with'        => ':values mevcut olduğunda :attribute alanı zorunludur.',
    'required_with_all'    => ':values mevcut olduğunda :attribute alanı zorunludur.',
    'required_without'     => ':values mevcut olmadığında :attribute alanı zorunludur.',
    'required_without_all' => ':values alanlarının hiçbiri mevcut olmadığında :attribute alanı zorunludur.',
    'same'                 => ':attribute ile :other alanları eşleşmelidir.',
    'size'                 => [
        'numeric' => ':attribute alanı :size olmalıdır.',
        'file'    => ':attribute alanı :size kilobayt olmalıdır.',
        'string'  => ':attribute alanı :size karakter olmalıdır.',
        'array'   => ':attribute alanı :size öğe içermelidir.',
    ],
    'string'   => ':attribute alanı bir metin olmalıdır.',
    'timezone' => ':attribute alanı geçerli bir saat dilimi olmalıdır.',
    'unique'   => ':attribute daha önce alınmış.',
    'url'      => ':attribute alanının biçimi geçersiz.',

    /*
     * Custom Validation Language Lines
     */

    'custom' => [
        'airline_id' => [
            'required' => 'Havayolu zorunludur',
            'exists'   => 'Havayolu mevcut değil',
        ],
        'aircraft_id' => [
            'required' => 'Uçak zorunludur',
            'exists'   => 'Uçak mevcut değil',
        ],
        'arr_airport_id' => [
            'required' => 'Varış havalimanı zorunludur',
        ],
        'dpt_airport_id' => [
            'required' => 'Kalkış havalimanı zorunludur',
        ],
        'flight_time' => [
            'required' => 'Dakika cinsinden uçuş süresi zorunludur',
            'integer'  => 'Dakika cinsinden uçuş süresi zorunludur',
        ],
        'planned_flight_time' => [
            'required' => 'Dakika cinsinden uçuş süresi zorunludur',
            'integer'  => 'Dakika cinsinden uçuş süresi zorunludur',
        ],
        'source_name' => [
            'required' => 'PIREP kaynağı zorunludur',
        ],
        'g-recaptcha-response' => [
            'required' => 'Lütfen robot olmadığınızı doğrulayın.',
            'captcha'  => 'Captcha hatası! Daha sonra tekrar deneyin veya site yöneticisiyle iletişime geçin.',
        ],
    ],

    /*
     * Custom Validation Attributes
     */

    'attributes' => [],

];
