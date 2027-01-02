<?php

return [
    'name' => 'Bez váhania – rezervácie',
    'short_name' => 'Bez váhania',
    'people' => '{1} :count osoba|[2,4] :count osoby|[5,*] :count osôb',

    'navigation' => [
        'label' => 'Hlavné menu',
        'dashboard' => 'Nástenka',
        'bookings' => 'Rezervácie',
        'availability' => 'Dostupnosť',
        'messages' => 'Správy',
    ],

    'actions' => [
        'call' => 'Zavolať',
        'navigate' => 'Navigovať',
        'more' => 'Viac',
    ],

    'availability' => [
        'block' => 'Zablokovať',
        'unblock' => 'Uvoľniť',
        'open' => 'Otvoriť',
    ],

    'setup' => [
        'install' => 'Nainštalujte si aplikáciu',
        'install_help' => 'Pribudne vám ikona medzi aplikáciami a otvorí sa na celú obrazovku.',
        'install_menu' => 'V Chrome otvorte ponuku ⋮ a zvoľte „Pridať na plochu“ alebo „Inštalovať aplikáciu“.',
        'install_button' => 'Nainštalovať',
        'push' => 'Upozornenia na rezervácie a správy',
        'push_help' => 'Telefón vás upozorní hneď, ako si niekto na webe rezervuje termín alebo vám napíše správu.',
        'push_button' => 'Zapnúť upozornenia',
        'push_on' => 'Upozornenia sú zapnuté',
        'push_disable' => 'Vypnúť',
        'push_failed' => 'Upozornenia sa nepodarilo zapnúť. Skontrolujte pripojenie a skúste to znova.',
        'push_denied' => 'Upozornenia sú v telefóne zakázané. Povolíte ich v Nastavenia → Aplikácie → Bez váhania → Upozornenia.',
        'test' => 'Vyskúšať',
        'test_failed' => 'Skúšobné upozornenie sa nepodarilo odoslať',
    ],

    'push' => [
        'new_booking' => 'Nová rezervácia',
        'new_booking_body' => ':date, :time · :course',
        'new_message' => 'Nová správa z webu',
        'new_message_body' => 'Ťuknite a prečítajte si ju.',
        'test' => 'Upozornenia fungujú',
        'test_body' => 'Takto sa dozviete o novej rezervácii alebo správe.',
    ],

    'offline' => [
        'title' => 'Bez pripojenia',
        'text' => 'Aplikácia potrebuje internet. Skontrolujte pripojenie a skúste to znova.',
        'retry' => 'Skúsiť znova',
    ],

    'sign_out' => [
        'action' => 'Odhlásiť telefón',
        'heading' => 'Odhlásiť telefón a ostatné zariadenia?',
        'description' => 'Použite to, ak ste telefón stratili. Všade okrem tohto počítača bude potrebné znova zadať heslo a upozornenia sa vypnú.',
        'done' => 'Telefón a ostatné zariadenia sú odhlásené.',
    ],
];
