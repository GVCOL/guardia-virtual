import type { Metadata } from 'next';
import { CtaBand } from '../../components/home/CtaBand';
import { ProjectCard } from '../../components/projects/ProjectCard';
import { ReviewCard } from '../../components/projects/ReviewCard';
import { ReviewLoader } from '../../components/reviews/ReviewLoader';
import { ComingSoonBanner } from '../../components/ui/ComingSoonBanner';
import { Section } from '../../components/ui/Section';
import { getProjects, getReviews } from '../../content/load';
import { pageMetadata } from '../../lib/seo';

export const metadata: Metadata = pageMetadata({
  title: 'Proyectos de instalación en Antioquia',
  description:
    'Instalaciones de seguridad y conectividad realizadas por Guardia Virtual en municipios de Antioquia.',
  path: '/proyectos/',
});

export default function ProjectsPage() {
  const projects = getProjects();
  const reviews = getReviews();
  return (
    <div>
      <section className="mx-auto max-w-3xl px-margin pt-16 pb-4 text-center md:px-margin-desktop md:pt-24">
        <h1 className="text-display-hero-mobile text-on-surface md:text-display-hero">
          Proyectos
        </h1>
        <p className="mt-4 text-body-lg text-on-surface-variant">
          Trabajos que instalamos en Antioquia.
        </p>
      </section>
      <Section className="pt-8 md:pt-8">
        {projects.length === 0 ? (
          <ComingSoonBanner
            title="Proyectos próximamente"
            description="Estamos reuniendo fotos y datos de nuestras instalaciones. Mientras tanto, cotice la suya con nosotros."
          />
        ) : (
          <ul className="grid gap-10 sm:grid-cols-2 md:gap-8 lg:grid-cols-3">
            {projects.map((p) => (
              <li key={p.slug}>
                <ProjectCard project={p} />
              </li>
            ))}
          </ul>
        )}
      </Section>
      {reviews.length > 0 && (
        <Section
          id="resenas"
          title="Lo que dicen nuestros clientes"
          className="pt-8 md:pt-8"
        >
          <ul className="grid gap-6 md:grid-cols-3">
            {reviews.map((r) => (
              <li key={r.slug}>
                <ReviewCard review={r} />
              </li>
            ))}
          </ul>
        </Section>
      )}
      <ReviewLoader />
      {projects.length > 0 && <CtaBand />}
    </div>
  );
}
