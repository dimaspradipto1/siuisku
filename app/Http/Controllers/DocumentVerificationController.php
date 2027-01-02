<?php

namespace App\Http\Controllers;

use App\Models\PayrollItem;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class DocumentVerificationController extends Controller
{
    public function show(string $type, string $token): Response
    {
        $token = trim($token);
        if ($token === '' || strlen($token) < 16) {
            return response()->view('layouts.pages.verifikasi.dokumen', [
                'valid' => false,
                'type' => $type,
                'code' => strtoupper(substr($token, 0, 10)),
            ], 404);
        }

        return match ($type) {
            'cuti' => $this->verifyCuti($token),
            'izin' => $this->verifyIzin($token),
            'slip' => $this->verifySlip($token),
            default => response()->view('layouts.pages.verifikasi.dokumen', [
                'valid' => false,
                'type' => $type,
                'code' => strtoupper(substr($token, 0, 10)),
            ], 404),
        };
    }

    private function verifyCuti(string $token): Response
    {
        if (! Schema::hasColumn('pengajuan_cutis', 'verification_token')) {
            return $this->notFoundResponse('cuti', $token);
        }

        $cuti = PengajuanCuti::query()
            ->with(['pegawai.unitKerja', 'pegawai.jabatanStruktural', 'jenisCuti', 'ttdAtasanUser', 'ttdSdmUser', 'ttdWr2User', 'approvalLogs.approver'])
            ->where('verification_token', $token)
            ->first();

        if (! $cuti) {
            return $this->notFoundResponse('cuti', $token);
        }

        $mulai = $cuti->tanggal_mulai?->locale('id')->translatedFormat('d F Y') ?: '-';
        $selesai = $cuti->tanggal_selesai?->locale('id')->translatedFormat('d F Y') ?: '-';
        $rentang = $mulai === $selesai ? $mulai : "{$mulai} s/d {$selesai}";

        $signers = [
            [
                'peran' => 'Pemohon',
                'nama' => $cuti->pegawai?->nama ?: '-',
                'status' => filled($cuti->ttd_pemohon) ? 'Ditandatangani Digital' : 'Diajukan',
                'waktu' => ($cuti->ttd_pemohon_at ?? $cuti->created_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB',
                'done' => true,
            ],
            [
                'peran' => $cuti->atasan_jabatan_label ?: 'Atasan Langsung (Tahap 1)',
                'nama' => $cuti->ttdAtasanUser?->name ?: ($cuti->approvalLogs->firstWhere('step_order', 1)?->approver?->name ?: 'Menunggu Persetujuan'),
                'status' => filled($cuti->ttd_atasan) || $cuti->approvalLogs->firstWhere('step_order', 1) ? 'Disetujui & Ditandatangani' : 'Menunggu',
                'waktu' => ($cuti->ttd_atasan_at ?? $cuti->approvalLogs->firstWhere('step_order', 1)?->acted_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i'),
                'done' => filled($cuti->ttd_atasan) || (bool) $cuti->approvalLogs->firstWhere('step_order', 1),
            ],
            [
                'peran' => 'Kabid SDM / HRD (Mengetahui)',
                'nama' => $cuti->ttdSdmUser?->name ?: ($cuti->approvalLogs->firstWhere('step_order', 2)?->approver?->name ?: 'Menunggu Verifikasi'),
                'status' => filled($cuti->ttd_sdm) || $cuti->approvalLogs->firstWhere('step_order', 2) ? 'Diverifikasi & Diparaf' : 'Menunggu',
                'waktu' => ($cuti->ttd_sdm_at ?? $cuti->approvalLogs->firstWhere('step_order', 2)?->acted_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i'),
                'done' => filled($cuti->ttd_sdm) || (bool) $cuti->approvalLogs->firstWhere('step_order', 2),
            ],
            [
                'peran' => $cuti->wr2_jabatan_label ?: 'Wakil Rektor II (Tahap 3)',
                'nama' => $cuti->ttdWr2User?->name ?: ($cuti->approvalLogs->firstWhere('step_order', 3)?->approver?->name ?: 'Menunggu Persetujuan'),
                'status' => filled($cuti->ttd_wr2) || $cuti->status === PengajuanCuti::STATUS_DISETUJUI ? 'Disetujui Final' : 'Menunggu',
                'waktu' => ($cuti->ttd_wr2_at ?? $cuti->approvalLogs->firstWhere('step_order', 3)?->acted_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i'),
                'done' => filled($cuti->ttd_wr2) || $cuti->status === PengajuanCuti::STATUS_DISETUJUI,
            ],
        ];

        return response()->view('layouts.pages.verifikasi.dokumen', [
            'valid' => true,
            'type' => 'cuti',
            'docTitle' => 'Formulir Pengajuan Cuti Pegawai',
            'code' => 'CUTI-'.strtoupper(substr($token, 0, 10)),
            'statusLabel' => $cuti->statusLabel(),
            'statusApproved' => $cuti->status === PengajuanCuti::STATUS_DISETUJUI,
            'statusRejected' => in_array($cuti->status, [PengajuanCuti::STATUS_DITOLAK, PengajuanCuti::STATUS_DIBATALKAN], true),
            'metadata' => [
                'Nama Pegawai' => $cuti->pegawai?->nama ?: '-',
                'NUP / NUPTK' => $cuti->pegawai?->nuptk ?: ($cuti->pegawai?->nip ?: '-'),
                'Unit Kerja' => $cuti->pegawai?->unitKerja?->nama ?: '-',
                'Jenis Cuti' => $cuti->jenisCuti?->nama ?: 'Cuti',
                'Tanggal Pelaksanaan' => $rentang,
                'Durasi' => ((int) $cuti->lama_cuti).' Hari Kerja',
            ],
            'signers' => $signers,
            'privacyNote' => null,
            'verifiedAt' => now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB',
        ]);
    }

    private function verifyIzin(string $token): Response
    {
        if (! Schema::hasColumn('pengajuan_izins', 'verification_token')) {
            return $this->notFoundResponse('izin', $token);
        }

        $izin = PengajuanIzin::query()
            ->with(['pegawai.unitKerja', 'pegawai.jabatanStruktural', 'jenisIzin', 'ttdAtasanUser', 'ttdSdmUser', 'ttdWr2User', 'approvalLogs.approver'])
            ->where('verification_token', $token)
            ->first();

        if (! $izin) {
            return $this->notFoundResponse('izin', $token);
        }

        $mulai = $izin->tanggal_mulai?->locale('id')->translatedFormat('d F Y') ?: '-';
        $selesai = $izin->tanggal_selesai?->locale('id')->translatedFormat('d F Y') ?: '-';
        $rentang = $mulai === $selesai ? $mulai : "{$mulai} s/d {$selesai}";

        $signers = [
            [
                'peran' => 'Pemohon',
                'nama' => $izin->pegawai?->nama ?: '-',
                'status' => filled($izin->ttd_pemohon) ? 'Ditandatangani Digital' : 'Diajukan',
                'waktu' => ($izin->ttd_pemohon_at ?? $izin->created_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i').' WIB',
                'done' => true,
            ],
            [
                'peran' => $izin->atasan_jabatan_label ?: 'Atasan Langsung (Tahap 1)',
                'nama' => $izin->ttdAtasanUser?->name ?: ($izin->approvalLogs->firstWhere('step_order', 1)?->approver?->name ?: 'Menunggu Persetujuan'),
                'status' => filled($izin->ttd_atasan) || $izin->approvalLogs->firstWhere('step_order', 1) ? 'Disetujui & Ditandatangani' : 'Menunggu',
                'waktu' => ($izin->ttd_atasan_at ?? $izin->approvalLogs->firstWhere('step_order', 1)?->acted_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i'),
                'done' => filled($izin->ttd_atasan) || (bool) $izin->approvalLogs->firstWhere('step_order', 1),
            ],
            [
                'peran' => 'Kabid SDM / HRD (Mengetahui)',
                'nama' => $izin->ttdSdmUser?->name ?: ($izin->approvalLogs->firstWhere('step_order', 2)?->approver?->name ?: 'Menunggu Verifikasi'),
                'status' => filled($izin->ttd_sdm) || $izin->approvalLogs->firstWhere('step_order', 2) ? 'Diverifikasi & Diparaf' : 'Menunggu',
                'waktu' => ($izin->ttd_sdm_at ?? $izin->approvalLogs->firstWhere('step_order', 2)?->acted_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i'),
                'done' => filled($izin->ttd_sdm) || (bool) $izin->approvalLogs->firstWhere('step_order', 2),
            ],
            [
                'peran' => $izin->wr2_jabatan_label ?: 'Wakil Rektor II (Tahap 3)',
                'nama' => $izin->ttdWr2User?->name ?: ($izin->approvalLogs->firstWhere('step_order', 3)?->approver?->name ?: 'Menunggu Persetujuan'),
                'status' => filled($izin->ttd_wr2) || $izin->status === PengajuanIzin::STATUS_DISETUJUI ? 'Disetujui Final' : 'Menunggu',
                'waktu' => ($izin->ttd_wr2_at ?? $izin->approvalLogs->firstWhere('step_order', 3)?->acted_at)?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i'),
                'done' => filled($izin->ttd_wr2) || $izin->status === PengajuanIzin::STATUS_DISETUJUI,
            ],
        ];

        return response()->view('layouts.pages.verifikasi.dokumen', [
            'valid' => true,
            'type' => 'izin',
            'docTitle' => 'Formulir Pengajuan Izin Meninggalkan Pekerjaan',
            'code' => 'IZIN-'.strtoupper(substr($token, 0, 10)),
            'statusLabel' => $izin->statusLabel(),
            'statusApproved' => $izin->status === PengajuanIzin::STATUS_DISETUJUI,
            'statusRejected' => in_array($izin->status, [PengajuanIzin::STATUS_DITOLAK, PengajuanIzin::STATUS_DIBATALKAN], true),
            'metadata' => [
                'Nama Pegawai' => $izin->pegawai?->nama ?: '-',
                'NUP / NUPTK' => $izin->pegawai?->nuptk ?: ($izin->pegawai?->nip ?: '-'),
                'Unit Kerja' => $izin->pegawai?->unitKerja?->nama ?: '-',
                'Jenis Izin' => $izin->jenisIzin?->nama ?: 'Izin',
                'Tanggal Pelaksanaan' => $rentang,
                'Durasi' => ((int) $izin->lama_izin).' Hari',
            ],
            'signers' => $signers,
            'privacyNote' => null,
            'verifiedAt' => now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB',
        ]);
    }

    private function verifySlip(string $token): Response
    {
        if (! Schema::hasColumn('payroll_items', 'verification_token')) {
            return $this->notFoundResponse('slip', $token);
        }

        $item = PayrollItem::query()
            ->with('periode')
            ->where('verification_token', $token)
            ->first();

        if (! $item) {
            return $this->notFoundResponse('slip', $token);
        }

        $bulanNama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $periode = $item->periode;
        $periodeLabel = $periode
            ? (($bulanNama[(int) $periode->bulan] ?? $periode->bulan).' '.$periode->tahun)
            : '-';
        $isFinal = in_array(strtolower((string) $periode?->status), ['final', 'dibayar', 'locked', 'selesai'], true);

        return response()->view('layouts.pages.verifikasi.dokumen', [
            'valid' => true,
            'type' => 'slip',
            'docTitle' => 'Slip Gaji Resmi Pegawai',
            'code' => 'SLIP-'.strtoupper(substr($token, 0, 10)),
            'statusLabel' => $isFinal ? 'Dokumen Resmi Terverifikasi' : 'Draft / Dalam Proses Payroll',
            'statusApproved' => $isFinal,
            'statusRejected' => false,
            'metadata' => [
                'Nama Pegawai' => $item->nama_pegawai ?: '-',
                'NUP / NIP' => $item->nip ?: '-',
                'Unit Kerja' => $item->unit_kerja_nama ?: '-',
                'Jabatan' => $item->jabatan_nama ?: '-',
                'Periode Penggajian' => $periodeLabel,
                'Penerbit' => 'Yayasan Pendidikan Ibnu Sina Batam',
            ],
            'signers' => [],
            'privacyNote' => 'Demi menjaga kerahasiaan data penghasilan pegawai, nominal rincian gaji tidak ditampilkan pada halaman verifikasi publik ini. Halaman ini hanya mengonfirmasi keaslian penerbitan slip gaji oleh sistem resmi SIUISKU.',
            'verifiedAt' => now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i').' WIB',
        ]);
    }

    private function notFoundResponse(string $type, string $token): Response
    {
        return response()->view('layouts.pages.verifikasi.dokumen', [
            'valid' => false,
            'type' => $type,
            'code' => strtoupper(substr($token, 0, 10)),
        ], 404);
    }
}
