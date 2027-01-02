<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Agama;
use App\Models\Bank;
use App\Models\DokumenInternal;
use App\Models\GolonganDarah;
use App\Models\InsentifPanitia;
use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\JenisIzin;
use App\Models\JenisKehadiran;
use App\Models\JenisPenghargaan;
use App\Models\JenisPinjaman;
use App\Models\KeluargaPegawai;
use App\Models\PayrollItem;
use App\Models\Pegawai;
use App\Models\PegawaiPayrollProfile;
use App\Models\ParameterPayroll;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PeriodeCuti;
use App\Models\PinjamanPegawai;
use App\Models\PotonganPegawai;
use App\Models\PresensiHarian;
use App\Models\SertifikasiStaff;
use App\Models\RiwayatDiklat;
use App\Models\RiwayatHomebase;
use App\Models\RiwayatHubunganKerja;
use App\Models\RiwayatJabatanFungsional;
use App\Models\RiwayatJabatanStruktural;
use App\Models\RiwayatKlasifikasiSdm;
use App\Models\RiwayatPangkat;
use App\Models\RiwayatPegawai;
use App\Models\RiwayatPekerjaan;
use App\Models\RiwayatPelanggaran;
use App\Models\RiwayatPendidikanFormal;
use App\Models\RiwayatPenghargaan;
use App\Models\StatusPernikahan;
use App\Models\Suku;
use App\Models\TahunInsentif;
use App\Services\ApprovalWorkflowService;
use App\Services\PengajuanCutiService;
use App\Services\PengajuanIzinService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PortalPegawaiController extends Controller
{
    private function resolvePegawai(Request $request): ?Pegawai
    {
        $user = $request->user();
        if (! $user || ! Schema::hasTable('pegawais')) {
            return null;
        }

        $relations = [
            'unitKerja',
            'statusAktif',
            'hubunganKerja',
            'klasifikasiSdm',
            'jabatanFungsional',
            'jabatanStruktural',
            'agama',
            'statusPernikahan',
            'bank',
            'golonganDarah',
            'suku',
            'atasanPegawai',
            'alamatProvinsi',
            'alamatKabupatenKota',
            'alamatKecamatan',
            'negara',
            'ktpProvinsi',
            'ktpKabupatenKota',
            'ktpKecamatan',
            'currentHomebase.homebaseUnit',
        ];

        $pegawai = Pegawai::query()
            ->with($relations)
            ->where('user_id', $user->id)
            ->orWhere('email_perguruan_tinggi', $user->email)
            ->first();

        if (! $pegawai && filled($user->name)) {
            $clean = self::cleanPersonName((string) $user->name);
            $phonetic = \App\Services\PresensiMesinImportService::phoneticName($clean);
            if (mb_strlen($clean) >= 4) {
                $matched = Pegawai::query()
                    ->whereNull('user_id')
                    ->get(['id', 'nama'])
                    ->first(function (Pegawai $p) use ($clean, $phonetic): bool {
                        $pClean = self::cleanPersonName((string) $p->nama);

                        return $pClean !== '' && (
                            $pClean === $clean
                            || str_contains($pClean, $clean)
                            || str_contains($clean, $pClean)
                            || ($phonetic !== '' && \App\Services\PresensiMesinImportService::phoneticName($pClean) === $phonetic)
                        );
                    });
                if ($matched) {
                    $matched->update(['user_id' => $user->id]);
                    $pegawai = Pegawai::query()
                        ->with($relations)
                        ->find($matched->id);
                }
            }
        }

        return $pegawai;
    }

    /**
     * Kumpulkan seluruh ID pegawai yang merujuk pada pengguna yang sama
     * (mengatasi duplikasi baris pegawai di database produksi agar data
     * Insentif Panitia / Pinjaman / Slip Gaji dari Keuangan selalu sinkron di Portal Staff).
     *
     * @return array<int, int>
     */
    private function resolvePegawaiIds(Request $request, ?Pegawai $primary = null): array
    {
        $user = $request->user();
        if (! $user || ! Schema::hasTable('pegawais')) {
            return $primary ? [(int) $primary->id] : [];
        }

        $ids = [];
        if ($primary) {
            $ids[] = (int) $primary->id;
        }

        $directIds = Pegawai::query()
            ->where('user_id', $user->id)
            ->when(filled($user->email), fn ($q) => $q->orWhere('email_perguruan_tinggi', $user->email))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $ids = array_merge($ids, $directIds);

        // Cocokkan juga baris pegawai lain (mis. duplikat tanpa user_id) berdasarkan nama bersih tanpa gelar
        $candidates = array_values(array_unique(array_filter([
            self::cleanPersonName((string) $user->name),
            $primary ? self::cleanPersonName((string) $primary->nama) : '',
        ], fn (string $n) => mb_strlen($n) >= 4)));

        if ($candidates !== []) {
            $unlinked = Pegawai::query()
                ->where(function ($q) use ($user): void {
                    $q->whereNull('user_id')->orWhere('user_id', $user->id);
                })
                ->get(['id', 'nama', 'gelar_depan', 'gelar_belakang']);

            foreach ($unlinked as $p) {
                $pClean = self::cleanPersonName((string) $p->nama);
                if ($pClean === '') {
                    continue;
                }
                $pPhonetic = \App\Services\PresensiMesinImportService::phoneticName($pClean);
                foreach ($candidates as $cand) {
                    $candPhonetic = \App\Services\PresensiMesinImportService::phoneticName($cand);
                    if (
                        $pClean === $cand
                        || ($pPhonetic !== '' && $pPhonetic === $candPhonetic)
                        || (mb_strlen($pClean) >= 5 && str_contains($cand, $pClean))
                        || (mb_strlen($cand) >= 5 && str_contains($pClean, $cand))
                    ) {
                        $ids[] = (int) $p->id;
                        break;
                    }
                }
            }
        }

        return array_values(array_unique($ids));
    }

    public static function cleanPersonName(string $name): string
    {
        $clean = preg_replace('/^((?:Assoc\.\s*Prof\.|Prof\.|Dr\.|Dr,|Ir\.|Drs\.|drg\.|dr\.|Hj\.|H\.)\s*)+/i', '', trim($name)) ?? $name;
        $clean = rtrim(trim(explode(',', $clean)[0]), '.');
        $clean = preg_replace('/\s+/', ' ', $clean) ?? $clean;

        return mb_strtolower($clean);
    }

    public function biodata(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $activeMenu = (string) $request->query('menu', 'biodata');
        $activeRoleKode = $request->user()?->activeRole()?->kode;
        $isDosen = match ($activeRoleKode) {
            'dosen' => true,
            'staff' => false,
            default => $this->isPegawaiDosen($pegawai),
        };

        $panelRows = collect();
        $panelTitle = 'Biodata';

        if ($pegawai && $activeMenu !== 'biodata') {
            $panelTitles = [
                'keluarga' => 'Data Keluarga',
                'kepegawaian' => 'Riwayat Kepegawaian',
                'presensi' => 'Riwayat Presensi',
                'kualifikasi' => 'Riwayat Kualifikasi (Pendidikan, Diklat & Pekerjaan)',
                'kompetensi' => 'Riwayat Kompetensi',
                'pendidikan' => 'Pelaksanaan Pendidikan',
                'penelitian' => 'Pelaksanaan Penelitian',
                'pengabdian' => 'Pelaksanaan Pengabdian',
                'penunjang' => 'Penunjang',
                'pengembangan' => 'Pengembangan Diri',
                'slip-gaji' => 'Slip Gaji Saya',
                'permohonan' => 'Permohonan Cuti & Izin',
            ];
            $panelTitle = $panelTitles[$activeMenu] ?? 'Data Riwayat';

            if ($activeMenu === 'keluarga' && Schema::hasTable('keluarga_pegawais')) {
                $panelRows = KeluargaPegawai::where('pegawai_id', $pegawai->id)->latest('id')->get();
            } elseif ($activeMenu === 'kepegawaian' && Schema::hasTable('riwayat_homebases')) {
                $panelRows = RiwayatHomebase::with('homebaseUnit:id,nama')->where('pegawai_id', $pegawai->id)->latest('id')->get();
            } elseif ($activeMenu === 'presensi' && Schema::hasTable('presensi_harians')) {
                $panelRows = PresensiHarian::with('jenisKehadiran:id,nama')->where('pegawai_id', $pegawai->id)->orderByDesc('tanggal')->limit(31)->get();
            } elseif ($activeMenu === 'kualifikasi' && Schema::hasTable('riwayat_pendidikan_formals')) {
                $panelRows = RiwayatPendidikanFormal::where('pegawai_id', $pegawai->id)->latest('id')->get();
            } elseif ($activeMenu === 'slip-gaji' && Schema::hasTable('payroll_items')) {
                $panelRows = PayrollItem::with('periode')
                    ->where('pegawai_id', $pegawai->id)
                    ->join('periode_payrolls', 'periode_payrolls.id', '=', 'payroll_items.periode_payroll_id')
                    ->orderByDesc('periode_payrolls.tahun')
                    ->orderByDesc('periode_payrolls.bulan')
                    ->select('payroll_items.*')
                    ->get();
            } elseif ($activeMenu === 'permohonan' && Schema::hasTable('pengajuan_cutis')) {
                $panelRows = PengajuanCuti::with('jenisCuti:id,nama')->where('pegawai_id', $pegawai->id)->latest('id')->get();
            }
        }

        $isEditing = $request->boolean('edit') || (! $pegawai && $request->boolean('create'));

        return view('layouts.pages.portal.biodata', [
            'pegawai' => $pegawai,
            'activeMenu' => $activeMenu,
            'isDosen' => $isDosen,
            'isEditing' => $isEditing,
            'panelTitle' => $panelTitle,
            'panelRows' => $panelRows,
            'agamaOptions' => $isEditing && Schema::hasTable('agamas') ? Agama::query()->orderBy('nama')->pluck('nama', 'id') : collect(),
            'statusNikahOptions' => $isEditing && Schema::hasTable('status_pernikahans') ? StatusPernikahan::query()->orderBy('nama')->pluck('nama', 'id') : collect(),
            'bankOptions' => $isEditing && Schema::hasTable('banks') ? Bank::query()->orderBy('nama')->pluck('nama', 'id') : collect(),
            'sukuOptions' => $isEditing && Schema::hasTable('sukus') ? Suku::query()->orderBy('nama')->pluck('nama', 'id') : collect(),
            'golDarahOptions' => $isEditing && Schema::hasTable('golongan_darahs') ? GolonganDarah::query()->orderBy('id')->pluck('nama', 'id') : collect(),
        ]);
    }

    public function storeBiodata(Request $request): RedirectResponse
    {
        if ($this->resolvePegawai($request)) {
            return $this->updateBiodata($request);
        }

        $validated = $this->validateOwnBiodata($request);
        Pegawai::create([
            ...$validated,
            'user_id' => $request->user()->id,
            'email_perguruan_tinggi' => $request->user()->email,
        ]);

        return redirect()->route('portal.biodata')->with('success', 'Biodata Anda berhasil ditambahkan.');
    }

    public function updateBiodata(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $this->validateOwnBiodata($request);
        $pegawai->update($validated);

        return redirect()->route('portal.biodata')->with('success', 'Biodata Anda berhasil diperbarui.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateOwnBiodata(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'gelar_depan' => ['nullable', 'string', 'max:80'],
            'gelar_belakang' => ['nullable', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'agama_id' => ['nullable', 'exists:agamas,id'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'status_pernikahan_id' => ['nullable', 'exists:status_pernikahans,id'],
            'alamat_jalan' => ['nullable', 'string', 'max:500'],
            'kode_pos' => ['nullable', 'string', 'max:15'],
            'no_telepon' => ['nullable', 'string', 'max:30'],
            'no_hp_utama' => ['nullable', 'string', 'max:30'],
            'email_pribadi' => ['nullable', 'email', 'max:150'],
            'no_ktp' => ['nullable', 'string', 'max:30'],
            'no_kk' => ['nullable', 'string', 'max:30'],
            'suku_id' => ['nullable', 'exists:sukus,id'],
            'bank_id' => ['nullable', 'exists:banks,id'],
            'no_rekening' => ['nullable', 'string', 'max:60'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:150'],
            'cabang_bank' => ['nullable', 'string', 'max:150'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'no_bpjs' => ['nullable', 'string', 'max:30'],
            'no_bpjs_ketenagakerjaan' => ['nullable', 'string', 'max:30'],
            'golongan_darah_id' => ['nullable', 'exists:golongan_darahs,id'],
            'tinggi_badan_cm' => ['nullable', 'integer', 'min:50', 'max:250'],
            'berat_badan_kg' => ['nullable', 'numeric', 'min:20', 'max:250'],
        ]);
    }

    private function isPegawaiDosen(?Pegawai $pegawai): bool
    {
        if (! $pegawai) {
            return false;
        }

        if (filled($pegawai->nidn) || $pegawai->jabatan_fungsional_id !== null) {
            return true;
        }

        $jenisJabatan = mb_strtolower((string) ($pegawai->klasifikasiSdm?->jenis_jabatan ?? ''));
        $namaKlasifikasi = mb_strtolower((string) ($pegawai->klasifikasiSdm?->nama ?? ''));

        if (str_contains($jenisJabatan, 'dosen') || str_contains($namaKlasifikasi, 'dosen')) {
            return true;
        }

        return false;
    }

    public function photo(Request $request): BinaryFileResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $filePath = $pegawai?->foto_path;
        abort_unless(is_string($filePath) && Storage::disk('local')->exists($filePath), 404);

        return response()->file(Storage::disk('local')->path($filePath), [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'foto.required' => 'Pilih file foto terlebih dahulu.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 10 MB.',
        ]);

        $oldPath = $pegawai->foto_path;
        $newPath = Storage::disk('local')->putFile("pegawai/{$pegawai->id}", $validated['foto']);
        $pegawai->update(['foto_path' => $newPath]);

        if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath && Storage::disk('local')->exists($oldPath)) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('portal.biodata')->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function kehadiran(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);

        $bulanParam = $request->query('bulan');
        $tahunParam = $request->query('tahun');
        $bulan = (int) ($bulanParam ?? now('Asia/Jakarta')->month);
        $tahun = (int) ($tahunParam ?? now('Asia/Jakarta')->year);

        // Jika user belum memilih bulan/tahun secara eksplisit dan bulan ini kosong,
        // otomatis arahkan ke bulan terakhir yang memiliki data kehadiran pegawai ini.
        if ($bulanParam === null && $tahunParam === null && $pegawaiIds !== []) {
            $hasCurrent = (Schema::hasTable('presensi_harians') && PresensiHarian::query()
                ->whereIn('pegawai_id', $pegawaiIds)
                ->whereYear('tanggal', $tahun)
                ->whereMonth('tanggal', $bulan)
                ->exists())
                || (Schema::hasTable('presensi_mesins') && \Illuminate\Support\Facades\DB::table('presensi_mesins')
                    ->whereIn('pegawai_id', $pegawaiIds)
                    ->whereYear('tanggal_absensi', $tahun)
                    ->whereMonth('tanggal_absensi', $bulan)
                    ->exists());

            if (! $hasCurrent) {
                $maxHarian = Schema::hasTable('presensi_harians')
                    ? PresensiHarian::query()->whereIn('pegawai_id', $pegawaiIds)->max('tanggal')
                    : null;
                $maxMesin = Schema::hasTable('presensi_mesins')
                    ? \Illuminate\Support\Facades\DB::table('presensi_mesins')->whereIn('pegawai_id', $pegawaiIds)->max('tanggal_absensi')
                    : null;

                $dates = array_values(array_filter([
                    $maxHarian ? substr((string) $maxHarian, 0, 10) : null,
                    $maxMesin ? substr((string) $maxMesin, 0, 10) : null,
                ]));
                if ($dates !== []) {
                    rsort($dates);
                    $latest = \Carbon\Carbon::parse($dates[0]);
                    $bulan = (int) $latest->month;
                    $tahun = (int) $latest->year;
                }
            }
        }

        $viewMode = (string) $request->query('view', 'kalender');
        $isYearly = $viewMode === 'tahunan';

        $byDate = [];

        if ($pegawaiIds !== [] && Schema::hasTable('presensi_harians')) {
            $manualRows = PresensiHarian::query()
                ->with('jenisKehadiran:id,kode,nama')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->whereYear('tanggal', $tahun)
                ->when(! $isYearly, fn ($q) => $q->whereMonth('tanggal', $bulan))
                ->orderByDesc('tanggal')
                ->get();

            foreach ($manualRows as $row) {
                $dateKey = $row->tanggal?->format('Y-m-d');
                if ($dateKey && ! isset($byDate[$dateKey])) {
                    $byDate[$dateKey] = $row;
                }
            }
        }

        if ($pegawaiIds !== [] && Schema::hasTable('presensi_mesins')) {
            $fingerRows = \Illuminate\Support\Facades\DB::table('presensi_mesins')
                ->select('tanggal_absensi')
                ->selectRaw('MIN(jam_absensi) AS jam_datang')
                ->selectRaw('CASE WHEN COUNT(*) > 1 AND MAX(jam_absensi) <> MIN(jam_absensi) THEN MAX(jam_absensi) END AS jam_pulang')
                ->selectRaw('MAX(verifikasi) AS verifikasi')
                ->selectRaw('MAX(kantor) AS kantor')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->whereYear('tanggal_absensi', $tahun)
                ->when(! $isYearly, fn ($q) => $q->whereMonth('tanggal_absensi', $bulan))
                ->groupBy('tanggal_absensi')
                ->orderByDesc('tanggal_absensi')
                ->get();

            foreach ($fingerRows as $f) {
                $dateKey = substr((string) $f->tanggal_absensi, 0, 10);
                if (isset($byDate[$dateKey])) {
                    continue;
                }

                $entry = new PresensiHarian;
                $entry->tanggal = \Carbon\Carbon::parse($dateKey);
                $entry->jam_datang = $f->jam_datang ? substr((string) $f->jam_datang, 0, 5) : null;
                $entry->jam_pulang = $f->jam_pulang ? substr((string) $f->jam_pulang, 0, 5) : null;
                $entry->verifikasi = $f->verifikasi ?: null;
                $entry->keterangan = $f->verifikasi ? "Mesin Finger • {$f->verifikasi}" : 'Mesin Finger';
                $byDate[$dateKey] = $entry;
            }
        }

        // Ambil hari libur nasional & akademik serta cuti/izin disetujui sesuai rentang (bulanan / tahunan)
        $rangeStart = $isYearly
            ? \Carbon\Carbon::create($tahun, 1, 1)->startOfDay()
            : \Carbon\Carbon::create($tahun, $bulan, 1)->startOfDay();
        $rangeEnd = $isYearly
            ? \Carbon\Carbon::create($tahun, 12, 31)->endOfDay()
            : (clone $rangeStart)->endOfMonth();

        // Pastikan Libur Nasional untuk tahun yang sedang dilihat otomatis tersedia dari kalender pemerintah
        SettingKalenderController::ensureNationalHolidaysForYear($tahun);

        $holidayMap = [];
        $holidayList = collect();
        if (Schema::hasTable('hari_liburs')) {
            $hasKategori = Schema::hasColumn('hari_liburs', 'kategori');
            $cols = $hasKategori
                ? ['id', 'nama', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'keterangan']
                : ['id', 'nama', 'tanggal_mulai', 'tanggal_selesai', 'keterangan'];

            $holidays = \App\Models\HariLibur::query()
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->where(function ($q) use ($rangeStart): void {
                    $q->whereNull('tanggal_selesai')
                        ->orWhereDate('tanggal_selesai', '>=', $rangeStart->toDateString());
                })
                ->orderBy('tanggal_mulai')
                ->get($cols);

            $holidayList = $holidays;

            foreach ($holidays as $h) {
                $kat = $hasKategori ? ($h->kategori ?: 'nasional') : 'nasional';
                $s = \Carbon\Carbon::parse($h->tanggal_mulai)->max($rangeStart);
                $e = \Carbon\Carbon::parse($h->tanggal_selesai ?? $h->tanggal_mulai)->min($rangeEnd);
                for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                    $ds = $d->toDateString();
                    if (! isset($holidayMap[$ds]) || $kat === 'nasional') {
                        $holidayMap[$ds] = [
                            'kategori' => $kat,
                            'nama' => $h->nama ?: 'Hari Libur',
                        ];
                    }
                }
            }
        }

        $leaveMap = [];
        if ($pegawaiIds !== [] && Schema::hasTable('pengajuan_cutis')) {
            $cutis = PengajuanCuti::query()
                ->with('jenisCuti:id,nama')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->where('status', PengajuanCuti::STATUS_DISETUJUI)
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->whereDate('tanggal_selesai', '>=', $rangeStart->toDateString())
                ->get();
            foreach ($cutis as $c) {
                $s = \Carbon\Carbon::parse($c->tanggal_mulai)->max($rangeStart);
                $e = \Carbon\Carbon::parse($c->tanggal_selesai)->min($rangeEnd);
                for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                    $leaveMap[$d->toDateString()] = ['type' => 'cuti', 'label' => 'Cuti: '.($c->jenisCuti?->nama ?: 'Cuti')];
                }
            }
        }

        if ($pegawaiIds !== [] && Schema::hasTable('pengajuan_izins')) {
            $izins = PengajuanIzin::query()
                ->with('jenisIzin:id,nama')
                ->whereIn('pegawai_id', $pegawaiIds)
                ->where('status', PengajuanIzin::STATUS_DISETUJUI)
                ->whereDate('tanggal_mulai', '<=', $rangeEnd->toDateString())
                ->whereDate('tanggal_selesai', '>=', $rangeStart->toDateString())
                ->get();
            foreach ($izins as $iz) {
                $s = \Carbon\Carbon::parse($iz->tanggal_mulai)->max($rangeStart);
                $e = \Carbon\Carbon::parse($iz->tanggal_selesai)->min($rangeEnd);
                for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                    $leaveMap[$d->toDateString()] ??= ['type' => 'izin', 'label' => 'Izin: '.($iz->jenisIzin?->nama ?: 'Izin')];
                }
            }
        }

        krsort($byDate);
        $presensis = collect(array_values($byDate));

        return view('layouts.pages.portal.kehadiran', [
            'pegawai' => $pegawai,
            'presensis' => $presensis,
            'presensiByDate' => $byDate,
            'holidayMap' => $holidayMap,
            'holidayList' => $holidayList,
            'leaveMap' => $leaveMap,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'viewMode' => $viewMode,
            'mode' => $request->query('mode', 'riwayat'),
        ]);
    }

    public function absen(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'foto_base64' => ['nullable', 'string'],
            'rencana_pekerjaan' => ['nullable', 'string', 'max:2000'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,ppt,pptx,xls,xlsx', 'max:10240'],
            'lokasi_nama' => ['nullable', 'string', 'max:180'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'berkas.mimes' => 'Format berkas yang diizinkan: pdf, jpg, jpeg, png, doc, docx, ppt, pptx, xls, xlsx.',
            'berkas.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $nowWib = now('Asia/Jakarta');
        $today = $nowWib->toDateString();
        $nowTime = $nowWib->format('H:i:s');
        $presensi = PresensiHarian::query()
            ->where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($presensi && filled($presensi->jam_datang) && filled($presensi->jam_pulang)) {
            return redirect()->back()->with('success', 'Anda sudah menyelesaikan absen masuk dan pulang hari ini.');
        }

        // Optional selfie photo from webcam (base64 data URI)
        $savedPhotoPath = null;
        if (filled($validated['foto_base64'] ?? null) && preg_match('/^data:image\/(jpeg|jpg|png);base64,(.+)$/', $validated['foto_base64'], $m)) {
            $binary = base64_decode($m[2], true);
            if ($binary !== false && strlen($binary) <= 5 * 1024 * 1024) {
                $ext = $m[1] === 'png' ? 'png' : 'jpg';
                $savedPhotoPath = "presensi/{$pegawai->id}/{$today}-".uniqid().'.'.$ext;
                Storage::disk('local')->put($savedPhotoPath, $binary);
            }
        }

        // Optional supporting file
        $savedBerkasPath = $request->hasFile('berkas')
            ? Storage::disk('local')->putFile("presensi/{$pegawai->id}", $request->file('berkas'))
            : null;

        $lokasiNama = filled($validated['lokasi_nama'] ?? null)
            ? trim((string) $validated['lokasi_nama'])
            : 'Universitas Ibnu Sina';

        $jenisHadirId = null;
        if (Schema::hasTable('jenis_kehadirans')) {
            $jenisHadirId = JenisKehadiran::query()
                ->whereIn('kode', ['H', 'HDR', 'HADIR'])
                ->orWhere('nama', 'like', '%Hadir%')
                ->value('id');

            if ($jenisHadirId === null) {
                $jenisHadirId = JenisKehadiran::create([
                    'kode' => 'H',
                    'nama' => 'Hadir',
                    'warna' => '#198754',
                ])->id;
            }
        }

        if (! $presensi) {
            PresensiHarian::create([
                'pegawai_id' => $pegawai->id,
                'nip' => $pegawai->nip,
                'nama_pegawai' => $pegawai->nama,
                'tanggal' => $today,
                'jenis_kehadiran_id' => $jenisHadirId,
                'jam_datang' => $nowTime,
                'keterangan' => filled($validated['rencana_pekerjaan'] ?? null)
                    ? str(trim((string) $validated['rencana_pekerjaan']))->limit(250)->toString()
                    : 'Absen masuk via Portal Pegawai',
                'verifikasi' => 'Web',
                'tipe_absensi' => 'Online Portal',
                'kantor' => $pegawai->unitKerja?->nama ?: 'Universitas Ibnu Sina',
                'foto_masuk_path' => $savedPhotoPath,
                'rencana_pekerjaan' => $validated['rencana_pekerjaan'] ?? null,
                'berkas_path' => $savedBerkasPath,
                'lokasi_nama' => $lokasiNama,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
            ]);

            return redirect()->back()->with('success', 'Absen masuk berhasil dicatat pukul '.substr($nowTime, 0, 5).' WIB.');
        }

        if (blank($presensi->jam_datang)) {
            $presensi->update([
                'jenis_kehadiran_id' => $presensi->jenis_kehadiran_id ?: $jenisHadirId,
                'jam_datang' => $nowTime,
                'foto_masuk_path' => $savedPhotoPath ?: $presensi->foto_masuk_path,
                'rencana_pekerjaan' => $validated['rencana_pekerjaan'] ?? $presensi->rencana_pekerjaan,
                'berkas_path' => $savedBerkasPath ?: $presensi->berkas_path,
                'lokasi_nama' => $lokasiNama,
                'latitude' => $validated['latitude'] ?? $presensi->latitude,
                'longitude' => $validated['longitude'] ?? $presensi->longitude,
            ]);

            return redirect()->back()->with('success', 'Absen masuk berhasil dicatat pukul '.substr($nowTime, 0, 5).' WIB.');
        }

        $presensi->update([
            'jam_pulang' => $nowTime,
            'foto_pulang_path' => $savedPhotoPath ?: $presensi->foto_pulang_path,
            'realisasi_pekerjaan' => $validated['rencana_pekerjaan'] ?? $presensi->realisasi_pekerjaan,
            'berkas_path' => $savedBerkasPath ?: $presensi->berkas_path,
            'lokasi_nama' => $lokasiNama,
            'latitude' => $validated['latitude'] ?? $presensi->latitude,
            'longitude' => $validated['longitude'] ?? $presensi->longitude,
        ]);

        return redirect()->back()->with('success', 'Absen pulang berhasil dicatat pukul '.substr($nowTime, 0, 5).' WIB.');
    }

    public function cuti(
        Request $request,
        PengajuanCutiService $pengajuanCutiService,
        \App\Services\JatahCutiAutoSyncService $autoSyncService,
    ): View {
        \App\Services\HeaderNotificationService::markPortalSeen($request->user(), 'cuti');
        $autoSyncService->syncCurrentYear();
        $pegawai = $this->resolvePegawai($request);
        $items = collect();
        $jenisCutis = Schema::hasTable('jenis_cutis') ? JenisCuti::query()->orderBy('nama')->get() : collect();
        $cutiSummary = null;

        if ($pegawai && Schema::hasTable('pengajuan_cutis')) {
            $items = PengajuanCuti::query()
                ->with(['jenisCuti:id,kode,nama', 'approvalLogs.approver:id,name'])
                ->where('pegawai_id', $pegawai->id)
                ->latest('created_at')
                ->get();

            $cutiSummary = $pengajuanCutiService->annualUsageSummary($pegawai->id, (int) now('Asia/Jakarta')->year);
        }

        $digitalCtx = $this->buildDigitalCutiIzinContext($request, $pegawai);

        return view('layouts.pages.portal.cuti-izin', array_merge([
            'pegawai' => $pegawai,
            'tipe' => 'cuti',
            'items' => $items,
            'jenisOptions' => $jenisCutis,
            'cutiSummary' => $cutiSummary,
        ], $digitalCtx));
    }

    public function cutiStore(Request $request, PengajuanCutiService $pengajuanCutiService): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'jenis_cuti_id' => ['required', 'exists:jenis_cutis,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:2000'],
            'alamat_tujuan' => ['required', 'string', 'max:1000'],
            'no_hp_selama' => ['required', 'string', 'max:30'],
            'pengganti_pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'pengganti_jabatan' => ['nullable', 'string', 'max:200'],
            'atasan_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'atasan_jabatan_label' => ['nullable', 'string', 'max:200'],
            'ttd_pemohon' => ['required', 'string', 'max:500000'],
            'save_signature' => ['nullable', 'boolean'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'ttd_pemohon.required' => 'Tanda tangan digital pemohon wajib diisi pada kotak tanda tangan.',
            'alamat_tujuan.required' => 'Alamat tujuan selama cuti wajib diisi.',
            'no_hp_selama.required' => 'Nomor HP selama cuti wajib diisi.',
            'dokumen.mimes' => 'Dokumen pendukung harus berupa file PDF.',
            'dokumen.max' => 'Ukuran dokumen PDF maksimal 10 MB.',
        ]);

        $rawSig = trim((string) $validated['ttd_pemohon']);
        $normalizedSig = str_starts_with($rawSig, 'data:image/png;base64,')
            ? $rawSig
            : (str_starts_with($rawSig, 'iVBORw0KGgo') ? 'data:image/png;base64,'.$rawSig : null);
        if (! empty($validated['save_signature']) && $normalizedSig !== null) {
            $request->user()->forceFill(['digital_signature' => $normalizedSig])->save();
        }
        if (empty($pegawai->no_hp_utama) && ! empty($validated['no_hp_selama'])) {
            $pegawai->update(['no_hp_utama' => trim((string) $validated['no_hp_selama'])]);
        }

        $periodeCutiId = PeriodeCuti::query()
            ->whereDate('tanggal_mulai', '<=', $validated['tanggal_mulai'])
            ->whereDate('tanggal_selesai', '>=', $validated['tanggal_selesai'])
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->value('id');

        if ($periodeCutiId === null) {
            $tahun = \Carbon\Carbon::parse($validated['tanggal_mulai'])->year;
            $periodeCutiId = PeriodeCuti::firstOrCreate(
                ['kode' => 'PC-'.$tahun],
                [
                    'nama' => 'Periode Cuti '.$tahun,
                    'tanggal_mulai' => "{$tahun}-01-01",
                    'tanggal_selesai' => "{$tahun}-12-31",
                ]
            )->id;
        }

        // Pastikan jatah cuti otomatis tersedia untuk pegawai di periode ini agar staff tidak terblokir
        $jenisCuti = JenisCuti::query()->find((int) $validated['jenis_cuti_id']);
        if ($jenisCuti && (float) $jenisCuti->standar_cuti > 0 && Schema::hasTable('jatah_cutis')) {
            $kuotaStandar = $jenisCuti->kode === JenisCuti::KODE_TAHUNAN
                ? min((float) PengajuanCutiService::MAX_ANNUAL_CUTI_HARI, (float) $jenisCuti->standar_cuti)
                : (float) $jenisCuti->standar_cuti;
            JatahCuti::firstOrCreate(
                [
                    'pegawai_id' => $pegawai->id,
                    'periode_cuti_id' => $periodeCutiId,
                    'jenis_cuti_id' => $jenisCuti->id,
                ],
                [
                    'jumlah_cuti' => $kuotaStandar,
                ]
            );
        }

        $dokumenPath = $request->hasFile('dokumen')
            ? Storage::disk('local')->putFile("cuti/{$pegawai->id}", $request->file('dokumen'))
            : null;

        try {
            $pengajuanCutiService->submit($pegawai, [
                'periode_cuti_id' => $periodeCutiId,
                'jenis_cuti_id' => $validated['jenis_cuti_id'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'keperluan' => $validated['alasan'],
                'alamat_tujuan' => $validated['alamat_tujuan'],
                'no_hp_selama' => $validated['no_hp_selama'],
                'pengganti_pegawai_id' => $validated['pengganti_pegawai_id'] ?? null,
                'pengganti_jabatan' => $validated['pengganti_jabatan'] ?? null,
                'atasan_user_id' => $validated['atasan_user_id'] ?? null,
                'atasan_jabatan_label' => $validated['atasan_jabatan_label'] ?? null,
                'ttd_pemohon' => $validated['ttd_pemohon'],
                'dokumen_path' => $dokumenPath,
            ]);
        } catch (ValidationException $e) {
            if ($dokumenPath !== null) {
                Storage::disk('local')->delete($dokumenPath);
            }
            throw $e;
        }

        return redirect()->route('portal.cuti')->with('success', 'Pengajuan cuti berhasil dikirim dan menunggu persetujuan.');
    }

    public function cutiDokumen(Request $request, PengajuanCuti $pengajuanCuti): BinaryFileResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $isOwner = $pegawai !== null && (int) $pengajuanCuti->pegawai_id === (int) $pegawai->id;
        $canViewAsApprover = $request->user()->hasPermission('cuti.view');
        if ($canViewAsApprover && ! $isOwner) {
            $scopedUnits = $request->user()->scopedUnitKerjaIds();
            if (is_array($scopedUnits)) {
                $canViewAsApprover = (bool) $pengajuanCuti->pegawai?->belongsToAnyUnitKerja($scopedUnits);
            }
        }
        abort_unless($isOwner || $canViewAsApprover, 403);
        abort_unless(is_string($pengajuanCuti->dokumen_path) && Storage::disk('local')->exists($pengajuanCuti->dokumen_path), 404);

        return response()->file(Storage::disk('local')->path($pengajuanCuti->dokumen_path), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function izin(Request $request): View
    {
        \App\Services\HeaderNotificationService::markPortalSeen($request->user(), 'izin');
        $pegawai = $this->resolvePegawai($request);
        $items = collect();
        $jenisIzins = Schema::hasTable('jenis_izins') ? JenisIzin::query()->orderBy('nama')->get() : collect();

        if ($pegawai && Schema::hasTable('pengajuan_izins')) {
            $items = PengajuanIzin::query()
                ->with(['jenisIzin:id,kode,nama', 'approvalLogs.approver:id,name'])
                ->where('pegawai_id', $pegawai->id)
                ->latest('created_at')
                ->get();
        }

        $digitalCtx = $this->buildDigitalCutiIzinContext($request, $pegawai);

        return view('layouts.pages.portal.cuti-izin', array_merge([
            'pegawai' => $pegawai,
            'tipe' => 'izin',
            'items' => $items,
            'jenisOptions' => $jenisIzins,
        ], $digitalCtx));
    }

    public function izinStore(Request $request, PengajuanIzinService $pengajuanIzinService): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'jenis_izin_id' => ['required', 'exists:jenis_izins,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:2000'],
            'alamat_tujuan' => ['required', 'string', 'max:1000'],
            'no_hp_selama' => ['required', 'string', 'max:30'],
            'pengganti_pegawai_id' => ['nullable', 'integer', 'exists:pegawais,id'],
            'pengganti_jabatan' => ['nullable', 'string', 'max:200'],
            'atasan_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'atasan_jabatan_label' => ['nullable', 'string', 'max:200'],
            'ttd_pemohon' => ['required', 'string', 'max:500000'],
            'save_signature' => ['nullable', 'boolean'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'ttd_pemohon.required' => 'Tanda tangan digital pemohon wajib diisi pada kotak tanda tangan.',
            'alamat_tujuan.required' => 'Alamat tujuan selama izin wajib diisi.',
            'no_hp_selama.required' => 'Nomor HP selama izin wajib diisi.',
            'dokumen.mimes' => 'Dokumen pendukung harus berupa file PDF.',
            'dokumen.max' => 'Ukuran dokumen PDF maksimal 10 MB.',
        ]);

        $rawSig = trim((string) $validated['ttd_pemohon']);
        $normalizedSig = str_starts_with($rawSig, 'data:image/png;base64,')
            ? $rawSig
            : (str_starts_with($rawSig, 'iVBORw0KGgo') ? 'data:image/png;base64,'.$rawSig : null);
        if (! empty($validated['save_signature']) && $normalizedSig !== null) {
            $request->user()->forceFill(['digital_signature' => $normalizedSig])->save();
        }
        if (empty($pegawai->no_hp_utama) && ! empty($validated['no_hp_selama'])) {
            $pegawai->update(['no_hp_utama' => trim((string) $validated['no_hp_selama'])]);
        }

        $dokumenPath = $request->hasFile('dokumen')
            ? Storage::disk('local')->putFile("izin/{$pegawai->id}", $request->file('dokumen'))
            : null;

        try {
            $pengajuanIzinService->submit($pegawai, [
                'jenis_izin_id' => $validated['jenis_izin_id'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'keterangan' => $validated['alasan'],
                'alamat_tujuan' => $validated['alamat_tujuan'],
                'no_hp_selama' => $validated['no_hp_selama'],
                'pengganti_pegawai_id' => $validated['pengganti_pegawai_id'] ?? null,
                'pengganti_jabatan' => $validated['pengganti_jabatan'] ?? null,
                'atasan_user_id' => $validated['atasan_user_id'] ?? null,
                'atasan_jabatan_label' => $validated['atasan_jabatan_label'] ?? null,
                'ttd_pemohon' => $validated['ttd_pemohon'],
                'dokumen_path' => $dokumenPath,
            ]);
        } catch (ValidationException $e) {
            if ($dokumenPath !== null) {
                Storage::disk('local')->delete($dokumenPath);
            }
            throw $e;
        }

        return redirect()->route('portal.izin')->with('success', 'Pengajuan izin berhasil dikirim dan menunggu persetujuan.');
    }

    /**
     * @return array{pemohonJabatan: string, penggantiOptions: \Illuminate\Support\Collection<int, array<string, mixed>>, savedSignature: ?string, holidayDates: array<int, string>}
     */
    private function buildDigitalCutiIzinContext(Request $request, ?Pegawai $pegawai): array
    {
        $otkRows = Schema::hasTable('otk_penempatans')
            ? \App\Models\OtkPenempatan::query()->whereNotNull('user_id')->get(['user_id', 'atasan_user_id', 'jabatan_label'])
            : collect();
        $otkByUser = $otkRows->pluck('jabatan_label', 'user_id')->all();

        $pemohonJabatan = ($pegawai?->user_id && isset($otkByUser[$pegawai->user_id]))
            ? (string) $otkByUser[$pegawai->user_id]
            : ($pegawai?->jabatanStruktural?->nama ?: 'Staff');

        // Auto-detect Atasan Unit (Kepala / Kabid / Dekan) dari OTK — hindari dobel dengan WR II di Kolom 3
        $wr2UserId = $otkRows->first(function ($row): bool {
            $jab = mb_strtolower((string) $row->jabatan_label);

            return str_contains($jab, 'wakil rektor ii') && ! str_contains($jab, 'wakil rektor iii');
        })?->user_id;

        $pemohonOtkRow = $pegawai?->user_id ? $otkRows->firstWhere('user_id', $pegawai->user_id) : null;
        $defaultAtasanUserId = $pemohonOtkRow?->atasan_user_id ? (int) $pemohonOtkRow->atasan_user_id : null;
        if ($defaultAtasanUserId !== null && $wr2UserId !== null && $defaultAtasanUserId === (int) $wr2UserId) {
            $defaultAtasanUserId = $pegawai?->user_id ? (int) $pegawai->user_id : null;
        }
        $defaultAtasanJabatan = $defaultAtasanUserId ? (string) ($otkByUser[$defaultAtasanUserId] ?? '') : '';

        $pejabatOptions = \App\Models\User::query()
            ->whereNotIn('username', ['superadmin', 'admin'])
            ->orderBy('name')
            ->get(['id', 'name', 'username'])
            ->map(fn (\App\Models\User $u): array => [
                'id' => $u->id,
                'nama' => $u->name,
                'jabatan' => (string) ($otkByUser[$u->id] ?? 'Pejabat / Atasan'),
            ]);

        $penggantiOptions = Pegawai::query()
            ->with('jabatanStruktural:id,nama')
            ->when($pegawai, fn ($q) => $q->where('id', '!=', $pegawai->id))
            ->orderBy('nama')
            ->get(['id', 'user_id', 'nip', 'nama', 'jabatan_struktural_id'])
            ->map(fn (Pegawai $p): array => [
                'id' => $p->id,
                'nip' => $p->nip,
                'nama' => $p->nama,
                'jabatan' => ($p->user_id && isset($otkByUser[$p->user_id]))
                    ? (string) $otkByUser[$p->user_id]
                    : ($p->jabatanStruktural?->nama ?: 'Staff'),
            ]);

        $holidayDates = [];
        if (Schema::hasTable('hari_liburs')) {
            $year = (int) now('Asia/Jakarta')->year;
            $liburs = \App\Models\HariLibur::query()
                ->whereYear('tanggal_mulai', '>=', $year)
                ->whereYear('tanggal_mulai', '<=', $year + 1)
                ->get(['tanggal_mulai', 'tanggal_selesai']);
            foreach ($liburs as $l) {
                $cur = $l->tanggal_mulai->copy();
                $end = ($l->tanggal_selesai ?? $l->tanggal_mulai)->copy();
                while ($cur->lte($end)) {
                    $holidayDates[] = $cur->toDateString();
                    $cur->addDay();
                }
            }
        }

        return [
            'pemohonJabatan' => $pemohonJabatan,
            'pemohonAlamat' => trim((string) ($pegawai?->alamat_jalan ?: ($pegawai?->alamat_ktp ?: ''))),
            'pemohonNoHp' => trim((string) ($pegawai?->no_hp_utama ?: ($pegawai?->no_telepon ?: ''))),
            'defaultAtasanUserId' => $defaultAtasanUserId,
            'defaultAtasanJabatan' => $defaultAtasanJabatan,
            'pejabatOptions' => $pejabatOptions,
            'penggantiOptions' => $penggantiOptions,
            'savedSignature' => $request->user()?->digital_signature,
            'holidayDates' => array_values(array_unique($holidayDates)),
        ];
    }

    public function izinDokumen(Request $request, PengajuanIzin $pengajuanIzin): BinaryFileResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $isOwner = $pegawai !== null && (int) $pengajuanIzin->pegawai_id === (int) $pegawai->id;
        $canViewAsApprover = $request->user()->hasPermission('cuti.view');
        if ($canViewAsApprover && ! $isOwner) {
            $scopedUnits = $request->user()->scopedUnitKerjaIds();
            if (is_array($scopedUnits)) {
                $canViewAsApprover = (bool) $pengajuanIzin->pegawai?->belongsToAnyUnitKerja($scopedUnits);
            }
        }
        abort_unless($isOwner || $canViewAsApprover, 403);
        abort_unless(is_string($pengajuanIzin->dokumen_path) && Storage::disk('local')->exists($pengajuanIzin->dokumen_path), 404);

        return response()->file(Storage::disk('local')->path($pengajuanIzin->dokumen_path), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    // =========================================================================
    // PAYROLL SAYA (ESS — SELF SERVICE, STRICTLY SCOPED TO OWN PEGAWAI)
    // =========================================================================
    public function profilGajiSaya(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        $profile = null;
        $basicGaji = null;
        $param = Schema::hasTable('parameter_payrolls') ? ParameterPayroll::current() : null;

        if ($pegawaiIds !== [] && Schema::hasTable('pegawai_payroll_profiles')) {
            $profile = PegawaiPayrollProfile::query()
                ->with([
                    'pegawai.unitKerja:id,nama',
                    'statusPajak:id,kode,nama,kategori_ter',
                    'levelStruktural:id,level,nama,tunjangan_bulanan,koefisien_fungsional',
                    'tunjanganFungsionalDosen:id,kode,nama,tunjangan_dasar',
                    'sumberDana:id,kode,nama',
                ])
                ->whereIn('pegawai_id', $pegawaiIds)
                ->orderByRaw('CASE WHEN gaji_pokok_override IS NOT NULL AND gaji_pokok_override > 0 THEN 0 ELSE 1 END')
                ->orderByDesc('updated_at')
                ->first();

            if ($profile) {
                $basicGaji = $profile->resolvedBasicGaji(
                    now('Asia/Jakarta'),
                    (int) ($param?->maks_masa_kerja_tahun ?? 30)
                );
            }
        }

        return view('layouts.pages.portal.profil-gaji', [
            'pegawai' => $pegawai,
            'profile' => $profile,
            'basicGaji' => $basicGaji,
            'param' => $param,
        ]);
    }

    public function slipGajiIndex(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        $items = collect();

        if ($pegawaiIds !== [] && Schema::hasTable('payroll_items')) {
            $items = PayrollItem::query()
                ->with(['periode', 'sumberDana:id,kode,nama'])
                ->whereIn('pegawai_id', $pegawaiIds)
                ->join('periode_payrolls', 'periode_payrolls.id', '=', 'payroll_items.periode_payroll_id')
                ->orderByDesc('periode_payrolls.tahun')
                ->orderByDesc('periode_payrolls.bulan')
                ->select('payroll_items.*')
                ->get();
        }

        return view('layouts.pages.portal.slip-gaji', [
            'pegawai' => $pegawai,
            'items' => $items,
        ]);
    }

    public function slipGajiShow(Request $request, PayrollItem $item): View
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        abort_unless(in_array((int) $item->pegawai_id, $pegawaiIds, true), 403, 'Anda hanya dapat melihat slip gaji milik sendiri.');

        $item->load(['periode', 'pegawai.bank', 'pegawai.jabatanStruktural', 'pegawai.klasifikasiSdm', 'pegawai.unitKerja', 'pegawai.user', 'sumberDana']);

        return view('layouts.pages.payroll.slip', [
            'item' => $item,
        ]);
    }

    public function pinjamanSaya(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $items = collect();
        $jenisPinjamans = collect();
        if (Schema::hasTable('jenis_pinjamans')) {
            $jenisPinjamans = JenisPinjaman::query()->where('is_active', true)->orderBy('nama')->get();
            if ($jenisPinjamans->isEmpty()) {
                $jenisPinjamans = JenisPinjaman::query()->orderBy('nama')->get();
            }
        }
        $latestThp = 0;
        $existingCicilan = 0;

        if ($pegawai && Schema::hasTable('pinjaman_pegawais')) {
            $withRelations = ['jenisPinjaman:id,kode,nama', 'approvalLogs.approver:id,name'];
            if (Schema::hasTable('pinjaman_pembayarans')) {
                $withRelations[] = 'pembayarans.recorder:id,name';
            }

            $items = PinjamanPegawai::query()
                ->with($withRelations)
                ->where('pegawai_id', $pegawai->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();

            $existingCicilan = (int) $items
                ->whereIn('status', [PinjamanPegawai::STATUS_AKTIF, PinjamanPegawai::STATUS_DIAJUKAN])
                ->filter(fn (PinjamanPegawai $p) => (bool) ($p->potong_gaji ?? true))
                ->sum('cicilan_per_bulan');
        }

        if ($pegawai && Schema::hasTable('payroll_items')) {
            $latestThp = (int) (PayrollItem::query()
                ->where('pegawai_id', $pegawai->id)
                ->latest('id')
                ->value('take_home_pay') ?? 0);
        }

        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        $latestInsentif = 0;
        $avgInsentif = 0;
        if ($pegawaiIds !== [] && Schema::hasTable('insentif_panitias')) {
            $latestInsentif = (int) (InsentifPanitia::query()
                ->whereIn('pegawai_id', $pegawaiIds)
                ->where('status', InsentifPanitia::STATUS_DICAIRKAN)
                ->latest('tanggal_cair')
                ->latest('id')
                ->value('nominal_bruto') ?? 0);

            $avgInsentif = (int) round((float) (InsentifPanitia::query()
                ->whereIn('pegawai_id', $pegawaiIds)
                ->where('status', InsentifPanitia::STATUS_DICAIRKAN)
                ->avg('nominal_bruto') ?? 0));
        }

        return view('layouts.pages.portal.pinjaman', [
            'pegawai' => $pegawai,
            'items' => $items,
            'jenisPinjamans' => $jenisPinjamans,
            'latestThp' => $latestThp,
            'existingCicilan' => $existingCicilan,
            'latestInsentif' => $latestInsentif,
            'avgInsentif' => $avgInsentif,
        ]);
    }

    public function insentifSaya(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        $items = collect();
        $summary = ['count' => 0, 'bruto' => 0, 'potongan' => 0, 'bersih' => 0];

        $hasTahunTable = Schema::hasTable('tahun_insentifs');
        $activeYears = $hasTahunTable ? TahunInsentif::activeYears() : [];

        $tahunParam = $request->query('tahun');
        if ($tahunParam === null) {
            $selectedTahun = ! empty($activeYears) ? (string) $activeYears[0] : 'all';
        } else {
            $selectedTahun = trim((string) $tahunParam);
            if ($selectedTahun !== 'all' && $hasTahunTable && ! in_array((int) $selectedTahun, $activeYears, true)) {
                $selectedTahun = ! empty($activeYears) ? (string) $activeYears[0] : 'all';
            }
        }

        if ($pegawaiIds !== [] && Schema::hasTable('insentif_panitias')) {
            if ($hasTahunTable && empty($activeYears)) {
                $items = collect();
            } else {
                $query = InsentifPanitia::query()
                    ->with('pinjamanPegawai.jenisPinjaman:id,nama')
                    ->whereIn('pegawai_id', $pegawaiIds);

                if ($hasTahunTable && ! empty($activeYears)) {
                    if ($selectedTahun !== 'all' && preg_match('/^\d{4}$/', $selectedTahun)) {
                        $query->where('periode_kode', 'like', "{$selectedTahun}-%");
                    } else {
                        $query->where(function ($q) use ($activeYears): void {
                            foreach ($activeYears as $yr) {
                                $q->orWhere('periode_kode', 'like', "{$yr}-%");
                            }
                        });
                    }
                } elseif ($selectedTahun !== 'all' && preg_match('/^\d{4}$/', $selectedTahun)) {
                    $query->where('periode_kode', 'like', "{$selectedTahun}-%");
                }

                $items = $query
                    ->orderByDesc('tanggal_cair')
                    ->orderByDesc('id')
                    ->get();
            }

            $summary = [
                'count' => $items->count(),
                'bruto' => (int) $items->sum('nominal_bruto'),
                'potongan' => (int) $items->sum('potongan_pinjaman'),
                'bersih' => (int) $items->sum('nominal_bersih'),
            ];
        }

        return view('layouts.pages.portal.insentif', [
            'pegawai' => $pegawai,
            'items' => $items,
            'summary' => $summary,
            'activeYears' => $activeYears,
            'selectedTahun' => $selectedTahun,
        ]);
    }

    public function pinjamanStore(Request $request, ApprovalWorkflowService $workflow): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'jenis_pinjaman_id' => ['required', 'exists:jenis_pinjamans,id'],
            'pokok_pinjaman' => ['required', 'integer', 'min:100000', 'max:500000000'],
            'tenor_bulan' => ['nullable', 'integer', 'min:1', 'max:120'],
            'mulai_potong_periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'potong_gaji' => ['nullable', 'boolean'],
            'potong_insentif' => ['nullable', 'boolean'],
            'catatan' => ['required', 'string', 'max:1000'],
            'komitmen_pembayaran' => ['required', 'string', 'max:1000'],
            'dokumen' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'dokumen.mimes' => 'Dokumen pendukung harus berupa file PDF.',
            'dokumen.max' => 'Ukuran dokumen PDF maksimal 10 MB.',
            'mulai_potong_periode.required' => 'Bulan komitmen mulai pemotongan wajib diisi.',
            'mulai_potong_periode.regex' => 'Format mulai potong harus YYYY-MM (contoh: 2027-01).',
            'komitmen_pembayaran.required' => 'Keterangan komitmen mulai pemotongan wajib diisi.',
        ]);

        $potongGaji = $request->boolean('potong_gaji');
        $potongInsentif = $request->boolean('potong_insentif');
        if (! $potongGaji && ! $potongInsentif) {
            throw ValidationException::withMessages([
                'potong_gaji' => 'Pilih minimal satu sumber pemotongan (Potong Gaji dan/atau Potong Insentif Panitia).',
            ]);
        }

        $jenis = JenisPinjaman::findOrFail((int) $validated['jenis_pinjaman_id']);
        $tenor = isset($validated['tenor_bulan']) && $validated['tenor_bulan'] !== null
            ? (int) $validated['tenor_bulan']
            : max(1, (int) ($jenis->maks_tenor_bulan ?: 12));

        if ($jenis->maks_tenor_bulan && $tenor > (int) $jenis->maks_tenor_bulan) {
            throw ValidationException::withMessages([
                'tenor_bulan' => "Tenor melebihi batas maksimal {$jenis->maks_tenor_bulan} bulan untuk {$jenis->nama}.",
            ]);
        }

        $pokok = (int) $validated['pokok_pinjaman'];
        $bunga = (float) ($jenis->bunga_persen ?? 0);
        $totalDenganBunga = (int) round($pokok * (1 + ($bunga / 100)));
        $cicilan = (int) ceil($totalDenganBunga / $tenor);

        // Validasi agregat batas maksimal 40% dari gaji/THP jika mencentang Potong Gaji
        if ($potongGaji && Schema::hasTable('payroll_items')) {
            $latestThp = (int) (PayrollItem::query()
                ->where('pegawai_id', $pegawai->id)
                ->latest('id')
                ->value('take_home_pay') ?? 0);

            if ($latestThp > 0) {
                $existingGajiCicilan = (int) PinjamanPegawai::query()
                    ->where('pegawai_id', $pegawai->id)
                    ->whereIn('status', [PinjamanPegawai::STATUS_AKTIF, PinjamanPegawai::STATUS_DIAJUKAN])
                    ->where('potong_gaji', true)
                    ->sum('cicilan_per_bulan');

                $maxCicilan = (int) floor($latestThp * (PinjamanPegawai::MAX_GAJI_RATIO_PERSEN / 100));
                if (($existingGajiCicilan + $cicilan) > $maxCicilan) {
                    throw ValidationException::withMessages([
                        'pokok_pinjaman' => 'Total cicilan potong gaji (Rp '.number_format($existingGajiCicilan + $cicilan, 0, ',', '.').'/bln) melebihi batas maksimal 40% dari gaji (Rp '.number_format($maxCicilan, 0, ',', '.').'/bln). Silakan perkecil nominal atau perpanjang tenor.',
                    ]);
                }
            }
        }

        $dokumenPath = $request->hasFile('dokumen')
            ? Storage::disk('local')->putFile("pinjaman/{$pegawai->id}", $request->file('dokumen'))
            : null;

        $stepMeta = $workflow->initialStepMeta(ApprovalWorkflowService::KODE_PINJAMAN);

        PinjamanPegawai::create([
            'pegawai_id' => $pegawai->id,
            'jenis_pinjaman_id' => $jenis->id,
            'tanggal_pinjam' => now('Asia/Jakarta')->toDateString(),
            'mulai_potong_periode' => $validated['mulai_potong_periode'],
            'potong_gaji' => $potongGaji,
            'potong_insentif' => $potongInsentif,
            'pokok_pinjaman' => $pokok,
            'tenor_bulan' => $tenor,
            'cicilan_per_bulan' => $cicilan,
            'total_terbayar' => 0,
            'sisa_pinjaman' => $totalDenganBunga,
            'denda_per_bulan' => (int) ($jenis->denda_per_bulan ?? PinjamanPegawai::DEFAULT_DENDA_PER_BULAN),
            'status' => PinjamanPegawai::STATUS_DIAJUKAN,
            'current_step' => $stepMeta['current_step'],
            'total_steps' => $stepMeta['total_steps'],
            'catatan' => trim(html_entity_decode(strip_tags((string) $validated['catatan']), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'komitmen_pembayaran' => trim(html_entity_decode(strip_tags((string) $validated['komitmen_pembayaran']), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
            'dokumen_path' => $dokumenPath,
        ]);

        return redirect()->route('portal.pinjaman')->with('success', 'Pengajuan pinjaman berhasil dikirim dan menunggu verifikasi Keuangan (Tahap 1/'.$stepMeta['total_steps'].').');
    }

    public function pinjamanDokumen(Request $request, PinjamanPegawai $pinjamanPegawai): BinaryFileResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $user = $request->user();
        $isOwner = $pegawai !== null && (int) $pinjamanPegawai->pegawai_id === (int) $pegawai->id;
        $canViewAsApprover = $user->isSuperAdmin()
            || $user->hasPermission('payroll.view')
            || $user->hasPermission('validasi.view');

        if ($canViewAsApprover && ! $isOwner) {
            $scopedUnits = $user->scopedUnitKerjaIds();
            if (is_array($scopedUnits)) {
                $canViewAsApprover = (bool) $pinjamanPegawai->pegawai?->belongsToAnyUnitKerja($scopedUnits);
            }
        }

        abort_unless($isOwner || $canViewAsApprover, 403);
        abort_unless(is_string($pinjamanPegawai->dokumen_path) && Storage::disk('local')->exists($pinjamanPegawai->dokumen_path), 404);

        return response()->file(Storage::disk('local')->path($pinjamanPegawai->dokumen_path), [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function dokumen(Request $request): View
    {
        $pegawai = $this->resolvePegawai($request);
        $user = $request->user();
        $items = collect();

        if (Schema::hasTable('dokumen_internals')) {
            $items = DokumenInternal::query()
                ->where(function ($q) use ($user, $pegawai): void {
                    $q->where('user_id', $user->id);
                    if ($pegawai) {
                        $q->orWhereHas('penerimas', fn ($pq) => $pq->where('pegawais.id', $pegawai->id));
                    }
                })
                ->latest('tanggal_dokumen')
                ->latest('id')
                ->get();
        }

        return view('layouts.pages.portal.dokumen', [
            'pegawai' => $pegawai,
            'items' => $items,
            'jenisOptions' => DokumenInternal::JENIS_DOKUMEN,
            'menuOptions' => DokumenInternal::MENU_REFERENSI,
            'tingkatOptions' => DokumenInternal::TINGKAT,
        ]);
    }

    public function dokumenStore(Request $request): RedirectResponse
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawai($request);

        $validated = $request->validate([
            'nama_dokumen' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ], [
            'nama_dokumen.required' => 'Nama dokumen wajib diisi.',
            'file.required' => 'File dokumen wajib diunggah.',
            'file.mimes' => 'File dokumen harus berformat PDF, JPG, PNG, DOC, atau DOCX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $uploaded = $request->file('file');
        $filePath = Storage::disk('local')->putFile("dokumen-internal/{$user->id}", $uploaded);
        $fileName = $uploaded->getClientOriginalName();

        $doc = DokumenInternal::create([
            'user_id' => $user->id,
            'no_dokumen' => 'DOC-'.now('Asia/Jakarta')->format('Ymd-His').'-'.$user->id,
            'nama_dokumen' => mb_strtoupper(trim($validated['nama_dokumen']), 'UTF-8'),
            'tanggal_dokumen' => now('Asia/Jakarta')->toDateString(),
            'jenis_dokumen' => DokumenInternal::JENIS_DOKUMEN[0] ?? 'Lainnya',
            'menu_referensi' => DokumenInternal::MENU_REFERENSI[0] ?? 'Penunjang Lain',
            'tingkat' => DokumenInternal::TINGKAT[0] ?? 'Universitas',
            'uraian_singkat' => null,
            'url_dokumen' => null,
            'status_dokumen' => 'Baru',
            'file_path' => $filePath,
            'file_name' => $fileName,
        ]);

        if ($pegawai && Schema::hasTable('dokumen_internal_pegawais')) {
            $doc->penerimas()->syncWithoutDetaching([$pegawai->id]);
        }

        $successMessage = 'Dokumen internal berhasil ditambahkan.';
        if ($pegawai && strtolower((string) $uploaded->getClientOriginalExtension()) === 'pdf') {
            $kkResult = app(\App\Services\KartuKeluargaPdfParserService::class)->syncFromPdf(
                $pegawai,
                Storage::disk('local')->path($filePath),
                (string) $doc->nama_dokumen,
                (string) $fileName,
                (string) $user->name,
            );

            if ($kkResult['is_kk']) {
                if ($kkResult['imported_count'] > 0) {
                    $detailParts = [];
                    if ($kkResult['by_hubungan']['pasangan'] > 0) {
                        $detailParts[] = $kkResult['by_hubungan']['pasangan'].' Pasangan';
                    }
                    if ($kkResult['by_hubungan']['anak'] > 0) {
                        $detailParts[] = $kkResult['by_hubungan']['anak'].' Anak';
                    }
                    if ($kkResult['by_hubungan']['orang_tua'] > 0) {
                        $detailParts[] = $kkResult['by_hubungan']['orang_tua'].' Orang Tua';
                    }
                    $detailText = $detailParts !== [] ? ' ('.implode(', ', $detailParts).')' : '';
                    $successMessage = "Dokumen KK berhasil diunggah dan terbaca otomatis: {$kkResult['imported_count']} data keluarga{$detailText} telah diisi ke menu Keluarga.";
                } elseif (! $kkResult['has_text']) {
                    $successMessage = 'Dokumen KK berhasil diunggah. File PDF berupa hasil scan gambar tanpa teks sehingga tidak dapat dibaca otomatis — silakan unggah PDF e-KK digital atau isi manual di menu Keluarga.';
                }
            }
        }

        return redirect()
            ->route('portal.dokumen')
            ->with('success', $successMessage);
    }

    public function dokumenUpdate(Request $request, DokumenInternal $dokumenInternal): RedirectResponse
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawai($request);
        abort_unless((int) $dokumenInternal->user_id === (int) $user->id, 403, 'Anda hanya dapat mengubah dokumen milik sendiri.');

        if ($dokumenInternal->status_dokumen === 'Disetujui') {
            return redirect()
                ->route('portal.dokumen')
                ->with('error', 'Dokumen yang sudah disetujui tidak dapat diubah.');
        }

        $validated = $request->validate([
            'nama_dokumen' => ['required', 'string', 'max:255'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ], [
            'nama_dokumen.required' => 'Nama dokumen wajib diisi.',
            'file.mimes' => 'File dokumen harus berformat PDF, JPG, PNG, DOC, atau DOCX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $payload = [
            'nama_dokumen' => mb_strtoupper(trim($validated['nama_dokumen']), 'UTF-8'),
        ];

        $oldFilePath = $dokumenInternal->file_path;
        $uploaded = $request->file('file');
        if ($uploaded) {
            $payload['file_path'] = Storage::disk('local')->putFile("dokumen-internal/{$user->id}", $uploaded);
            $payload['file_name'] = $uploaded->getClientOriginalName();
        }

        $dokumenInternal->update($payload);

        if ($uploaded && is_string($oldFilePath) && $oldFilePath !== $dokumenInternal->file_path && Storage::disk('local')->exists($oldFilePath)) {
            Storage::disk('local')->delete($oldFilePath);
        }

        $successMessage = 'Dokumen internal berhasil diperbarui.';
        if ($uploaded && $pegawai && strtolower((string) $uploaded->getClientOriginalExtension()) === 'pdf') {
            $kkResult = app(\App\Services\KartuKeluargaPdfParserService::class)->syncFromPdf(
                $pegawai,
                Storage::disk('local')->path((string) $dokumenInternal->file_path),
                (string) $dokumenInternal->nama_dokumen,
                (string) $dokumenInternal->file_name,
                (string) $user->name,
            );
            if ($kkResult['is_kk'] && $kkResult['imported_count'] > 0) {
                $successMessage = "Dokumen KK berhasil diperbarui dan {$kkResult['imported_count']} data keluarga telah disinkronkan otomatis ke menu Keluarga.";
            }
        }

        return redirect()
            ->route('portal.dokumen')
            ->with('success', $successMessage);
    }

    public function dokumenFile(Request $request, DokumenInternal $dokumenInternal): BinaryFileResponse
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawai($request);

        $isOwner = (int) $dokumenInternal->user_id === (int) $user->id;
        $isRecipient = $pegawai !== null && $dokumenInternal->penerimas()->where('pegawais.id', $pegawai->id)->exists();
        $isAdmin = $user->isSuperAdmin() || $user->hasPermission('pegawai.view');

        abort_unless($isOwner || $isRecipient || $isAdmin, 403);
        abort_unless(is_string($dokumenInternal->file_path) && Storage::disk('local')->exists($dokumenInternal->file_path), 404);

        return response()->file(Storage::disk('local')->path($dokumenInternal->file_path));
    }

    public function dokumenDestroy(Request $request, DokumenInternal $dokumenInternal): RedirectResponse
    {
        $user = $request->user();
        abort_unless((int) $dokumenInternal->user_id === (int) $user->id, 403, 'Anda hanya dapat menghapus dokumen milik sendiri.');

        if ($dokumenInternal->status_dokumen === 'Disetujui') {
            return redirect()
                ->route('portal.dokumen')
                ->with('error', 'Dokumen yang sudah disetujui tidak dapat dihapus.');
        }

        if (is_string($dokumenInternal->file_path) && Storage::disk('local')->exists($dokumenInternal->file_path)) {
            Storage::disk('local')->delete($dokumenInternal->file_path);
        }

        $dokumenInternal->delete();

        return redirect()
            ->route('portal.dokumen')
            ->with('success', 'Dokumen internal berhasil dihapus.');
    }

    public function riwayat(Request $request, string $section = 'monitoring'): View
    {
        $pegawai = $this->resolvePegawai($request);
        $sub = (string) $request->query('sub', '');
        $rows = collect();

        $dosenOnlySections = ['kompetensi', 'pendidikan', 'penelitian', 'pengabdian', 'penunjang'];
        $dosenOnlyKepegawaianSubs = ['homebase', 'fungsional'];
        $activeRoleKode = $request->user()?->activeRole()?->kode;
        if ($activeRoleKode === 'staff' && (in_array($section, $dosenOnlySections, true) || ($section === 'kepegawaian' && in_array($sub, $dosenOnlyKepegawaianSubs, true)))) {
            abort(403, 'Menu ini khusus untuk role Dosen.');
        }

        $titles = [
            'monitoring' => 'Monitoring Data Riwayat',
            'keluarga' => 'Data Keluarga',
            'kepegawaian' => 'Riwayat Kepegawaian',
            'kualifikasi' => 'Riwayat Kualifikasi',
            'kompetensi' => 'Riwayat Kompetensi',
            'pendidikan' => 'Pelaksanaan Pendidikan',
            'penelitian' => 'Pelaksanaan Penelitian',
            'pengabdian' => 'Pelaksanaan Pengabdian',
            'penunjang' => 'Penunjang',
            'pengembangan' => 'Pengembangan Diri',
            'kompensasi' => 'Kompensasi',
        ];

        $sertifikasis = collect();
        $potongans = collect();
        $penghargaans = collect();
        $pelanggarans = collect();
        $jenisPenghargaans = collect();

        if ($pegawai) {
            $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);

            if ($section === 'keluarga' && Schema::hasTable('keluarga_pegawais')) {
                $rows = KeluargaPegawai::query()
                    ->whereIn('pegawai_id', $pegawaiIds)
                    ->when($sub !== '' && array_key_exists($sub, KeluargaPegawai::HUBUNGAN_OPTIONS), fn ($q) => $q->where('hubungan', $sub))
                    ->latest('id')
                    ->get();
            } elseif ($section === 'kepegawaian') {
                $rows = match ($sub) {
                    'pangkat' => Schema::hasTable('riwayat_pangkats') ? RiwayatPangkat::whereIn('pegawai_id', $pegawaiIds)->latest('id')->get() : collect(),
                    'klasifikasi' => Schema::hasTable('riwayat_klasifikasi_sdms') ? RiwayatKlasifikasiSdm::whereIn('pegawai_id', $pegawaiIds)->latest('id')->get() : collect(),
                    'fungsional' => Schema::hasTable('riwayat_jabatan_fungsionals') ? RiwayatJabatanFungsional::whereIn('pegawai_id', $pegawaiIds)->latest('id')->get() : collect(),
                    'struktural' => Schema::hasTable('riwayat_jabatan_strukturals') ? RiwayatJabatanStruktural::whereIn('pegawai_id', $pegawaiIds)->latest('id')->get() : collect(),
                    'hubungan-kerja' => Schema::hasTable('riwayat_hubungan_kerjas') ? RiwayatHubunganKerja::whereIn('pegawai_id', $pegawaiIds)->latest('id')->get() : collect(),
                    default => Schema::hasTable('riwayat_homebases') ? RiwayatHomebase::whereIn('pegawai_id', $pegawaiIds)->latest('id')->get() : collect(),
                };

                if ($sub === 'klasifikasi' && Schema::hasTable('sertifikasi_staffs')) {
                    $sertifikasis = SertifikasiStaff::query()
                        ->whereIn('pegawai_id', $pegawaiIds)
                        ->latest('id')
                        ->get();
                }

                if ($sub === 'hubungan-kerja' && Schema::hasTable('potongan_pegawais')) {
                    $potongans = PotonganPegawai::query()
                        ->whereIn('pegawai_id', $pegawaiIds)
                        ->latest('id')
                        ->get();
                }
            } elseif ($section === 'kualifikasi') {
                $rows = match ($sub) {
                    'diklat' => Schema::hasTable('riwayat_diklats') ? RiwayatDiklat::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    'pekerjaan' => Schema::hasTable('riwayat_pekerjaans') ? RiwayatPekerjaan::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                    default => Schema::hasTable('riwayat_pendidikan_formals') ? RiwayatPendidikanFormal::where('pegawai_id', $pegawai->id)->latest('id')->get() : collect(),
                };
            } elseif ($section === 'pengembangan') {
                $rows = Schema::hasTable('riwayat_diklats')
                    ? RiwayatDiklat::whereIn('pegawai_id', $pegawaiIds)->latest('id')->get()
                    : collect();
                if (Schema::hasTable('sertifikasi_staffs')) {
                    $sertifikasis = SertifikasiStaff::query()
                        ->whereIn('pegawai_id', $pegawaiIds)
                        ->latest('id')
                        ->get();
                }
            } elseif ($section === 'kompensasi') {
                if (Schema::hasTable('riwayat_penghargaans')) {
                    $penghargaans = RiwayatPenghargaan::query()
                        ->with('jenisPenghargaan:id,nama')
                        ->whereIn('pegawai_id', $pegawaiIds)
                        ->latest('tanggal_penghargaan')
                        ->latest('id')
                        ->get();
                }
                if (Schema::hasTable('riwayat_pelanggarans')) {
                    $pelanggarans = RiwayatPelanggaran::query()
                        ->with('jenisPelanggaran:id,nama')
                        ->whereIn('pegawai_id', $pegawaiIds)
                        ->latest('tanggal_pelanggaran')
                        ->latest('id')
                        ->get();
                }
                if (Schema::hasTable('jenis_penghargaans')) {
                    if (JenisPenghargaan::query()->doesntExist()) {
                        foreach ([
                            ['kode' => 'PRS-UNIV', 'nama' => 'Prestasi / Penghargaan Tingkat Universitas'],
                            ['kode' => 'PRS-KOTA', 'nama' => 'Prestasi / Penghargaan Tingkat Kota / Kabupaten'],
                            ['kode' => 'PRS-PROV', 'nama' => 'Prestasi / Penghargaan Tingkat Provinsi'],
                            ['kode' => 'PRS-NAS', 'nama' => 'Prestasi / Penghargaan Tingkat Nasional'],
                            ['kode' => 'PRS-INT', 'nama' => 'Prestasi / Penghargaan Tingkat Internasional'],
                            ['kode' => 'SATYA', 'nama' => 'Penghargaan Masa Kerja / Satyalancana'],
                            ['kode' => 'LAIN', 'nama' => 'Penghargaan / Prestasi Lainnya'],
                        ] as $defaultJenis) {
                            JenisPenghargaan::firstOrCreate(['kode' => $defaultJenis['kode']], ['nama' => $defaultJenis['nama']]);
                        }
                    }

                    $jenisPenghargaans = JenisPenghargaan::query()
                        ->orderBy('nama')
                        ->get(['id', 'nama']);
                }
            } elseif ($section === 'monitoring' && Schema::hasTable('riwayat_pegawais')) {
                $rows = RiwayatPegawai::query()
                    ->with('jenisRiwayat:id,nama')
                    ->where('pegawai_id', $pegawai->id)
                    ->latest('id')
                    ->get();
            }
        }

        $title = $titles[$section] ?? 'Data Riwayat';
        if ($section === 'keluarga' && array_key_exists($sub, KeluargaPegawai::HUBUNGAN_OPTIONS)) {
            $title = 'Data Keluarga — '.KeluargaPegawai::HUBUNGAN_OPTIONS[$sub];
        } elseif ($section === 'kepegawaian' && $sub === 'klasifikasi') {
            $title = 'Klasifikasi Staff & Sertifikasi (BNSP / Lokal)';
        } elseif ($section === 'kepegawaian' && $sub === 'hubungan-kerja') {
            $title = 'Hubungan Kerja, Potongan & Sumbangan';
        } elseif ($section === 'kompensasi') {
            $title = 'Kompensasi (Prestasi / Penghargaan & Pelanggaran)';
        }

        return view('layouts.pages.portal.riwayat', [
            'pegawai' => $pegawai,
            'section' => $section,
            'sub' => $sub,
            'title' => $title,
            'rows' => $rows,
            'sertifikasis' => $sertifikasis,
            'potongans' => $potongans,
            'penghargaans' => $penghargaans,
            'pelanggarans' => $pelanggarans,
            'jenisPenghargaans' => $jenisPenghargaans,
        ]);
    }

    public function sertifikasiStore(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'kategori' => ['required', 'in:bnsp,lokal'],
            'nama_sertifikasi' => ['required', 'string', 'max:200'],
            'lembaga_penerbit' => ['nullable', 'string', 'max:150'],
            'nomor_sertifikat' => ['nullable', 'string', 'max:100'],
            'tanggal_terbit' => ['nullable', 'date'],
            'tanggal_berlaku_sampai' => ['nullable', 'date', 'after_or_equal:tanggal_terbit'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ], [
            'kategori.required' => 'Jenis sertifikasi (BNSP / Lokal) wajib dipilih.',
            'nama_sertifikasi.required' => 'Nama sertifikasi wajib diisi.',
            'file.required' => 'File sertifikat wajib diunggah.',
            'file.mimes' => 'File sertifikat harus berformat PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran file sertifikat maksimal 10 MB.',
        ]);

        $uploaded = $request->file('file');
        $filePath = Storage::disk('local')->putFile("sertifikasi/{$pegawai->id}", $uploaded);

        SertifikasiStaff::create([
            'pegawai_id' => $pegawai->id,
            'kategori' => $validated['kategori'],
            'nama_sertifikasi' => trim($validated['nama_sertifikasi']),
            'lembaga_penerbit' => filled($validated['lembaga_penerbit'] ?? null) ? trim((string) $validated['lembaga_penerbit']) : null,
            'nomor_sertifikat' => filled($validated['nomor_sertifikat'] ?? null) ? trim((string) $validated['nomor_sertifikat']) : null,
            'tanggal_terbit' => $validated['tanggal_terbit'] ?? null,
            'tanggal_berlaku_sampai' => $validated['tanggal_berlaku_sampai'] ?? null,
            'file_path' => $filePath,
            'file_name' => $uploaded->getClientOriginalName(),
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
        ]);

        return redirect()
            ->route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'klasifikasi'])
            ->with('success', 'Sertifikat berhasil diunggah ke Klasifikasi Staff.');
    }

    public function sertifikasiFile(Request $request, SertifikasiStaff $sertifikasiStaff): BinaryFileResponse
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);

        $isOwner = in_array((int) $sertifikasiStaff->pegawai_id, $pegawaiIds, true);
        $isAdmin = $user->isSuperAdmin() || $user->hasPermission('pegawai.view');

        abort_unless($isOwner || $isAdmin, 403);
        abort_unless(is_string($sertifikasiStaff->file_path) && Storage::disk('local')->exists($sertifikasiStaff->file_path), 404);

        return response()->file(Storage::disk('local')->path($sertifikasiStaff->file_path));
    }

    public function sertifikasiDestroy(Request $request, SertifikasiStaff $sertifikasiStaff): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        abort_unless(in_array((int) $sertifikasiStaff->pegawai_id, $pegawaiIds, true), 403, 'Anda hanya dapat menghapus sertifikat milik sendiri.');

        $sertifikasiStaff->delete();

        return redirect()
            ->route('portal.riwayat', ['section' => 'kepegawaian', 'sub' => 'klasifikasi'])
            ->with('success', 'Sertifikat berhasil dihapus.');
    }

    public function penghargaanStore(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $request->validate([
            'jenis_penghargaan_id' => ['required', 'integer', 'exists:jenis_penghargaans,id'],
            'nama_penghargaan' => ['required', 'string', 'max:2000'],
            'tanggal_penghargaan' => ['required', 'date'],
            'no_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file_penghargaan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'jenis_penghargaan_id.required' => 'Jenis penghargaan wajib dipilih.',
            'nama_penghargaan.required' => 'Nama prestasi / penghargaan wajib diisi.',
            'tanggal_penghargaan.required' => 'Tanggal penghargaan wajib diisi.',
            'file_penghargaan.mimes' => 'File bukti harus berformat PDF, JPG, atau PNG.',
            'file_penghargaan.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $cleanNama = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $validated['nama_penghargaan']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($cleanNama === '') {
            throw ValidationException::withMessages([
                'nama_penghargaan' => 'Nama prestasi / penghargaan wajib diisi.',
            ]);
        }

        $filePath = null;
        if ($request->hasFile('file_penghargaan')) {
            $filePath = $request->file('file_penghargaan')->store('penghargaan', 'public');
        }

        $penghargaan = RiwayatPenghargaan::create([
            'pegawai_id' => $pegawai->id,
            'jenis_penghargaan_id' => (int) $validated['jenis_penghargaan_id'],
            'nama_penghargaan' => mb_substr($cleanNama, 0, 255),
            'tanggal_penghargaan' => $validated['tanggal_penghargaan'],
            'no_sk' => filled($validated['no_sk'] ?? null) ? trim((string) $validated['no_sk']) : null,
            'tanggal_sk' => $validated['tanggal_sk'] ?? null,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
            'file_penghargaan' => $filePath,
        ]);

        ActivityLog::record(
            $request->user(),
            'system',
            'Menambahkan Prestasi / Penghargaan Mandiri',
            "Menambahkan {$penghargaan->nama_penghargaan} untuk {$pegawai->nama}.",
            'success',
        );

        return redirect()
            ->route('portal.riwayat', ['section' => 'kompensasi'])
            ->with('success', 'Prestasi / Penghargaan berhasil ditambahkan dan otomatis tersinkron ke data SDM.');
    }

    public function penghargaanUpdate(Request $request, RiwayatPenghargaan $riwayatPenghargaan): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        abort_unless(in_array((int) $riwayatPenghargaan->pegawai_id, $pegawaiIds, true), 403, 'Anda hanya dapat mengubah prestasi milik sendiri.');

        $validated = $request->validate([
            'jenis_penghargaan_id' => ['required', 'integer', 'exists:jenis_penghargaans,id'],
            'nama_penghargaan' => ['required', 'string', 'max:2000'],
            'tanggal_penghargaan' => ['required', 'date'],
            'no_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'file_penghargaan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'jenis_penghargaan_id.required' => 'Jenis penghargaan wajib dipilih.',
            'nama_penghargaan.required' => 'Nama prestasi / penghargaan wajib diisi.',
            'tanggal_penghargaan.required' => 'Tanggal penghargaan wajib diisi.',
            'file_penghargaan.mimes' => 'File bukti harus berformat PDF, JPG, atau PNG.',
            'file_penghargaan.max' => 'Ukuran file bukti maksimal 5 MB.',
        ]);

        $cleanNama = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $validated['nama_penghargaan']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
        if ($cleanNama === '') {
            throw ValidationException::withMessages([
                'nama_penghargaan' => 'Nama prestasi / penghargaan wajib diisi.',
            ]);
        }

        $previousFile = $riwayatPenghargaan->file_penghargaan;
        $payload = [
            'jenis_penghargaan_id' => (int) $validated['jenis_penghargaan_id'],
            'nama_penghargaan' => mb_substr($cleanNama, 0, 255),
            'tanggal_penghargaan' => $validated['tanggal_penghargaan'],
            'no_sk' => filled($validated['no_sk'] ?? null) ? trim((string) $validated['no_sk']) : null,
            'tanggal_sk' => $validated['tanggal_sk'] ?? null,
            'keterangan' => filled($validated['keterangan'] ?? null) ? trim((string) $validated['keterangan']) : null,
        ];

        if ($request->hasFile('file_penghargaan')) {
            $payload['file_penghargaan'] = $request->file('file_penghargaan')->store('penghargaan', 'public');
        }

        $riwayatPenghargaan->update($payload);

        if ($request->hasFile('file_penghargaan') && $previousFile !== null) {
            Storage::disk('public')->delete($previousFile);
        }

        return redirect()
            ->route('portal.riwayat', ['section' => 'kompensasi'])
            ->with('success', 'Prestasi / Penghargaan berhasil diperbarui.');
    }

    public function penghargaanDestroy(Request $request, RiwayatPenghargaan $riwayatPenghargaan): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        abort_unless(in_array((int) $riwayatPenghargaan->pegawai_id, $pegawaiIds, true), 403, 'Anda hanya dapat menghapus prestasi milik sendiri.');

        $file = $riwayatPenghargaan->file_penghargaan;
        $riwayatPenghargaan->delete();

        if ($file !== null) {
            Storage::disk('public')->delete($file);
        }

        return redirect()
            ->route('portal.riwayat', ['section' => 'kompensasi'])
            ->with('success', 'Prestasi / Penghargaan berhasil dihapus.');
    }

    public function penghargaanFile(Request $request, RiwayatPenghargaan $riwayatPenghargaan): BinaryFileResponse
    {
        $user = $request->user();
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);

        $isOwner = in_array((int) $riwayatPenghargaan->pegawai_id, $pegawaiIds, true);
        $isAdmin = $user->isSuperAdmin() || $user->hasPermission('pegawai.view');

        abort_unless($isOwner || $isAdmin, 403);
        abort_unless(is_string($riwayatPenghargaan->file_penghargaan) && Storage::disk('public')->exists($riwayatPenghargaan->file_penghargaan), 404);

        return response()->file(Storage::disk('public')->path($riwayatPenghargaan->file_penghargaan));
    }

    public function keluargaStore(Request $request): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        abort_unless($pegawai !== null, 403, 'Akun Anda belum tertaut ke data pegawai.');

        $validated = $this->validateKeluarga($request);

        KeluargaPegawai::create([
            'pegawai_id' => $pegawai->id,
            'hubungan' => $validated['hubungan'],
            'nama' => trim($validated['nama']),
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tempat_lahir' => filled($validated['tempat_lahir'] ?? null) ? trim((string) $validated['tempat_lahir']) : null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'kartu_nikah' => $validated['hubungan'] === KeluargaPegawai::HUBUNGAN_PASANGAN && filled($validated['kartu_nikah'] ?? null)
                ? trim((string) $validated['kartu_nikah'])
                : null,
            'status_hubungan' => filled($validated['status_hubungan'] ?? null) ? trim((string) $validated['status_hubungan']) : null,
            'pekerjaan' => filled($validated['pekerjaan'] ?? null) ? trim((string) $validated['pekerjaan']) : null,
            'tanggal_diajukan' => now('Asia/Jakarta')->toDateString(),
            'status' => KeluargaPegawai::STATUS_DISETUJUI,
        ]);

        $label = KeluargaPegawai::HUBUNGAN_OPTIONS[$validated['hubungan']] ?? 'Keluarga';

        return redirect()
            ->route('portal.riwayat', ['section' => 'keluarga', 'sub' => $validated['hubungan']])
            ->with('success', "Data {$label} berhasil ditambahkan.");
    }

    public function keluargaUpdate(Request $request, KeluargaPegawai $keluargaPegawai): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        abort_unless(in_array((int) $keluargaPegawai->pegawai_id, $pegawaiIds, true), 403, 'Anda hanya dapat mengubah data keluarga milik sendiri.');

        $validated = $this->validateKeluarga($request);

        $keluargaPegawai->update([
            'hubungan' => $validated['hubungan'],
            'nama' => trim($validated['nama']),
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'tempat_lahir' => filled($validated['tempat_lahir'] ?? null) ? trim((string) $validated['tempat_lahir']) : null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'kartu_nikah' => $validated['hubungan'] === KeluargaPegawai::HUBUNGAN_PASANGAN && filled($validated['kartu_nikah'] ?? null)
                ? trim((string) $validated['kartu_nikah'])
                : null,
            'status_hubungan' => filled($validated['status_hubungan'] ?? null) ? trim((string) $validated['status_hubungan']) : null,
            'pekerjaan' => filled($validated['pekerjaan'] ?? null) ? trim((string) $validated['pekerjaan']) : null,
            'status' => KeluargaPegawai::STATUS_DISETUJUI,
            'catatan_validasi' => null,
        ]);

        $label = KeluargaPegawai::HUBUNGAN_OPTIONS[$validated['hubungan']] ?? 'Keluarga';

        return redirect()
            ->route('portal.riwayat', ['section' => 'keluarga', 'sub' => $validated['hubungan']])
            ->with('success', "Data {$label} berhasil diperbarui.");
    }

    public function keluargaDestroy(Request $request, KeluargaPegawai $keluargaPegawai): RedirectResponse
    {
        $pegawai = $this->resolvePegawai($request);
        $pegawaiIds = $this->resolvePegawaiIds($request, $pegawai);
        abort_unless(in_array((int) $keluargaPegawai->pegawai_id, $pegawaiIds, true), 403, 'Anda hanya dapat menghapus data keluarga milik sendiri.');

        $hubungan = $keluargaPegawai->hubungan;
        $keluargaPegawai->delete();

        return redirect()
            ->route('portal.riwayat', ['section' => 'keluarga', 'sub' => $hubungan])
            ->with('success', 'Data keluarga berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateKeluarga(Request $request): array
    {
        return $request->validate([
            'hubungan' => ['required', 'in:pasangan,anak,orang_tua'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'kartu_nikah' => ['nullable', 'string', 'max:80'],
            'status_hubungan' => ['nullable', 'string', 'max:60'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
        ], [
            'hubungan.required' => 'Hubungan keluarga wajib dipilih.',
            'nama.required' => 'Nama anggota keluarga wajib diisi.',
            'jenis_kelamin.required' => 'Jenis kelamin wajib dipilih.',
        ]);
    }
}
