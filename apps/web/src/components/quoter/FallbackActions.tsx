import { buildWhatsAppUrl } from '../../lib/site';
import { WhatsAppLink } from '../contact/WhatsAppLink';
import { Button } from '../ui/Button';

/** WhatsApp button, or a link to the contact page when WhatsApp is not configured. */
export function FallbackActions({
  message,
  label = 'Escribir por WhatsApp',
}: {
  message: string;
  label?: string;
}) {
  const url = buildWhatsAppUrl(message);
  return url ? (
    <WhatsAppLink href={url}>{label}</WhatsAppLink>
  ) : (
    <Button href="/contacto/" variant="secondary">
      Ver contacto
    </Button>
  );
}
