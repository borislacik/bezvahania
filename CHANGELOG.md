# Changelog

Všetky podstatné zmeny projektu. Formát podľa [Keep a Changelog](https://keepachangelog.com/sk/1.1.0/),
bez číslovania verzií: každý merge do `main` sa nasadí.

## [Unreleased]

### Zmenené – prostredie
- Na hosting sa nenahrávajú návody a testy knižníc, ktoré môže antivírus mylne označiť za škodlivé.
- Oprava: kontrola dokumentácie po merge do `main` už neblokuje nasadenie.
- Merge do `main` vyžaduje zelené GitHub Actions a automaticky nasadí web aj admin (`docs/ci-cd.md`, `docs/deploy.md`).
- Bezpečnostné aktualizácie balíkov (Laravel 13.50, Filament 5.12.7, Livewire 4.4.14, Symfony 8.2 a ďalšie).
- E-maily sa posielajú hneď po odoslaní formulára cez poštový program hostingu, bez fronty, cronu a hesla k schránke.
- Vymyslené referencie sa na produkciu nevkladajú.
- Projekt vyžaduje a beží na PHP 8.6 (lokálny Docker aj `composer.json`), rovnako ako hosting.
- `main` je na GitHube chránený, zmeny idú iba cez pull request.

### Pridané – web a administrácia
- Aplikácia do telefónu (`/app` na admin doméne, inštalácia z Chrome): nástenka, rezervácie, dostupnosť, správy, volanie a navigácia, upozornenia na nové rezervácie a správy z webu bez osobných údajov, trvalé prihlásenie a odhlásenie telefónu z počítača. Balík `minishlink/web-push`. Migrácia: `push_subscriptions`.
- Oprava: najbližšie workshopy v ten istý deň sú zoradené podľa času.
- Rezervácie sa hneď zapíšu do Google Kalendára ako blok s názvom workshopu a časom (bez údajov zákazníka), po zrušení zmiznú. Ak zápis zlyhá, admin to vidí a môže ho zopakovať. Migrácia: `bookings.calendar_synced_at`.
- Admin: tlačidlo „Poslať pripomienku“ pri nadchádzajúcej rezervácii pošle zákazníkovi e-mail s termínom, adresou a cenou; v detaile je čas poslednej pripomienky. Automatické pripomienky nie sú. Migrácia: `bookings.reminded_at`.
- Odkaz na Facebook v kontakte je dočasne skrytý, kým je profil prázdny (nastavenie `social_facebook` je predvolene prázdne).
- Ponuka pre firmy: „Pre firmy“ je v oválnom štítku s ikonou ako pri ostatných sekciách.
- Nový predvolený obrázok pri zdieľaní odkazu: logo, nadpis a fotka z úvodu (`scripts/make-og-image.mjs`).
- Úvod na počítači je nižší (560 px namiesto 640 px, na veľkých monitoroch podľa šírky), fotka má odrezanú prázdnu stenu hore a teplejšie farby.
- Karty workshopov: pri balíku je namiesto ceny druhého workshopu text „zľava vám bude započítaná automaticky“.
- Nové fotky všetkých troch workshopov zo skutočných kurzov (karta aj detail), v rovnakých teplých farbách ako úvod.
- Nová fotka v úvode zo skutočného workshopu (`hero-home.webp`): jemne rozostrené pozadie, svetlejšie a teplé farby, vložená izbová rastlina, bez zrkadlenia.
- Fotky lektora sa striedajú po 5 sekundách, začnú až keď sú na obrazovke, a vždy od prvej.
- Nová prvá fotka lektora v sanitke (štvorcový výrez, 1024 × 1024, vo vyššej kvalite).
- Lokálny Docker: kontajner `app` má domény `*.localhost` v `extra_hosts`, aby testy v prehliadači nezáviseli od DNS Dockeru.
- Ponuka pre firmy pod workshopmi na úvodnej stránke (`#pre-firmy`): najviac 6 ľudí, približne 5 hodín, termín a cena po dohode, výhodnejšie podmienky pri dlhodobej spolupráci. Tlačidlo „Nezáväzný dopyt“ predvyplní správu v kontaktnom formulári, odkaz je aj v pätičke.
- Osvedčenia o absolvovaní pre účastníkov: tri PDF (A5 na šírku) na tlač v `design/certificates/` s miestom na meno, dátum a podpis, vyrába ich `scripts/make-certificates.mjs`.
- Texty: v popise workshopu KPR opravené „ako ho spoznať“, v obchodných podmienkach (bod 7.2) „lektora“ namiesto „inštruktora“, ako všade na webe.
- Rezervácia: termín sa dá vybrať najviac dva mesiace dopredu, časy doobeda/poobede sa menia podľa dĺžky vybraného workshopu (aj v e-mailoch, kalendári a admine) a ikonka „i“ pri výbere dňa vysvetlí pravidlá (aj to, že čas začiatku sa dá po dohode upraviť). Stránka rezervácie je bez štítku „Online rezervácia“. Migrácia: `courses.duration_minutes`.
- Poradie workshopov: 1. Prvá pomoc doma a na cestách, 2. KPR a záchrana života s AED, 3. Taktická prvá pomoc v kríze (na úvode aj vo formulári rezervácie). Formulár rezervácie bez zvoleného workshopu má predvolenú Prvú pomoc doma a na cestách (zvýraznený workshop).
- Časté otázky (otázka o akreditácii) a obchodné podmienky (bod 2.5): „potvrdenie“ zmenené na „osvedčenie“, rovnako ako na detailoch workshopov.
- Texty workshopu KPR: slovo „zástava“ (obehu) nahradené slovom „zastavenie“ – „pri zastavení obehu“, „Rozpoznanie náhleho zastavenia obehu“, „s náhlym zastavením obehu“ (karta, detail aj SEO popis).
- Úvod na širokých obrazovkách (od 1280 px): fotka zaberá pravých ~60 % šírky a prechod do bielej je súčasťou fotky (maska), takže vyzerá rovnako pri každom rozlíšení vrátane veľkých monitorov; pod 1280 px je pôvodný úvod s fotkou v karte.
- Logo v hlavičke je väčšie (56 – 72 px) a je to verzia od grafika s väčším sloganom; v pätičke je verzia bez sloganu s bielym názvom.
- Oficiálne logo od grafika ako inline SVG v hlavičke, pätičke a na chybových stránkach (názov tmavomodrý, v pätičke biely; znak a slogan v červenej loga). Nové favicony zo znaku (`scripts/make-favicons.mjs`), pribudol `favicon.svg`.
- Odkaz pod textom kariet workshopov sa volá „Čo sa naučíte →“.
- Detail workshopu KPR a záchrana života s AED: nový podrobný text (rozpoznanie zástavy obehu a gaspingu, kompresie, umelé dýchanie, AED), SEO titulok a popis, vybavenie podľa skutočných pomôcok. Všetky tri workshopy majú texty v `database/seeders/content/courses/`.
- Detail workshopu Taktická prvá pomoc v kríze: nový podrobný text (MARCH, masívne krvácanie, IFAK, veľa zranených, skúsenosti z Ukrajiny), SEO titulok a popis, vybavenie podľa skutočných pomôcok.
- Štítky workshopov (Kľúčový, Univerzálny, Špecializovaný) sa už nezobrazujú na kartách ani na detaile; pole „Štítok“ v admine je skryté (údaje v DB ostávajú).
- Detail workshopu Prvá pomoc doma a na cestách: nový podrobný text (čo sa naučíte, priebeh, pre koho, prečo tento workshop, čo si odnesiete), SEO titulok a popis, vybavenie podľa skutočných pomôcok. Text je v `database/seeders/content/courses/prva-pomoc-doma-a-na-cestach.html`.
- Mobil: štítky sekcií (Prečo Bez váhania, Ponuka výcvikov, Váš lektor, Skúsenosti absolventov, Časté otázky) sa zobrazujú iba na počítači. Sekcia lektora má na mobile nadpis „Váš lektor“ a pod ním meno a funkciu.
- Úvod na počítači: fotka cez celú šírku (zrkadlovo otočená, lektorka vpravo), ktorá vľavo prechádza do bielej za textom; bez štítkov hore, štítku „Živý nácvik“ a karty ERC. Na mobile a tablete ostáva pôvodný úvod s fotkou pod textom.
- Karty workshopov: pod textom je odkaz „Viac o workshope →“ na detail workshopu (na všetkých kartách v rovnakej výške).
- Pás „Kritický čas“: fakt „Každá minúta oneskorenia KPR a defibrilácie znižuje pravdepodobnosť prežitia o 10 %“ so zdrojom ERC Guidelines 2025.
- Mobil: pevné tlačidlo „Rezervovať termín“ dole po prescrolovaní úvodu (mimo rezervácie) a v rezervácii pruh s doterajším výberom, cenou a tlačidlom „Pokračovať“ na ďalší krok.
- Pridať do kalendára: potvrdzovací e-mail má v prílohe udalosť `.ics` a potvrdzovacia stránka tlačidlo na jej stiahnutie (podpísaný odkaz `/rezervacia/{číslo}/kalendar.ics`).
- Tri piliere: bez spomaleného (pripnutého) skrolovania. Piliere sa rozsvecujú postupne pri bežnom skrolovaní – prvý hneď, ako sa objaví na obrazovke, ďalšie po ňom (na počítači aj na mobile).
- Rezervácia: najprv výber workshopu, potom deň a časť dňa.
- Karty workshopov: trvanie je v údajoch medzi skupinou a cenou (nie na fotke). Štítok workshopu („Kľúčový“, „Univerzálny“, „Špecializovaný“) sa zobrazuje iba na fotkách (karta, detail), nie vo výbere workshopu pri rezervácii ani pri nadpise detailu.
- Samostatné stránky workshopov (`/workshopy/{slug}`) sú späť (dočasne boli zrušené, ADR 0008): na detail vedie názov aj fotka na karte workshopu, v admine je znovu podrobný popis, vybavenie a SEO workshopu, workshopy sú v `sitemap.xml`.
- Mobilné menu: položky sú zarovnané vpravo.
- Cena workshopu Taktická prvá pomoc v kríze je 250 €.
- Rezervačný formulár: počet účastníkov je krátke číselné pole (1 – 4), rezervovať sa môže aj jednotlivec. Podčiarknutie „bez váhania“ v úvode je ťah štetcom ako na logu.
- Citát lektora: dekoratívne úvodzovky sú na hornom okraji rámika a neprekrývajú text.
- Úvod: „Kritický čas: prvých 3 až 5 minút“.
- Balík: balíková cena platí iba pre workshop z dvojice, ktorý zákazník ešte nemá rezervovaný; formulár ju už neukazuje pri oboch workshopoch naraz.
- Rezervačný formulár ukáže balíkovú cenu (100 €) už po vyplnení e-mailu alebo telefónu zákazníka, ktorý má rezerváciu druhého workshopu z balíka – pri workshopoch aj v súhrne, pred odoslaním (`POST /rezervacia/cena`, limit 10 dopytov za minútu).
- Voliteľná premenná `TRUSTED_PROXIES` (predvolene prázdna) a návod na dočasný verejný náhľad lokálneho webu cez Cloudflare Tunnel (`docs/features/public-preview.md`).
- Fotky lektora sa na mobile dajú prepínať aj posunom prsta (doľava ďalšia, doprava predchádzajúca), zvislé posúvanie stránky ostáva.
- Na mobile sú časté otázky pred skúsenosťami absolventov.
- Karty workshopov na mobile: karta bez rámika balíka už nemá zbytočnú medzeru nad tlačidlom (mriežka sekcie nemá zvislú medzeru, karty ju majú ako okraj).
- Úvod na mobile: tri štítky nad nadpisom (100 % prax, u vás doma, komorná skupina) sa zobrazujú až od tabletu, aby nadpis začínal hneď pod hlavičkou.
- Časté otázky: odpovede môžu obsahovať odkazy v tvare `[text](/adresa)` (Markdown cez `Str::inlineMarkdown`, HTML sa escapuje, nebezpečné odkazy sa zahodia); v štruktúrovaných dátach ostáva iba text. Nová odpoveď na „Môžem termín zrušiť alebo presunúť?“ s odkazom na storno podmienky, nová odpoveď o balíku, „Áno.“ v odpovedi o oblasti pôsobenia a posledná otázka „Sú kurzy akreditované? Dostaneme potvrdenie?“.
- Časté otázky: nové odpovede na „Ako prebieha workshop?“, „Musíme mať doma špeciálny priestor?“, „Pre koho je workshop vhodný?“, „Koľko ľudí sa môže zúčastniť?“; otázka „Kam za vami prídete?“ sa volá „Prídete za nami aj mimo Bratislavy?“.
- Poradie fotiek lektora: druhá je fotka zo záchrannej služby, tretia nácvik KPR.
- Nový popis lektora (hasič a zdravotnícky záchranár v HaZZ, vzdelanie, kurzy PHTLS, TECC a Stop the Bleed, pôsobenie na Ukrajine s Frontline Medics, dobrovoľnícka výučba). V admine pri popise nápoveda, že každý riadok je odsek.
- Sekcia lektora: bez troch kartičiek (osvedčenie, prax z terénu, prednemocničná starostlivosť); každý riadok popisu lektora je samostatný odsek.
- Citát lektora: „…ktorí sú pri pacientovi od začiatku.“
- Nové texty troch pilierov na úvodnej stránke (odbornosť, praktický nácvik, komfort domova).
- Úvodný text (hero) už neuvádza „(najviac 4 osoby)“.
- Hlavný text kariet je zarovnaný do bloku s delením slov a bloky kariet (názov, text, údaje, rámik balíka, tlačidlo) sú vďaka CSS subgrid na všetkých kartách v rovnakej výške.
- Karty workshopov: nové krátke popisy všetkých troch workshopov, KPR má štítok „Kľúčový“ a trvanie cca 2 hodiny, riadok „Vybavenie“ sa na kartách nezobrazuje (ostáva v detaile workshopu).
- Workshop „Civilná prvá pomoc doma a na cestách“ sa volá „Prvá pomoc doma a na cestách“ (aj v FAQ a bode 4.3 obchodných podmienok). Na kartách workshopov sú údaje (skupina, vybavenie, cena) hneď pod popisom, dole je iba tlačidlo – karta bez balíka už nemá prázdne miesto nad údajmi.
- Balík workshopov: KPR a AED + Prvá pomoc doma a na cestách spolu za 300 € (druhý workshop 100 €), bez ohľadu na poradie a čas. Nárok sa overí automaticky podľa e-mailu alebo telefónu, pri zrušení prvého workshopu sa cena druhého vráti na 200 €. Na kartách oboch workshopov malý čiarkovaný rámik so spoločnou cenou (300 € namiesto prečiarknutých 400 €), poznámka v detaile kurzu a vo formulári, ponuka v potvrdení, FAQ, bod 4.3 obchodných podmienok. Admin: cena balíka v nastaveniach, prepínač „Súčasť balíka“ pri kurze, väzba medzi rezerváciami, úprava ceny rezervácie. Migrácia `add_bundle_to_courses_and_bookings`.
- Lektor: viac fotiek, ktoré sa na webe každých 5 sekúnd striedajú a dajú sa prepnúť bodkami; v admine nové pole „Ďalšie fotky“ (poradie potiahnutím), migrácia `add_gallery_to_team_members_table`. Pribudli dve fotky (nácvik KPR, záchranná služba). Prepínač fotiek a odznak „Aktívna služba“ sú z matného skla s tmavomodrým textom.
- Vzorový formulár na odstúpenie od zmluvy na stránke `/odstupenie-od-zmluvy` (odkaz v pätičke a v bode 8.6 obchodných podmienok).
- Obchodné podmienky: text prevádzkovateľa (účinnosť od 1. 1. 2027) na stránke `/obchodne-podmienky`, článok o zrušení odkazuje na storno podmienky.
- Ochrana osobných údajov a cookies: text prevádzkovateľa (účinnosť od 1. 1. 2027) na stránke `/ochrana-osobnych-udajov`.
- Storno podmienky: text prevádzkovateľa na stránke `/storno-podmienky`, skrátené pravidlá v potvrdzovacom e-maile, na potvrdzovacej stránke a v FAQ; súhlas pri rezervácii zahŕňa aj storno podmienky.
- Rezervácia: nepovinné fakturačné údaje, ak sú iné ako adresa konania (zaškrtávacie pole vo formulári), zobrazené v potvrdení, e-mailoch, admine a exporte CSV; migrácia `add_billing_address_to_bookings_table`.
- Dostupnosť termínov v admine: okrem celého dňa sa dá zablokovať aj iba doobedný (9 – 13) alebo poobedný (15 – 19) termín; nová migrácia `add_slot_to_blocked_days_table`.
- Verejný web podľa dizajnu zo Stitchu: úvod, workshopy a ich detail, rezervácia, lektor, časté otázky, kontakt,
  právne stránky, chybové stránky 404/419/429/500/503 po slovensky.
- Rezervácia celého termínu (deň + doobeda 9 – 13 / poobede 15 – 19) v mesačnom kalendári (aktuálny a ďalší mesiac),
  okamžité potvrdenie, e-maily zákazníkovi a prevádzkovateľovi, ochrana pred dvojitou rezerváciou unikátnym indexom.
- Kontaktný formulár s uložením správy a e-mailom prevádzkovateľovi; honeypot a rate limiting na oboch formulároch.
- Administrácia (Filament 5) na subdoméne `admin.` s MFA: rezervácie (filtre, zrušenie s dôvodom, export CSV,
  telefonická rezervácia), kalendár dostupnosti, workshopy, lektori, FAQ, referencie, stránky a SEO, správy z webu,
  nastavenia kontaktu a prevádzkovateľa, nástenka. Príkaz `app:create-admin`.
- SEO editovateľné v admine (titulok, popis, obrázok pri zdieľaní), canonical, Open Graph, JSON-LD
  (LocalBusiness, Course, FAQPage), `sitemap.xml`, `robots.txt`, presmerovanie `www`.
- Automatická konverzia nahraných obrázkov na WebP; všetky obrázky webu vo WebP.
- Cookie lišta podľa EÚ, Google Analytics až po súhlase (Consent Mode v2).
- GDPR: anonymizácia rezervácií po 3 rokoch, mazanie správ po 12 mesiacoch, bezpečnostné hlavičky.
- Docker služby `queue` a `scheduler`, ukážkové dáta (`migrate --seed`).
- Testy: 114 Unit/Feature (pokrytie 97 %) a 8 browser testov (rezervácia, plný termín, admin, všetky stránky).

### Opravené
- Okno „Nastavenia cookies“ otvorené z pätičky sa po výbere nezatváralo; teraz sa zatvorí a má aj tlačidlo na zatvorenie (a Esc).
- Slovenské písmená s diakritikou (č, š, ľ, ť, ž, ň…) sa kreslili záložným písmom; písma Work Sans a Space Grotesk sa teraz načítavajú aj so sadou latin-ext.

### Zmenené – štruktúra webu
- Piliere so spomaleným skrolovaním: na desktope sa sekcia posúva pomalšie a piliere aj ikony v tmavom paneli postupne pribúdajú; sekcia „Ako prebieha workshop priamo u vás?“ nahradená prvou častou otázkou „Ako prebieha workshop?“.
- Efekt pilierov začína skôr (vrch sekcie v 30 % výšky obrazovky); tmavý pruh „Kritický čas“ nad nimi sa posúva rovnako pomaly.
- Piliere bez označenia „Pilier 01 – 03“, iba nadpis a text; nové ikony 1. piliera (medaila) a 2. piliera (dotyk ruky).
- Prvý pilier a jeho ikona sa nezvýraznia hneď, ale až keď je sekcia pilierov v polovici obrazovky.
- Hero bez troch číselných údajov (12+ rokov, 90 % nácvik, 2 – 4 účastníci); na desktope je vrch hlavného nadpisu zarovnaný s vrchom obrázka.
- Karty workshopov: všetky tlačidlá „Rezervovať termín“ červené ako rovnocenné výzvy; štítok na obrázku je nenápadný ako „Živý nácvik“ v hero, bez bodky; nové texty štítkov „Pokročilý tréning“, „Univerzálny“, „Špecializovaný“; dočasná fotka pre workshop Civilná prvá pomoc; nadpis „Tri intenzívne praktické workshopy“ (predtým „špecializované“); štítky z matného skla (hero, štítok a dĺžka na workshopoch, prvky pri lektorovi) aj kartička „Aktuálne odporúčania ERC“ v hero majú jednotne matné sklo s bielou 70 %.
- Časté otázky a skúsenosti absolventov vedľa seba (na desktope otázky 2/3, skúsenosti 1/3 – dve nad sebou, pri viacerých sa striedajú); mobil bez zmeny poradia.
- Lektor: Boris Lacík, profesionálny hasič a zdravotnícky záchranár, 9+ rokov aktívnej služby, dočasná fotka (finálna od fotografa príde neskôr).
- Pruh „Kritický čas“: namiesto blikajúcej bodky animovaná červená EKG krivka poza text „Pripravenosť zachraňuje“ (bez animácie pri obmedzení pohybu).
- Hero sekcia: bez tlačidla „Ako prebieha workshop“, nový úvodný text („Žiadne suché poučky…“).
- Dočasné logo (priehľadné WebP, 60 px) v hlavičke, pätičke a na chybových stránkach; nový favicon (ICO, PNG, Apple touch icon) pre web aj admin; skript `scripts/make-logo.php`.
- Slogan v logu: „Prvá pomoc, ktorú zvládneš“ (predtým „Prvá pomoc • Workshop“).
- Štítok „Živý nácvik“ na hlavnom obrázku je nenápadný (matné biele sklo s pulzujúcou červenou bodkou), červená ostáva pre tlačidlá rezervácie.
- Hlavný obrázok: odstránený text na spodku (prekrýval ho baner ERC), štítok „Živý nácvik“ presunutý do horného rohu.
- Skupina je 2 – 4 osoby (predtým 1 – 4): texty na webe, výber v rezervácii, validácia aj admin.
- Myšlienka „Prečo malé skupiny“ zo zrušenej stránky O lektorovi je zapracovaná do 3. piliera na úvodnej stránke.
- Web je jedna stránka: menu skroluje na sekcie úvodnej stránky (aj z rezervácie, detailu workshopu a právnych stránok), aktívna sekcia sa zvýrazní.
- Zrušené samostatné stránky Workshopy, O lektorovi, Časté otázky a Kontakt; ich adresy presmerúvajú (301) na sekcie. Na úvodnej stránke sú všetky časté otázky.

### Zmenené – kontakt
- Kontaktný blok („Osobná konzultácia“): odkaz „Bez váhania na Facebooku“ s ikonou Facebooku (otvára sa v novom okne); adresa je v admine v nastaveniach, prázdne pole odkaz skryje. Facebook je aj v štruktúrovaných dátach (`sameAs`). Kontakty sú od textu ďalej a s väčšími rozostupmi.
- Právne stránky sú dve: „Obchodné podmienky“ (`/obchodne-podmienky`, predtým Podmienky rezervácie) a „Ochrana osobných údajov a používanie cookies“ (spojené so stránkou o cookies); staré adresy presmerúvajú 301. Pribudla stránka „Storno podmienky“ (`/storno-podmienky`). Pätička: Obchodné podmienky, Storno podmienky, Ochrana osobných údajov a cookies (kratší text odkazu), Nastavenia cookies.
- Pätička, časť Kontakt: údaje o živnosti (meno, IČO, DIČ, „Nie som platiteľ DPH“, sídlo) s ikonami namiesto popisov; DIČ a text k DPH sú nové polia v admine. Riadok „Bratislava a okolie do 60 km“ a deliaca čiara z pätičky odstránené, pätička je nižšia.
- Pätička bez bloku „Užitočné odkazy“ (odkazy sú v hlavnom menu).
- Text kontaktného bloku: „malej firme“ → „firemnému tímu“.
- Blok „Garancia Bez váhania“ v kontaktnom bloku nahradil krátky kontaktný formulár (meno, e-mail, správa); správa ide do admina aj na info@bezvahania.sk.
- Kontaktné formuláre: nepovinný telefón aj v krátkom formulári, namiesto zaškrtávacieho poľa súhlasu informačná veta o spracovaní osobných údajov.
- Zrozumiteľnejšie hlásenie pri chýbajúcom súhlase v rezervačnom formulári.

### Opravené
- Kontakt na webe: telefón +421 915 918 386 a e-mail info@bezvahania.sk; rezervacie@bezvahania.sk iba ako odosielateľ automatických e-mailov, odpovede zákazníkov idú na info@.
- Admin po chvíli odhlásil používateľa: middleware session a cookies sa pri Livewire požiadavkách spúšťali dvakrát.

### Zmenené
- Overenie hostingu a nasadenie sa presúvajú až po schválení lokálnej verzie (docs/decisions.md).

### Opravené
- Písma Work Sans a Space Grotesk sa reálne načítajú na stránke (chýbala direktíva `@fonts`).

### Pridané
- Kostra projektu: Laravel 13, PHP 8.4, slovenská lokalizácia, časové pásmo Europe/Bratislava.
- Lokálne vývojové prostredie v Dockeri (PHP-FPM, nginx, MariaDB 11.4, Mailpit, Vite, Playwright).
- Nástroje kvality: Pest 5 (Unit, Feature, Browser), Pint, Larastan (level 6), Prettier, Laravel Boost.
- Composer skripty `lint`, `format`, `analyse`, `test`, `test:browser`, `docs:check`, `check`.
- Git hooky (Pint/Prettier pri commite, Conventional Commits, ochrana pushu do `main`).
- Kontrola nepreložených textov v Blade šablónach.
- Skill `new-change` pre Claude Code (postup jednej požiadavky).
- Dokumentácia: README, CLAUDE.md, rozhodnutia k zadaniu, architektúra, ADR 0001–0004.
