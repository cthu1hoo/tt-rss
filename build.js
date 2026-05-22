#!/usr/bin/env node

import * as esbuild from 'esbuild';
import { readFile, writeFile } from 'fs/promises';

import chokidar from 'chokidar';
import cssnano from 'cssnano';
import { glob } from 'glob';
import less from 'less';
import path from 'path';
import postcss from 'postcss';

// top level theme files
const LESS_FILES = [
  'themes/compact.less',
  'themes/compact_night.less',
  'themes/light.less',
  'themes/light-high-contrast.less',
  'themes/night_blue.less',
  'themes/night.less',
];

async function buildJS() {
	console.log('building js...');

	await esbuild.build({
		entryPoints: await glob('src/**/*.js'),
		outdir: 'js',
		bundle: false,
		minify: true,
		charset: 'utf8',
  });

  console.log('js build done.');
}

async function buildCSSfile(file) {
	try {
		console.log(`building css file: ${file}...`);

		const source = await readFile(file, 'utf-8');

		const lessResult = await less.render(source, {
			paths: [path.dirname(file)]
		});

		const outputFile = file.replace(/\.less$/, '.css');
		const minified = await postcss([cssnano]).process(lessResult.css, { from: outputFile });

		await writeFile(outputFile, minified.css);

	} catch (e) {
		console.warn(`css build failed for ${file}: `, e.message || e);
	}
}

async function buildCSS() {
	console.log('building css...');

	await Promise.all(LESS_FILES.map((file) => buildCSSfile(file)));
}

async function build() {
	console.log('performing full build...');

	await buildJS();
	await buildCSS();

	console.log('build done.');
}

build();

const isWatch = process.argv.includes('--watch') || process.argv.includes('-w');

if (isWatch) {
	console.log('watching for changes...');

	const lessWatcher = chokidar.watch('themes/**/*.less', { ignoreInitial: true });
	const jsWatcher = chokidar.watch('src/**/*.js', { ignoreInitial: true });

	lessWatcher.on('change', (file) => {
		if (LESS_FILES.includes(file))
			buildCSSfile(file);
		else
			buildCSS();
	});

	jsWatcher.on('change', () => { buildJS() });
}
