<?php

declare(strict_types=1);

return [
    /*
     * Validation Language Lines
     */

    'accepted'   => 'Le champ :attribute doit être accepté.',
    'active_url' => 'Le champ :attribute n’est pas une URL valide.',
    'after'      => 'Le champ :attribute doit être une date postérieure à :date.',
    'alpha'      => 'Le champ :attribute ne peut contenir que des lettres.',
    'alpha_dash' => 'Le champ :attribute ne peut contenir que des lettres, des chiffres et des tirets.',
    'alpha_num'  => 'Le champ :attribute ne peut contenir que des lettres et des chiffres.',
    'array'      => 'Le champ :attribute doit être un tableau.',
    'before'     => 'Le champ :attribute doit être une date antérieure à :date.',
    'between'    => [
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
        'file'    => 'Le champ :attribute doit peser entre :min et :max kilo-octets.',
        'string'  => 'Le champ :attribute doit contenir entre :min et :max caractères.',
        'array'   => 'Le champ :attribute doit contenir entre :min et :max éléments.',
    ],
    'boolean'        => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed'      => 'La confirmation du champ :attribute ne correspond pas.',
    'date'           => 'Le champ :attribute n’est pas une date valide.',
    'date_format'    => 'Le champ :attribute ne correspond pas au format :format.',
    'different'      => 'Les champs :attribute et :other doivent être différents.',
    'digits'         => 'Le champ :attribute doit comporter :digits chiffres.',
    'digits_between' => 'Le champ :attribute doit comporter entre :min et :max chiffres.',
    'dimensions'     => 'Le champ :attribute a des dimensions d’image non valides.',
    'distinct'       => 'Le champ :attribute contient une valeur en double.',
    'email'          => 'Le champ :attribute doit être une adresse e-mail valide.',
    'exists'         => 'La valeur sélectionnée pour :attribute est invalide.',
    'file'           => 'Le champ :attribute doit être un fichier.',
    'filled'         => 'Le champ ":attribute" est obligatoire.',
    'image'          => 'Le champ :attribute doit être une image.',
    'in'             => 'La valeur sélectionnée pour :attribute est invalide.',
    'in_array'       => 'Le champ :attribute n’existe pas dans :other.',
    'integer'        => 'Le champ :attribute doit être un nombre entier.',
    'ip'             => 'Le champ :attribute doit être une adresse IP valide.',
    'json'           => 'Le champ :attribute doit être une chaîne JSON valide.',
    'max'            => [
        'numeric' => 'Le champ :attribute ne peut pas être supérieur à :max.',
        'file'    => 'Le champ :attribute ne peut pas dépasser :max kilo-octets.',
        'string'  => 'Le champ :attribute ne peut pas dépasser :max caractères.',
        'array'   => 'Le champ :attribute ne peut pas contenir plus de :max éléments.',
    ],
    'mimes' => 'Le champ :attribute doit être un fichier de type : :values.',
    'min'   => [
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'file'    => 'Le champ :attribute doit peser au moins :min kilo-octets.',
        'string'  => 'Le champ :attribute doit contenir au moins :min caractères.',
        'array'   => 'Le champ :attribute doit contenir au moins :min éléments.',
    ],
    'not_in'               => 'La valeur sélectionnée pour :attribute est invalide.',
    'numeric'              => 'Le champ :attribute doit être un nombre.',
    'present'              => 'Le champ :attribute doit être présent.',
    'regex'                => 'Le format du champ :attribute est invalide.',
    'required'             => 'Le champ ":attribute" est obligatoire.',
    'required_if'          => 'Le champ :attribute est obligatoire lorsque :other vaut :value.',
    'required_unless'      => 'Le champ :attribute est obligatoire sauf si :other fait partie de :values.',
    'required_with'        => 'Le champ :attribute est obligatoire lorsque :values est présent.',
    'required_with_all'    => 'Le champ :attribute est obligatoire lorsque :values est présent.',
    'required_without'     => 'Le champ :attribute est obligatoire lorsque :values est absent.',
    'required_without_all' => 'Le champ :attribute est obligatoire lorsqu’aucune des valeurs :values n’est présente.',
    'same'                 => 'Les champs :attribute et :other doivent correspondre.',
    'size'                 => [
        'numeric' => 'Le champ :attribute doit être égal à :size.',
        'file'    => 'Le champ :attribute doit peser :size kilo-octets.',
        'string'  => 'Le champ :attribute doit contenir :size caractères.',
        'array'   => 'Le champ :attribute doit contenir :size éléments.',
    ],
    'string'   => 'Le champ :attribute doit être une chaîne de caractères.',
    'timezone' => 'Le champ :attribute doit être un fuseau horaire valide.',
    'unique'   => 'La valeur du champ :attribute est déjà utilisée.',
    'url'      => 'Le format du champ :attribute est invalide.',

    /*
     * Custom Validation Language Lines
     */

    'custom' => [
        'airline_id' => [
            'required' => 'Une Compagnie est requise',
            'exists'   => 'Cette compagnie existe pas',
        ],
        'aircraft_id' => [
            'required' => 'Un Avion est requis',
            'exists'   => 'Cet Avion existe pas',
        ],
        'arr_airport_id' => [
            'required' => 'Un Aéroprt arrivée est requis',
        ],
        'dpt_airport_id' => [
            'required' => 'Un Aéroprt de départ est requis',
        ],
        'flight_time' => [
            'required' => 'Le temps de vol, en minutes, est requis',
            'integer'  => 'Le temps de vol, en minutes, est requis',
        ],
        'planned_flight_time' => [
            'required' => 'Le temps de vol, en minutes, est requis',
            'integer'  => 'Le temps de vol, en minutes, est requis',
        ],
        'source_name' => [
            'required' => 'La source de PIREP est requise',
        ],
        'g-recaptcha-response' => [
            'required' => 'Veuillez vérifier que vous êtes pas un robot.',
            'captcha'  => 'Erreur Captcha ! Essayez à nouveau plus tard ou contactez un administrateur du site.',
        ],
    ],

    /*
     * Custom Validation Attributes
     */

    'attributes' => [],

];
