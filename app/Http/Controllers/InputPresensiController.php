<?php

namespace App\Http\Controllers;

use App\DataTables\InputPresensiDataTable;
use App\Http\Requests\InputPresensiFilterRequest;
use App\Http\Requests\InputPresensiRequest;
use App\Models\ActivityLog;
use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use App\Models\PresensiHarian;
use App\Models\UnitKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InputPresensiController extends Controller
{
    public function index(InputPresensiFilterRequest $request, InputPresensiDataTable $dataTable)
    {
        $filters = $request->validated();
        $tanggal = $filters['tanggal'] ?? now()->toDateString();
        $unitKerjaId = $filters['unit_kerja_id'] ?? null;
        $statusId = $filters['status_id'] ?? null;
        $unitKerjas = UnitKerja::query()->orderBy('urutan')->orderBy('nama')->get(['id', 'kode', 'nama']);
        $jenisKehadirans = JenisKehadiran::query()->orderBy('nama')->get(['id', 'kode', 'nama', 'warna']);
        $defaultStatusId = $jenisKehadirans->firstWhere('kode', 'H')?->id
            ?? $jenisKehadirans->first()?->id;
        $pegawais = Pegawai::query()
            ->orderBy('nama')
            ->get(['id', 'nip', 'nama']);

        return $dataTable->render('layouts.pages.input-presensi.index', compact(
            'tanggal',
            'unitKerjaId',
            'statusId',
            'unitKerjas',
            'jenisKehadirans',
            'defaultStatusId',
            'pegawais',
        ));
    }

    public function store(InputPresensiRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pegawai = Pegawai::query()->with('jabatanFungsional')->findOrFail($validated['pegawai_id']);
        $presensi = PresensiHarian::create($this->attributes($validated, $pegawai));

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menambahkan Input Presensi',
            "Menambahkan presensi {$pegawai->nama} tanggal {$presensi->tanggal}.",
            'success',
        );

        return $this->redirectToList($validated, 'Input presensi berhasil ditambahkan.');
    }

    public function update(InputPresensiRequest $request, PresensiHarian $presensiHarian): RedirectResponse
    {
        $validated = $request->validated();
        $pegawai = Pegawai::query()->with('jabatanFungsional')->findOrFail($validated['pegawai_id']);
        $presensiHarian->update($this->attributes($validated, $pegawai));

        ActivityLog::record(
            Auth::user(),
            'system',
            'Memperbarui Input Presensi',
            "Memperbarui presensi {$pegawai->nama} tanggal {$presensiHarian->tanggal}.",
            'info',
        );

        return $this->redirectToList($validated, 'Input presensi berhasil diperbarui.');
    }

    public function destroy(PresensiHarian $presensiHarian): RedirectResponse
    {
        $namaPegawai = $presensiHarian->nama_pegawai ?? $presensiHarian->pegawai?->nama ?? 'pegawai';
        $tanggal = $presensiHarian->tanggal->format('Y-m-d');
        $presensiHarian->delete();

        ActivityLog::record(
            Auth::user(),
            'system',
            'Menghapus Input Presensi',
            "Menghapus presensi {$namaPegawai} tanggal {$tanggal}.",
            'warning',
        );

        return redirect()
            ->route('input-presensi.index', ['tanggal' => $tanggal])
            ->with('success', 'Input presensi berhasil dihapus.');
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Input Presensi');
        $sheet->fromArray([[
            'Cloud ID',
            'ID',
            'Nama',
            'Tanggal Absensi',
            'Jam Absensi',
            'Verifikasi',
            'Tipe Absensi',
            'Jabatan',
            'Kantor',
        ]], null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:I1');
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(
            static function () use ($writer, $spreadsheet): void {
                $writer->save('php://output');
                $spreadsheet->disconnectWorksheets();
            },
            'template-input-presensi.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, Pegawai $pegawai): array
    {
        return [
            'pegawai_id' => $pegawai->id,
            'nip' => $pegawai->nip,
            'nama_pegawai' => $pegawai->nama,
            'tanggal' => $validated['tanggal'],
            'jenis_kehadiran_id' => $validated['jenis_kehadiran_id'],
            'jam_datang' => $this->normalizeTime($validated['jam_datang'] ?? null),
            'jam_pulang' => $this->normalizeTime($validated['jam_pulang'] ?? null),
            'keterangan' => $validated['keterangan'] ?? null,
            'verifikasi' => $validated['verifikasi'] ?? null,
            'tipe_absensi' => $validated['tipe_absensi'] ?? null,
            'jabatan' => $validated['jabatan'] ?? $pegawai->jabatanFungsional?->nama,
            'kantor' => $validated['kantor'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function redirectToList(array $validated, string $message): RedirectResponse
    {
        $filters = array_filter([
            'tanggal' => $validated['tanggal'] ?? null,
            'unit_kerja_id' => $validated['unit_kerja_id'] ?? null,
        ], fn (mixed $value): bool => $value !== null && $value !== '');

        return redirect()
            ->route('input-presensi.index', $filters)
            ->with('success', $message);
    }

    private function normalizeTime(?string $time): ?string
    {
        return $time === null ? null : $time.':00';
    }
}
