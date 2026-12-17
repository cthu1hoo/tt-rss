import { chromium } from 'playwright';
const browser = await chromium.launch({ executablePath: '/usr/bin/chromium', args: ['--no-sandbox'] });
const sels = ['.dijitButtonDisabled.alt-primary .dijitButtonNode', '.dijitTab', '.dijitTabChecked .dijitTabContent', '.dijitTextBox input', '.dijitProgressBarTile', '.dijitMenuSeparatorTop', '.dijitTooltipContainer', '.dijitSliderImageHandle', '.dijitMenuBarItem', '.dijitToolbar'];
const out = {};
for (const [tag, url] of [['old', process.argv[2]], ['new', process.argv[3]]]) {
    const page = await browser.newPage({ viewport: { width: 900, height: 700 } });
    await page.goto(url);
    out[tag] = await page.evaluate((sels) => {
        const r = {};
        for (const s of sels) {
            const el = document.querySelector(s);
            if (!el) { r[s] = 'MISSING'; continue; }
            const c = getComputedStyle(el);
            const b = el.getBoundingClientRect();
            r[s] = [c.backgroundColor, c.backgroundImage.slice(0, 60), c.color, c.borderTopWidth + ' ' + c.borderTopColor, `${Math.round(b.width)}x${Math.round(b.height)}`, c.padding, c.margin].join(' | ');
        }
        return r;
    }, sels);
    await page.close();
}
await browser.close();
for (const s of sels) if (out.old[s] !== out.new[s]) console.log(`${s}\n  old: ${out.old[s]}\n  new: ${out.new[s]}`);
console.log('done');
