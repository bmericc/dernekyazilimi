<?php

namespace Modules\Correspondence\Support;

use BahriCanli\EYazisma\Cades\CadesProfilDenetleyici;
use BahriCanli\EYazisma\Denetim\ImzaciDenetimi;
use BahriCanli\EYazisma\Denetim\ImzaDenetleyici;
use BahriCanli\EYazisma\Denetim\SertifikaDenetleyici;
use BahriCanli\EYazisma\Exceptions\EYazismaException;
use BahriCanli\EYazisma\Paket;
use Throwable;

/**
 * Checks the signature and the seal of a received package against their
 * certificates: the chain up to a trusted root, the validity at the time of the
 * signature (the time stamp when there is one) and the revocation status.
 *
 * The trusted roots are the files in resources/trusted-roots; a signer whose
 * chain reaches none of them fails the check. A revocation server that cannot be
 * reached leaves the status unknown and does not reject the signature.
 */
class SignatureCheck
{
    public function __construct(private CertificateHttpClient $http)
    {
    }

    /**
     * @return array{signature: ?array<string, mixed>, seal: ?array<string, mixed>, checked_at: string}|null  null when the check itself failed; checked_at is when the revocation status was asked
     */
    public function check(Paket $package): ?array
    {
        try {
            return [
                'signature' => $package->imza() === null ? null : $this->run($package->imza(), $package->paketOzeti()),
                'seal' => $package->muhur() === null ? null : $this->run($package->muhur(), (string) $package->nihaiOzet()),
                'checked_at' => now()->toAtomString(),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * @return array{signers: list<array<string, mixed>>, error: ?string}
     */
    private function run(string $signature, string $content): array
    {
        $roots = SertifikaDenetleyici::dizinden(__DIR__.'/../resources/trusted-roots', $this->http);
        $checker = new ImzaDenetleyici($roots);

        try {
            $denetimler = $checker->denetle($signature, $content);
            $profiller = CadesProfilDenetleyici::incele($signature, $roots);

            $signers = array_map(fn (ImzaciDenetimi $signer, int $index) => [
                'name' => $signer->sertifika->adSoyad,
                'issuer' => $signer->sertifika->yayinci,
                'valid' => $signer->sertifikaDenetimi->gecerli(),
                'summary' => $signer->sertifikaDenetimi->ozet(),
                'time' => $signer->damga?->zaman->format(DATE_ATOM),
                'profile' => $profiller[$index]?->ulasilan()->value,
                'notes' => array_values(array_unique([...$signer->sertifikaDenetimi->hatalar, ...$signer->hatalar])),
            ], $denetimler, array_keys($denetimler));

            return ['signers' => $signers, 'error' => null];
        } catch (EYazismaException $exception) {
            return ['signers' => [], 'error' => $exception->getMessage()];
        }
    }
}
