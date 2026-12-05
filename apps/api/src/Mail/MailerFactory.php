<?php

declare(strict_types=1);

namespace Guardia\Api\Mail;

use Guardia\Api\Config;
use Guardia\Api\ConfigException;
use Guardia\Api\Log\Logger;

final class MailerFactory
{
    /** Fails closed: an empty smtp block is only accepted on a local development origin. */
    public static function fromConfig(Config $config, Logger $logger): Mailer
    {
        if ($config->smtp !== []) {
            return new SmtpMailer($config->smtp);
        }
        $host = (string) parse_url($config->siteOrigin, PHP_URL_HOST);
        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            return new NullMailer($logger);
        }
        throw new ConfigException('config_missing_smtp');
    }
}
