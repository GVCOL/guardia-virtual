import type { Project } from '../../content/schema';
import { ProjectCard } from '../projects/ProjectCard';
import { Reveal } from '../ui/Reveal';
import { Section } from '../ui/Section';
import { SectionHeader } from '../ui/SectionHeader';

export function ProjectsPreview({ projects }: { projects: Project[] }) {
  if (projects.length === 0) return null;
  return (
    <Section className="bg-surface-container-low">
      <SectionHeader
        eyebrow="Casos reales"
        title="Instalaciones que marcan la diferencia"
        link={{ href: '/proyectos/', label: 'Ver todos los proyectos' }}
      />
      <ul className="grid gap-10 sm:grid-cols-2 md:gap-8 lg:grid-cols-3">
        {projects.slice(0, 3).map((p, i) => (
          <li key={p.slug}>
            <Reveal delay={i * 0.08} className="h-full">
              <ProjectCard project={p} />
            </Reveal>
          </li>
        ))}
      </ul>
    </Section>
  );
}
