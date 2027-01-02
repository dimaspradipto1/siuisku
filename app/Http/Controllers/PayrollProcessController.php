<?php

namespace App\Http\Controllers;

use App\Models\JenisPinjaman;
use App\Models\LevelTunjanganStruktural;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PegawaiPayrollProfile;
use App\Models\PeriodePayroll;
use App\Models\PinjamanPegawai;
use App\Models\PinjamanPembayaran;
use App\Models\SkalaGajiPokok;
use App\Models\StatusPajak;
use App\Models\SumberDana;
use App\Models\TunjanganFungsionalDosen;
use App\Services\PayrollCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Throwable;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollProcessController extends Controller
{
    public function __construct(
        private readonly PayrollCalculationService $payrollService,
    ) {}

    // =========================================================================
    // FASE 2A: PROFIL GAJI PEGAWAI
    // =========================================================================
    public function profileIndex(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $profiles = PegawaiPayrollProfile::query()
            ->with([
                'pegawai.unitKerja:id,nama',
                'statusPajak:id,kode,kategori_ter',
                'levelStruktural:id,level,nama,tunjangan_bulanan',
                'tunjanganFungsionalDosen:id,kode,nama,tunjangan_dasar',
                'sumberDana:id,kode,nama',
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('pegawai', fn ($pq) => $pq
                    ->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%"));
            })
            ->join('pegawais', 'pegawais.id', '=', 'pegawai_payroll_profiles.pegawai_id')
            ->orderBy('pegawais.nama')
            ->select('pegawai_payroll_profiles.*')
            ->paginate(25)
            ->withQueryString();

        return view('layouts.pages.payroll.profiles', [
            'profiles' => $profiles,
            'search' => $search,
            'totalPegawai' => Pegawai::count(),
            'totalProfiles' => PegawaiPayrollProfile::count(),
            'jenjangList' => SkalaGajiPokok::JENJANG_LIST,
            'statusPajaks' => StatusPajak::query()->where('is_active', true)->orderBy('kode')->get(),
            'levels' => LevelTunjanganStruktural::query()->orderBy('level')->get(),
            'fungsionals' => TunjanganFungsionalDosen::query()->orderBy('urutan')->get(),
            'sumberDanas' => SumberDana::query()->where('is_active', true)->orderBy('nama')->get(),
        ]);
    }

    public function profileSync(): RedirectResponse
    {
        $created = $this->payrollService->syncMissingProfiles();

        return redirect()->route('payroll-profile.index')
            ->with('success', $created > 0
                ? "{$created} profil gaji pegawai baru berhasil disinkronkan."
                : 'Semua pegawai sudah memiliki profil gaji.');
    }

    public function profileUpdate(Request $request, PegawaiPayrollProfile $profile): RedirectResponse
    {
        $validated = $request->validate([
            'jenjang_pendidikan' => ['required', Rule::in(SkalaGajiPokok::JENJANG_LIST)],
            'gaji_pokok_override' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'tmt_kerja' => ['nullable', 'date'],
            'status_pajak_id' => ['nullable', 'exists:status_pajaks,id'],
            'level_struktural_id' => ['nullable', 'exists:level_tunjangan_strukturals,id'],
            'tunjangan_fungsional_dosen_id' => ['nullable', 'exists:tunjangan_fungsional_dosens,id'],
            'sumber_dana_id' => ['nullable', 'exists:sumber_danas,id'],
            'jumlah_anak' => ['required', 'integer', 'min:0', 'max:10'],
            'tunjangan_transport' => ['required', 'integer', 'min:0'],
            'tunjangan_rumah' => ['required', 'integer', 'min:0'],
            'potongan_infaq' => ['required', 'integer', 'min:0'],
            'potongan_kegiatan' => ['nullable', 'integer', 'min:0'],
            'potongan_sumbangan' => ['nullable', 'integer', 'min:0'],
        ], [
            'jenjang_pendidikan.required' => 'Jenjang pendidikan wajib dipilih.',
            'jenjang_pendidikan.in' => 'Jenjang pendidikan tidak valid.',
            'gaji_pokok_override.integer' => 'Basic gaji khusus harus berupa angka bulat.',
            'gaji_pokok_override.min' => 'Basic gaji khusus tidak boleh bernilai negatif.',
            'gaji_pokok_override.max' => 'Basic gaji khusus melebihi batas maksimal (Rp 500.000.000).',
            'tmt_kerja.date' => 'Format TMT masuk kerja tidak valid.',
            'status_pajak_id.exists' => 'Status pajak (PTKP) tidak valid.',
            'level_struktural_id.exists' => 'Level jabatan struktural tidak valid.',
            'tunjangan_fungsional_dosen_id.exists' => 'Jabatan fungsional dosen tidak valid.',
            'sumber_dana_id.exists' => 'Sumber dana tidak valid.',
            'jumlah_anak.required' => 'Jumlah anak wajib diisi.',
            'jumlah_anak.integer' => 'Jumlah anak harus berupa angka.',
            'jumlah_anak.min' => 'Jumlah anak minimal 0.',
            'jumlah_anak.max' => 'Jumlah anak maksimal 10.',
            'tunjangan_transport.required' => 'Tunjangan transport wajib diisi.',
            'tunjangan_transport.integer' => 'Tunjangan transport harus berupa angka.',
            'tunjangan_transport.min' => 'Tunjangan transport minimal 0.',
            'tunjangan_rumah.required' => 'Tunjangan rumah wajib diisi.',
            'tunjangan_rumah.integer' => 'Tunjangan rumah harus berupa angka.',
            'tunjangan_rumah.min' => 'Tunjangan rumah minimal 0.',
            'potongan_infaq.required' => 'Potongan infaq wajib diisi.',
            'potongan_infaq.integer' => 'Potongan infaq harus berupa angka.',
            'potongan_infaq.min' => 'Potongan infaq minimal 0.',
        ]);

        $override = isset($validated['gaji_pokok_override']) && (int) $validated['gaji_pokok_override'] > 0
            ? (int) $validated['gaji_pokok_override']
            : null;

        $payload = [
            ...$validated,
            'potongan_kegiatan' => (int) ($validated['potongan_kegiatan'] ?? 0),
            'potongan_sumbangan' => (int) ($validated['potongan_sumbangan'] ?? 0),
            'status_kawin' => $request->boolean('status_kawin'),
            'ikut_bpjs' => $request->boolean('ikut_bpjs', true),
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! Schema::hasColumn('pegawai_payroll_profiles', 'potongan_kegiatan')) {
            unset($payload['potongan_kegiatan']);
        }
        if (! Schema::hasColumn('pegawai_payroll_profiles', 'potongan_sumbangan')) {
            unset($payload['potongan_sumbangan']);
        }

        if (Schema::hasColumn('pegawai_payroll_profiles', 'gaji_pokok_override')) {
            $payload['gaji_pokok_override'] = $override;
        } else {
            unset($payload['gaji_pokok_override']);
            if ($override !== null) {
                return back()
                    ->withInput()
                    ->withErrors(['gaji_pokok_override' => 'Kolom Basic Gaji Khusus belum tersedia di database. Jalankan "php artisan migrate --force" terlebih dahulu.']);
            }
        }

        try {
            $profile->update($payload);
            $this->payrollService->recalculateOpenPeriodsForPegawai((int) $profile->pegawai_id);
        } catch (Throwable $e) {
            Log::error('Gagal memperbarui profil gaji pegawai: '.$e->getMessage());

            return back()
                ->withInput()
                ->with('error', 'Profil gaji gagal disimpan karena kendala sistem. Pastikan migrasi database sudah dijalankan.');
        }

        return back()->with('success', 'Profil gaji pegawai berhasil diperbarui dan disinkronkan ke data gaji aktif.');
    }

    public function profileBasicGajiTemplate(): StreamedResponse
    {
        if (! Schema::hasColumn('pegawai_payroll_profiles', 'gaji_pokok_override')) {
            return back()->with('error', 'Kolom Basic Gaji Khusus belum tersedia di database. Jalankan "php artisan migrate --force" terlebih dahulu.');
        }

        $this->payrollService->syncMissingProfiles();

        $profiles = PegawaiPayrollProfile::query()
            ->with(['pegawai.unitKerja:id,nama'])
            ->join('pegawais', 'pegawais.id', '=', 'pegawai_payroll_profiles.pegawai_id')
            ->orderBy('pegawais.nama')
            ->select('pegawai_payroll_profiles.*')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Basic Gaji Pegawai');

        $headers = [
            'A1' => 'NUP',
            'B1' => 'Nama Pegawai',
            'C1' => 'Unit Kerja',
            'D1' => 'Pendidikan',
            'E1' => 'Acuan MKG (Rp)',
            'F1' => 'Basic Gaji Khusus (Rp)',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $sheet->getStyle('A1:F1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1D3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $rowNum = 2;
        foreach ($profiles as $profile) {
            $resolved = $profile->resolvedBasicGaji();
            $sheet->setCellValueExplicit("A{$rowNum}", (string) ($profile->pegawai?->nip ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("B{$rowNum}", (string) ($profile->pegawai?->nama ?? ''));
            $sheet->setCellValue("C{$rowNum}", (string) ($profile->pegawai?->unitKerja?->nama ?? '-'));
            $sheet->setCellValue("D{$rowNum}", (string) $profile->jenjang_pendidikan);
            $sheet->setCellValue("E{$rowNum}", $resolved['mkg_nominal']);
            $sheet->setCellValue("F{$rowNum}", $profile->gaji_pokok_override ?: '');
            $sheet->getStyle("E{$rowNum}:F{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
            $rowNum++;
        }

        foreach (['A' => 18, 'B' => 34, 'C' => 28, 'D' => 14, 'E' => 18, 'F' => 24] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        // Sheet petunjuk
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->setCellValue('A1', 'PETUNJUK IMPORT BASIC GAJI PEGAWAI');
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $guide->setCellValue('A3', '1. Isi kolom "Basic Gaji Khusus (Rp)" pada sheet "Basic Gaji Pegawai" dengan angka nominal rupiah (contoh: 4500000).');
        $guide->setCellValue('A4', '2. Kosongkan kolom tersebut jika tidak ingin mengubah data pegawai pada baris itu.');
        $guide->setCellValue('A5', '3. Isi angka 0 atau kata "MKG" jika ingin mengembalikan basic gaji pegawai agar mengikuti acuan Skala MKG otomatis.');
        $guide->setCellValue('A6', '4. Format file yang didukung: .xlsx, .xls, .xlsm, .ods, atau .csv.');
        $guide->getColumnDimension('A')->setWidth(96);

        $spreadsheet->setActiveSheetIndex(0);
        $filename = 'Template_Basic_Gaji_Pegawai_'.now('Asia/Jakarta')->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function profileImportBasicGaji(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,xlsm,ods,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'Format file harus .xlsx, .xls, .xlsm, .ods, atau .csv.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        if (! Schema::hasColumn('pegawai_payroll_profiles', 'gaji_pokok_override')) {
            return back()->with('error', 'Kolom Basic Gaji Khusus belum tersedia di database. Jalankan "php artisan migrate --force" terlebih dahulu.');
        }

        $this->payrollService->syncMissingProfiles();

        $file = $request->file('file');
        $reader = IOFactory::createReaderForFile($file->getRealPath());
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if (count($rows) < 2) {
            return back()->with('error', 'File Excel tidak memiliki baris data untuk diimport.');
        }

        // Deteksi indeks kolom header secara fleksibel
        $headerRow = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $rows[0]);
        $nupIdx = $this->findColumnIndex($headerRow, ['nup', 'nip']);
        $namaIdx = $this->findColumnIndex($headerRow, ['nama pegawai', 'nama']);
        $gajiIdx = $this->findColumnIndex($headerRow, ['basic gaji khusus (rp)', 'basic gaji khusus', 'basic gaji', 'gaji pokok khusus', 'gaji pokok']);

        if ($gajiIdx === null || ($nupIdx === null && $namaIdx === null)) {
            return back()->with('error', 'Header Excel tidak sesuai. Pastikan terdapat kolom NUP / Nama Pegawai dan Basic Gaji Khusus (Rp).');
        }

        $profiles = PegawaiPayrollProfile::query()->with('pegawai:id,nip,nama')->get();
        $byNip = [];
        $byCleanName = [];
        foreach ($profiles as $prof) {
            if (! $prof->pegawai) {
                continue;
            }
            $nip = trim((string) $prof->pegawai->nip);
            if ($nip !== '') {
                $byNip[$nip] = $prof;
            }
            $clean = PortalPegawaiController::cleanPersonName((string) $prof->pegawai->nama);
            if ($clean !== '') {
                $byCleanName[$clean] = $prof;
            }
        }

        $updated = 0;
        $resetToMkg = 0;
        $skipped = 0;
        $affectedPegawaiIds = [];

        DB::transaction(function () use ($rows, $nupIdx, $namaIdx, $gajiIdx, $byNip, $byCleanName, &$updated, &$resetToMkg, &$skipped, &$affectedPegawaiIds): void {
            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                $rawGaji = trim((string) ($row[$gajiIdx] ?? ''));
                if ($rawGaji === '') {
                    continue;
                }

                $nipVal = $nupIdx !== null ? trim((string) ($row[$nupIdx] ?? '')) : '';
                $namaVal = $namaIdx !== null ? trim((string) ($row[$namaIdx] ?? '')) : '';

                $profile = ($nipVal !== '' && isset($byNip[$nipVal]))
                    ? $byNip[$nipVal]
                    : ($namaVal !== '' ? ($byCleanName[PortalPegawaiController::cleanPersonName($namaVal)] ?? null) : null);

                if (! $profile) {
                    $skipped++;

                    continue;
                }

                if (strtoupper($rawGaji) === 'MKG' || $rawGaji === '0') {
                    $profile->update(['gaji_pokok_override' => null]);
                    $affectedPegawaiIds[] = (int) $profile->pegawai_id;
                    $resetToMkg++;

                    continue;
                }

                $digits = preg_replace('/[^\d]/', '', $rawGaji) ?? '';
                $nominal = (int) $digits;
                if ($nominal <= 0) {
                    $skipped++;

                    continue;
                }

                $profile->update(['gaji_pokok_override' => $nominal]);
                $affectedPegawaiIds[] = (int) $profile->pegawai_id;
                $updated++;
            }
        });

        foreach (array_values(array_unique($affectedPegawaiIds)) as $pegawaiId) {
            $this->payrollService->recalculateOpenPeriodsForPegawai($pegawaiId);
        }

        $parts = [];
        if ($updated > 0) {
            $parts[] = "{$updated} basic gaji khusus diperbarui";
        }
        if ($resetToMkg > 0) {
            $parts[] = "{$resetToMkg} dikembalikan ke Skala MKG";
        }
        if ($skipped > 0) {
            $parts[] = "{$skipped} baris dilewati (pegawai tidak ditemukan/nominal tidak valid)";
        }

        $msg = $parts !== []
            ? 'Import Basic Gaji selesai: '.implode(', ', $parts).'.'
            : 'Tidak ada perubahan basic gaji pada file yang diunggah.';

        return redirect()->route('payroll-profile.index')->with('success', $msg);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $candidates
     */
    private function findColumnIndex(array $headers, array $candidates): ?int
    {
        foreach ($candidates as $cand) {
            foreach ($headers as $idx => $h) {
                if ($h === $cand || str_contains($h, $cand)) {
                    return $idx;
                }
            }
        }

        return null;
    }

    // =========================================================================
    // FASE 2B: PINJAMAN PEGAWAI
    // =========================================================================
    public function pinjamanIndex(Request $request): View|RedirectResponse
    {
        if (! PengajuanPinjamanController::canAccessAllPinjaman($request->user())) {
            return redirect()->route('portal.pinjaman');
        }

        $sumberFilter = (string) $request->query('sumber', '');
        $statusFilter = (string) $request->query('status', '');

        $items = PinjamanPegawai::query()
            ->with(['pegawai:id,nip,nama', 'jenisPinjaman:id,kode,nama', 'pembayarans.recorder:id,name', 'lunasByUser:id,name'])
            ->when($sumberFilter === 'gaji', fn ($q) => $q->where('potong_gaji', true)->where('potong_insentif', false))
            ->when($sumberFilter === 'insentif', fn ($q) => $q->where('potong_gaji', false)->where('potong_insentif', true))
            ->when($sumberFilter === 'keduanya', fn ($q) => $q->where('potong_gaji', true)->where('potong_insentif', true))
            ->when($statusFilter !== '' && array_key_exists($statusFilter, PinjamanPegawai::STATUSES), fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('created_at')
            ->get();

        return view('layouts.pages.payroll.pinjaman', [
            'items' => $items,
            'sumberFilter' => $sumberFilter,
            'statusFilter' => $statusFilter,
            'pegawais' => Pegawai::query()->orderBy('nama')->get(['id', 'nip', 'nama']),
            'jenisPinjamans' => JenisPinjaman::query()->where('is_active', true)->orderBy('nama')->get(),
        ]);
    }

    public function pinjamanStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawais,id'],
            'jenis_pinjaman_id' => ['required', 'exists:jenis_pinjamans,id'],
            'tanggal_pinjam' => ['required', 'date'],
            'mulai_potong_periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'potong_gaji' => ['nullable', 'boolean'],
            'potong_insentif' => ['nullable', 'boolean'],
            'pokok_pinjaman' => ['required', 'integer', 'min:1000'],
            'tenor_bulan' => ['required', 'integer', 'min:1', 'max:240'],
            'cicilan_per_bulan' => ['nullable', 'integer', 'min:1000'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'komitmen_pembayaran' => ['nullable', 'string', 'max:1000'],
        ]);

        $potongGaji = $request->boolean('potong_gaji');
        $potongInsentif = $request->boolean('potong_insentif');
        if (! $potongGaji && ! $potongInsentif) {
            $potongGaji = true;
        }

        $pokok = (int) $validated['pokok_pinjaman'];
        $tenor = (int) $validated['tenor_bulan'];
        $cicilan = (int) ($validated['cicilan_per_bulan'] ?: ceil($pokok / $tenor));

        PinjamanPegawai::create([
            'pegawai_id' => $validated['pegawai_id'],
            'jenis_pinjaman_id' => $validated['jenis_pinjaman_id'],
            'tanggal_pinjam' => $validated['tanggal_pinjam'],
            'mulai_potong_periode' => $validated['mulai_potong_periode'],
            'potong_gaji' => $potongGaji,
            'potong_insentif' => $potongInsentif,
            'pokok_pinjaman' => $pokok,
            'tenor_bulan' => $tenor,
            'cicilan_per_bulan' => $cicilan,
            'total_terbayar' => 0,
            'sisa_pinjaman' => $pokok,
            'denda_per_bulan' => PinjamanPegawai::DEFAULT_DENDA_PER_BULAN,
            'status' => PinjamanPegawai::STATUS_AKTIF,
            'catatan' => $validated['catatan'] ?? null,
            'komitmen_pembayaran' => $validated['komitmen_pembayaran'] ?? null,
        ]);

        return redirect()->route('pinjaman-pegawai.index')->with('success', 'Data pinjaman pegawai berhasil ditambahkan.');
    }

    public function pinjamanPotongInsentif(Request $request, PinjamanPegawai $pinjaman): RedirectResponse
    {
        abort_unless($pinjaman->status === PinjamanPegawai::STATUS_AKTIF && $pinjaman->sisa_pinjaman > 0, 422, 'Pinjaman ini tidak dalam status aktif.');

        $validated = $request->validate([
            'sumber_keterangan' => ['required', 'string', 'max:255'],
            'tanggal_bayar' => ['required', 'date'],
            'nominal_insentif_bruto' => ['required', 'integer', 'min:1000'],
            'persen_potongan' => ['required', 'numeric', 'min:1', 'max:'.PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'persen_potongan.max' => 'Potongan dari insentif panitia maksimal 50%.',
        ]);

        $bruto = (int) $validated['nominal_insentif_bruto'];
        $persen = (float) $validated['persen_potongan'];
        $periodeKode = date('Y-m', strtotime($validated['tanggal_bayar']));
        $dendaBerjalan = $pinjaman->runningLateFee($periodeKode);
        $totalTagihan = $pinjaman->sisa_pinjaman + $dendaBerjalan;

        $potonganTarget = (int) round($bruto * ($persen / 100));
        $totalBayar = min($potonganTarget, $totalTagihan);
        $bayarDenda = min($dendaBerjalan, $totalBayar);
        $bayarPokok = max(0, $totalBayar - $bayarDenda);
        $sisaBaru = max(0, $pinjaman->sisa_pinjaman - $bayarPokok);
        $isLunas = $sisaBaru === 0;

        $cleanCatatan = isset($validated['catatan'])
            ? trim(html_entity_decode(strip_tags((string) $validated['catatan']), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
            : '';

        DB::transaction(function () use ($pinjaman, $validated, $periodeKode, $bruto, $persen, $bayarPokok, $bayarDenda, $totalBayar, $sisaBaru, $isLunas, $cleanCatatan): void {
            PinjamanPembayaran::create([
                'pinjaman_pegawai_id' => $pinjaman->id,
                'periode_kode' => $periodeKode,
                'tanggal_bayar' => $validated['tanggal_bayar'],
                'sumber' => PinjamanPembayaran::SUMBER_INSENTIF,
                'sumber_keterangan' => trim($validated['sumber_keterangan']),
                'nominal_insentif_bruto' => $bruto,
                'persen_potongan' => $persen,
                'nominal_pokok' => $bayarPokok,
                'nominal_denda' => $bayarDenda,
                'total_bayar' => $totalBayar,
                'catatan' => $cleanCatatan !== '' ? $cleanCatatan : null,
                'recorded_by' => auth()->id(),
            ]);

            $pinjaman->update([
                'total_terbayar' => $pinjaman->total_terbayar + $bayarPokok,
                'sisa_pinjaman' => $sisaBaru,
                'terakhir_bayar_periode' => $periodeKode,
                'denda_terbayar' => ($pinjaman->denda_terbayar ?? 0) + $bayarDenda,
                'status' => $isLunas ? PinjamanPegawai::STATUS_LUNAS : PinjamanPegawai::STATUS_AKTIF,
                'lunas_at' => $isLunas ? now() : $pinjaman->lunas_at,
                'lunas_by' => $isLunas ? auth()->id() : $pinjaman->lunas_by,
            ]);
        });

        $bersih = max(0, $bruto - $totalBayar);
        $msg = 'Potongan insentif panitia Rp '.number_format($totalBayar, 0, ',', '.').' berhasil dicatat (insentif bersih diterima pegawai: Rp '.number_format($bersih, 0, ',', '.').').';
        if ($isLunas) {
            $msg .= ' Pinjaman kini LUNAS!';
        }

        return back()->with('success', $msg);
    }

    public function pinjamanLunas(Request $request, PinjamanPegawai $pinjaman): RedirectResponse
    {
        abort_unless($pinjaman->status === PinjamanPegawai::STATUS_AKTIF, 422, 'Hanya pinjaman berstatus aktif yang dapat ditandai lunas.');

        $validated = $request->validate([
            'tanggal_bayar' => ['nullable', 'date'],
            'bebaskan_denda' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $tglBayar = $validated['tanggal_bayar'] ?? now('Asia/Jakarta')->toDateString();
        $periodeKode = date('Y-m', strtotime($tglBayar));
        $dendaBerjalan = $request->boolean('bebaskan_denda') ? 0 : $pinjaman->runningLateFee($periodeKode);
        $bayarPokok = max(0, (int) $pinjaman->sisa_pinjaman);
        $totalBayar = $bayarPokok + $dendaBerjalan;

        DB::transaction(function () use ($pinjaman, $tglBayar, $periodeKode, $bayarPokok, $dendaBerjalan, $totalBayar, $validated): void {
            PinjamanPembayaran::create([
                'pinjaman_pegawai_id' => $pinjaman->id,
                'periode_kode' => $periodeKode,
                'tanggal_bayar' => $tglBayar,
                'sumber' => PinjamanPembayaran::SUMBER_PELUNASAN,
                'sumber_keterangan' => 'Checklist Pelunasan Pinjaman',
                'nominal_insentif_bruto' => 0,
                'persen_potongan' => 0,
                'nominal_pokok' => $bayarPokok,
                'nominal_denda' => $dendaBerjalan,
                'total_bayar' => $totalBayar,
                'catatan' => isset($validated['catatan']) ? trim($validated['catatan']) ?: null : null,
                'recorded_by' => auth()->id(),
            ]);

            $pinjaman->update([
                'total_terbayar' => $pinjaman->total_terbayar + $bayarPokok,
                'sisa_pinjaman' => 0,
                'terakhir_bayar_periode' => $periodeKode,
                'denda_terbayar' => ($pinjaman->denda_terbayar ?? 0) + $dendaBerjalan,
                'status' => PinjamanPegawai::STATUS_LUNAS,
                'lunas_at' => now(),
                'lunas_by' => auth()->id(),
            ]);
        });

        return back()->with('success', 'Pinjaman berhasil ditandai LUNAS (Total pelunasan Rp '.number_format($totalBayar, 0, ',', '.').'). Pemotongan gaji bulan berikutnya otomatis dihentikan.');
    }

    public function pinjamanDestroy(PinjamanPegawai $pinjaman): RedirectResponse
    {
        $pinjaman->delete();

        return redirect()->route('pinjaman-pegawai.index')->with('success', 'Data pinjaman pegawai berhasil dihapus.');
    }

    // =========================================================================
    // FASE 3: PROSES PAYROLL (25–25), SLIP GAJI & EXPORT REKAP BANK
    // =========================================================================
    public function prosesIndex(Request $request): View
    {
        $periodes = PeriodePayroll::query()
            ->with('sumberDana:id,kode,nama')
            ->withCount('items')
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $selectedId = $request->integer('periode_id') ?: $periodes->first()?->id;
        $selectedPeriode = $selectedId ? $periodes->firstWhere('id', $selectedId) : null;
        $search = trim((string) $request->query('q', ''));
        $selectedUnit = trim((string) $request->query('unit_kerja', ''));
        $selectedSumberDanaId = $request->integer('sumber_dana_id');

        $items = collect();
        $summary = ['count' => 0, 'bruto' => 0, 'potongan' => 0, 'thp' => 0, 'pph21' => 0];
        $unitKerjaOptions = collect();

        if ($selectedPeriode) {
            $unitKerjaOptions = PayrollItem::query()
                ->where('periode_payroll_id', $selectedPeriode->id)
                ->whereNotNull('unit_kerja_nama')
                ->where('unit_kerja_nama', '!=', '')
                ->distinct()
                ->orderBy('unit_kerja_nama')
                ->pluck('unit_kerja_nama');

            $baseQuery = PayrollItem::query()
                ->where('periode_payroll_id', $selectedPeriode->id)
                ->when($selectedUnit !== '', fn ($q) => $q->where('unit_kerja_nama', $selectedUnit))
                ->when($selectedSumberDanaId > 0, fn ($q) => $q->where('sumber_dana_id', $selectedSumberDanaId));

            $summary = [
                'count' => (clone $baseQuery)->count(),
                'bruto' => (int) (clone $baseQuery)->sum('penghasilan_bruto'),
                'potongan' => (int) (clone $baseQuery)->sum('total_potongan'),
                'thp' => (int) (clone $baseQuery)->sum('take_home_pay'),
                'pph21' => (int) (clone $baseQuery)->sum('pph21'),
            ];

            $items = (clone $baseQuery)
                ->with('sumberDana:id,kode,nama')
                ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                    $sub->where('nama_pegawai', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('unit_kerja_nama', 'like', "%{$search}%");
                }))
                ->orderBy('nama_pegawai')
                ->paginate(25)
                ->withQueryString();
        }

        return view('layouts.pages.payroll.proses', [
            'periodes' => $periodes,
            'selectedPeriode' => $selectedPeriode,
            'items' => $items,
            'summary' => $summary,
            'search' => $search,
            'selectedUnit' => $selectedUnit,
            'selectedSumberDanaId' => $selectedSumberDanaId,
            'unitKerjaOptions' => $unitKerjaOptions,
            'sumberDanas' => SumberDana::query()->where('is_active', true)->orderBy('nama')->get(),
        ]);
    }

    public function storePeriode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'sumber_dana_id' => ['nullable', 'exists:sumber_danas,id'],
        ]);

        $bulan = (int) $validated['bulan'];
        $tahun = (int) $validated['tahun'];
        $kode = sprintf('%04d-%02d', $tahun, $bulan);

        if (PeriodePayroll::where('kode', $kode)->exists()) {
            $existing = PeriodePayroll::where('kode', $kode)->first();

            return redirect()
                ->route('proses-payroll.index', ['periode_id' => $existing->id])
                ->with('error', "Periode {$existing->nama} sudah terdaftar.");
        }

        $cutoffEnd = \Carbon\Carbon::create($tahun, $bulan, 25);
        $cutoffStart = (clone $cutoffEnd)->subMonth();
        $namaBulan = \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id')->translatedFormat('F Y');

        $periode = PeriodePayroll::create([
            'kode' => $kode,
            'nama' => 'Payroll '.$namaBulan,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'tanggal_mulai' => $cutoffStart->toDateString(),
            'tanggal_selesai' => $cutoffEnd->toDateString(),
            'sumber_dana_id' => $validated['sumber_dana_id'] ?? null,
            'status' => 'draft',
        ]);

        return redirect()
            ->route('proses-payroll.index', ['periode_id' => $periode->id])
            ->with('success', "Periode {$periode->nama} berhasil dibuat. Klik Hitung Gaji untuk memproses payroll.");
    }

    public function generate(PeriodePayroll $periode): RedirectResponse
    {
        try {
            $result = $this->payrollService->generateForPeriod($periode);

            return redirect()
                ->route('proses-payroll.index', ['periode_id' => $periode->id])
                ->with('success', "Payroll {$periode->nama} berhasil dihitung untuk {$result['count']} pegawai (Total THP: Rp ".number_format($result['total_thp'], 0, ',', '.').').');
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('proses-payroll.index', ['periode_id' => $periode->id])
                ->with('error', $e->getMessage());
        }
    }

    public function updateItem(Request $request, PayrollItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'insentif' => ['required', 'integer', 'min:0'],
            'potongan_lainnya' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->payrollService->recalculateItem(
                $item,
                (int) $validated['insentif'],
                (int) $validated['potongan_lainnya'],
                $validated['catatan'] ?? null,
            );

            return back()->with('success', "Koreksi gaji {$item->nama_pegawai} berhasil disimpan & dihitung ulang.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroyItem(Request $request, PayrollItem $item): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menghapus item slip gaji.');

        $nama = $item->nama_pegawai ?: 'Pegawai';
        $periodeNama = $item->periode?->nama ?: '-';
        $item->delete();

        \App\Models\ActivityLog::record(
            \Illuminate\Support\Facades\Auth::user(),
            'security',
            'Menghapus Item Payroll (Super Admin)',
            "Menghapus permanen slip gaji {$nama} pada periode {$periodeNama}.",
            'warning',
        );

        return back()->with('success', "Item slip gaji {$nama} berhasil dihapus permanen.");
    }

    public function finalize(PeriodePayroll $periode): RedirectResponse
    {
        $this->payrollService->finalizePeriod($periode);

        return redirect()
            ->route('proses-payroll.index', ['periode_id' => $periode->id])
            ->with('success', "Periode {$periode->nama} telah dikunci (Final) dan cicilan pinjaman aktif sudah dipotong.");
    }

    public function unlock(PeriodePayroll $periode): RedirectResponse
    {
        $rolledBack = $this->payrollService->unlockPeriod($periode);

        \App\Models\ActivityLog::record(
            auth()->user(),
            'system',
            'Membuka Kunci Periode Payroll',
            "Membuka kunci {$periode->nama} (status kembali ke Simulasi; {$rolledBack} potongan cicilan pinjaman periode ini dikembalikan).",
            'warning',
        );

        return redirect()
            ->route('proses-payroll.index', ['periode_id' => $periode->id])
            ->with('success', "Kunci {$periode->nama} berhasil dibuka (status kembali ke Simulasi). Anda kini dapat mengubah atau menghitung ulang payroll.");
    }

    public function slip(PayrollItem $item): View
    {
        $item->load(['periode', 'pegawai.bank', 'pegawai.jabatanStruktural', 'pegawai.klasifikasiSdm', 'pegawai.unitKerja', 'pegawai.user', 'sumberDana']);

        return view('layouts.pages.payroll.slip', [
            'item' => $item,
        ]);
    }

    public function exportExcel(PeriodePayroll $periode): StreamedResponse
    {
        $items = PayrollItem::query()
            ->with(['pegawai.bank', 'sumberDana'])
            ->where('periode_payroll_id', $periode->id)
            ->orderBy('nama_pegawai')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Payroll');

        $headers = [
            'No', 'NUP', 'Nama Pegawai', 'Unit Kerja', 'Pendidikan', 'MK (Th)', 'PTKP', 'Level',
            'Gaji Pokok', 'Tunj. Struktural', 'Tunj. Fungsional', 'Tunj. Keluarga', 'Tunj. Transport', 'Tunj. Rumah', 'Insentif',
            'Penghasilan Bruto', 'JHT (2%)', 'JP (1%)', 'BPJS Kes', 'PPh 21', 'Pot. Pengajian', 'Pot. Infaq',
            'Pot. Kehadiran', 'Pinjaman Bank', 'Pinjaman Yayasan', 'Pot. Lainnya', 'Total Potongan', 'Take Home Pay (THP)',
            'Bank', 'No. Rekening', 'Sumber Dana',
        ];
        $sheet->fromArray([$headers], null, 'A1');
        $sheet->getStyle('A1:AE1')->getFont()->setBold(true);

        $row = 2;
        foreach ($items as $idx => $it) {
            $sheet->setCellValue("A{$row}", $idx + 1);
            $sheet->setCellValueExplicit("B{$row}", (string) ($it->nip ?: '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("C{$row}", $it->nama_pegawai);
            $sheet->setCellValue("D{$row}", $it->unit_kerja_nama ?: '-');
            $sheet->setCellValue("E{$row}", $it->jenjang_pendidikan);
            $sheet->setCellValue("F{$row}", $it->masa_kerja_tahun);
            $sheet->setCellValue("G{$row}", $it->status_pajak_kode);
            $sheet->setCellValue("H{$row}", $it->level_struktural);
            $sheet->setCellValue("I{$row}", $it->gaji_pokok);
            $sheet->setCellValue("J{$row}", $it->tunjangan_struktural);
            $sheet->setCellValue("K{$row}", $it->tunjangan_fungsional);
            $sheet->setCellValue("L{$row}", $it->tunjangan_keluarga);
            $sheet->setCellValue("M{$row}", $it->tunjangan_transport);
            $sheet->setCellValue("N{$row}", $it->tunjangan_rumah);
            $sheet->setCellValue("O{$row}", $it->insentif);
            $sheet->setCellValue("P{$row}", $it->penghasilan_bruto);
            $sheet->setCellValue("Q{$row}", $it->iuran_jht);
            $sheet->setCellValue("R{$row}", $it->iuran_jp);
            $sheet->setCellValue("S{$row}", $it->iuran_bpjs_kes);
            $sheet->setCellValue("T{$row}", $it->pph21);
            $sheet->setCellValue("U{$row}", $it->potongan_pengajian);
            $sheet->setCellValue("V{$row}", $it->potongan_infaq);
            $sheet->setCellValue("W{$row}", $it->potongan_kehadiran);
            $sheet->setCellValue("X{$row}", $it->potongan_pinjaman_bank);
            $sheet->setCellValue("Y{$row}", $it->potongan_pinjaman_yayasan);
            $sheet->setCellValue("Z{$row}", $it->potongan_lainnya);
            $sheet->setCellValue("AA{$row}", $it->total_potongan);
            $sheet->setCellValue("AB{$row}", $it->take_home_pay);
            $sheet->setCellValue("AC{$row}", $it->pegawai?->bank?->nama ?: '-');
            $sheet->setCellValueExplicit("AD{$row}", (string) ($it->pegawai?->no_rekening ?: '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("AE{$row}", $it->sumberDana?->nama ?: '-');
            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $filename = "rekap-payroll-{$periode->kode}.xlsx";

        return response()->streamDownload(static function () use ($writer, $spreadsheet): void {
            try {
                $writer->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
