<?php

namespace App\Http\Controllers;

use App\DataTables\RoleDataTable;
use App\Http\Requests\HakAksesRequest;
use App\Models\ActivityLog;
use App\Models\JenisJabatanStruktural;
use App\Models\Modul;
use App\Models\OtkSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use App\Services\OtkExcelImportService;
use App\Services\OtkPenempatanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HakAksesController extends Controller
{
    public function index(RoleDataTable $dataTable, OtkPenempatanService $otkService)
    {
        $otkService->ensureInitialized();
        $otkMatrix = $otkService->buildMatrixData();
        $otkSetting = OtkSetting::current();
        $otkPresets = $otkService->sectionPresets();

        $users = User::orderBy('name')->get();
        $modules = Modul::orderBy('urutan')->orderBy('id')->get();
        $roles = Role::orderedByLevel()->get();
        $unitKerjas = UnitKerja::orderBy('urutan')->orderBy('id')->get();
        $jabatans = JenisJabatanStruktural::orderBy('urutan')->orderBy('id')->get();

        $userRoles = UserRole::with(['user', 'modul', 'role', 'unitKerja', 'jenisJabatanStruktural'])
            ->latest()
            ->get();

        return $dataTable->render('layouts.pages.hak-akses.index', compact(
            'users',
            'modules',
            'roles',
            'unitKerjas',
            'jabatans',
            'userRoles',
            'otkMatrix',
            'otkSetting',
            'otkPresets',
        ));
    }

    public function create()
    {
        $permissionsByMenu = Permission::orderBy('id')->get()->groupBy('menu');

        return view('layouts.pages.hak-akses.create', compact('permissionsByMenu'));
    }

    public function store(HakAksesRequest $request)
    {
        $validated = $request->validated();
        $validated['kode'] = strtolower(trim($validated['kode']));

        $role = Role::create([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'scope' => $validated['scope'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menambahkan role hak akses',
            "Menambahkan role {$role->nama} (scope: {$role->scope}).",
            'success',
        );

        return redirect()
            ->route('hak-akses.index')
            ->with('success', "Role {$role->nama} berhasil ditambahkan.");
    }

    public function edit(Role $hakAkse)
    {
        $hakAkse->load('permissions');
        $permissionsByMenu = Permission::orderBy('id')->get()->groupBy('menu');
        $selectedPermissions = $hakAkse->permissions->pluck('id')->all();

        return view('layouts.pages.hak-akses.edit', [
            'role' => $hakAkse,
            'permissionsByMenu' => $permissionsByMenu,
            'selectedPermissions' => $selectedPermissions,
        ]);
    }

    public function update(HakAksesRequest $request, Role $hakAkse)
    {
        $validated = $request->validated();
        $validated['kode'] = strtolower(trim($validated['kode']));

        $hakAkse->update([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'scope' => $validated['scope'],
            'deskripsi' => $validated['deskripsi'] ?? null,
        ]);

        $hakAkse->permissions()->sync($validated['permissions'] ?? []);

        ActivityLog::record(
            Auth::user(),
            'security',
            'Memperbarui hak akses role',
            "Memperbarui role {$hakAkse->nama} beserta matrix permission.",
            'info',
        );

        return redirect()
            ->route('hak-akses.index')
            ->with('success', "Hak akses role {$hakAkse->nama} berhasil diperbarui.");
    }

    public function destroy(Role $hakAkse)
    {
        if ($hakAkse->kode === 'super_admin') {
            return redirect()
                ->route('hak-akses.index')
                ->with('error', 'Role Super Admin tidak dapat dihapus.');
        }

        $nama = $hakAkse->nama;
        $hakAkse->delete();

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menghapus role hak akses',
            "Menghapus role {$nama}.",
            'warning',
        );

        return redirect()
            ->route('hak-akses.index')
            ->with('success', "Role {$nama} berhasil dihapus.");
    }

    public function storePlotting(HakAksesRequest $request)
    {
        $validated = $request->validated();
        $roleIds = ! empty($validated['role_ids'])
            ? array_values(array_unique(array_map('intval', (array) $validated['role_ids'])))
            : [(int) $validated['role_id']];

        foreach ($roleIds as $roleId) {
            $plot = UserRole::firstOrCreate([
                'user_id' => (int) $validated['user_id'],
                'modul_id' => (int) $validated['modul_id'],
                'role_id' => $roleId,
                'unit_kerja_id' => $validated['unit_kerja_id'] ?: null,
                'jenis_jabatan_struktural_id' => $validated['jenis_jabatan_struktural_id'] ?: null,
            ]);
            $plot->load(['user', 'role', 'unitKerja', 'modul']);

            ActivityLog::record(
                Auth::user(),
                'security',
                'Plotting hak akses user',
                "Menetapkan {$plot->user?->name} sebagai {$plot->displayTitle()} ({$plot->displayUnit()}) pada modul {$plot->modul?->nama}.",
                'success',
            );
        }

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', count($roleIds) > 1
                ? count($roleIds).' plotting hak akses pengguna berhasil ditambahkan.'
                : 'Plotting hak akses pengguna berhasil ditambahkan.');
    }

    public function destroyPlotting(UserRole $userRole)
    {
        $userRole->load(['user', 'role']);
        $label = "{$userRole->user?->name} - {$userRole->displayTitle()}";
        $userRole->delete();

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menghapus plotting hak akses user',
            "Menghapus plotting {$label}.",
            'warning',
        );

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', "Plotting hak akses ({$label}) berhasil dihapus.");
    }

    public function otkTemplate(OtkExcelImportService $service): StreamedResponse
    {
        return $service->downloadTemplate();
    }

    public function otkImport(Request $request, OtkExcelImportService $service): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,xls,xlsm,ods,csv,txt', 'max:10240'],
            'mode' => ['required', 'in:merge,full_sync'],
        ], [
            'file.required' => 'Pilih file Excel OTK yang akan diimport.',
            'file.extensions' => 'Format file harus berupa Excel (.xlsx, .xls, .xlsm, .ods) atau CSV (.csv).',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        try {
            $stats = $service->import($request->file('file'), $validated['mode']);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('hak-akses.index', ['tab' => 'import-otk'])
                ->with('error', 'File Excel OTK tidak dapat dibaca. Pastikan format sesuai template (.xlsx, .xls, .xlsm, .ods, atau .csv).');
        }

        if ($stats['users_updated'] === 0) {
            $detail = ! empty($stats['errors']) ? ' '.implode(' | ', array_slice($stats['errors'], 0, 3)) : '';

            return redirect()
                ->route('hak-akses.index', ['tab' => 'import-otk'])
                ->with('error', 'Tidak ada data OTK yang berhasil disinkronkan.'.$detail);
        }

        $modeLabel = $validated['mode'] === 'full_sync' ? 'Sinkronisasi Penuh OTK Baru' : 'Update & Tambah OTK';
        $msg = "Import OTK ({$modeLabel}) selesai: {$stats['users_updated']} pengguna diperbarui, {$stats['roles_synced']} plotting role disinkronkan";
        if ($stats['units_created'] > 0) {
            $msg .= ", {$stats['units_created']} unit kerja baru ditambahkan";
        }
        if ($stats['jabatans_created'] > 0) {
            $msg .= ", {$stats['jabatans_created']} jabatan struktural baru ditambahkan";
        }
        $msg .= '.';
        if (! empty($stats['errors'])) {
            $msg .= ' ('.count($stats['errors']).' baris dilewati: '.implode(' | ', array_slice($stats['errors'], 0, 3)).')';
        }

        ActivityLog::record(
            Auth::user(),
            'security',
            'Mengimpor Struktur OTK via Excel',
            $msg,
            'success',
        );

        return redirect()
            ->route('hak-akses.index', ['tab' => 'plotting'])
            ->with('success', $msg);
    }
}
