<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Pegawai;
use App\Models\PotonganPegawai;
use App\Services\PayrollCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PotonganPegawaiController extends Controller
{
    public function __construct(
        private readonly PayrollCalculationService $payrollService,
    ) {}

    public function index(Request $request): View
    {
        $kategori = trim((string) $request->query('kategori', ''));
        $search = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));

        $baseQuery = PotonganPegawai::query()->with(['pegawai.unitKerja:id,nama', 'creator:id,name']);

        $summary = [
            'kegiatan_total' => (int) PotonganPegawai::where('is_active', true)->where('kategori', PotonganPegawai::KATEGORI_KEGIATAN)->sum('nominal'),
            'sumbangan_total' => (int) PotonganPegawai::where('is_active', true)->where('kategori', PotonganPegawai::KATEGORI_SUMBANGAN)->sum('nominal'),
            'lain_total' => (int) PotonganPegawai::where('is_active', true)->where('kategori', PotonganPegawai::KATEGORI_LAIN)->sum('nominal'),
            'aktif_count' => PotonganPegawai::where('is_active', true)->count(),
        ];

        $items = $baseQuery
            ->when($kategori !== '' && array_key_exists($kategori, PotonganPegawai::KATEGORI_OPTIONS), fn ($q) => $q->where('kategori', $kategori))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama_potongan', 'like', "%{$search}%")
                        ->orWhereHas('pegawai', fn ($pq) => $pq
                            ->where('nama', 'like', "%{$search}%")
                            ->orWhere('nip', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $pegawais = Pegawai::query()->orderBy('nama')->get(['id', 'nip', 'nama']);

        return view('layouts.pages.payroll.potongan-pegawai', [
            'items' => $items,
            'summary' => $summary,
            'pegawais' => $pegawais,
            'kategori' => $kategori,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);

        $record = PotonganPegawai::create([
            'pegawai_id' => (int) $validated['pegawai_id'],
            'kategori' => $validated['kategori'],
            'nama_potongan' => trim($validated['nama_potongan']),
            'nominal' => (int) $validated['nominal'],
            'bersifat_rutin' => $request->boolean('bersifat_rutin', true),
            'periode_kode' => $request->boolean('bersifat_rutin', true) ? null : ($validated['periode_kode'] ?: now('Asia/Jakarta')->format('Y-m')),
            'is_active' => $request->boolean('is_active', true),
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
            'created_by' => Auth::id(),
        ]);

        $this->payrollService->recalculateOpenPeriodsForPegawai((int) $record->pegawai_id);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambah Potongan / Sumbangan Staff',
            "{$record->kategoriLabel()} ({$record->nama_potongan}) Rp ".number_format($record->nominal, 0, ',', '.')." untuk pegawai ID {$record->pegawai_id}.",
            'info',
        );

        return redirect()->route('potongan-pegawai.index')
            ->with('success', "{$record->kategoriLabel()} berhasil ditambahkan dan otomatis tersinkron ke perhitungan gaji.");
    }

    public function update(Request $request, PotonganPegawai $potonganPegawai): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $oldPegawaiId = (int) $potonganPegawai->pegawai_id;

        $potonganPegawai->update([
            'pegawai_id' => (int) $validated['pegawai_id'],
            'kategori' => $validated['kategori'],
            'nama_potongan' => trim($validated['nama_potongan']),
            'nominal' => (int) $validated['nominal'],
            'bersifat_rutin' => $request->boolean('bersifat_rutin', true),
            'periode_kode' => $request->boolean('bersifat_rutin', true) ? null : ($validated['periode_kode'] ?: now('Asia/Jakarta')->format('Y-m')),
            'is_active' => $request->boolean('is_active', true),
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
        ]);

        $this->payrollService->recalculateOpenPeriodsForPegawai($oldPegawaiId);
        if ((int) $potonganPegawai->pegawai_id !== $oldPegawaiId) {
            $this->payrollService->recalculateOpenPeriodsForPegawai((int) $potonganPegawai->pegawai_id);
        }

        return redirect()->route('potongan-pegawai.index')
            ->with('success', 'Data potongan / sumbangan staff berhasil diperbarui.');
    }

    public function destroy(PotonganPegawai $potonganPegawai): RedirectResponse
    {
        $pegawaiId = (int) $potonganPegawai->pegawai_id;
        $potonganPegawai->delete();
        $this->payrollService->recalculateOpenPeriodsForPegawai($pegawaiId);

        return redirect()->route('potongan-pegawai.index')
            ->with('success', 'Data potongan / sumbangan staff berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'pegawai_id' => ['required', 'exists:pegawais,id'],
            'kategori' => ['required', Rule::in(array_keys(PotonganPegawai::KATEGORI_OPTIONS))],
            'nama_potongan' => ['required', 'string', 'max:150'],
            'nominal' => ['required', 'integer', 'min:1000', 'max:500000000'],
            'bersifat_rutin' => ['nullable', 'boolean'],
            'periode_kode' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'is_active' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'pegawai_id.required' => 'Pegawai wajib dipilih.',
            'kategori.required' => 'Kategori potongan wajib dipilih.',
            'nama_potongan.required' => 'Nama potongan / sumbangan wajib diisi.',
            'nominal.required' => 'Nominal potongan wajib diisi.',
            'nominal.min' => 'Nominal potongan minimal Rp 1.000.',
            'periode_kode.regex' => 'Format periode harus YYYY-MM (contoh: 2026-12).',
        ]);
    }
}
