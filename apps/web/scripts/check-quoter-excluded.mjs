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
  // Municipality list bundled only with the quoter (rare name: unlikely in marketing copy).
  'San Pedro de los Milagros',
];

// The static .htaccess always allows the Turnstile host in its CSP header. That is
// server configuration, not quoter code, so only this exact pair is exempt: any other
// marker in .htaccess, or this host in any other file, still fails.
const EXEMPT = [{ base: '.htaccess', marker: 'challenges.cloudflare.com' }];

function* walk(dir) {
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) yield* walk(full);
    else if (entry.isFile()) yield full;
    // A static export never contains symlinks: refuse them instead of skipping.
    else throw new Error(`unexpected non-regular file: ${full}`);
  }
}

export function findQuoterMarkers(dir) {
  const hits = [];
  let scanned = 0;
  for (const file of walk(dir)) {
    scanned += 1;
    const text = readFileSync(file).toString('latin1');
    for (const marker of MARKERS) {
      if (
        EXEMPT.some(
          (e) => e.base === path.basename(file) && e.marker === marker,
        )
      )
        continue;
      if (text.includes(marker)) hits.push({ file, marker });
    }
  }
  // An empty or wrong directory would pass trivially: that is a mistake, not a clean build.
  if (scanned === 0) throw new Error(`no files found under ${dir}`);
  return hits;
}

if (process.argv[1] === fileURLToPath(import.meta.url)) {
  const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
  const dir = path.resolve(process.argv[2] ?? path.join(root, 'out'));
  let hits;
  try {
    hits = findQuoterMarkers(dir);
  } catch (e) {
    console.error(`check-quoter-excluded: ${e.message}`);
    process.exit(1);
  }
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
