<?php

namespace App\Http\Controllers;

use App\Http\Requests\PegawaiRequest;
use App\Models\Agama;
use App\Models\Bank;
use App\Models\GolonganDarah;
use App\Models\HubunganKerja;
use App\Models\JabatanFungsional;
use App\Models\JabatanStruktural;
use App\Models\KabupatenKota;
use App\Models\Kecamatan;
use App\Models\KlasifikasiSdm;
use App\Models\Negara;
use App\Models\Pegawai;
use App\Models\Provinsi;
use App\Models\StatusAktif;
use App\Models\StatusPernikahan;
use App\Models\Suku;
use App\Models\UnitKerja;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PegawaiController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const FILE_FIELDS = [
        'foto' => 'foto_path',
        'file_sertifikasi_dosen' => 'file_sertifikasi_dosen',
        'file_ktp' => 'file_ktp',
        'file_kk' => 'file_kk',
        'file_rekening' => 'file_rekening',
        'file_karpeg' => 'file_karpeg',
        'file_npwp' => 'file_npwp',
        'file_bpjs' => 'file_bpjs',
        'file_bpjs_ketenagakerjaan' => 'file_bpjs_ketenagakerjaan',
        'file_bpjs_pensiun' => 'file_bpjs_pensiun',
        'file_tanda_tangan' => 'file_tanda_tangan',
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'unit_kerja_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'homebase_unit_id' => ['nullable', 'integer', 'exists:unit_kerjas,id'],
            'hubungan_kerja_id' => ['nullable', 'integer', 'exists:hubungan_kerjas,id'],
            'status_aktif_id' => ['nullable', 'integer', 'exists:status_aktifs,id'],
            'klasifikasi_sdm_id' => ['nullable', 'integer', 'exists:klasifikasi_sdms,id'],
        ]);

        $pegawaiQuery = Pegawai::query()
            ->with([
                'unitKerja:id,nama',
                'statusAktif:id,kode,nama',
                'currentHomebase.homebaseUnit:id,nama',
            ])
            ->when(filled($filters['search'] ?? null), function (Builder $query) use ($filters): void {
                $search = $filters['search'];

                $query->where(function (Builder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('nip', 'like', "%{$search}%")
                        ->orWhere('nidn', 'like', "%{$search}%")
                        ->orWhere('nuptk', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%");
                });
            })
            ->when(filled($filters['unit_kerja_id'] ?? null), fn (Builder $query) => $query
                ->where('unit_kerja_id', $filters['unit_kerja_id']))
            ->when(filled($filters['homebase_unit_id'] ?? null), fn (Builder $query) => $query
                ->whereHas('currentHomebase', fn (Builder $homebaseQuery) => $homebaseQuery
                    ->where('homebase_unit_id', $filters['homebase_unit_id'])))
            ->when(filled($filters['hubungan_kerja_id'] ?? null), fn (Builder $query) => $query
                ->where('hubungan_kerja_id', $filters['hubungan_kerja_id']))
            ->when(filled($filters['status_aktif_id'] ?? null), fn (Builder $query) => $query
                ->where('status_aktif_id', $filters['status_aktif_id']))
            ->when(filled($filters['klasifikasi_sdm_id'] ?? null), fn (Builder $query) => $query
                ->where('klasifikasi_sdm_id', $filters['klasifikasi_sdm_id']))
            ->orderBy('nama')
            ->orderBy('id');

        return view('layouts.pages.pegawai.index', [
            'pegawais' => $pegawaiQuery->paginate(10)->withQueryString(),
            'unitKerjaOptions' => $this->unitKerjaOptions(),
            'homebaseOptions' => $this->unitKerjaOptions(),
            'hubunganKerjaOptions' => HubunganKerja::query()->orderBy('nama')->pluck('nama', 'id'),
            'statusAktifOptions' => StatusAktif::query()->orderBy('nama')->pluck('nama', 'id'),
            'klasifikasiSdmOptions' => KlasifikasiSdm::query()->orderBy('nama')->pluck('nama', 'id'),
            'filters' => $filters,
            'canCreate' => $request->user()->hasPermission('pegawai.create'),
            'canUpdate' => $request->user()->hasPermission('pegawai.update'),
            'canDelete' => $request->user()->hasPermission('pegawai.delete'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('layouts.pages.pegawai.form', $this->formData($request, new Pegawai));
    }

    public function store(PegawaiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedFiles = $this->storeUploadedFiles($request);

        try {
            $pegawai = DB::transaction(function () use ($validated, $uploadedFiles): Pegawai {
                return Pegawai::create($this->attributesForSaving($validated, $uploadedFiles['attributes']));
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($uploadedFiles['newPaths']);

            throw $exception;
        }

        return redirect()
            ->route('pegawai.show', $pegawai)
            ->with('success', 'Data pegawai berhasil ditambahkan.');
    }

    public function show(Pegawai $pegawai): View
    {
        $pegawai->load([
            'agama',
            'statusPernikahan',
            'unitKerja',
            'statusAktif',
            'hubunganKerja',
            'klasifikasiSdm',
            'jabatanFungsional',
            'jabatanStruktural',
            'atasanPegawai',
            'currentHomebase.homebaseUnit',
            'alamatProvinsi',
            'alamatKabupatenKota',
            'alamatKecamatan',
            'negara',
            'ktpProvinsi',
            'ktpKabupatenKota',
            'ktpKecamatan',
            'suku',
            'bank',
            'golonganDarah',
        ]);

        return view('layouts.pages.pegawai.show', [
            'pegawai' => $pegawai,
            'canCreate' => request()->user()->hasPermission('pegawai.create'),
            'canUpdate' => request()->user()->hasPermission('pegawai.update'),
            'canDelete' => request()->user()->hasPermission('pegawai.delete'),
        ]);
    }

    public function edit(Request $request, Pegawai $pegawai): View
    {
        return view('layouts.pages.pegawai.form', $this->formData($request, $pegawai));
    }

    public function update(PegawaiRequest $request, Pegawai $pegawai): RedirectResponse
    {
        $validated = $request->validated();
        $uploadedFiles = $this->storeUploadedFiles($request, $pegawai);

        try {
            DB::transaction(function () use ($validated, $uploadedFiles, $pegawai): void {
                $pegawai->update($this->attributesForSaving($validated, $uploadedFiles['attributes']));
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($uploadedFiles['newPaths']);

            throw $exception;
        }

        $this->deleteStoredFiles($uploadedFiles['previousPaths']);

        return redirect()
            ->route('pegawai.show', $pegawai)
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        if ($pegawai->hasDependentRecords()) {
            return redirect()
                ->route('pegawai.index')
                ->with('error', 'Pegawai tidak dapat dihapus karena masih memiliki riwayat, dokumen, cuti, atau data kehadiran.');
        }

        $filePaths = $this->filePaths($pegawai);
        $pegawai->delete();
        $this->deleteStoredFiles($filePaths);

        return redirect()
            ->route('pegawai.index')
            ->with('success', 'Data pegawai berhasil dihapus.');
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pegawai_ids' => ['required', 'array', 'min:1', 'max:100'],
            'pegawai_ids.*' => ['required', 'integer', 'distinct', 'exists:pegawais,id'],
        ], [
            'pegawai_ids.required' => 'Pilih minimal satu data pegawai untuk dihapus.',
            'pegawai_ids.min' => 'Pilih minimal satu data pegawai untuk dihapus.',
            'pegawai_ids.max' => 'Maksimal 100 data pegawai dapat dihapus sekaligus.',
            'pegawai_ids.*.exists' => 'Salah satu data pegawai yang dipilih tidak ditemukan.',
        ]);

        $pegawaiIds = array_map('intval', $validated['pegawai_ids']);

        $result = DB::transaction(function () use ($pegawaiIds): ?array {
            $pegawais = Pegawai::query()
                ->whereKey($pegawaiIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($pegawais->count() !== count($pegawaiIds)) {
                throw ValidationException::withMessages([
                    'pegawai_ids' => 'Data pegawai yang dipilih tidak lagi tersedia.',
                ]);
            }

            foreach ($pegawais as $pegawai) {
                if ($pegawai->hasDependentRecords()) {
                    return null;
                }
            }

            $filePaths = [];
            foreach ($pegawais as $pegawai) {
                $filePaths = array_merge($filePaths, $this->filePaths($pegawai));
                $pegawai->delete();
            }

            return [
                'count' => $pegawais->count(),
                'filePaths' => $filePaths,
            ];
        });

        if ($result === null) {
            return redirect()
                ->route('pegawai.index')
                ->with('error', 'Tidak ada data yang dihapus. Salah satu pegawai masih memiliki data terkait.');
        }

        $this->deleteStoredFiles($result['filePaths']);

        return redirect()
            ->route('pegawai.index')
            ->with('success', "{$result['count']} data pegawai yang dipilih berhasil dihapus.");
    }

    public function downloadFile(Pegawai $pegawai, string $file): StreamedResponse
    {
        abort_unless(isset(self::FILE_FIELDS[$file]) && $file !== 'foto', 404);

        $filePath = $pegawai->getAttribute(self::FILE_FIELDS[$file]);
        abort_unless(is_string($filePath) && Storage::disk('local')->exists($filePath), 404);

        return Storage::disk('local')->download($filePath);
    }

    public function photo(Pegawai $pegawai): BinaryFileResponse
    {
        $filePath = $pegawai->foto_path;
        abort_unless(is_string($filePath) && Storage::disk('local')->exists($filePath), 404);

        return response()->file(Storage::disk('local')->path($filePath), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function kabupatenKotaOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provinsi_id' => ['required', 'integer', 'exists:provinsis,id'],
        ]);

        return response()->json(
            KabupatenKota::query()
                ->where('provinsi_id', $validated['provinsi_id'])
                ->orderBy('nama')
                ->get(['id', 'nama']),
        );
    }

    public function kecamatanOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kabupaten_kota_id' => ['required', 'integer', 'exists:kabupaten_kotas,id'],
        ]);

        return response()->json(
            Kecamatan::query()
                ->where('kabupaten_kota_id', $validated['kabupaten_kota_id'])
                ->orderBy('nama')
                ->get(['id', 'nama']),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request, Pegawai $pegawai): array
    {
        if ($pegawai->exists) {
            $pegawai->loadMissing('currentHomebase.homebaseUnit');
        }

        $alamatProvinsiId = $request->old('alamat_provinsi_id', $pegawai->alamat_provinsi_id);
        $alamatKotaId = $request->old('alamat_kabupaten_kota_id', $pegawai->alamat_kabupaten_kota_id);
        $ktpProvinsiId = $request->old('ktp_provinsi_id', $pegawai->ktp_provinsi_id);
        $ktpKotaId = $request->old('ktp_kabupaten_kota_id', $pegawai->ktp_kabupaten_kota_id);

        return [
            'pegawai' => $pegawai,
            'isEditing' => $pegawai->exists,
            'unitKerjaOptions' => $this->unitKerjaOptions(),
            'statusAktifOptions' => StatusAktif::query()->orderBy('nama')->pluck('nama', 'id'),
            'hubunganKerjaOptions' => HubunganKerja::query()->orderBy('nama')->pluck('nama', 'id'),
            'klasifikasiSdmOptions' => KlasifikasiSdm::query()->orderBy('nama')->pluck('nama', 'id'),
            'jabatanFungsionalOptions' => JabatanFungsional::query()->orderBy('nama')->pluck('nama', 'id'),
            'jabatanStrukturalOptions' => JabatanStruktural::query()->where('is_active', true)->orderBy('nama')->pluck('nama', 'id'),
            'atasanOptions' => Pegawai::query()
                ->when($pegawai->exists, fn (Builder $query) => $query->whereKeyNot($pegawai->id))
                ->orderBy('nama')
                ->get(['id', 'nip', 'nama']),
            'agamaOptions' => Agama::query()->orderBy('nama')->pluck('nama', 'id'),
            'statusPernikahanOptions' => StatusPernikahan::query()->orderBy('nama')->pluck('nama', 'id'),
            'provinsiOptions' => Provinsi::query()->orderBy('nama')->pluck('nama', 'id'),
            'alamatKotaOptions' => filled($alamatProvinsiId)
                ? KabupatenKota::query()->where('provinsi_id', $alamatProvinsiId)->orderBy('nama')->pluck('nama', 'id')
                : collect(),
            'alamatKecamatanOptions' => filled($alamatKotaId)
                ? Kecamatan::query()->where('kabupaten_kota_id', $alamatKotaId)->orderBy('nama')->pluck('nama', 'id')
                : collect(),
            'ktpKotaOptions' => filled($ktpProvinsiId)
                ? KabupatenKota::query()->where('provinsi_id', $ktpProvinsiId)->orderBy('nama')->pluck('nama', 'id')
                : collect(),
            'ktpKecamatanOptions' => filled($ktpKotaId)
                ? Kecamatan::query()->where('kabupaten_kota_id', $ktpKotaId)->orderBy('nama')->pluck('nama', 'id')
                : collect(),
            'negaraOptions' => Negara::query()->orderBy('nama')->pluck('nama', 'id'),
            'sukuOptions' => Suku::query()->orderBy('nama')->pluck('nama', 'id'),
            'bankOptions' => Bank::query()->orderBy('nama')->pluck('nama', 'id'),
            'golonganDarahOptions' => GolonganDarah::query()->orderBy('nama')->pluck('nama', 'id'),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function unitKerjaOptions(): array
    {
        $units = UnitKerja::query()
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get(['id', 'parent_id', 'nama']);
        $children = $units->groupBy(fn (UnitKerja $unit): int => (int) ($unit->parent_id ?? 0));
        $options = [];

        $appendChildren = function (int $parentId, int $depth) use (&$appendChildren, &$options, $children): void {
            foreach ($children->get($parentId, collect()) as $unit) {
                $options[$unit->id] = str_repeat('-- ', $depth).$unit->nama;
                $appendChildren((int) $unit->id, $depth + 1);
            }
        };

        $appendChildren(0, 0);

        return $options;
    }

    /**
     * @return array{attributes: array<string, string>, newPaths: array<int, string>, previousPaths: array<int, string>}
     */
    private function storeUploadedFiles(PegawaiRequest $request, ?Pegawai $pegawai = null): array
    {
        $attributes = [];
        $newPaths = [];
        $previousPaths = [];

        try {
            foreach (self::FILE_FIELDS as $field => $definition) {
                $uploadedFile = $request->file($field);
                if (! $uploadedFile instanceof UploadedFile) {
                    continue;
                }

                $path = $uploadedFile->store('pegawai', 'local');
                if (! is_string($path)) {
                    throw new RuntimeException("File {$field} gagal disimpan.");
                }

                $attributes[$definition] = $path;
                $newPaths[] = $path;

                $previousPath = $pegawai?->getAttribute($definition);
                if (is_string($previousPath)) {
                    $previousPaths[] = $previousPath;
                }
            }
        } catch (Throwable $exception) {
            $this->deleteStoredFiles($newPaths);

            throw $exception;
        }

        return [
            'attributes' => $attributes,
            'newPaths' => $newPaths,
            'previousPaths' => $previousPaths,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, string>  $fileAttributes
     * @return array<string, mixed>
     */
    private function attributesForSaving(array $validated, array $fileAttributes): array
    {
        $attributes = Arr::except($validated, array_keys(self::FILE_FIELDS));

        return array_merge($attributes, $fileAttributes);
    }

    /**
     * @return array<int, string>
     */
    private function filePaths(Pegawai $pegawai): array
    {
        $filePaths = [];

        foreach (self::FILE_FIELDS as $column) {
            $path = $pegawai->getAttribute($column);
            if (is_string($path)) {
                $filePaths[] = $path;
            }
        }

        return $filePaths;
    }

    /**
     * @param  array<int, string>  $filePaths
     */
    private function deleteStoredFiles(array $filePaths): void
    {
        foreach (array_unique($filePaths) as $filePath) {
            if (Storage::disk('local')->exists($filePath) && ! Storage::disk('local')->delete($filePath)) {
                throw new RuntimeException('File data pegawai gagal dihapus dari penyimpanan.');
            }
        }
    }
}
