# chore/production-readiness – bezpečnostné aktualizácie balíkov

## Požiadavka
Opraviť známe zraniteľnosti v balíkoch pred spustením webu.

## Riešenie
`composer audit` hlásil 86 zraniteľností v 24 balíkoch (kritická v Livewire, ďalšie v Laraveli, Filamente, Symfony, Guzzle).
Aktualizované boli iba dotknuté balíky a ich závislosti v rámci povolených verzií, bez zmeny hlavnej verzie:
Laravel 13.50.0, Filament 5.12.7, Livewire 4.4.14, Symfony 8.2.3, Guzzle 8.9.1. Z npm balík `ws` (iba vývoj).
Po aktualizácii `composer audit` aj `npm audit` nehlásia nič.

## Dotknuté časti
`composer.lock`, `package-lock.json`. README: bez zmeny – príkazy ani požiadavky sa nemenia.

## Testy
Celý `composer check`. Od tejto vetvy audit beží pri každom pull requeste.

## Nasadenie
Bez migrácií a bez ručných krokov. Rollback: vrátiť zmenu lock súborov.

## Odkazy
[ci-cd.md](../ci-cd.md)
