<?php

namespace App\Http\Controllers;

use App\Http\Requests\PresensiMesinExportRequest;
use App\Http\Requests\PresensiMesinImportRequest;
use App\Models\ActivityLog;
use App\Models\PresensiMesin;
use App\Services\PresensiMesinImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PresensiMesinController extends Controller
{
    public function index()
    {
        $totalRecords = PresensiMesin::count();
        $dateRange = [
            'start' => PresensiMesin::min('tanggal_absensi'),
            'end' => PresensiMesin::max('tanggal_absensi'),
        ];

        return view('layouts.pages.presensi-mesin.index', compact('totalRecords', 'dateRange'));
    }

    public function import(
        PresensiMesinImportRequest $request,
        PresensiMesinImportService $importService,
    ): RedirectResponse {
        $validated = $request->validated();
        $result = $importService->import($request->file('file'));

        ActivityLog::record(
            Auth::user(),
            'system',
            'Mengimpor Log Presensi Finger',
            "Memeriksa {$result['total']} log, menyimpan {$result['imported']} log baru, dan melewati {$result['duplicates']} duplikat.",
            'success',
        );

        $returnTo = $validated['return_to'] ?? 'presensi-mesin.index';
        $routeParams = ($returnTo === 'input-presensi.index' && ! empty($result['latest_date']))
            ? ['tanggal' => $result['latest_date']]
            : [];
        $matchedInfo = isset($result['matched']) ? " ({$result['matched']} cocok ke data pegawai)" : '';

        return redirect()
            ->route($returnTo, $routeParams)
            ->with('success', "Impor selesai: {$result['imported']} log baru disimpan, {$result['duplicates']} duplikat dilewati{$matchedInfo}.");
    }

    public function export(PresensiMesinExportRequest $request): StreamedResponse
    {
        $startDate = $request->validated('tanggal_mulai');
        $endDate = $request->validated('tanggal_selesai');
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Log Presensi Finger');

        $headers = ['Cloud ID', 'ID', 'Nama', 'Tanggal Absensi', 'Jam Absensi', 'Verifikasi', 'Tipe Absensi', 'Jabatan', 'Kantor'];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:I1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:I1');

        $row = 2;
        PresensiMesin::query()
            ->whereBetween('tanggal_absensi', [$startDate, $endDate])
            ->orderBy('tanggal_absensi')
            ->orderBy('jam_absensi')
            ->orderBy('finger_id')
            ->chunk(1000, function ($records) use ($sheet, &$row): void {
                foreach ($records as $record) {
                    $values = [
                        $record->cloud_id,
                        $record->finger_id,
                        $record->nama_pegawai,
                        (string) $record->tanggal_absensi,
                        $record->jam_absensi,
                        $record->verifikasi,
                        $record->tipe_absensi,
                        $record->jabatan,
                        $record->kantor,
                    ];

                    foreach ($values as $index => $value) {
                        $column = \chr(\ord('A') + $index);
                        $sheet->setCellValueExplicit(
                            $column.$row,
                            (string) ($value ?? ''),
                            DataType::TYPE_STRING,
                        );
                    }

                    $row++;
                }
            });

        $writer = new Xlsx($spreadsheet);
        $filename = "log-presensi-finger-{$startDate}-{$endDate}.xlsx";

        return response()->streamDownload(
            static function () use ($writer, $spreadsheet): void {
                $writer->save('php://output');
                $spreadsheet->disconnectWorksheets();
            },
            $filename,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function destroy(\Illuminate\Http\Request $request): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Super Admin yang dapat menghapus log presensi mesin.');

        if ($request->boolean('delete_all')) {
            $deleted = PresensiMesin::query()->delete();
            $desc = "Menghapus seluruh log presensi finger ({$deleted} baris).";
        } else {
            $validated = $request->validate([
                'tanggal_mulai' => ['required', 'date'],
                'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            ]);
            $deleted = PresensiMesin::query()
                ->whereBetween('tanggal_absensi', [$validated['tanggal_mulai'], $validated['tanggal_selesai']])
                ->delete();
            $desc = "Menghapus {$deleted} log presensi finger periode {$validated['tanggal_mulai']} s/d {$validated['tanggal_selesai']}.";
        }

        ActivityLog::record(
            Auth::user(),
            'security',
            'Menghapus Log Presensi Finger (Super Admin)',
            $desc,
            'warning',
        );

        return redirect()
            ->route('presensi-mesin.index')
            ->with('success', $desc);
    }
}
