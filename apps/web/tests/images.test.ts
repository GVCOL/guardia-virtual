import {
  existsSync,
  mkdirSync,
  mkdtempSync,
  readFileSync,
  writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import sharp from 'sharp';
import { afterEach, beforeAll, describe, expect, it } from 'vitest';
import {
  optimizeImages,
  imageWidths as scriptWidths,
} from '../scripts/optimize-images.mjs';
import { Picture } from '../src/components/ui/Picture';
import { imageWidths } from '../src/lib/images';

const WIDTHS = [480, 960, 1600];

async function makeJpg(file: string, width: number, height: number) {
  mkdirSync(path.dirname(file), { recursive: true });
  await sharp({
    create: { width, height, channels: 3, background: '#3366aa' },
  })
    .jpeg()
    .toFile(file);
}

function tmp() {
  return mkdtempSync(path.join(tmpdir(), 'gv-img-'));
}

describe('optimizeImages', () => {
  it('generates 3 widths in AVIF and WebP plus a manifest entry', async () => {
    const dir = tmp();
    const srcDir = path.join(dir, 'src');
    const outDir = path.join(dir, 'out');
    await makeJpg(path.join(srcDir, 'fixture.jpg'), 2000, 1000);
    await optimizeImages({ srcDir, outDir });
    for (const w of WIDTHS)
      for (const ext of ['avif', 'webp'])
        expect(existsSync(path.join(outDir, `fixture-${w}.${ext}`))).toBe(true);
    const manifest = JSON.parse(
      readFileSync(path.join(outDir, 'manifest.json'), 'utf8'),
    );
    expect(manifest.fixture.width).toBe(2000);
    expect(manifest.fixture.height).toBe(1000);
    expect(manifest.fixture.blur).toMatch(/^data:image\//);
  });

  it('writes an empty manifest for an empty source dir', async () => {
    const dir = tmp();
    const srcDir = path.join(dir, 'src');
    mkdirSync(srcDir);
    writeFileSync(path.join(srcDir, '.gitkeep'), '');
    const outDir = path.join(dir, 'out');
    await optimizeImages({ srcDir, outDir });
    expect(
      JSON.parse(readFileSync(path.join(outDir, 'manifest.json'), 'utf8')),
    ).toEqual({});
  });

  it('does not upscale narrow sources and supports nested folders', async () => {
    const dir = tmp();
    const srcDir = path.join(dir, 'src');
    const outDir = path.join(dir, 'out');
    await makeJpg(path.join(srcDir, 'team', 'narrow.jpg'), 400, 300);
    await optimizeImages({ srcDir, outDir });
    for (const ext of ['avif', 'webp']) {
      expect(existsSync(path.join(outDir, 'team', `narrow-400.${ext}`))).toBe(
        true,
      );
      expect(existsSync(path.join(outDir, 'team', `narrow-480.${ext}`))).toBe(
        false,
      );
    }
    const manifest = JSON.parse(
      readFileSync(path.join(outDir, 'manifest.json'), 'utf8'),
    );
    expect(manifest['team/narrow']).toMatchObject({ width: 400, height: 300 });
  });

  it('uses the EXIF-oriented size in the manifest', async () => {
    const dir = tmp();
    const srcDir = path.join(dir, 'src');
    const outDir = path.join(dir, 'out');
    mkdirSync(srcDir, { recursive: true });
    await sharp({
      create: { width: 1000, height: 600, channels: 3, background: '#aa3366' },
    })
      .jpeg()
      .withMetadata({ orientation: 6 })
      .toFile(path.join(srcDir, 'portrait.jpg'));
    await optimizeImages({ srcDir, outDir });
    const manifest = JSON.parse(
      readFileSync(path.join(outDir, 'manifest.json'), 'utf8'),
    );
    expect(manifest.portrait).toMatchObject({ width: 600, height: 1000 });
    const meta = await sharp(path.join(outDir, 'portrait-480.webp')).metadata();
    expect(meta.width).toBe(480);
    expect(meta.height).toBe(800);
  });

  it('throws on duplicate names naming both files', async () => {
    const dir = tmp();
    const srcDir = path.join(dir, 'src');
    await makeJpg(path.join(srcDir, 'a.jpg'), 100, 100);
    await sharp({
      create: { width: 100, height: 100, channels: 3, background: '#fff' },
    })
      .png()
      .toFile(path.join(srcDir, 'a.png'));
    await expect(
      optimizeImages({ srcDir, outDir: path.join(dir, 'out') }),
    ).rejects.toThrow(/a\.jpg.*a\.png|a\.png.*a\.jpg/s);
  });

  it('rejects unsafe source names', async () => {
    const dir = tmp();
    const srcDir = path.join(dir, 'src');
    await makeJpg(path.join(srcDir, 'My Photo.JPG'), 100, 100);
    await expect(
      optimizeImages({ srcDir, outDir: path.join(dir, 'out') }),
    ).rejects.toThrow(/My Photo\.JPG.*rename/s);
  });

  it('keeps imageWidths in sync with the optimizer', () => {
    for (const w of [2000, 700, 400])
      expect(imageWidths(w)).toEqual(scriptWidths(w));
    expect(imageWidths(2000)).toEqual(WIDTHS);
    expect(imageWidths(700)).toEqual([480]);
    expect(imageWidths(400)).toEqual([400]);
  });
});

describe('Picture', () => {
  beforeAll(() => {
    const dir = tmp();
    const file = path.join(dir, 'manifest.json');
    writeFileSync(
      file,
      JSON.stringify({
        wide: {
          width: 2000,
          height: 1000,
          blur: 'data:image/webp;base64,AAAA',
        },
        small: { width: 400, height: 300, blur: 'data:image/webp;base64,BBBB' },
      }),
    );
    process.env.MANIFEST_PATH = file;
  });
  afterEach(() => undefined);

  const render = (props: Record<string, unknown>) =>
    renderToStaticMarkup(createElement(Picture, props as never));

  it('renders sources, fallback, dimensions and lazy loading', () => {
    const html = render({ name: 'wide', alt: 'A view', sizes: '100vw' });
    expect(html).toContain('type="image/avif"');
    expect(html).toContain('/img/wide-480.avif 480w');
    expect(html).toContain('/img/wide-1600.webp 1600w');
    expect(html).toContain('src="/img/wide-1600.webp"');
    expect(html).toContain('width="2000"');
    expect(html).toContain('height="1000"');
    expect(html).toContain('loading="lazy"');
    expect(html).toContain('decoding="async"');
    expect(html).toContain('alt="A view"');
    expect(html).toContain('background-image:url(');
    expect(html).toContain('background-size:cover');
  });

  it('lists only existing widths', () => {
    const html = render({ name: 'small', alt: 'Small', sizes: '100vw' });
    expect(html).toContain('/img/small-400.webp 400w');
    expect(html).not.toContain('480w');
  });

  it('uses eager loading and high priority when priority is set', () => {
    const html = render({
      name: 'wide',
      alt: 'Hero',
      sizes: '100vw',
      priority: true,
    });
    expect(html).toContain('loading="eager"');
    expect(html.toLowerCase()).toContain('fetchpriority="high"');
  });

  it('throws a clear error for an unknown image', () => {
    expect(() => render({ name: 'nope', alt: 'x', sizes: '100vw' })).toThrow(
      /Picture: image "nope" not found in manifest\. Add it to images-src\//,
    );
  });

  it('rejects an empty alt', () => {
    expect(() => render({ name: 'wide', alt: '', sizes: '100vw' })).toThrow(
      /alt/,
    );
  });

  it('requires alt at type level', () => {
    // @ts-expect-error alt is required
    const props: Parameters<typeof Picture>[0] = {
      name: 'wide',
      sizes: '100vw',
    };
    expect(props).toBeDefined();
  });
});
