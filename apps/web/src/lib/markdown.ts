/**
 * Tiny, safe Markdown subset for the policy: headings (#..####), paragraphs,
 * bullet and numbered lists, bold, italic, inline code, links and `---`.
 * For trusted, lawyer-reviewed input only (not a general Markdown parser).
 * It produces a data tree, never HTML: React escapes every text node, so raw
 * HTML in the source is shown as text.
 */

export type Inline =
  | { type: 'text'; value: string }
  | { type: 'strong'; children: Inline[] }
  | { type: 'em'; children: Inline[] }
  | { type: 'code'; value: string }
  | { type: 'link'; href: string; children: Inline[] };

export type Block =
  | { type: 'heading'; level: 1 | 2 | 3 | 4; text: string; id: string }
  | { type: 'paragraph'; text: string }
  | { type: 'list'; ordered: boolean; items: string[] }
  | { type: 'rule' };

/** https:, mailto: and site-relative links only; anything else is dropped. */
export function safeHref(raw: string): string | null {
  const href = raw.trim();
  if (href !== raw || href === '') return null;
  // biome-ignore lint/suspicious/noControlCharactersInRegex: reject control chars
  if (/[\u0000- \u007f\\]/.test(href)) return null;
  if (href.startsWith('/')) return href.startsWith('//') ? null : href;
  if (/^https:\/\/[^/]/i.test(href)) return href;
  if (/^mailto:[^/]/i.test(href)) return href;
  return null;
}

function push(out: Inline[], node: Inline) {
  const last = out[out.length - 1];
  if (node.type === 'text' && last?.type === 'text') {
    last.value += node.value;
  } else {
    out.push(node);
  }
}

export function parseInline(src: string): Inline[] {
  const out: Inline[] = [];
  let i = 0;
  while (i < src.length) {
    const c = src[i];
    if (c === '`') {
      const end = src.indexOf('`', i + 1);
      if (end > i + 1) {
        push(out, { type: 'code', value: src.slice(i + 1, end) });
        i = end + 1;
        continue;
      }
    } else if (c === '[') {
      const mid = src.indexOf('](', i + 1);
      const end = mid > -1 ? src.indexOf(')', mid + 2) : -1;
      const label = mid > -1 ? src.slice(i + 1, mid) : '';
      if (end > -1 && label !== '' && !label.includes('[')) {
        const href = safeHref(src.slice(mid + 2, end));
        const children = parseInline(label);
        if (href) push(out, { type: 'link', href, children });
        else for (const n of children) push(out, n);
        i = end + 1;
        continue;
      }
    } else if (src.startsWith('**', i)) {
      let j = src.indexOf('**', i + 2);
      // In a run of stars close on the last two, so `**a *b***` nests.
      while (j > -1 && src[j + 2] === '*') j += 1;
      if (j > i + 2) {
        push(out, {
          type: 'strong',
          children: parseInline(src.slice(i + 2, j)),
        });
        i = j + 2;
        continue;
      }
    } else if (c === '*') {
      let j = i + 1;
      while (j < src.length && !(src[j] === '*' && src[j + 1] !== '*')) {
        j += src[j] === '*' ? 2 : 1;
      }
      const inner = src.slice(i + 1, j);
      if (j < src.length && inner !== '' && inner.trim() === inner) {
        push(out, { type: 'em', children: parseInline(inner) });
        i = j + 1;
        continue;
      }
    }
    push(out, { type: 'text', value: c });
    i += 1;
  }
  return out;
}

function slug(text: string): string {
  const s = text
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
  return s || 'seccion';
}

/** Plain text of a heading (no inline markers). */
function plain(text: string): string {
  return text.replace(/[*`]/g, '').replace(/\[([^\]]*)\]\([^)]*\)/g, '$1');
}

export function parseBlocks(markdown: string): Block[] {
  const lines = markdown.replace(/\r\n?/g, '\n').split('\n');
  const blocks: Block[] = [];
  const used = new Map<string, number>();
  let para: string[] = [];
  let list: { ordered: boolean; items: string[] } | null = null;

  const flush = () => {
    if (para.length) blocks.push({ type: 'paragraph', text: para.join(' ') });
    if (list) blocks.push({ type: 'list', ...list });
    para = [];
    list = null;
  };

  for (const line of lines) {
    const heading = /^(#{1,4}) +(.+?) *#*$/.exec(line);
    const bullet = /^[-*] +(.+)$/.exec(line);
    const numbered = /^\d+[.)] +(.+)$/.exec(line);
    if (line.trim() === '') {
      flush();
    } else if (/^ {0,3}(-{3,}|\*{3,}|_{3,}) *$/.test(line)) {
      flush();
      blocks.push({ type: 'rule' });
    } else if (heading) {
      flush();
      const text = heading[2];
      const base = slug(plain(text));
      const n = used.get(base) ?? 0;
      used.set(base, n + 1);
      blocks.push({
        type: 'heading',
        level: heading[1].length as 1 | 2 | 3 | 4,
        text,
        id: n === 0 ? base : `${base}-${n + 1}`,
      });
    } else if (bullet || numbered) {
      const ordered = !bullet;
      if (list && list.ordered !== ordered) flush();
      if (para.length) flush();
      list ??= { ordered, items: [] };
      list.items.push((bullet ?? numbered)?.[1] ?? '');
    } else if (list && /^\s+\S/.test(line)) {
      list.items[list.items.length - 1] += ` ${line.trim()}`;
    } else {
      if (list) flush();
      para.push(line.trim());
    }
  }
  flush();
  return blocks;
}
