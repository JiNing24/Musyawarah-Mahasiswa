<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustProxiesTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['TRUSTED_PROXIES'], $_ENV['TRUSTED_PROXIES']);
        parent::tearDown();
    }

    private function ipYangTerbaca(): string
    {
        Route::get('/_ip', fn () => request()->ip());

        return $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->withHeaders(['X-Forwarded-For' => '203.0.113.9'])
            ->get('/_ip')->getContent();
    }

    public function test_tanpa_trusted_proxies_header_forwarded_diabaikan(): void
    {
        $this->assertSame('10.0.0.1', $this->ipYangTerbaca());
    }

    public function test_dengan_trusted_proxies_ip_asli_dari_header_forwarded(): void
    {
        $_SERVER['TRUSTED_PROXIES'] = $_ENV['TRUSTED_PROXIES'] = '*';
        $this->refreshApplication();

        $this->assertSame('203.0.113.9', $this->ipYangTerbaca());
    }
}
