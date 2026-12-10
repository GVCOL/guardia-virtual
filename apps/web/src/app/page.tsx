import type { Metadata } from 'next';
import { CtaBand } from '../components/home/CtaBand';
import { Hero } from '../components/home/Hero';
import { ProjectsPreview } from '../components/home/ProjectsPreview';
import { Segments } from '../components/home/Segments';
import { Stats } from '../components/home/Stats';
import { Testimonials } from '../components/home/Testimonials';
import { averageRating, getProjects, getReviews } from '../content/load';
import {
  buildLocalBusinessJsonLd,
  pageMetadata,
  serializeJsonLd,
} from '../lib/seo';

const homeTitle = 'Guardia Virtual | Seguridad electrónica en Antioquia';

export const metadata: Metadata = {
  ...pageMetadata({
    title: homeTitle,
    description:
      'Cámaras de seguridad e internet satelital en Antioquia: venta, instalación y soporte hechos directamente por sus dueños.',
    path: '/',
  }),
  title: { absolute: homeTitle },
};

export default function Home() {
  return (
    <div>
      <script
        type="application/ld+json"
        // biome-ignore lint/security/noDangerouslySetInnerHtml: inline JSON-LD data, not executable; `<` is escaped by serializeJsonLd and the content is built from static config.
        dangerouslySetInnerHTML={{
          __html: serializeJsonLd(
            buildLocalBusinessJsonLd(undefined, averageRating(getReviews())),
          ),
        }}
      />
      <Hero />
      <Segments />
      <Stats />
      <ProjectsPreview projects={getProjects()} />
      <Testimonials reviews={getReviews()} />
      <CtaBand />
    </div>
  );
}
