# ADR 0008: Bez samostatných stránok workshopov

- Stav: zrušené 2026-11-30 – stránky workshopov sú späť (prevádzkovateľ ich chce rozšíriť kvôli SEO); platí znovu [ADR 0007](0007-one-page-website.md)
- Dátum: 2026-11-29

## Kontext
ADR 0007 ponechal samostatnú stránku pre každý workshop (`/workshopy/{slug}`) kvôli SEO. Prevádzkovateľ rozhodol,
že všetko potrebné je na kartách workshopov a v častých otázkach, a samostatné stránky workshopov chce odstrániť.

## Rozhodnutie
- Samostatné stránky ostávajú iba: **rezervácia** a **právne stránky**. Route `workshops.show`, `WorkshopController`
  a šablóna `pages/workshops/show.blade.php` sú odstránené.
- Bývalé adresy `/workshopy/{slug}` presmerúvajú **301** na sekciu `/#workshopy`.
- Karta workshopu nemá odkaz na detail; tlačidlo vedie na rezerváciu s predvybraným workshopom
  (`/rezervacia?workshop={slug}`).
- Štruktúrované dáta `Course` (názov, krátky popis, cena) sú na úvodnej stránke pre každý aktívny workshop
  (`Seo::courseJsonLd()`), workshopy v `sitemap.xml` už nie sú.
- V admine sa pri workshope nezobrazujú polia, ktoré sa na webe nepoužívajú: podrobný popis, vybavenie, SEO.
  Stĺpce v databáze ostávajú (žiadne mazanie dát), dajú sa neskôr znovu použiť.

## Dôsledky
- Menej stránok na údržbu, celý obsah workshopov je na jednom mieste (karta + FAQ).
- Menej vstupných stránok pre vyhľadávače: workshopy sa nedajú nájsť samostatne, iba cez úvodnú stránku.
- Podrobné popisy a vybavenie zo seedera ostávajú v databáze bez použitia.

## Zvažované alternatívy
- **Ponechať detaily mimo kariet (bez odkazu)** – stránky, na ktoré nič nevedie.
- **Ponechať detaily kvôli SEO** (ADR 0007) – prevádzkovateľ uprednostnil jednoduchosť.
