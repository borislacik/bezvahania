# chore/lean-production-package – čisté nahratie webu počas karantény

## Požiadavka
Websupport dal 31. 12. 2026 o 23:26 web do karantény pre údajný škodlivý obsah. Používateľ požiadal o úplne nové nahratie
súborov so zachovaním údajov („mohli by sme proste stranku nahrat na domenu celu nanovo?“).

## Zistenia
- Súbory na serveri boli zhodné s repozitárom a oficiálnymi balíkmi, v databáze ani záznamoch nebola stopa útoku. Antivírusová
  kontrola vo WebAdmine 1. 1. 2027 nenašla nič. Websupport neskôr potvrdil ako najpravdepodobnejší dôvod skúšobné skripty.
- Možné príčiny: dočasné skúšobné PHP skripty spustené na hostingu 31. 12. medzi 15:00 a 15:36 alebo ukážka útoku
  `alert("HACKED!")` v návode knižnice `ueberdosis/tiptap-php`.

## Riešenie
Produkčný balík neobsahuje návody (`*.md` okrem licencií), priečinky `docs`, `tests` a `.github` z `vendor/`. Skúšobné skripty sa
na živý hosting nedávajú.

## Dotknuté časti
`scripts/deploy/package.sh`, `CLAUDE.md` (pravidlo: nič, čo môže ochrana hostingu vyhodnotiť ako útok)

README: bez zmeny – príkazy, nastavenia ani postup sa nemenia, upravil sa iba obsah produkčného balíka.

## Testy
Balík sa po zostavení spustil v čistom kontajneri (`artisan optimize`, verejné stránky, prihlásenie do administrácie).

## Nasadenie
Počas karantény nasadenie cez GitHub neprejde, lebo kontrola webu dostane odpoveď 512, a vráti predchádzajúcu verziu. Balík sa
preto nahrá ručne cez `scripts/deploy/remote.sh`. Pull request zlúčiť až po odblokovaní webu.

## Odkazy
[deploy.md](../deploy.md)
