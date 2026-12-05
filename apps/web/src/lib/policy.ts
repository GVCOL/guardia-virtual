import { POLICY_VERSION } from '#policy-meta';

/**
 * Public path of the privacy policy page (exists only when the quoter is on)
 * and the version users accept. The version comes from scripts/build-policy.mjs:
 * YYYY-MM-DD-<first 8 hex of the policy sha256>.
 */
export const POLICY_PATH = '/politica-de-datos/';
export { POLICY_VERSION };
