# Google Kalendár

Web zapíše každú rezerváciu ako blok do kalendára prevádzkovateľa, aby si na ten čas nenaplánoval niečo iné.

## Čo sa posiela
Iba **názov workshopu a čas** („Workshop: Prvá pomoc doma“, 9:00 – 13:00). Meno, telefón, e-mail, adresa, poznámka ani číslo
rezervácie sa do Google **nesmú posielať** (rozhodnutie z 31. 12. 2026), inak treba doplniť text o ochrane osobných údajov.
Stráži to test v `tests/Feature/GoogleCalendarTest.php`.

## Ako to funguje
- Nová rezervácia (web aj admin) vytvorí udalosť, zrušenie ju odstráni. Deje sa to hneď po odpovedi (`UpdateGoogleCalendar`),
  zákazník nečaká a chyba Google rezerváciu neovplyvní.
- `bookings.calendar_synced_at` hovorí, či je rezervácia v kalendári. Ak nesedí, admin vidí v zozname „Nesedí s Google
  Kalendárom“ a v rezervácii tlačidlo na zopakovanie. Samo sa to neopakuje.
- Prenos je iba z webu do kalendára. Udalosti v Google termín na webe neblokujú, na to je Dostupnosť termínov.
- Bez nastavených tajomstiev je funkcia vypnutá a v admine ju nevidno.
- Prihlásenie servisným účtom rieši `App\Support\GoogleCalendar` bez ďalšieho balíka.

## Nastavenie (raz)
1. [Google Cloud](https://console.cloud.google.com): nový projekt, zapnúť **Google Calendar API**.
2. IAM & Admin → Service Accounts: vytvoriť účet bez rolí, potom Keys → Add key → JSON.
3. [Google Kalendár](https://calendar.google.com): nový kalendár „Workshopy“, zdieľať ho s e-mailom servisného účtu s právom
   „Vykonávať zmeny v udalostiach“, skopírovať **ID kalendára**.
4. GitHub, prostredie **production**: tajomstvá `GOOGLE_CALENDAR_ID` a `GOOGLE_CALENDAR_KEY` (celý obsah JSON súboru).
5. Nasadiť a na serveri spustiť `php8.6 artisan app:sync-calendar`. Overí prístup a doplní skoršie rezervácie.

JSON kľúč nepatrí do repozitára. Po vložení do GitHubu ho z počítača zmazať. Pri úniku ho v Google Cloud zrušiť a vytvoriť nový.
