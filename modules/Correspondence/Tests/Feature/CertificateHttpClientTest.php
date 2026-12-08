<?php

namespace Modules\Correspondence\Tests\Feature;

use BahriCanli\EYazisma\Exceptions\EYazismaException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\Correspondence\Support\CertificateHttpClient;
use Tests\TestCase;

class CertificateHttpClientTest extends TestCase
{
    private const URL = 'http://crl.test/example.crl';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Http::preventStrayRequests();
    }

    public function test_a_fresh_cached_crl_is_not_downloaded_again(): void
    {
        Http::fake([self::URL => Http::response('CRL-1')]);
        $client = new CertificateHttpClient;

        $this->assertSame('CRL-1', $client->getir(self::URL));
        $this->assertSame('CRL-1', $client->getir(self::URL));

        Http::assertSentCount(1);
    }

    public function test_a_stale_cached_crl_is_used_when_the_server_cannot_be_reached(): void
    {
        Http::fake([self::URL => Http::sequence()->push('CRL-1')->pushStatus(500)]);
        $client = new CertificateHttpClient;
        $client->getir(self::URL);
        $this->travel(7)->hours();

        $this->assertSame('CRL-1', $client->getir(self::URL));
        Http::assertSentCount(2);
    }

    public function test_a_crl_older_than_three_days_is_not_used_when_the_server_fails(): void
    {
        Http::fake([self::URL => Http::sequence()->push('CRL-1')->pushStatus(500)]);
        $client = new CertificateHttpClient;
        $client->getir(self::URL);
        $this->travel(4)->days();

        $this->expectException(EYazismaException::class);
        $client->getir(self::URL);
    }

    public function test_other_addresses_are_never_cached(): void
    {
        Http::fake(['http://ocsp.test/*' => Http::response('A')]);
        $client = new CertificateHttpClient;

        $client->getir('http://ocsp.test/issuer.crt');
        $client->getir('http://ocsp.test/issuer.crt');

        Http::assertSentCount(2);
    }

    public function test_the_command_refreshes_configured_and_kept_crls(): void
    {
        config(['correspondence.crl_urls' => [self::URL]]);
        Http::fake([self::URL => Http::response('CRL-NEW')]);

        $this->artisan('signatures:refresh-crls')->assertSuccessful();

        $this->assertSame([self::URL], (new CertificateHttpClient)->keptCrlUrls());
        Http::assertSentCount(1);
    }

    public function test_the_command_fails_when_a_crl_cannot_be_downloaded(): void
    {
        config(['correspondence.crl_urls' => [self::URL]]);
        Http::fake([self::URL => Http::response('', 500)]);

        $this->artisan('signatures:refresh-crls')->assertFailed();
    }
}
