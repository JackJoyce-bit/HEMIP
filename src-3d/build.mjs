// Compile les sources vers config/assets/js/3d/ (ESM, minifié, avec découpage en blocs).
// Usage : npm install puis npm run build
import { build } from 'esbuild';
import { rm } from 'node:fs/promises';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const here = path.dirname(fileURLToPath(import.meta.url));
const outdir = path.resolve(here, '../config/assets/js/3d');

await rm(outdir, { recursive: true, force: true });

const result = await build({
  entryPoints: { motion: path.join(here, 'src/motion.js') },
  outdir,
  bundle: true,
  splitting: true,
  format: 'esm',
  minify: true,
  target: ['es2020'],
  chunkNames: 'chunks/[name]-[hash]',
  legalComments: 'external',
  metafile: true,
  logLevel: 'info',
});

for (const [file, info] of Object.entries(result.metafile.outputs)) {
  if (file.endsWith('.js')) {
    console.log(`${path.relative(here, path.resolve(here, file))} : ${(info.bytes / 1024).toFixed(0)} Ko`);
  }
}
