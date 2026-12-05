<?php

declare(strict_types=1);

namespace Guardia\Api\Tests;

use Guardia\Api\Config;
use Guardia\Api\ConfigException;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    private function valid(array $over = []): array
    {
        return array_replace([
            'db' => ['dsn' => 'mysql:host=localhost;dbname=x', 'user' => 'u', 'pass' => 'p'],
            'smtp' => [],
            'turnstile_secret' => 'sekret',
            'ip_hash_secret' => str_repeat('k', 32),
            'owners_emails' => ['owner@example.com'],
            'policy_versions' => ['2026-12' => str_repeat('a', 64)],
            'site_origin' => 'https://guardiavirtual.example',
        ], $over);
    }

    public function testValidConfig(): void
    {
        $c = Config::fromArray($this->valid());
        $this->assertFalse($c->allowMissingOrigin);
        $this->assertFalse($c->turnstileDevBypass);
        $this->assertSame('https://guardiavirtual.example', $c->siteOrigin);
    }

    public function testSmtpAndMailKeys(): void
    {
        $smtp = ['host' => 'mail.example.com', 'port' => 465, 'secure' => 'ssl', 'user' => 'u@example.com',
            'pass' => 'p', 'from_email' => 'u@example.com', 'from_name' => 'GV'];
        $c = Config::fromArray($this->valid(['smtp' => $smtp, 'company_name' => 'GV SAS', 'privacy_contact_email' => 'p@example.com']));
        $this->assertSame($smtp, $c->smtp);
        $this->assertSame('GV SAS', $c->companyName);
        $this->assertSame('p@example.com', $c->privacyContactEmail);
        $d = Config::fromArray($this->valid());
        $this->assertSame('Guardia Virtual', $d->companyName);
        $this->assertNull($d->privacyContactEmail);
        foreach ([['smtp' => ['host' => 'h']], ['company_name' => ''], ['privacy_contact_email' => 'x']] as $bad) {
            try {
                Config::fromArray($this->valid($bad));
                $this->fail('expected ConfigException');
            } catch (\Guardia\Api\ConfigException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testSiteOriginIsLowercased(): void
    {
        $c = Config::fromArray($this->valid(['site_origin' => 'HTTPS://GuardiaVirtual.Example:8443']));
        $this->assertSame('https://guardiavirtual.example:8443', $c->siteOrigin);
    }

    public function testRejectsInvalidConfigsWithCodeOnly(): void
    {
        $cases = [
            ['ip_hash_secret' => str_repeat('k', 31)],
            ['ip_hash_secret' => null],
            ['db' => ['dsn' => 'x']],
            ['turnstile_secret' => ''],
            ['owners_emails' => []],
            ['owners_emails' => ['nope']],
            ['policy_versions' => ['v1' => 'short']],
            ['policy_versions' => []],
            ['site_origin' => 'https://x.example/path'],
            ['site_origin' => 'ftp://x.example'],
            ['allow_missing_origin' => 'yes'],
            ['surprise' => 1],
        ];
        foreach ($cases as $i => $over) {
            try {
                Config::fromArray($this->valid($over));
                $this->fail("case $i accepted");
            } catch (ConfigException $e) {
                $this->assertMatchesRegularExpression('/^config_[a-z_]+$/D', $e->getMessage());
                $this->assertStringNotContainsString('sekret', $e->getMessage());
            }
        }
    }

    public function testDevBypassOnlyForLocalhost(): void
    {
        $c = Config::fromArray($this->valid(['turnstile_dev_bypass' => true, 'turnstile_secret' => '', 'site_origin' => 'http://127.0.0.1:8080']));
        $this->assertTrue($c->turnstileDevBypass);
        Config::fromArray($this->valid(['turnstile_dev_bypass' => true, 'site_origin' => 'http://localhost:3000']));
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('config_dev_bypass_refused');
        Config::fromArray($this->valid(['turnstile_dev_bypass' => true, 'site_origin' => 'https://guardiavirtual.example']));
    }

    public function testLoadFailsClosedOnMissingOrBrokenFile(): void
    {
        foreach (['/nonexistent/config.php'] as $p) {
            try {
                Config::load($p);
                $this->fail('loaded');
            } catch (ConfigException $e) {
                $this->assertSame('config_missing', $e->getMessage());
            }
        }
        $f = tempnam(sys_get_temp_dir(), 'cfg');
        file_put_contents($f, '<?php return 5;');
        try {
            Config::load($f);
            $this->fail('loaded');
        } catch (ConfigException $e) {
            $this->assertSame('config_not_array', $e->getMessage());
        } finally {
            unlink($f);
        }
        $f = tempnam(sys_get_temp_dir(), 'cfg');
        file_put_contents($f, '<?php throw new Exception("db password hunter2");');
        try {
            Config::load($f);
            $this->fail('loaded');
        } catch (ConfigException $e) {
            $this->assertStringNotContainsString('hunter2', $e->getMessage());
        } finally {
            unlink($f);
        }
    }

    public function testPrivacyHashSecretOptionalButValidated(): void
    {
        $this->assertNull(Config::fromArray($this->valid())->privacyHashSecret);
        $this->assertSame(str_repeat('p', 32), Config::fromArray($this->valid(['privacy_hash_secret' => str_repeat('p', 32)]))->privacyHashSecret);
        foreach ([str_repeat('p', 31), 5] as $bad) {
            try {
                Config::fromArray($this->valid(['privacy_hash_secret' => $bad]));
                $this->fail('expected ConfigException');
            } catch (ConfigException $e) {
                $this->assertSame('config_invalid_privacy_hash_secret', $e->getMessage());
            }
        }
    }

    public function testCompanyContactOptionalAndValidated(): void
    {
        $this->assertNull(Config::fromArray($this->valid())->companyContact);
        $ok = ['phone' => '+57 300 111 2233', 'whatsapp' => '+57 300 111 2233', 'email' => 'c@guardiavirtual.co'];
        $this->assertSame($ok, Config::fromArray($this->valid(['company_contact' => $ok]))->companyContact);
        $bad = [
            array_merge($ok, ['email' => 'not-an-email']),
            array_merge($ok, ['extra' => 'x']),
            ['phone' => '1', 'whatsapp' => '2'],
            array_merge($ok, ['phone' => '']),
            array_merge($ok, ['phone' => "3\n00"]),
            array_merge($ok, ['whatsapp' => str_repeat('9', 121)]),
            array_merge($ok, ['phone' => 3001112233]),
            array_merge($ok, ['phone' => 'CAMBIAR_TELEFONO']),
            array_merge($ok, ['whatsapp' => 'cambiar_whatsapp']),
            array_merge($ok, ['email' => 'contacto@example.com']),
            'x',
        ];
        foreach ($bad as $b) {
            try {
                Config::fromArray($this->valid(['company_contact' => $b]));
                $this->fail('expected ConfigException');
            } catch (ConfigException $e) {
                $this->assertSame('config_invalid_company_contact', $e->getMessage());
            }
        }
    }

    public function testExampleTopLevelKeysEqualKnownKeys(): void
    {
        $example = require __DIR__ . '/../config.example.php';
        $keys = array_keys($example);
        sort($keys);
        $known = Config::KEYS;
        sort($known);
        $this->assertSame($known, $keys);
    }

    public function testExampleLoadsOnceOnlyPlaceholdersAreReplaced(): void
    {
        $example = require __DIR__ . '/../config.example.php';
        // The only rejection of the raw example is an intended placeholder (the backup public key).
        try {
            Config::fromArray($example);
            $this->fail('placeholder accepted');
        } catch (ConfigException $e) {
            $this->assertSame('config_invalid_company_contact', $e->getMessage());
        }
        $example['company_contact'] = ['phone' => '+57 300 111 2233', 'whatsapp' => '+57 300 111 2233', 'email' => 'c@guardiavirtual.co'];
        try {
            Config::fromArray($example);
            $this->fail('placeholder accepted');
        } catch (ConfigException $e) {
            $this->assertSame('config_invalid_backup_public_key', $e->getMessage());
        }
        $example['backup']['public_key'] = base64_encode(str_repeat("\x01", SODIUM_CRYPTO_BOX_PUBLICKEYBYTES));
        $c = Config::fromArray($example);
        $this->assertSame('/home/CUENTA/guardia-status', $c->statusDir);
        $this->assertSame(7, $c->backup['keep']);
        $this->assertSame('/home/CUENTA/guardia-backups', $c->backup['dir']);
    }

    public function testStatusDirAndBackupValidation(): void
    {
        $key = base64_encode(str_repeat("\x02", SODIUM_CRYPTO_BOX_PUBLICKEYBYTES));
        $ok = Config::fromArray($this->valid(['status_dir' => '/s', 'backup' => ['dir' => '/b', 'public_key' => $key]]));
        $this->assertSame(7, $ok->backup['keep']);
        $this->assertNull(Config::fromArray($this->valid())->backup);
        foreach ([
            [['status_dir' => 'relative'], 'config_invalid_status_dir'],
            [['status_dir' => '/a/../b'], 'config_invalid_status_dir'],
            [['status_dir' => 5], 'config_invalid_status_dir'],
            [['backup' => 'x'], 'config_invalid_backup'],
            [['backup' => ['dir' => '/b', 'public_key' => $key, 'extra' => 1]], 'config_invalid_backup'],
            [['backup' => ['dir' => 'b', 'public_key' => $key]], 'config_invalid_backup'],
            [['backup' => ['dir' => '/b', 'public_key' => 'not base64!']], 'config_invalid_backup_public_key'],
            [['backup' => ['dir' => '/b', 'public_key' => base64_encode('short')]], 'config_invalid_backup_public_key'],
            [['backup' => ['dir' => '/b', 'public_key' => $key, 'keep' => 0]], 'config_invalid_backup_keep'],
            [['backup' => ['dir' => '/b', 'public_key' => $key, 'keep' => '7']], 'config_invalid_backup_keep'],
            [['unknown_key' => 1], 'config_unknown_key'],
        ] as [$over, $code]) {
            try {
                Config::fromArray($this->valid($over));
                $this->fail('accepted ' . json_encode($over));
            } catch (ConfigException $e) {
                $this->assertSame($code, $e->getMessage(), json_encode($over));
            }
        }
    }
}
