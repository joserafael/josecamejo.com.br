<?php

namespace Tests\Unit;

use App\Libraries\GeoIpResolver;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\SiteURI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * @internal
 */
final class GeoIpResolverTest extends CIUnitTestCase
{
    private function makeRequest(array $headers = [], string $remoteAddr = '127.0.0.1'): IncomingRequest
    {
        $config  = new App();
        $uri     = new SiteURI($config, '/api/v1/analytics/visit');
        $request = new IncomingRequest($config, $uri, null, new UserAgent());

        foreach ($headers as $name => $value) {
            $request->setHeader($name, $value);
        }

        $_SERVER['REMOTE_ADDR'] = $remoteAddr;

        return $request;
    }

    public function testUsesHeadersWhenBothCountryAndCityArePresent(): void
    {
        $request = $this->makeRequest([
            'CF-Connecting-IP' => '200.8.1.10',
            'CF-IPCountry'     => 'BR',
            'CF-IPCity'        => 'Sao%20Paulo',
        ]);

        $called = false;
        $result = GeoIpResolver::resolve($request, static function () use (&$called): array {
            $called = true;

            return ['country' => 'Brazil', 'country_code' => 'BR', 'city' => 'Other'];
        });

        $this->assertFalse($called);
        $this->assertSame('Brazil', $result['country']);
        $this->assertSame('BR', $result['country_code']);
        $this->assertSame('Sao Paulo', $result['city']);
        $this->assertSame('200.8.1.10', $result['ip']);
    }

    public function testFallsBackToIpLookupForCityWhenProxyOnlySendsCountryHeader(): void
    {
        $request = $this->makeRequest([
            'CF-Connecting-IP' => '190.202.10.5',
            'CF-IPCountry'     => 'VE',
        ]);

        $lookedUpIp = null;
        $result     = GeoIpResolver::resolve($request, static function (string $ip) use (&$lookedUpIp): array {
            $lookedUpIp = $ip;

            return [
                'country'      => 'Venezuela',
                'country_code' => 'VE',
                'city'         => 'Caracas',
            ];
        });

        $this->assertSame('190.202.10.5', $lookedUpIp);
        $this->assertSame('Venezuela', $result['country']);
        $this->assertSame('VE', $result['country_code']);
        $this->assertSame('Caracas', $result['city']);
    }

    public function testResolvesCountryAndCityViaIpLookupWhenNoGeoHeadersPresent(): void
    {
        $request = $this->makeRequest([
            'X-Forwarded-For' => '88.12.34.56',
        ]);

        $result = GeoIpResolver::resolve($request, static fn (string $ip): array => [
            'country'      => 'Spain',
            'country_code' => 'ES',
            'city'         => 'Madrid',
        ]);

        $this->assertSame('Spain', $result['country']);
        $this->assertSame('ES', $result['country_code']);
        $this->assertSame('Madrid', $result['city']);
        $this->assertSame('88.12.34.56', $result['ip']);
    }

    public function testReturnsLocalhostForPrivateIpWithoutGeoHeaders(): void
    {
        $request = $this->makeRequest([], '127.0.0.1');

        $result = GeoIpResolver::resolve($request);

        $this->assertSame('Local', $result['country']);
        $this->assertNull($result['country_code']);
        $this->assertSame('Localhost', $result['city']);
    }
}
