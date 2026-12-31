# Hosting Websupport

> Stav: overené 31. 12. 2026 na reálnom hostingu. Repozitár je verejný, prístupové údaje tu **nie sú**: sú v `~/.ssh/config`
> vývojára (alias `bezvahania-prod`) a v tajomstvách GitHubu ([ci-cd.md](ci-cd.md)).

| Čo | Výsledok |
|---|---|
| SSH | trvalý prístup, prihlásenie kľúčom |
| PHP | web aj `admin.` 8.6.1 (FPM), v SSH `/usr/bin/php8.6`; nechýba žiadne potrebné rozšírenie, GD má WebP |
| Limity | pamäť 512 MB, nahrávanie 256 MB |
| Cesty | cez web rovnaké ako v SSH, preto je `config:cache` bezpečný |
| Koreň domény ako symlink | funguje pre `web` aj `sub/admin`; po prepnutí PHP až 2 minúty obsluhuje starú cestu |
| HTTPS | platné pre `bezvahania.sk`, `www.` aj `admin.`; PHP dostáva `HTTPS=on` a skutočnú IP návštevníka (`TRUSTED_PROXIES` ostáva prázdne) |
| Cron | `crontab` v SSH funguje, spúšťa sa každú minútu |
| Nástroje | `tar`, `gzip`, `mysql`, `mysqldump`, `flock` |
| Odosielanie e-mailov | PHP webu má poštový program `/usr/apachebin/sendmail` (nullmailer) bez hesla; doručenie overené skutočnou rezerváciou 31. 12. 2026. **V SSH a crone neexistuje**, preto e-maily posiela web, nie cron |
| SMTP | `smtp.websupport.sk` porty 465 a 587 sú dostupné, ale iba s prihlásením do schránky (nepoužíva sa) |
| DNS pošty | SPF aj DMARC (`p=quarantine`) existujú; DKIM treba overiť vo WebAdmine |

## Treba urobiť vo WebAdmine
1. Vytvoriť databázu MariaDB a používateľa (názov, host a heslo patria do tajomstiev GitHubu).
2. Overiť, že je zapnutý DKIM pre `bezvahania.sk`.
3. Starú databázu WordPressu zmazať, ak ju už netreba (rozhodnutie prevádzkovateľa).
