# Nasadenie a rollback

Nasadzuje GitHub Actions po merge do `main` (pozri [ci-cd.md](ci-cd.md), [ADR 0009](adr/0009-deploy-from-github-actions.md)).
Staging neexistuje. Verzie ani tagy sa nepoužívajú, release je dátum a skrátený commit.

## Štruktúra na serveri
```
~/bezvahania.sk/
├── web        -> app/current/public        (bezvahania.sk)
├── sub/admin  -> ../app/current/public     (admin.bezvahania.sk)
└── app/
    ├── current -> releases/<release>
    ├── releases/      posledných 5
    ├── shared/        .env a storage (nahraté obrázky, logy)
    ├── backups/       posledných 10 záloh databázy
    └── replaced/      pôvodný obsah web a sub/admin pred prvým nasadením
```

## Čo sa pri nasadení deje
Kontrola databázy → rozbalenie → záloha databázy → migrácie → pri prvom nasadení základný obsah → cache → prepnutie →
cron → overenie webu, adminu a štýlov. Kým sa neprepne, beží stará verzia. Ak overenie zlyhá, vráti sa predchádzajúca.

PHP na hostingu si až 2 minúty pamätá cesty, takže stará verzia môže chvíľu dobiehať. Migrácie preto musia fungovať aj so
starým kódom (stĺpec najprv prestať používať, zmazať až v ďalšom nasadení).

## Prvé nasadenie
1. Databáza vo WebAdmine, tajomstvá v GitHube ([ci-cd.md](ci-cd.md)).
2. GitHub → Actions → **Production** → Run workflow → `check`. Overí SSH, PHP a databázu, web nemení.
3. Premenná `DEPLOY_ENABLED` = `true`, potom merge (alebo opakované spustenie posledného CI na `main`).
4. Administrátor: `ssh -t bezvahania-prod "cd bezvahania.sk/app/current && php8.6 artisan app:create-admin"`.

## Rollback
GitHub → Actions → **Production** → Run workflow → `rollback`. Vráti predchádzajúci overený release.
**Migrácie sa nevracajú**; v krajnom prípade je v `app/backups/` záloha spred nasadenia (obnova prepíše novšie rezervácie).
