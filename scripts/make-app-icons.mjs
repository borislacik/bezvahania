/**
 * Icons of the installable phone admin, drawn from the favicon.
 * docker compose exec app node scripts/make-app-icons.mjs
 * PNG, not WebP: Android needs PNG for app icons and notifications.
 */
import { chromium } from 'playwright';
import { readFileSync } from 'node:fs';

const logo = Buffer.from(readFileSync('public/favicon.svg')).toString('base64');
const icons = [
    { file: 'icon-192', size: 192, scale: 0.8, background: '#fff', radius: '22%' },
    { file: 'icon-512', size: 512, scale: 0.8, background: '#fff', radius: '22%' },
    // Android cuts its own shape out of the maskable icon; the safe area is the middle 80 %.
    { file: 'maskable-512', size: 512, scale: 0.6, background: '#fff', radius: '0' },
    // Only the transparency of the badge is used (status bar).
    { file: 'badge-96', size: 96, scale: 1, background: 'transparent', radius: '0' },
];

const browser = await chromium.launch();
for (const { file, size, scale, background, radius } of icons) {
    const page = await browser.newPage({ viewport: { width: size, height: size } });
    await page.setContent(`<style>body{margin:0;background:transparent}div{display:grid;place-items:center;width:${size}px;height:${size}px;background:${background};border-radius:${radius}}img{width:${size * scale}px;height:${size * scale}px;object-fit:contain}</style>
<div><img src="data:image/svg+xml;base64,${logo}"></div>`);
    await page.screenshot({ path: `public/app-icons/${file}.png`, omitBackground: true });
    await page.close();
}
await browser.close();
