/**
 * Favicons from the logo emblem (resources/svg/brand/emblem.svg), rendered with the Playwright Chromium of the app
 * container: docker compose exec app node scripts/make-favicons.mjs
 * Writes public/favicon.svg, favicon.ico (16, 32, 48 px), favicon.png (512 px) and apple-touch-icon.png (180 px, white).
 */
import { chromium } from 'playwright';
import { copyFileSync, readFileSync, writeFileSync } from 'node:fs';

const source = 'resources/svg/brand/emblem.svg';
const svg = readFileSync(source, 'utf8');
const browser = await chromium.launch();
const page = await browser.newPage();

/** The emblem centered on a square of the given size (padding as a share of the size). */
async function render(size, padding, background) {
    await page.setViewportSize({ width: size, height: size });
    const inner = size * (1 - 2 * padding);
    await page.setContent(
        `<html><body style="margin:0;width:${size}px;height:${size}px;display:flex;align-items:center;justify-content:center;background:${background}">` +
            `<div style="width:${inner}px;height:${inner}px">${svg.replace('<svg ', '<svg style="width:100%;height:100%" ')}</div></body></html>`,
    );

    return page.screenshot({ omitBackground: background === 'transparent', type: 'png' });
}

const icons = [
    [16, await render(16, 0, 'transparent')],
    [32, await render(32, 0.02, 'transparent')],
    [48, await render(48, 0.03, 'transparent')],
];
writeFileSync('public/favicon.png', await render(512, 0.04, 'transparent'));
writeFileSync('public/apple-touch-icon.png', await render(180, 0.12, '#ffffff'));
copyFileSync(source, 'public/favicon.svg');

// ICO with PNG images inside (supported by all current browsers).
const header = Buffer.alloc(6 + 16 * icons.length);
header.writeUInt16LE(1, 2);
header.writeUInt16LE(icons.length, 4);
let offset = header.length;
icons.forEach(([size, data], index) => {
    const entry = 6 + index * 16;
    header.writeUInt8(size, entry);
    header.writeUInt8(size, entry + 1);
    header.writeUInt16LE(1, entry + 4);
    header.writeUInt16LE(32, entry + 6);
    header.writeUInt32LE(data.length, entry + 8);
    header.writeUInt32LE(offset, entry + 12);
    offset += data.length;
});
writeFileSync('public/favicon.ico', Buffer.concat([header, ...icons.map(([, data]) => data)]));

await browser.close();
