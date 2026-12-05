import type { Metadata } from 'next';

export const metadata: Metadata = {
  title: 'Página no encontrada',
  description:
    'La página que busca no existe. Vuelva al inicio de Guardia Virtual para ver productos y servicios.',
  robots: { index: false },
};

export default function NotFound() {
  return (
    <main className="flex min-h-[60vh] flex-col items-center justify-center gap-4 px-margin text-center">
      <h1 className="text-headline-lg font-semibold text-on-surface">
        Página no encontrada
      </h1>
      <a href="/" className="text-label-md text-primary underline">
        Volver al inicio
      </a>
    </main>
  );
}
