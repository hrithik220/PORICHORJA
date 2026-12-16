<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Verifies that the application records the real client address when it runs
 * behind a reverse proxy (Render, or the Nginx front end in the Docker image).
 *
 * The audit trail stores Request::ip(). Without a trusted proxy chain the
 * application behind Render would store the proxy's address instead of the
 * patient's, which would make the audit trail misleading.
 *
 * The proxy list is configured from TRUSTED_PROXIES, which phpunit.xml sets
 * to "*" so the application boots with the same proxy trust as production.
 */
class TrustedProxyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // A route that records an audit entry, used to observe the resolved IP.
        Route::get('/_test/audit-ip', function () {
            app(AuditLogger::class)->log('test.proxy_ip');

            return response()->json(['ip' => request()->ip()]);
        });
    }

    public function test_client_ip_is_resolved_from_the_forwarded_header(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-For' => '203.0.113.7',
            'X-Forwarded-Proto' => 'https',
        ])->get('/_test/audit-ip');

        $response->assertOk();
        $response->assertJson(['ip' => '203.0.113.7']);
    }

    public function test_audit_log_records_the_forwarded_client_ip(): void
    {
        $this->withHeaders([
            'X-Forwarded-For' => '198.51.100.42',
        ])->get('/_test/audit-ip');

        $entry = AuditLog::where('action', 'test.proxy_ip')->latest('id')->first();

        $this->assertNotNull($entry, 'No audit entry was recorded.');
        $this->assertSame('198.51.100.42', $entry->ip_address);
    }

    public function test_the_client_address_is_taken_from_the_forwarded_chain(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-For' => '198.51.100.42, 10.0.0.1',
        ])->get('/_test/audit-ip');

        $response->assertOk();

        // Symfony reads the forwarded chain from right to left, so the
        // address closest to the application is the resolved client.
        $response->assertJson(['ip' => '10.0.0.1']);
    }
}
