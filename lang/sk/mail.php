<?php

return [
    'greeting' => 'Dobrý deň, :name,',
    'signature' => 'Teším sa na stretnutie',

    'booking_confirmed' => [
        'subject' => 'Potvrdenie rezervácie :reference',
        'heading' => 'Vaša rezervácia je potvrdená',
        'intro' => 'ďakujem za rezerváciu workshopu prvej pomoci. Termín je pre vás rezervovaný:',
        'payment' => 'Platba prebieha až po skončení workshopu, v hotovosti alebo kartou. Deň vopred sa vám ozvem a potvrdím presný čas príchodu.',
        'calendar' => 'Termín si jednoducho pridáte do kalendára – v prílohe je udalosť (súbor .ics), stačí ju otvoriť.',
        'change' => 'Ak potrebujete termín zrušiť alebo presunúť, napíšte mi čo najskôr na :email – rozhoduje deň, keď správa príde. Zrušenie 7 a viac dní pred termínom je bez poplatku, 3 až 6 dní pred termínom je storno poplatok 20 % a menej ako 72 hodín pred termínom 40 % z ceny workshopu. Namiesto zrušenia sa môžeme dohodnúť aj na presune termínu.',
        'cancellation_terms' => 'Podrobnosti nájdete v [storno podmienkach](:url). S otázkami mi pokojne zavolajte na :phone.',
        'bundle_offer' => 'Tip: workshop „:course“ si môžete doplniť za :price – za oba workshopy tak zaplatíte spolu :total. Rezervujte ho kedykoľvek [v kalendári](:url) s rovnakým e-mailom alebo telefónom a balíková cena sa uplatní automaticky.',
    ],

    'booking_reminder' => [
        'subject' => 'Pripomienka workshopu prvej pomoci :date',
        'heading' => 'Pripomienka vášho workshopu',
        'intro' => 'pripomínam vám workshop prvej pomoci, ktorý máte rezervovaný:',
        'payment' => 'Platba prebieha až po skončení workshopu, v hotovosti alebo kartou.',
        'contact' => 'Ak sa niečo zmenilo alebo máte otázky, zavolajte mi na :phone alebo napíšte na :email.',
    ],

    'booking_cancelled' => [
        'subject' => 'Zrušenie rezervácie :reference',
        'heading' => 'Rezervácia bola zrušená',
        'intro' => 'rezervácia :reference (:course, :date, :slot) bola zrušená.',
        'reason' => 'Dôvod',
        'rebook' => 'Ak si chcete vybrať iný termín, urobíte to jednoducho v kalendári.',
        'button' => 'Vybrať nový termín',
    ],

    'new_booking_admin' => [
        'subject' => 'Nová rezervácia: :date, :slot',
        'heading' => 'Nová rezervácia z webu',
        'bundle' => 'Balíková cena (s rezerváciou :reference)',
        'button' => 'Otvoriť administráciu',
    ],

    'contact_admin' => [
        'subject' => 'Nová správa z webu od :name',
        'heading' => 'Nová správa z kontaktného formulára',
    ],
];
