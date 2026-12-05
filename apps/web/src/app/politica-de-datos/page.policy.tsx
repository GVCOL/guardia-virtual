import { POLICY_EFFECTIVE_DATE, POLICY_VERSION } from '#policy-meta';
import { POLICY_MARKDOWN } from '#policy-text';
import { PolicyContent } from '../../components/policy/PolicyContent';
import { Section } from '../../components/ui/Section';
import { pageMetadata } from '../../lib/seo';

// This file is a route only in the enabled build (see pageExtensions in
// next.config.ts): with the quoter off there is no /politica-de-datos/ at all.
export const metadata = pageMetadata({
  title: 'Política de datos',
  description:
    'Política de tratamiento de datos personales de Guardia Virtual: qué datos recogemos, para qué y cómo ejercer sus derechos.',
  path: '/politica-de-datos/',
});

const dateLabel = new Intl.DateTimeFormat('es-CO', {
  dateStyle: 'long',
  timeZone: 'UTC',
}).format(new Date(`${POLICY_EFFECTIVE_DATE}T00:00:00Z`));

export default function PolicyPage() {
  return (
    <Section>
      <article className="max-w-3xl">
        <PolicyContent markdown={POLICY_MARKDOWN} />
        <p className="mt-10 border-t border-outline-variant pt-4 text-body-sm text-on-surface-variant">
          Última actualización: {dateLabel}. Versión: {POLICY_VERSION}
        </p>
      </article>
    </Section>
  );
}
