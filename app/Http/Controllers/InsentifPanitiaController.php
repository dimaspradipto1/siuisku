<?php

namespace App\Http\Controllers;

use App\Exports\InsentifPanitiaTemplateExport;
use App\Imports\InsentifPanitiaImport;
use App\Models\InsentifPanitia;
use App\Models\Pegawai;
use App\Models\PinjamanPegawai;
use App\Models\PinjamanPembayaran;
use App\Models\TahunInsentif;
use App\Services\InsentifPanitiaExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InsentifPanitiaController extends Controller
{
    public function index(Request $request): View
    {
        $tahunList = Schema::hasTable('tahun_insentifs')
            ? TahunInsentif::query()->orderByDesc('tahun')->get()
            : collect();

        $activeYears = $tahunList->where('is_active', true)->pluck('tahun')->map(fn ($y) => (int) $y)->values()->all();

        $tahunParam = $request->query('tahun');
        if ($tahunParam === null) {
            // Default: tampilkan tahun aktif terbaru (atau semua jika belum ada tahun aktif)
            $tahun = ! empty($activeYears) ? (string) $activeYears[0] : 'all';
        } else {
            $tahun = trim((string) $tahunParam);
        }

        $periode = trim((string) $request->query('periode', ''));
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $baseQuery = InsentifPanitia::query()
            ->with([
                'pegawai:id,user_id,nip,nama,gelar_depan,gelar_belakang,unit_kerja_id',
                'pegawai.unitKerja:id,nama',
                'pinjamanPegawai:id,jenis_pinjaman_id,sisa_pinjaman,status',
                'pinjamanPegawai.jenisPinjaman:id,nama',
            ])
            ->when($tahun !== '' && $tahun !== 'all' && preg_match('/^\d{4}$/', $tahun), fn ($q) => $q->where('periode_kode', 'like', "{$tahun}-%"))
            ->when($periode !== '', fn ($q) => $q->where('periode_kode', $periode))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($w) use ($search) {
                    $w->where('nama_kegiatan', 'like', "%{$search}%")
                        ->orWhere('jabatan_panitia', 'like', "%{$search}%")
                        ->orWhereHas('pegawai', fn ($pq) => $pq->where('nama', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%"));
                });
            });

        $items = (clone $baseQuery)
            ->orderByDesc('tanggal_cair')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'count' => (clone $baseQuery)->count(),
            'total_bruto' => (int) (clone $baseQuery)->sum('nominal_bruto'),
            'total_potongan' => (int) (clone $baseQuery)->sum('potongan_pinjaman'),
            'total_bersih' => (int) (clone $baseQuery)->sum('nominal_bersih'),
        ];

        // Prioritaskan pegawai yang sudah tertaut user_id / memiliki NUP & deduplikasi nama bersih
        $pegawais = Pegawai::query()
            ->select(['id', 'user_id', 'nip', 'nama', 'gelar_depan', 'gelar_belakang'])
            ->orderByRaw('CASE WHEN user_id IS NOT NULL THEN 0 ELSE 1 END')
            ->orderByRaw("CASE WHEN nip IS NOT NULL AND nip != '' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->get()
            ->unique(fn (Pegawai $p) => PortalPegawaiController::cleanPersonName((string) $p->nama) ?: ('id-'.$p->id))
            ->sortBy('nama')
            ->values();

        // Map pegawai_id -> pinjaman aktif yang mencentang potong_insentif (untuk preview otomatis di modal input)
        $activeLoans = PinjamanPegawai::query()
            ->with('jenisPinjaman:id,nama')
            ->where('status', PinjamanPegawai::STATUS_AKTIF)
            ->where('potong_insentif', true)
            ->where('sisa_pinjaman', '>', 0)
            ->orderBy('id')
            ->get()
            ->groupBy('pegawai_id')
            ->map(function ($loans) {
                /** @var PinjamanPegawai $loan */
                $loan = $loans->first();
                $denda = $loan->runningLateFee();

                return [
                    'id' => $loan->id,
                    'jenis' => $loan->jenisPinjaman?->nama ?? 'Pinjaman',
                    'sisa' => (int) $loan->sisa_pinjaman,
                    'denda' => $denda,
                    'total_tagihan' => (int) $loan->sisa_pinjaman + $denda,
                ];
            });

        $availablePeriodes = InsentifPanitia::query()
            ->when($tahun !== '' && $tahun !== 'all' && preg_match('/^\d{4}$/', $tahun), fn ($q) => $q->where('periode_kode', 'like', "{$tahun}-%"))
            ->select('periode_kode')
            ->distinct()
            ->orderByDesc('periode_kode')
            ->pluck('periode_kode');

        $canManage = auth()->user()?->isSuperAdmin() || auth()->user()?->hasPermission('payroll.process');

        return view('layouts.pages.payroll.insentif-panitia', [
            'items' => $items,
            'summary' => $summary,
            'pegawais' => $pegawais,
            'activeLoans' => $activeLoans,
            'availablePeriodes' => $availablePeriodes,
            'tahunList' => $tahunList,
            'tahun' => $tahun,
            'periode' => $periode,
            'status' => $status,
            'search' => $search,
            'canManage' => $canManage,
        ]);
    }

    public function storeTahun(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'keterangan' => ['nullable', 'string', 'max:200'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        TahunInsentif::updateOrCreate(
            ['tahun' => (int) $validated['tahun']],
            [
                'is_active' => $request->boolean('is_active', true),
                'keterangan' => isset($validated['keterangan']) ? trim($validated['keterangan']) ?: null : null,
            ]
        );

        return back()->with('success', "Pengaturan Tahun Insentif {$validated['tahun']} berhasil disimpan.");
    }

    public function toggleTahun(TahunInsentif $tahunInsentif): RedirectResponse
    {
        $tahunInsentif->update(['is_active' => ! $tahunInsentif->is_active]);
        $label = $tahunInsentif->is_active ? 'diaktifkan (tampil di Portal Staff)' : 'dinonaktifkan (disembunyikan dari Portal Staff)';

        return back()->with('success', "Tahun Insentif {$tahunInsentif->tahun} berhasil {$label}.");
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawais,id'],
            'nama_kegiatan' => ['required', 'string', 'max:200'],
            'jabatan_panitia' => ['nullable', 'string', 'max:120'],
            'tanggal_cair' => ['required', 'date'],
            'nominal_bruto' => ['required', 'integer', 'min:1000', 'max:500000000'],
            'persen_potongan_pinjaman' => ['nullable', 'numeric', 'min:0', 'max:'.PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN],
            'status' => ['required', 'in:draft,dicairkan'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'persen_potongan_pinjaman.max' => 'Potongan pinjaman dari insentif panitia maksimal 50%.',
        ]);

        $bruto = (int) $validated['nominal_bruto'];
        $periodeKode = date('Y-m', strtotime($validated['tanggal_cair']));
        $status = $validated['status'];
        $persenDiminta = isset($validated['persen_potongan_pinjaman']) && $validated['persen_potongan_pinjaman'] !== ''
            ? (float) $validated['persen_potongan_pinjaman']
            : (float) PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN;

        $msg = 'Data insentif panitia berhasil disimpan.';

        DB::transaction(function () use ($validated, $bruto, $periodeKode, $status, $persenDiminta, &$msg): void {
            TahunInsentif::ensureYear((int) substr($periodeKode, 0, 4));
            $targetPegawaiId = self::resolveCanonicalPegawaiId((int) $validated['pegawai_id']);

            $insentif = InsentifPanitia::create([
                'pegawai_id' => $targetPegawaiId,
                'nama_kegiatan' => trim($validated['nama_kegiatan']),
                'jabatan_panitia' => isset($validated['jabatan_panitia']) ? trim($validated['jabatan_panitia']) ?: null : null,
                'periode_kode' => $periodeKode,
                'tanggal_cair' => $validated['tanggal_cair'],
                'nominal_bruto' => $bruto,
                'persen_potongan_pinjaman' => 0,
                'potongan_pinjaman' => 0,
                'nominal_bersih' => $bruto,
                'status' => $status,
                'catatan' => isset($validated['catatan']) ? trim($validated['catatan']) ?: null : null,
                'created_by' => auth()->id(),
            ]);

            if ($status === InsentifPanitia::STATUS_DICAIRKAN && $persenDiminta > 0) {
                $deducted = self::applyAutomaticLoanDeduction($insentif, $persenDiminta, auth()->id());
                if ($deducted > 0) {
                    $bersih = max(0, $bruto - $deducted);
                    $msg = 'Insentif panitia dicairkan. Potongan pinjaman otomatis Rp '.number_format($deducted, 0, ',', '.').' (bersih diterima pegawai: Rp '.number_format($bersih, 0, ',', '.').').';
                }
            }
        });

        return redirect()->route('insentif-panitia.index')->with('success', $msg);
    }

    public function update(Request $request, InsentifPanitia $insentifPanitia): RedirectResponse
    {
        $hasLoanDeduction = $insentifPanitia->potongan_pinjaman > 0;

        $rules = [
            'nama_kegiatan' => ['required', 'string', 'max:200'],
            'jabatan_panitia' => ['nullable', 'string', 'max:120'],
            'tanggal_cair' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];

        if (! $hasLoanDeduction) {
            $rules['pegawai_id'] = ['required', 'exists:pegawais,id'];
            $rules['nominal_bruto'] = ['required', 'integer', 'min:1000', 'max:500000000'];
            $rules['status'] = ['required', 'in:draft,dicairkan'];
            $rules['persen_potongan_pinjaman'] = ['nullable', 'numeric', 'min:0', 'max:'.PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN];
        }

        $validated = $request->validate($rules, [
            'persen_potongan_pinjaman.max' => 'Potongan pinjaman dari insentif panitia maksimal 50%.',
        ]);

        $periodeKode = date('Y-m', strtotime($validated['tanggal_cair']));
        $msg = 'Data insentif panitia berhasil diperbarui.';

        DB::transaction(function () use ($insentifPanitia, $hasLoanDeduction, $validated, $periodeKode, &$msg): void {
            if ($hasLoanDeduction) {
                $insentifPanitia->update([
                    'nama_kegiatan' => trim($validated['nama_kegiatan']),
                    'jabatan_panitia' => isset($validated['jabatan_panitia']) ? trim($validated['jabatan_panitia']) ?: null : null,
                    'tanggal_cair' => $validated['tanggal_cair'],
                    'periode_kode' => $periodeKode,
                    'catatan' => isset($validated['catatan']) ? trim($validated['catatan']) ?: null : null,
                ]);

                return;
            }

            $bruto = (int) $validated['nominal_bruto'];
            $wasDraft = $insentifPanitia->status === InsentifPanitia::STATUS_DRAFT;
            $newStatus = $validated['status'];

            $insentifPanitia->update([
                'pegawai_id' => (int) $validated['pegawai_id'],
                'nama_kegiatan' => trim($validated['nama_kegiatan']),
                'jabatan_panitia' => isset($validated['jabatan_panitia']) ? trim($validated['jabatan_panitia']) ?: null : null,
                'tanggal_cair' => $validated['tanggal_cair'],
                'periode_kode' => $periodeKode,
                'nominal_bruto' => $bruto,
                'nominal_bersih' => $bruto,
                'status' => $newStatus,
                'catatan' => isset($validated['catatan']) ? trim($validated['catatan']) ?: null : null,
            ]);

            if ($wasDraft && $newStatus === InsentifPanitia::STATUS_DICAIRKAN) {
                $persen = isset($validated['persen_potongan_pinjaman']) && $validated['persen_potongan_pinjaman'] !== ''
                    ? (float) $validated['persen_potongan_pinjaman']
                    : (float) PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN;

                if ($persen > 0) {
                    $deducted = self::applyAutomaticLoanDeduction($insentifPanitia, $persen, auth()->id());
                    if ($deducted > 0) {
                        $bersih = max(0, $bruto - $deducted);
                        $msg = 'Insentif panitia diperbarui & dicairkan dengan potongan pinjaman otomatis Rp '.number_format($deducted, 0, ',', '.').' (bersih diterima: Rp '.number_format($bersih, 0, ',', '.').').';
                    }
                }
            }
        });

        return redirect()->route('insentif-panitia.index')->with('success', $msg);
    }

    public function cairkan(Request $request, InsentifPanitia $insentifPanitia): RedirectResponse
    {
        abort_unless($insentifPanitia->status === InsentifPanitia::STATUS_DRAFT, 422, 'Insentif ini sudah dicairkan.');

        $validated = $request->validate([
            'persen_potongan_pinjaman' => ['nullable', 'numeric', 'min:0', 'max:'.PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN],
        ], [
            'persen_potongan_pinjaman.max' => 'Potongan pinjaman dari insentif panitia maksimal 50%.',
        ]);

        $persen = isset($validated['persen_potongan_pinjaman']) && $validated['persen_potongan_pinjaman'] !== ''
            ? (float) $validated['persen_potongan_pinjaman']
            : (float) PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN;

        $deducted = 0;

        DB::transaction(function () use ($insentifPanitia, $persen, &$deducted): void {
            $insentifPanitia->update(['status' => InsentifPanitia::STATUS_DICAIRKAN]);
            if ($persen > 0) {
                $deducted = self::applyAutomaticLoanDeduction($insentifPanitia, $persen, auth()->id());
            }
        });

        $msg = 'Insentif panitia berhasil dicairkan.';
        if ($deducted > 0) {
            $bersih = max(0, $insentifPanitia->nominal_bruto - $deducted);
            $msg = 'Insentif panitia berhasil dicairkan dengan potongan pinjaman otomatis Rp '.number_format($deducted, 0, ',', '.').' (bersih diterima: Rp '.number_format($bersih, 0, ',', '.').').';
        }

        return back()->with('success', $msg);
    }

    public function destroy(InsentifPanitia $insentifPanitia): RedirectResponse
    {
        if ($insentifPanitia->status === InsentifPanitia::STATUS_DICAIRKAN && $insentifPanitia->potongan_pinjaman > 0) {
            return back()->with('error', 'Insentif yang sudah dicairkan dan memotong pinjaman tidak dapat dihapus demi integritas riwayat pembayaran.');
        }

        $insentifPanitia->delete();

        return redirect()->route('insentif-panitia.index')->with('success', 'Data insentif panitia berhasil dihapus.');
    }

    public function template(InsentifPanitiaExcelService $excelService): BinaryFileResponse|StreamedResponse
    {
        if (class_exists(Excel::class)) {
            return Excel::download(new InsentifPanitiaTemplateExport, 'template-insentif-panitia.xlsx');
        }

        return $excelService->downloadTemplateFallback();
    }

    public function import(Request $request, InsentifPanitiaExcelService $excelService): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,xls,xlsm,ods,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Pilih file Excel/CSV yang akan diimport.',
            'file.extensions' => 'Format file harus berupa Excel (.xlsx, .xls, .xlsm, .ods) atau CSV (.csv).',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        try {
            if (class_exists(Excel::class)) {
                $import = new InsentifPanitiaImport(auth()->id());
                Excel::import($import, $request->file('file'));
                $result = [
                    'imported' => $import->imported,
                    'deductedCount' => $import->deductedCount,
                    'totalDeducted' => $import->totalDeducted,
                    'errors' => $import->errors,
                ];
            } else {
                $result = $excelService->importFileFallback($request->file('file'), auth()->id());
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'File Excel tidak dapat dibaca. Pastikan format sesuai template (.xlsx, .xls, .ods, atau .csv).');
        }

        if ($result['imported'] === 0) {
            $detail = ! empty($result['errors']) ? ' '.implode(' | ', array_slice($result['errors'], 0, 3)) : '';

            return back()->with('error', 'Tidak ada baris yang berhasil diimport.'.$detail);
        }

        $msg = "Berhasil mengimport {$result['imported']} data insentif panitia.";
        if ($result['deductedCount'] > 0) {
            $msg .= " {$result['deductedCount']} data otomatis memotong pinjaman aktif sebesar Rp ".number_format($result['totalDeducted'], 0, ',', '.').'.';
        }
        if (! empty($result['errors'])) {
            $skipped = count($result['errors']);
            $msg .= " ({$skipped} baris dilewati: ".implode(' | ', array_slice($result['errors'], 0, 3)).')';
        }

        return redirect()->route('insentif-panitia.index')->with('success', $msg);
    }

    public static function applyAutomaticLoanDeduction(InsentifPanitia $insentif, float $persen, ?int $userId = null): int
    {
        $loan = PinjamanPegawai::query()
            ->where('pegawai_id', $insentif->pegawai_id)
            ->where('status', PinjamanPegawai::STATUS_AKTIF)
            ->where('potong_insentif', true)
            ->where('sisa_pinjaman', '>', 0)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

        if (! $loan) {
            return 0;
        }

        $persenAman = min((float) PinjamanPegawai::MAX_INSENTIF_RATIO_PERSEN, max(0.0, $persen));
        $dendaBerjalan = $loan->runningLateFee($insentif->periode_kode);
        $totalTagihan = (int) $loan->sisa_pinjaman + $dendaBerjalan;
        $potonganTarget = (int) round($insentif->nominal_bruto * ($persenAman / 100));
        $totalBayar = min($potonganTarget, $totalTagihan);

        if ($totalBayar <= 0) {
            return 0;
        }

        $bayarDenda = min($dendaBerjalan, $totalBayar);
        $bayarPokok = max(0, $totalBayar - $bayarDenda);
        $sisaBaru = max(0, (int) $loan->sisa_pinjaman - $bayarPokok);
        $isLunas = $sisaBaru === 0;

        $pembayaran = PinjamanPembayaran::create([
            'pinjaman_pegawai_id' => $loan->id,
            'periode_kode' => $insentif->periode_kode,
            'tanggal_bayar' => $insentif->tanggal_cair,
            'sumber' => PinjamanPembayaran::SUMBER_INSENTIF,
            'sumber_keterangan' => $insentif->nama_kegiatan.($insentif->jabatan_panitia ? " ({$insentif->jabatan_panitia})" : ''),
            'nominal_insentif_bruto' => $insentif->nominal_bruto,
            'persen_potongan' => $persenAman,
            'nominal_pokok' => $bayarPokok,
            'nominal_denda' => $bayarDenda,
            'total_bayar' => $totalBayar,
            'catatan' => $insentif->catatan,
            'recorded_by' => $userId ?? auth()->id(),
        ]);

        $loan->update([
            'total_terbayar' => $loan->total_terbayar + $bayarPokok,
            'sisa_pinjaman' => $sisaBaru,
            'terakhir_bayar_periode' => $insentif->periode_kode,
            'denda_terbayar' => ($loan->denda_terbayar ?? 0) + $bayarDenda,
            'status' => $isLunas ? PinjamanPegawai::STATUS_LUNAS : PinjamanPegawai::STATUS_AKTIF,
            'lunas_at' => $isLunas ? now() : $loan->lunas_at,
            'lunas_by' => $isLunas ? ($userId ?? auth()->id()) : $loan->lunas_by,
        ]);

        $insentif->update([
            'persen_potongan_pinjaman' => $persenAman,
            'potongan_pinjaman' => $totalBayar,
            'nominal_bersih' => max(0, $insentif->nominal_bruto - $totalBayar),
            'pinjaman_pegawai_id' => $loan->id,
            'pinjaman_pembayaran_id' => $pembayaran->id,
        ]);

        return $totalBayar;
    }

    /**
     * Jika pegawai yang dipilih belum tertaut user_id, arahkan ke baris pegawai
     * kanonik (yang sudah punya user_id) dengan nama bersih yang sama agar
     * langsung sinkron dengan Portal Staff & pemotongan pinjaman aktif.
     */
    public static function resolveCanonicalPegawaiId(int $pegawaiId): int
    {
        $selected = Pegawai::query()->select(['id', 'user_id', 'nama'])->find($pegawaiId);
        if (! $selected || $selected->user_id !== null) {
            return $pegawaiId;
        }

        $clean = PortalPegawaiController::cleanPersonName((string) $selected->nama);
        if (mb_strlen($clean) < 4) {
            return $pegawaiId;
        }

        $linked = Pegawai::query()
            ->whereNotNull('user_id')
            ->get(['id', 'nama'])
            ->first(function (Pegawai $p) use ($clean): bool {
                $pClean = PortalPegawaiController::cleanPersonName((string) $p->nama);

                return $pClean !== '' && (
                    $pClean === $clean
                    || (mb_strlen($pClean) >= 5 && str_contains($clean, $pClean))
                    || (mb_strlen($clean) >= 5 && str_contains($pClean, $clean))
                );
            });

        return $linked ? (int) $linked->id : $pegawaiId;
    }
}
