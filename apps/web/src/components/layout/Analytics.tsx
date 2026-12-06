import { analyticsConfig } from '../../lib/analytics';

/** Renders the analytics script only when it is configured. No cookies. */
export function Analytics() {
  if (!analyticsConfig) return null;
  return (
    <script
      defer
      data-domain={analyticsConfig.domain}
      src={analyticsConfig.src}
    />
  );
}
