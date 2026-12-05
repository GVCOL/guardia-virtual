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
}
