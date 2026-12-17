<?php

namespace Tests\Feature;

use App\Support\Messaging\NetgsmSmsSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class NetgsmSmsSenderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.netgsm.api_key' => 'api-key',
            'services.netgsm.originator' => 'LKD',
            'services.netgsm.base_url' => 'https://ext-api.netgsm.com.tr',
            'services.netgsm.auth_url' => 'https://ext-api.netgsm.com.tr',
        ]);
    }

    public function test_it_sends_over_https_with_a_cached_bearer_token(): void
    {
        Http::fake([
            '*/auth/v3/token/refresh' => Http::response(['access_token' => 'tok-1', 'expires_in' => 86400]),
            '*/sms/v3/send' => Http::response(['jobId' => '1', 'status' => 'QUEUED', 'accepted' => 1, 'rejected' => 0], 202),
        ]);

        $sender = new NetgsmSmsSender();
        $sender->send('905551112233', 'Doğrulama kodu: 123456');
        $sender->send('905551112233', 'ikinci');

        Http::assertSentCount(3); // one token request, two sends
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/auth/v3/token/refresh')
            && $r['refresh_token'] === 'api-key');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://ext-api.netgsm.com.tr/sms/v3/send'
            && $r->hasHeader('Authorization', 'Bearer tok-1')
            && $r['sender'] === 'LKD'
            && $r['messages'][0]['recipient'] === '905551112233'
            && $r['messages'][0]['text'] === 'Dogrulama kodu: 123456');
    }

    public function test_it_renews_the_token_once_after_a_401(): void
    {
        Http::fake([
            '*/auth/v3/token/refresh' => Http::sequence()
                ->push(['access_token' => 'old', 'expires_in' => 86400])
                ->push(['access_token' => 'new', 'expires_in' => 86400]),
            '*/sms/v3/send' => Http::sequence()
                ->push(['code' => 'UNAUTHENTICATED', 'message' => 'invalid or expired token'], 401)
                ->push(['accepted' => 1, 'rejected' => 0], 202),
        ]);

        (new NetgsmSmsSender())->send('905551112233', 'merhaba');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/sms/v3/send') && $r->hasHeader('Authorization', 'Bearer new'));
    }

    public function test_a_rejected_header_is_reported(): void
    {
        Http::fake([
            '*/auth/v3/token/refresh' => Http::response(['access_token' => 't', 'expires_in' => 86400]),
            '*/sms/v3/send' => Http::response(['code' => 'REJECTED_HEADER', 'message' => 'NOT_REGISTERED'], 422),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('REJECTED_HEADER');

        (new NetgsmSmsSender())->send('905551112233', 'merhaba');
    }

    public function test_a_recipient_the_api_rejects_is_reported(): void
    {
        Http::fake([
            '*/auth/v3/token/refresh' => Http::response(['access_token' => 't', 'expires_in' => 86400]),
            '*/sms/v3/send' => Http::response(['accepted' => 0, 'rejected' => 1, 'rejectedItems' => [['reason' => 'INVALID_RECIPIENT']]], 202),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('INVALID_RECIPIENT');

        (new NetgsmSmsSender())->send('123', 'merhaba');
    }

    public function test_a_missing_api_key_fails_without_calling_the_api(): void
    {
        config(['services.netgsm.api_key' => null]);
        Http::fake();

        try {
            (new NetgsmSmsSender())->send('905551112233', 'merhaba');
            $this->fail('Expected an exception.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('NETGSM_API_KEY', $e->getMessage());
        }

        Http::assertNothingSent();
    }
}
