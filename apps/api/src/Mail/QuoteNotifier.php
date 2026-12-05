<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

interface QuoteNotifier
{
    /**
     * Sends the client and owner mails independently.
     *
     * @param array<string, mixed> $quote publicId, createdAt, name, email, phone, municipio, property, zones, cameras, level
     * @param array<string, mixed> $estimate
     * @return bool true only if both mails were sent
     */
    public function notify(array $quote, array $estimate): bool;
}
