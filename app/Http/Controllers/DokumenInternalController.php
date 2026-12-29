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
