import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
  averageRating,
  getProduct,
  getProducts,
  getProjects,
  getReviews,
  getServices,
} from '../src/content/load';

let dir: string;

const product = (o: Record<string, unknown> = {}) => ({
  slug: 'cam-a',
  name: 'Camara A',
  category: 'camara',
  summary: 'Resumen',
  specs: [],
  images: ['/img/a.jpg'],
  draft: false,
  ...o,
});

function write(sub: string, file: string, data: unknown) {
  mkdirSync(join(dir, sub), { recursive: true });
  writeFileSync(join(dir, sub, file), JSON.stringify(data));
}

beforeEach(() => {
  dir = mkdtempSync(join(tmpdir(), 'guardia-content-'));
});
afterEach(() => {
  vi.unstubAllEnvs();
  rmSync(dir, { recursive: true, force: true });
});

describe('content loaders', () => {
  it('excludes drafts and products without images, sorts by name', () => {
    write('products', 'b.json', product({ slug: 'b', name: 'Zeta' }));
    write('products', 'a.json', product({ slug: 'a', name: 'Alfa' }));
    write('products', 'd.json', product({ slug: 'd', draft: true }));
    write('products', 'n.json', product({ slug: 'n', images: [] }));
    expect(getProducts(dir).map((p) => p.slug)).toEqual(['a', 'b']);
    expect(getProduct('b', dir)?.name).toBe('Zeta');
    expect(getProduct('d', dir)).toBeUndefined();
  });

  it('throws on duplicate slug naming both files', () => {
    write('products', 'one.json', product());
    write('products', 'two.json', product());
    expect(() => getProducts(dir)).toThrow(/one\.json[\s\S]*two\.json/);
  });

  it('reports file path and field for a missing name, even in drafts', () => {
    const { name: _n, ...rest } = product({ draft: true });
    write('products', 'bad.json', rest);
    expect(() => getProducts(dir)).toThrow(/bad\.json/);
    expect(() => getProducts(dir)).toThrow(/field "name"/);
  });

  it('rejects unknown keys naming the file and the key', () => {
    write('products', 'typo.json', product({ pricefromCop: 100000 }));
    expect(() => getProducts(dir)).toThrow(/typo\.json/);
    expect(() => getProducts(dir)).toThrow(/pricefromCop/);
  });

  it('rejects unknown keys inside specs', () => {
    write(
      'products',
      's.json',
      product({ specs: [{ label: 'a', value: 'b', extra: 1 }] }),
    );
    expect(() => getProducts(dir)).toThrow(/extra/);
  });

  it('names the file for malformed JSON', () => {
    mkdirSync(join(dir, 'products'), { recursive: true });
    writeFileSync(join(dir, 'products', 'broken.json'), '{ nope');
    expect(() => getProducts(dir)).toThrow(/Invalid JSON in .*broken\.json/);
  });

  it('reads CONTENT_DIR when no directory is passed', () => {
    write('products', 'a.json', product({ slug: 'from-env' }));
    vi.stubEnv('CONTENT_DIR', dir);
    expect(getProducts().map((p) => p.slug)).toEqual(['from-env']);
    expect(getProduct('from-env')?.name).toBe('Camara A');
  });

  it.each([0, -5])('rejects priceFromCop %s', (price) => {
    write('products', 'p.json', product({ priceFromCop: price }));
    expect(() => getProducts(dir)).toThrow(/priceFromCop/);
  });

  it('rejects non url-safe slugs', () => {
    write('products', 'p.json', product({ slug: 'Bad Slug' }));
    expect(() => getProducts(dir)).toThrow(/slug/);
  });

  it('returns empty lists for empty or missing folders', () => {
    mkdirSync(join(dir, 'services'));
    expect(getServices(dir)).toEqual([]);
    expect(getProjects(dir)).toEqual([]);
    expect(getProducts(dir)).toEqual([]);
  });

  it('filters services by draft and projects by draft and images', () => {
    const svc = {
      slug: 's',
      name: 'S',
      summary: 'x',
      steps: ['a'],
      draft: false,
    };
    write('services', 's.json', svc);
    write('services', 'd.json', { ...svc, slug: 'd', draft: true });
    const prj = {
      slug: 'p',
      title: 'P',
      municipio: 'M',
      summary: 'x',
      images: ['/i.jpg'],
      year: 2025,
      draft: false,
    };
    write('projects', 'p.json', prj);
    write('projects', 'q.json', { ...prj, slug: 'q', images: [] });
    expect(getServices(dir).map((s) => s.slug)).toEqual(['s']);
    expect(getProjects(dir).map((p) => p.slug)).toEqual(['p']);
  });

  it('publishes only non-draft reviews with consent, newest first', () => {
    const rev = {
      slug: 'a',
      category: 'hogar',
      rating: 5,
      text: 'Buen trabajo',
      date: '2026-01-01',
      consent: true,
      draft: false,
    };
    write('reviews', 'a.json', rev);
    write('reviews', 'b.json', {
      ...rev,
      slug: 'b',
      date: '2026-03-01',
      rating: 4,
    });
    write('reviews', 'c.json', { ...rev, slug: 'c', draft: true });
    const got = getReviews(dir);
    expect(got.map((r) => r.slug)).toEqual(['b', 'a']);
    expect(averageRating(got)).toEqual({ value: 4.5, count: 2 });
    expect(averageRating([])).toBeUndefined();
  });

  it('rejects a review without consent or with a rating out of range', () => {
    const rev = {
      slug: 'a',
      category: 'hogar',
      rating: 5,
      text: 'x',
      date: '2026-01-01',
      draft: false,
    };
    write('reviews', 'a.json', { ...rev, consent: false });
    expect(() => getReviews(dir)).toThrow(/consent/);
    write('reviews', 'a.json', { ...rev, consent: true, rating: 6 });
    expect(() => getReviews(dir)).toThrow(/rating/);
  });
});
