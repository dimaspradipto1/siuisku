<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\KegiatanWajib;
use App\Models\KegiatanWajibPeserta;
use App\Models\Pegawai;
use App\Models\PotonganPegawai;
use App\Models\UnitKerja;
use App\Services\PayrollCalculationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KegiatanWajibController extends Controller
{
    public function __construct(
        private readonly PayrollCalculationService $payrollService,
    ) {}

    public function index(Request $request): View
    {
        $tahun = $request->integer('tahun') ?: 0;

        $items = KegiatanWajib::query()
            ->with([
                'creator:id,name',
                'pesertas' => fn ($q) => $q->with(['pegawai.unitKerja:id,nama', 'potonganPegawai:id,periode_kode,nominal,is_active'])->latest('id'),
            ])
            ->withCount([
                'pesertas',
                'pesertas as kena_potong_count' => fn ($q) => $q->where('status', KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN),
                'pesertas as izin_count' => fn ($q) => $q->where('status', KegiatanWajibPeserta::STATUS_IZIN),
            ])
            ->withSum('pesertas as total_potongan', 'nominal_potongan')
            ->when($tahun > 0, fn ($q) => $q->whereYear('tanggal', $tahun))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $summary = [
            'total_kegiatan' => $items->count(),
            'total_tidak_hadir' => (int) $items->sum('kena_potong_count'),
            'total_nominal' => (int) $items->sum('total_potongan'),
        ];

        $availableYears = KegiatanWajib::query()
            ->selectRaw('YEAR(tanggal) as yr')
            ->distinct()
            ->orderByDesc('yr')
            ->pluck('yr')
            ->filter()
            ->map(fn ($y) => (int) $y)
            ->values();

        $allPegawais = Pegawai::query()
            ->with('unitKerja:id,nama')
            ->orderBy('nama')
            ->get(['id', 'nip', 'nama', 'unit_kerja_id']);

        $unitKerjas = UnitKerja::query()->orderBy('urutan')->orderBy('nama')->get(['id', 'nama']);

        $canCreate = Auth::user()->hasPermission('kehadiran.create');
        $canUpdate = Auth::user()->hasPermission('kehadiran.update');
        $canDelete = Auth::user()->hasPermission('kehadiran.delete');

        return view('layouts.pages.kegiatan-wajib.index', [
            'items' => $items,
            'summary' => $summary,
            'tahun' => $tahun,
            'availableYears' => $availableYears,
            'allPegawais' => $allPegawais,
            'unitKerjas' => $unitKerjas,
            'canCreate' => $canCreate,
            'canUpdate' => $canUpdate,
            'canDelete' => $canDelete,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateKegiatan($request);
        $tanggal = Carbon::parse($validated['tanggal']);
        $periodeKode = filled($validated['periode_kode'] ?? null)
            ? trim((string) $validated['periode_kode'])
            : KegiatanWajib::defaultPeriodeKodeForDate($tanggal);

        $filePath = null;
        if ($request->hasFile('file_undangan')) {
            $filePath = $request->file('file_undangan')->store('kegiatan-wajib', 'local');
        }

        $kegiatan = KegiatanWajib::create([
            'nama' => trim($validated['nama']),
            'tanggal' => $tanggal->toDateString(),
            'periode_kode' => $periodeKode,
            'nominal_potongan' => (int) $validated['nominal_potongan'],
            'tempat' => filled($validated['tempat'] ?? null) ? trim((string) $validated['tempat']) : null,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
            'file_undangan' => $filePath,
            'created_by' => Auth::id(),
        ]);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Membuat Kegiatan Wajib',
            "Membuat kegiatan wajib {$kegiatan->nama} (Potongan Rp ".number_format($kegiatan->nominal_potongan, 0, ',', '.').", periode {$kegiatan->periode_kode}).",
            'success',
        );

        return redirect()
            ->route('kegiatan-wajib.index')
            ->with('success', "Kegiatan wajib \"{$kegiatan->nama}\" berhasil dibuat. Klik tombol User pada baris kegiatan untuk mencatat staff yang tidak hadir.");
    }

    public function show(Request $request, KegiatanWajib $kegiatanWajib): View
    {
        $kegiatanWajib->load('creator:id,name');

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));

        $pesertas = $kegiatanWajib->pesertas()
            ->with(['pegawai.unitKerja:id,nama', 'potonganPegawai:id,periode_kode,nominal,is_active'])
            ->when($statusFilter !== '' && array_key_exists($statusFilter, KegiatanWajibPeserta::STATUS_OPTIONS), fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('pegawai', fn ($pq) => $pq
                    ->where('nama', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%"));
            })
            ->latest('id')
            ->get();

        $recordedIds = $kegiatanWajib->pesertas()->pluck('pegawai_id')->all();

        $availablePegawais = Pegawai::query()
            ->with('unitKerja:id,nama')
            ->when($recordedIds !== [], fn ($q) => $q->whereNotIn('id', $recordedIds))
            ->orderBy('nama')
            ->get(['id', 'nip', 'nama', 'unit_kerja_id']);

        $unitKerjas = UnitKerja::query()->orderBy('urutan')->orderBy('nama')->get(['id', 'nama']);

        $stats = [
            'total_tercatat' => $kegiatanWajib->pesertas()->count(),
            'kena_potong' => $kegiatanWajib->pesertas()->where('status', KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN)->count(),
            'izin' => $kegiatanWajib->pesertas()->where('status', KegiatanWajibPeserta::STATUS_IZIN)->count(),
            'total_nominal' => (int) $kegiatanWajib->pesertas()->sum('nominal_potongan'),
        ];

        return view('layouts.pages.kegiatan-wajib.show', [
            'kegiatan' => $kegiatanWajib,
            'pesertas' => $pesertas,
            'availablePegawais' => $availablePegawais,
            'unitKerjas' => $unitKerjas,
            'stats' => $stats,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'canUpdate' => Auth::user()->hasPermission('kehadiran.update'),
            'canDelete' => Auth::user()->hasPermission('kehadiran.delete'),
        ]);
    }

    public function update(Request $request, KegiatanWajib $kegiatanWajib): RedirectResponse
    {
        $validated = $this->validateKegiatan($request);
        $tanggal = Carbon::parse($validated['tanggal']);
        $periodeKode = filled($validated['periode_kode'] ?? null)
            ? trim((string) $validated['periode_kode'])
            : KegiatanWajib::defaultPeriodeKodeForDate($tanggal);

        $previousFile = $kegiatanWajib->file_undangan;
        $payload = [
            'nama' => trim($validated['nama']),
            'tanggal' => $tanggal->toDateString(),
            'periode_kode' => $periodeKode,
            'nominal_potongan' => (int) $validated['nominal_potongan'],
            'tempat' => filled($validated['tempat'] ?? null) ? trim((string) $validated['tempat']) : null,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
        ];

        if ($request->hasFile('file_undangan')) {
            $payload['file_undangan'] = $request->file('file_undangan')->store('kegiatan-wajib', 'local');
        }

        $affectedPegawaiIds = [];
        DB::transaction(function () use ($kegiatanWajib, $payload, &$affectedPegawaiIds): void {
            $kegiatanWajib->update($payload);

            $pesertas = $kegiatanWajib->pesertas()->get();
            foreach ($pesertas as $peserta) {
                $affectedPegawaiIds[] = (int) $peserta->pegawai_id;
                $this->syncPesertaPotongan($kegiatanWajib, $peserta);
            }
        });

        if ($request->hasFile('file_undangan') && $previousFile !== null) {
            Storage::disk('local')->delete($previousFile);
        }

        foreach (array_unique($affectedPegawaiIds) as $pegawaiId) {
            $this->payrollService->recalculateOpenPeriodsForPegawai($pegawaiId);
        }

        $redirectRoute = $request->input('from') === 'index'
            ? route('kegiatan-wajib.index')
            : route('kegiatan-wajib.show', $kegiatanWajib);

        return redirect($redirectRoute)
            ->with('success', 'Kegiatan wajib diperbarui dan seluruh potongan staff otomatis disinkronkan ke Slip Gaji.');
    }

    public function destroy(KegiatanWajib $kegiatanWajib): RedirectResponse
    {
        $file = $kegiatanWajib->file_undangan;
        $nama = $kegiatanWajib->nama;
        $affectedPegawaiIds = [];

        DB::transaction(function () use ($kegiatanWajib, &$affectedPegawaiIds): void {
            $pesertas = $kegiatanWajib->pesertas()->get();
            foreach ($pesertas as $peserta) {
                $affectedPegawaiIds[] = (int) $peserta->pegawai_id;
                if ($peserta->potongan_pegawai_id) {
                    PotonganPegawai::whereKey($peserta->potongan_pegawai_id)->delete();
                }
            }
            $kegiatanWajib->delete();
        });

        if ($file !== null) {
            Storage::disk('local')->delete($file);
        }

        foreach (array_unique($affectedPegawaiIds) as $pegawaiId) {
            $this->payrollService->recalculateOpenPeriodsForPegawai($pegawaiId);
        }

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Kegiatan Wajib',
            "Menghapus kegiatan wajib {$nama} beserta potongan terkait.",
            'warning',
        );

        return redirect()
            ->route('kegiatan-wajib.index')
            ->with('success', "Kegiatan wajib \"{$nama}\" dan seluruh potongan terkait berhasil dihapus.");
    }

    public function undangan(KegiatanWajib $kegiatanWajib): BinaryFileResponse
    {
        abort_unless(
            is_string($kegiatanWajib->file_undangan) && Storage::disk('local')->exists($kegiatanWajib->file_undangan),
            404
        );

        return response()->file(Storage::disk('local')->path($kegiatanWajib->file_undangan));
    }

    public function storePeserta(Request $request, KegiatanWajib $kegiatanWajib): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_ids' => ['required', 'array', 'min:1'],
            'pegawai_ids.*' => ['integer', 'exists:pegawais,id'],
            'status' => ['required', Rule::in(array_keys(KegiatanWajibPeserta::STATUS_OPTIONS))],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'pegawai_ids.required' => 'Pilih minimal 1 staff yang tidak hadir.',
            'pegawai_ids.min' => 'Pilih minimal 1 staff yang tidak hadir.',
            'status.required' => 'Status ketidakhadiran wajib dipilih.',
        ]);

        $pegawaiIds = array_values(array_unique(array_map('intval', $validated['pegawai_ids'])));
        $status = $validated['status'];
        $keterangan = filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null;
        $addedCount = 0;

        DB::transaction(function () use ($kegiatanWajib, $pegawaiIds, $status, $keterangan, &$addedCount): void {
            foreach ($pegawaiIds as $pegawaiId) {
                $peserta = KegiatanWajibPeserta::firstOrNew([
                    'kegiatan_wajib_id' => $kegiatanWajib->id,
                    'pegawai_id' => $pegawaiId,
                ]);
                if (! $peserta->exists) {
                    $peserta->created_by = Auth::id();
                    $addedCount++;
                }
                $peserta->status = $status;
                $peserta->keterangan = $keterangan;
                $peserta->save();

                $this->syncPesertaPotongan($kegiatanWajib, $peserta);
            }
        });

        foreach ($pegawaiIds as $pegawaiId) {
            $this->payrollService->recalculateOpenPeriodsForPegawai($pegawaiId);
        }

        $msg = $status === KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN
            ? "{$addedCount} staff dicatat tidak hadir dan otomatis dipotong Rp ".number_format($kegiatanWajib->nominal_potongan, 0, ',', '.')." pada Slip Gaji periode {$kegiatanWajib->periode_kode}."
            : "{$addedCount} staff dicatat Izin / Sakit (bebas potongan).";

        $redirectRoute = $request->input('from') === 'index'
            ? route('kegiatan-wajib.index')
            : route('kegiatan-wajib.show', $kegiatanWajib);

        return redirect($redirectRoute)
            ->with('success', $msg);
    }

    public function updatePeserta(Request $request, KegiatanWajib $kegiatanWajib, KegiatanWajibPeserta $peserta): RedirectResponse
    {
        abort_unless((int) $peserta->kegiatan_wajib_id === (int) $kegiatanWajib->id, 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(KegiatanWajibPeserta::STATUS_OPTIONS))],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($kegiatanWajib, $peserta, $validated): void {
            $peserta->update([
                'status' => $validated['status'],
                'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
            ]);
            $this->syncPesertaPotongan($kegiatanWajib, $peserta);
        });

        $this->payrollService->recalculateOpenPeriodsForPegawai((int) $peserta->pegawai_id);

        $redirectRoute = $request->input('from') === 'index'
            ? route('kegiatan-wajib.index')
            : route('kegiatan-wajib.show', $kegiatanWajib);

        return redirect($redirectRoute)
            ->with('success', 'Status ketidakhadiran staff diperbarui dan otomatis tersinkron ke Slip Gaji.');
    }

    public function destroyPeserta(KegiatanWajib $kegiatanWajib, KegiatanWajibPeserta $peserta): RedirectResponse
    {
        abort_unless((int) $peserta->kegiatan_wajib_id === (int) $kegiatanWajib->id, 404);

        $pegawaiId = (int) $peserta->pegawai_id;

        DB::transaction(function () use ($peserta): void {
            $potonganId = $peserta->potongan_pegawai_id;
            $peserta->delete();
            if ($potonganId) {
                PotonganPegawai::whereKey($potonganId)->delete();
            }
        });

        $this->payrollService->recalculateOpenPeriodsForPegawai($pegawaiId);

        $redirectRoute = request()->input('from') === 'index'
            ? route('kegiatan-wajib.index')
            : route('kegiatan-wajib.show', $kegiatanWajib);

        return redirect($redirectRoute)
            ->with('success', 'Data ketidakhadiran staff dihapus dan potongan terkait otomatis dihapus dari Slip Gaji.');
    }

    private function syncPesertaPotongan(KegiatanWajib $kegiatan, KegiatanWajibPeserta $peserta): void
    {
        $isKenaPotong = $peserta->status === KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN
            && (int) $kegiatan->nominal_potongan > 0;

        if (! $isKenaPotong) {
            $oldPotonganId = $peserta->potongan_pegawai_id;
            $peserta->update([
                'nominal_potongan' => 0,
                'potongan_pegawai_id' => null,
            ]);
            if ($oldPotonganId) {
                PotonganPegawai::whereKey($oldPotonganId)->delete();
            }

            return;
        }

        $namaPotongan = mb_substr("Tidak Hadir: {$kegiatan->nama}", 0, 150);
        $keteranganPotongan = trim(implode(' • ', array_filter([
            'Tanggal: '.$kegiatan->tanggal?->locale('id')->translatedFormat('d F Y'),
            $kegiatan->tempat ? "Tempat: {$kegiatan->tempat}" : null,
            $peserta->keterangan ?: null,
        ])));

        $payload = [
            'pegawai_id' => (int) $peserta->pegawai_id,
            'kategori' => PotonganPegawai::KATEGORI_KEGIATAN,
            'nama_potongan' => $namaPotongan,
            'nominal' => (int) $kegiatan->nominal_potongan,
            'bersifat_rutin' => false,
            'periode_kode' => $kegiatan->periode_kode,
            'is_active' => true,
            'keterangan' => mb_substr($keteranganPotongan, 0, 500),
        ];

        $potongan = $peserta->potongan_pegawai_id
            ? PotonganPegawai::find($peserta->potongan_pegawai_id)
            : null;

        if ($potongan) {
            $potongan->update($payload);
        } else {
            $payload['created_by'] = Auth::id();
            $potongan = PotonganPegawai::create($payload);
        }

        $peserta->update([
            'nominal_potongan' => (int) $kegiatan->nominal_potongan,
            'potongan_pegawai_id' => $potongan->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateKegiatan(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:191'],
            'tanggal' => ['required', 'date'],
            'periode_kode' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'nominal_potongan' => ['required', 'integer', 'min:0', 'max:500000000'],
            'tempat' => ['nullable', 'string', 'max:191'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file_undangan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'nama.required' => 'Nama kegiatan wajib diisi.',
            'tanggal.required' => 'Tanggal kegiatan wajib diisi.',
            'periode_kode.regex' => 'Format periode potong gaji harus YYYY-MM (contoh: 2027-01).',
            'nominal_potongan.required' => 'Nominal potongan tidak hadir wajib diisi.',
            'file_undangan.mimes' => 'File undangan harus berformat PDF, JPG, atau PNG.',
            'file_undangan.max' => 'Ukuran file undangan maksimal 5 MB.',
        ]);
    }
}
