<?php

declare(strict_types=1);

/*
 * Labels and descriptions of the core settings, by group and setting name.
 * See App\Support\Settings\SettingDefinition::label().
 */
return [
    'general' => [
        'site_name' => [
            'label'       => 'Name der Website',
            'description' => 'Der Airline-Name, der im Adminbereich und im Frontend angezeigt wird',
        ],
        'theme' => [
            'label'       => 'Aktuelles Theme',
            'description' => 'Das derzeit aktive Theme',
        ],
        'start_date' => [
            'label'       => 'Startdatum',
            'description' => 'Das Datum, an dem deine VA gestartet ist',
        ],
        'admin_email' => [
            'label'       => 'Admin-E-Mail',
            'description' => 'E-Mail-Adresse, an die Systemhinweise usw. gesendet werden',
        ],
        'check_prerelease_version' => [
            'label'       => 'Vorabversionen bei der Versionsprüfung',
            'description' => 'Beta- und andere Vorabversionen bei der Suche nach neuen Versionen einbeziehen',
        ],
        'telemetry' => [
            'label'       => 'Telemetrie an phpvms senden',
            'description' => 'Sendet nach einer Installation, nach jedem Update und etwa zweimal im Monat die phpvms-Version, die PHP-Version sowie Typ und Version der Datenbank mit einer zufälligen ID. Name der Airline, Webadresse und E-Mail werden nicht gesendet.',
        ],
        'google_analytics_id' => [
            'label'       => 'Google-Analytics-Tracking-ID',
            'description' => 'Gib deine Google-Analytics-Tracking-ID ein',
        ],
        'record_user_ip' => [
            'label'       => 'IP-Adresse der Benutzer erfassen',
            'description' => 'Die IP-Adresse des Benutzers bei Registrierung/Anmeldung erfassen',
        ],
        'invite_only_registrations' => [
            'label'       => 'Registrierung nur mit Einladung',
            'description' => 'Wenn aktiviert, können sich nur eingeladene Benutzer registrieren',
        ],
        'disable_registrations' => [
            'label'       => 'Registrierungen deaktivieren',
            'description' => 'Wenn aktiviert, sind Registrierungen deaktiviert und nur Admins können Piloten hinzufügen',
        ],
        'auto_language_detection' => [
            'label'       => 'Automatische Spracherkennung',
            'description' => 'Wenn aktiviert, wird die Sprache der App aus den Browsereinstellungen abgeleitet',
        ],
    ],
    'authentication' => [
        'two_factor_enabled' => [
            'label'       => 'Zwei-Faktor-Authentifizierung',
            'description' => 'Piloten ihr Konto mit Authenticator-App und Wiederherstellungscodes schützen lassen. Wenn deaktiviert, kann es niemand einschalten, aber Piloten, die es bereits nutzen, werden weiterhin nach einem Code gefragt',
        ],
        'passkeys_enabled' => [
            'label'       => 'Passkeys',
            'description' => 'Piloten erlauben, Passkeys hinzuzufügen und sich damit anzumelden. Erfordert HTTPS auf der APP_URL-Domain',
        ],
    ],
    'captcha' => [
        'enabled' => [
            'label'       => 'hCaptcha aktiviert',
            'description' => 'Ist hCaptcha aktiviert',
        ],
        'site_key' => [
            'label'       => 'hCaptcha Site Key',
            'description' => 'Dein hCaptcha Site Key',
        ],
        'secret_key' => [
            'label'       => 'hCaptcha Secret Key',
            'description' => 'Dein hCaptcha Secret Key',
        ],
    ],
    'units' => [
        'currency' => [
            'label'       => 'Währung',
            'description' => 'Die zu verwendende Währung',
        ],
        'distance' => [
            'label'       => 'Distanzeinheiten',
            'description' => 'Die Einheit zur Anzeige von Distanzen',
        ],
        'weight' => [
            'label'       => 'Gewichtseinheiten',
            'description' => 'Die Einheit zur Anzeige von Gewichten',
        ],
        'speed' => [
            'label'       => 'Geschwindigkeitseinheiten',
            'description' => 'Die Einheit zur Anzeige von Geschwindigkeiten',
        ],
        'altitude' => [
            'label'       => 'Höheneinheiten',
            'description' => 'Die Einheit zur Anzeige von Höhen',
        ],
        'fuel' => [
            'label'       => 'Kraftstoffeinheiten',
            'description' => 'Die Einheiten zur Anzeige von Kraftstoff',
        ],
        'volume' => [
            'label'       => 'Volumeneinheiten',
            'description' => 'Die Volumeneinheiten zur Anzeige',
        ],
        'temperature' => [
            'label'       => 'Temperatureinheiten',
            'description' => 'Die Einheiten für Temperatur',
        ],
    ],
    'livemap' => [
        'live_time' => [
            'label'       => 'Anzeigedauer beendeter Flüge',
            'description' => 'Wie lange ein Flug auf der Karte bleibt, nachdem er nicht mehr läuft, in Minuten',
        ],
        'idle_time' => [
            'label'       => 'Anzeigedauer stehender Flüge',
            'description' => 'Wie lange ein Flug, der sich nicht bewegt, auf der Karte bleibt, in Minuten. Gilt für pausierte Flüge und angemeldete, aber noch nicht abgeflogene',
        ],
        'center_coords' => [
            'label'       => 'Zentrumskoordinaten',
            'description' => 'Worauf die Karte zentriert wird; im Format LAT,LON eingeben',
        ],
        'default_zoom' => [
            'label'       => 'Standard-Zoom',
            'description' => 'Anfängliche Zoomstufe der Karte',
        ],
        'update_interval' => [
            'label'       => 'Aktualisierungsintervall',
            'description' => 'Wie oft die Live Karte ihre Daten aktualisiert',
        ],
    ],
    'map' => [
        'custom_style_api_key' => [
            'label'       => 'API Key für eigenen Stil',
            'description' => 'API Key für die Kachelanfragen der eigenen Stil-URL, falls erforderlich',
        ],
    ],
    'airports' => [
        'auto_airport_lookup' => [
            'label'       => 'Automatische Flughafensuche',
            'description' => 'Wenn ein Flughafen nicht angelegt ist, beim Hinzufügen von Flugplänen versuchen, ihn nachzuschlagen',
        ],
        'allow_unadded_airports' => [
            'label'       => 'Nicht angelegte Flughäfen erlauben',
            'description' => 'Wird ein nicht angelegter Flughafen verwendet, wird er nachgeschlagen und hinzugefügt',
        ],
        'default_ground_handling_cost' => [
            'label'       => 'Standardkosten Bodenabfertigung',
            'description' => 'Wenn für einen Flughafen keine Bodenabfertigungskosten hinterlegt sind, standardmäßig diesen Wert verwenden',
        ],
        'default_jet_a_fuel_cost' => [
            'label'       => 'Standardkosten Jet-A-Kraftstoff',
            'description' => 'Wenn für einen Flughafen keine Jet-A-Kraftstoffkosten hinterlegt sind, standardmäßig diesen Wert verwenden',
        ],
        'default_100ll_fuel_cost' => [
            'label'       => 'Standardkosten 100LL-Kraftstoff',
            'description' => 'Wenn für einen Flughafen keine 100LL-Kraftstoffkosten hinterlegt sind, standardmäßig diesen Wert verwenden',
        ],
        'default_mogas_fuel_cost' => [
            'label'       => 'Standardkosten MOGAS-Kraftstoff',
            'description' => 'Wenn für einen Flughafen keine MOGAS-Kraftstoffkosten hinterlegt sind, standardmäßig diesen Wert verwenden',
        ],
    ],
    'bids' => [
        'disable_flight_on_bid' => [
            'label'       => 'Flug bei Buchung sperren',
            'description' => 'Wenn ein Flug gebucht ist, kann ihn niemand sonst buchen',
        ],
        'allow_multiple_bids' => [
            'label'       => 'Mehrere Buchungen erlauben',
            'description' => 'Ob jemand mehrere Flüge buchen kann',
        ],
        'expire_time' => [
            'label'       => 'Ablaufzeit',
            'description' => 'Anzahl der Stunden, nach denen Buchungen ablaufen',
        ],
    ],
    'tours' => [
        'max_in_progress' => [
            'label'       => 'Max. laufende Touren',
            'description' => 'Wie viele Touren ein Pilot gleichzeitig laufen haben kann. 0 für unbegrenzt',
        ],
        'aircraft_hold_days' => [
            'label'       => 'Flugzeugreservierung (Tage)',
            'description' => 'Wie lange eine Tour ihr Flugzeug ohne Leg-Aktivität behält. 0, damit sie nie verfällt',
        ],
    ],
    'activity_feed' => [
        'remove_cancelled_pirep_entries' => [
            'label'       => 'Abgebrochene Flüge aus dem Feed entfernen',
            'description' => 'Wenn ein PIREP abgebrochen wird, alle seine Einträge aus dem Aktivitätsfeed entfernen',
        ],
        'public_permalinks' => [
            'label'       => 'Aktivitätsfeed für Gäste anzeigen',
            'description' => 'Gäste können die Aktivität in Pilotenprofilen sehen und Eintragslinks öffnen. Buchungen werden Gästen nie angezeigt',
        ],
        'guests_can_read_comments' => [
            'label'       => 'PIREP-Kommentare für Gäste anzeigen',
            'description' => 'Gäste können die Kommentare zu einem PIREP lesen. Nur Piloten können schreiben',
        ],
        'inbox_prune_days' => [
            'label'       => 'Gelesene Benachrichtigungen behalten (Tage)',
            'description' => 'Benachrichtigungen, die ein Pilot gelesen hat, werden nach so vielen Tagen aus dem Posteingang gelöscht. Ungelesene bleiben erhalten. 0 behält gelesene Benachrichtigungen dauerhaft',
        ],
    ],
    'flights' => [
        'default_load_factor' => [
            'label'       => 'Auslastung',
            'description' => 'Die Standardauslastung eines Fluges in Prozent',
        ],
        'load_factor_variance' => [
            'label'       => 'Schwankung der Auslastung',
            'description' => 'Wie stark die Auslastung pro Flug schwanken kann',
        ],
        'use_cargo_load_factor' => [
            'label'       => 'Abweichende Frachtauslastung',
            'description' => 'Wenn aktiviert, werden diese Werte für Frachttarife verwendet',
        ],
        'default_cargo_load_factor' => [
            'label'       => 'Frachtauslastung',
            'description' => 'Die Standardfrachtauslastung eines Fluges in Prozent',
        ],
        'cargo_load_factor_variance' => [
            'label'       => 'Schwankung der Frachtauslastung',
            'description' => 'Wie stark die Frachtauslastung pro Flug schwanken kann',
        ],
    ],
    'operations' => [
        'restrict_aircraft_to_rank' => [
            'label'       => 'Flugzeuge auf Ränge beschränken',
            'description' => 'Flugzeuge auf den Rang des Benutzers beschränkt',
        ],
        'restrict_aircraft_to_typerating' => [
            'label'       => 'Flugzeuge nach Type Ratings beschränken',
            'description' => 'Flugzeuge auf die Type Ratings des Benutzers beschränkt',
        ],
        'only_aircraft_at_dpt_airport' => [
            'label'       => 'Flugzeuge am Abflughafen beschränken',
            'description' => 'Nur Flugzeuge zulassen, die am Abflughafen stehen',
        ],
        'only_company_aircraft' => [
            'label'       => 'Nur firmeneigene Flugzeuge zulassen',
            'description' => 'Wenn einem Flug keine Teilflotten zugewiesen sind, werden nur firmeneigene Flugzeuge verwendet',
        ],
        'block_aircraft' => [
            'label'       => 'Flugzeug während der Nutzung sperren',
            'description' => 'Wenn aktiviert, kann ein Flugzeug gleichzeitig nur in einer aktiven Buchung, einem SimBrief-OFP und einem Flug/PIREP sein',
        ],
        'advanced_fuel' => [
            'label'       => 'Erweiterte Kraftstoffberechnung',
            'description' => 'Berücksichtigt verbleibende Kraftstoffmengen bei den Kraftstoffausgaben',
        ],
        'home_hubs_only' => [
            'label'       => 'Hubs als Heimatflughafen',
            'description' => 'Piloten können nur Hubs als Heimatflughafen wählen',
        ],
        'only_flights_from_current' => [
            'label'       => 'Nur Flüge vom aktuellen Standort erlauben',
            'description' => 'Nur Flüge vom aktuellen Standort des Piloten erlauben',
        ],
        'only_show_flights_from_current' => [
            'label'       => 'Nur Flüge vom aktuellen Standort anzeigen',
            'description' => 'Nur Flüge vom aktuellen Standort des Piloten anzeigen',
        ],
        'hide_flights_outside_days' => [
            'label'       => 'Flüge außerhalb ihrer Tage ausblenden',
            'description' => 'Flüge, die heute (UTC) nicht verkehren, ausblenden und Buchungen sperren',
        ],
    ],
    'simbrief' => [
        'api_key' => [
            'label'       => 'SimBrief API Key',
            'description' => 'Dein SimBrief API Key',
        ],
        'only_bids' => [
            'label'       => 'Nur für Buchungen zulassen',
            'description' => 'Briefings nur für gebuchte Flüge erstellen lassen',
        ],
        'expire_hours' => [
            'label'       => 'SimBrief-Ablaufzeit',
            'description' => 'Nach wie vielen Stunden ungenutzte Briefings entfernt werden',
        ],
        'noncharter_pax_weight' => [
            'label'       => 'Passagiergewicht (Nicht-Charter)',
            'description' => 'Passagiergewicht für Nicht-Charterflüge ohne Gepäck (lbs)',
        ],
        'noncharter_baggage_weight' => [
            'label'       => 'Gepäckgewicht (Nicht-Charter)',
            'description' => 'Gepäckgewicht pro Passagier für Nicht-Charterflüge (lbs)',
        ],
        'charter_pax_weight' => [
            'label'       => 'Passagiergewicht (Charter)',
            'description' => 'Passagiergewicht für Charterflüge ohne Gepäck (lbs)',
        ],
        'charter_baggage_weight' => [
            'label'       => 'Gepäckgewicht (Charter)',
            'description' => 'Gepäckgewicht pro Passagier für Charterflüge (lbs)',
        ],
        'callsign' => [
            'label'       => 'ATC-Rufzeichen verwenden',
            'description' => 'Pilotenkennung als SimBrief-ATC-Rufzeichen verwenden',
        ],
        'name_private' => [
            'label'       => 'Anonymisierten Namen in OFPs verwenden',
            'description' => 'Anonymisierten Benutzernamen als Kapitänsnamen im SimBrief-OFP verwenden',
        ],
        'use_standard_weights' => [
            'label'       => 'Nur phpVMS-Gewichte verwenden',
            'description' => 'Wenn aktiviert, werden nur die Passagier- und Gepäckgewichte von phpVMS verwendet (statt der Airframe-Definitionen)',
        ],
        'use_custom_airframes' => [
            'label'       => 'Nur eigene Airframes verwenden',
            'description' => 'Wenn aktiviert, werden für die Flugplanung nur phpVMS-Airframes aufgeführt (statt der kombinierten Liste)',
        ],
    ],
    'pireps' => [
        'disable_manual' => [
            'label'       => 'Manuelle PIREPs deaktivieren',
            'description' => 'Piloten daran hindern, PIREPs über das Frontend einzureichen',
        ],
        'duplicate_check_time' => [
            'label'       => 'Zeitfenster für PIREP-Duplikatprüfung',
            'description' => 'Zeitraum in Minuten, in dem auf doppelte PIREPs geprüft wird',
        ],
        'tombstone_time' => [
            'label'       => 'Tombstone-Zeit',
            'description' => 'Wie lange ein laufender PIREP, der keine Meldungen mehr sendet, bestehen bleibt, bevor er abgebrochen wird, in Stunden. 0, um PIREPs nie aufgrund ihres Alters abzubrechen',
        ],
        'delete_cancelled_hours' => [
            'label'       => 'Abgebrochene PIREPs löschen',
            'description' => 'Zeit in Stunden, nach der ein abgebrochener PIREP gelöscht wird. 0, um sie zu behalten',
        ],
        'delete_rejected_hours' => [
            'label'       => 'Abgelehnte PIREPs löschen',
            'description' => 'Zeit in Stunden, nach der ein abgelehnter PIREP gelöscht wird. 0, um sie zu behalten',
        ],
        'handle_diversion' => [
            'label'       => 'PIREP-Ausweichlandung behandeln',
            'description' => 'Ausweichlandungen automatisch behandeln (Assets verschieben und Positionierungsflug erstellen)',
        ],
        'auto_accept_flagged' => [
            'label'       => 'Markierte PIREPs automatisch annehmen',
            'description' => 'Nimmt einen zur Prüfung markierten PIREP automatisch an, wenn Pilot oder Rang es erlauben. Er bleibt markiert',
        ],
    ],
    'pilots' => [
        'id_length' => [
            'label'       => 'Länge der Pilotenkennung',
            'description' => 'Die Länge der ID eines Piloten',
        ],
        'id_code' => [
            'label'       => 'Code der Pilotenkennung',
            'description' => 'Fester ICAO-Code für Pilotenkennungen',
        ],
        'id_range_enabled' => [
            'label'       => 'Bereich für Pilotenkennungen aktivieren',
            'description' => 'Neu vergebene Pilotenkennungen auf einen Nummernbereich beschränken',
        ],
        'id_range_start' => [
            'label'       => 'Startnummer des Bereichs',
            'description' => 'Die niedrigste Pilotenkennung, die bei aktiviertem Bereich vergeben wird',
        ],
        'id_range_end' => [
            'label'       => 'Endnummer des Bereichs',
            'description' => 'Die höchste Pilotenkennung, die bei aktiviertem Bereich vergeben wird',
        ],
        'id_fill_gaps' => [
            'label'       => 'Lücken in Pilotenkennungen füllen',
            'description' => 'Die niedrigste freie Pilotenkennung vergeben, statt immer die höchste hochzuzählen',
        ],
        'id_reuse_deleted' => [
            'label'       => 'Pilotenkennungen wiederverwenden (von gelöschten Benutzern)',
            'description' => 'Erlauben, die ID eines gelöschten Piloten an einen neuen Piloten zu vergeben',
        ],
        'auto_accept' => [
            'label'       => 'Neue Piloten automatisch annehmen',
            'description' => 'Piloten bei der Registrierung automatisch annehmen',
        ],
        'auto_leave_days' => [
            'label'       => 'Tage bis Urlaubsstatus',
            'description' => 'Piloten nach N Tagen ohne Aktivität automatisch auf den Status Im Urlaub setzen',
        ],
        'hide_inactive' => [
            'label'       => 'Inaktive Piloten ausblenden',
            'description' => 'Inaktive Piloten nicht in der öffentlichen Ansicht anzeigen',
        ],
        'restrict_to_company' => [
            'label'       => 'Flüge auf die Gesellschaft beschränken',
            'description' => 'Flüge auf die Airline des Benutzers beschränken',
        ],
        'allow_transfer_hours' => [
            'label'       => 'Stundenübertrag erlauben',
            'description' => 'Angabe übertragener Stunden auf der Registrierungsseite erlauben und auf der Profilseite anzeigen',
        ],
        'count_transfer_hours' => [
            'label'       => 'Übertragene Stunden in Berechnungen einbeziehen',
            'description' => 'Übertragene Stunden in Berechnungen wie Rängen und Gesamtstunden berücksichtigen',
        ],
    ],
    'notifications' => [
        'discord_public_route' => [
            'label'       => 'Öffentliche Discord-Route',
            'description' => 'Wohin öffentliche Benachrichtigungen gesendet werden: entweder eine Discord-Webhook-URL oder eine Kanal-ID, um über deinen Bot zu posten (für eine Kanal-ID muss DISCORD_BOT_TOKEN gesetzt sein)',
        ],
        'discord_private_route' => [
            'label'       => 'Private Discord-Route',
            'description' => 'Wohin private (Staff-)Benachrichtigungen gesendet werden: entweder eine Discord-Webhook-URL oder eine Kanal-ID, um über deinen Bot zu posten (für eine Kanal-ID muss DISCORD_BOT_TOKEN gesetzt sein)',
        ],
        'discord_color_success' => [
            'label'       => 'Discord-Farbe: Erfolg',
            'description' => 'Nachrichten zu eingereichten PIREPs, Auszeichnungen, Rangänderungen, abgeschlossenen Touren, Monatsfinanzen, News und neuen Benutzern',
        ],
        'discord_color_warning' => [
            'label'       => 'Discord-Farbe: In Bearbeitung',
            'description' => 'Nachrichten zu normalen Flugstatus-Updates',
        ],
        'discord_color_error' => [
            'label'       => 'Discord-Farbe: Problem',
            'description' => 'Nachrichten zu Umleitungen, Stornierungen, Pausen und Notfällen',
        ],
        'discord_pirep_status' => [
            'label'       => 'Discord-PIREP-Meldungen (Öffentlich)',
            'description' => 'PIREP-Statusmeldungen (nur wichtige Ereignisse werden gesendet)',
        ],
        'mail_pirep_admin' => [
            'label'       => 'PIREP eingereicht (Admin)',
            'description' => 'E-Mails bei eingereichten PIREPs an Admins',
        ],
        'mail_pirep_user_ack' => [
            'label'       => 'PIREP angenommen (Pilot)',
            'description' => 'E-Mails bei angenommenen PIREPs an Piloten',
        ],
        'mail_pirep_user_rej' => [
            'label'       => 'PIREP abgelehnt (Pilot)',
            'description' => 'E-Mails bei abgelehnten PIREPs an Piloten',
        ],
        'mail_news' => [
            'label'       => 'News-E-Mails',
            'description' => 'News-E-Mails an alle Mitglieder',
        ],
        'discord_award_awarded' => [
            'label'       => 'Discord-Auszeichnungsmeldung (Öffentlich)',
            'description' => 'Eine Discord-Benachrichtigung senden, wenn ein Benutzer ausgezeichnet wird',
        ],
        'discord_user_rank_changed' => [
            'label'       => 'Discord-Rangänderung (Öffentlich)',
            'description' => 'Eine Discord-Benachrichtigung senden, wenn sich der Rang eines Benutzers ändert',
        ],
        'discord_pirep_diverted' => [
            'label'       => 'Discord-PIREP umgeleitet (Öffentlich)',
            'description' => 'Eine Discord-Benachrichtigung senden, wenn ein PIREP umgeleitet wird',
        ],
        'discord_pirep_filed' => [
            'label'       => 'Discord-Meldung bei eingereichtem PIREP (Öffentlich)',
            'description' => 'Eine Discord-Benachrichtigung senden, wenn ein PIREP eingereicht wird',
        ],
        'discord_tour_completed' => [
            'label'       => 'Discord-Meldung bei abgeschlossener Tour (Öffentlich)',
            'description' => 'Eine Discord-Benachrichtigung senden, wenn ein Pilot eine Tour abschließt',
        ],
        'discord_news' => [
            'label'       => 'Discord-News (Öffentlich)',
            'description' => 'Eine Discord-Benachrichtigung senden, wenn öffentliche News angekündigt werden',
        ],
        'discord_user_registered' => [
            'label'       => 'Discord-Meldung bei neuem Benutzer (Privat)',
            'description' => 'Eine Discord-Benachrichtigung an den Team-Kanal senden, wenn sich ein neuer Benutzer registriert und seine E-Mail-Adresse bestätigt hat',
        ],
        'discord_monthly_finances' => [
            'label'       => 'Discord-Monatsfinanzen (Privat)',
            'description' => 'Am 1. jedes Monats Einnahmen, Ausgaben und Ergebnis jeder Airline aus dem Vormonat an den Team-Kanal senden',
        ],
    ],
    'fares' => [
        'auto_price' => [
            'label'       => 'Automatische Tarifpreise',
            'description' => 'PIREP-Flugpreise aus Distanz, Sitzkategorie und Airline-Typ berechnen, statt die konfigurierten Preise von Tarif/Teilflotte/Flug zu verwenden',
        ],
        'low_cost_multiplier' => [
            'label'       => 'Multiplikator für Billigfluggesellschaften',
            'description' => 'Multiplikator für den automatischen Flugpreis, wenn die Airline des PIREPs als Billigflieger markiert ist',
        ],
    ],
    'cron' => [
        'random_id' => [
            'label'       => 'Zufällige Cron-ID',
            'description' => '',
        ],
    ],
    'registry' => [
        'va_global_id' => [
            'label'       => 'Globale VA-ID',
            'description' => '',
        ],
        'public_key' => [
            'label'       => 'Öffentlicher Registry-Schlüssel',
            'description' => '',
        ],
    ],
    'branding' => [
        'brand_color' => [
            'label'       => 'Markenfarbe',
            'description' => '',
        ],
    ],
    'errors' => [
        'bid_expiry_negative' => 'Die Ablaufzeit von Buchungen darf nicht negativ sein.',
    ],
];
