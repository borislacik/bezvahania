# feat/website-and-admin – celý web a administrácia lokálne

## Požiadavka
„Fáza 2 nemá obsahovať overenie hostingu a deploy skript, to budeme robiť až keď budem spokojný s lokálnou
verziou. Teraz chcem, aby si vyvinul celý web aj s adminom a lokálne ho spustil na Dockeri. Na dizajn použi Stitch.“
Doplnené počas práce: SEO plne pripravené a editovateľné v admine (vrátane obrázka, nadpisu a popisu), všetky
obrázky vo WebP s automatickou konverziou nahraných obrázkov, Google Analytics `G-Z690RSSEM0`.

## Riešenie
- **Dizajn**: Stitch projekt „Mobile First Aid Workshops“ (cez Stitch MCP) – farby, typografia, sekcie, obrázky
  (konvertované na WebP). Texty z návrhu sú upravené podľa [decisions.md](../decisions.md) (1 – 4 osoby,
  Bratislava + 60 km, časti dňa 9 – 13 / 15 – 19, okamžité potvrdenie, osvedčenie bez akreditácie).
- **Rezervácie**: celý termín, mesačný kalendár, unikátny `active_slot` ([ADR 0005](../adr/0005-unique-slot-booking.md)),
  logika v `App\Actions\Bookings`, dostupnosť v `App\Support\Availability`.
- **Admin**: Filament 5 na `ADMIN_DOMAIN`, MFA (TOTP), vlastné stránky Dostupnosť a Nastavenia, widgety.
- **Obsah a SEO** editovateľné v admine, preložiteľné cez `spatie/laravel-translatable`
  ([ADR 0006](../adr/0006-translatable-content-and-webp.md)).
- **Bez tretích strán**: písma a ikony (SVG) z vlastnej domény, GA až po súhlase.

### Nové balíky (zdôvodnenie)
| Balík | Účel | Licencia | Poznámka |
|---|---|---|---|
| `filament/filament` 5.12 | administrácia | MIT | v zadaní |
| `spatie/laravel-translatable` 6.15 | preložiteľný obsah | MIT | v zadaní (predvolená odpoveď 17) |
| `alpinejs`, `@alpinejs/collapse` 3.17 | kalendár, menu, FAQ, cookie lišta | MIT | Alpine je v zadaní |

### Oprava počas kontroly (24. 11. 2026)
Používateľ nahlásil, že ho admin po chvíli odhlási. Príčina: v `AdminPanelProvider` bol celý zoznam middleware
označený `isPersistent: true`, takže Livewire pri každej požiadavke na pozadí (obnovovanie widgetu štatistík každých
5 s) spustil `EncryptCookies` a `StartSession` druhýkrát. Dešifrovanie už dešifrovaného cookie zlyhalo, vznikla
nová neuložená session a ďalšia požiadavka skončila presmerovaním na prihlásenie. Persistentný je teraz iba
`AddNoIndexHeader`; regresný test v `DomainSeparationTest`. Predchádzajúce obídenie (widgety bez lazy načítania)
bolo odstránené. Chyba by sa prejavila aj na produkcii.

### Kontaktné údaje (24. 11. 2026)
Požiadavka: „Všade kde uvádzaš telefónne číslo použi +421 915 918 386, všade kde uvádzaš kontaktný e-mail použi
info@bezvahania.sk. E-mail rezervacie@bezvahania.sk sa bude používať len na automatické rozposielanie e-mailov
v rezervačnom systéme.“ Zmenené predvolené nastavenia (`Setting::DEFAULTS`), Reply-To v e-mailoch zákazníkom,
poznámka o odosielateľovi v admine, placeholder telefónu vo formulári (`+421 9xx xxx xxx`). Testy overujú, že
`rezervacie@` sa na webe nezobrazuje.

### Kontaktný formulár v kontaktnom bloku (24. 11. 2026)
Požiadavka: „Ľavú polovicu nechaj ako je. Pravú polovicu vymeň celú za kontaktný formulár, kde bude môcť užívateľ
napísať správu, ktorá mi príde do správ v admine a zároveň na info@bezvahania.sk. Polia budú meno, e-mail a správa.“
Riešenie: pravá časť `contact-cta` je formulár s rovnakou logikou ako stránka Kontakt (`SendContactMessage`),
navyše súhlas so spracovaním údajov (GDPR) a honeypot. Návrat na pôvodnú stránku k formuláru (`ContactRedirect`),
po načítaní sa stránka posunie k formuláru s chybou alebo potvrdením. Komponent `site.field` dostal `idPrefix` a `rows`.

Úprava podľa návrhov (24. 11. 2026): „pridaj nepovinné pole telefón a namiesto zaškrtávacieho poľa daj iba
informačnú vetu; automatické potvrdenie odosielateľovi nie je potrebné.“ Platí pre oba kontaktné formuláre
(blok aj stránka Kontakt), rezervácia si zaškrtávacie pole ponecháva.

Text v ľavej časti bloku: „malej firme“ zmenené na „firemnému tímu“ (`lang/sk/site.php`, 24. 11. 2026).

Pätička: odstránený blok „Užitočné odkazy“, odkazy sú v hlavnom menu (24. 11. 2026).

### Web ako jedna stránka (24. 11. 2026)
Požiadavka: „Odkazy z menu nebudú presmerovávať na samostatné stránky, ale skrolovať na príslušnú sekciu na hlavnej
stránke. Z rezervácie budú odkazy menu odkazovať na príslušnú sekciu na hlavnej stránke.“ Doplnené: ponechať detaily
workshopov a právne stránky. Riešenie a dôsledky: [ADR 0007](../adr/0007-one-page-website.md). Zmazané šablóny
`pages/about`, `pages/faq`, `pages/contact`, `pages/workshops/index`; nové `App\Support\HomeSections`;
`ContactController` má iba `store`. Testy: menu odkazy zo všetkých stránok, sekcie na úvode, 301 presmerovania,
browser test skrolovania z rezervácie.

Text „Prečo malé skupiny“ zo zrušenej stránky O lektorovi zapracovaný do 3. piliera („Komfort vášho domova“), texty sa ešte budú upravovať.

### Skupina 2 – 4 osoby (24. 11. 2026)
Požiadavka: „Miesta, kde sa hovorí o počte účastníkov 1 – 4 osoby, zmeň na 2 – 4 osoby.“ Zmenené texty
(`lang/sk/site.php`, FAQ a SEO úvodu v seederi), aj samotné pravidlo: `Booking::MIN_PARTICIPANTS = 2`, validácia
rezervácie, výber vo formulári (2, 3, 4) a v admine, factory. Lokálna databáza: upravená odpoveď vo FAQ a SEO popis úvodu.

Hero obrázok (24. 11. 2026): odstránený popis na spodku obrázka, ktorý prekrýval baner „Aktuálne odporúčania ERC“; baner ostal, štítok „Živý nácvik“ je v ľavom hornom rohu, bez tmavého prechodu.

Štítok „Živý nácvik“ (24. 11. 2026): podľa výberu používateľa z troch variantov je matné biele sklo s pulzujúcou červenou bodkou (pri `prefers-reduced-motion` bez pulzu). Červená je vyhradená pre výzvy na rezerváciu.

Slogan v logu (hlavička aj pätička): „Prvá pomoc, ktorú zvládneš“ (`site.brand_tagline`, 24. 11. 2026).

### Dočasné logo a favicon (24. 11. 2026)
Požiadavka: „Použi tento obrázok ako nové logo, bude dočasné. Všetko čo je čierne sprav priehľadné. Následne ho použi
aj ako nový favicon.“ Skript `scripts/make-logo.php` (GD), výstupy pozri `docs/features/seo-and-images.md`.
Logo nahradilo červený štvorec s ikonou (`components/site/logo`), favicon aj v admine (`->favicon()`), odstránený
`public/favicon.svg`.

Logo zväčšené zo 44 na 60 px podľa screenshotu používateľa (24. 11. 2026).

Hero sekcia (24. 11. 2026): odstránené tlačidlo „Ako prebieha workshop“, nový úvodný text podľa používateľa.

EKG krivka (24. 11. 2026): pri „Pripravenosť zachraňuje“ nahradila blikajúcu bodku (dve blikajúce bodky pri sebe boli priveľa). SVG s dvoma tepmi po stranách textu, impulz cez `stroke-dashoffset` (`.ecg-line` v `resources/css/app.css`), pri `prefers-reduced-motion` statická.

EKG krivka podľa predlohy od používateľa (24. 11. 2026): obkreslená iba čierna čiara (P vlna, PQ úsek, QRS, ST úsek, T vlna), dva tepy po stranách textu, jeden prebiehajúci impulz.

Text v pruhu „Kritický čas“: „…až o niekoľko minút neskôr…“ (25. 11. 2026).

Nadpis pruhu ostáva „Kritický čas: prvé 3 až 5 minút“ (krátko zmenené na „minúty“ a vrátené, 25. 11. 2026).

### Piliere so spomaleným skrolovaním (24. 11. 2026)
Sekcia „Ako prebieha workshop priamo u vás?“ je zrušená, jej obsah zhŕňa nová prvá častá otázka „Ako prebieha
workshop?“ (`ContentSeeder`). Piliere sa už nepodobajú na karty workshopov: komponent
`components/site/pillars-scrolly.blade.php` (Alpine.js, bez nového balíka).

- Desktop (od 1024 px): sekcia pilierov spolu so začiatkom sekcie Workshopy sa „prilepí“ pod hlavičku a posúva sa
  asi tretinovou rýchlosťou, kým skrolovanie neprejde všetky tri piliere. Piliere sa postupne zvýraznia a ostanú
  zvýraznené; v tmavom paneli pribudne nad každou časťou čiary ikona piliera.
- Mobil: bez spomalenia, piliere sa plynulo objavia pri príchode na obrazovku.
- Bez JavaScriptu alebo s obmedzením pohybu (`prefers-reduced-motion`): všetko statické a viditeľné.
- Odkaz „Workshopy“ v menu: počas spomalenia by prehliadač vypočítal zlú pozíciu kotvy, preto komponent skroluje
  na miesto, kde sekcia skončí po spomalení (kliknutie aj príchod z inej stránky s `#workshopy`).
- Začiatok efektu je skôr: sekcia sa „prilepí“, keď je jej vrch v 30 % výšky obrazovky (predtým hneď pod hlavičkou,
  asi 10 %). Hodnotu si používateľ vyskúšal cez dočasné nastavenie v admine (25 %, potom upravené na 30 %); je zapísaná v komponente
  a nastavenie z admina je odstránené.
- Tmavý pruh „Kritický čas“ nad piliermi je súčasťou spomaleného bloku (slot `before`), takže pri začiatku
  spomalenia „neodskočí“ hore, ale pomaly zájde pod hlavičku rovnakou rýchlosťou ako piliere.
- Piliere bez označenia „Pilier 01 – 03“ (kľúč `site.home.pillar_label` odstránený), iba nadpis a text.
- Nové ikony podľa výberu používateľa: 1. pilier `workspace_premium` (medaila, predtým plameň; krátko štít s fajkou),
  2. pilier `touch_app` (dotyk ruky, predtým ruka); 3. pilier ostáva `cottage`.
- Na začiatku nie je zvýraznený žiadny pilier; prvý sa zvýrazní, keď je vrch pilierov v 50 % výšky obrazovky
  (ešte pred spomalením, ktoré začína pri 30 %), ďalšie v rovnakých krokoch a posledný ostane zvýraznený ešte asi tretinu úseku. Bez JavaScriptu sú ikony v paneli viditeľné.

### Lektor a hero bez čísel (24. 11. 2026)
- Lektor: meno **Boris Lacík** (seeder aj lokálna DB, aj v referencii „Boris prišiel…“), popis „Profesionálny hasič
  a zdravotnícky záchranár“, odznak „9+ rokov zásahov“.
- Dočasná fotka lektora od používateľa: WebP 1024 × 1024 v `resources/images/instructor.webp` (seeder ju skopíruje do
  `storage/app/public/team/`). Finálnu fotku od fotografa stačí nahrať v admine (Lektori), netreba meniť kód.
- Hero: odstránené tri číselné údaje (12+ rokov, 90 % nácvik, 2 – 4 účastníci, kľúč `site.home.kpis`). Prázdne miesto
  po nich bolo príliš veľké, preto je na desktope vrch hlavného nadpisu zarovnaný s vrchom obrázka (`lg:items-start`,
  obrázok `lg:mt-7`) a sekcia je nižšia.

### Viac fotiek lektora (25. 11. 2026)
- Sekcia O lektorovi: hlavná fotka a ďalšie fotky sa striedajú každých 5 s (prelínanie), pauza pri prejdení myšou
  alebo fokuse, pri obmedzení pohybu sa samé nemenia. Bodky vľavo dole na fotke (matné sklo) ich prepínajú ručne.
  Pri jednej fotke sa bodky nezobrazia.
- Model `TeamMember`: nové pole `gallery` (JSON zoznam ciest, migrácia `2026_11_25_114106_add_gallery_to_team_members_table`),
  `photoUrls()` = hlavná fotka + galéria. Admin → Lektori: „Ďalšie fotky“ (viac súborov, poradie potiahnutím,
  max. 10, konverzia na WebP ako pri ostatných obrázkoch).
- Fotky od používateľa orezané na štvorec 1024 × 1024 / 921 × 921 tak, aby lektor ostal v zábere:
  `resources/images/instructor-2.webp` (nácvik KPR so skupinou, tváre účastníkov zakryté už na zdrojovej fotke),
  `resources/images/instructor-field.webp` (lektor v záchrannej službe; nahradila pôvodnú `instructor-3.webp` vo vyššej
  kvalite, nový názov kvôli cache prehliadačov). Poradie: súčasná fotka, nácvik, záchranná služba. Seeder aj lokálna DB.
- Prepínač (bodky) a odznak „Aktívna služba · 9+ rokov zásahov“ sú z matného bieleho skla (biela 55 %, rozmazanie);
  text odznaku tmavomodrý (`text-inverse-surface`), štítok „Aktívna služba“ červený – predtým tmavomodrý odznak.

### Blokovanie doobedného alebo poobedného termínu (25. 11. 2026)
- Admin → Dostupnosť termínov: každý deň má dva termíny (9 – 13, 15 – 19), kliknutím sa termín zablokuje alebo
  uvoľní. Tlačidlo **Celý deň** blokuje / uvoľní oba naraz. Uvoľnenie jedného termínu v celom zablokovanom dni
  nechá druhý termín zablokovaný; zablokovanie oboch termínov postupne sa zlúči na celý deň (zvýrazní sa aj
  „Celý deň“, v DB jeden riadok `day`). Rezervovaný termín sa nedá zablokovať (zobrazí sa s menom zákazníka), deň
  s rezerváciou sa nedá zablokovať celý, minulé dni sa nemenia.
- Nová migrácia `2026_11_25_105940_add_slot_to_blocked_days_table`: stĺpec `slot` (`day` | `morning` |
  `afternoon`, predvolene `day`), unikátny index `date` nahradený `(date, slot)`. Existujúce blokovania ostávajú
  ako celé dni. Pôvodná migrácia sa nemenila.
- `App\Support\Availability` berie do úvahy blokovanie celého dňa aj termínu; verejný kalendár tak ponúkne iba voľný
  termín.
- Testy: blokovanie / uvoľnenie termínu, prechod medzi termínom a celým dňom, termín s rezerváciou, neplatný
  termín a minulý deň (Livewire), stav termínu v `AvailabilityTest`.

### Fakturačné údaje v rezervácii (25. 11. 2026)
- Pod adresou konania pribudlo zaškrtávacie pole **Fakturačné údaje sú iné ako adresa konania**; po zaškrtnutí sa
  zobrazí textové pole **Fakturačné údaje** (meno alebo firma, adresa, prípadne IČO a DIČ, max. 500 znakov).
  Zaškrtnuté a prázdne pole je chyba; bez zaškrtnutia sa text ignoruje.
- Nová migrácia `2026_11_25_220802_add_billing_address_to_bookings_table` (stĺpec `bookings.billing_address`, text,
  nepovinný). Pôvodná migrácia sa nemenila.
- Fakturačné údaje sú v potvrdení na webe, v e-maile zákazníkovi aj prevádzkovateľovi, v detaile a úprave rezervácie
  v admine (prázdne = „Rovnaké ako adresa konania“), pri telefonickej rezervácii a v exporte CSV.
- GDPR: anonymizácia po 3 rokoch maže aj fakturačné údaje.
- Testy: uloženie a orezanie textu, ignorovanie bez zaškrtnutia, povinnosť po zaškrtnutí, potvrdzovacia stránka,
  e-maily, admin (vytvorenie, úprava), anonymizácia, browser test celej rezervácie so zaškrtnutím.

### Storno podmienky (25. 11. 2026)
- Nová právna stránka **Storno podmienky** (`/storno-podmienky`, route `legal.cancellation`, kľúč stránky
  `cancellation`), v pätičke medzi Obchodnými podmienkami a Ochranou osobných údajov, v sitemape a v admine
  (Stránky a SEO, s editorom obsahu).
- Text storno podmienok dodal používateľ (25. 11. 2026) – pozri „Text storno podmienok“ nižšie.

### Text storno podmienok (25. 11. 2026)
- Text od používateľa je v `database/seeders/content/cancellation.html`; `ContentSeeder` ho vloží do stránky
  `cancellation`, iba ak je obsah prázdny (neskoršie úpravy v admine sa neprepíšu). Lokálna DB doplnená rovnakým textom.
- Skrátené pravidlá (zrušenie 7 a viac dní pred termínom bez poplatku, 3 – 6 dní 20 %, menej ako 72 hodín 40 %,
  oznámenie e-mailom, rozhoduje deň doručenia, možnosť presunu) sú:
  - v potvrdzovacom e-maile zákazníkovi (namiesto „zavolajte alebo napíšte“ – podmienky vyžadujú preukázateľné
    oznámenie, telefón ostáva na otázky) s odkazom na stránku,
  - na potvrdzovacej stránke rezervácie s odkazom na e-mail a stránku,
  - v novej otázke v častých otázkach „Môžem termín zrušiť alebo presunúť?“ (7. v poradí, osvedčenie je teraz 8.).
- Súhlas vo formulári zahŕňa aj storno podmienky (odkaz); `CreateBooking::CONSENT_VERSION` = `2026-11-25`.
- Testy: obsah stránky a jeho zachovanie pri ďalšom seedovaní, otázka v FAQ, odkazy vo formulári, potvrdení a e-maile.
- Riadok o bezplatnom zrušení pod tlačidlom rezervácie na pokyn používateľa odstránený (ostáva iba informácia o platbe; storno podmienky sú v súhlase).
- V bode 1.1 na pokyn používateľa „navrhujú sa tieto podmienky“ → „platia tieto podmienky“.

### Text ochrany osobných údajov a cookies (25. 11. 2026)
- Text od používateľa (účinnosť od 1. 1. 2027) je v `database/seeders/content/privacy.html`; nahrádza dočasný text
  „Text sa pripravuje“ a skrátenú časť o cookies. `ContentSeeder` vkladá právne texty (storno, ochrana údajov)
  zo súborov jednotne, iba do prázdnej stránky. Lokálna DB prepísaná novým textom (predtým dočasný text zo seedera).
- Úpravy pri prepise: e-mail a webové adresy (Google, ÚOOÚ) sú odkazy, opravený preklep „miesta konania workshopu“,
  dvojitá medzera v adrese úradu.
- Na pokyn používateľa doplnené: v 2.1 počet účastníkov a poznámka k rezervácii, v 2.2 obsah správy, v bode 6 konkrétne
  lehoty webu (anonymizácia rezervácií 3 roky po termíne, mazanie správ po 12 mesiacoch); adresa „841 03 Bratislava“
  (aj v pätičke – `Setting::DEFAULTS` a lokálna DB).
- Test: obsah stránky (prevádzkovateľ, cookies, odkaz na dozorný orgán, bez dočasného textu).

### Text obchodných podmienok (25. 11. 2026)
- Text od používateľa (účinnosť od 1. 1. 2027) je v `database/seeders/content/terms.html`; `ContentSeeder` ho vkladá
  rovnako ako storno podmienky a ochranu údajov (iba do prázdnej stránky). Lokálna DB doplnená.
- Článok 7 (zmena termínu a zrušenie) skrátený na pokyn používateľa: oznámenie písomne / e-mailom, presun po dohode,
  storno poplatky a zrušenie zo strany poskytovateľa odkazujú na Storno podmienky. Článok 8 (zákonné odstúpenie
  spotrebiteľa) ostáva celý – storno podmienky ho opisujú iba všeobecne.
- Úpravy pri prepise: e-mail, telefón (v tvare `+421 915 918 386` ako na webe), web, SOI a odkazy na storno podmienky
  a ochranu údajov sú odkazy; úvodzovky v názve dokumentu v 12.2.
- Bod 8.6 na pokyn používateľa bez vety o vzorovom formulári (formulár sa nezverejní).
- Test: obsah stránky a odkazy na storno podmienky a ochranu údajov; uloženie všetkých troch právnych textov v admine
  (editor zachová nadpisy, zoznamy, odkazy a zalomenia riadkov).

### Balík workshopov (28. 11. 2026)
Požiadavka: „ak si zákazník objedná kurz KPR spolu s kurzom civilnej prvej pomoci, spoločná cena bude 300 eur … nemusí si
ich objednať naraz“. Rozhodnutia používateľa: platí aj opačne, bez časového limitu, ten istý kontakt (e-mail alebo
telefón), bez políčka vo formulári (automatická kontrola + ručná úprava v admine), pri zrušení prvého workshopu sa
druhý vráti na 200 €, storno poplatok zo skutočnej ceny, taktická prvá pomoc mimo balíka.

Riešenie: `App\Support\BundlePricing` (výber dvoch kurzov `courses.is_bundled`, cena `bundle_price` v nastaveniach,
hľadanie partnerskej rezervácie), väzba `bookings.bundle_booking_id`, prepočet v `CancelBooking`. Zvažované a
zamietnuté: zľavový kód (zákazník by ho musel mať a zadať) a políčko vo formulári (používateľ nechcel). Verzia
súhlasu `2026-11-28` (zmena obchodných podmienok a ochrany údajov). Podrobnosti v
[features/booking.md](../features/booking.md).
README: bez zmeny – žiadne nové príkazy ani `.env` premenné.

29. 11. 2026: samostatný box balíka pod workshopmi na úvode používateľ zrušil. Balík sa namiesto neho ukazuje priamo
na kartách oboch workshopov: štítok „V balíku −100 €“ na obrázku a čiarkovaný rámik „Kombinujte a ušetrite“ so
spoločnou cenou, prečiarknutou súčtovou cenou, úsporou a cenou druhého workshopu (`BundlePricing::regularPrice()`,
`saving()`). V ten istý deň na želanie používateľa zjednodušené: bez štítku na fotke, bez nadpisu „Kombinujte a
ušetrite“, slova „namiesto“ a odznaku úspory; rámik je menší (text, cena 300 € s prečiarknutými 400 € a cena druhého
workshopu). `saving()` sa odstránilo.

Ďalšia úprava v ten istý deň: workshop „Civilná prvá pomoc doma a na cestách“ premenovaný na „Prvá pomoc doma a na
cestách“ (seeder, FAQ, bod 4.3 obchodných podmienok, lokálna DB; adresa `/workshopy/prva-pomoc-doma-a-na-cestach` sa
nemení). Na kartách workshopov už údaje nemajú `mt-auto` – sú hneď pod popisom a na spodok karty sa zarovnáva iba
tlačidlo, takže karta taktickej prvej pomoci (bez rámika balíka) nemá prázdne miesto nad údajmi. Obe ceny v rámiku sa
zalamujú spolu. Názvy workshopov na kartách majú 20 px (predtým 22 px), aby sa „Prvá pomoc doma a na cestách“ zmestila
do jedného riadku; text v rámiku balíka má 12 px a druhý workshop je vždy na samostatnom riadku, takže sa text na
oboch kartách zalamuje rovnako.

### Texty kariet workshopov (29. 11. 2026)
Používateľ dodal nové krátke popisy všetkých troch workshopov (KPR: zástava obehu, odporúčania Európskej
resuscitačnej rady; Prvá pomoc doma a na cestách: aj infarkt a cievna mozgová príhoda; Taktická: krízové prostredie, protokol MARCH,
turniket, chest seal, IFAK). KPR má štítok „Kľúčový“ a trvanie „cca 2 hodiny“. Riadok „Vybavenie“ sa na kartách
nezobrazuje, v detaile workshopu ostáva. Zmenené v `ContentSeeder` aj v lokálnej DB. Drobné jazykové úpravy oproti
dodanému textu: veľké začiatočné písmeno, „odporúčaní“ namiesto „doporučení“, čiarka pred „ale aj“.

### Zrušené stránky workshopov a text kariet do bloku (29. 11. 2026)
Požiadavka: „samostatné stránky workshopov odstráň, všetko potrebné info je na kartách a v častých otázkach“ a
„zarovnaj hlavné texty na kartách do bloku“. Odstránené: route `workshops.show`, `WorkshopController`,
`pages/workshops/show.blade.php`, odkaz z názvu karty, workshopy v `sitemap.xml`, akcia „Zobraziť na webe“ pri
workshope v admine, nepoužívané preklady (`site.workshops.*`, `site.common.detail` a ďalšie). `/workshopy/{slug}`
presmerúva 301 na `/#workshopy`. `Seo::forCourse()` nahradilo `Seo::courseJsonLd()` – JSON-LD `Course` pre každý
aktívny workshop na úvodnej stránke. V admine workshopu chýba podrobný popis, vybavenie a SEO (stĺpce v DB ostávajú),
krátky popis sa volá „Text na karte workshopu“. Text karty má `text-justify hyphens-auto` (delenie slov podľa
`lang="sk"`). Rozhodnutie v [ADR 0008](../adr/0008-no-workshop-detail-pages.md), upravené CLAUDE.md,
`docs/decisions.md`, `docs/architecture.md`.

Následne: text prvej karty „…defibrilátora AED a správny postup…“ (seeder aj lokálna DB). Bloky kariet sú zarovnané:
karta je `grid grid-rows-subgrid row-span-6` (fotka, názov, text, údaje, rámik balíka, tlačidlo) v mriežke sekcie
Workshopy, takže rovnaké bloky susedných kariet majú rovnakú výšku; karta bez balíka má prázdny riadok. Browser test
`lines up the blocks of the workshop cards on desktop`.

### Stránky workshopov späť (30. 11. 2026)
Požiadavka: „vráť samostatné stránky každého workshopu tak, ako boli predtým … preklik z kariet workshopu sprav nielen
cez názov workshopu, ale aj cez kliknutie na fotku“. Zmena z 29. 11. je vrátená cez `git revert` (route
`workshops.show`, `WorkshopController`, `pages/workshops/show.blade.php`, `Seo::forCourse()`, sitemap, akcia
„Zobraziť na webe“ a polia podrobný popis, vybavenie a SEO v admine). Ponechané ostalo zarovnanie textu kariet do
bloku a subgrid. Fotka karty je odkaz na detail (`aria-hidden`, `tabindex="-1"`, aby čítačka a klávesnica nemali
dva rovnaké odkazy). ADR 0008 má stav „zrušené“. Texty detailov sa doplnia neskôr kvôli SEO.

### Piliere bez spomaleného skrolovania (30. 11. 2026)
Požiadavka: „odstráň scrollovací efekt spomalenia pri troch pilieroch; stále sa budú zvýrazňovať postupne
scrollovaním, prvý sa zvýrazní hneď po vstupe na obrazovku a ostatné postupne po ňom“. `pillars-scrolly` už nič
nepripína (bez `sticky`, spacera a posunu), pilier sa rozsvieti, keď jeho vrch prejde 85 % (prvý) alebo 65 %
(ďalšie, vždy po predchádzajúcom) výšky obrazovky; rovnako na počítači aj na mobile. Ikony v paneli pribúdajú s nimi.
Browser test `lights the pillars up one after another while scrolling …`.

### Mobilné tlačidlo, postup rezervácie a kalendár (30. 11. 2026)
Z návrhov na vylepšenie UX používateľ vybral body 5, 9 a 10: pevné tlačidlo „Rezervovať termín“ na mobile, pruh s
postupom rezervácie na mobile a „Pridať do kalendára“ (bez pripomienkového e-mailu). Podrobnosti v
[features/booking.md](../features/booking.md#mobil-a-kalendár). Bez nového balíka – súbor `.ics` sa skladá v
`App\Support\BookingCalendar`.

### Úvod s fotkou cez celú šírku (30. 11. 2026)
Návrh podľa Stitch (fotka cez celú šírku, ktorá vľavo prechádza do bielej) bol najprv iba na `?navrh=hero`, po
schválení je v úvode pre počítač (`lg`+): fotka `hero-cpr.webp` zrkadlovo otočená (`-scale-x-100`), zarovnaná vpravo v
plnej výške sekcie (min. 640 px), gradient zľava do bielej. Na počítači sa skryli štítky hore, štítok „Živý nácvik“ a
karta ERC (informácie sú inde na stránke). Mobil a tablet majú pôvodný úvod. Jedna sekcia a jeden `<h1>` pre obe
zobrazenia. Oficiálnu fotku od fotografa je dobré nafotiť s osobou vpravo a voľným miestom vľavo.

### Okno rezervácií, časy podľa workshopu a pravidlá (27. 12. 2026)
- Rezervovať sa dá **najviac dva mesiace dopredu** (27. 12. do 26. 2.), predtým do konca nasledujúceho mesiaca. Kalendár
  prechádza všetky mesiace okna. Najskorší termín ostáva podľa nastavenia (2 dni).
- Časy doobeda/poobede sa menia podľa vybraného workshopu (nový stĺpec `courses.duration_minutes`: KPR 120, taktická 180,
  prvá pomoc doma 240). Rovnaký čas je v súhrne, na potvrdení, v e-mailoch, v `.ics` a v admine. Termín stále obsadí celú
  časť dňa.
- Ikonka „i“ pri kroku „Výber dňa“ rozbalí pravidlá rezervácie s aktuálnymi dátumami.
  Uvádza aj, že čas začiatku sa dá po dohode upraviť. Štítok „Online rezervácia“ nad nadpisom je odstránený.
- FAQ „Ako prebieha workshop?“: namiesto pevných štvorhodinových okien začiatok o 9:00 / 15:00 a dĺžka 2 až 4 hodiny.

### Nová prvá fotka lektora (30. 12. 2026)
Fotka v sanitke nahradila `resources/images/instructor.webp` (aj v lokálnom `storage/app/public/team/`): štvorcový výrez
682 × 682 so stredom na lektorovi, EČV je nenávratne rozmazané. Zdroj mal iba 1024 × 682 px.
Fotky sa striedajú, iba keď je vidieť aspoň polovicu fotky (`IntersectionObserver`), mimo obrazovky sa vrátia na prvú.
Návštevník tak v sekcii vždy najprv uvidí fotku č. 1.

Testy v prehliadači po reštarte Dockeru padali na „Playwright is not installed“, skutočná príčina bola
`getaddrinfo ENOTFOUND bezvahania.localhost`. Domény sú preto v `compose.yaml` (`extra_hosts` služby `app`).

### Obrázok pri zdieľaní odkazu (31. 12. 2026)
`og-default.webp` má namiesto ilustračnej fotky rozloženie ako úvod: vľavo logo a nadpis, vpravo fotka z workshopu.
Vyrába ho `scripts/make-og-image.mjs`; po zmene úvodnej fotky ho treba spustiť znova. Detaily workshopov zdieľajú
vlastnú fotku.

### Text o zľave na kartách (31. 12. 2026)
`site.bundle.card_later` už neuvádza cenu druhého workshopu, iba to, že sa zľava započíta automaticky (podľa rovnakého
e-mailu alebo telefónu, `BundlePricing`). Cena druhého workshopu ostáva na detaile, vo formulári a v e-maile.

### Prvá fotka lektora (31. 12. 2026)
`instructor.webp` (1024 × 1024) je nová fotka v sanitke vo vyššej kvalite, vybraná z troch. Štvorcový výrez, zosvetlené
tiene a mierne ubraný studený nádych; výraz a postoj sú bez zmeny. EČV na fotke nie je.

### Fotky workshopov (31. 12. 2026)
`resources/images/workshop-family.webp` (1376 × 768) je skutočná fotka z kurzu, vybraná z troch. Výrez na šírku,
jemne rozostrené pozadie a rovnaké farebné nastavenie ako `hero-home.webp`; výrazy a polohy osôb sú bez zmeny.
Všetky tri workshopy majú jednotnú, relatívne teplú farebnosť ako úvod.

KPR a AED má `workshop-cpr.webp` (1376 × 826, pomer strán karty): záber zhora na kompresie a AED, upravený iba výrez, jas
a farby. Pozadie nie je rozostrené, lebo všetko leží v jednej rovine. Cesta k obrázku sa zmenila v `ContentSeeder` aj v
lokálnej databáze. Pôvodná `hero-cpr.webp` je z projektu odstránená, nič ju nepoužíva.

Taktická prvá pomoc má `workshop-tccc.webp` (1376 × 826): detail nakladania turniketu, vybraný z troch fotiek. Upravený je
výrez, jas a farby, modrozelený nádych okna je stlmený.

### Nová fotka v úvode (31. 12. 2026)
`resources/images/hero-home.webp` (1600 × 1032) nahradila v úvode `hero-cpr.webp`, na počítači aj v karte pod 1280 px.
Osoby, figurína a AED sú z pôvodnej fotky bez zásahu do výrazov a polôh; rozostrené je iba pozadie za nimi, farby sú
svetlejšie a mierne tlmené, ale teplé, z podlahy je odstránený drobný úlomok. Do pozadia vpravo je vložená izbová rastlina z pôvodnej fotky `hero-cpr.webp`. Fotka sa už nezrkadlí (lektor je vpravo aj v
origináli), výrez určuje `object-[70%_60%]`. Vrch fotky (prázdna stena) je odrezaný a sekcia je od 1280 px nižšia: najmenej 560 px, od 1536 px
`clamp(41rem, 34vw, 60rem)`, aby sa úvod zmestil na obrazovku notebooku a na veľkých monitoroch sa neorezalo AED.
Úprava prebehla lokálne v dočasnom kontajneri, do projektu nepribudol žiadny balík.

### Ponuka pre firmy (30. 12. 2026)
Pod tromi workshopmi je široká karta pre firmy (`components/site/company-offer.blade.php`, sekcia `#pre-firmy`): jeden
workshop, ktorý spája prvé dva, najviac 6 ľudí (31. 12. 2026 znížené z 8), približne 5 hodín, termín a cena po dohode, pri dlhodobej spolupráci výhodnejšie podmienky. Nie je to `Course`, preto nie je
v online rezervácii (5 hodín sa nezmestí do štvorhodinového termínu), po dohode sa deň zablokuje v admine. Texty sú v
`lang/sk/site.php` (`home.company`). „Nezáväzný dopyt“ vedie na kontaktný formulár a predvyplní osnovu správy
(`contact.company_outline`), už napísanú správu neprepíše. V pätičke pribudol odkaz „Workshop pre firmy“, nadpis kontaktu je
„Máte otázku alebo špecifické požiadavky?“. Osvedčenie pre firemný workshop sa vyrobí neskôr.

### Osvedčenia pre účastníkov (28. 12. 2026)
Tri osvedčenia o absolvovaní (pre každý workshop jedno) ako PDF na tlač, A5 na šírku: `design/certificates/`. Meno, dátum
a podpis sa dopisujú ručne. Vyrába ich `scripts/make-certificates.mjs` (Chromium z Playwrightu v kontajneri, písma z buildu,
logo z `resources/svg/brand`); texty sa menia priamo v skripte. Na web sa nedostanú, sú iba na tlač.

Zároveň opravené: „ako ho spoznať“ v popise workshopu KPR a „ochorenie lektora“ v obchodných podmienkach (seeder aj lokálna DB).

### Oficiálne logo (3. 12. 2026)
Používateľ dodal logo od grafika (SVG s názvom a sloganom a samotný znak). Čierny názov je v tmavomodrej webu
(`currentColor`), znak a slogan v červenej loga `#d23a2e`. Logo je inline SVG, favicony sa vyrábajú zo znaku
skriptom `scripts/make-favicons.mjs` cez Chromium z Playwrightu (bez nového balíka). Podrobnosti v
[features/seo-and-images.md](../features/seo-and-images.md#logo-a-favicon).

### Vzorový formulár na odstúpenie od zmluvy (26. 11. 2026)
- Nová právna stránka **Odstúpenie od zmluvy** (`/odstupenie-od-zmluvy`, route `legal.withdrawal`, kľúč `withdrawal`):
  krátky úvod (odkaz na článok 8 obchodných podmienok, použitie formulára nie je povinné) a vzorový formulár v znení
  prílohy zákona č. 108/2024 Z. z. (slov-lex, znenie od 1. 7. 2024) s doplnenými údajmi obchodníka v riadku „Komu“.
  Text je v `database/seeders/content/withdrawal.html`, v pätičke za Storno podmienkami, v sitemape, v admine
  s editorom obsahu. Lokálna DB doplnená.
- Obchodné podmienky, bod 8.6: doplnený odkaz na vzorový formulár (jeho použitie nie je povinné).
- Testy: stránka, odkazy z obchodných podmienok a pätičky, uloženie v admine, stránka bez JS chýb (browser).

### Facebook v kontaktnom bloku (25. 11. 2026)
**Od 31. 12. 2026 dočasne skrytý**, profil je zatiaľ prázdny: predvolená hodnota `social_facebook` je prázdna, tým zmizol
aj zo `sameAs`. Obnovenie: vrátiť adresu nižšie do `Setting::DEFAULTS` alebo ju vyplniť v admine.

- Pod telefón a e-mail v bloku „Osobná konzultácia“ pribudol odkaz **Bez váhania na Facebooku** s ikonou
  (nové okno, `rel="noopener"`).
- Adresa stránky je nové nastavenie `social_facebook` (admin → Kontakt a prevádzkovateľ, validácia URL), predvolene
  `https://www.facebook.com/profile.php?id=61596209436961`; prázdne pole odkaz skryje. Pridaná aj do JSON-LD
  LocalBusiness ako `sameAs`.
- Ikona `resources/svg/icons/facebook.svg` je logo zo Simple Icons (CC0), uložené lokálne – web nenačítava nič
  z Facebooku (žiadne vkladané widgety ani cookies tretích strán).
- Väčšia medzera medzi textom a kontaktmi (`mt-6`, na desktope `mt-10`) a medzi kontaktmi (`gap-4`), aby pod nimi
  neostávalo veľa prázdneho miesta vedľa formulára.
- Lokálna DB: na pokyn používateľa zmazané štyri nepoužívané stránky z obdobia pred jednostránkovým webom
  (`workshops`, `about`, `faq`, `contact`); seeder ich nevytvára, na produkciu by sa nedostali.

### Právne stránky a nastavenia cookies (25. 11. 2026)
- Dve právne stránky namiesto troch: **Obchodné podmienky** (`/obchodne-podmienky`, kľúč `terms`, predtým „Podmienky
  rezervácie“ na `/podmienky-rezervacie`) a **Ochrana osobných údajov a používanie cookies** (`/ochrana-osobnych-udajov`,
  kľúč `privacy`; obsah bývalej stránky `/cookies` je jej časťou). Route `legal.cookies` a kľúč `cookies` zrušené,
  staré adresy presmerúvajú 301. Pätička: Obchodné podmienky, Ochrana osobných údajov a cookies (kratší text
  odkazu, kľúč `site.footer.privacy`; nadpis stránky ostáva dlhší), Nastavenia cookies. Cookie lišta „Viac o cookies“ vedie na stránku ochrany údajov, súhlas v rezervácii hovorí
  o „obchodných podmienkach“.
- Lokálna DB: stránky premenované (aj SEO titulok a popis), text o cookies presunutý do stránky ochrany údajov,
  záznam stránky `cookies` zmazaný (podľa pokynu používateľa, že stránky budú dve). Na produkcii ešte nič nie je.
- Oprava: okno Nastavenia cookies otvorené z pätičky sa po výbere nezatvorilo. Pri uložení sa naraz skrývalo okno
  aj rozbalená časť s nastaveniami (`x-collapse`) a Alpine čakal na animáciu, ktorá sa nedokončila. Teraz sa skryje
  iba okno, nastavenia sa resetujú pri otvorení. Ak už výber existuje, okno má krížik a zatvára sa aj klávesom Esc
  (bez zmeny výberu). Browser test pokrýva všetky tri spôsoby zatvorenia.

### Údaje o živnosti v pätičke (24. 11. 2026)
- Časť Kontakt v pätičke: pod telefónom a e-mailom (bez deliacej čiary) nasleduje ikona preukazu s menom, IČO, DIČ
  a textom k DPH, ikona domčeka so sídlom (ikony namiesto popisov „Prevádzkovateľ“, „Sídlo“).
- Údaje sú v nastaveniach (admin → Kontakt a prevádzkovateľ). Nové polia `operator_dic` a `operator_vat_note`
  (bez migrácie, tabuľka `settings`). Predvolené hodnoty v `Setting::DEFAULTS` sú údaje živnosti Borisa Lacíka,
  takže sa zobrazia aj po nasadení bez ručného zadania; lokálne sú uložené aj v DB.
- Z pätičky odstránený riadok „Bratislava a okolie do 60 km“ (oblasť je uvedená v iných častiach webu).
- Adresa v tvare „Studenohorská 2061/17, 841 03 Bratislava“ (25. 11. zjednotené s ochranou údajov, bez čiarky za PSČ), text „Nie som platiteľ DPH“.

### Karty workshopov (24. 11. 2026)
- Tlačidlá „Rezervovať termín“ boli pri každom workshope inej farby (červené, tmavé, svetlé), takže prvý workshop
  pôsobil dôležitejšie. Teraz sú všetky červené (`btn-primary`): tri rovnocenné výzvy, červená ostáva vyhradená
  pre rezerváciu. Workshopy sa odlišujú obrázkom, štítkom a nadpisom.
- Štítok vľavo hore na obrázku (napr. „Najžiadanejší“) je matné biele sklo ako „Živý nácvik“ v hero, bez pulzujúcej
  bodky a bez hviezdičky. `course-card` už nepotrebuje parameter `index`.
- Nové texty štítkov (seeder aj lokálna DB, v admine pole Štítok): KPR a AED „Pokročilý tréning“, Civilná prvá
  pomoc „Univerzálny“, Taktická prvá pomoc „Špecializovaný“.
- Workshop Civilná prvá pomoc mal namiesto fotky iba ikonu. Dočasne má fotku od používateľa (skupinový nácvik KPR,
  WebP 600 × 400, `resources/images/workshop-family.webp`; seeder aj lokálna DB). Finálne fotky workshopov dodá
  používateľ, nahrajú sa v admine (Workshopy → Obrázok).
- Nadpis ponuky: „Tri intenzívne praktické workshopy“ (predtým „Tri špecializované…“, kolidovalo so štítkom
  „Špecializovaný“ tretieho workshopu).
- Štítky z matného bieleho skla („Živý nácvik“ v hero a štítky workshopov) sú priehľadnejšie: biela 70 % namiesto 85 %.
  Neskôr (25. 11.) zjednotené na 55 % spolu so štítkom dĺžky workshopu (predtým 90 %) a prvkami pri lektorovi –
  všetky štítky z matného skla majú `bg-white/55 backdrop-blur-md`. Hlavička webu ostáva `bg-surface/90`. Kartička „Aktuálne odporúčania ERC“ v hero
  je podľa výberu používateľa (náhľady 55 % / 70 %) z matného skla `bg-white/70` – dlhší text sa číta ľahšie.
  Po náhľadoch kariet workshopov a fotky lektora používateľ zvolil 70 % pre všetky prvky z matného skla
  (6× `bg-white/70 backdrop-blur-md`); hlavička ostáva `bg-surface/90`.

### Časté otázky a skúsenosti vedľa seba (24. 11. 2026)
- Na desktope jedna sekcia: vľavo časté otázky (2/3 šírky), vpravo skúsenosti absolventov (1/3) s menším nadpisom.
- Skúsenosti sú dve nad sebou (`components/site/testimonials.blade.php`). Ak ich je v admine viac ako dve, každých
  8 sekúnd sa vymenia za ďalšie dve (pauza pri prejdení myšou alebo fokuse, bez automatickej výmeny pri obmedzení
  pohybu); bodky pod nimi ich prepínajú ručne. Výmena má jemné zjavenie.
- Mobil: poradie ako predtým (najprv skúsenosti, potom otázky), všetky skúsenosti pod sebou; obe časti majú teraz
  rovnaké pozadie.
- Kotvy `#skusenosti` a `#otazky` (menu) ostávajú, sú na jednotlivých častiach sekcie.
- `section-heading` má nové voľby `align="responsive"` (na mobile na stred, od lg vľavo) a `compact`;
  `faq-list` a `testimonial` prijímajú ďalšie triedy.

### Slovenská diakritika v písmach (24. 11. 2026)
Vlastné písma (Work Sans, Space Grotesk) sa cez `bunny()` v `vite.config.js` sťahovali iba v sade `latin`
(predvolená hodnota pluginu). Písmená č, š, ľ, ť, ž, ň, ď, ĺ, ŕ sú v sade `latin-ext`, preto ich prehliadač kreslil
záložným písmom a v texte vyzerali inak. Doplnené `subsets: ['latin', 'latin-ext']`; prehliadač si sadu latin-ext
stiahne iba vtedy, keď ju text potrebuje (`unicode-range`). Browser test kontroluje, že sa sady latin-ext načítajú.

### Stabilita browser testov
`composer test:browser` pred testami skompiluje šablóny (`view:cache`). Pri studenom štarte sa inak pri prvom
prihlásení do adminu kompilovali všetky Filament šablóny a test prekročil časový limit.

Paralelné testy bežia v **4 procesoch** (`--processes=4`). Pri predvolenom počte (16 = počet jadier) a 2 GB RAM pre
Docker zabil systém kontajner MariaDB (exit 137) a testy sa zasekli.

`composer test:browser` najprv ukončí staré procesy `playwright run-server` (`scripts/stop-stale-playwright.sh`).
Pest browser plugin ich pri skončení nie vždy zastaví; hromadili sa v kontajneri `app` (asi 15 procesov, ~1 GB RAM),
spomaľovali server a browser testy padali na časový limit.

README: bez zmeny – príkaz `composer test:browser` sa používa rovnako.

## Dotknuté časti
- Migrácie: MFA stĺpce v `users`, `courses`, `blocked_days`, `bookings`, `team_members`, `faqs`, `testimonials`,
  `pages`, `settings`, `contact_messages`.
- Modely, Enums (`TimeSlot`, `BookingStatus`), Actions, `Availability`, `Seo`, `WebpImage`, middleware
  (`SecurityHeaders`, `RedirectWww`, `AddNoIndexHeader`), e-maily (4 Mailables + Markdown šablóny).
- Routy: všetky verejné routy v `Route::domain(config('app.domain'))`, Filament panel na `admin_domain`.
- Filament: 7 resources, 2 stránky, 2 widgety, téma `resources/css/filament/admin/theme.css`.
- Šablóny: `resources/views/pages/*`, `components/site/*`, `errors/*`, `mail/*`; preklady `lang/sk/*.php`.
- Konfigurácia: `config/app.php` (`admin_url`), `config/auth.php` (`admin_mfa_required`), `config/services.php`
  (`google_analytics`), `compose.yaml` (služby `queue`, `scheduler`), nginx (`/storage`).
- Nové `.env` premenné: `ADMIN_URL`, `ADMIN_MFA_REQUIRED`, `GOOGLE_ANALYTICS_ID`.

## Testy
- Unit: `TimeSlotTest`, `UntranslatedTextScannerTest` (rozšírený o šípky v direktívach).
- Feature: `AvailabilityTest`, `BookingTest` (vrátane súbehu a okrajových prípadov), `ContactTest`,
  `PublicPagesTest`, `HomePageTest`, `DomainSeparationTest`, `ErrorPagesTest`, `WebpImageTest`, `CommandsTest`,
  `EnumLabelsTest`, `Admin/*` (Livewire testy všetkých resources a stránok).
- Browser: `BookingFlowTest` (celá rezervácia, plný termín, ďalší mesiac), `AdminTest` (prihlásenie na admin
  doméne a zrušenie rezervácie), `HomePageTest` (všetky stránky bez JS chýb, písma, cookie lišta, pribúdanie pilierov a kotva Workshopy).
- Ručne: `docker compose exec app php artisan migrate:fresh --seed`, http://bezvahania.localhost,
  http://admin.bezvahania.localhost (`admin@bezvahania.localhost` / `password`), e-maily v http://localhost:8025.

## Nasadenie
Nenasadzuje sa. Pred prvým nasadením: overiť na hostingu GD s WebP, `/storage` symlink, cron pre scheduler a frontu,
SMTP; vytvoriť admina cez `app:create-admin`; `ADMIN_MFA_REQUIRED=true`; `GOOGLE_ANALYTICS_ID=G-Z690RSSEM0`;
na produkcii spustiť iba `db:seed --class=ContentSeeder`.

## Odkazy
[ADR 0005](../adr/0005-unique-slot-booking.md), [ADR 0006](../adr/0006-translatable-content-and-webp.md),
[features/](../features/README.md), [architecture.md](../architecture.md).
