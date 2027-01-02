<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class Tahap2SecurityAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limiter_blocks_after_five_failed_attempts(): void
    {
        $username = 'brute_test_'.uniqid();
        $user = User::factory()->create([
            'username' => $username,
            'roles' => 'staff',
            'password' => 'SiuiskuAman#2027',
        ]);

        $throttleKey = strtolower($username).'|127.0.0.1';
        RateLimiter::clear($throttleKey);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('loginproses'), [
                'login' => $username,
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('login');
        }

        // Percobaan ke-6 harus terkena rate limit dan dicatat di ActivityLog
        $this->post(route('loginproses'), [
            'login' => $username,
            'password' => 'salah-terus',
        ])->assertSessionHasErrors('login');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'category' => 'security',
            'title' => 'Login diblokir sementara (Rate Limit)',
        ]);

        RateLimiter::clear($throttleKey);
    }

    public function test_super_admin_can_view_global_audit_trail_and_revoke_sessions(): void
    {
        $superAdmin = User::factory()->create([
            'username' => 'superadmin_audit_'.uniqid(),
            'roles' => 'superadmin',
        ]);
        $staff = User::factory()->create([
            'username' => 'staff_audit_'.uniqid(),
            'roles' => 'staff',
        ]);

        ActivityLog::record($staff, 'security', 'Aksi Kritis Staff', 'Menguji audit global.', 'warning');

        // Super admin bisa melihat log staff lain pada scope=all
        $this->actingAs($superAdmin)
            ->get(route('activity.index', ['scope' => 'all']))
            ->assertOk()
            ->assertSee('Global Security Audit Trail')
            ->assertSee('Aksi Kritis Staff');

        // Export CSV global sukses
        $this->actingAs($superAdmin)
            ->get(route('activity.export', ['scope' => 'all']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // Revoke other sessions bekerja dan mencatat security log
        $this->actingAs($superAdmin)
            ->post(route('activity.revoke-other-sessions'))
            ->assertRedirect(route('activity.index'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'category' => 'security',
            'title' => 'Memutus sesi perangkat lain',
        ]);
    }

    public function test_backup_page_shows_system_health_and_sla_diagnostics(): void
    {
        $superAdmin = User::factory()->create([
            'username' => 'superadmin_health_'.uniqid(),
            'roles' => 'superadmin',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('pengaturan.backup.index'))
            ->assertOk()
            ->assertSee('Akun Password Default')
            ->assertSee('Status Storage Symlink')
            ->assertSee('Alert Keamanan (24 Jam)');
    }
}
