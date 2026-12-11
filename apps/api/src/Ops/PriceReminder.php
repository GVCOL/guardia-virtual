<?php

declare(strict_types=1);

namespace Guardia\Api\Ops;

use DateTimeImmutable;
use DateTimeZone;
use Guardia\Api\Mail\Mailer;
use Guardia\Api\Mail\Message;
use Guardia\Api\Pricing\PriceRepository;
use Throwable;

/** Daily nudge: if nobody published prices today (Bogotá calendar day), mail the owners the panel link. */
final class PriceReminder
{
    private const TZ = 'America/Bogota';

    /** @param list<string> $to */
    public static function run(PriceRepository $repo, Mailer $mailer, array $to, string $panelUrl, DateTimeImmutable $now): bool
    {
        try {
            $tz = new DateTimeZone(self::TZ);
            $latest = $repo->latest();
            if ($latest !== null && $latest['publishedAt']->setTimezone($tz)->format('Y-m-d') === $now->setTimezone($tz)->format('Y-m-d')) {
                return false;
            }
            $url = htmlspecialchars($panelUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            return $mailer->send(new Message(
                $to,
                'Faltan los precios del día - Guardia Virtual',
                '<p>Hoy todavía no se han publicado los precios del día. Mientras no se publiquen (o si pasan más de unos días), el cotizador en línea no calcula precios.</p>'
                . '<p><a href="' . $url . '">Publicar precios del día</a></p>',
                "Hoy todavía no se han publicado los precios del día. Mientras no se publiquen (o si pasan más de unos días), el cotizador en línea no calcula precios.\n\nPublicar precios del día: $panelUrl\n",
            ));
        } catch (Throwable) {
            return false;
        } finally {
            try {
                $mailer->close();
            } catch (Throwable) {
            }
        }
    }
}
