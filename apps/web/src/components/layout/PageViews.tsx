'use client';

import { usePathname } from 'next/navigation';
import { useEffect } from 'react';
import { sendHit } from '../../lib/hits';

/** Counts one page view per route change. Renders nothing; off in the showcase build. */
export function PageViews() {
  const pathname = usePathname();
  useEffect(() => {
    sendHit('view', pathname);
  }, [pathname]);
  return null;
}
