<?php

namespace App\Http\Controllers;

use App\Models\DokumenInternal;
use App\Models\JenisCuti;
use App\Models\JenisIzin;
use App\Models\KeluargaPegawai;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PinjamanPegawai;
use App\Models\PresensiHarian;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatHomebase;
use App\Models\RiwayatHubunganKerja;
use App\Models\RiwayatJabatanFungsional;
use App\Models\RiwayatJabatanStruktural;
use App\Models\RiwayatKlasifikasiSdm;
use App\Models\RiwayatPangkat;
use App\Models\RiwayatPegawai;
use App\Models\RiwayatPekerjaan;
use App\Models\RiwayatPendidikanFormal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalPegawaiController extends Controller
{
    private function resolvePegawai(Request $request): ?Pegawai
    {
        $user = $request->user();
        if (! $user || ! Schema::hasTable('pegawais')) {
            return null;
        }

        return Pegawai::query()
            ->with([
                'unitKerja',
                'statusAktif',
                'hubunganKerja',
                'klasifikasiSdm',
                'jabatanFungsional',
                'jabatanStruktural',
                'agama',
                'statusPernikahan',
                'bank',
                'golonganDarah',
                'suku',
                'atasanPegawai',
                'alamatProvinsi',
                'alamatKabupatenKota',
                'alamatKecamatan',
                'negara',
                'ktpProvinsi',
                'ktpKabupatenKota',
                'ktpKecamatan',
                'currentHomebase.homebaseUnit',
            ])
            ->where('user_id', $user->id)
            ->orWhere('email_perguruan_tinggi', $user->email)
            ->first();
    }

    public function biodata(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $activeMenu = (string) $request->query('menu', 'biodata');
        $isDosen = $this->isPegawaiDosen($pegawai);

        $panelRows = collect();
        $panelTitle = 'Biodata';

        if ($pegawai && $activeMenu !== 'biodata') {
            $panelTitles = [
                'keluarga' => 'Data Keluarga',
                'kepegawaian' => 'Riwayat Kepegawaian',
                'presensi' => 'Riwayat Presensi',
                'kualifikasi' => 'Riwayat Kualifikasi (Pendidikan, Diklat & Pekerjaan)',
                'kompetensi' => 'Riwayat Kompetensi',
                'pendidikan' => 'Pelaksanaan Pendidikan',
                'penelitian' => 'Pelaksanaan Penelitian',
                'pengabdian' => 'Pelaksanaan Pengabdian',
                'penunjang' => 'Penunjang',
                'pengembangan' => 'Pengembangan Diri',
                'slip-gaji' => 'Slip Gaji Saya',
                'permohonan' => 'Permohonan Cuti & Izin',
            ];
            $panelTitle = $panelTitles[$activeMenu] ?? 'Data Riwayat';

            if ($activeMenu === 'keluarga' && Schema::hasTable('keluarga_pegawais')) {
                $panelRows = KeluargaPegawai::where('pegawai_id', $pegawai->id)->latest('id')->get();
            } elseif ($activeMenu === 'kepegawaian' && Schema::hasTable('riwayat_homebases')) {
                $panelRows = RiwayatHomebase::with('homebaseUnit:id,nama')->where('pegawai_id', $pegawai->id)->latest('id')->get();
            } elseif ($activeMenu === 'presensi' && Schema::hasTable('presensi_harians')) {
                $panelRows = PresensiHarian::with('jenisKehadiran:id,nama')->where('pegawai_id', $pegawai->id)->orderByDesc('tanggal')->limit(31)->get();
            } elseif ($activeMenu === 'kualifikasi' && Schema::hasTable('riwayat_pendidikan_formals')) {
                $panelRows = RiwayatPendidikanFormal::where('pegawai_id', $pegawai->id)->latest('id')->get();
            } elseif ($activeMenu === 'slip-gaji' && Schema::hasTable('payroll_items')) {
                $panelRows = PayrollItem::with('periode')
                    ->where('pegawai_id', $pegawai->id)
                    ->join('periode_payrolls', 'periode_payrolls.id', '=', 'payroll_items.periode_payroll_id')
                    ->orderByDesc('periode_payrolls.tahun')
                    ->orderByDesc('periode_payrolls.bulan')
                    ->select('payroll_items.*')
                    ->get();
            } elseif ($activeMenu === 'permohonan' && Schema::hasTable('pengajuan_cutis')) {
                $panelRows = PengajuanCuti::with('jenisCuti:id,nama')->where('pegawai_id', $pegawai->id)->latest('id')->get();
            }
        }

        return view('layouts.pages.portal.biodata', [
            'pegawai' => $pegawai,
            'activeMenu' => $activeMenu,
            'isDosen' => $isDosen,
            'panelTitle' => $panelTitle,
            'panelRows' => $panelRows,
        ]);
    }

    private function isPegawaiDosen(?Pegawai $pegawai): bool
    {
        if (! $pegawai) {
            return false;
        }

        if (filled($pegawai->nidn) || $pegawai->jabatan_fungsional_id !== null) {
            return true;
        }

        $jenisJabatan = mb_strtolower((string) ($pegawai->klasifikasiSdm?->jenis_jabatan ?? ''));
        $namaKlasifikasi = mb_strtolower((string) ($pegawai->klasifikasiSdm?->nama ?? ''));

        if (str_contains($jenisJabatan, 'dosen') || str_contains($namaKlasifikasi, 'dosen')) {
            return true;
        }

        return false;
    }

    public function photo(Request $request): BinaryFileResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $filePath = $pegawai?->foto_path;
        abort_unless(is_string($filePath) && Storage::disk('local')->exists($filePath), 404);

        return response()->file(Storage::disk('local')->path($filePath), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.required' => 'Pilih file foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $oldPath = $pegawai->foto_path;
        $newPath = Storage::disk('local')->putFile("pegawai/{$pegawai->id}", $validated['foto']);
        $pegawai->update(['foto_path' => $newPath]);

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('portal.biodata')->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function kehadiran(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        $presensis = collect();
        if ($pegawai && Schema::hasTable('presensi_harians')) {
            $presensis = PresensiHarian::query()
                ->with('jenisKehadiran:id,kode,nama')
                ->where('pegawai_id', $pegawai->id)
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->orderByDesc('tanggal')
                ->get();
        }

        return view('layouts.pages.portal.kehadiran', [
            'pegawai' => $pegawai,
            'presensis' => $presensis,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'mode' => $request->query('mode', 'riwayat'),
        ]);
    }

    public function cuti(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $items = collect();
        $jenisCutis = Schema::hasTable('jenis_cutis') ? JenisCuti::query()->orderBy('nama')->get() : collect();

        if ($pegawai && Schema::hasTable('pengajuan_cutis')) {
            $items = PengajuanCuti::query()
                ->with('jenisCuti:id,kode,nama')
                ->where('pegawai_id', $pegawai->id)
                ->latest('created_at')
                ->get();
        }

        return view('layouts.pages.portal.cuti-izin', [
            'pegawai' => $pegawai,
            'tipe' => 'cuti',
            'items' => $items,
            'jenisOptions' => $jenisCutis,
        ]);
    }

    public function cutiStore(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'jenis_cuti_id' => ['required', 'exists:jenis_cutis,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $lamaHari = \Carbon\Carbon::parse($validated['tanggal_mulai'])->diffInDays(\Carbon\Carbon::parse($validated['tanggal_selesai'])) + 1;

        PengajuanCuti::create([
            'pegawai_id' => $pegawai->id,
            'jenis_cuti_id' => $validated['jenis_cuti_id'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'lama_cuti' => $lamaHari,
            'alasan' => $validated['alasan'],
            'status' => PengajuanCuti::STATUS_DIAJUKAN,
        ]);

        return redirect()->route('portal.cuti')->with('success', 'Pengajuan cuti berhasil dikirim dan menunggu persetujuan.');
    }

    public function izin(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $items = collect();
        $jenisIzins = Schema::hasTable('jenis_izins') ? JenisIzin::query()->orderBy('nama')->get() : collect();

        if ($pegawai && Schema::hasTable('pengajuan_izins')) {
            $items = PengajuanIzin::query()
                ->with('jenisIzin:id,kode,nama')
                ->where('pegawai_id', $pegawai->id)
                ->latest('created_at')
                ->get();
        }

        return view('layouts.pages.portal.cuti-izin', [
            'pegawai' => $pegawai,
            'tipe' => 'izin',
            'items' => $items,
            'jenisOptions' => $jenisIzins,
        ]);
    }

    public function izinStore(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'jenis_izin_id' => ['required', 'exists:jenis_izins,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:500'],
        ]);

        $lamaHari = \Carbon\Carbon::parse($validated['tanggal_mulai'])->diffInDays(\Carbon\Carbon::parse($validated['tanggal_selesai'])) + 1;

        PengajuanIzin::create([
            'pegawai_id' => $pegawai->id,
            'jenis_izin_id' => $validated['jenis_izin_id'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'lama_izin' => $lamaHari,
            'alasan' => $validated['alasan'],
            'status' => PengajuanIzin::STATUS_DIAJUKAN,
        ]);

        return redirect()->route('portal.izin')->with('success', 'Pengajuan izin berhasil dikirim dan menunggu persetujuan.');
    }

    // =========================================================================
    // PAYROLL SAYA (ESS — SELF SERVICE, STRICTLY SCOPED TO OWN PEGAWAI)
    // =========================================================================
    public function slipGajiIndex(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $items = collect();

        if ($pegawai && Schema::hasTable('payroll_items')) {
            $items = PayrollItem::query()
                ->with(['periode', 'sumberDana:id,kode,nama'])
                ->where('pegawai_id', $pegawai->id)
                ->join('periode_payrolls', 'periode_payrolls.id', '=', 'payroll_items.periode_payroll_id')
                ->orderByDesc('periode_payrolls.tahun')
                ->orderByDesc('periode_payrolls.bulan')
                ->select('payroll_items.*')
                ->get();
        }

        return view('layouts.pages.portal.slip-gaji', [
            'pegawai' => $pegawai,
            'items' => $items,
        ]);
    }

    public function slipGajiShow(Request $request, PayrollItem $item): View
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null && (int) $item->pegawai_id === (int) $pegawai->id, 403, 'Anda hanya dapat melihat slip gaji milik sendiri.');

        $item->load(['periode', 'pegawai.bank', 'sumberDana']);

        return view('layouts.pages.payroll.slip', [
            'item' => $item,
        ]);
    }

    public function pinjamanSaya(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $items = collect();

        if ($pegawai && Schema::hasTable('pinjaman_pegawais')) {
            $items = PinjamanPegawai::query()
                ->with('jenisPinjaman:id,kode,nama')
                ->where('pegawai_id', $pegawai->id)
                ->orderByDesc('tanggal_pinjam')
                ->get();
        }

        return view('layouts.pages.portal.pinjaman', [
            'pegawai' => $pegawai,
            'items' => $items,
        ]);
    }

    public function dokumen(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $items = collect();

        if (Schema::hasTable('dokumen_internals')) {
            $items = DokumenInternal::query()
                ->latest('created_at')
                ->limit(30)
                ->get();
        }

        return view('layouts.pages.portal.dokumen', [
            'pegawai' => $pegawai,
            'items' => $items,
        ]);
    }

    public function riwayat(Request $request, string $section = 'monitoring'): View
    {
        $pegawai = $this->resolvePegawai($request);
        $sub = (string) $request->query('sub', '');
        $rows = collect();

        $titles = [
            'monitoring' => 'Monitoring Data Riwayat',
            'keluarga' => 'Data Keluarga',
            'kepegawaian' => 'Riwayat Kepegawaian',
            'kualifikasi' => 'Riwayat Kualifikasi',
            'kompetensi' => 'Riwayat Kompetensi',
            'pendidikan' => 'Pelaksanaan Pendidikan',
            'penelitian' => 'Pelaksanaan Penelitian',
            'pengabdian' => 'Pelaksanaan Pengabdian',
            'penunjang' => 'Penunjang',
            'pengembangan' => 'Pengembangan Diri',
            'kompensasi' => 'Kompensasi',
        ];

        if ($pegawai) {
            if ($section === 'keluarga' && Schema::hasTable('keluarga_pegawais')) {
                $rows = KeluargaPegawai::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->when($sub !== '', fn ($q) => $q->where('hubungan', $sub))
                    ->latest('id')
                    ->get();
            } elseif ($section === 'kepegawaian') {
                $rows = match ($sub) {
                    'pangkat' => Schema::hasTable('riwayat_pangkats') ? RiwayatPangkat::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    'klasifikasi' => Schema::hasTable('riwayat_klasifikasi_sdms') ? RiwayatKlasifikasiSdm::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    'fungsional' => Schema::hasTable('riwayat_jabatan_fungsionals') ? RiwayatJabatanFungsional::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    'struktural' => Schema::hasTable('riwayat_jabatan_strukturals') ? RiwayatJabatanStruktural::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    'hubungan-kerja' => Schema::hasTable('riwayat_hubungan_kerjas') ? RiwayatHubunganKerja::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    default => Schema::hasTable('riwayat_homebases') ? RiwayatHomebase::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                };
            } elseif ($section === 'kualifikasi') {
                $rows = match ($sub) {
                    'diklat' => Schema::hasTable('riwayat_diklats') ? RiwayatDiklat::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    'pekerjaan' => Schema::hasTable('riwayat_pekerjaans') ? RiwayatPekerjaan::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    default => Schema::hasTable('riwayat_pendidikan_formals') ? RiwayatPendidikanFormal::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                };
            } elseif ($section === 'monitoring' && Schema::hasTable('riwayat_pegawais')) {
                $rows = RiwayatPegawai::query()
                    ->with('jenisRiwayat:id,nama')
                    ->where('pegawai_id', $pegawai->id)
                    ->latest('id')
                    ->get();
            }
        }

        return view('layouts.pages.portal.riwayat', [
            'pegawai' => $pegawai,
            'section' => $section,
            'sub' => $sub,
            'title' => $titles[$section] ?? 'Data Riwayat',
            'rows' => $rows,
        ]);
    }
}
