#!/usr/bin/env node

import * as esbuild from 'esbuild';
import { appendFileSync, copyFileSync, cpSync, mkdirSync, readFileSync, rmSync, unlinkSync, writeFileSync } from 'fs';
import { glob, globSync } from 'glob';
import { readFile, writeFile } from 'fs/promises';

import chokidar from 'chokidar';
import { execSync } from 'child_process';
import less from 'less';
import stylus from 'stylus';
import path from 'path';

// top level theme files
const LESS_FILES = [
    'themes/compact.less',
    'themes/compact_night.less',
    'themes/light.less',
    'themes/light-high-contrast.less',
    'themes/night_blue.less',
    'themes/night.less',
];

const JS_FILES_INDEX = [
    "src/common.js",
    "src/App.js",
    "src/Article.js",
    "src/CommonDialogs.js",
    "src/Filters.js",
    "src/Feeds.js",
    "src/Headlines.js",
    "src/PluginHost.js",
];

const JS_FILES_PREFS = [
    "src/common.js",
    "src/App.js",
    "src/CommonDialogs.js",
    "src/Filters.js",
    "src/PluginHost.js",
    "src/PrefHelpers.js",
    "src/PrefUsers.js",
];

const JS_FILES_UTILITY = [
    "src/common.js",
    "src/utility.js",
];

function getBuildVersion() {
try {
    const output = execSync('git --no-pager log --pretty=%ct-%h -n1 HEAD', { encoding: 'utf8' }).trim();
    const [ts, shortHash] = output.split('-');
    const commitTs = parseInt(ts);
    const date = new Date(commitTs * 1000);
    const yy = date.getUTCFullYear().toString().slice(-2);
    const mm = String(date.getUTCMonth() + 1).padStart(2, '0');
    return `v${yy}.${mm}-${shortHash}`;
} catch {
    return 'v00.00-unknown';
}
}

async function buildJS() {
    console.log('building js...');

    const indexContent = JS_FILES_INDEX.map((f) => readFileSync(f, 'utf8')).join('\n');
    const prefsContent = JS_FILES_PREFS.map((f) => readFileSync(f, 'utf8')).join('\n');
    const utilityContent = JS_FILES_UTILITY.map((f) => readFileSync(f, 'utf8')).join('\n');

    const CACHE_VERSION = `v${Date.now()}`;
    const BUILD_VERSION = getBuildVersion();

    await esbuild.build({
        stdin: { contents: indexContent, resolveDir: process.cwd(), loader: 'js' },
        bundle: false,
        minify: true,
        outfile: 'js/index.min.js',
        charset: 'utf8',
        define: {
            'BUILD_CACHE_VERSION': JSON.stringify(CACHE_VERSION),
            'BUILD_VERSION': JSON.stringify(BUILD_VERSION),
        },
    });

    await esbuild.build({
        stdin: { contents: prefsContent, resolveDir: process.cwd(), loader: 'js' },
        bundle: false,
        minify: true,
        outfile: 'js/prefs.min.js',
        charset: 'utf8',
        define: {
            'BUILD_CACHE_VERSION': JSON.stringify(CACHE_VERSION),
            'BUILD_VERSION': JSON.stringify(BUILD_VERSION),
        },
    });

    await esbuild.build({
        stdin: { contents: utilityContent, resolveDir: process.cwd(), loader: 'js' },
        bundle: false,
        minify: true,
        outfile: 'js/utility.min.js',
        charset: 'utf8',
        define: {
            'BUILD_CACHE_VERSION': JSON.stringify(CACHE_VERSION),
            'BUILD_VERSION': JSON.stringify(BUILD_VERSION),
        },
    });

    // this minifies the rest which is mostly Dojo modules
    await esbuild.build({
        entryPoints: await glob('src/**/*.js', {"ignore": JS_FILES_INDEX.concat(JS_FILES_PREFS).concat(JS_FILES_UTILITY).concat('src/worker.js') }),
        outdir: 'js',
        bundle: false,
        minify: true,
        charset: 'utf8',
    });

    console.log('creating timestamped js files...');

    // remove stale timestamped files from previous builds
    const oldVersioned = globSync('js/*_v[0-9]*');
    for (const f of oldVersioned) {
        try { unlinkSync(f); } catch { /* ignore */ }
    }

    // also create suffixed filenames for our worker to determine proper replica (a pseudo-atomic build)
    const builtFiles = globSync('js/**/*.js');
    for (const file of builtFiles) {
        const newFileName = `${file}_${CACHE_VERSION}`;
        copyFileSync(file, newFileName);
    }

    console.log('building service worker...');

    const workerContent = readFileSync("src/worker.js");

    let MANIFEST_ASSETS = [
        "lib/dojo/dojo.js",
        "lib/dojo/tt-rss-layer.js"
    ];

    // Add fonts, images, precompiled split JS (mostly for AMD files)
    MANIFEST_ASSETS.push(...globSync('lib/flat-ttrss/fonts/*'));
    MANIFEST_ASSETS.push(...globSync('vendor/mervick/material-design-icons/fonts/*'))
    MANIFEST_ASSETS.push(...globSync('js/**/*.js').map((f) => `${f}_${CACHE_VERSION}`)); // pseudo-atomic
    MANIFEST_ASSETS.push(...globSync('themes/**/*.css'));
    MANIFEST_ASSETS.push(...globSync('images/*'));

    // deduplicate
    MANIFEST_ASSETS = [...new Set(MANIFEST_ASSETS)];

    await esbuild.build({
        stdin: { contents: workerContent, resolveDir: process.cwd(), loader: 'js' },
        bundle: false,
        minify: true,
        outfile: 'worker.js',
        define: {
            'BUILD_CACHE_VERSION': JSON.stringify(CACHE_VERSION),
            'BUILD_MANIFEST_ASSETS': JSON.stringify(MANIFEST_ASSETS),
            'BUILD_VERSION': JSON.stringify(BUILD_VERSION),
        }
    });

    console.log('js build done.');
}

async function buildCSSfile(file, failures) {
    try {
        console.log(`building css file: ${file}...`);

        const source = await readFile(file, 'utf-8');

        const outputFile = file.replace(/\.less$/, '.css');
        const lessResult = await less.render(source, {
            paths: [path.dirname(file)],
            compress: true,
        });

        await writeFile(outputFile, lessResult.css);

    } catch (e) {
        const msg = `css build failed for ${file}: ${e.message || e}`;
        console.warn(msg);
        if (failures) {
            failures.push(msg);
        }
    }
}

// flat theme (lib/flat-ttrss/src) is stylus-based; compile it and map asset urls
// to their runtime locations under lib/flat-ttrss/ (replaces the old in-blob url() surgery)
const FLAT_STYLUS_FILES = [
    'lib/flat-ttrss/src/flat.styl',
    'lib/flat-ttrss/src/flat_rtl.styl',
];

// theme variants: same source, variable overrides appended to the copied tree
// (variables.styl level and dijit_variables.styl level, split by marker)
const FLAT_VARIANTS = [
    { suffix: '', entry: 'flat.styl', variant: null },
    { suffix: '_dark', entry: 'flat.styl', variant: 'lib/flat-ttrss/src/variants/dark.styl' },
    { suffix: '_dark_blue', entry: 'flat.styl', variant: 'lib/flat-ttrss/src/variants/dark_blue.styl' },
];

// plain-css dijit base reset, prepended to each compiled variant (stylus can't
// parse the old IE hacks in it, and it needs no variables)
const FLAT_BASE_CSS = {
    'lib/flat-ttrss/src/flat.styl': ['lib/flat-ttrss/src/flat_dijit.css', 'lib/flat-ttrss/src/flat_dijit_rtl.css'],
    'lib/flat-ttrss/src/flat_rtl.styl': ['lib/flat-ttrss/src/flat_dijit.css', 'lib/flat-ttrss/src/flat_dijit_rtl.css'],
};

function renderStylus(file) {
    return new Promise((resolve, reject) => {
        stylus(readFileSync(file, 'utf8'))
            .set('filename', file)
            .set('paths', [path.resolve('node_modules')])
            .render((err, css) => {
                if (err) {
                    reject(err);
                } else {
                    resolve(css);
                }
            });
    });
}

async function buildFlatCSS(failures) {
    for (const file of FLAT_STYLUS_FILES) {
        try {
            console.log(`building flat theme css: ${file}...`);

            const css = await renderStylus(file);

            const base = (FLAT_BASE_CSS[file] || []).map((f) => readFileSync(f, 'utf-8')).join('\n');

            const outputFile = file.replace(/^lib\/flat-ttrss\/src\//, 'lib/flat-ttrss/build/').replace(/\.styl$/, '.css');
            mkdirSync(path.dirname(outputFile), { recursive: true });

            // stylus emits urls quoted or unquoted depending on source; rewrite all forms
            const fixed = (base + css).replace(
                /url\(\s*(['"]?)(images|fonts)\//g,
                (_m, q, dir) => `url(${q}../lib/flat-ttrss/${dir}/`,
            ).replace(
                /url\(\s*(['"]?)vendor\//g,
                (_m, q) => `url(${q}../vendor/`,
            );

            await writeFile(outputFile, fixed);
        } catch (e) {
            const msg = `flat theme css build failed for ${file}: ${e.message || e}`;
            console.warn(msg);
            if (failures) {
                failures.push(msg);
            }
        }
    }

    for (const { suffix, entry, variant } of FLAT_VARIANTS) {
        try {
            console.log(`building flat theme variant${suffix || ' (light)'}...`);

            let srcDir = 'lib/flat-ttrss/src';
            if (variant) {
                // copy the tree and append the overrides at the right levels
                srcDir = `lib/flat-ttrss/build/variants${suffix}`;
                rmSync(srcDir, { recursive: true, force: true });
                cpSync('lib/flat-ttrss/src', srcDir, { recursive: true });
                const variantSrc = readFileSync(variant, 'utf8');
                const [varOverrides, dijitPart] = variantSrc.split('/* == dijit_variables == */');
                if (dijitPart === undefined) {
                    throw new Error(`variant ${variant} is missing the '/* == dijit_variables == */' marker`);
                }
                const [dijitOverrides, formOverrides] = dijitPart.split('/* == dijit_form_variables == */');
                if (formOverrides === undefined) {
                    throw new Error(`variant ${variant} is missing the '/* == dijit_form_variables == */' marker`);
                }
                // append at end of each variables file: later files derive from these
                // values, and same-file assignments above would win otherwise
                appendFileSync(path.join(srcDir, 'variables.styl'), '\n' + varOverrides.trim() + '\n');
                appendFileSync(path.join(srcDir, 'dijit', 'dijit_variables.styl'), '\n' + dijitOverrides.trim() + '\n');
                if (formOverrides.trim()) {
                    appendFileSync(path.join(srcDir, 'dijit', 'form', 'dijit_form_variables.styl'), '\n' + formOverrides.trim() + '\n');
                }
            }

            const css = await renderStylus(path.join(srcDir, entry));

            let base = FLAT_BASE_CSS['lib/flat-ttrss/src/flat.styl'].map((f) => readFileSync(f, 'utf-8')).join('\n');
            // the base reset carries the light accent; swap it for the variant's
            for (const [from, to] of { _dark: [['#257aa7', '#b87d2c']] }[suffix] || []) {
                base = base.split(from).join(to);
            }
            const outputFile = `lib/flat-ttrss/build/flat${suffix}.css`;

            // stylus emits urls quoted or unquoted depending on source; rewrite all forms
            const fixed = (base + css).replace(
                /url\(\s*(['"]?)(images|fonts)\//g,
                (_m, q, dir) => `url(${q}../lib/flat-ttrss/${dir}/`,
            ).replace(
                /url\(\s*(['"]?)vendor\//g,
                (_m, q) => `url(${q}../vendor/`,
            );

            // the old blobs were minified; keep output size comparable
            const { code } = await esbuild.transform(fixed, { loader: 'css', minify: true });
            await writeFile(outputFile, code);
        } catch (e) {
            const msg = `flat theme variant build failed (flat${suffix}.css): ${e.message || e}`;
            console.warn(msg);
            if (failures) {
                failures.push(msg);
            }
        }
    }
}

// unified day/night stylesheet: derived from the light/night LESS compiles by
// turning every declaration that differs between the two into a custom
// property; :root carries the light value, a prefers-color-scheme media block
// the dark one. !important stays inside the rule, so vendored-base specificity
// is never contested. @font-face rules are left literal (fonts do not vary).
function parseCssRules(css) {
    const out = [];
    const re = /([^{}]+)\{([^{}]*)\}/g;
    let m;
    while ((m = re.exec(css))) {
        out.push({ sel: m[1].trim(), body: m[2], start: m.index, end: m.index + m[0].length });
    }
    return out;
}

// split declarations on semicolons outside quotes/parens (data URIs and
// strings may contain them)
function cssDecls(body) {
    const out = [];
    let cur = '';
    let depth = 0;
    let quote = '';
    for (const ch of body) {
        if (quote) {
            cur += ch;
            if (ch === quote) quote = '';
            continue;
        }
        if (ch === '"' || ch === "'") {
            quote = ch;
            cur += ch;
            continue;
        }
        if (ch === '(' || ch === '[') depth++;
        if (ch === ')' || ch === ']') depth--;
        if (ch === ';' && depth === 0) {
            out.push(cur.trim());
            cur = '';
            continue;
        }
        cur += ch;
    }
    if (cur.trim()) out.push(cur.trim());
    return out.filter(Boolean);
}

async function buildUnifiedCss(failures) {
    try {
        const light = await readFile('themes/light.css', 'utf-8');
        const dark = await readFile('themes/night.css', 'utf-8');
        const lr = parseCssRules(light);
        // selectors may repeat; pair light and dark occurrences in order
        const drQueues = {};
        for (const r of parseCssRules(dark)) {
            (drQueues[r.sel] = drQueues[r.sel] || []).push(r);
        }

        const rootVars = [];
        const mediaVars = [];
        let n = 0;
        let out = light;
        // rewrite right-to-left so earlier offsets stay valid
        for (const r of [...lr].reverse()) {
            const queue = drQueues[r.sel];
            const d = queue && queue.length ? queue.pop() : null;
            if (!d || r.sel.startsWith('@font-face')) continue;
            const dm = {};
            for (const x of cssDecls(d.body)) {
                const i = x.indexOf(':');
                if (i < 0) continue;
                dm[x.slice(0, i).trim()] = x.slice(i + 1).trim().replace(/!important$/i, '').trimEnd();
            }
            const newDecls = cssDecls(r.body).map((x) => {
                const i = x.indexOf(':');
                if (i < 0) return x;
                const prop = x.slice(0, i).trim();
                const val = x.slice(i + 1).trim();
                const imp = /!important$/i.test(val);
                const bare = imp ? val.replace(/!important$/i, '').trimEnd() : val;
                if (dm[prop] !== undefined && dm[prop] !== bare) {
                    n += 1;
                    rootVars.push(`--u${n}:${bare}`);
                    mediaVars.push(`--u${n}:${dm[prop]}`);
                    return `${prop}:var(--u${n})${imp ? '!important' : ''}`;
                }
                return x;
            });
            if (!newDecls.length) continue;
            const bodyStart = out.indexOf('{', r.start) + 1;
            const bodyEnd = out.lastIndexOf('}', r.end - 1);
            out = out.slice(0, bodyStart) + newDecls.join(';') + ';' + out.slice(bodyEnd);
        }

        const unified =
            out +
            `\n:root{${rootVars.join(';')}}` +
            `\n@media (prefers-color-scheme:dark){:root{${mediaVars.join(';')}}}` +
            `\n:root{color-scheme:light dark}`;
        await writeFile('themes/unified.css', unified);
        console.log(`unified css: ${n} custom properties from ${lr.length} rules.`);
    } catch (e) {
        const msg = `unified css build failed: ${e.message || e}`;
        console.warn(msg);
        if (failures) {
            failures.push(msg);
        }
    }
}

async function buildCSS() {
    console.log('building css...');

    const failures = [];
    await buildFlatCSS(failures);
    await Promise.all(LESS_FILES.map((file) => buildCSSfile(file, failures)));
    await buildUnifiedCss(failures);

    if (failures.length > 0) {
        throw new Error(`${failures.length} CSS file(s) failed to build:\n${failures.join('\n')}`);
    }
}

async function build() {
    console.log('performing full build...');

    await buildCSS();
    await buildJS();

    console.log('build done.');
}

await build();

const isWatch = process.argv.includes('--watch') || process.argv.includes('-w');

if (isWatch) {
    console.log('watching for changes...');

    chokidar.watch(['themes/**/*.less', 'lib/flat-ttrss/src/**/*'], { ignoreInitial: true })
        .on('change', (file) => {
            if (LESS_FILES.includes(file) && !file.startsWith('lib/flat-ttrss/'))
                buildCSSfile(file);
            else
                buildCSS();
        });

    chokidar.watch('src/**/*.js', { ignoreInitial: true })
        .on('change', () => { buildJS() });
}
