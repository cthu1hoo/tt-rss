import { chromium } from 'playwright';
import { readFileSync, writeFileSync } from 'fs';
import { PNG } from 'pngjs';

const [urlA, urlB, outDiff] = process.argv.slice(2);
const browser = await chromium.launch({ executablePath: process.env.PI_SANDBOX_CHROMIUM || '/usr/bin/chromium', args: ['--no-sandbox'] });
const page = await browser.newPage({ viewport: { width: 900, height: 700 } });
const shots = [];
for (const url of [urlA, urlB]) {
    await page.goto(url);
    await page.waitForTimeout(300);
    shots.push(await page.screenshot({ fullPage: true }));
}
await browser.close();

const a = PNG.sync.read(shots[0]), b = PNG.sync.read(shots[1]);
if (a.width !== b.width || a.height !== b.height) {
    console.log(`SIZE MISMATCH ${a.width}x${a.height} vs ${b.width}x${b.height}`);
}
const w = Math.min(a.width, b.width), h = Math.min(a.height, b.height);
const diff = new PNG({ width: w, height: h });
let n = 0;
for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
        const ia = (a.width * y + x) << 2, ib = (b.width * y + x) << 2;
        const d = Math.abs(a.data[ia] - b.data[ib]) + Math.abs(a.data[ia + 1] - b.data[ib + 1]) + Math.abs(a.data[ia + 2] - b.data[ib + 2]);
        const od = (w * y + x) << 2;
        if (d > 12) {
            n++;
            diff.data[od] = 255; diff.data[od + 1] = 0; diff.data[od + 2] = 0; diff.data[od + 3] = 255;
        } else {
            const g = (a.data[ia] + a.data[ia + 1] + a.data[ia + 2]) / 3;
            diff.data[od] = diff.data[od + 1] = diff.data[od + 2] = g; diff.data[od + 3] = 255;
        }
    }
}
writeFileSync(outDiff, PNG.sync.write(diff));
console.log(`differing pixels: ${n} / ${w * h}`);