<?php

namespace App\Http\Controllers;

use App\Models\JenisPinjaman;
use App\Models\LevelTunjanganStruktural;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PegawaiPayrollProfile;
use App\Models\PeriodePayroll;
use App\Models\PinjamanPegawai;
use App\Models\SkalaGajiPokok;
use App\Models\StatusPajak;
use App\Models\SumberDana;
use App\Models\TunjanganFungsionalDosen;
use App\Services\PayrollCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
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
            'tmt_kerja' => ['nullable', 'date'],
            'status_pajak_id' => ['nullable', 'exists:status_pajaks,id'],
            'level_struktural_id' => ['nullable', 'exists:level_tunjangan_strukturals,id'],
            'tunjangan_fungsional_dosen_id' => ['nullable', 'exists:tunjangan_fungsional_dosens,id'],
            'sumber_dana_id' => ['nullable', 'exists:sumber_danas,id'],
            'jumlah_anak' => ['required', 'integer', 'min:0', 'max:10'],
            'tunjangan_transport' => ['required', 'integer', 'min:0'],
            'tunjangan_rumah' => ['required', 'integer', 'min:0'],
            'potongan_infaq' => ['required', 'integer', 'min:0'],
        ]);

        $profile->update([
            ...$validated,
            'status_kawin' => $request->boolean('status_kawin'),
            'ikut_bpjs' => $request->boolean('ikut_bpjs', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Profil gaji pegawai berhasil diperbarui.');
    }

    // =========================================================================
    // FASE 2B: PINJAMAN PEGAWAI
    // =========================================================================
    public function pinjamanIndex(Request $request): View
    {
        $items = PinjamanPegawai::query()
            ->with(['pegawai:id,nip,nama', 'jenisPinjaman:id,kode,nama'])
            ->orderByDesc('created_at')
            ->get();

        return view('layouts.pages.payroll.pinjaman', [
            'items' => $items,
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
            'mulai_potong_periode' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'pokok_pinjaman' => ['required', 'integer', 'min:1000'],
            'tenor_bulan' => ['required', 'integer', 'min:1', 'max:240'],
            'cicilan_per_bulan' => ['nullable', 'integer', 'min:1000'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $pokok = (int) $validated['pokok_pinjaman'];
        $tenor = (int) $validated['tenor_bulan'];
        $cicilan = (int) ($validated['cicilan_per_bulan'] ?: ceil($pokok / $tenor));

        PinjamanPegawai::create([
            'pegawai_id' => $validated['pegawai_id'],
            'jenis_pinjaman_id' => $validated['jenis_pinjaman_id'],
            'tanggal_pinjam' => $validated['tanggal_pinjam'],
            'mulai_potong_periode' => $validated['mulai_potong_periode'] ?: null,
            'pokok_pinjaman' => $pokok,
            'tenor_bulan' => $tenor,
            'cicilan_per_bulan' => $cicilan,
            'total_terbayar' => 0,
            'sisa_pinjaman' => $pokok,
            'status' => 'aktif',
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('pinjaman-pegawai.index')->with('success', 'Data pinjaman pegawai berhasil ditambahkan.');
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

        $items = collect();
        $summary = ['count' => 0, 'bruto' => 0, 'potongan' => 0, 'thp' => 0, 'pph21' => 0];

        if ($selectedPeriode) {
            $baseQuery = PayrollItem::query()->where('periode_payroll_id', $selectedPeriode->id);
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
        ]);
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

    public function finalize(PeriodePayroll $periode): RedirectResponse
    {
        $this->payrollService->finalizePeriod($periode);

        return redirect()
            ->route('proses-payroll.index', ['periode_id' => $periode->id])
            ->with('success', "Periode {$periode->nama} telah dikunci (Final) dan cicilan pinjaman aktif sudah dipotong.");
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
            'No', 'NIP/NUP', 'Nama Pegawai', 'Unit Kerja', 'Pendidikan', 'MK (Th)', 'PTKP', 'Level',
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
