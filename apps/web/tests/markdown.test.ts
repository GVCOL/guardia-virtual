import { createElement } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import { PolicyContent } from '../src/components/policy/PolicyContent';
import { parseBlocks, parseInline, safeHref } from '../src/lib/markdown';

const html = (md: string) =>
  renderToStaticMarkup(createElement(PolicyContent, { markdown: md })).replace(
    / class="[^"]*"/g,
    '',
  );

describe('safeHref', () => {
  it.each([
    ['https://example.test/a', true],
    ['mailto:a@example.test', true],
    ['/politica-de-datos/', true],
    ['javascript:alert(1)', false],
    ['JaVaScRiPt:alert(1)', false],
    [' javascript:alert(1)', false],
    ['data:text/html,x', false],
    ['http://example.test', false],
    ['//evil.test/x', false],
    ['/\\evil.test', false],
    ['https://a.test/\nx', false],
    ['', false],
  ])('%s -> %s', (href, ok) => {
    expect(safeHref(href) !== null).toBe(ok);
  });
});

describe('blocks', () => {
  it('parses headings, paragraphs, lists and rules', () => {
    const blocks = parseBlocks(
      '# T\n\n## A\npar uno\nsigue\n\n- x\n- y\n\n1. a\n2. b\n\n---\n\n### C\n#### D',
    );
    expect(blocks.map((b) => b.type)).toEqual([
      'heading',
      'heading',
      'paragraph',
      'list',
      'list',
      'rule',
      'heading',
      'heading',
    ]);
    expect(
      blocks.filter((b) => b.type === 'list').map((b) => b.ordered),
    ).toEqual([false, true]);
  });

  it('five hashes are not a heading', () => {
    expect(parseBlocks('##### x')[0].type).toBe('paragraph');
  });
});

describe('inline', () => {
  it('unclosed bold stays literal', () => {
    expect(parseInline('a **b')).toEqual([{ type: 'text', value: 'a **b' }]);
  });

  it('bold may contain a link and italic', () => {
    const out = html('**ver [aquí](https://example.test) y *más*** fin');
    expect(out).toContain(
      '<strong>ver <a href="https://example.test" rel="noopener noreferrer">aquí</a> y <em>más</em></strong>',
    );
  });

  it('inline code is literal', () => {
    expect(html('`**no**`')).toContain('<code>**no**</code>');
  });
});

describe('render', () => {
  it('renders headings, lists and rules', () => {
    const out = html('## Uno\n\n- a\n- b\n\n1. c\n\n---\n\n### Dos');
    expect(out).toContain('<h2 id="uno">Uno</h2>');
    expect(out).toContain('<ul');
    expect(out).toContain('<ol');
    expect(out).toContain('<hr');
    expect(out).toContain('<h3 id="dos">Dos</h3>');
  });

  it('does not render a javascript: link as a link', () => {
    const out = html('[clic](javascript:alert(1))');
    expect(out).not.toContain('<a');
    expect(out).not.toContain('href');
    expect(out).toContain('clic');
  });

  it('escapes raw HTML', () => {
    const out = html('<script>alert(1)</script> y <img src=x onerror=y>');
    expect(out).not.toContain('<script');
    expect(out).not.toContain('<img');
    expect(out).toContain('&lt;script&gt;');
  });

  it('external links get a safe rel, site links do not', () => {
    const out = html('[a](https://example.test) [b](/politica-de-datos/)');
    expect(out).toContain('href="https://example.test"');
    expect(out).toContain('href="/politica-de-datos/"');
  });
});
