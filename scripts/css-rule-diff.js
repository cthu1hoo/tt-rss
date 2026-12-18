#!/usr/bin/env node

// Rule-level diff of two stylesheets: compares selector sets and, per shared
// selector, the declaration sets. Minification-insensitive; meant for checking
// rebuilt theme css against old compiled blobs (see THEMING_PLAN.md).
//
// usage: node scripts/css-rule-diff.js <old.css> <new.css>

import { readFileSync } from 'fs';
import postcss from 'postcss';

const [oldFile, newFile] = process.argv.slice(2);
if (!oldFile || !newFile) {
    console.error('usage: css-rule-diff.js <old.css> <new.css>');
    process.exit(2);
}

function normalizeValue(prop, value) {
    let v = value
        .split(';')
        .filter((x, i, a) => x && a.indexOf(x) === i) // collector merges same-selector decls; dedupe
        .join(';')
        .replace(/\s+/g, '')
        .toLowerCase()
        .replace(/#([0-9a-f]{3})([0-9a-f])(?![0-9a-f])/g, (_m, rgb, a) => { // 4-digit hex-alpha #rgba
            const al = Math.round(parseInt(a + a, 16) / 255 * 100) / 100;
            const [r, g, b] = [0, 1, 2].map((i) => parseInt(rgb[i] + rgb[i], 16));
            return `rgba(${r},${g},${b},${String(al).replace(/^0/, '')})`;
        })
        .replace(/#([0-9a-f]{6})([0-9a-f]{2})(?![0-9a-f])/g, (_m, rgb, aa) => { // cssnano hex-alpha -> rgba
            const a = Math.round(parseInt(aa, 16) / 255 * 100) / 100;
            const [r, g, b] = [0, 2, 4].map((i) => parseInt(rgb.substr(i, 2), 16));
            return `rgba(${r},${g},${b},${String(a).replace(/^0/, '')})`;
        })
        .replace(/black/g, '#000000') // cssnano color shortening; before hex-glue fixup
        .replace(/white/g, '#ffffff')
        .replace(/(^|[^0-9.])0\./g, '$1.') // leading zeros: 0.3 == .3 (not inside numbers like 10.5)
        .replace(/#([0-9a-f]{3,6})(\d+px)/g, '#$1 $2') // minifier glued hex+width: #0001px == #000 1px
        .replace(/#([0-9a-f]{3})(?![0-9a-f])/g, (m, c) => '#' + c.split('').map((x) => x + x).join('')) // #abc == #aabbcc
        .replace(/url\("([^"]*)"\)/g, 'url($1)') // url quoting
        .replace(/progid:dximagetransform\.microsoft\./g, '') // cssnano ie filter expansion
        .replace(/(\d+\.\d{5})\d+/g, '$1'); // minifier float rounding noise
    if (prop === 'transform') v = v.replace(/scalex\(-1\)/g, 'scale(-1,1)'); // esbuild minify form
    if (prop === 'font-family') v = v.replace(/["']/g, ''); // font-family quoting
    const num = (t) => t.startsWith('#') ? t : t.replace(/(^|[^.])0+(\d)/, '$1$2').replace(/^0+(\.)/, '$1').replace(/^0(px|em|rem|%|pt)$/, '0'); // 002px == 2px, 00.5em == .5em, 0px == 0
    if (/^(margin|padding|border-width)$/.test(prop)) {
        // box shorthands: expand to 4 sides, minifier collapses trailing zeros
        const toks = v.match(/\.?\d+\.?\d*(px|em|rem|%|pt)?|auto|none/g);
        if (toks && toks.length >= 1 && toks.length <= 4) {
            const t = toks.map(num);
            const e = t.length === 1 ? [t[0], t[0], t[0], t[0]]
                : t.length === 2 ? [t[0], t[1], t[0], t[1]]
                : t.length === 3 ? [t[0], t[1], t[2], t[1]]
                : t;
            v = e.join(' ');
        }
    }
    if (/^border/.test(prop) && !/^border-(width|width-)/.test(prop)) {
        // shorthand component order/trailing-zero noise: compare component lists
        const comps = v.match(/\d+\.?\d*px|\.\d+\w+|\d+|none|thin|medium|thick|solid|dashed|dotted|double|groove|ridge|inset|outset|#[0-9a-f]+/g);
        if (comps) {
            const c = comps.map((x) => num(x));
            while (c.length > 1 && (c[c.length - 1] === '0' || c[c.length - 1] === '0px')) c.pop();
            v = c.join(' ');
        }
    }
    if (/^(background|outline|border)$/.test(prop) && (v === '0' || v === '0px')) v = 'none'; // 0 == none
    if (prop === 'font-size' && v === '0') v = '0px';
    if (/^border/.test(prop) && v === '0') v = 'none'; // border: 0 == border: none
    if (prop === 'font-weight' && (v === '400' || v === 'normal')) v = 'normal';
    if (prop === 'font-weight' && (v === '700' || v === 'bold')) v = 'bold';
    return v;
}

function normalizeSelector(sel) {
    return sel
        .replace(/\s*([>+~])\s*/g, '$1') // combinators: no surrounding spaces
        .replace(/\[([^{]*)\]/g, (m, a) => '[' + a.replace(/["']/g, '') + ']') // attr selector quotes
        .replace(/\s+/g, ' ')
        .trim();
}

function collect(file) {
    const root = postcss.parse(readFileSync(file, 'utf-8'));
    const rules = new Map(); // selector -> Map<prop, value>
    root.walkRules((rule) => {
        const decls = new Map();
        rule.walkDecls((decl) => {
            const key = decl.prop;
            decls.set(key, (decls.get(key) || []).concat(normalizeValue(decl.prop, decl.value)));
        });
        for (const sel of rule.selectors) {
            const key = normalizeSelector(sel);
            const existing = rules.get(key) || new Map();
            for (const [prop, values] of decls) {
                const merged = (existing.get(prop) || []).concat(values);
                // collapse identical consecutive duplicates from repeated same-prop decls
                existing.set(prop, merged.filter((v, i) => i === 0 || v !== merged[i - 1]));
            }
            rules.set(key, existing);
        }
    });
    return rules;
}

const oldRules = collect(oldFile);
const newRules = collect(newFile);

const removed = [...oldRules.keys()].filter((s) => !newRules.has(s));
const added = [...newRules.keys()].filter((s) => !oldRules.has(s));
const shared = [...oldRules.keys()].filter((s) => newRules.has(s));

let changed = 0;
const changedDetails = [];
for (const sel of shared) {
    const oldDecls = oldRules.get(sel);
    const newDecls = newRules.get(sel);
    const props = new Set([...oldDecls.keys(), ...newDecls.keys()]);
    const diffs = [];
    for (const prop of props) {
        const o = (oldDecls.get(prop) || []).slice().sort().join(';');
        const n = (newDecls.get(prop) || []).slice().sort().join(';');
        if (o !== n) diffs.push(`${prop}: ${o || '(none)'} => ${n || '(none)'}`);
    }
    if (diffs.length) {
        changed++;
        changedDetails.push(`${sel}\n  ${diffs.join('\n  ')}`);
    }
}

console.log(`old rules: ${oldRules.size}, new rules: ${newRules.size}`);
console.log(`removed selectors: ${removed.length}`);
console.log(`added selectors: ${added.length}`);
console.log(`shared selectors with changes: ${changed}`);

if (removed.length) {
    console.log('\n== REMOVED ==');
    for (const s of removed.sort()) console.log(s);
}
if (added.length) {
    console.log('\n== ADDED ==');
    for (const s of added.sort()) console.log(s);
}
if (changedDetails.length) {
    console.log('\n== CHANGED ==');
    for (const d of changedDetails) console.log(d);
}