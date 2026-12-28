<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => 'Unberechtigter Zugriff',
        'message' => 'Nun, das ist peinlich, Sie sind nicht berechtigt, auf diese Funktion zuzugreifen oder sie auszuführen.  Klicken Sie <a href=":link">hier</a>, um zurück zur Startseite zu gelangen.',
    ],
    404 => [
        'title'     => 'Seite nicht gefunden',
        'message'   => 'Nun, das ist peinlich, die von Ihnen angeforderte Seite existiert nicht. Klicken Sie <a href=":link">hier</a>, um zurück zur Startseite zu gelangen.',
        'not_exist' => 'Die angeforderte Seite existiert nicht.',
    ],
    500 => [
        'title'   => 'Serverfehler',
        'message' => 'Bei uns ist etwas schiefgelaufen. Falls du Pilot bist, teile deinem Webmaster mit, was du getan hast, bevor du hier gelandet bist.',
    ],
    503 => [
        'title'   => 'Interner Fehler',
        'message' => 'Ein Fehler ist aufgetreten',
    ],
    'addon_process' => [
        'timeout' => 'Die Aktualisierung wurde nicht innerhalb von :seconds Sekunden abgeschlossen.',
        'killed'  => 'Der Server hat den PHP-Prozess beendet (Signal :signal). Möglicherweise hat der Server zu wenig Arbeitsspeicher.',
        'stopped' => 'Der PHP-Prozess wurde mit Code :code beendet.',
    ],
    'database_unreachable' => [
        'title'   => 'Vorübergehend nicht verfügbar',
        'message' => 'Diese Website ist gerade nicht erreichbar. Bitte versuche es in Kürze erneut.',
    ],
    'not_installed' => [
        'title'   => 'Noch nicht eingerichtet',
        'message' => 'phpvms ist noch nicht eingerichtet. Wenn du diese Website betreibst, öffne den Installer, um die Einrichtung abzuschließen.',
        'link'    => 'Installer öffnen',
    ],
    'not_authorized'         => 'Nun, das ist peinlich, du bist nicht berechtigt, auf diese Funktion zuzugreifen oder sie auszuführen.',
    'go_home'                => 'Zur Startseite',
    'go_back'                => 'Zurück',
    'page_missing'           => 'Nun, das ist peinlich, die angeforderte Seite existiert nicht.',
    'inform_webmaster'       => 'Wenn du ein normaler Benutzer bist, informiere bitte deinen Webmaster über diesen Fehler und beschreibe, wie er aufgetreten ist.',
    'for_administrators'     => 'Für Administratoren:',
    'check_logs'             => 'Prüfe die Laravel-Logs auf Fehlerdetails',
    'enable_debug'           => 'Aktiviere :setting in der Umgebungsdatei und rufe diese Seite erneut auf',
    'disable_debug'          => 'Denke aus Sicherheitsgründen daran, :setting wieder zu deaktivieren, wenn du fertig bist.',
    'once_more_information'  => 'Sobald du mehr Informationen hast:',
    'ask_for_help'           => 'Bitte mit allen nötigen Details um Hilfe',
    'resolve_yourself'       => 'Versuche, das Problem möglichst selbst zu lösen',
    'screenshot_notice'      => 'Ein Screenshot dieser Seite hilft nicht weiter. Gib stattdessen ausführliche Informationen an.',
    'docs_link'              => 'phpVMS-Doku | Hilfe erhalten',
    'maintenance_page_title' => 'Serverwartung',
    'maintenance_title'      => 'Wir sind gleich zurück!',
    'maintenance_message'    => 'Unser Server wird gerade gewartet, wir sind in Kürze wieder online. Danke für deine Geduld!',
    'page_forbidden'         => 'Du hast keine Berechtigung, auf diese Seite zuzugreifen.',
    'action_unavailable'     => 'Diese Aktion ist derzeit nicht verfügbar.',
];
