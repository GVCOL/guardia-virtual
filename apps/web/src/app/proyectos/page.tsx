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
      <Section className="pb-0 md:pb-0">
        <h1 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          Proyectos
        </h1>
        <p className="mt-3 max-w-2xl text-body-lg text-on-surface-variant">
          Instalaciones realizadas por nosotros en Antioquia.
        </p>
      </Section>
      <Section className="pt-8 md:pt-8">
        {projects.length === 0 ? (
          <ComingSoonBanner
            title="Proyectos próximamente"
            description="Estamos reuniendo fotos y datos de nuestras instalaciones. Mientras tanto, cotice la suya con nosotros."
          />
        ) : (
          <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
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
