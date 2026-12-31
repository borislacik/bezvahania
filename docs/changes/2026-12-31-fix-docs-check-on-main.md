# fix/docs-check-on-main – kontrola dokumentácie po merge

## Požiadavka
Po merge do `main` zlyhalo CI a web sa nenasadil.

## Riešenie
`scripts/docs-check.php` v GitHub Actions porovnáva s `origin/main`. Po merge vetvu `main` nespoznal ako hlavnú, porovnal ju
samu so sebou a hlásil chýbajúci záznam o zmene. Teraz `main` spozná podľa názvu, na vetvách kontroluje rovnako prísne.

## Dotknuté časti
`scripts/docs-check.php`

README: bez zmeny – používanie skriptu sa nezmenilo

## Testy
`tests/Feature/DocsCheckTest.php`: na `main` prejde, na vetve bez záznamu zlyhá.

## Nasadenie
Bez migrácií. Merge spustí prvé nasadenie.

## Odkazy
[ci-cd.md](../ci-cd.md)
