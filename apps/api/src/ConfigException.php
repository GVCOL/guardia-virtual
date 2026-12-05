<?php

declare(strict_types=1);

namespace Guardia\Api;

use RuntimeException;

/** Raised for any config problem. The message is a code only, never a config value. */
final class ConfigException extends RuntimeException
{
}
