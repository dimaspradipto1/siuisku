<?php

namespace App\Http\Controllers;

use App\DataTables\UsersDataTable;
use App\Http\Requests\UserRequest;
use App\Models\ActivityLog;
use App\Models\JenisJabatanStruktural;
use App\Models\Modul;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserController extends Controller
{
    private function otkOptions(): array
    {
        return [
            'modules' => Modul::orderBy('urutan')->orderBy('id')->get(),
            'roles' => Role::orderedByLevel()->get(),
            'unitKerjas' => UnitKerja::orderBy('urutan')->orderBy('id')->get(),
            'jabatans' => JenisJabatanStruktural::orderBy('urutan')->orderBy('id')->get(),
        ];
    }

    public function index(UsersDataTable $dataTable, Request $request)
    {
        $selectedRoleId = $request->query('role_id');
        $selectedRole = $request->query('role');

        $allUsers = User::with('userRoles.role')->get();
        $totalUsers = $allUsers->count();

        $superAdminCount = $allUsers->filter(fn (User $u) => $u->userRoles->contains(fn (UserRole $ur) => $ur->role?->kode === 'super_admin')
            || in_array(strtolower((string) $u->roles), ['super admin', 'superadmin'], true))->count();

        $adminCount = $allUsers->filter(fn (User $u) => $u->userRoles->contains(fn (UserRole $ur) => $ur->role?->kode === 'admin_kepegawaian')
            || strtolower((string) $u->roles) === 'admin')->count();

        $staffCount = $allUsers->filter(fn (User $u) => $u->userRoles->contains(fn (UserRole $ur) => $ur->role?->kode === 'staff')
            || strtolower((string) $u->roles) === 'staff')->count();

        return $dataTable->render('layouts.pages.users.index', array_merge(
            compact(
                'totalUsers',
                'superAdminCount',
                'adminCount',
                'staffCount',
                'selectedRoleId',
                'selectedRole',
            ),
            $this->otkOptions(),
        ));
    }

    public function create()
    {
        return view('layouts.pages.users.create', $this->otkOptions());
    }

    public function store(UserRequest $request)
    {
        $validated = $request->validated();

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('avatars', 'public');
        }

        $assignments = $validated['role_assignments'] ?? [];
        $primaryRoleLabel = $this->resolvePrimaryRoleLabel($assignments, $validated['roles'] ?? 'staff');

        $usingDefaultPassword = ! filled($validated['password'] ?? null);

        $created = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'roles' => $primaryRoleLabel,
            'photo' => $photoPath,
            'password' => $usingDefaultPassword ? 'password' : $validated['password'],
            'must_change_password' => $usingDefaultPassword,
        ]);

        $this->syncUserRoles($created, $assignments);
        $this->syncUserPegawaiNup($created, $validated['nip'] ?? null);

        if (Schema::hasTable('user_moduls') && ($request->has('modul_ids') || $request->boolean('sync_moduls'))) {
            $created->moduls()->sync($validated['modul_ids'] ?? []);
        }

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambahkan user baru',
            "Menambahkan akun {$created->name} ({$created->username}).",
            'success',
        );

        return redirect()
            ->route('users.index')
            ->with('success', 'User baru berhasil ditambahkan.');
    }

    public function bulkResetPassword(Request $request)
    {
        abort_unless($request->user()?->hasPermission('users.update') || $request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'selected_ids' => ['required', 'array', 'min:1', 'max:200'],
            'selected_ids.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'new_password' => ['nullable', 'string', 'min:6', 'max:100'],
        ], [
            'selected_ids.required' => 'Pilih minimal satu pengguna yang ingin direset password-nya.',
            'new_password.min' => 'Password baru minimal 6 karakter (atau kosongkan untuk default: password).',
        ]);

        $newPassword = filled($validated['new_password'] ?? null)
            ? (string) $validated['new_password']
            : 'password';
        $isDefault = ! filled($validated['new_password'] ?? null);

        $users = User::query()
            ->whereIn('id', array_map('intval', $validated['selected_ids']))
            ->get();

        $updatedNames = [];
        foreach ($users as $target) {
            // Lindungi akun superadmin agar tidak direset oleh non-superadmin
            if (strtolower((string) $target->username) === 'superadmin' && ! $request->user()?->isSuperAdmin()) {
                continue;
            }
            $target->password = $newPassword;
            $target->must_change_password = $isDefault;
            $target->save();
            $updatedNames[] = $target->username;
        }

        $count = count($updatedNames);
        if ($count === 0) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Tidak ada pengguna yang dapat direset password-nya.');
        }

        ActivityLog::record(
            Auth::user(),
            'security',
            'Reset password massal pengguna',
            "Mereset password untuk {$count} pengguna (".implode(', ', array_slice($updatedNames, 0, 10)).($count > 10 ? ', ...' : '').').',
            'warning',
        );

        $pwdInfo = $isDefault ? 'password default (password)' : 'password baru yang ditentukan';

        return redirect()
            ->route('users.index')
            ->with('success', "Password {$count} pengguna terpilih berhasil direset ke {$pwdInfo}.");
    }

    public function avatar(User $user): BinaryFileResponse
    {
        abort_unless(filled($user->photo) && Storage::disk('public')->exists($user->photo), 404);

        return response()->file(Storage::disk('public')->path($user->photo), [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function show(User $user)
    {
        $user->load(['userRoles.modul', 'userRoles.role', 'userRoles.unitKerja', 'userRoles.jenisJabatanStruktural']);

        return view('layouts.pages.users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $relations = ['pegawai', 'userRoles.modul', 'userRoles.role', 'userRoles.unitKerja', 'userRoles.jenisJabatanStruktural'];
        if (Schema::hasTable('user_moduls')) {
            $relations[] = 'moduls';
        }
        $user->load($relations);
        if (! Schema::hasTable('user_moduls')) {
            $user->setRelation('moduls', collect());
        }

        return view('layouts.pages.users.edit', array_merge(
            compact('user'),
            $this->otkOptions(),
        ));
    }

    public function update(UserRequest $request, User $user)
    {
        $validated = $request->validated();
        $assignments = $validated['role_assignments'] ?? null;

        $data = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'roles' => $assignments !== null
                ? $this->resolvePrimaryRoleLabel($assignments, $validated['roles'] ?? $user->roles)
                : ($validated['roles'] ?? $user->roles),
        ];

        if ($request->hasFile('photo')) {
            if (filled($user->photo) && Storage::disk('public')->exists($user->photo)) {
                Storage::disk('public')->delete($user->photo);
            }
            $data['photo'] = $request->file('photo')->store('avatars', 'public');
        }

        if (filled($validated['password'] ?? null)) {
            $data['password'] = $validated['password'];
        }

        $user->update($data);

        if ($request->has('nip')) {
            $this->syncUserPegawaiNup($user, $validated['nip'] ?? null);
        }

        if ($assignments !== null) {
            $this->syncUserRoles($user, $assignments);
        }

        if (Schema::hasTable('user_moduls') && ($request->has('modul_ids') || $request->boolean('sync_moduls'))) {
            $user->moduls()->sync($validated['modul_ids'] ?? []);
        }

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui data user',
            "Memperbarui akun {$user->name} ({$user->username}).",
            'info',
        );

        return redirect()
            ->route('users.index')
            ->with('success', "Data user {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        if (Auth::id() === $user->id) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if (filled($user->photo) && Storage::disk('public')->exists($user->photo)) {
            Storage::disk('public')->delete($user->photo);
        }

        $name = $user->name;
        $user->delete();

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus user',
            "Menghapus akun {$name}.",
            'warning',
        );

        return redirect()
            ->route('users.index')
            ->with('success', "User {$name} berhasil dihapus.");
    }

    /**
     * @param  array<int, array<string, mixed>>  $assignments
     */
    private function syncUserRoles(User $user, array $assignments): void
    {
        $user->userRoles()->delete();

        $seen = [];
        foreach ($assignments as $item) {
            if (empty($item['modul_id'])) {
                continue;
            }

            $roleIds = ! empty($item['role_ids'])
                ? array_values(array_unique(array_filter(array_map('intval', (array) $item['role_ids']))))
                : (! empty($item['role_id']) ? [(int) $item['role_id']] : []);

            $unitId = ! empty($item['unit_kerja_id']) ? (int) $item['unit_kerja_id'] : null;
            $jabatanId = ! empty($item['jenis_jabatan_struktural_id']) ? (int) $item['jenis_jabatan_struktural_id'] : null;

            foreach ($roleIds as $roleId) {
                $key = "{$item['modul_id']}:{$roleId}:{$unitId}:{$jabatanId}";
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                UserRole::create([
                    'user_id' => $user->id,
                    'modul_id' => (int) $item['modul_id'],
                    'role_id' => $roleId,
                    'unit_kerja_id' => $unitId,
                    'jenis_jabatan_struktural_id' => $jabatanId,
                ]);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $assignments
     */
    private function resolvePrimaryRoleLabel(array $assignments, string $fallback): string
    {
        $first = $assignments[0] ?? null;
        if (! $first) {
            return $fallback;
        }

        if (! empty($first['jenis_jabatan_struktural_id'])) {
            $jabatan = JenisJabatanStruktural::find($first['jenis_jabatan_struktural_id']);
            if ($jabatan) {
                return $jabatan->nama;
            }
        }

        $firstRoleId = ! empty($first['role_ids'])
            ? (int) ((array) $first['role_ids'])[0]
            : (! empty($first['role_id']) ? (int) $first['role_id'] : null);

        if ($firstRoleId) {
            $role = Role::find($firstRoleId);
            if ($role) {
                return $role->nama;
            }
        }

        return $fallback;
    }

    private function syncUserPegawaiNup(User $user, ?string $rawNip): void
    {
        if (! Schema::hasTable('pegawais')) {
            return;
        }

        $nip = filled($rawNip) ? trim((string) $rawNip) : null;
        $pegawai = $user->pegawai()->first();

        if ($pegawai) {
            $pegawai->update(['nip' => $nip]);

            return;
        }

        if ($nip !== null) {
            Pegawai::create([
                'user_id' => $user->id,
                'nip' => $nip,
                'nama' => $user->name,
                'email' => $user->email,
            ]);
        }
    }
}
