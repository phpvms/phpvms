<?php

declare(strict_types=1);

return [
    'registration' => 'Immatricolazione',
    'last_landing' => 'Ultimo atterraggio',
    'hex_code'     => 'Codice hex',
    'use_subfleet' => 'Usa subfleet',
    'duplicate'    => 'Duplica',
    'duplicated'   => 'Aeromobile duplicato',
    'generate'     => [
        'registration' => 'Genera una registrazione',
        'selcal'       => 'Genera un SELCAL',
        'fin'          => 'Genera un FIN',
        'hex_code'     => 'Genera un codice hex',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'Bloccato da',
    'available'     => 'Disponibile',
    'no_expiry'     => 'Senza scadenza',
    'hold_note'     => 'Per :pilot · fino a :until',
    'release_hold'  => 'Rilascia blocco',
    'hold_released' => 'Blocco rilasciato',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => 'Già usato dall\'aeromobile eliminato ":aircraft". Per ripristinarlo o eliminarlo definitivamente, apri la subfleet ":subfleet" e imposta il filtro "Record eliminati".',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => 'Questa compagnia ha già aeromobili con questi FIN: :fins',
    'hold_label' => [
        'bid'   => 'Prenotazione: :flight (:pilot)',
        'ofp'   => 'Piano di volo: :flight (:pilot)',
        'pirep' => 'PIREP: :flight (:pilot)',
        'tour'  => 'Tour: :name (:pilot)',
    ],
    'weights' => [
        'dow'  => 'Peso a secco (DOW/OEW)',
        'mzfw' => 'Peso massimo senza carburante (MZFW)',
        'mtow' => 'Peso massimo al decollo (MTOW)',
        'mlw'  => "Peso massimo all'atterraggio (MLW)",
    ],
    'status' => [
        'active'      => 'Attivo',
        'maintenance' => 'Manutenzione',
        'stored'      => 'Immagazzinato',
        'retired'     => 'Ritirato',
        'scrapped'    => 'Rottamato',
        'written'     => 'Stornato',
    ],
    'state' => [
        'parked' => 'A terra',
        'in_use' => 'In uso',
        'in_air' => 'In volo',
    ],
    'airframe_source' => [
        'internal' => 'Personalizzato',
    ],
    'held_by_holder'      => 'Questo aeromobile è bloccato da :holder',
    'held_by_another'     => 'Questo aeromobile è bloccato da un altro utente',
    'release_hold_denied' => 'Solo il super admin può rilasciare il blocco di un aeromobile.',
];
