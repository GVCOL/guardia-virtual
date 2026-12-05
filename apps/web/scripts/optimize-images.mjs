import { mkdir, readdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';

const WIDTHS = [480, 960, 1600];
const EXTENSIONS = new Set(['.jpg', '.jpeg', '.png']);
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

async function walk(dir) {
  let entries;
  try {
    entries = await readdir(dir, { withFileTypes: true });
  } catch (error) {
    if (error.code === 'ENOENT') return [];
    throw error;
  }
  const files = [];
  for (const entry of entries) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) files.push(...(await walk(full)));
    else if (EXTENSIONS.has(path.extname(entry.name).toLowerCase()))
      files.push(full);
  }
  return files.sort();
}

export function imageWidths(width) {
  const widths = WIDTHS.filter((w) => w <= width);
  return widths.length > 0 ? widths : [width];
}

export async function optimizeImages({
  srcDir = path.join(root, 'images-src'),
  outDir = path.join(root, 'public', 'img'),
} = {}) {
  await mkdir(outDir, { recursive: true });
  const manifest = {};
  const sources = {};
  for (const file of await walk(srcDir)) {
    const rel = path.relative(srcDir, file).split(path.sep).join('/');
    const name = rel.slice(0, rel.length - path.extname(rel).length);
    if (!/^[a-z0-9/_-]+$/.test(name)) {
      throw new Error(
        `optimize-images: "${rel}" has an unsafe name; rename it using only a-z, 0-9, "-", "_" and "/" (no spaces, uppercase or non-ASCII).`,
      );
    }
    if (sources[name]) {
      throw new Error(
        `optimize-images: duplicate image name "${name}" from "${sources[name]}" and "${rel}". Rename one of them.`,
      );
    }
    sources[name] = rel;
    const meta = await sharp(file).metadata();
    // EXIF orientation 5-8 swaps the axes; outputs are produced with rotate().
    const swap = (meta.orientation ?? 1) >= 5;
    const width = swap ? meta.height : meta.width;
    const height = swap ? meta.width : meta.height;
    const target = path.join(outDir, name);
    await mkdir(path.dirname(target), { recursive: true });
    for (const w of imageWidths(width)) {
      const resized = () => sharp(file).rotate().resize({ width: w });
      await resized().avif({ quality: 50 }).toFile(`${target}-${w}.avif`);
      await resized().webp({ quality: 75 }).toFile(`${target}-${w}.webp`);
    }
    const blur = await sharp(file)
      .rotate()
      .resize({ width: 16 })
      .webp({ quality: 40 })
      .toBuffer();
    manifest[name] = {
      width,
      height,
      blur: `data:image/webp;base64,${blur.toString('base64')}`,
    };
  }
  await writeFile(
    path.join(outDir, 'manifest.json'),
    `${JSON.stringify(manifest, null, 2)}\n`,
  );
  return manifest;
}

if (
  process.argv[1] &&
  path.resolve(process.argv[1]) === fileURLToPath(import.meta.url)
) {
  // IMAGES_SRC_DIR / IMAGES_OUT_DIR override the default folders (fixtures build).
  const manifest = await optimizeImages({
    ...(process.env.IMAGES_SRC_DIR && {
      srcDir: path.resolve(process.env.IMAGES_SRC_DIR),
    }),
    ...(process.env.IMAGES_OUT_DIR && {
      outDir: path.resolve(process.env.IMAGES_OUT_DIR),
    }),
  });
  console.log(
    `optimize-images: ${Object.keys(manifest).length} image(s) processed`,
  );
}
