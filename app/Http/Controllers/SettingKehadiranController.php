<?php

namespace App\Http\Controllers;

use App\Http\Requests\GedungPresensiRequest;
use App\Http\Requests\SettingKehadiranRequest;
use App\Models\ActivityLog;
use App\Models\GedungPresensi;
use App\Models\SettingKehadiran;
use Illuminate\Support\Facades\Auth;

class SettingKehadiranController extends Controller
{
    public function index()
    {
        $setting = SettingKehadiran::current();
        $gedungs = GedungPresensi::orderBy('id')->get();

        return view('layouts.pages.setting-kehadiran.index', compact('setting', 'gedungs'));
    }

    public function update(SettingKehadiranRequest $request)
    {
        $validated = $request->validated();
        $setting = SettingKehadiran::current();

        $setting->update([
            'berlaku_keterlambatan' => $request->boolean('berlaku_keterlambatan'),
            'toleransi_terlambat' => (int) $validated['toleransi_terlambat'],
            'berlaku_pulang_cepat' => $request->boolean('berlaku_pulang_cepat'),
            'toleransi_pulang_cepat' => (int) $validated['toleransi_pulang_cepat'],
            'wajib_foto' => $request->boolean('wajib_foto'),
            'wajib_rencana_kegiatan' => $request->boolean('wajib_rencana_kegiatan'),
            'wajib_realisasi_kegiatan' => $request->boolean('wajib_realisasi_kegiatan'),
            'wajib_presensi_lokasi' => $request->boolean('wajib_presensi_lokasi'),
        ]);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Setting Kehadiran',
            "Memperbarui pengaturan kehadiran (toleransi terlambat {$setting->toleransi_terlambat} menit, pulang cepat {$setting->toleransi_pulang_cepat} menit).",
            'info',
        );

        return redirect()
            ->route('setting-kehadiran.index')
            ->with('success', 'Setting kehadiran berhasil disimpan.');
    }

    public function storeGedung(GedungPresensiRequest $request)
    {
        $validated = $request->validated();
        $gedung = GedungPresensi::create([
            'nama_gedung' => trim($validated['nama_gedung']),
            'latitude' => trim((string) $validated['latitude']),
            'longitude' => trim((string) $validated['longitude']),
            'radius_presensi' => $validated['radius_presensi'],
        ]);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambahkan Gedung Presensi',
            "Menambahkan gedung presensi {$gedung->nama_gedung} (radius {$gedung->radius_presensi} m).",
            'success',
        );

        return redirect()
            ->route('setting-kehadiran.index')
            ->with('success', 'Gedung presensi berhasil ditambahkan.');
    }

    public function updateGedung(GedungPresensiRequest $request, GedungPresensi $gedung)
    {
        $validated = $request->validated();
        $gedung->update([
            'nama_gedung' => trim($validated['nama_gedung']),
            'latitude' => trim((string) $validated['latitude']),
            'longitude' => trim((string) $validated['longitude']),
            'radius_presensi' => $validated['radius_presensi'],
        ]);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Gedung Presensi',
            "Memperbarui gedung presensi {$gedung->nama_gedung} (radius {$gedung->radius_presensi} m).",
            'info',
        );

        return redirect()
            ->route('setting-kehadiran.index')
            ->with('success', 'Gedung presensi berhasil diperbarui.');
    }

    public function destroyGedung(GedungPresensi $gedung)
    {
        $nama = $gedung->nama_gedung;
        $gedung->delete();

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Gedung Presensi',
            "Menghapus gedung presensi {$nama}.",
            'warning',
        );

        return redirect()
            ->route('setting-kehadiran.index')
            ->with('success', "Gedung presensi ({$nama}) berhasil dihapus.");
    }
}
