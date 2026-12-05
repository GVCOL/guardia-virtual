export function imageWidths(width: number): number[];
export function optimizeImages(options?: {
  srcDir?: string;
  outDir?: string;
}): Promise<Record<string, { width: number; height: number; blur: string }>>;
