# CI/CD – kontrola kvality a automatické nasadenie

## Ako sa zmena dostane na web
1. Vetva (`feat/…`, `fix/…`, …) → push → **pull request** do `main`.
2. GitHub Actions ([ci.yml](../.github/workflows/ci.yml)) spustí všetky kontroly v rovnakom Docker obraze ako lokálne.
3. Merge je možný iba so zelenou kontrolou **Quality gate** a s vetvou aktuálnou voči `main`. Výnimka neexistuje, ani pre vlastníka.
4. Po merge sa kontroly zopakujú na `main`, zostaví sa balík a nasadí sa web aj admin. **Merge = nasadenie na produkciu.**

## Čo Quality gate vyžaduje
| Úloha | Obsah |
|---|---|
| Code style, analysis, docs, audit | Pint, Prettier, Larastan, `docs:check`, `composer audit`, `npm audit` (od závažnosti high) |
| Unit and feature tests | všetky testy, pokrytie min. 80 % |
| Browser tests | build a testy v prehliadači (Playwright) |

Ak audit zablokuje merge kvôli novej zraniteľnosti, treba aktualizovať dotknutý balík (`composer update <balík> -W`).

## Vypínač nasadenia
Premenná repozitára `DEPLOY_ENABLED` (GitHub → Settings → Secrets and variables → Actions → Variables). Nasadzuje sa iba
s hodnotou `true`. S inou hodnotou merge prebehne bez nasadenia.

## Tajomstvá
GitHub → Settings → Environments → **production** → Environment secrets. Prístup k nim má iba vetva `main`.

| Názov | Obsah |
|---|---|
| `SSH_HOST`, `SSH_PORT`, `SSH_USER` | server z WebAdminu |
| `SSH_PRIVATE_KEY` | samostatný kľúč iba na nasadenie, bez hesla (nie osobný kľúč) |
| `SSH_KNOWN_HOSTS` | odtlačok servera, výstup `ssh-keyscan` overený voči známemu odtlačku |
| `DB_HOST`, `DB_PORT` (predvolene 3306), `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | databáza z WebAdminu |
| `GOOGLE_CALENDAR_ID`, `GOOGLE_CALENDAR_KEY` (nepovinné) | zápis rezervácií do kalendára ([google-calendar.md](features/google-calendar.md)) |

Heslo k e-mailu netreba, posiela sa poštovým programom hostingu ([hosting-websupport.md](hosting-websupport.md)).
Heslá nesmú obsahovať apostrof (`'`). Zmena tajomstva sa prejaví pri ďalšom nasadení. Ostatné nastavenia produkcie sú
v [deploy/production.env](../deploy/production.env). `APP_KEY` vznikne na serveri pri prvej inštalácii a nikdy ho neopustí.
Rovnako vzniknú kľúče `VAPID_*` pre upozornenia v telefóne.
