export const FORBIDDEN_MARKERS: string[];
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
