import type { Metadata } from 'next';
import { CtaBand } from '../../components/home/CtaBand';
import { overviewServices } from '../../components/services/overview';
import { ServiceSteps } from '../../components/services/ServiceSteps';
import { Picture } from '../../components/ui/Picture';
import { Reveal } from '../../components/ui/Reveal';
import { Section } from '../../components/ui/Section';
import { getServices } from '../../content/load';
import { pageMetadata } from '../../lib/seo';

export const metadata: Metadata = pageMetadata({
  title: 'Servicios de seguridad e internet satelital',
  description:
    'Venta e instalación de cámaras de seguridad e instalación de internet satelital en Antioquia.',
  path: '/servicios/',
});

// Generic and true to the business: owners install, installation is included.
const genericSteps = [
  'Solicite su cotización.',
  'Confirmamos con usted los detalles de la instalación.',
  'Los dueños realizan la instalación en su sitio, en Antioquia.',
];

export default function ServicesPage() {
  const services = getServices();
  return (
    <main>
      <Section className="pb-0 md:pb-0">
        <h1 className="text-headline-lg-mobile text-on-surface md:text-headline-lg">
          Servicios
        </h1>
        <p className="mt-3 max-w-2xl text-body-lg text-on-surface-variant">
          Instalamos y damos soporte nosotros mismos. La instalación siempre
          está incluida y la cobertura es solo Antioquia.
        </p>
      </Section>
      {services.length === 0 ? (
        <>
          <Section className="pb-0 md:pb-0">
            <div className="grid gap-6 md:grid-cols-2">
              {overviewServices.map((s, i) => (
                <Reveal key={s.title} delay={i * 0.1} className="h-full">
                  <article className="h-full rounded-lg border border-outline-variant bg-surface-container-lowest p-6 md:p-8">
                    <div className="mb-5 flex items-center justify-between">
                      <span className="inline-flex size-12 items-center justify-center rounded-full bg-primary-fixed text-primary">
                        {s.icon}
                      </span>
                      <span className="rounded-full bg-surface-container px-3 py-1 text-label-sm text-on-surface-variant">
                        {s.tag}
                      </span>
                    </div>
                    <h2 className="text-headline-md text-on-surface">
                      {s.title}
                    </h2>
                    <p className="mt-2 text-body-md text-on-surface-variant">
                      {s.text}
                    </p>
                  </article>
                </Reveal>
              ))}
            </div>
          </Section>
          <Section title="Cómo funciona">
            <ServiceSteps steps={genericSteps} label="Pasos del servicio" />
          </Section>
        </>
      ) : (
        services.map((s) => (
          <Section key={s.slug} className="pb-0 md:pb-0">
            <article className="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 md:p-8">
              <div className="grid gap-8 md:grid-cols-2 md:items-start">
                <div>
                  <h2 className="text-headline-md text-on-surface">{s.name}</h2>
                  <p className="mt-2 text-body-md text-on-surface-variant">
                    {s.summary}
                  </p>
                </div>
                {s.image && (
                  <div className="overflow-hidden rounded-lg [&_img]:h-full [&_img]:w-full [&_img]:object-cover">
                    <Picture
                      name={s.image}
                      alt={s.name}
                      sizes="(min-width: 768px) 480px, 100vw"
                    />
                  </div>
                )}
              </div>
              {s.steps.length > 0 && (
                <div className="mt-8">
                  <ServiceSteps steps={s.steps} label={`Pasos de ${s.name}`} />
                </div>
              )}
            </article>
          </Section>
        ))
      )}
      <div className="mt-16 md:mt-24">
        <CtaBand />
      </div>
    </main>
  );
}
