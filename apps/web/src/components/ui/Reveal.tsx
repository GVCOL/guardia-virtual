'use client';

import { useInView, useReducedMotion } from 'motion/react';
import { type ReactNode, useEffect, useRef, useState } from 'react';

type Variant = 'up' | 'left' | 'right' | 'zoom';

type RevealProps = {
  children: ReactNode;
  delay?: number;
  className?: string;
  /** Direction the content enters from. Defaults to 'up'. */
  variant?: Variant;
};

const hiddenClass: Record<Variant, string> = {
  up: 'translate-y-5 opacity-0',
  left: '-translate-x-8 opacity-0',
  right: 'translate-x-8 opacity-0',
  zoom: 'scale-95 opacity-0',
};
const shownClass: Record<Variant, string> = {
  up: 'translate-y-0 opacity-100',
  left: 'translate-x-0 opacity-100',
  right: 'translate-x-0 opacity-100',
  zoom: 'scale-100 opacity-100',
};

/**
 * Fades and slides content in once when it enters the viewport.
 * The server HTML is fully visible (no JS, crawlers, slow connections). After
 * hydration the element is hidden only if it is below the fold and the user
 * has not asked for reduced motion; it then reveals itself on scroll.
 */
export function Reveal({
  children,
  delay = 0,
  className = '',
  variant = 'up',
}: RevealProps) {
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
        hidden ? hiddenClass[variant] : shownClass[variant]
      } ${className}`}
      style={delay ? { transitionDelay: `${delay}s` } : undefined}
    >
      {children}
    </div>
  );
}
