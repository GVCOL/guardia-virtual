export const FORBIDDEN_MARKERS: {
  label: string;
  test: (l: string) => boolean;
}[];
export function normalizePolicy(text: string): string;
export function policySha256(text: string): string;
export function findForbiddenMarker(
  text: string,
): { marker: string; line: number } | null;
export function assertPublishable(text: string, label?: string): void;
export function isIsoDate(value: string | undefined): boolean;
export function policyVersion(effectiveDate: string, sha256: string): string;
export type ComputedPolicy = {
  text: string;
  sha256: string;
  effectiveDate: string;
  version: string;
};
export function computePolicy(input: {
  text: string;
  effectiveDate: string;
}): ComputedPolicy;
export function apiEntryLine(p: { version: string; sha256: string }): string;
export function renderModules(policy: ComputedPolicy | null): {
  meta: string;
  text: string;
};
export function assertSourceAllowed(i: {
  ci?: string;
  e2e?: string;
  policySource?: string;
  resolved: string;
}): void;
export function resolveEffectiveDate(i: {
  envDate?: string;
  file: string;
  git: (args: string[]) => string;
}): string;
