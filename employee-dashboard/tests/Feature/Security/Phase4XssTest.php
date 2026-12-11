<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\CrossOriginProtection;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Regression tests for the Phase 4 XSS fixes:
 *  - the compact staff task table escapes task titles like the full table,
 *  - the org-chart data-employee attribute cannot be broken out of.
 */
class Phase4XssTest extends TestCase
{
    public function test_cross_origin_mutation_is_rejected(): void
    {
        $this->postJson('/logout', [], [
            'Origin' => 'https://attacker.example',
        ])->assertForbidden();
    }

    public function test_origin_validation_uses_request_host_not_app_url(): void
    {
        config(['app.url' => 'http://localhost:8000']);
        $request = Request::create('http://dashboard.local:8000/login', 'POST', [], [], [], [
            'HTTP_ORIGIN' => 'http://dashboard.local:8000',
        ]);

        $response = app(CrossOriginProtection::class)->handle(
            $request,
            fn () => response('ok')
        );

        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_global_middleware_rejects_xss_payload(): void
    {
        $this->postJson('/api/login', [
            'username' => 'staff',
            'password' => '<script>alert(1)</script>',
        ])->assertUnprocessable()
            ->assertJsonPath('data.password.0', 'Payload tidak aman: kode HTML atau XSS terdeteksi.');
    }

    public function test_global_middleware_rejects_sql_injection_payload(): void
    {
        $this->postJson('/api/login', [
            'username' => "' OR 1=1 --",
            'password' => 'password',
        ])->assertUnprocessable();
    }

    public function test_global_responses_include_browser_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader('Content-Security-Policy');
    }

    public function test_local_csp_allows_vite_assets_and_hot_module_connection(): void
    {
        config(['app.env' => 'local']);

        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('http://127.0.0.1:5173', $csp);
        $this->assertStringContainsString('ws://127.0.0.1:5173', $csp);
    }

    public function test_production_csp_does_not_allow_vite_dev_server(): void
    {
        config(['app.env' => 'production']);

        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('127.0.0.1:5173', $csp);
    }

    public function test_both_task_table_brackets_escape_task_titles(): void
    {
        $source = file_get_contents(resource_path('views/component/tableTugas.blade.php'));

        // Compact card and full table must both pass judul_tugas through the
        // HTML escaper before inserting it with innerHTML.
        $this->assertSame(
            2,
            substr_count($source, 'const judul = staffEscapeHtml(t.judul_tugas);'),
        );
    }

    public function test_org_chart_card_escapes_employee_payload(): void
    {
        $member = (object) [
            'id' => 'NODE-1',
            'nama' => "O'Reilly <script>alert(1)</script>",
            'jabatan' => 'Direktur',
            'divisi' => 'A',
            'status_kerja' => 'tetap',
            'garis_putus' => false,
            'email' => 'x@example.test',
            'no_telepon' => '123',
            'keterangan' => '-',
            'foto' => null,
            'karyawan' => null,
            'parent_id' => null,
            'urutan' => 1,
        ];

        $html = view('hrd.partials.org_card_item', [
            'member' => $member,
            'canManage' => false,
        ])->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&#039;', $html);
    }
}
