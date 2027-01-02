# ADR 0010: Mobilná administrácia ako webová aplikácia (PWA)

- Stav: prijaté
- Dátum: 2027-01-02

## Kontext
Majiteľ chce spravovať rezervácie z telefónu s Androidom pohodlnejšie než v prehliadači a dostávať upozornenia. Aplikáciu
používa iba on.

## Rozhodnutie
- Aplikácia inštalovaná z webu: druhý Filament panel na `ADMIN_DOMAIN/app`, manifest a service worker.
- Upozornenia cez Web Push, balík `minishlink/web-push` (MIT, udržiavaný, bez známych zraniteľností): šifrovanie a podpis podľa
  RFC 8291 a 8292, ktoré nechceme písať sami.
- Telefón ostáva prihlásený natrvalo, chráni ho zámka obrazovky a dá sa odhlásiť z počítača.
- Kľúče na podpis upozornení vznikajú na serveri a neopúšťajú ho.

## Dôsledky
- Jedna aplikácia, jedny pravidlá; úprava sa do telefónu dostane nasadením webu.
- Bez internetu aplikácia nefunguje.
- Kto má odomknutý telefón, má prístup k administrácii.

## Zvažované alternatívy
- **Natívna aplikácia pre Android** – samostatný kód, API, podpisovanie a aktualizácie pre jediného používateľa.
- **Upozornenia e-mailom** – už existujú a ostávajú ako záloha.
