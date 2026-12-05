import type { Metadata } from 'next';
import { CtaBand } from '../components/home/CtaBand';
import { FeaturedProducts } from '../components/home/FeaturedProducts';
import { Hero } from '../components/home/Hero';
import { ServicesPreview } from '../components/home/ServicesPreview';
import { TrustPoints } from '../components/home/TrustPoints';
import {
  buildLocalBusinessJsonLd,
  pageMetadata,
  serializeJsonLd,
} from '../lib/seo';

export const metadata: Metadata = {
  ...pageMetadata({
    title: 'Guardia Virtual',
    description:
      'Cámaras de seguridad e internet satelital en Antioquia: venta, instalación y soporte hechos directamente por sus dueños.',
    path: '/',
  }),
  title: { absolute: 'Guardia Virtual | Seguridad electrónica en Antioquia' },
};

export default function Home() {
  return (
    <main>
      <script
        type="application/ld+json"
        // biome-ignore lint/security/noDangerouslySetInnerHtml: inline JSON-LD data, not executable; `<` is escaped by serializeJsonLd and the content is built from static config.
        dangerouslySetInnerHTML={{
          __html: serializeJsonLd(buildLocalBusinessJsonLd()),
        }}
      />
      <Hero />
      <TrustPoints />
      <ServicesPreview />
      <FeaturedProducts />
      <CtaBand />
    </main>
  );
}
