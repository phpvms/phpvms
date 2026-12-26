<?php

declare(strict_types=1);

return [
    /*
     * Validation Language Lines
     */

    'accepted'   => ':attribute muss akzeptiert werden.',
    'active_url' => ':attribute ist keine gültige URL.',
    'after'      => ':attribute muss ein Datum nach dem :date sein.',
    'alpha'      => ':attribute darf nur Buchstaben enthalten.',
    'alpha_dash' => ':attribute darf nur Buchstaben, Zahlen und Bindestriche enthalten.',
    'alpha_num'  => ':attribute darf nur Buchstaben und Zahlen enthalten.',
    'array'      => ':attribute muss ein Array sein.',
    'before'     => ':attribute muss ein Datum vor dem :date sein.',
    'between'    => [
        'numeric' => ':attribute muss zwischen :min und :max liegen.',
        'file'    => ':attribute muss zwischen :min und :max Kilobyte groß sein.',
        'string'  => ':attribute muss zwischen :min und :max Zeichen lang sein.',
        'array'   => ':attribute muss zwischen :min und :max Elemente enthalten.',
    ],
    'boolean'        => 'Das Feld :attribute muss wahr oder falsch sein.',
    'confirmed'      => 'Die Bestätigung von :attribute stimmt nicht überein.',
    'date'           => ':attribute ist kein gültiges Datum.',
    'date_format'    => ':attribute entspricht nicht dem Format :format.',
    'different'      => ':attribute und :other müssen sich unterscheiden.',
    'digits'         => ':attribute muss :digits Stellen haben.',
    'digits_between' => ':attribute muss zwischen :min und :max Stellen haben.',
    'dimensions'     => ':attribute hat ungültige Bildabmessungen.',
    'distinct'       => 'Das Feld :attribute enthält einen doppelten Wert.',
    'email'          => ':attribute muss eine gültige E-Mail-Adresse sein.',
    'exists'         => 'Der ausgewählte Wert für :attribute ist ungültig.',
    'file'           => ':attribute muss eine Datei sein.',
    'filled'         => '":attribute" ist erforderlich.',
    'image'          => ':attribute muss ein Bild sein.',
    'in'             => 'Der ausgewählte Wert für :attribute ist ungültig.',
    'in_array'       => 'Das Feld :attribute existiert nicht in :other.',
    'integer'        => ':attribute muss eine ganze Zahl sein.',
    'ip'             => ':attribute muss eine gültige IP-Adresse sein.',
    'json'           => ':attribute muss ein gültiger JSON-String sein.',
    'max'            => [
        'numeric' => ':attribute darf nicht größer als :max sein.',
        'file'    => ':attribute darf nicht größer als :max Kilobyte sein.',
        'string'  => ':attribute darf nicht länger als :max Zeichen sein.',
        'array'   => ':attribute darf nicht mehr als :max Elemente enthalten.',
    ],
    'mimes' => ':attribute muss eine Datei vom Typ :values sein.',
    'min'   => [
        'numeric' => ':attribute muss mindestens :min sein.',
        'file'    => ':attribute muss mindestens :min Kilobyte groß sein.',
        'string'  => ':attribute muss mindestens :min Zeichen lang sein.',
        'array'   => ':attribute muss mindestens :min Elemente enthalten.',
    ],
    'not_in'               => 'Der ausgewählte Wert für :attribute ist ungültig.',
    'numeric'              => ':attribute muss eine Zahl sein.',
    'present'              => 'Das Feld :attribute muss vorhanden sein.',
    'regex'                => 'Das Format von :attribute ist ungültig.',
    'required'             => 'Das Feld ":attribute" ist erforderlich.',
    'required_if'          => 'Das Feld :attribute ist erforderlich, wenn :other den Wert :value hat.',
    'required_unless'      => 'Das Feld :attribute ist erforderlich, sofern :other nicht in :values enthalten ist.',
    'required_with'        => 'Das Feld :attribute ist erforderlich, wenn :values vorhanden ist.',
    'required_with_all'    => 'Das Feld :attribute ist erforderlich, wenn :values vorhanden ist.',
    'required_without'     => 'Das Feld :attribute ist erforderlich, wenn :values nicht vorhanden ist.',
    'required_without_all' => 'Das Feld :attribute ist erforderlich, wenn keiner der Werte :values vorhanden ist.',
    'same'                 => ':attribute und :other müssen übereinstimmen.',
    'size'                 => [
        'numeric' => ':attribute muss :size sein.',
        'file'    => ':attribute muss :size Kilobyte groß sein.',
        'string'  => ':attribute muss :size Zeichen lang sein.',
        'array'   => ':attribute muss :size Elemente enthalten.',
    ],
    'string'   => ':attribute muss eine Zeichenkette sein.',
    'timezone' => ':attribute muss eine gültige Zeitzone sein.',
    'unique'   => ':attribute ist bereits vergeben.',
    'url'      => 'Das Format von :attribute ist ungültig.',

    /*
     * Custom Validation Language Lines
     */

    'custom' => [
        'airline_id' => [
            'required' => 'Eine Fluggesellschaft ist erforderlich',
            'exists'   => 'Die Fluggesellschaft gibt es nicht',
        ],
        'aircraft_id' => [
            'required' => 'Ein Flugzeug ist erforderlich',
            'exists'   => 'Das Flugzeug gibt es nicht',
        ],
        'arr_airport_id' => [
            'required' => 'Ein Ankunftsflughafen ist erforderlich',
        ],
        'dpt_airport_id' => [
            'required' => 'Ein Abflughafen ist erforderlich',
        ],
        'flight_time' => [
            'required' => 'Flugzeit, in Minuten, ist erforderlich',
            'integer'  => 'Flugzeit, in Minuten, ist erforderlich',
        ],
        'planned_flight_time' => [
            'required' => 'Flugzeit, in Minuten, ist erforderlich',
            'integer'  => 'Flugzeit, in Minuten, ist erforderlich',
        ],
        'source_name' => [
            'required' => 'PIREP Quelle ist erforderlich',
        ],
        'g-recaptcha-response' => [
            'required' => 'Bitte verifiziere, dass du kein Roboter sind.',
            'captcha'  => 'Captcha-Fehler! Versuche es später noch einmal oder wende dich an den Seiten-Administrator.',
        ],
    ],

    /*
     * Custom Validation Attributes
     */

    'attributes' => [],

];
