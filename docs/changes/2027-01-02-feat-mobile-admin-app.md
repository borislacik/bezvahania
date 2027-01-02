# feat/mobile-admin-app – aplikácia do telefónu pre administráciu

## Požiadavka
„Vieš vyrobiť aplikáciu pre Android, ktorá bude fungovať ako admin sekcia stránky? Stačí nástenka a časť s rezerváciami.“
Inštalácia z webu, upozornenia na novú rezerváciu bez osobných údajov, trvalé prihlásenie s možnosťou odhlásiť telefón z počítača.
Doplnené: upozornenia aj na správy z webu.

## Riešenie
Druhý Filament panel na `/app` administrátorskej domény so štyrmi tlačidlami dole, inštalovateľný z Chrome, s upozorneniami cez
Web Push. Popis: [mobile-app.md](../features/mobile-app.md), rozhodnutie: [ADR 0010](../adr/0010-mobile-admin-pwa.md).

Zmeny v administrácii na počítači:
- Nastavenia → Kontakt a prevádzkovateľ: tlačidlo „Odhlásiť telefón“.
- Odhlásenie na počítači neodhlási ostatné zariadenia.
- Oprava: najbližšie workshopy v ten istý deň majú doobedie pred poobedím.
- Telefón v správe z webu je odkaz na volanie.

Príčina karantény z 31. 12. 2026: Websupport potvrdil, že išlo najpravdepodobnejšie o dočasné skúšobné skripty.

## Dotknuté časti
`app/Filament/Mobile`, `MobilePanelProvider`, `PushNotifications`, `NotifyPhonesAboutBooking`, `NotifyPhonesAboutMessage`, `SignOutOtherDevices`,
`scripts/deploy/remote.sh` (vytvorí kľúče), nový balík `minishlink/web-push`.

## Testy
`MobileAppTest`, `PushNotificationsTest`, test v prehliadači `Browser/MobileAppTest`. V prehliadači ručne overené prijatie
upozornenia a stránka bez pripojenia. Skutočné doručenie cez Google sa overí na telefóne po nasadení tlačidlom „Vyskúšať“.

## Nasadenie
Migrácia `push_subscriptions` (nová tabuľka). Kľúče vytvorí nasadenie samo, nič netreba nastavovať.

## Odkazy
[admin.md](../features/admin.md)
