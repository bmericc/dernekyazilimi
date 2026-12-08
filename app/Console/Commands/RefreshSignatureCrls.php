<?php

namespace App\Console\Commands;

use BahriCanli\EYazisma\Exceptions\EYazismaException;
use Illuminate\Console\Command;
use Modules\Correspondence\Support\CertificateHttpClient;

class RefreshSignatureCrls extends Command
{
    protected $signature = 'signatures:refresh-crls';

    protected $description = 'Download the certificate revocation lists used to check received signatures';

    public function handle(CertificateHttpClient $client): int
    {
        $urls = array_values(array_unique([
            ...array_filter((array) config('correspondence.crl_urls')),
            ...$client->keptCrlUrls(),
        ]));
        $failed = 0;

        foreach ($urls as $url) {
            try {
                $this->line($url.': '.strlen($client->refreshCrl($url)).' bytes');
            } catch (EYazismaException $exception) {
                $failed++;
                $this->error($exception->getMessage());
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
