<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'username', 'email', 'roles', 'photo', 'password', 'must_change_password', 'digital_signature'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function getInitialsAttribute(): string
    {
        $words = collect(preg_split('/\s+/', trim((string) $this->name)))
            ->filter(fn (?string $word) => filled($word) && ! preg_match('/^(dr|prof|ir|h|hj)\.?$/i', $word))
            ->values();

        if ($words->isEmpty()) {
            $words = collect(preg_split('/\s+/', trim((string) $this->name)))->filter()->values();
        }

        if ($words->count() >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1));
        }

        $single = $words->first() ?? 'U';

        return strtoupper(mb_substr($single, 0, 2));
    }

    public function getAvatarUrlAttribute(): string
    {
        if (filled($this->photo) && Storage::disk('public')->exists($this->photo)) {
            if (Route::has('users.avatar')) {
                return route('users.avatar', [
                    'user' => $this->id,
                    'v' => $this->updated_at?->timestamp ?? 1,
                ]);
            }

            return asset('storage/'.$this->photo);
        }

        $palette = [
            ['#1d4ed8', '#dbeafe'],
            ['#0f766e', '#ccfbf1'],
            ['#7c3aed', '#ede9fe'],
            ['#c2410c', '#ffedd5'],
            ['#be123c', '#ffe4e6'],
            ['#0369a1', '#e0f2fe'],
            ['#4338ca', '#e0e7ff'],
            ['#15803d', '#dcfce7'],
        ];

        $hash = abs(crc32(strtolower((string) ($this->username ?: $this->name))));
        [$fg, $bg] = $palette[$hash % count($palette)];
        $initials = htmlspecialchars($this->initials, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128">'
            .'<rect width="128" height="128" rx="64" fill="'.$bg.'"/>'
            .'<text x="50%" y="53%" dominant-baseline="middle" text-anchor="middle" '
            .'font-family="Manrope, Arial, sans-serif" font-size="48" font-weight="700" fill="'.$fg.'">'
            .$initials
            .'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class);
    }

    public function moduls(): BelongsToMany
    {
        return $this->belongsToMany(Modul::class, 'user_moduls')->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        $activeRoleId = session('active_role_id');
        if ($activeRoleId) {
            $activeRole = Role::find($activeRoleId);
            if ($activeRole !== null) {
                return $activeRole->kode === 'super_admin';
            }
        }

        if (in_array(strtolower((string) $this->roles), ['super admin', 'superadmin'], true)) {
            return true;
        }

        return $this->userRoles()
            ->whereHas('role', fn ($q) => $q->where('kode', 'super_admin'))
            ->exists();
    }

    public function isAdminPortal(): bool
    {
        $activeRole = $this->activeRole();
        if ($activeRole !== null && in_array($activeRole->kode, ['staff', 'dosen'], true)) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->hasPermission('pegawai.view')
            || $this->hasPermission('referensi.view')
            || $this->hasPermission('users.view')
            || $this->hasPermission('hak_akses.view')
            || $this->hasPermission('payroll.view');
    }

    public function activeRole(): ?Role
    {
        $activeRoleId = session('active_role_id');
        if ($activeRoleId) {
            return Role::with('permissions')->find($activeRoleId);
        }

        return $this->userRoles()->with('role.permissions')->first()?->role;
    }

    public function isDosenRole(): bool
    {
        $activeRole = $this->activeRole();
        if ($activeRole !== null) {
            return $activeRole->kode === 'dosen';
        }

        return strtolower((string) $this->roles) === 'dosen';
    }

    public function hasRoleId(int $roleId): bool
    {
        $activeRoleId = session('active_role_id');
        if ($activeRoleId) {
            return (int) $activeRoleId === $roleId;
        }

        return $this->userRoles()->where('role_id', $roleId)->exists();
    }

    /**
     * Returns null when unrestricted (universitas scope / super admin),
     * or an array of allowed unit_kerja_id (including OTK child units) for unit-scoped leaders.
     *
     * @return array<int, int>|null
     */
    public function scopedUnitKerjaIds(): ?array
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        $activeRoleId = session('active_role_id');
        $assignments = $this->userRoles()
            ->with(['role', 'unitKerja:id,jenis', 'jenisJabatanStruktural:id,kode'])
            ->when($activeRoleId, fn ($q) => $q->where('role_id', $activeRoleId))
            ->get();

        if ($assignments->isEmpty()) {
            // Legacy users without user_roles plotting: admin/superadmin unrestricted
            if (in_array(strtolower((string) $this->roles), ['super admin', 'superadmin', 'admin'], true)) {
                return null;
            }

            return [];
        }

        // Any universitas-scoped role, SDM/Kepegawaian OTK position, or root Universitas unit assignment grants university-wide visibility
        $sdmJabatanCodes = ['KBSDMU', 'OPSDM', 'STKEP'];
        if ($assignments->contains(fn (UserRole $ur) => $ur->role?->scope === 'universitas'
            || $ur->role?->kode === 'super_admin'
            || $ur->unitKerja?->jenis === 'universitas'
            || in_array(strtoupper((string) $ur->jenisJabatanStruktural?->kode), $sdmJabatanCodes, true))) {
            return null;
        }

        $unitAssignments = $assignments->filter(fn (UserRole $ur) => $ur->role?->scope === 'unit');
        if ($unitAssignments->isEmpty()) {
            return [];
        }

        $rootUnitIds = $unitAssignments
            ->pluck('unit_kerja_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($rootUnitIds->isEmpty() && session('active_unit_kerja_id')) {
            $rootUnitIds = collect([(int) session('active_unit_kerja_id')]);
        }

        if ($rootUnitIds->isEmpty() && $this->pegawai?->unit_kerja_id) {
            $rootUnitIds = collect([(int) $this->pegawai->unit_kerja_id]);
        }

        if ($rootUnitIds->isEmpty()) {
            return [];
        }

        // Expand descendant unit_kerjas via parent_id (OTK hierarchy)
        $allUnits = UnitKerja::query()->get(['id', 'parent_id']);
        $allowed = $rootUnitIds->all();
        $queue = $allowed;

        while ($queue !== []) {
            $currentId = array_shift($queue);
            foreach ($allUnits as $unit) {
                if ((int) $unit->parent_id === $currentId && ! in_array((int) $unit->id, $allowed, true)) {
                    $allowed[] = (int) $unit->id;
                    $queue[] = (int) $unit->id;
                }
            }
        }

        return array_values(array_unique($allowed));
    }

    /**
     * Get active modules accessible by this user (Principle of Least Exposure).
     *
     * @return Collection<int, Modul>
     */
    public function accessibleModules(): Collection
    {
        if (! Schema::hasTable('moduls')) {
            return collect();
        }

        if ($this->isSuperAdmin()) {
            return Modul::query()
                ->where('is_active', true)
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();
        }

        $allowedIds = collect();

        if (Schema::hasTable('user_moduls')) {
            $allowedIds = $allowedIds->merge($this->moduls()->pluck('moduls.id'));
        }

        if (Schema::hasTable('user_roles')) {
            $allowedIds = $allowedIds->merge($this->userRoles()->pluck('modul_id'));
        }

        $allowedIds = $allowedIds->filter()->unique()->values();

        if ($allowedIds->isEmpty()) {
            return Modul::query()
                ->where('is_active', true)
                ->where('kode', 'simpeg')
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();
        }

        return Modul::query()
            ->where('is_active', true)
            ->whereIn('id', $allowedIds)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function hasPermission(string $permissionCode): bool
    {
        $activeRoleId = session('active_role_id');

        if ($activeRoleId) {
            $role = Role::with('permissions')->find($activeRoleId);
            if ($role) {
                if ($role->kode === 'super_admin') {
                    return true;
                }

                return $role->permissions->contains('kode', $permissionCode);
            }
        }

        $assignedRoles = $this->userRoles()->with('role.permissions')->get();
        if ($assignedRoles->isNotEmpty()) {
            foreach ($assignedRoles as $userRole) {
                if ($userRole->role?->kode === 'super_admin') {
                    return true;
                }
                if ($userRole->role?->permissions->contains('kode', $permissionCode)) {
                    return true;
                }
            }

            return false;
        }

        return in_array(strtolower((string) $this->roles), ['super admin', 'superadmin', 'admin'], true);
    }
}
