<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

/** Optional capability of a Mailer: tells whether its last failed send lost the connection. */
interface ReportsConnectionFailure
{
    public function lastFailureWasConnection(): bool;
}
