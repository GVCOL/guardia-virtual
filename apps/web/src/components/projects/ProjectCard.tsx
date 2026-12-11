import type { Project } from '../../content/schema';
import { PinIcon } from '../home/Icons';
import { Picture } from '../ui/Picture';

export function ProjectCard({ project }: { project: Project }) {
  return (
    <article
      data-project-card
      className="flex h-full flex-row gap-4 sm:flex-col sm:gap-0"
    >
      <div className="aspect-square w-28 shrink-0 overflow-hidden rounded-lg bg-surface-container sm:aspect-[4/3] sm:w-full [&_img]:h-full [&_img]:w-full [&_img]:object-cover">
        <Picture
          name={project.images[0]}
          alt={project.title}
          sizes="(min-width: 1024px) 360px, (min-width: 640px) 45vw, 112px"
        />
      </div>
      <div className="flex min-w-0 flex-1 flex-col gap-2 sm:pt-5">
        <p className="flex flex-wrap items-center gap-x-2 text-label-md text-primary">
          <PinIcon />
          <span>{project.municipio}</span>
          <span className="whitespace-nowrap">
            <span aria-hidden="true">·</span> <span>{project.year}</span>
          </span>
        </p>
        <h2 className="text-headline-sm text-on-surface">{project.title}</h2>
        <p className="line-clamp-3 text-body-md text-on-surface-variant sm:line-clamp-none">
          {project.summary}
        </p>
      </div>
    </article>
  );
}
