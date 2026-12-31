# SEO a obrázky

## SEO (`App\Support\Seo`, `resources/views/components/site/seo.blade.php`)
Každá stránka má:
- `<title>` a `meta description` – z admina (**Stránky a SEO**, pri workshopoch z formulára workshopu),
  inak názov a krátky popis,
- `canonical` URL, Open Graph (`og:title`, `og:description`, `og:image`, `og:locale=sk_SK`) a Twitter card,
- obrázok pri zdieľaní: z admina, inak `resources/images/og-default.webp` (1200 × 630, logo a nadpis cez fotku z úvodu, vyrába ho `scripts/make-og-image.mjs`),
- štruktúrované dáta JSON-LD: `LocalBusiness` a `FAQPage` (úvodná stránka), `Course` (detail workshopu).

Ďalej:
- `/sitemap.xml` – úvodná stránka, rezervácia, právne stránky a aktívne workshopy (web je one-pager, ADR 0007),
- bývalé stránky (`/workshopy`, `/o-lektorovi`, `/caste-otazky`, `/kontakt`) presmerúvajú 301 na sekcie úvodnej stránky,
- `/robots.txt` – na produkcii povolí indexovanie a odkáže na sitemap, mimo produkcie všetko zakáže,
- mimo produkcie a na potvrdení rezervácie je `meta robots noindex`,
- `www.` presmeruje na doménu bez `www` (301).

## Obrázky – vždy WebP
- Obrázky z dizajnu sú v `resources/images/*.webp` (Vite im pridá hash do názvu).
- Obrázky nahraté v admine sa konvertujú na WebP pomocou GD (`App\Support\WebpImage`), kvalita 82,
  max. šírka 1920 px. Uložia sa na disk `public` (`storage/app/public`).
- Lokálne obsluhuje `/storage` nginx (alias), na produkcii relatívny symlink (overí sa pri nasadení).
- Obrázky majú `width`, `height`, `loading="lazy"` (okrem hlavného obrázka na úvode, ten má `fetchpriority="high"`).
- Test `PublicPagesTest` overuje, že všetky `<img>` na úvodnej stránke sú WebP.

## Logo a favicon
- **Oficiálne logo od grafika** (3. 12. 2026): originály v `design/logo/logo-wide-original.svg` (hlavička, so
  sloganom), `design/logo/logo-wide-notagline-white-original.svg` (pätička, bez sloganu) a
  `design/logo/emblem-original.svg` (iba znak).
- V hlavičke je verzia od grafika s väčším sloganom (`BV_logo_original_wide.svg`, 3. 12. 2026), aby bol slogan
  čitateľný.
- Web používa upravené kópie v `resources/svg/brand/`: červená `#d23a2e` je priamo v `fill`, názov „Bez váhania“ má
  `fill="currentColor"` – v hlavičke tmavomodrý (`text-on-surface`), v tmavej pätičke biely. Logo je inline SVG
  (`components/site/logo.blade.php`, aj chybové stránky), takže je ostré v každej veľkosti.
- **Favicony** zo znaku: `docker compose exec app node scripts/make-favicons.mjs` (Chromium z Playwrightu v kontajneri)
  vytvorí `public/favicon.svg`, `favicon.ico` (16, 32, 48 px), `favicon.png` (512 px, aj ikona adminu) a
  `apple-touch-icon.png` (180 px, biele pozadie, iOS).
- **Výnimka z pravidla WebP:** logo je SVG a favicony SVG/ICO/PNG, lebo WebP sa na ne nehodí (vektor, podpora prehliadačov).
- Dočasné logo a `scripts/make-logo.php` (rastrové logo z JPG) sú už nepoužívané; `resources/images/logo.webp` ostáva v repozitári.

## Písma a ikony bez tretích strán
- Písma Space Grotesk a Work Sans sa pri builde stiahnu a servírujú z vlastnej domény (`@fonts`).
- Ikony Material Symbols sú SVG súbory v `resources/svg/icons` (licencia Apache 2.0), komponent
  `<x-site.icon name="…" />`. Nenačítava sa žiadny font z Google.
