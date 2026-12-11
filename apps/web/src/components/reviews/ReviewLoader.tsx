'use client';

import { ReviewEntry } from '#review-entry';

/** Resolves to the real review form only in the build where the quoter is enabled. */
export function ReviewLoader() {
  return <ReviewEntry />;
}
