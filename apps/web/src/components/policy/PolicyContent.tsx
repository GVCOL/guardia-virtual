import type { ReactNode } from 'react';
import { type Inline, parseBlocks, parseInline } from '../../lib/markdown';

const linkClass =
  'text-primary underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary';

function renderInline(nodes: Inline[]): ReactNode {
  return nodes.map((n, i) => {
    const key = `${n.type}-${i}`;
    switch (n.type) {
      case 'text':
        return n.value;
      case 'strong':
        return <strong key={key}>{renderInline(n.children)}</strong>;
      case 'em':
        return <em key={key}>{renderInline(n.children)}</em>;
      case 'code':
        return <code key={key}>{n.value}</code>;
      case 'link':
        return (
          <a
            key={key}
            href={n.href}
            className={linkClass}
            {...(n.href.startsWith('https:') && {
              rel: 'noopener noreferrer',
            })}
          >
            {renderInline(n.children)}
          </a>
        );
      default:
        return null;
    }
  });
}

const inline = (text: string) => renderInline(parseInline(text));

/** Renders the policy Markdown as React elements (no raw HTML anywhere). */
export function PolicyContent({ markdown }: { markdown: string }) {
  return (
    <>
      {parseBlocks(markdown).map((b, i) => {
        const key = `${b.type}-${i}`;
        switch (b.type) {
          case 'heading': {
            const props = { id: b.id };
            const text = inline(b.text);
            if (b.level === 1)
              return (
                <h1
                  key={key}
                  {...props}
                  className="text-headline-lg-mobile text-on-surface md:text-headline-lg"
                >
                  {text}
                </h1>
              );
            if (b.level === 2)
              return (
                <h2
                  key={key}
                  {...props}
                  className="mt-10 text-headline-md text-on-surface"
                >
                  {text}
                </h2>
              );
            if (b.level === 3)
              return (
                <h3
                  key={key}
                  {...props}
                  className="mt-6 text-headline-sm text-on-surface"
                >
                  {text}
                </h3>
              );
            return (
              <h4
                key={key}
                {...props}
                className="mt-4 text-label-md text-on-surface"
              >
                {text}
              </h4>
            );
          }
          case 'paragraph':
            return (
              <p
                key={key}
                className="mt-4 text-body-md text-on-surface-variant"
              >
                {inline(b.text)}
              </p>
            );
          case 'list': {
            const Tag = b.ordered ? 'ol' : 'ul';
            return (
              <Tag
                key={key}
                className={`mt-4 space-y-1 pl-6 text-body-md text-on-surface-variant ${b.ordered ? 'list-decimal' : 'list-disc'}`}
              >
                {b.items.map((it, j) => (
                  // biome-ignore lint/suspicious/noArrayIndexKey: static list, never reordered
                  <li key={`${key}-${j}`}>{inline(it)}</li>
                ))}
              </Tag>
            );
          }
          case 'rule':
            return <hr key={key} className="my-8 border-outline-variant" />;
          default:
            return null;
        }
      })}
    </>
  );
}
