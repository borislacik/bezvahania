# Rezervácie

## Ako to funguje pre zákazníka
1. Na stránke `/rezervacia` vidí kalendár všetkých mesiacov, v ktorých sa dá rezervovať (2 – 3 mesiace).
2. Vyberie **deň** (sivé dni sú obsadené, zablokované adminom alebo mimo okna rezervácií; deň s jedným voľným
   termínom ostáva voľný).
3. Vyberie **časť dňa**: doobeda od 9:00 alebo poobede od 15:00. Čas konca sa mení podľa vybraného workshopu.
4. Vyberie **typ workshopu** (predvolený je workshop označený v admine ako „Predvolený vo formulári“,
   alebo ten, z ktorého karty prišiel – `?workshop=<slug>`).
5. Vyplní kontakt, **adresu konania**, prípadne **fakturačné údaje** (iba ak sú iné – zaškrtávacie pole), počet osôb (krátke číselné pole 1 – 4, `Booking::MIN_PARTICIPANTS`/`MAX_PARTICIPANTS`; ponuka je pre 2 – 4, jednotlivec sa môže rezervovať tiež), poznámku a súhlas s obchodnými a storno podmienkami.
6. Rezervácia sa **potvrdí hneď** (bez schvaľovania adminom), zákazník dostane e-mail a vidí potvrdenie
   na podpísanej adrese `/rezervacia/<číslo>` (platnosť 7 dní).

Formulár funguje aj bez JavaScriptu (radio prvky). Alpine.js iba prepína mesiace, zakazuje obsadené časti dňa
a zobrazuje súhrn.

## Pravidlá dostupnosti (`App\Support\Availability`)
- Okno rezervácií: od **dnes + `booking_lead_days`** (nastavenie v admine, predvolene 2 dni) **najviac dva
  mesiace dopredu** (`Availability::MONTHS_AHEAD`; 27. 12. sa dá rezervovať do 26. 2.).
- Pravidlá s aktuálnymi dátumami ukáže ikonka „i“ pri kroku „Výber dňa“ (`lang/sk/booking.php`, `rules`).
- **Čas workshopu**: termín vždy obsadí celú časť dňa (štvorhodinové okno), ale zákazník vidí čas podľa dĺžky workshopu
  (`courses.duration_minutes`, admin: **Dĺžka v minútach**, najviac 240): KPR 9:00 – 11:00, taktická 9:00 – 12:00,
  prvá pomoc doma 9:00 – 13:00. Rovnaký čas je v súhrne, v e-mailoch, v udalosti `.ics` a v admine (`Booking::timeRange()`).
  Text trvania pre návštevníkov (`duration_label`) sa upravuje zvlášť.
- Admin blokuje celý deň alebo iba jeden termín (`blocked_days.slot` = `day`, `morning`, `afternoon`, jeden riadok
  na dátum a časť dňa). Zablokovaný termín je nedostupný; celý deň blokuje oba termíny.
- Časť dňa s aktívnou rezerváciou je obsadená. Zrušená rezervácia termín uvoľní.

## Ochrana pred dvojitou rezerváciou
Rezervácia má stĺpec `active_slot` (`RRRR-MM-DD:morning|afternoon`), ktorý je vyplnený, kým rezervácia
termín obsadzuje, a `NULL` po zrušení. Na stĺpci je **unikátny index**, takže ani dve súbežné požiadavky
nemôžu vytvoriť dve rezervácie na ten istý termín. Pozri [ADR 0005](../adr/0005-unique-slot-booking.md).

## Stavy (`App\Enums\BookingStatus`)
| Stav | Význam | Obsadzuje termín |
|---|---|---|
| `confirmed` | potvrdená | áno |
| `completed` | uskutočnená (admin po workshope) | áno |
| `no_show` | neuskutočnená (zákazník neprišiel) | áno |
| `cancelled` | zrušená (adminom, s dôvodom) | nie |

## E-maily (Markdown šablóny v `resources/views/mail`)
| E-mail | Komu | Kedy |
|---|---|---|
| `BookingConfirmedMail` | zákazník | nová rezervácia (web aj admin, ak je zapnuté „Poslať potvrdenie“) |
| `NewBookingAdminMail` | `notification_email` z nastavení | nová rezervácia z webu |
| `BookingCancelledMail` | zákazník | zrušenie rezervácie adminom |
| `BookingReminderMail` | zákazník | **iba ručne** z adminu, tlačidlo „Poslať pripomienku“ |
| `ContactMessageAdminMail` | `notification_email` | správa z kontaktného formulára |

Odosielateľ všetkých e-mailov je `MAIL_FROM_ADDRESS` = `rezervacie@bezvahania.sk` (iba automatické e-maily).
E-maily zákazníkom majú Reply-To na kontaktný e-mail (`contact_email`, `info@bezvahania.sk`), upozornenia
prevádzkovateľovi idú na `notification_email` (predvolene `info@bezvahania.sk`). Telefón a e-mail na webe sa
menia v admine (**Nastavenia → Kontakt a prevádzkovateľ**).

E-maily sa odošlú hneď po odoslaní formulára, zákazník na ne nečaká (`QUEUE_CONNECTION=deferred`). Ak sa e-mail nepodarí
odoslať, rezervácia ostane uložená, chyba sa zapíše do logu a e-mail sa sám nezopakuje. Žiadne e-maily sa neplánujú.

**Pripomienka** (`SendBookingReminder`) sa posiela v admine pri rezervácii, ktorá je potvrdená a ešte sa nezačala. Admin
hneď vidí, či sa odoslala. Čas poslednej pripomienky je v detaile rezervácie (`bookings.reminded_at`), dá sa poslať znova.

Lokálne ich zachytáva Mailpit (http://localhost:8025).

## Kontaktné formuláre
- Formulár v bloku „Máte otázku alebo špecifické požiadavky?“ (`components/site/contact-cta.blade.php`), na úvodnej
  stránke je to sekcia `#kontakt`, zobrazuje sa aj na detaile workshopu: meno, e-mail, telefón (nepovinne), správa.
- Karta pre firmy na úvodnej stránke (`#pre-firmy`) vedie na tento formulár a predvyplní osnovu dopytu. Firemný workshop
  sa online nerezervuje, dohodnutý deň treba zablokovať v admine.
- Kontaktné formuláre **nemajú zaškrtávacie pole súhlasu**, iba informačnú vetu o spracovaní osobných údajov
  (`components/site/privacy-notice.blade.php`). `consent_at` pri správe zaznamenáva čas odoslania s touto informáciou.
  Rezervačný formulár zaškrtávacie pole má (súhlas s obchodnými a storno podmienkami).
- Posiela na `contact.store` (`POST /kontakt`): správa sa uloží do admina (**Správy z webu**) a príde e-mailom na
  `notification_email` (predvolene `info@bezvahania.sk`) s Reply-To na odosielateľa.
- Po odoslaní (aj pri chybe) sa návštevník vráti na tú istú stránku k formuláru `#kontaktny-formular`
  (`App\Support\ContactRedirect`, iba v rámci vlastnej domény).

## Ochrana formulárov
- Rate limit: rezervácia 5 za minútu, kontakt 3 za minútu (na IP).
- Honeypot pole `website` (skryté, vyplnené = odmietnuté).
- Súhlas s podmienkami a spracovaním údajov (čas a verzia súhlasu sa ukladajú pri rezervácii).

## GDPR
- Rezervácie sa **anonymizujú 3 roky po termíne** (`app:anonymize-bookings`, denne cez scheduler).
- Správy z kontaktného formulára sa **mažú po 12 mesiacoch** (`model:prune`, denne).
- Osobné údaje sa nezapisujú do logov.

## Otvorené
- Zrušenie rezervácie zákazníkom (odkaz v e-maile, lehota) – upresní prevádzkovateľ.

## Zrušenie rezervácie
- Zákazník si rezerváciu na webe sám nezruší; zrušenie alebo presun oznámi e-mailom (storno podmienky vyžadujú
  preukázateľné oznámenie, rozhoduje deň doručenia). Rezerváciu potom zruší admin (akcia **Zrušiť rezerváciu**).
- Storno pravidlá (bez poplatku 7 a viac dní pred termínom, 3 – 6 dní 20 %, menej ako 72 hodín 40 %) sú na stránke
  `/storno-podmienky` a skrátene v potvrdzovacom e-maile, na potvrdzovacej stránke a v FAQ (vo formulári iba odkaz v súhlase).
  Pri zmene podmienok treba upraviť aj texty v `lang/sk/booking.php`, `lang/sk/mail.php` a otázku v `ContentSeeder`.

## Balík workshopov (`App\Support\BundlePricing`)
- Dva workshopy označené v admine ako **Súčasť balíka** (KPR a AED + Prvá pomoc doma a na cestách) stoja spolu **cenu balíka**
  (nastavenie `bundle_price`, predvolene 300 €, admin: Kontakt a prevádzkovateľ → Rezervácie). Balík funguje iba pri
  presne dvoch aktívnych kurzoch v balíku; taktická prvá pomoc v ňom nie je.
- Prvý workshop stojí štandardnú cenu, druhý rozdiel do ceny balíka (300 − 200 = 100 €). Nárok sa overí automaticky
  pri vytvorení rezervácie (`CreateBooking`, web aj admin): existuje nezrušená rezervácia (potvrdená alebo
  uskutočnená, nie „neuskutočnená“) druhého kurzu z balíka s **rovnakým e-mailom alebo telefónom** (telefón sa
  porovnáva podľa posledných 9 číslic). Na poradí ani čase medzi workshopmi nezáleží. Vo formulári nie je žiadne políčko.
- Každá rezervácia môže byť iba v jednom balíku a balíková cena platí iba pre workshop z dvojice, ktorý zákazník (rovnaký e-mail alebo telefón) ešte nemá rezervovaný ani absolvovaný – druhá rezervácia toho istého workshopu stojí štandardnú cenu. Väzba je v `bookings.bundle_booking_id` (zľavnená rezervácia →
  rezervácia, vďaka ktorej zľavu dostala); cena sa ukladá do `bookings.price`.
- Zrušenie (`CancelBooking`): budúce rezervácie, ktoré mali balíkovú cenu vďaka zrušenej rezervácii, sa spárujú s inou
  rezerváciou toho istého zákazníka, alebo sa vrátia na štandardnú cenu. Admin dostane v notifikácii zoznam
  prepočítaných rezervácií. Zákazníkovi sa o zmene ceny e-mail neposiela – dohodne sa individuálne.
- Admin: v detaile rezervácie riadok **Balík** s odkazom na druhú rezerváciu, v tabuľke pri cene „balíková cena“,
  v exporte CSV stĺpec Balík; **cenu rezervácie môže upraviť** (napr. balík pri inom e-maile, individuálna dohoda).
- Web: na kartách oboch workshopov malý čiarkovaný rámik (druhý workshop, spoločná cena, prečiarknutá súčtová cena, cena druhého workshopu), poznámka v detaile kurzov,
  poznámka pri cene vo formulári, ponuka druhého workshopu na potvrdzovacej stránke a v e-maile, otázka v FAQ,
  bod 4.3 obchodných podmienok, zmienka v ochrane osobných údajov (bod 3.1). Storno poplatok sa počíta zo skutočnej ceny.
- Pri zmene cien treba upraviť aj texty s pevnými sumami: otázku v FAQ (`ContentSeeder`, admin) a bod 4.3 obchodných podmienok.
- Balíková cena vo formulári ešte pred odoslaním: po vyplnení e-mailu alebo telefónu (udalosť `change`) sa formulár
  opýta `POST /rezervacia/cena` (`booking.price`, `BundlePricing::discountsFor()`), ceny pri workshopoch aj v súhrne sa
  zmenia na balíkové a pribudne „balíková cena“. Odpoveď obsahuje iba ceny (žiadne údaje o rezervácii), neplatný
  e-mail či telefón sa ignoruje, limit 10 dopytov za minútu na IP (`booking-price`). Cena sa pri uložení rezervácie
  vždy počíta znova (`CreateBooking`).

## Mobil a kalendár
- **Pevné tlačidlo „Rezervovať termín“** (`components/site/mobile-booking-bar.blade.php`): na mobile a tablete sa na
  všetkých stránkach okrem rezervácie zobrazí dole po prescrolovaní 500 px; na detaile workshopu vedie na rezerváciu s
  predvybraným workshopom.
- **Ukazovateľ postupu v rezervácii** (mobil a tablet): pevný pruh dole s vybraným workshopom, dátumom a časťou dňa,
  cenou (aj balíkovou) a tlačidlom „Pokračovať“, ktoré posunie na prvý nevyplnený krok (workshop → deň → časť dňa →
  kontakt). Skryje sa, keď je na obrazovke tlačidlo „Záväzne rezervovať“.
- **Pridať do kalendára** (`App\Support\BookingCalendar`): potvrdzovací e-mail má v prílohe udalosť `.ics` (čas v UTC,
  miesto = adresa konania, v popise číslo rezervácie, počet účastníkov a kontakt na lektora) a potvrdzovacia stránka
  tlačidlo na jej stiahnutie (`booking.calendar`, podpísaný odkaz platný 7 dní). Odkazy na Google Kalendár zámerne nie sú –
  adresa by bola v URL. Pripomienku posiela prevádzkovateľ ručne z adminu.
