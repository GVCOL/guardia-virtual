import type { Metadata } from 'next';
import { Button } from '../components/ui/Button';

export const metadata: Metadata = {
  title: 'Página no encontrada',
  description:
    'La página que busca no existe. Vuelva al inicio de Guardia Virtual para ver productos y servicios.',
  robots: { index: false },
};

export default function NotFound() {
  return (
    <div className="flex min-h-[60vh] flex-col items-center justify-center gap-4 px-margin text-center">
      <p className="text-label-sm uppercase text-primary">Error 404</p>
      <h1 className="text-headline-lg-mobile font-semibold text-on-surface md:text-headline-lg">
        Página no encontrada
      </h1>
      <p className="max-w-md text-body-md text-on-surface-variant">
        Es posible que el enlace haya cambiado. Puede volver al inicio, ver
        nuestros productos o cotizar su instalación.
      </p>
      <div className="mt-2 flex flex-col gap-3 sm:flex-row">
        <Button href="/">Volver al inicio</Button>
        <Button href="/productos/" variant="secondary">
          Ver productos
        </Button>
        <Button href="/cotizar/" variant="secondary">
          Cotizar
        </Button>
      </div>
    </div>
  );
}
