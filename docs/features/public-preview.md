# Dočasný verejný náhľad lokálneho webu (Cloudflare Tunnel)

Keď si má lokálnu verziu pozrieť niekto zvonka (pred nasadením), dá sa dočasne sprístupniť cez
**Cloudflare quick tunnel**. Beží ako Docker kontajner, do Windows sa nič neinštaluje.

## Čo treba vedieť
- Adresa je náhodná (`https://….trycloudflare.com`) a platí, kým beží kontajner a počítač. Kto má odkaz, web uvidí.
- Verejný je iba web. Admin beží na inej adrese (`ADMIN_DOMAIN`), cez tunel sa nedá otvoriť.
- Rezervácie a správy sa ukladajú do lokálnej databázy, e-maily skončia v Mailpite (neodídu).
- Prevádzka ide cez službu Cloudflare.

## Spustenie
1. Spustiť tunel (sieť `bezvahania_default`, služba `web`):
   ```powershell
   docker run -d --name bezvahania-tunnel --network bezvahania_default cloudflare/cloudflared:latest tunnel --no-autoupdate --url http://web:80
   docker logs bezvahania-tunnel
   ```
   V logu je adresa `https://….trycloudflare.com`.
2. V `.env` dočasne nastaviť (pôvodné hodnoty si poznačiť):
   ```
   APP_URL=https://….trycloudflare.com
   APP_DOMAIN=….trycloudflare.com
   TRUSTED_PROXIES=*
   ```
   `TRUSTED_PROXIES=*` je potrebné, aby Laravel z hlavičky `X-Forwarded-Proto` vedel, že web beží cez HTTPS,
   a generoval odkazy a štýly s `https://` (inak ich prehliadač zablokuje).
3. `docker compose exec app php artisan config:clear` a `docker compose restart queue`.

## Ukončenie
1. `docker rm -f bezvahania-tunnel`
2. V `.env` vrátiť `APP_URL=http://bezvahania.localhost`, `APP_DOMAIN=bezvahania.localhost`, `TRUSTED_PROXIES=`.
3. `docker compose exec app php artisan config:clear` a `docker compose restart queue`.
