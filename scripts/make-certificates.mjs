/**
 * Printable certificates of completion, one per workshop (A5 landscape), with blank lines for the name, the date and
 * the signature: docker compose exec app node scripts/make-certificates.mjs
 * Needs the built fonts (npm run build). Writes design/certificates/osvedcenie-*.pdf.
 */
import { chromium } from 'playwright';
import { mkdirSync, readdirSync, readFileSync } from 'node:fs';

const output = 'design/certificates';

const certificates = [
    {
        file: 'osvedcenie-prva-pomoc-doma-a-na-cestach',
        title: 'Prvá pomoc doma a na cestách',
        text: 'Keď sa doma alebo na ceste niečo stane, najbližšie budete možno práve vy. Odteraz viete, čo robiť.',
    },
    {
        file: 'osvedcenie-kpr-a-aed',
        title: 'KPR a záchrana života s AED',
        text: 'Pri zastavení obehu rozhodujú prvé minúty. Odteraz ich viete využiť a pomôcť skôr, ako príde záchranka.',
    },
    {
        file: 'osvedcenie-takticka-prva-pomoc',
        title: 'Taktická prvá pomoc v kríze',
        text: 'V kríze rozhoduje pokoj a správne poradie krokov. Odteraz viete, čím začať a na čo si dať pozor.',
    },
];

const logo = readFileSync('resources/svg/brand/logo-wide.svg', 'utf8');
const emblem = readFileSync('resources/svg/brand/emblem.svg', 'utf8');

/** The site fonts; each weight has two files (latin, latin-ext), used as two families so every glyph is found. */
const assets = readdirSync('public/build/assets');
const fontFaces = ['space-grotesk-500', 'space-grotesk-700', 'work-sans-400', 'work-sans-500']
    .flatMap((name) =>
        assets
            .filter((asset) => asset.startsWith(`${name}-`) && asset.endsWith('.woff2'))
            .map((asset, index) => {
                const data = readFileSync(`public/build/assets/${asset}`).toString('base64');
                const [, family, weight] = name.match(/^(.*)-(\d+)$/);

                return `@font-face{font-family:"${family}-${index}";font-weight:${weight};src:url(data:font/woff2;base64,${data}) format("woff2")}`;
            }),
    )
    .join('\n');

const html = ({ title, text }) => `<!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<title>Osvedčenie – ${title}</title>
<style>
${fontFaces}
@page { size: 210mm 148mm; margin: 0; }
* { box-sizing: border-box; margin: 0; }
body { width: 210mm; height: 148mm; background: #fff; color: #0b1c30; font: 400 9.5pt/1.4 "work-sans-0", "work-sans-1"; }
.sheet { position: relative; width: 210mm; height: 148mm; padding: 15mm 17mm 12mm; overflow: hidden; display: flex; flex-direction: column; }
.frame { position: absolute; inset: 7mm; border: 0.35mm solid #0b1c30; border-radius: 3mm; }
.watermark { position: absolute; right: 9mm; top: 30mm; width: 82mm; opacity: .055; }
.watermark svg { display: block; width: 100%; height: auto; }
.content { position: relative; flex: 1; display: flex; flex-direction: column; }
h1, h2 { font-family: "space-grotesk-0", "space-grotesk-1"; font-weight: 700; }
header { display: flex; justify-content: space-between; align-items: flex-start; }
.logo svg { display: block; margin: -1mm 0 0 -2mm; height: 16mm; width: auto; }
h1 { font-size: 27pt; line-height: 1; text-align: right; }
.sub { margin-top: 1.5mm; font-size: 10.5pt; text-align: right; }
.line { border-bottom: 0.3mm solid #0b1c30; }
.label { margin-top: 1.2mm; font-size: 8pt; color: #46566b; }
.name { margin-top: 20mm; width: 122mm; }
h2 { margin-top: 8.5mm; font-size: 24pt; line-height: 1.1; color: #be000c; }
.text { margin-top: 5.5mm; width: 128mm; font-size: 13pt; line-height: 1.45; text-wrap: balance; }
.sign { margin-top: auto; display: flex; justify-content: space-between; align-items: flex-start; }
.date { width: 50mm; }
.signature { width: 74mm; }
.signature strong { display: block; font-weight: 500; font-size: 9.5pt; color: #0b1c30; }
footer { margin-top: 5mm; display: flex; justify-content: space-between; gap: 6mm; font-size: 7pt; color: #46566b; }
</style>
</head>
<body>
<div class="sheet">
    <div class="frame"></div>
    <div class="watermark">${emblem}</div>
    <div class="content">
        <header>
            <div class="logo">${logo}</div>
            <div><h1>Osvedčenie</h1><p class="sub">o absolvovaní workshopu</p></div>
        </header>
        <div class="name"><div class="line"></div><p class="label">Meno a priezvisko</p></div>
        <h2>${title}</h2>
        <p class="text">${text}</p>
        <div class="sign">
            <div class="date"><div class="line"></div><p class="label">Dátum</p></div>
            <div class="signature"><div class="line"></div><p class="label"><strong>Boris Lacík</strong>lektor</p></div>
        </div>
        <footer>
            <span>Workshop nie je akreditovaný MZ SR.</span>
            <span>bezvahania.sk</span>
        </footer>
    </div>
</div>
</body>
</html>`;

mkdirSync(output, { recursive: true });

// Without this Linux Chromium rounds letter widths to screen pixels and small text gets uneven spacing in the PDF.
const browser = await chromium.launch({ args: ['--font-render-hinting=none'] });
const page = await browser.newPage();

for (const certificate of certificates) {
    await page.setContent(html(certificate));
    await page.evaluate(() => document.fonts.ready);
    await page.pdf({ path: `${output}/${certificate.file}.pdf`, preferCSSPageSize: true, printBackground: true });
}

await browser.close();
