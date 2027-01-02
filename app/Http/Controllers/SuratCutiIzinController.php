<?php

namespace App\Http\Controllers;

use App\Models\OtkPenempatan;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SuratCutiIzinController extends Controller
{
    public function showCuti(Request $request, PengajuanCuti $pengajuanCuti): View
    {
        $pengajuanCuti->load([
            'pegawai.unitKerja',
            'pegawai.jabatanStruktural',
            'pegawai.user',
            'jenisCuti',
            'penggantiPegawai.jabatanStruktural',
            'penggantiPegawai.user',
            'atasanUser',
            'wr2User',
            'ttdAtasanUser',
            'ttdSdmUser',
            'ttdWr2User',
            'approvalLogs.approver',
        ]);

        $this->authorizeView($request, $pengajuanCuti->pegawai);

        return view('layouts.pages.surat.cuti-izin-a4', $this->buildViewData($request, 'cuti', $pengajuanCuti));
    }

    public function showIzin(Request $request, PengajuanIzin $pengajuanIzin): View
    {
        $pengajuanIzin->load([
            'pegawai.unitKerja',
            'pegawai.jabatanStruktural',
            'pegawai.user',
            'jenisIzin',
            'penggantiPegawai.jabatanStruktural',
            'penggantiPegawai.user',
            'atasanUser',
            'wr2User',
            'ttdAtasanUser',
            'ttdSdmUser',
            'ttdWr2User',
            'approvalLogs.approver',
        ]);

        $this->authorizeView($request, $pengajuanIzin->pegawai);

        return view('layouts.pages.surat.cuti-izin-a4', $this->buildViewData($request, 'izin', $pengajuanIzin));
    }

    public function updateSigners(Request $request, string $tipe, int $id): \Illuminate\Http\RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->hasPermission('cuti.approve')), 403);
        abort_unless(in_array($tipe, ['cuti', 'izin'], true), 404);

        $record = $tipe === 'cuti'
            ? PengajuanCuti::query()->findOrFail($id)
            : PengajuanIzin::query()->findOrFail($id);

        $validated = $request->validate([
            'atasan_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'atasan_jabatan_label' => ['nullable', 'string', 'max:200'],
            'wr2_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'wr2_jabatan_label' => ['nullable', 'string', 'max:200'],
        ]);

        $record->update([
            'atasan_user_id' => ! empty($validated['atasan_user_id']) ? (int) $validated['atasan_user_id'] : null,
            'atasan_jabatan_label' => isset($validated['atasan_jabatan_label']) ? (trim((string) $validated['atasan_jabatan_label']) ?: null) : null,
            'wr2_user_id' => ! empty($validated['wr2_user_id']) ? (int) $validated['wr2_user_id'] : null,
            'wr2_jabatan_label' => isset($validated['wr2_jabatan_label']) ? (trim((string) $validated['wr2_jabatan_label']) ?: null) : null,
        ]);

        return redirect()
            ->route($tipe === 'cuti' ? 'surat.cuti.show' : 'surat.izin.show', $record)
            ->with('success', 'Penandatangan surat berhasil diperbarui.');
    }

    private function authorizeView(Request $request, ?Pegawai $pegawai): void
    {
        $user = $request->user();
        abort_unless($user !== null, 403);

        if ($user->isSuperAdmin()) {
            return;
        }

        $isOwner = $pegawai !== null && (int) $pegawai->user_id === (int) $user->id;
        if ($isOwner) {
            return;
        }

        $canViewAsApprover = $user->hasPermission('cuti.view') || $user->hasPermission('cuti.approve');
        if ($canViewAsApprover && $pegawai !== null) {
            $scopedUnits = $user->scopedUnitKerjaIds();
            if (is_array($scopedUnits)) {
                $canViewAsApprover = (bool) $pegawai->belongsToAnyUnitKerja($scopedUnits);
            }
        }

        abort_unless($canViewAsApprover, 403, 'Anda tidak memiliki akses untuk melihat dokumen ini.');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildViewData(Request $request, string $tipe, PengajuanCuti|PengajuanIzin $record): array
    {
        $pegawai = $record->pegawai;
        $otkByUser = Schema::hasTable('otk_penempatans')
            ? OtkPenempatan::query()->whereNotNull('user_id')->pluck('jabatan_label', 'user_id')->all()
            : [];
        $pemohonOtk = ($pegawai?->user_id && Schema::hasTable('otk_penempatans'))
            ? OtkPenempatan::query()->with('atasan')->where('user_id', $pegawai->user_id)->first()
            : null;

        $pemohonJabatan = $pemohonOtk?->jabatan_label
            ?: ($pegawai?->jabatanStruktural?->nama
                ?: ($pegawai?->user?->userRoles()?->with('jenisJabatanStruktural')->whereNotNull('jenis_jabatan_struktural_id')->first()?->jenisJabatanStruktural?->nama
                    ?: 'Staff'));

        // Wakil Rektor II / Pimpinan Akhir (prioritas: custom wr2User -> penandatangan Tahap 3 -> OTK WR II)
        $wr2Otk = Schema::hasTable('otk_penempatans')
            ? OtkPenempatan::query()
                ->with('user')
                ->where(function ($q): void {
                    $q->whereRaw('LOWER(jabatan_label) LIKE ?', ['%wakil rektor ii%'])
                        ->whereRaw('LOWER(jabatan_label) NOT LIKE ?', ['%wakil rektor iii%']);
                })
                ->first()
            : null;
        $wr2User = $record->wr2User
            ?? $record->ttdWr2User
            ?? $record->approvalLogs->firstWhere('step_order', 3)?->approver
            ?? $wr2Otk?->user;
        $wr2Pegawai = $this->findPegawaiForUser($wr2User);
        $wr2Jabatan = $record->wr2_jabatan_label
            ?: (($record->wr2User && isset($otkByUser[$record->wr2User->id])) ? (string) $otkByUser[$record->wr2User->id] : 'Wakil Rektor II');
        $wr2Nama = $wr2Pegawai?->nama ?: ($wr2User?->name ?: 'Wakil Rektor II');
        $wr2IdLabel = $this->formatIdentityNumber($wr2Pegawai);

        // Kolom Tengah: Atasan Unit (Kepala / Kabid / Dekan)
        // Prioritas: custom atasanUser -> penandatangan Tahap 1 -> OTK atasan (bila bukan WR II agar tidak dobel dengan Kolom 3) -> pimpinan unit / pemohon sendiri
        $stage1Approver = $record->ttdAtasanUser ?? $record->approvalLogs->firstWhere('step_order', 1)?->approver;
        $otkAtasan = $pemohonOtk?->atasan;
        if ($otkAtasan && $wr2User && (int) $otkAtasan->id === (int) $wr2User->id) {
            $otkAtasan = $pegawai?->user;
        }
        $atasanUser = $record->atasanUser ?? $stage1Approver ?? $otkAtasan;
        $atasanPegawai = $this->findPegawaiForUser($atasanUser);
        $atasanJabatan = $record->atasan_jabatan_label
            ?: (($atasanUser && isset($otkByUser[$atasanUser->id])) ? (string) $otkByUser[$atasanUser->id] : ($atasanPegawai?->jabatanStruktural?->nama ?: 'Atasan Langsung'));
        $atasanNama = $atasanPegawai?->nama ?: ($atasanUser?->name ?: 'Atasan Langsung');
        $atasanIdLabel = $this->formatIdentityNumber($atasanPegawai);

        $canEditSigners = (bool) ($request->user()?->isSuperAdmin() || $request->user()?->hasPermission('cuti.approve'));
        $signerOptions = $canEditSigners
            ? User::query()
                ->whereNotIn('username', ['superadmin', 'admin'])
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (User $u): array => [
                    'id' => $u->id,
                    'nama' => $u->name,
                    'jabatan' => (string) ($otkByUser[$u->id] ?? 'Pejabat'),
                ])
            : collect();

        // HRD / SDM (Mengetahui,)
        $sdmDate = $record->ttd_sdm_at
            ?? $record->approvalLogs->firstWhere('step_order', 2)?->acted_at;
        $sdmUser = $record->ttdSdmUser ?? $record->approvalLogs->firstWhere('step_order', 2)?->approver;

        // Pengganti
        $penggantiPegawai = $record->penggantiPegawai;
        $penggantiNama = $penggantiPegawai?->nama ?: '-';
        $penggantiJabatan = $record->pengganti_jabatan
            ?: ($penggantiPegawai?->jabatanStruktural?->nama ?: '-');

        $mulaiStr = $record->tanggal_mulai?->locale('id')->translatedFormat('d F Y') ?: '-';
        $selesaiStr = $record->tanggal_selesai?->locale('id')->translatedFormat('d F Y') ?: '-';
        $rentangTanggal = ($mulaiStr === $selesaiStr) ? $mulaiStr : "{$mulaiStr} – {$selesaiStr}";
        $lamaHari = $tipe === 'cuti' ? (int) $record->lama_cuti : (int) $record->lama_izin;
        $keperluan = $tipe === 'cuti' ? (string) $record->keperluan : (string) $record->keterangan;
        $tanggalSurat = ($record->ttd_pemohon_at ?? $record->created_at ?? now('Asia/Jakarta'))
            ->timezone('Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('d F Y');

        $token = $record->ensureVerificationToken();
        $verificationUrl = route('dokumen.verify', ['type' => $tipe, 'token' => $token]);
        $verificationCode = strtoupper($tipe).'-'.strtoupper(substr($token, 0, 10));

        return [
            'tipe' => $tipe,
            'verificationUrl' => $verificationUrl,
            'verificationCode' => $verificationCode,
            'judulFormulir' => $tipe === 'cuti'
                ? 'Formulir Pengajuan Cuti / Izin Meninggalkan Pekerjaan'
                : 'Formulir Pengajuan Izin Meninggalkan Pekerjaan',
            'record' => $record,
            'pemohonNama' => $pegawai?->nama ?: '-',
            'pemohonJabatan' => $pemohonJabatan,
            'pemohonAlamat' => $pegawai?->alamat_jalan ?: ($pegawai?->alamat_ktp ?: '-'),
            'pemohonIdLabel' => $this->formatIdentityNumber($pegawai),
            'rentangTanggal' => $rentangTanggal,
            'lamaHari' => $lamaHari,
            'keperluan' => $keperluan,
            'alamatTujuan' => $record->alamat_tujuan ?: '-',
            'noHpSelama' => $record->no_hp_selama ?: ($pegawai?->no_hp_utama ?: ($pegawai?->no_telepon ?: '-')),
            'penggantiNama' => $penggantiNama,
            'penggantiJabatan' => $penggantiJabatan,
            'tanggalSurat' => $tanggalSurat,
            'ttdPemohon' => $record->ttd_pemohon,
            'ttdAtasan' => $record->ttd_atasan,
            'atasanUserId' => $atasanUser?->id,
            'atasanJabatan' => $atasanJabatan,
            'atasanNama' => $atasanNama,
            'atasanIdLabel' => $atasanIdLabel,
            'ttdSdm' => $record->ttd_sdm,
            'sdmNama' => $sdmUser?->name,
            'sdmTanggal' => $sdmDate?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d/m/Y'),
            'ttdWr2' => $record->ttd_wr2,
            'wr2UserId' => $wr2User?->id,
            'wr2Jabatan' => $wr2Jabatan,
            'wr2Nama' => $wr2Nama,
            'wr2IdLabel' => $wr2IdLabel,
            'canEditSigners' => $canEditSigners,
            'signerOptions' => $signerOptions,
        ];
    }

    private function findPegawaiForUser(?User $user): ?Pegawai
    {
        if (! $user) {
            return null;
        }

        $pegawai = Pegawai::query()->with('jabatanStruktural')->where('user_id', $user->id)->first();
        if ($pegawai) {
            return $pegawai;
        }

        if (! empty($user->email)) {
            $pegawai = Pegawai::query()
                ->with('jabatanStruktural')
                ->where('email_perguruan_tinggi', $user->email)
                ->orWhere('email_pribadi', $user->email)
                ->first();
            if ($pegawai) {
                return $pegawai;
            }
        }

        $baseName = trim((string) preg_replace('/^(Prof\.|Dr\.|Drs\.|Dra\.|Ir\.|H\.|Hj\.|dr\.|drg\.|Ns\.|Apt\.|Assoc\.)\s*/i', '', explode(',', (string) $user->name)[0]));
        if ($baseName !== '') {
            return Pegawai::query()->with('jabatanStruktural')->where('nama', 'like', '%'.$baseName.'%')->first();
        }

        return null;
    }

    private function formatIdentityNumber(?Pegawai $pegawai): string
    {
        if (! $pegawai) {
            return 'NUP. -';
        }
        if (! empty($pegawai->nuptk)) {
            return 'NUPTK. '.$pegawai->nuptk;
        }
        if (! empty($pegawai->nip)) {
            return 'NUP. '.$pegawai->nip;
        }

        return 'NUP. -';
    }
}
