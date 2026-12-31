# chore/production-readiness – CI a automatické nasadenie

## Požiadavka
Merge do `main` iba so všetkými zelenými testami v GitHub Actions, po merge automatické nasadenie webu aj adminu na Websupport.

## Riešenie
Popis v [ci-cd.md](../ci-cd.md) a [deploy.md](../deploy.md), dôvody v [ADR 0009](../adr/0009-deploy-from-github-actions.md).
- Hlavička `X-Release`: nasadenie podľa nej spozná, že odpovedá nová verzia.
- Fronta e-mailov skúša odoslanie 5-krát po minúte (predtým by krátky výpadok SMTP stratil potvrdenie rezervácie).
- Dve vymyslené referencie sa na produkciu nikdy nevložia, sekcia sa bez referencií nezobrazí.

## Dotknuté časti
`.github/`, `scripts/deploy/`, `deploy/production.env`, `AddReleaseHeader`, `config/app.php`, `routes/console.php`, `ContentSeeder`.

## Testy
`tests/Feature/ProductionSetupTest.php`. Celé nasadenie, opakované nasadenie a rollback boli odskúšané lokálne v kontajneri.

## Nasadenie
Postup prvého nasadenia je v [deploy.md](../deploy.md). Bez migrácií.

## Odkazy
[Hosting](../hosting-websupport.md)
