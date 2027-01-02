<?php

namespace App\Http\Controllers;

use App\Models\OtkPenempatan;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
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
            'customAtasanUser',
            'customWr2User',
            'ttdAtasanUser',
            'ttdSdmUser',
            'ttdWr2User',
            'approvalLogs.approver',
        ]);

        $this->authorizeView($request, $pengajuanCuti->pegawai);

        return view('layouts.pages.surat.cuti-izin-a4', $this->buildViewData($request, 'cuti', $pengajuanCuti));
    }

    public function updateCutiSigners(Request $request, PengajuanCuti $pengajuanCuti): RedirectResponse
    {
        return $this->persistCustomSigners($request, $pengajuanCuti, 'surat.cuti.show');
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
            'customAtasanUser',
            'customWr2User',
            'ttdAtasanUser',
            'ttdSdmUser',
            'ttdWr2User',
            'approvalLogs.approver',
        ]);

        $this->authorizeView($request, $pengajuanIzin->pegawai);

        return view('layouts.pages.surat.cuti-izin-a4', $this->buildViewData($request, 'izin', $pengajuanIzin));
    }

    public function updateIzinSigners(Request $request, PengajuanIzin $pengajuanIzin): RedirectResponse
    {
        return $this->persistCustomSigners($request, $pengajuanIzin, 'surat.izin.show');
    }

    private function persistCustomSigners(Request $request, PengajuanCuti|PengajuanIzin $record, string $redirectRoute): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || $user->hasPermission('cuti.approve')), 403);

        $validated = $request->validate([
            'atasan_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'atasan_jabatan_label' => ['nullable', 'string', 'max:180'],
            'wr2_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'wr2_jabatan_label' => ['nullable', 'string', 'max:180'],
        ]);

        $record->update([
            'atasan_user_id' => ! empty($validated['atasan_user_id']) ? (int) $validated['atasan_user_id'] : null,
            'atasan_jabatan_label' => isset($validated['atasan_jabatan_label']) ? (trim((string) $validated['atasan_jabatan_label']) ?: null) : null,
            'wr2_user_id' => ! empty($validated['wr2_user_id']) ? (int) $validated['wr2_user_id'] : null,
            'wr2_jabatan_label' => isset($validated['wr2_jabatan_label']) ? (trim((string) $validated['wr2_jabatan_label']) ?: null) : null,
        ]);

        return redirect()->route($redirectRoute, $record)->with('success', 'Pejabat penandatangan surat berhasil diperbarui.');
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
        $pemohonUserId = $pegawai?->user_id ? (int) $pegawai->user_id : null;
        $pemohonOtk = ($pemohonUserId && Schema::hasTable('otk_penempatans'))
            ? OtkPenempatan::query()->with('atasan')->where('user_id', $pemohonUserId)->first()
            : null;

        $pemohonJabatan = $pemohonOtk?->jabatan_label
            ?: ($pegawai?->jabatanStruktural?->nama
                ?: ($pegawai?->user?->userRoles()?->with('jenisJabatanStruktural')->whereNotNull('jenis_jabatan_struktural_id')->first()?->jenisJabatanStruktural?->nama
                    ?: 'Staff'));

        // Atasan Langsung / Kolom Tengah (prioritaskan custom, lalu penandatangan Tahap 1, lalu OTK atasan; hindari diri sendiri)
        $atasanCandidates = [
            $record->customAtasanUser,
            $record->ttdAtasanUser,
            $record->approvalLogs->firstWhere('step_order', 1)?->approver,
            $pemohonOtk?->atasan,
        ];
        $atasanUser = null;
        foreach ($atasanCandidates as $cand) {
            if ($cand && ($pemohonUserId === null || (int) $cand->id !== $pemohonUserId)) {
                $atasanUser = $cand;
                break;
            }
        }
        $atasanUser ??= $record->customAtasanUser ?? $record->ttdAtasanUser ?? $pemohonOtk?->atasan;

        $atasanOtk = ($atasanUser && Schema::hasTable('otk_penempatans'))
            ? OtkPenempatan::query()->where('user_id', $atasanUser->id)->first()
            : null;
        $atasanPegawai = $this->findPegawaiForUser($atasanUser);
        $atasanJabatan = $record->atasan_jabatan_label
            ?: ($atasanOtk?->jabatan_label ?: ($atasanPegawai?->jabatanStruktural?->nama ?: 'Atasan Langsung'));
        $atasanNama = $atasanPegawai?->nama ?: ($atasanUser?->name ?: 'Atasan Langsung');
        $atasanIdLabel = $this->formatIdentityNumber($atasanPegawai);

        // Wakil Rektor II / Kolom Kanan (prioritaskan custom, lalu penandatangan Tahap 3, lalu OTK WR II)
        $wr2Otk = Schema::hasTable('otk_penempatans')
            ? OtkPenempatan::query()
                ->with('user')
                ->where(function ($q): void {
                    $q->whereRaw('LOWER(jabatan_label) LIKE ?', ['%wakil rektor ii%'])
                        ->whereRaw('LOWER(jabatan_label) NOT LIKE ?', ['%wakil rektor iii%']);
                })
                ->first()
            : null;
        $wr2User = $record->customWr2User
            ?? $record->ttdWr2User
            ?? $record->approvalLogs->firstWhere('step_order', 3)?->approver
            ?? $wr2Otk?->user;
        $wr2OtkResolved = ($wr2User && Schema::hasTable('otk_penempatans'))
            ? OtkPenempatan::query()->where('user_id', $wr2User->id)->first()
            : null;
        $wr2Pegawai = $this->findPegawaiForUser($wr2User);
        $wr2Jabatan = $record->wr2_jabatan_label ?: ($wr2OtkResolved?->jabatan_label ?: 'Wakil Rektor II');
        $wr2Nama = $wr2Pegawai?->nama ?: ($wr2User?->name ?: 'Wakil Rektor II');
        $wr2IdLabel = $this->formatIdentityNumber($wr2Pegawai);

        $canEditSigners = (bool) ($request->user()?->isSuperAdmin() || $request->user()?->hasPermission('cuti.approve'));
        $signerOptions = $canEditSigners
            ? (Schema::hasTable('otk_penempatans')
                ? OtkPenempatan::query()
                    ->with('user:id,name')
                    ->whereNotNull('user_id')
                    ->orderBy('urutan')
                    ->get()
                    ->filter(fn ($r) => $r->user !== null)
                    ->unique('user_id')
                    ->map(fn ($r): array => [
                        'user_id' => (int) $r->user_id,
                        'nama' => (string) $r->user->name,
                        'jabatan' => (string) $r->jabatan_label,
                    ])
                    ->values()
                : collect())
            : collect();
        if ($canEditSigners && $signerOptions->isEmpty()) {
            $signerOptions = User::query()->orderBy('name')->get(['id', 'name'])->map(fn (User $u): array => [
                'user_id' => $u->id,
                'nama' => $u->name,
                'jabatan' => 'Pejabat',
            ]);
        }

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

        return [
            'tipe' => $tipe,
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
            'atasanJabatan' => $atasanJabatan,
            'atasanNama' => $atasanNama,
            'atasanIdLabel' => $atasanIdLabel,
            'ttdSdm' => $record->ttd_sdm,
            'sdmNama' => $sdmUser?->name,
            'sdmTanggal' => $sdmDate?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d/m/Y'),
            'ttdWr2' => $record->ttd_wr2,
            'wr2Jabatan' => $wr2Jabatan,
            'wr2Nama' => $wr2Nama,
            'wr2IdLabel' => $wr2IdLabel,
            'selectedAtasanUserId' => $record->atasan_user_id ?? $atasanUser?->id,
            'selectedWr2UserId' => $record->wr2_user_id ?? $wr2User?->id,
            'canEditSigners' => $canEditSigners,
            'signerOptions' => $signerOptions,
            'updateSignersUrl' => $tipe === 'cuti'
                ? route('surat.cuti.signers', $record)
                : route('surat.izin.signers', $record),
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
