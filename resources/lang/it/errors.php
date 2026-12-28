<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => 'Non Autorizzato',
        'message' => 'Beh, è imbarazzante, non sei autorizzato ad accedere o ad eseguire questa funzionalità. Clicca <a href=":link">qui</a> per tornare alla home page.',
    ],
    404 => [
        'title'     => 'Pagina non trovata',
        'message'   => 'Beh, è imbarazzante, la pagina che hai richiesto non esiste.Clicca <a href=":link">qui</a> per tornare alla home page.',
        'not_exist' => 'La pagina richiesta non esiste.',
    ],
    500 => [
        'title'   => 'Errore del server',
        'message' => 'Qualcosa è andato storto da parte nostra. Se sei un pilota, spiega al webmaster cosa hai fatto per arrivare qui.',
    ],
    503 => [
        'title'   => 'Internal Error',
        'message' => 'Torniamo subito.',
    ],
    'addon_process' => [
        'timeout' => "L'aggiornamento non è terminato entro :seconds secondi.",
        'killed'  => 'Il server ha interrotto il processo PHP (segnale :signal). Il server potrebbe aver esaurito la memoria.',
        'stopped' => 'Il processo PHP è terminato con il codice :code.',
    ],
    'database_unreachable' => [
        'title'   => 'Temporaneamente non disponibile',
        'message' => 'Il sito al momento non è disponibile. Riprova tra poco.',
    ],
    'not_installed' => [
        'title'   => 'Non ancora configurato',
        'message' => "phpvms non è ancora configurato. Se gestisci questo sito, apri l'installer per completare la configurazione.",
        'link'    => "Apri l'installer",
    ],
    'not_authorized'         => 'Beh, è imbarazzante: non sei autorizzato ad accedere o a eseguire questa funzione.',
    'go_home'                => 'Vai alla home',
    'go_back'                => 'Torna indietro',
    'page_missing'           => 'Beh, è imbarazzante: la pagina richiesta non esiste.',
    'inform_webmaster'       => 'Se sei un utente normale, segnala questo errore al webmaster indicando i passaggi con cui lo hai ottenuto.',
    'for_administrators'     => 'Per gli amministratori:',
    'check_logs'             => "Controlla i log di Laravel per i dettagli dell'errore",
    'enable_debug'           => 'Attiva :setting nel file di ambiente e ricarica questa pagina',
    'disable_debug'          => 'Dopo aver attivato :setting, per motivi di sicurezza, ricordati di disattivarlo quando hai finito.',
    'once_more_information'  => 'Quando hai maggiori informazioni:',
    'ask_for_help'           => 'Chiedi aiuto fornendo tutti i dettagli necessari',
    'resolve_yourself'       => 'Prova a risolvere il problema da solo, se possibile',
    'screenshot_notice'      => 'Condividere uno screenshot di questa pagina non serve. Includi invece informazioni dettagliate.',
    'docs_link'              => 'Documentazione phpVMS | Come ottenere aiuto',
    'maintenance_page_title' => 'Manutenzione del server',
    'maintenance_title'      => 'Torniamo subito!',
    'maintenance_message'    => 'Il nostro server è in manutenzione, torneremo online a breve. Grazie per la pazienza!',
    'page_forbidden'         => 'Non hai il permesso di accedere a questa pagina.',
    'action_unavailable'     => 'Questa azione non è disponibile in questo momento.',
];
