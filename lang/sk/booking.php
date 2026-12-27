<?php

return [
    'eyebrow' => 'Online rezervácia',
    'title' => 'Zarezervujte si termín priamo k vám',
    'lead' => 'Zvoľte workshop, v kalendári vyberte deň a časť dňa a vyplňte kontaktné údaje. Rezervácia je potvrdená hneď a potvrdenie vám príde e-mailom.',

    'steps' => [
        'date' => 'Výber dňa',
        'slot' => 'Doobeda alebo poobede',
        'course' => 'Výber workshopu',
        'contact' => 'Kontaktné údaje pre návštevu',
    ],

    'calendar' => [
        'previous' => 'Predchádzajúci mesiac',
        'next' => 'Nasledujúci mesiac',
        'weekdays' => ['Po', 'Ut', 'St', 'Št', 'Pi', 'So', 'Ne'],
        'legend_available' => 'Voľný termín',
        'legend_unavailable' => 'Obsadené alebo nedostupné',
        'day_available' => ':date – voľné termíny',
        'day_unavailable' => ':date – nedostupné',
        'pick_date_first' => 'Najprv vyberte deň v kalendári.',
        'selected_day' => 'Vybraný deň: :date',
        'slot_taken' => 'Obsadené',
        'slot_free' => 'Voľné',
    ],

    'slots' => ['morning' => 'Doobeda', 'afternoon' => 'Poobede'],

    'rules' => [
        'button' => 'Pravidlá rezervácie termínu',
        'first' => '{0} Rezervovať sa dá už na dnes (:date).|{1} Najskorší termín je zajtra (:date).|[2,4] Najskorší termín je o :count dni, teda :date.|[5,*] Najskorší termín je o :count dní, teda :date.',
        'last' => 'Rezervovať sa dá najviac dva mesiace dopredu, dnes teda do :date.',
        'slots' => 'Na výber je každý voľný deň vrátane víkendov, doobeda od 9:00 alebo poobede od 15:00. Koniec závisí od dĺžky workshopu.',
        'unavailable' => 'Sivé prečiarknuté dni sú obsadené alebo nedostupné.',
    ],

    'fields' => [
        'course' => 'Workshop',
        'date' => 'Dátum',
        'time_slot' => 'Časť dňa',
        'contact_name' => 'Meno a priezvisko',
        'phone' => 'Telefón',
        'email' => 'E-mail',
        'address' => 'Adresa konania (kam mám prísť)',
        'billing_different' => 'Fakturačné údaje sú iné ako adresa konania',
        'billing_address' => 'Fakturačné údaje',
        'participants' => 'Počet účastníkov',
        'note' => 'Poznámka alebo špecifické otázky (nepovinné)',
        'consent' => 'Súhlasím s :terms a :cancellation a beriem na vedomie :privacy.',
        'consent_terms' => 'obchodnými podmienkami',
        'consent_cancellation' => 'storno podmienkami',
        'consent_privacy' => 'spracovanie osobných údajov',
    ],

    'placeholders' => [
        'contact_name' => 'napr. Peter Novák',
        'phone' => '+421 9xx xxx xxx',
        'email' => 'vas@email.sk',
        'address' => 'Ulica a číslo, mesto alebo obec',
        'billing_address' => 'Meno alebo firma, ulica a číslo, PSČ a mesto, prípadne IČO a DIČ',
        'note' => 'napr. máme malé bábätko, chceli by sme sa zamerať aj na dusenie u detí',
    ],

    'area_note' => 'Doprava do 60 km od Bratislavy je v cene, ďalej podľa individuálnej dohody.',

    'summary' => [
        'title' => 'Súhrn rezervácie',
        'reference' => 'Číslo rezervácie',
        'course' => 'Workshop',
        'date' => 'Termín',
        'duration' => 'Trvanie',
        'address' => 'Adresa',
        'billing_address' => 'Fakturačné údaje',
        'participants' => 'Počet účastníkov',
        'price' => 'Cena za skupinu',
        'not_selected' => 'nevybrané',
        'bundle_price' => 'balíková cena',
        'bundle_note' => 'Ak už máte rezervovaný alebo absolvovaný workshop „:course“, cena bude :price. Stačí vyplniť rovnaký e-mail alebo telefón.',
    ],

    'consent_required' => 'Pred rezerváciou potvrďte súhlas s obchodnými a storno podmienkami a so spracovaním osobných údajov.',

    'submit' => 'Záväzne rezervovať workshop',

    'progress' => [
        'choose_course' => 'Vyberte workshop',
        'choose_day' => 'Vyberte deň',
        'choose_slot' => 'vyberte časť dňa',
        'slots' => ['morning' => 'doobeda', 'afternoon' => 'poobede'],
        'continue' => 'Pokračovať',
    ],
    'payment_note' => 'Platba až po skončení workshopu, v hotovosti alebo kartou.',

    'confirmation' => [
        'title' => 'Ďakujeme za rezerváciu!',
        'lead' => 'Termín je pre vás rezervovaný. Potvrdenie sme poslali na :email.',
        'next' => 'Deň pred workshopom sa vám ozvem a potvrdím presný čas príchodu.',
        'change' => 'Potrebujete termín zrušiť alebo presunúť? Napíšte mi na :email. Zrušenie 7 a viac dní pred termínom je bez poplatku, pri neskoršom zrušení sa platí storno poplatok podľa :terms.',
        'change_terms' => 'storno podmienok',
        'bundle_offer_title' => 'Doplňte si workshop „:course“ za :price',
        'bundle_offer' => 'Spolu s týmto workshopom zaplatíte za oba len :total. Rezervujte ho kedykoľvek s rovnakým e-mailom alebo telefónom a balíková cena sa uplatní automaticky.',
        'bundle_offer_button' => 'Vybrať termín',
        'home' => 'Späť na úvod',
    ],

    'errors' => [
        'slot_unavailable' => 'Vybraný termín už nie je voľný. Vyberte si prosím iný deň alebo časť dňa.',
    ],
];
