# ADR 0009: Kontrola kvality a nasadenie cez GitHub Actions

- Stav: prijaté, nahrádza časť [ADR 0004](0004-build-assets-locally.md) (lokálny build a „CI nebude“)
- Dátum: 2026-12-31

## Kontext
`main` má byť prísne chránený a každý merge sa má automaticky nasadiť na Websupport.

## Rozhodnutie
- Kontroly bežia v Docker obraze projektu, rovnako ako lokálny `composer check`. Povinná je jedna súhrnná kontrola „Quality gate“.
- Merge do `main` je pokyn na nasadenie. Vypína sa premennou `DEPLOY_ENABLED`.
- Balík sa zostaví v úlohe bez prístupu k tajomstvám. Úloha s tajomstvami nespúšťa kód balíkov z npm ani Composeru.
- Tajomstvá sú v prostredí `production` obmedzenom na `main`. Akcie sú pripnuté na konkrétny commit.
- Bez verzií a tagov.

## Dôsledky
- Nasadenie nezávisí od počítača vývojára. Trvá dlhšie, lebo kontroly bežia aj po merge.
- GitHub má kľúč k hostingu: preto samostatný kľúč, ktorý sa dá kedykoľvek odobrať.

## Zvažované alternatívy
- **Nasadenie skriptom z počítača** – nedá sa vynútiť, že prešli testy.
- **`git pull` a `composer install` na serveri** – závislosť na hostingu, nie je atomické.
