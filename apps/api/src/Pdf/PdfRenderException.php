<?php

declare(strict_types=1);

namespace Guardia\Api\Pdf;

/** Unico tipo de error de QuotePdf::render; el mensaje es un codigo sin datos personales. */
final class PdfRenderException extends \RuntimeException
{
}
