<?php

declare(strict_types=1);

namespace Guardia\Api;

use RuntimeException;

/** Validated, immutable application config. Never echo its values. */
final class Config
{
    public const KEYS = [
        'db', 'smtp', 'turnstile_secret', 'ip_hash_secret', 'owners_emails',
        'policy_versions', 'site_origin', 'allow_missing_origin', 'turnstile_dev_bypass',
        'company_name', 'privacy_contact_email', 'status_dir', 'backup', 'privacy_hash_secret',
        'company_contact',
    ];
    private const CONTACT_KEYS = ['phone', 'whatsapp', 'email'];
    private const BACKUP_KEYS = ['dir', 'public_key', 'keep'];

    /**
     * @param array{dsn: string, user: string, pass: string} $db
     * @param array<string, string> $policyVersions version => sha256
     * @param list<string> $ownersEmails
     */
    private function __construct(
        public readonly array $db,
        public readonly array $smtp,
        public readonly string $turnstileSecret,
        public readonly string $ipHashSecret,
        public readonly array $ownersEmails,
        public readonly array $policyVersions,
        public readonly string $siteOrigin,
        public readonly bool $allowMissingOrigin,
        public readonly bool $turnstileDevBypass,
        public readonly string $companyName = 'Guardia Virtual',
        public readonly ?string $privacyContactEmail = null,
        public readonly ?string $statusDir = null,
        /** @var array{dir: string, public_key: string, keep: int}|null */
        public readonly ?array $backup = null,
        public readonly ?string $privacyHashSecret = null,
        /** @var array{phone: string, whatsapp: string, email: string}|null */
        public readonly ?array $companyContact = null,
    ) {
    }

    public static function load(string $path): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ConfigException('config_missing');
        }
        try {
            $data = (static fn (string $p): mixed => require $p)($path);
        } catch (\Throwable) {
            throw new ConfigException('config_unloadable');
        }
        if (!is_array($data)) {
            throw new ConfigException('config_not_array');
        }
        return self::fromArray($data);
    }

    public static function fromArray(array $c): self
    {
        foreach (array_keys($c) as $k) {
            if (!in_array($k, self::KEYS, true)) {
                throw new ConfigException('config_unknown_key');
            }
        }
        $db = $c['db'] ?? null;
        if (!is_array($db) || !is_string($db['dsn'] ?? null) || !is_string($db['user'] ?? null)
            || !is_string($db['pass'] ?? null) || $db['dsn'] === '') {
            throw new ConfigException('config_invalid_db');
        }
        $smtp = $c['smtp'] ?? [];
        if (!is_array($smtp)) {
            throw new ConfigException('config_invalid_smtp');
        }
        if ($smtp !== []) {
            \Guardia\Api\Mail\SmtpMailer::validate($smtp);
        }
        $company = $c['company_name'] ?? 'Guardia Virtual';
        if (!is_string($company) || $company === '' || strlen($company) > 120 || preg_match('/[\x00-\x1F\x7F]/', $company) === 1) {
            throw new ConfigException('config_invalid_company_name');
        }
        $privacy = $c['privacy_contact_email'] ?? null;
        if ($privacy !== null && (!is_string($privacy) || filter_var($privacy, FILTER_VALIDATE_EMAIL) === false)) {
            throw new ConfigException('config_invalid_privacy_contact_email');
        }
        $bypass = $c['turnstile_dev_bypass'] ?? false;
        $allowMissing = $c['allow_missing_origin'] ?? false;
        if (!is_bool($bypass) || !is_bool($allowMissing)) {
            throw new ConfigException('config_invalid_flag');
        }
        $secret = $c['turnstile_secret'] ?? '';
        if (!is_string($secret) || ($secret === '' && !$bypass)) {
            throw new ConfigException('config_invalid_turnstile_secret');
        }
        $hashSecret = $c['ip_hash_secret'] ?? null;
        if (!is_string($hashSecret) || strlen($hashSecret) < 32) {
            throw new ConfigException('config_invalid_ip_hash_secret');
        }
        // Optional so a missing key never takes the quoter down; bin/subject-request.php refuses to run without it.
        $privacySecret = $c['privacy_hash_secret'] ?? null;
        if ($privacySecret !== null && (!is_string($privacySecret) || strlen($privacySecret) < 32)) {
            throw new ConfigException('config_invalid_privacy_hash_secret');
        }
        $contact = $c['company_contact'] ?? null;
        if ($contact !== null) {
            if (!is_array($contact) || array_keys($contact) !== array_values(array_intersect(array_keys($contact), self::CONTACT_KEYS))
                || array_diff(self::CONTACT_KEYS, array_keys($contact)) !== []) {
                throw new ConfigException('config_invalid_company_contact');
            }
            foreach (self::CONTACT_KEYS as $k) {
                $v = $contact[$k];
                if (!is_string($v) || $v === '' || strlen($v) > 120 || preg_match('/[\x00-\x1F\x7F]/', $v) === 1
                    || stripos($v, 'CAMBIAR') !== false || str_ends_with(strtolower($v), '@example.com')) {
                    // Placeholders from config.example.php must never reach a customer PDF.
                    throw new ConfigException('config_invalid_company_contact');
                }
            }
            if (filter_var($contact['email'], FILTER_VALIDATE_EMAIL) === false) {
                throw new ConfigException('config_invalid_company_contact');
            }
            $contact = ['phone' => $contact['phone'], 'whatsapp' => $contact['whatsapp'], 'email' => $contact['email']];
        }
        $owners = $c['owners_emails'] ?? null;
        if (!is_array($owners) || $owners === [] || !array_is_list($owners)) {
            throw new ConfigException('config_invalid_owners_emails');
        }
        foreach ($owners as $e) {
            if (!is_string($e) || filter_var($e, FILTER_VALIDATE_EMAIL) === false) {
                throw new ConfigException('config_invalid_owners_emails');
            }
        }
        $policies = $c['policy_versions'] ?? null;
        if (!is_array($policies) || $policies === []) {
            throw new ConfigException('config_invalid_policy_versions');
        }
        $normalized = [];
        foreach ($policies as $version => $sha) {
            $version = (string) $version;
            if (preg_match('/^[A-Za-z0-9._-]{1,16}$/D', $version) !== 1
                || !is_string($sha) || preg_match('/^[0-9a-f]{64}$/D', $sha) !== 1) {
                throw new ConfigException('config_invalid_policy_versions');
            }
            $normalized[$version] = $sha;
        }
        $origin = $c['site_origin'] ?? null;
        $origin = is_string($origin) ? strtolower($origin) : $origin;
        if (!is_string($origin) || preg_match('#^https?://[A-Za-z0-9.-]+(:[0-9]{1,5})?$#D', $origin) !== 1) {
            throw new ConfigException('config_invalid_site_origin');
        }
        if ($bypass) {
            $host = (string) parse_url($origin, PHP_URL_HOST);
            if (!in_array($host, ['localhost', '127.0.0.1'], true)) {
                throw new ConfigException('config_dev_bypass_refused');
            }
        }
        $statusDir = $c['status_dir'] ?? null;
        if ($statusDir !== null && !self::isAbsolutePath($statusDir)) {
            throw new ConfigException('config_invalid_status_dir');
        }
        $backup = $c['backup'] ?? null;
        if ($backup !== null) {
            if (!is_array($backup) || array_diff(array_keys($backup), self::BACKUP_KEYS) !== []
                || !self::isAbsolutePath($backup['dir'] ?? null)) {
                throw new ConfigException('config_invalid_backup');
            }
            // Same check as bin/backup-dump.php: strict base64 of a libsodium box public key.
            $pub = is_string($backup['public_key'] ?? null) ? base64_decode($backup['public_key'], true) : false;
            if ($pub === false || strlen($pub) !== SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
                throw new ConfigException('config_invalid_backup_public_key');
            }
            $keep = $backup['keep'] ?? 7;
            if (!is_int($keep) || $keep < 1 || $keep > 365) {
                throw new ConfigException('config_invalid_backup_keep');
            }
            $backup = ['dir' => $backup['dir'], 'public_key' => $backup['public_key'], 'keep' => $keep];
        }
        return new self($db, $smtp, $secret, $hashSecret, $owners, $normalized, $origin, $allowMissing, $bypass, $company, $privacy, $statusDir, $backup, $privacySecret, $contact);
    }

    private static function isAbsolutePath(mixed $p): bool
    {
        return is_string($p) && str_starts_with($p, '/') && strlen($p) <= 4096
            && preg_match('/[\x00-\x1F\x7F]/', $p) !== 1 && !in_array('..', explode('/', $p), true);
    }
}
