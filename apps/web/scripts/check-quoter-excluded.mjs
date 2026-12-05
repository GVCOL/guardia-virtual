// Falla (exit 1) si algun archivo del export contiene codigo o contenido del
// cotizador. Uso: node scripts/check-quoter-excluded.mjs [directorio]
// Por defecto revisa apps/web/out. Solo lista archivo y marcador, nunca contenido.
import { readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

export const MARKERS = [
  'gv-quoter-flow-v1',
  'challenges.cloudflare.com',
  'installPerCameraCop',
  '/politica-de-datos/',
  'Sabaneta',
];

function* walk(dir) {
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) yield* walk(full);
    else if (entry.isFile()) yield full;
  }
}

export function findQuoterMarkers(dir) {
  const hits = [];
  for (const file of walk(dir)) {
    const text = readFileSync(file).toString('latin1');
    for (const marker of MARKERS) {
      if (text.includes(marker)) hits.push({ file, marker });
    }
  }
  return hits;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
  const dir = path.resolve(process.argv[2] ?? path.join(root, 'out'));
  const hits = findQuoterMarkers(dir);
  if (hits.length > 0) {
    for (const { file, marker } of hits) {
      console.error(
        `${path.relative(process.cwd(), file)}: contains ${marker}`,
      );
    }
    console.error(
      `Quoter code found in ${hits.length} place(s) of a build with the quoter disabled`,
    );
    process.exit(1);
  }
  console.log(`OK: no quoter markers under ${dir}`);
}
