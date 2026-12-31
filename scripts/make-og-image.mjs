/**
 * Default image for shared links (1200 × 630): the logo and the headline over the hero photo, laid out like the hero.
 * docker compose exec app node scripts/make-og-image.mjs
 * Needs the built fonts (npm run build). Writes resources/images/og-default.webp; run npm run build again afterwards.
 */
import { chromium } from 'playwright';
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';

const logo = readFileSync('resources/svg/brand/logo-wide.svg', 'utf8');
const photo = readFileSync('resources/images/hero-home.webp').toString('base64');

/** The weight has two files (latin, latin-ext), used as two families so every glyph is found. */
const fontFaces = readdirSync('public/build/assets')
    .filter((asset) => asset.startsWith('space-grotesk-700-') && asset.endsWith('.woff2'))
    .map((asset, index) => {
        const data = readFileSync(`public/build/assets/${asset}`).toString('base64');

        return `@font-face{font-family:"heading-${index}";font-weight:700;src:url(data:font/woff2;base64,${data}) format("woff2")}`;
    })
    .join('\n');

const html = `<!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<style>
${fontFaces}
* { box-sizing: border-box; margin: 0; }
body { position: relative; width: 1200px; height: 630px; overflow: hidden; background: #f8f9ff; color: #0b1c30; }
.photo { position: absolute; inset: 0 0 0 auto; width: 830px; height: 630px; object-fit: cover; object-position: 78% 60%;
    mask-image: linear-gradient(to right, transparent, #000 48%); }
.content { position: absolute; inset: 0 auto 0 56px; display: flex; flex-direction: column; justify-content: center; gap: 44px; }
.logo svg { display: block; width: 400px; height: auto; margin-left: -12px; }
h1 { font: 700 58px/1.12 "heading-0", "heading-1"; letter-spacing: -0.03em; }
h1 span { color: #be000c; }
</style>
</head>
<body>
<img class="photo" src="data:image/webp;base64,${photo}" alt="">
<div class="content">
<div class="logo">${logo}</div>
<h1>Prvá pomoc<br>bez strachu<br>a <span>bez váhania</span></h1>
</div>
</body>
</html>`;

const browser = await chromium.launch({ args: ['--font-render-hinting=none'] });
const page = await browser.newPage({ viewport: { width: 1200, height: 630 } });
await page.setContent(html);
await page.evaluate(() => document.fonts.ready);
const png = (await page.screenshot()).toString('base64');
const webp = await page.evaluate(async (data) => {
    const image = new Image();
    image.src = `data:image/png;base64,${data}`;
    await image.decode();
    const canvas = Object.assign(document.createElement('canvas'), { width: 1200, height: 630 });
    canvas.getContext('2d').drawImage(image, 0, 0);

    return canvas.toDataURL('image/webp', 0.86).split(',')[1];
}, png);
writeFileSync('resources/images/og-default.webp', Buffer.from(webp, 'base64'));
await browser.close();
