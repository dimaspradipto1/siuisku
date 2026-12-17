<?php

namespace App\Http\Controllers;

use App\Models\JenisPinjaman;
use App\Models\KomponenGaji;
use App\Models\LevelTunjanganStruktural;
use App\Models\ParameterPayroll;
use App\Models\Pegawai;
use App\Models\PenandatanganPayroll;
use App\Models\PeriodePayroll;
use App\Models\PotonganRutin;
use App\Models\SkalaGajiPokok;
use App\Models\StatusPajak;
use App\Models\SumberDana;
use App\Models\TarifTerBulanan;
use App\Models\TunjanganFungsionalDosen;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PayrollMasterController extends Controller
{
    // =========================================================================
    // 1. STATUS PAJAK (PTKP & TER PP 58/2023)
    // =========================================================================
    public function statusPajakIndex(Request $request): View
    {
        $items = StatusPajak::query()->orderBy('kategori_ter')->orderBy('ptkp_tahunan')->orderBy('kode')->get();
        $terByKategori = TarifTerBulanan::query()
            ->orderBy('kategori_ter')
            ->orderBy('batas_bawah')
            ->get()
            ->groupBy('kategori_ter');

        return view('layouts.pages.referensi.payroll.status-pajak', [
            'items' => $items,
            'terByKategori' => $terByKategori,
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function statusPajakStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:10', 'unique:status_pajaks,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'kategori_ter' => ['required', Rule::in(['A', 'B', 'C'])],
            'ptkp_tahunan' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        StatusPajak::create($validated + ['kode' => strtoupper(trim($validated['kode'])), 'is_active' => true]);

        return redirect()->route('status-pajak.index')->with('success', 'Status pajak berhasil ditambahkan.');
    }

    public function statusPajakUpdate(Request $request, StatusPajak $statusPajak): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:10', Rule::unique('status_pajaks', 'kode')->ignore($statusPajak->id)],
            'nama' => ['required', 'string', 'max:100'],
            'kategori_ter' => ['required', Rule::in(['A', 'B', 'C'])],
            'ptkp_tahunan' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $statusPajak->update([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('status-pajak.index')->with('success', 'Status pajak berhasil diperbarui.');
    }

    public function statusPajakDestroy(StatusPajak $statusPajak): RedirectResponse
    {
        $statusPajak->delete();

        return redirect()->route('status-pajak.index')->with('success', 'Status pajak berhasil dihapus.');
    }

    // =========================================================================
    // 2. PERIODE PAYROLL (CUT-OFF 25 KE 25)
    // =========================================================================
    public function periodePayrollIndex(Request $request): View
    {
        $items = PeriodePayroll::query()
            ->with('sumberDana:id,kode,nama')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $sumberDanas = SumberDana::query()->where('is_active', true)->orderBy('nama')->get(['id', 'kode', 'nama']);
        $parameter = ParameterPayroll::current();

        return view('layouts.pages.referensi.payroll.periode-payroll', [
            'items' => $items,
            'sumberDanas' => $sumberDanas,
            'cutoffTanggal' => $parameter->cutoff_tanggal,
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function periodePayrollStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'nama' => ['nullable', 'string', 'max:100'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'tanggal_bayar' => ['nullable', 'date'],
            'sumber_dana_id' => ['nullable', 'exists:sumber_danas,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $tahun = (int) $validated['tahun'];
        $bulan = (int) $validated['bulan'];
        $kode = sprintf('%04d-%02d', $tahun, $bulan);

        if (PeriodePayroll::query()->where('kode', $kode)->exists()) {
            return redirect()->route('periode-payroll.index')->with('error', "Periode payroll {$kode} sudah ada.");
        }

        $cutoff = max(1, min(28, (int) ParameterPayroll::current()->cutoff_tanggal));
        $baseDate = Carbon::create($tahun, $bulan, $cutoff);
        $tanggalSelesai = $validated['tanggal_selesai'] ?? $baseDate->toDateString();
        $tanggalMulai = $validated['tanggal_mulai'] ?? $baseDate->copy()->subMonthNoOverflow()->day($cutoff)->toDateString();
        $tanggalBayar = $validated['tanggal_bayar'] ?? $baseDate->copy()->endOfMonth()->toDateString();
        $nama = trim((string) ($validated['nama'] ?? '')) ?: 'Payroll '.$baseDate->translatedFormat('F Y');

        PeriodePayroll::create([
            'kode' => $kode,
            'nama' => $nama,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'tanggal_bayar' => $tanggalBayar,
            'sumber_dana_id' => $validated['sumber_dana_id'] ?? null,
            'status' => 'draft',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('periode-payroll.index')->with('success', "Periode {$nama} berhasil dibuat (cut-off {$tanggalMulai} s.d. {$tanggalSelesai}).");
    }

    public function periodePayrollUpdate(Request $request, PeriodePayroll $periodePayroll): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'tanggal_bayar' => ['nullable', 'date'],
            'sumber_dana_id' => ['nullable', 'exists:sumber_danas,id'],
            'status' => ['required', Rule::in(array_keys(PeriodePayroll::STATUS_LABELS))],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $periodePayroll->update($validated);

        return redirect()->route('periode-payroll.index')->with('success', 'Periode payroll berhasil diperbarui.');
    }

    public function periodePayrollDestroy(PeriodePayroll $periodePayroll): RedirectResponse
    {
        if ($periodePayroll->isLocked()) {
            return redirect()->route('periode-payroll.index')->with('error', 'Periode payroll yang sudah Final/Dibayarkan tidak dapat dihapus.');
        }

        $periodePayroll->delete();

        return redirect()->route('periode-payroll.index')->with('success', 'Periode payroll berhasil dihapus.');
    }

    // =========================================================================
    // 3. SUMBER DANA (PILIHAN PEMBAYARAN)
    // =========================================================================
    public function sumberDanaIndex(Request $request): View
    {
        return view('layouts.pages.referensi.payroll.sumber-dana', [
            'items' => SumberDana::query()->orderBy('kode')->get(),
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function sumberDanaStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:sumber_danas,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'metode_pembayaran' => ['required', Rule::in(array_keys(SumberDana::METODE_LABELS))],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:60'],
            'atas_nama' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        SumberDana::create($validated + ['kode' => strtoupper(trim($validated['kode'])), 'is_active' => true]);

        return redirect()->route('sumber-dana.index')->with('success', 'Sumber dana berhasil ditambahkan.');
    }

    public function sumberDanaUpdate(Request $request, SumberDana $sumberDana): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('sumber_danas', 'kode')->ignore($sumberDana->id)],
            'nama' => ['required', 'string', 'max:150'],
            'metode_pembayaran' => ['required', Rule::in(array_keys(SumberDana::METODE_LABELS))],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:60'],
            'atas_nama' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $sumberDana->update([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('sumber-dana.index')->with('success', 'Sumber dana berhasil diperbarui.');
    }

    public function sumberDanaDestroy(SumberDana $sumberDana): RedirectResponse
    {
        $sumberDana->delete();

        return redirect()->route('sumber-dana.index')->with('success', 'Sumber dana berhasil dihapus.');
    }

    // =========================================================================
    // 4. KOMPONEN GAJI
    // =========================================================================
    public function komponenGajiIndex(Request $request): View
    {
        return view('layouts.pages.referensi.payroll.komponen-gaji', [
            'items' => KomponenGaji::query()->orderBy('urutan')->orderBy('kode')->get(),
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function komponenGajiStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:komponen_gajis,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['pendapatan', 'potongan'])],
            'sifat' => ['required', Rule::in(['tetap', 'variabel'])],
            'metode_hitung' => ['required', Rule::in(array_keys(KomponenGaji::METODE_LABELS))],
            'nilai_default' => ['nullable', 'numeric', 'min:0'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        KomponenGaji::create([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'nilai_default' => $validated['nilai_default'] ?? 0,
            'urutan' => $validated['urutan'] ?? 0,
            'kena_pajak' => $request->boolean('kena_pajak'),
            'masuk_bpjs' => $request->boolean('masuk_bpjs'),
            'is_active' => true,
        ]);

        return redirect()->route('komponen-gaji.index')->with('success', 'Komponen gaji berhasil ditambahkan.');
    }

    public function komponenGajiUpdate(Request $request, KomponenGaji $komponenGaji): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('komponen_gajis', 'kode')->ignore($komponenGaji->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['pendapatan', 'potongan'])],
            'sifat' => ['required', Rule::in(['tetap', 'variabel'])],
            'metode_hitung' => ['required', Rule::in(array_keys(KomponenGaji::METODE_LABELS))],
            'nilai_default' => ['nullable', 'numeric', 'min:0'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $komponenGaji->update([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'nilai_default' => $validated['nilai_default'] ?? 0,
            'urutan' => $validated['urutan'] ?? 0,
            'kena_pajak' => $request->boolean('kena_pajak'),
            'masuk_bpjs' => $request->boolean('masuk_bpjs'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('komponen-gaji.index')->with('success', 'Komponen gaji berhasil diperbarui.');
    }

    public function komponenGajiDestroy(KomponenGaji $komponenGaji): RedirectResponse
    {
        $komponenGaji->delete();

        return redirect()->route('komponen-gaji.index')->with('success', 'Komponen gaji berhasil dihapus.');
    }

    // =========================================================================
    // 5. MKG / SKALA GAJI POKOK + TUNJANGAN STRUKTURAL/FUNGSIONAL + PARAMETER
    // =========================================================================
    public function skalaGajiIndex(Request $request): View
    {
        $years = range(0, 30, 2);
        $skalaRows = SkalaGajiPokok::query()->get();
        $matrix = [];
        foreach ($skalaRows as $row) {
            $matrix[$row->jenjang_pendidikan][$row->masa_kerja_tahun] = $row;
        }

        return view('layouts.pages.referensi.payroll.skala-gaji', [
            'jenjangList' => SkalaGajiPokok::JENJANG_LIST,
            'years' => $years,
            'matrix' => $matrix,
            'levels' => LevelTunjanganStruktural::query()->orderBy('level')->get(),
            'fungsionals' => TunjanganFungsionalDosen::query()->orderBy('urutan')->get(),
            'parameter' => ParameterPayroll::current(),
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function skalaGajiUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'skala' => ['required', 'array'],
            'skala.*.*' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($validated['skala'] as $jenjang => $yearMap) {
            foreach ($yearMap as $year => $nominal) {
                SkalaGajiPokok::updateOrCreate(
                    ['jenjang_pendidikan' => $jenjang, 'masa_kerja_tahun' => (int) $year],
                    ['gaji_pokok' => (int) $nominal, 'is_active' => true],
                );
            }
        }

        return redirect()->route('skala-gaji.index')->with('success', 'Matriks Skala Gaji Pokok (MKG) berhasil disimpan.');
    }

    public function levelStrukturalStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'level' => ['required', 'integer', 'min:1', 'max:99', 'unique:level_tunjangan_strukturals,level'],
            'nama' => ['required', 'string', 'max:120'],
            'tunjangan_bulanan' => ['required', 'integer', 'min:0'],
            'koefisien_fungsional' => ['required', 'numeric', 'min:0', 'max:5'],
            'cakupan_jabatan' => ['nullable', 'string', 'max:255'],
        ]);

        LevelTunjanganStruktural::create($validated + ['is_active' => true]);

        return redirect()->route('skala-gaji.index', ['tab' => 'struktural'])->with('success', "Level {$validated['level']} ({$validated['nama']}) berhasil ditambahkan.");
    }

    public function levelStrukturalUpdate(Request $request, LevelTunjanganStruktural $levelStruktural): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'tunjangan_bulanan' => ['required', 'integer', 'min:0'],
            'koefisien_fungsional' => ['required', 'numeric', 'min:0', 'max:5'],
            'cakupan_jabatan' => ['nullable', 'string', 'max:255'],
        ]);

        $levelStruktural->update($validated);

        return redirect()->route('skala-gaji.index', ['tab' => 'struktural'])->with('success', "Level {$levelStruktural->level} ({$levelStruktural->nama}) berhasil diperbarui.");
    }

    public function levelStrukturalDestroy(LevelTunjanganStruktural $levelStruktural): RedirectResponse
    {
        $levelStruktural->delete();

        return redirect()->route('skala-gaji.index', ['tab' => 'struktural'])->with('success', 'Level tunjangan struktural berhasil dihapus.');
    }

    public function tunjanganFungsionalStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:tunjangan_fungsional_dosens,kode'],
            'nama' => ['required', 'string', 'max:100'],
            'tunjangan_dasar' => ['required', 'integer', 'min:0'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);

        TunjanganFungsionalDosen::create([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'urutan' => $validated['urutan'] ?? (TunjanganFungsionalDosen::max('urutan') + 1),
            'is_active' => true,
        ]);

        return redirect()->route('skala-gaji.index', ['tab' => 'fungsional'])->with('success', "Tunjangan fungsional {$validated['nama']} berhasil ditambahkan.");
    }

    public function tunjanganFungsionalUpdate(Request $request, TunjanganFungsionalDosen $tunjanganFungsional): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'tunjangan_dasar' => ['required', 'integer', 'min:0'],
        ]);

        $tunjanganFungsional->update($validated);

        return redirect()->route('skala-gaji.index', ['tab' => 'fungsional'])->with('success', "Tunjangan fungsional {$tunjanganFungsional->nama} berhasil diperbarui.");
    }

    public function tunjanganFungsionalDestroy(TunjanganFungsionalDosen $tunjanganFungsional): RedirectResponse
    {
        $tunjanganFungsional->delete();

        return redirect()->route('skala-gaji.index', ['tab' => 'fungsional'])->with('success', 'Tunjangan fungsional dosen berhasil dihapus.');
    }

    public function parameterUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'umk_minimum' => ['required', 'integer', 'min:0'],
            'batas_bruto_maks' => ['required', 'integer', 'min:0'],
            'kenaikan_berkala_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'maks_masa_kerja_tahun' => ['required', 'integer', 'min:1', 'max:60'],
            'tunj_pasangan_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'tunj_anak_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'maks_jumlah_anak' => ['required', 'integer', 'min:0', 'max:10'],
            'tunj_fungsional_tendik_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'basis_bpjs' => ['required', Rule::in(['gp_tunjangan_tetap', 'bruto'])],
            'jht_pegawai_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'jp_pegawai_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'batas_upah_jp' => ['required', 'integer', 'min:0'],
            'bpjs_kes_pegawai_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'batas_upah_bpjs_kes' => ['required', 'integer', 'min:0'],
            'bpjs_kes_staf_tetap' => ['required', 'integer', 'min:0'],
            'jkk_pemberi_kerja_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'jkm_pemberi_kerja_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'bpjs_kes_pemberi_kerja_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'metode_pph21' => ['required', Rule::in(['gross', 'gross_up', 'ditanggung_yayasan'])],
            'potongan_alpa_per_hari' => ['required', 'integer', 'min:0'],
            'potongan_terlambat_per_kejadian' => ['required', 'integer', 'min:0'],
            'cutoff_tanggal' => ['required', 'integer', 'min:1', 'max:28'],
            'penandatangan_slip' => ['nullable', 'string', 'max:150'],
        ]);

        ParameterPayroll::current()->update($validated);

        return redirect()->route('skala-gaji.index', ['tab' => 'parameter'])->with('success', 'Parameter global Payroll berhasil diperbarui.');
    }

    // =========================================================================
    // 6. POTONGAN RUTIN
    // =========================================================================
    public function potonganRutinIndex(Request $request): View
    {
        return view('layouts.pages.referensi.payroll.potongan-rutin', [
            'items' => PotonganRutin::query()->orderBy('kode')->get(),
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function potonganRutinStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:potongan_rutins,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'cakupan' => ['required', Rule::in(['semua_pegawai', 'tertentu'])],
            'tipe_nilai' => ['required', Rule::in(['nominal', 'persentase'])],
            'nilai' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        PotonganRutin::create($validated + ['kode' => strtoupper(trim($validated['kode'])), 'is_active' => true]);

        return redirect()->route('potongan-rutin.index')->with('success', 'Potongan rutin berhasil ditambahkan.');
    }

    public function potonganRutinUpdate(Request $request, PotonganRutin $potonganRutin): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('potongan_rutins', 'kode')->ignore($potonganRutin->id)],
            'nama' => ['required', 'string', 'max:150'],
            'cakupan' => ['required', Rule::in(['semua_pegawai', 'tertentu'])],
            'tipe_nilai' => ['required', Rule::in(['nominal', 'persentase'])],
            'nilai' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $potonganRutin->update([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('potongan-rutin.index')->with('success', 'Potongan rutin berhasil diperbarui.');
    }

    public function potonganRutinDestroy(PotonganRutin $potonganRutin): RedirectResponse
    {
        $potonganRutin->delete();

        return redirect()->route('potongan-rutin.index')->with('success', 'Potongan rutin berhasil dihapus.');
    }

    // =========================================================================
    // 7. JENIS PINJAMAN
    // =========================================================================
    public function jenisPinjamanIndex(Request $request): View
    {
        return view('layouts.pages.referensi.payroll.jenis-pinjaman', [
            'items' => JenisPinjaman::query()->orderBy('kode')->get(),
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function jenisPinjamanStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:jenis_pinjamans,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'sumber_pinjaman' => ['nullable', 'string', 'max:100'],
            'maks_tenor_bulan' => ['nullable', 'integer', 'min:1', 'max:240'],
            'denda_per_bulan' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        JenisPinjaman::create([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'denda_per_bulan' => (int) ($validated['denda_per_bulan'] ?? 100000),
            'bunga_persen' => 0,
            'is_active' => true,
        ]);

        return redirect()->route('jenis-pinjaman.index')->with('success', 'Jenis pinjaman berhasil ditambahkan.');
    }

    public function jenisPinjamanUpdate(Request $request, JenisPinjaman $jenisPinjaman): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('jenis_pinjamans', 'kode')->ignore($jenisPinjaman->id)],
            'nama' => ['required', 'string', 'max:150'],
            'sumber_pinjaman' => ['nullable', 'string', 'max:100'],
            'maks_tenor_bulan' => ['nullable', 'integer', 'min:1', 'max:240'],
            'denda_per_bulan' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $jenisPinjaman->update([
            ...$validated,
            'kode' => strtoupper(trim($validated['kode'])),
            'denda_per_bulan' => (int) ($validated['denda_per_bulan'] ?? 100000),
            'bunga_persen' => 0,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('jenis-pinjaman.index')->with('success', 'Jenis pinjaman berhasil diperbarui.');
    }

    public function jenisPinjamanDestroy(JenisPinjaman $jenisPinjaman): RedirectResponse
    {
        $jenisPinjaman->delete();

        return redirect()->route('jenis-pinjaman.index')->with('success', 'Jenis pinjaman berhasil dihapus.');
    }

    // =========================================================================
    // 8. PENANDATANGAN SLIP GAJI (PILIH PEGAWAI / PENGGUNA + UPLOAD TTD NULLABLE)
    // =========================================================================
    public function penandatanganIndex(Request $request): View
    {
        $items = PenandatanganPayroll::query()
            ->with(['pegawai:id,nip,nama,gelar_depan,gelar_belakang', 'user:id,name,email'])
            ->orderByDesc('is_default')
            ->orderBy('nama')
            ->get();

        $pegawais = Pegawai::query()
            ->orderBy('nama')
            ->get(['id', 'nip', 'nama', 'gelar_depan', 'gelar_belakang']);
        $users = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('layouts.pages.referensi.payroll.penandatangan-slip', [
            'items' => $items,
            'pegawais' => $pegawais,
            'users' => $users,
            'canCreate' => $request->user()->hasPermission('payroll.process'),
            'canUpdate' => $request->user()->hasPermission('payroll.process'),
            'canDelete' => $request->user()->hasPermission('payroll.process'),
        ]);
    }

    public function penandatanganStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['nullable', 'exists:pegawais,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'nama' => ['nullable', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ]);

        $nama = $this->resolveSignerName($validated['nama'] ?? null, $validated['pegawai_id'] ?? null, $validated['user_id'] ?? null);
        if ($nama === '') {
            return back()->withErrors(['nama' => 'Pilih Pegawai / Pengguna atau isi Nama penandatangan.'])->withInput();
        }

        $ttdPath = $request->hasFile('ttd')
            ? Storage::disk('local')->putFile('payroll/ttd', $request->file('ttd'))
            : null;

        $isDefault = $request->boolean('is_default') || ! PenandatanganPayroll::query()->where('is_default', true)->exists();
        if ($isDefault) {
            PenandatanganPayroll::query()->update(['is_default' => false]);
        }

        PenandatanganPayroll::create([
            'pegawai_id' => $validated['pegawai_id'] ?? null,
            'user_id' => $validated['user_id'] ?? null,
            'nama' => $nama,
            'jabatan' => $validated['jabatan'] ?? null,
            'ttd_path' => $ttdPath,
            'is_default' => $isDefault,
            'is_active' => true,
        ]);

        return redirect()->route('penandatangan-slip.index')->with('success', 'Penandatangan slip gaji berhasil ditambahkan.');
    }

    public function penandatanganUpdate(Request $request, PenandatanganPayroll $penandatangan): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['nullable', 'exists:pegawais,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'nama' => ['nullable', 'string', 'max:150'],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'ttd' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
        ]);

        $nama = $this->resolveSignerName($validated['nama'] ?? null, $validated['pegawai_id'] ?? null, $validated['user_id'] ?? null);
        if ($nama === '') {
            return back()->withErrors(['nama' => 'Pilih Pegawai / Pengguna atau isi Nama penandatangan.'])->withInput();
        }

        $ttdPath = $penandatangan->ttd_path;
        if ($request->boolean('hapus_ttd') && $ttdPath) {
            Storage::disk('local')->delete($ttdPath);
            $ttdPath = null;
        }
        if ($request->hasFile('ttd')) {
            if ($ttdPath) {
                Storage::disk('local')->delete($ttdPath);
            }
            $ttdPath = Storage::disk('local')->putFile('payroll/ttd', $request->file('ttd'));
        }

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            PenandatanganPayroll::query()->where('id', '!=', $penandatangan->id)->update(['is_default' => false]);
        }

        $penandatangan->update([
            'pegawai_id' => $validated['pegawai_id'] ?? null,
            'user_id' => $validated['user_id'] ?? null,
            'nama' => $nama,
            'jabatan' => $validated['jabatan'] ?? null,
            'ttd_path' => $ttdPath,
            'is_default' => $isDefault,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('penandatangan-slip.index')->with('success', 'Penandatangan slip gaji berhasil diperbarui.');
    }

    public function penandatanganDestroy(PenandatanganPayroll $penandatangan): RedirectResponse
    {
        if ($penandatangan->ttd_path) {
            Storage::disk('local')->delete($penandatangan->ttd_path);
        }

        $penandatangan->delete();

        return redirect()->route('penandatangan-slip.index')->with('success', 'Penandatangan slip gaji berhasil dihapus.');
    }

    public function penandatanganTtd(PenandatanganPayroll $penandatangan): BinaryFileResponse
    {
        $path = $penandatangan->ttd_path;
        abort_unless(is_string($path) && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function resolveSignerName(?string $manualName, mixed $pegawaiId, mixed $userId): string
    {
        $trimmed = trim((string) $manualName);
        if ($trimmed !== '') {
            return $trimmed;
        }

        if ($pegawaiId) {
            $p = Pegawai::find($pegawaiId);
            if ($p) {
                return trim(($p->gelar_depan ? $p->gelar_depan.' ' : '').$p->nama.($p->gelar_belakang ? ', '.$p->gelar_belakang : ''));
            }
        }

        if ($userId) {
            $u = User::find($userId);
            if ($u) {
                return trim((string) $u->name);
            }
        }

        return '';
    }
}
