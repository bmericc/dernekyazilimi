<?php

namespace Modules\Correspondence\Support;

use BahriCanli\EYazisma\Contracts\HttpIstemci;
use BahriCanli\EYazisma\Exceptions\EYazismaException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * The library's OCSP, CRL and issuer-certificate requests, made with Laravel's
 * client so tests fake them with Http::fake().
 *
 * CRLs are kept on disk: a copy is fresh for six hours and, when the authority
 * cannot be reached, a copy up to three days old is used. The scheduled
 * `signatures:refresh-crls` command keeps them current. Kamu SM serves its
 * large CRL very slowly to some networks (about 5 KB/s), so the scheduled
 * download is given five minutes.
 */
class CertificateHttpClient implements HttpIstemci
{
    private const FRESH_SECONDS = 6 * 3600;

    private const STALE_SECONDS = 3 * 86400;

    private const CRL_TIMEOUT = 300;

    public function getir(string $adres): string
    {
        if (! self::isCrl($adres)) {
            return $this->download($adres);
        }

        $file = self::crlFile($adres);
        $disk = Storage::disk('local');

        if ($disk->exists($file) && now()->getTimestamp() - $disk->lastModified($file) < self::FRESH_SECONDS) {
            return (string) $disk->get($file);
        }

        try {
            return $this->refreshCrl($adres);
        } catch (EYazismaException $exception) {
            if ($disk->exists($file) && now()->getTimestamp() - $disk->lastModified($file) < self::STALE_SECONDS) {
                return (string) $disk->get($file);
            }

            throw $exception;
        }
    }

    public function gonder(string $adres, string $govde, array $basliklar = []): string
    {
        return $this->answer($adres, fn () => Http::timeout(15)->withHeaders($basliklar)
            ->withBody($govde, $basliklar['Content-Type'] ?? 'application/octet-stream')
            ->post($adres));
    }

    /**
     * Download a CRL and keep it, whatever age the kept copy has.
     *
     * @throws EYazismaException
     */
    public function refreshCrl(string $url): string
    {
        $content = $this->download($url, self::CRL_TIMEOUT);

        if ($content === '') {
            throw new EYazismaException("$url returned an empty response.");
        }

        $file = self::crlFile($url);
        Storage::disk('local')->put($file, $content);
        Storage::disk('local')->put(substr($file, 0, -4).'.url', $url);

        return $content;
    }

    /**
     * Addresses of the CRLs kept so far.
     *
     * @return list<string>
     */
    public function keptCrlUrls(): array
    {
        $disk = Storage::disk('local');

        return array_values(array_map(
            fn (string $file) => trim((string) $disk->get($file)),
            array_filter($disk->files('correspondence-crl'), fn (string $file) => str_ends_with($file, '.url')),
        ));
    }

    private static function isCrl(string $url): bool
    {
        return (bool) preg_match('#\.crl$#i', (string) parse_url($url, PHP_URL_PATH));
    }

    private static function crlFile(string $url): string
    {
        return 'correspondence-crl/'.sha1($url).'.crl';
    }

    private function download(string $url, int $timeout = 15): string
    {
        return $this->answer($url, fn () => Http::timeout($timeout)->get($url));
    }

    /**
     * @param  callable(): Response  $request
     */
    private function answer(string $url, callable $request): string
    {
        try {
            $response = $request();
        } catch (ConnectionException $exception) {
            throw new EYazismaException("Could not connect to $url.", previous: $exception);
        }

        if ($response->failed()) {
            throw new EYazismaException("$url did not answer (HTTP {$response->status()}).");
        }

        return $response->body();
    }
}
