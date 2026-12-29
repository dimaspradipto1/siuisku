<?php

namespace App\Http\Controllers;

use App\Models\RiwayatHomebase;
use App\Models\RiwayatHubunganKerja;
use App\Models\RiwayatJabatanFungsional;
use App\Models\RiwayatJabatanStruktural;
use App\Models\RiwayatKlasifikasiSdm;
use App\Models\RiwayatPangkat;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ValidasiFilePreviewController extends Controller
{
    /** @var array<string, array{model: class-string, column: string}> */
    private const TYPE_MAP = [
        'homebase' => ['model' => RiwayatHomebase::class, 'column' => 'file_sk'],
        'pangkat' => ['model' => RiwayatPangkat::class, 'column' => 'file_pangkat'],
        'klasifikasi-sdm' => ['model' => RiwayatKlasifikasiSdm::class, 'column' => 'file_jabatan'],
        'jabatan-fungsional' => ['model' => RiwayatJabatanFungsional::class, 'column' => 'file_jabatan'],
        'jabatan-struktural' => ['model' => RiwayatJabatanStruktural::class, 'column' => 'file_jabatan'],
        'hubungan-kerja' => ['model' => RiwayatHubunganKerja::class, 'column' => 'file_hubungan_kerja'],
    ];

    public function show(Request $request, string $type, int $id): BinaryFileResponse|Response
    {
        abort_unless(array_key_exists($type, self::TYPE_MAP), 404);

        $config = self::TYPE_MAP[$type];
        $modelClass = $config['model'];
        $column = $config['column'];

        $record = $modelClass::query()->findOrFail($id);
        $rawPath = trim((string) ($record->{$column} ?? ''));
        abort_if($rawPath === '', 404, 'File tidak tersedia.');

        $resolvedPath = $this->resolveExistingFilePath($rawPath);
        $fileName = basename($rawPath);

        if ($resolvedPath !== null) {
            if ($request->boolean('download')) {
                return response()->download($resolvedPath, $fileName);
            }

            return response()->file($resolvedPath);
        }

        $safeName = e($fileName);
        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Preview File — {$safeName}</title>
  <style>
    body { margin: 0; font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 24px; box-sizing: border-box; }
    .box { max-width: 480px; width: 100%; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 28px 24px; text-align: center; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05); }
    .tag { display: inline-block; font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #b45309; background: #fef3c7; border: 1px solid #fde68a; border-radius: 6px; padding: 3px 10px; margin-bottom: 12px; }
    h1 { font-size: 16px; margin: 0 0 8px; color: #0f172a; }
    p { font-size: 13px; color: #64748b; line-height: 1.55; margin: 0; }
    code { display: inline-block; margin-top: 12px; font-size: 12px; background: #f1f5f9; color: #334155; padding: 4px 10px; border-radius: 6px; word-break: break-all; }
  </style>
</head>
<body>
  <div class="box">
    <div class="tag">Berkas Fisik Belum Tersedia</div>
    <h1>File tidak ditemukan di storage server</h1>
    <p>Nama berkas tercatat pada database, namun file fisiknya belum diunggah ke server (kemungkinan berasal dari data awal / seed).</p>
    <code>{$safeName}</code>
  </div>
</body>
</html>
HTML;

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function resolveExistingFilePath(string $rawPath): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', $rawPath), '/');
        $candidates = array_unique(array_filter([
            $normalized,
            preg_replace('#^storage/#', '', $normalized),
            'sk/'.basename($normalized),
            'validasi/'.basename($normalized),
            'riwayat/'.basename($normalized),
        ]));

        foreach (['public', 'local'] as $disk) {
            foreach ($candidates as $path) {
                if (Storage::disk($disk)->exists($path)) {
                    return Storage::disk($disk)->path($path);
                }
            }
        }

        $publicDirect = public_path('storage/'.preg_replace('#^storage/#', '', $normalized));
        if (is_file($publicDirect)) {
            return $publicDirect;
        }

        return null;
    }
}
