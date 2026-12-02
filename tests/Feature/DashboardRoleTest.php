<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_admin_and_staff_each_see_tailored_dashboard(): void
    {
        $superAdmin = User::create([
            'name' => 'Super Admin UIS',
            'username' => 'superadmin_dash',
            'email' => 'sa_dash@uis.ac.id',
            'roles' => 'super admin',
            'password' => 'password',
        ]);

        $admin = User::create([
            'name' => 'Admin HR UIS',
            'username' => 'admin_dash',
            'email' => 'adm_dash@uis.ac.id',
            'roles' => 'admin',
            'password' => 'password',
        ]);

        $staff = User::create([
            'name' => 'Dimas Pradipto',
            'username' => 'dimas_dash',
            'email' => 'dimas_dash@uis.ac.id',
            'roles' => 'staff',
            'password' => 'password',
        ]);

        // 1. Super Admin
        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Super Admin')
            ->assertSee('Akun Pengguna &amp; Modul', false)
            ->assertSee('Aktivitas Sistem Terbaru')
            ->assertDontSee('Growth Command Center')
            ->assertDontSee('Alex Thompson');

        // 2. Admin HR
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Admin Kepegawaian')
            ->assertSee('Status Payroll Terakhir')
            ->assertDontSee('Dashboard Super Admin')
            ->assertDontSee('Growth Command Center');

        // 3. Pengguna / Staff
        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dimas Pradipto')
            ->assertSee('Slip Gaji Saya')
            ->assertSee('Kehadiran Bulan Ini')
            ->assertSee('Pinjaman Aktif')
            ->assertDontSee('Dashboard Super Admin')
            ->assertDontSee('Dashboard Admin Kepegawaian')
            ->assertDontSee('Growth Command Center');
    }
}
