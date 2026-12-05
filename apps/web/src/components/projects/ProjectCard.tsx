import type { Project } from '../../content/schema';
import { PinIcon } from '../home/Icons';
import { Picture } from '../ui/Picture';

export function ProjectCard({ project }: { project: Project }) {
  return (
    <article
      data-project-card
      className="flex h-full flex-col overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest"
    >
      <div className="aspect-[4/3] w-full overflow-hidden bg-surface-container [&_img]:h-full [&_img]:w-full [&_img]:object-cover">
        <Picture
          name={project.images[0]}
          alt={project.title}
          sizes="(min-width: 1024px) 360px, (min-width: 640px) 45vw, 100vw"
        />
      </div>
      <div className="flex flex-1 flex-col gap-2 p-6">
        <p className="flex items-center gap-2 text-label-md text-primary">
          <PinIcon />
          <span>{project.municipio}</span>
          <span aria-hidden="true">·</span>
          <span>{project.year}</span>
        </p>
        <h2 className="text-headline-sm text-on-surface">{project.title}</h2>
        <p className="text-body-md text-on-surface-variant">
          {project.summary}
        </p>
      </div>
    </article>
  );
}
