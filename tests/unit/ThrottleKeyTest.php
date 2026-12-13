<?php

use CodeIgniter\Test\CIUnitTestCase;

/**
 * Una IPv6 (por ejemplo ::1 o 2800:...) contiene ':' y la cache de CodeIgniter rechaza
 * claves con caracteres reservados: el throttler lanzaba un error 500 en login y portales.
 */
final class ThrottleKeyTest extends CIUnitTestCase
{
    public function testThrottlerKeysNeverEmbedRawIpAddresses(): void
    {
        $offending = [];
        foreach (glob(APPPATH . 'Controllers/*.php') as $file) {
            foreach (file($file) as $number => $line) {
                if (! str_contains($line, '->check(')) {
                    continue;
                }
                $withoutHashed = preg_replace('/hash\(\'sha256\',\s*[^)]*\)\)?/', '', $line);
                if (preg_match('/getIPAddress\(\)|\$ip\b/', (string) $withoutHashed)) {
                    $offending[] = basename($file) . ':' . ($number + 1);
                }
            }
        }

        $this->assertSame([], $offending);
    }

    public function testHashedIpv6KeyIsAcceptedByCache(): void
    {
        $key = 'login-ip-' . hash('sha256', '2800:e2:5c80:1234::1');

        $this->assertTrue(service('throttler')->check($key, 10, MINUTE));
    }
}
