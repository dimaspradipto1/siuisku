<?php

namespace App\Http\Controllers;

use App\DataTables\MonitoringSisaCutiDataTable;
use App\Http\Requests\JatahCutiGenerateRequest;
use App\Http\Requests\JatahCutiImportRequest;
use App\Http\Requests\JatahCutiUpdateRequest;
use App\Models\ActivityLog;
use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\Pegawai;
use App\Models\PeriodeCuti;
use App\Models\UnitKerja;
use App\Services\JatahCutiAutoSyncService;
use App\Services\JatahCutiImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MonitoringSisaCutiController extends Controller
{
    public function index(
        MonitoringSisaCutiDataTable $dataTable,
        JatahCutiAutoSyncService $autoSyncService,
    ): JsonResponse|View {
        if (! request()->ajax()) {
            $autoSyncService->syncCurrentYear();
        }

        $unitKerjas = UnitKerja::query()
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);
        $periodeCutis = PeriodeCuti::query()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get(['id', 'kode', 'nama']);
        $jenisCutis = JenisCuti::query()
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'standar_cuti']);

        $requestedUnitId = request()->integer('unit_kerja_id');
        $requestedPeriodId = request()->integer('periode_cuti_id');
        $requestedTypeId = request()->integer('jenis_cuti_id');

        $selectedUnitId = $unitKerjas->contains('id', $requestedUnitId) ? $requestedUnitId : null;
        $selectedPeriodId = $periodeCutis->contains('id', $requestedPeriodId)
            ? $requestedPeriodId
            : $periodeCutis->first()?->id;
        $selectedTypeId = $jenisCutis->contains('id', $requestedTypeId)
            ? $requestedTypeId
            : ($jenisCutis->firstWhere('kode', 'THN')?->id ?? $jenisCutis->first()?->id);
        $annualTypeId = $jenisCutis->firstWhere('kode', 'THN')?->id;

        if (! request()->ajax() && $selectedPeriodId !== null) {
            $autoSyncService->syncForPeriod($selectedPeriodId);
        }

        return $dataTable->render('layouts.pages.monitoring-sisa-cuti.index', [
            'unitKerjas' => $unitKerjas,
            'periodeCutis' => $periodeCutis,
            'jenisCutis' => $jenisCutis,
            'selectedUnitId' => $selectedUnitId,
            'selectedPeriodId' => $selectedPeriodId,
            'selectedTypeId' => $selectedTypeId,
            'annualTypeId' => $annualTypeId,
        ]);
    }

    public function template(): BinaryFileResponse
    {
        return response()->download(
            resource_path('templates/template_import_cuti_pegawai.xlsx'),
            'template_import_cuti_pegawai.xlsx',
        );
    }

    public function import(
        JatahCutiImportRequest $request,
        JatahCutiImportService $importService,
    ): RedirectResponse {
        $validated = $request->validated();
        $result = $importService->import($request->file('file'), (int) $validated['jenis_cuti_id']);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Mengimpor Jatah Cuti Pegawai',
            "Memproses {$result['processed']} baris impor untuk jenis cuti ID {$validated['jenis_cuti_id']}.",
            'success',
        );

        return redirect()
            ->route('monitoring-sisa-cuti.index', $this->filterParameters([
                'unit_kerja_id' => $validated['unit_kerja_id'] ?? null,
                'periode_cuti_id' => $validated['periode_cuti_id'] ?? null,
                'jenis_cuti_id' => $validated['jenis_cuti_id'],
            ]))
            ->with('success', "Impor selesai: {$result['processed']} data jatah cuti disimpan atau diperbarui.");
    }

    public function generate(JatahCutiGenerateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $annualType = JenisCuti::query()->where('kode', 'THN')->first();

        if ($annualType === null || $annualType->standar_cuti <= 0) {
            throw ValidationException::withMessages([
                'periode_cuti_id' => 'Jenis cuti Tahunan dengan standar cuti harus tersedia sebelum membuat jatah.',
            ]);
        }

        $pegawaiQuery = Pegawai::query()
            ->where(function (Builder $query): void {
                $query->whereNull('status_aktif_id')
                    ->orWhereHas('statusAktif', function (Builder $statusQuery): void {
                        $statusQuery->where('status_keluar', false);
                    });
            })
            ->when($validated['unit_kerja_id'] ?? null, function (Builder $query, int $unitKerjaId): void {
                $query->where('unit_kerja_id', $unitKerjaId);
            });

        $created = 0;
        $considered = 0;
        $now = now()->toDateTimeString();

        DB::transaction(function () use ($pegawaiQuery, $validated, $annualType, $now, &$created, &$considered): void {
            $pegawaiQuery->select('id')->chunkById(500, function ($pegawais) use ($validated, $annualType, $now, &$created, &$considered): void {
                $rows = [];
                foreach ($pegawais as $pegawai) {
                    $rows[] = [
                        'pegawai_id' => $pegawai->id,
                        'periode_cuti_id' => $validated['periode_cuti_id'],
                        'jenis_cuti_id' => $annualType->id,
                        'jumlah_cuti' => $annualType->standar_cuti,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $considered += count($rows);
                $created += DB::table('jatah_cutis')->insertOrIgnore($rows);
            });
        });

        ActivityLog::record(
            Auth::user(),
            'system',
            'Membuat Jatah Cuti Tahunan',
            "Menambahkan {$created} jatah baru dari {$considered} pegawai yang memenuhi syarat; data yang sudah ada tidak diubah.",
            'success',
        );

        return redirect()
            ->route('monitoring-sisa-cuti.index', $this->filterParameters([
                'periode_cuti_id' => $validated['periode_cuti_id'],
                'unit_kerja_id' => $validated['unit_kerja_id'] ?? null,
                'jenis_cuti_id' => $annualType->id,
            ]))
            ->with('success', "Jatah cuti tahunan dibuat untuk {$created} pegawai. Data jatah yang sudah ada tidak diubah.");
    }

    public function update(JatahCutiUpdateRequest $request, JatahCuti $jatahCuti): RedirectResponse
    {
        $validated = $request->validated();
        $jatahCuti->update($validated);

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Jatah Cuti Pegawai',
            "Memperbarui jumlah jatah cuti untuk NUP {$jatahCuti->pegawai()->value('nip')}.",
            'info',
        );

        return redirect()
            ->route('monitoring-sisa-cuti.index', $this->filterParameters($request->query()))
            ->with('success', 'Jumlah jatah cuti berhasil diperbarui.');
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function filterParameters(array $parameters): array
    {
        return array_filter(
            $parameters,
            fn (mixed $value): bool => $value !== null && $value !== '',
        );
    }
}
