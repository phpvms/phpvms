<?php

declare(strict_types=1);

/*
 * Labels and descriptions of the core settings, by group and setting name.
 * See App\Support\Settings\SettingDefinition::label().
 */
return [
    'general' => [
        'site_name' => [
            'label'       => 'Nome del sito',
            'description' => 'Il nome della compagnia mostrato nel pannello admin e nel sito',
        ],
        'theme' => [
            'label'       => 'Tema attuale',
            'description' => 'Il tema attualmente attivo',
        ],
        'start_date' => [
            'label'       => 'Data di inizio',
            'description' => 'La data di inizio della tua VA',
        ],
        'admin_email' => [
            'label'       => "Email dell'admin",
            'description' => 'Email a cui vengono inviati avvisi di sistema ecc.',
        ],
        'check_prerelease_version' => [
            'label'       => 'Versioni pre-release nel controllo versione',
            'description' => 'Includi le versioni beta e altre pre-release nella ricerca di nuove versioni',
        ],
        'telemetry' => [
            'label'       => 'Invia telemetria a phpvms',
            'description' => 'Invia la versione di phpvms, la versione di PHP e il tipo e la versione del database, con un ID casuale, dopo un’installazione, dopo ogni aggiornamento e circa due volte al mese. Il nome della compagnia aerea, l’indirizzo web e l’email non vengono inviati.',
        ],
        'google_analytics_id' => [
            'label'       => 'ID di monitoraggio Google Analytics',
            'description' => 'Inserisci il tuo ID di monitoraggio Google Analytics',
        ],
        'record_user_ip' => [
            'label'       => "Registra l'indirizzo IP dell'utente",
            'description' => "Registra l'indirizzo IP dell'utente alla registrazione/accesso",
        ],
        'invite_only_registrations' => [
            'label'       => 'Registrazioni solo su invito',
            'description' => 'Se selezionato, possono registrarsi solo gli utenti con un invito',
        ],
        'disable_registrations' => [
            'label'       => 'Disattiva registrazioni',
            'description' => 'Se selezionato, le registrazioni sono disattivate e solo gli admin possono aggiungere piloti',
        ],
        'auto_language_detection' => [
            'label'       => 'Rilevamento automatico della lingua',
            'description' => "Se selezionato, la lingua dell'app viene dedotta dalle preferenze del browser",
        ],
    ],
    'authentication' => [
        'two_factor_enabled' => [
            'label'       => 'Autenticazione a due fattori',
            'description' => "Consenti ai piloti di proteggere l'account con un'app di autenticazione e codici di recupero. Se disattivata, nessuno può attivarla, ma ai piloti che già la usano viene ancora chiesto un codice",
        ],
        'passkeys_enabled' => [
            'label'       => 'Passkey',
            'description' => 'Consenti ai piloti di aggiungere passkey e accedere con esse. Richiede HTTPS sul dominio di APP_URL',
        ],
    ],
    'captcha' => [
        'enabled' => [
            'label'       => 'hCaptcha attivato',
            'description' => 'hCaptcha è attivato',
        ],
        'site_key' => [
            'label'       => 'Site Key hCaptcha',
            'description' => 'La tua Site Key hCaptcha',
        ],
        'secret_key' => [
            'label'       => 'Secret Key hCaptcha',
            'description' => 'La tua Secret Key hCaptcha',
        ],
    ],
    'units' => [
        'currency' => [
            'label'       => 'Valuta',
            'description' => 'La valuta da usare',
        ],
        'distance' => [
            'label'       => 'Unità di distanza',
            'description' => "L'unità di distanza da visualizzare",
        ],
        'weight' => [
            'label'       => 'Unità di peso',
            'description' => "L'unità di peso da visualizzare",
        ],
        'speed' => [
            'label'       => 'Unità di velocità',
            'description' => "L'unità di velocità da visualizzare",
        ],
        'altitude' => [
            'label'       => 'Unità di quota',
            'description' => "L'unità di quota da visualizzare",
        ],
        'fuel' => [
            'label'       => 'Unità carburante',
            'description' => 'Le unità del carburante da visualizzare',
        ],
        'volume' => [
            'label'       => 'Unità di volume',
            'description' => 'Le unità di volume da visualizzare',
        ],
        'temperature' => [
            'label'       => 'Unità di temperatura',
            'description' => 'Le unità di temperatura',
        ],
    ],
    'livemap' => [
        'live_time' => [
            'label'       => 'Permanenza voli completati',
            'description' => 'Per quanto tempo un volo resta sulla mappa dopo che non è più in corso, in minuti',
        ],
        'idle_time' => [
            'label'       => 'Permanenza voli fermi',
            'description' => 'Per quanto tempo un volo che non si muove resta sulla mappa, in minuti. Vale per un volo in pausa e per uno con prefile ma non ancora partito',
        ],
        'center_coords' => [
            'label'       => 'Coordinate del centro',
            'description' => 'Dove centrare la mappa; inserisci come LAT,LON',
        ],
        'default_zoom' => [
            'label'       => 'Zoom predefinito',
            'description' => 'Livello di zoom iniziale della mappa',
        ],
        'update_interval' => [
            'label'       => 'Intervallo di aggiornamento',
            'description' => 'Ogni quanto la mappa live aggiorna i dati',
        ],
    ],
    'map' => [
        'custom_style_api_key' => [
            'label'       => 'Chiave API dello stile personalizzato',
            'description' => "Chiave API applicata alle richieste di tile dell'URL di stile personalizzato, se necessaria",
        ],
    ],
    'airports' => [
        'auto_airport_lookup' => [
            'label'       => 'Ricerca automatica aeroporti',
            'description' => 'Se un aeroporto non è stato aggiunto, prova a cercarlo quando si aggiungono gli orari',
        ],
        'allow_unadded_airports' => [
            'label'       => 'Consenti aeroporti non aggiunti',
            'description' => 'Se viene usato un aeroporto non aggiunto, viene cercato e aggiunto',
        ],
        'default_ground_handling_cost' => [
            'label'       => 'Costo di handling predefinito',
            'description' => 'Se il costo di handling di un aeroporto non è inserito, usa questo valore',
        ],
        'default_jet_a_fuel_cost' => [
            'label'       => 'Costo carburante Jet A predefinito',
            'description' => 'Se il costo del carburante Jet A di un aeroporto non è inserito, usa questo valore',
        ],
        'default_100ll_fuel_cost' => [
            'label'       => 'Costo carburante 100LL predefinito',
            'description' => 'Se il costo del carburante 100LL di un aeroporto non è inserito, usa questo valore',
        ],
        'default_mogas_fuel_cost' => [
            'label'       => 'Costo carburante MOGAS predefinito',
            'description' => 'Se il costo del carburante MOGAS di un aeroporto non è inserito, usa questo valore',
        ],
    ],
    'bids' => [
        'disable_flight_on_bid' => [
            'label'       => 'Blocca il volo se prenotato',
            'description' => 'Quando un volo è prenotato, nessun altro può prenotarlo',
        ],
        'allow_multiple_bids' => [
            'label'       => 'Consenti prenotazioni multiple',
            'description' => 'Se un utente può prenotare più voli',
        ],
        'expire_time' => [
            'label'       => 'Scadenza',
            'description' => 'Numero di ore dopo le quali le prenotazioni scadono',
        ],
    ],
    'tours' => [
        'max_in_progress' => [
            'label'       => 'Numero max di tour in corso',
            'description' => 'Quanti tour un pilota può avere in corso contemporaneamente. 0 per nessun limite',
        ],
        'aircraft_hold_days' => [
            'label'       => 'Blocco aeromobile (giorni)',
            'description' => 'Per quanto un tour mantiene il suo aeromobile senza attività sulle leg. 0 per non farlo mai decadere',
        ],
    ],
    'activity_feed' => [
        'remove_cancelled_pirep_entries' => [
            'label'       => 'Rimuovi i voli cancellati dal feed',
            'description' => 'Quando un PIREP viene cancellato, rimuovi tutte le sue voci dal feed attività',
        ],
        'public_permalinks' => [
            'label'       => 'Mostra il feed attività agli ospiti',
            'description' => "Gli ospiti possono vedere l'attività dei profili pilota e aprire i link delle voci. Le prenotazioni non sono mai mostrate agli ospiti",
        ],
        'guests_can_read_comments' => [
            'label'       => 'Mostra i commenti ai PIREP agli ospiti',
            'description' => 'Gli ospiti possono leggere i commenti di un PIREP. Solo i piloti possono scrivere',
        ],
        'inbox_prune_days' => [
            'label'       => 'Conserva notifiche lette (giorni)',
            'description' => 'Le notifiche lette da un pilota vengono eliminate dalla sua posta in arrivo dopo questo numero di giorni. Quelle non lette restano. 0 conserva le notifiche lette per sempre',
        ],
    ],
    'flights' => [
        'default_load_factor' => [
            'label'       => 'Load factor',
            'description' => 'Il load factor predefinito di un volo, in percentuale',
        ],
        'load_factor_variance' => [
            'label'       => 'Variazione del load factor',
            'description' => "Quanto può variare il load factor da un volo all'altro",
        ],
        'use_cargo_load_factor' => [
            'label'       => 'Load factor cargo separato',
            'description' => 'Se attivo, questi valori vengono usati per le tariffe cargo',
        ],
        'default_cargo_load_factor' => [
            'label'       => 'Load factor cargo',
            'description' => 'Il load factor cargo predefinito di un volo, in percentuale',
        ],
        'cargo_load_factor_variance' => [
            'label'       => 'Variazione del load factor cargo',
            'description' => "Quanto può variare il load factor cargo da un volo all'altro",
        ],
    ],
    'operations' => [
        'restrict_aircraft_to_rank' => [
            'label'       => 'Limita gli aeromobili per grado',
            'description' => "Aeromobili limitati al grado dell'utente",
        ],
        'restrict_aircraft_to_typerating' => [
            'label'       => 'Limita gli aeromobili per type rating',
            'description' => "Aeromobili limitati ai type rating dell'utente",
        ],
        'only_aircraft_at_dpt_airport' => [
            'label'       => 'Limita gli aeromobili alla partenza',
            'description' => "Consenti solo gli aeromobili che si trovano all'aeroporto di partenza",
        ],
        'only_company_aircraft' => [
            'label'       => 'Consenti solo aeromobili della compagnia',
            'description' => 'Se a un volo non sono assegnate subfleet, vengono usati solo gli aeromobili della compagnia',
        ],
        'block_aircraft' => [
            'label'       => "Blocca l'aeromobile in uso",
            'description' => 'Se attivo, un aeromobile può essere in una sola prenotazione attiva, un solo OFP SimBrief e un solo volo/PIREP alla volta',
        ],
        'advanced_fuel' => [
            'label'       => 'Calcolo avanzato del carburante',
            'description' => 'Considera il carburante residuo nel calcolo delle spese carburante',
        ],
        'home_hubs_only' => [
            'label'       => 'Hub come aeroporto base',
            'description' => 'I piloti possono scegliere solo hub come aeroporto base',
        ],
        'only_flights_from_current' => [
            'label'       => 'Consenti solo voli dalla posizione attuale',
            'description' => 'Consenti solo voli in partenza dalla posizione attuale del pilota',
        ],
        'only_show_flights_from_current' => [
            'label'       => 'Mostra solo voli dalla posizione attuale',
            'description' => 'Mostra solo i voli in partenza dalla posizione attuale del pilota',
        ],
        'hide_flights_outside_days' => [
            'label'       => 'Nascondi i voli fuori dai loro giorni',
            'description' => 'Nascondi e blocca le prenotazioni sui voli che oggi (UTC) non operano',
        ],
    ],
    'simbrief' => [
        'api_key' => [
            'label'       => 'Chiave API SimBrief',
            'description' => 'La tua chiave API SimBrief',
        ],
        'only_bids' => [
            'label'       => 'Consenti solo per le prenotazioni',
            'description' => 'Consenti di creare briefing solo per voli prenotati',
        ],
        'expire_hours' => [
            'label'       => 'Scadenza SimBrief',
            'description' => 'Dopo quante ore rimuovere i briefing non usati',
        ],
        'noncharter_pax_weight' => [
            'label'       => 'Peso passeggero non charter',
            'description' => 'Peso del passeggero nei voli non charter, bagaglio escluso (lbs)',
        ],
        'noncharter_baggage_weight' => [
            'label'       => 'Peso bagaglio non charter',
            'description' => 'Peso del bagaglio per passeggero nei voli non charter (lbs)',
        ],
        'charter_pax_weight' => [
            'label'       => 'Peso passeggero charter',
            'description' => 'Peso del passeggero nei voli charter, bagaglio escluso (lbs)',
        ],
        'charter_baggage_weight' => [
            'label'       => 'Peso bagaglio charter',
            'description' => 'Peso del bagaglio per passeggero nei voli charter (lbs)',
        ],
        'callsign' => [
            'label'       => 'Usa nominativo ATC',
            'description' => "Usa l'ident del pilota come nominativo ATC in SimBrief",
        ],
        'name_private' => [
            'label'       => 'Usa nome riservato negli OFP',
            'description' => "Usa il nome utente in forma riservata come nome del comandante nell'OFP SimBrief",
        ],
        'use_standard_weights' => [
            'label'       => 'Usa solo i pesi di phpVMS',
            'description' => "Se attivo, vengono usati solo i pesi passeggeri e bagaglio di phpVMS (invece delle definizioni dell'airframe)",
        ],
        'use_custom_airframes' => [
            'label'       => 'Usa solo airframe personalizzati',
            'description' => "Se attivo, per la pianificazione vengono elencati solo gli airframe phpVMS (invece dell'elenco combinato)",
        ],
    ],
    'pireps' => [
        'disable_manual' => [
            'label'       => 'Disattiva PIREP manuali',
            'description' => 'Impedisci ai piloti di inserire PIREP dal sito',
        ],
        'duplicate_check_time' => [
            'label'       => 'Controllo PIREP duplicati',
            'description' => 'Intervallo in minuti in cui cercare un PIREP duplicato',
        ],
        'tombstone_time' => [
            'label'       => 'Scadenza PIREP inattivi',
            'description' => 'Per quante ore sopravvive un PIREP in corso che ha smesso di trasmettere prima di essere cancellato. Imposta 0 per non cancellare mai un PIREP per anzianità',
        ],
        'delete_cancelled_hours' => [
            'label'       => 'Elimina PIREP cancellati',
            'description' => 'Dopo quante ore eliminare un PIREP cancellato. Imposta 0 per conservarli',
        ],
        'delete_rejected_hours' => [
            'label'       => 'Elimina PIREP rifiutati',
            'description' => 'Dopo quante ore eliminare un PIREP rifiutato. Imposta 0 per conservarli',
        ],
        'handle_diversion' => [
            'label'       => 'Gestione dei dirottamenti',
            'description' => 'Gestisci automaticamente i dirottamenti (sposta le risorse e crea un volo di riposizionamento)',
        ],
        'auto_accept_flagged' => [
            'label'       => 'Accetta automaticamente i PIREP segnalati',
            'description' => 'Accetta automaticamente un PIREP segnalato per la revisione, se il pilota o il grado lo consente. Resta segnalato',
        ],
    ],
    'pilots' => [
        'id_length' => [
            'label'       => 'Lunghezza del Pilot ID',
            'description' => "La lunghezza dell'ID di un pilota",
        ],
        'id_code' => [
            'label'       => 'Codice del Pilot ID',
            'description' => 'Codice ICAO fisso per i Pilot ID',
        ],
        'id_range_enabled' => [
            'label'       => 'Attiva intervallo di Pilot ID',
            'description' => 'Limita i nuovi Pilot ID assegnati a un intervallo numerico',
        ],
        'id_range_start' => [
            'label'       => "Numero iniziale dell'intervallo",
            'description' => "Il Pilot ID più basso da assegnare quando l'intervallo è attivo",
        ],
        'id_range_end' => [
            'label'       => "Numero finale dell'intervallo",
            'description' => "Il Pilot ID più alto da assegnare quando l'intervallo è attivo",
        ],
        'id_fill_gaps' => [
            'label'       => 'Riempi i vuoti nei Pilot ID',
            'description' => 'Assegna il Pilot ID libero più basso invece di incrementare sempre il più alto',
        ],
        'id_reuse_deleted' => [
            'label'       => 'Riutilizza i Pilot ID (di utenti eliminati)',
            'description' => "Consenti di assegnare l'ID di un pilota eliminato a un nuovo pilota",
        ],
        'auto_accept' => [
            'label'       => 'Accetta automaticamente nuovi piloti',
            'description' => 'Accetta automaticamente un pilota quando si registra',
        ],
        'auto_leave_days' => [
            'label'       => 'Giorni prima del congedo',
            'description' => 'Imposta automaticamente un pilota in congedo dopo N giorni di inattività',
        ],
        'hide_inactive' => [
            'label'       => 'Nascondi piloti inattivi',
            'description' => 'Non mostrare i piloti inattivi nella vista pubblica',
        ],
        'restrict_to_company' => [
            'label'       => 'Limita i voli alla compagnia',
            'description' => "Limita i voli alla compagnia dell'utente",
        ],
        'allow_transfer_hours' => [
            'label'       => 'Consenti ore trasferite',
            'description' => 'Consenti di indicare le ore trasferite nella pagina di registrazione e mostrale nel profilo',
        ],
        'count_transfer_hours' => [
            'label'       => 'Conta le ore trasferite nei calcoli',
            'description' => 'Conta le ore trasferite nei calcoli, come gradi e ore totali',
        ],
    ],
    'notifications' => [
        'discord_public_route' => [
            'label'       => 'Destinazione pubblica Discord',
            'description' => "Dove vengono inviate le notifiche pubbliche: un URL Webhook Discord oppure l'ID di un canale per pubblicare tramite il tuo bot (l'ID canale richiede DISCORD_BOT_TOKEN impostato)",
        ],
        'discord_private_route' => [
            'label'       => 'Destinazione privata Discord',
            'description' => "Dove vengono inviate le notifiche private (staff): un URL Webhook Discord oppure l'ID di un canale per pubblicare tramite il tuo bot (l'ID canale richiede DISCORD_BOT_TOKEN impostato)",
        ],
        'discord_color_success' => [
            'label'       => 'Colore Discord: successo',
            'description' => 'Messaggi per PIREP inviati, premi, cambi di grado, tour completati, finanze mensili, notizie e nuovi utenti',
        ],
        'discord_color_warning' => [
            'label'       => 'Colore Discord: in corso',
            'description' => 'Messaggi per i normali aggiornamenti di stato del volo',
        ],
        'discord_color_error' => [
            'label'       => 'Colore Discord: problema',
            'description' => 'Messaggi per dirottamenti, cancellazioni, pause ed emergenze',
        ],
        'discord_pirep_status' => [
            'label'       => 'Messaggi PIREP su Discord (pubblico)',
            'description' => 'Messaggi di stato dei PIREP (vengono inviati solo gli eventi principali)',
        ],
        'mail_pirep_admin' => [
            'label'       => 'PIREP inserito (admin)',
            'description' => 'Email sui PIREP inseriti inviate agli admin',
        ],
        'mail_pirep_user_ack' => [
            'label'       => 'PIREP accettato (pilota)',
            'description' => 'Email di PIREP accettato inviate ai piloti',
        ],
        'mail_pirep_user_rej' => [
            'label'       => 'PIREP rifiutato (pilota)',
            'description' => 'Email di PIREP rifiutato inviate ai piloti',
        ],
        'mail_news' => [
            'label'       => 'Email delle notizie',
            'description' => 'Email delle notizie inviate a tutti i membri',
        ],
        'discord_award_awarded' => [
            'label'       => 'Messaggio Discord per i premi (pubblico)',
            'description' => 'Invia una notifica Discord quando un utente riceve un premio',
        ],
        'discord_user_rank_changed' => [
            'label'       => 'Cambio di grado su Discord (pubblico)',
            'description' => 'Invia una notifica Discord quando cambia il grado di un utente',
        ],
        'discord_pirep_diverted' => [
            'label'       => 'PIREP dirottato su Discord (pubblico)',
            'description' => 'Invia una notifica Discord quando un PIREP viene dirottato',
        ],
        'discord_pirep_filed' => [
            'label'       => 'Messaggio Discord di PIREP inserito (pubblico)',
            'description' => 'Invia una notifica Discord quando viene inserito un PIREP',
        ],
        'discord_tour_completed' => [
            'label'       => 'Tour completato su Discord (pubblico)',
            'description' => 'Invia una notifica Discord quando un pilota completa un tour',
        ],
        'discord_news' => [
            'label'       => 'Notizie su Discord (pubblico)',
            'description' => 'Invia una notifica Discord quando viene annunciata una notizia pubblica',
        ],
        'discord_user_registered' => [
            'label'       => 'Nuovo utente su Discord (privato)',
            'description' => 'Invia una notifica Discord al canale dello staff quando un nuovo utente si registra e verifica la sua e-mail',
        ],
        'discord_monthly_finances' => [
            'label'       => 'Finanze mensili su Discord (privato)',
            'description' => 'Il 1° di ogni mese, invia al canale dello staff entrate, spese e risultato di ogni compagnia nel mese precedente',
        ],
    ],
    'fares' => [
        'auto_price' => [
            'label'       => 'Prezzo automatico delle tariffe',
            'description' => 'Calcola i prezzi delle tariffe dei PIREP da distanza, classe di posto e tipo di compagnia invece di usare i prezzi configurati per tariffa/subfleet/volo',
        ],
        'low_cost_multiplier' => [
            'label'       => 'Moltiplicatore compagnie low-cost',
            'description' => 'Moltiplicatore applicato al prezzo automatico quando la compagnia del PIREP è contrassegnata come low-cost',
        ],
    ],
    'cron' => [
        'random_id' => [
            'label'       => 'ID casuale del cron',
            'description' => '',
        ],
    ],
    'registry' => [
        'va_global_id' => [
            'label'       => 'ID globale della VA',
            'description' => '',
        ],
        'public_key' => [
            'label'       => 'Chiave pubblica del registry',
            'description' => '',
        ],
    ],
    'branding' => [
        'brand_color' => [
            'label'       => 'Colore del brand',
            'description' => '',
        ],
    ],
    'errors' => [
        'bid_expiry_negative' => 'La scadenza della prenotazione non può essere negativa.',
    ],
];
