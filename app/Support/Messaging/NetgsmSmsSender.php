<?php

namespace App\Support\Messaging;

use App\Contracts\Messaging\SmsSender;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * NetGSM SMS API v3 (https://api-docs.netgsm.com.tr): HTTPS only, Bearer token.
 *
 * The token comes from the API key (Abonelik İşlemleri → Alt Kullanıcı Hesapları
 * → API Anahtarı) and is cached: every token request invalidates the previous
 * token, so it is renewed in one place under a lock, not per message.
 */
class NetgsmSmsSender implements SmsSender
{
    private const TOKEN_CACHE_KEY = 'netgsm.access_token';

    public function send(string $phone, string $text): void
    {
        // NetGSM's default encoding has no Turkish letters.
        $text = str_replace(['ı', 'ü', 'ö', 'ç', 'ş', 'ğ', 'İ', 'Ü', 'Ö', 'Ç', 'Ş', 'Ğ'], ['i', 'u', 'o', 'c', 's', 'g', 'I', 'U', 'O', 'C', 'S', 'G'], $text);

        $response = $this->post($phone, $text, $this->token());

        // An expired or replaced token: renew once and retry.
        if ($response->status() === 401) {
            $response = $this->post($phone, $text, $this->token(renew: true));
        }

        if (! $response->successful()) {
            throw new RuntimeException('NetGSM SMS gönderilemedi ('.$this->describe($response).')');
        }

        if ((int) $response->json('accepted', 0) < 1) {
            $reason = $response->json('rejectedItems.0.reason') ?: 'kabul edilen alıcı yok';

            throw new RuntimeException('NetGSM SMS gönderilemedi ('.$reason.')');
        }
    }

    private function post(string $phone, string $text, string $token): Response
    {
        return $this->http()->withToken($token)->post(rtrim((string) config('services.netgsm.base_url'), '/').'/sms/v3/send', [
            'sender' => (string) config('services.netgsm.originator'),
            'messages' => [['text' => $text, 'recipient' => $phone]],
            'encoding' => 'DEFAULT',
        ]);
    }

    private function token(bool $renew = false): string
    {
        if (! $renew && ($token = Cache::get(self::TOKEN_CACHE_KEY))) {
            return $token;
        }

        // One process renews; the others wait and reuse the result.
        return Cache::lock(self::TOKEN_CACHE_KEY.'.lock', 15)->block(10, function () use ($renew) {
            if (! $renew && ($token = Cache::get(self::TOKEN_CACHE_KEY))) {
                return $token;
            }

            $apiKey = (string) config('services.netgsm.api_key');

            if ($apiKey === '') {
                throw new RuntimeException('NetGSM API anahtarı (NETGSM_API_KEY) tanımlı değil.');
            }

            $response = $this->http()->post(rtrim((string) config('services.netgsm.auth_url'), '/').'/auth/v3/token/refresh', [
                'refresh_token' => $apiKey,
            ]);

            $token = $response->json('access_token');

            if (! $response->successful() || ! $token) {
                throw new RuntimeException('NetGSM oturumu açılamadı ('.$this->describe($response).')');
            }

            // Renew a little before it expires.
            Cache::put(self::TOKEN_CACHE_KEY, $token, max(60, (int) $response->json('expires_in', 3600) - 300));

            return $token;
        });
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->asJson()->timeout((int) config('services.netgsm.timeout', 30));
    }

    private function describe(Response $response): string
    {
        $code = $response->json('code') ?: $response->status();
        $detail = $response->json('message') ?: $response->json('detail');

        return $code.($detail ? ': '.$detail : '');
    }
}
