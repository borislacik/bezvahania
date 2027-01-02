# Mobilná administrácia (aplikácia do telefónu)

Zjednodušená administrácia pre telefón na `https://admin.bezvahania.sk/app`. Inštaluje sa z Chrome, netreba Google Play.
Pracuje s tými istými údajmi ako administrácia na počítači, ktorá ostáva úplná. Potrebuje internet.
Rozhodnutie: [ADR 0010](../adr/0010-mobile-admin-pwa.md).

## Čo obsahuje
| Tlačidlo dole | Čo sa tu robí |
|---|---|
| **Nástenka** | najbližšie workshopy, počty, zapnutie upozornení |
| **Rezervácie** | zoznam, detail s tlačidlami *Zavolať* a *Navigovať* (Google Mapy), pod *Viac* pripomienka, zrušenie, úprava; nová rezervácia |
| **Dostupnosť** | kalendár; ťuknite na deň a zablokujte doobedie, poobedie alebo celý deň |
| **Správy** | správy z webu, označenie ako vybavené |

## Inštalácia (Android, Chrome)
1. Otvorte `https://admin.bezvahania.sk/app` a prihláste sa (e-mail, heslo, kód z overovacej aplikácie).
2. Ťuknite na *Nainštalovať*, alebo ponuka ⋮ → *Pridať na plochu* / *Inštalovať aplikáciu*.
3. Otvorte aplikáciu z plochy, ťuknite na *Zapnúť upozornenia* a povoľte ich. Tlačidlom *Vyskúšať* si pošlete skúšobné.

## Prihlásenie
- Telefón ostáva prihlásený natrvalo. Cookie „zapamätať si ma“ platí 400 dní a pri používaní sa obnovuje (`KeepPhoneSignedIn`).
- Odhlásenie telefónu z počítača: **Nastavenia → Kontakt a prevádzkovateľ → Odhlásiť telefón** (`SignOutOtherDevices`). Odhlási
  všetky ostatné zariadenia a vypne upozornenia. Použite pri strate telefónu. Zmena hesla odhlási telefón tiež.
- Bežné odhlásenie na počítači telefón neodhlási (`App\Http\Controllers\Admin\LogoutController`).

## Upozornenia
- Prídu pri novej rezervácii **z webu**. Text má iba dátum, čas a workshop, nikdy údaje zákazníka. Ťuknutie otvorí rezerváciu.
- Prídu aj pri novej správe z kontaktného formulára (`NotifyPhonesAboutMessage`), bez mena a textu. Ťuknutie otvorí správy.
- `NotifyPhonesAboutBooking` beží po odoslaní odpovede návštevníkovi. Chyba rezerváciu neovplyvní, e-mail príde tak či tak.
- Doručuje ich služba prehliadača (pri Chrome Google), obsah je šifrovaný. Nedoručené po 24 hodinách zanikne.
- Telefóny sú v tabuľke `push_subscriptions`; neplatné sa mažú samy.
- Kľúče `VAPID_PUBLIC_KEY` a `VAPID_PRIVATE_KEY` vytvorí prvé nasadenie na serveri (`scripts/deploy/remote.sh`) a ďalšie ich
  zachová. Pri ich zmene treba upozornenia na telefóne zapnúť znova. Prázdne = vypnuté.

## Implementácia
- Druhý Filament panel `mobile` (`MobilePanelProvider`), zdieľa resources a akcie s hlavným. Odlišnosti sú v `app/Filament/Mobile`.
  Panel iba skrýva časti, nie je to bezpečnostná hranica.
- `resources/js/mobile-app.js` (inštalácia, upozornenia, obnovenie po návrate), `resources/js/mobile-service-worker.js` (`/app/sw`).
  Do telefónu sa ukladá iba stránka „Bez pripojenia“, žiadne údaje.
- Ikony: `scripts/make-app-icons.mjs`. Sú PNG, lebo Android ich pre ikony aplikácie vyžaduje.
