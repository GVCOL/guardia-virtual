'use client';

import { useInView, useReducedMotion } from 'motion/react';
import { type ReactNode, useEffect, useRef, useState } from 'react';

type RevealProps = { children: ReactNode; delay?: number; className?: string };

/**
 * Fades and slides content in once when it enters the viewport.
 * The server HTML is fully visible (no JS, crawlers, slow connections). After
 * hydration the element is hidden only if it is below the fold and the user
 * has not asked for reduced motion; it then reveals itself on scroll.
 */
export function Reveal({ children, delay = 0, className = '' }: RevealProps) {
  const ref = useRef<HTMLDivElement>(null);
  const reduced = useReducedMotion();
  const inView = useInView(ref, { once: true, margin: '0px 0px -10% 0px' });
  const [armed, setArmed] = useState(false);
  const [ready, setReady] = useState(false);

  useEffect(() => {
    const el = ref.current;
    setReady(true);
    if (!el || reduced) return;
    if (el.getBoundingClientRect().top < window.innerHeight) return;
    setArmed(true);
  }, [reduced]);

  const hidden = armed && !inView && !reduced;
  return (
    <div
      ref={ref}
      data-reveal=""
      data-hydrated={ready ? '' : undefined}
      className={`transition duration-700 ease-out motion-reduce:transition-none ${
        hidden ? 'translate-y-5 opacity-0' : 'translate-y-0 opacity-100'
      } ${className}`}
      style={delay ? { transitionDelay: `${delay}s` } : undefined}
    >
      {children}
    </div>
  );
}
