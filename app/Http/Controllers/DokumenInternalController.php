<?php

namespace App\Http\Controllers;

use App\DataTables\DokumenInternalDataTable;
use App\Http\Requests\DokumenInternalRequest;
use App\Models\DokumenInternal;
use App\Models\Pegawai;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;
use ZipArchive;

class DokumenInternalController extends Controller
{
    public function index(DokumenInternalDataTable $dataTable): View|JsonResponse
    {
        $user = Auth::user();
        $canCreate = $user->hasPermission('pegawai.create');
        $canUpdate = $user->hasPermission('pegawai.update');
        $canDelete = $user->hasPermission('pegawai.delete');

        if (request()->ajax()) {
            $dataTable->setCanDelete($canDelete);

            return $dataTable->render('layouts.pages.dokumen-internal.index');
        }

        $selectedJenisDokumen = request('jenis_dokumen');
        $selectedMenuReferensi = request('menu_referensi');
        $selectedStatusDokumen = request('status_dokumen');

        $docsQuery = DokumenInternal::query()
            ->with(['user.pegawai.unitKerja:id,nama', 'penerimas:id,nip,nama'])
            ->when(filled($selectedJenisDokumen), fn ($q) => $q->where('jenis_dokumen', $selectedJenisDokumen))
            ->when(filled($selectedMenuReferensi), fn ($q) => $q->where('menu_referensi', $selectedMenuReferensi))
            ->when(filled($selectedStatusDokumen), fn ($q) => $q->where('status_dokumen', $selectedStatusDokumen))
            ->latest('tanggal_dokumen')
            ->latest('id');

        $scopedUnits = $user->scopedUnitKerjaIds();
        if (is_array($scopedUnits)) {
            $docsQuery->where(function ($q) use ($scopedUnits, $user): void {
                $q->where('user_id', $user->id)
                    ->orWhereHas('user.pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $scopedUnits))
                    ->orWhereHas('penerimas', fn ($pq) => $pq->whereIn('unit_kerja_id', $scopedUnits));
            });
        }

        $groupedUploaders = $docsQuery->get()
            ->groupBy(function (DokumenInternal $doc): string {
                $pegawai = $doc->user?->pegawai;
                if ($pegawai) {
                    return 'pegawai:'.$pegawai->id;
                }
                if ($doc->user_id) {
                    return 'user:'.$doc->user_id;
                }

                return 'unknown:0';
            })
            ->map(function ($docs) {
                /** @var \Illuminate\Support\Collection<int, DokumenInternal> $docs */
                $first = $docs->first();
                $pegawai = $first?->user?->pegawai;
                $uploaderName = $pegawai?->nama ?: ($first?->user?->name ?: 'Tidak Diketahui');
                $uploaderNip = $pegawai?->nip ?: '-';
                $uploaderUnit = $pegawai?->unitKerja?->nama ?: '-';

                return (object) [
                    'pegawai_id' => $pegawai?->id,
                    'user_id' => $first?->user_id,
                    'nama' => $uploaderName,
                    'nip' => $uploaderNip,
                    'unit' => $uploaderUnit,
                    'total' => $docs->count(),
                    'latest_date' => $docs->max('created_at') ?: $docs->max('tanggal_dokumen'),
                    'docs' => $docs->values(),
                ];
            })
            ->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('layouts.pages.dokumen-internal.index', [
            'groupedUploaders' => $groupedUploaders,
            'jenisDokumenOptions' => DokumenInternal::JENIS_DOKUMEN,
            'menuReferensiOptions' => DokumenInternal::MENU_REFERENSI,
            'statusDokumenOptions' => DokumenInternal::STATUS_DOKUMEN,
            'selectedJenisDokumen' => $selectedJenisDokumen,
            'selectedMenuReferensi' => $selectedMenuReferensi,
            'selectedStatusDokumen' => $selectedStatusDokumen,
            'canCreate' => $canCreate,
            'canUpdate' => $canUpdate,
            'canDelete' => $canDelete,
        ]);
    }

    public function create(): View
    {
        return view('layouts.pages.dokumen-internal.form', $this->formData(new DokumenInternal));
    }

    public function store(DokumenInternalRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedFile = $request->file('file');
        $filePath = $this->storeUploadedFile($uploadedFile);

        try {
            $dokumenInternal = DB::transaction(function () use ($validated, $uploadedFile, $filePath): DokumenInternal {
                $attributes = Arr::except($validated, ['file', 'penerima', 'kegiatan']);
                $attributes['user_id'] = Auth::id();

                if ($filePath !== null) {
                    $attributes['file_path'] = $filePath;
                    $attributes['file_name'] = $uploadedFile->getClientOriginalName();
                }

                $dokumenInternal = DokumenInternal::create($attributes);
                $this->syncRelations($dokumenInternal, $validated);

                return $dokumenInternal;
            });
        } catch (Throwable $exception) {
            if ($filePath !== null) {
                Storage::disk('local')->delete($filePath);
            }

            throw $exception;
        }

        return redirect()
            ->route('dokumen-internal.show', $dokumenInternal)
            ->with('success', 'Dokumen internal berhasil ditambahkan.');
    }

    public function show(DokumenInternal $dokumenInternal): View
    {
        $dokumenInternal->load(['user.pegawai', 'pejabatPenetap', 'validator', 'penerimas', 'kegiatans']);

        return view('layouts.pages.dokumen-internal.show', [
            'dokumenInternal' => $dokumenInternal,
            'canCreate' => Auth::user()->hasPermission('pegawai.create'),
            'canUpdate' => Auth::user()->hasPermission('pegawai.update'),
            'canDelete' => Auth::user()->hasPermission('pegawai.delete'),
        ]);
    }

    public function edit(DokumenInternal $dokumenInternal): View
    {
        $dokumenInternal->load(['penerimas', 'kegiatans']);

        return view(
            'layouts.pages.dokumen-internal.form',
            $this->formData($dokumenInternal),
        );
    }

    public function update(
        DokumenInternalRequest $request,
        DokumenInternal $dokumenInternal,
    ): RedirectResponse {
        $validated = $request->validated();
        $uploadedFile = $request->file('file');
        $filePath = $this->storeUploadedFile($uploadedFile);
        $previousFilePath = $dokumenInternal->file_path;

        try {
            DB::transaction(function () use ($validated, $dokumenInternal, $uploadedFile, $filePath): void {
                $attributes = Arr::except($validated, ['file', 'penerima', 'kegiatan']);

                if ($filePath !== null) {
                    $attributes['file_path'] = $filePath;
                    $attributes['file_name'] = $uploadedFile->getClientOriginalName();
                }

                $dokumenInternal->update($attributes);
                $this->syncRelations($dokumenInternal, $validated);
            });
        } catch (Throwable $exception) {
            if ($filePath !== null) {
                Storage::disk('local')->delete($filePath);
            }

            throw $exception;
        }

        if ($filePath !== null) {
            $this->deleteStoredFile($previousFilePath);
        }

        return redirect()
            ->route('dokumen-internal.show', $dokumenInternal)
            ->with('success', 'Dokumen internal berhasil diperbarui.');
    }

    public function destroy(DokumenInternal $dokumenInternal): RedirectResponse
    {
        $filePath = $dokumenInternal->file_path;
        $dokumenInternal->delete();
        $this->deleteStoredFile($filePath);

        return redirect()
            ->route('dokumen-internal.index')
            ->with('success', 'Dokumen internal berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'dokumen_ids' => ['required', 'array', 'min:1'],
            'dokumen_ids.*' => ['required', 'integer', 'distinct', 'exists:dokumen_internals,id'],
        ], [
            'dokumen_ids.required' => 'Pilih minimal satu dokumen untuk dihapus.',
            'dokumen_ids.min' => 'Pilih minimal satu dokumen untuk dihapus.',
        ]);

        $dokumenInternals = DokumenInternal::query()
            ->whereIn('id', $validated['dokumen_ids'])
            ->get(['id', 'file_path']);

        DB::transaction(function () use ($validated): void {
            DokumenInternal::query()->whereIn('id', $validated['dokumen_ids'])->delete();
        });

        foreach ($dokumenInternals as $dokumenInternal) {
            $this->deleteStoredFile($dokumenInternal->file_path);
        }

        return redirect()
            ->route('dokumen-internal.index')
            ->with('success', 'Dokumen internal yang dipilih berhasil dihapus.');
    }

    public function download(Request $request, DokumenInternal $dokumenInternal): StreamedResponse|BinaryFileResponse
    {
        abort_unless(
            $dokumenInternal->file_path !== null
                && Storage::disk('local')->exists($dokumenInternal->file_path),
            404,
        );

        if ($request->boolean('download')) {
            return Storage::disk('local')->download(
                $dokumenInternal->file_path,
                $dokumenInternal->file_name,
            );
        }

        return response()->file(Storage::disk('local')->path($dokumenInternal->file_path));
    }

    public function exportZip(Request $request): BinaryFileResponse|RedirectResponse
    {
        if (! class_exists(ZipArchive::class)) {
            return redirect()
                ->route('dokumen-internal.index')
                ->with('error', 'Ekstensi PHP ZipArchive tidak tersedia di server.');
        }

        $user = Auth::user();
        $selectedJenisDokumen = $request->query('jenis_dokumen');
        $selectedMenuReferensi = $request->query('menu_referensi');
        $selectedStatusDokumen = $request->query('status_dokumen');
        $filterPegawaiId = $request->integer('pegawai_id') ?: null;
        $filterUserId = $request->integer('user_id') ?: null;

        $docsQuery = DokumenInternal::query()
            ->with(['user.pegawai.unitKerja:id,nama', 'penerimas:id,nip,nama'])
            ->when(filled($selectedJenisDokumen), fn ($q) => $q->where('jenis_dokumen', $selectedJenisDokumen))
            ->when(filled($selectedMenuReferensi), fn ($q) => $q->where('menu_referensi', $selectedMenuReferensi))
            ->when(filled($selectedStatusDokumen), fn ($q) => $q->where('status_dokumen', $selectedStatusDokumen))
            ->latest('tanggal_dokumen')
            ->latest('id');

        if ($filterPegawaiId !== null) {
            $docsQuery->where(function ($q) use ($filterPegawaiId, $filterUserId): void {
                $q->whereHas('user.pegawai', fn ($pq) => $pq->where('pegawais.id', $filterPegawaiId));
                if ($filterUserId !== null) {
                    $q->orWhere('user_id', $filterUserId);
                }
            });
        } elseif ($filterUserId !== null) {
            $docsQuery->where('user_id', $filterUserId);
        }

        $scopedUnits = $user->scopedUnitKerjaIds();
        if (is_array($scopedUnits)) {
            $docsQuery->where(function ($q) use ($scopedUnits, $user): void {
                $q->where('user_id', $user->id)
                    ->orWhereHas('user.pegawai', fn ($pq) => $pq->whereIn('unit_kerja_id', $scopedUnits))
                    ->orWhereHas('penerimas', fn ($pq) => $pq->whereIn('unit_kerja_id', $scopedUnits));
            });
        }

        $docs = $docsQuery->get();
        if ($docs->isEmpty()) {
            return redirect()
                ->route('dokumen-internal.index')
                ->with('error', 'Tidak ada dokumen internal yang dapat diekspor.');
        }

        $tmpDir = storage_path('app/private/tmp');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $stamp = now('Asia/Jakarta')->format('Y-m-d_His');
        $singleName = null;
        if ($filterPegawaiId !== null || $filterUserId !== null) {
            $firstDoc = $docs->first();
            $singleName = $this->sanitizeArchiveSegment($firstDoc?->user?->pegawai?->nama ?: ($firstDoc?->user?->name ?: 'Pegawai'));
        }

        $downloadName = $singleName !== null
            ? "Dokumen_Internal_{$singleName}_{$stamp}.zip"
            : "Dokumen_Internal_Semua_Pegawai_{$stamp}.zip";

        $zipPath = $tmpDir.DIRECTORY_SEPARATOR.'export_'.uniqid('', true).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return redirect()
                ->route('dokumen-internal.index')
                ->with('error', 'Gagal membuat file arsip ZIP.');
        }

        $usedZipPaths = [];
        $addedFiles = 0;

        $sortedDocs = $docs->sortBy(function (DokumenInternal $doc): string {
            $nama = $doc->user?->pegawai?->nama ?: ($doc->user?->name ?: 'ZZZ');

            return mb_strtolower($nama).'|'.mb_strtolower((string) $doc->nama_dokumen);
        })->values();

        foreach ($sortedDocs as $doc) {
            $pegawai = $doc->user?->pegawai;
            $uploaderName = $pegawai?->nama ?: ($doc->user?->name ?: 'Tidak Diketahui');
            $uploaderNip = $pegawai?->nip ?: '-';

            $folderName = $this->sanitizeArchiveSegment($uploaderName);
            if ($uploaderNip !== '-' && $uploaderNip !== '') {
                $folderName = $this->sanitizeArchiveSegment($uploaderNip).'_'.$folderName;
            }

            if (is_string($doc->file_path) && Storage::disk('local')->exists($doc->file_path)) {
                $absFile = Storage::disk('local')->path($doc->file_path);
                $origName = $doc->file_name ?: basename($doc->file_path);
                $ext = pathinfo($origName, PATHINFO_EXTENSION);
                $baseOrig = pathinfo($origName, PATHINFO_FILENAME);
                $docPrefix = $this->sanitizeArchiveSegment((string) ($doc->nama_dokumen ?: 'DOKUMEN'));
                $cleanOrig = $this->sanitizeArchiveSegment($baseOrig);

                $candidateName = $docPrefix !== '' && stripos($cleanOrig, $docPrefix) === false
                    ? "{$docPrefix} - {$cleanOrig}"
                    : ($cleanOrig !== '' ? $cleanOrig : $docPrefix);
                $candidateName = mb_substr($candidateName, 0, 110);
                $fileNameInZip = $ext !== '' ? "{$candidateName}.{$ext}" : $candidateName;

                $entryPath = "{$folderName}/{$fileNameInZip}";
                $counter = 2;
                while (isset($usedZipPaths[mb_strtolower($entryPath)])) {
                    $fileNameInZip = $ext !== '' ? "{$candidateName}_{$counter}.{$ext}" : "{$candidateName}_{$counter}";
                    $entryPath = "{$folderName}/{$fileNameInZip}";
                    $counter++;
                }
                $usedZipPaths[mb_strtolower($entryPath)] = true;

                $zip->addFile($absFile, $entryPath);
                $addedFiles++;
            }
        }

        $zip->close();

        if ($addedFiles === 0) {
            @unlink($zipPath);

            return redirect()
                ->route('dokumen-internal.index')
                ->with('error', 'Tidak ada file dokumen fisik yang tersedia untuk diekspor.');
        }

        return response()->download($zipPath, $downloadName, [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }

    private function sanitizeArchiveSegment(string $value): string
    {
        $clean = preg_replace('/[\/\\\\:\*\?"<>\|]+/', '_', trim($value)) ?? '';
        $clean = preg_replace('/\s+/', ' ', $clean) ?? '';
        $clean = trim($clean, " ._\t\n\r\0\x0B");

        return $clean !== '' ? mb_substr($clean, 0, 80) : 'Dokumen';
    }

    /**
     * @return array{
     *     dokumenInternal: DokumenInternal,
     *     pegawaiOptions: Collection<int, Pegawai>,
     *     jenisDokumenOptions: array<int, string>,
     *     menuReferensiOptions: array<int, string>,
     *     statusDokumenOptions: array<int, string>,
     *     tingkatOptions: array<int, string>,
     *     isEditing: bool
     * }
     */
    private function formData(DokumenInternal $dokumenInternal): array
    {
        return [
            'dokumenInternal' => $dokumenInternal,
            'pegawaiOptions' => Pegawai::query()->orderBy('nama')->get(['id', 'nip', 'nama']),
            'jenisDokumenOptions' => DokumenInternal::JENIS_DOKUMEN,
            'menuReferensiOptions' => DokumenInternal::MENU_REFERENSI,
            'statusDokumenOptions' => DokumenInternal::STATUS_DOKUMEN,
            'tingkatOptions' => DokumenInternal::TINGKAT,
            'isEditing' => $dokumenInternal->exists,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncRelations(DokumenInternal $dokumenInternal, array $validated): void
    {
        $penerimas = collect($validated['penerima'])
            ->mapWithKeys(fn (array $penerima): array => [
                $penerima['pegawai_id'] => [
                    'peran' => $penerima['peran'] ?? null,
                    'kum' => $penerima['kum'] ?? 0,
                ],
            ])
            ->all();

        $dokumenInternal->penerimas()->sync($penerimas);
        $dokumenInternal->kegiatans()->delete();
        $dokumenInternal->kegiatans()->createMany($validated['kegiatan'] ?? []);
    }

    private function storeUploadedFile(?UploadedFile $uploadedFile): ?string
    {
        if ($uploadedFile === null) {
            return null;
        }

        $filePath = $uploadedFile->store('dokumen-internal', 'local');

        if ($filePath === false) {
            throw new RuntimeException('File dokumen internal gagal disimpan.');
        }

        return $filePath;
    }

    private function deleteStoredFile(?string $filePath): void
    {
        if ($filePath === null || ! Storage::disk('local')->exists($filePath)) {
            return;
        }

        if (! Storage::disk('local')->delete($filePath)) {
            throw new RuntimeException('File dokumen internal gagal dihapus.');
        }
    }
}
