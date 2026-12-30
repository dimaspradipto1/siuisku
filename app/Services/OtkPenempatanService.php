<?php

namespace App\Services;

use App\Models\JenisJabatanStruktural;
use App\Models\Modul;
use App\Models\OtkPenempatan;
use App\Models\OtkSetting;
use App\Models\Pegawai;
use App\Models\Role;
use App\Models\UnitKerja;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class OtkPenempatanService
{
    private const PROTECTED_USERNAMES = ['superadmin', 'admin', 'dimas', 'rusdi'];

    /**
     * Daftar preset struktur bagian OTK untuk dropdown Tambah Pengguna OTK.
     *
     * @return array<int, array{key: string, label: string, group_no: int, unit_label: string, tanggung_jawab: ?string, koordinasi: ?string, unsur_pelaksana: ?string, default_unit_kode: string}>
     */
    public function sectionPresets(): array
    {
        return [
            [
                'key' => 'pimpinan',
                'label' => '1. Pimpinan Universitas Ibnu Sina (UIS)',
                'group_no' => 1,
                'unit_label' => 'PIMPINAN UNIVERSITAS IBNU SINA (UIS)',
                'tanggung_jawab' => null,
                'koordinasi' => null,
                'unsur_pelaksana' => null,
                'default_unit_kode' => '171033',
            ],
            [
                'key' => 'baak',
                'label' => '1. Rektorat — WR I — Unsur Pelaksana Administrasi (BAAK)',
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR I',
                'unsur_pelaksana' => 'UNSUR PELAKSANA ADMINISTRASI',
                'default_unit_kode' => 'BAAK',
            ],
            [
                'key' => 'perpus',
                'label' => '1. Rektorat — WR I — Perpustakaan',
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR I',
                'unsur_pelaksana' => 'PERPUSTAKAAN',
                'default_unit_kode' => 'PERPUS',
            ],
            [
                'key' => 'bauk',
                'label' => '1. Rektorat — WR II — Unsur Pelaksana Administrasi (BAUK)',
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR II',
                'unsur_pelaksana' => 'UNSUR PELAKSANA ADMINISTRASI',
                'default_unit_kode' => 'BAUK',
            ],
            [
                'key' => 'lpti',
                'label' => '1. Rektorat — WR II — UPT Teknik Informasi dan Komunikasi (LPTI)',
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR II',
                'unsur_pelaksana' => 'UPT TEKNIK INFORMASI DAN KOMUNIKASI',
                'default_unit_kode' => 'LPTI',
            ],
            [
                'key' => 'bkakp',
                'label' => '1. Rektorat — WR III — Unsur Pelaksana Administrasi (BKAKP)',
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR III',
                'unsur_pelaksana' => 'UNSUR PELAKSANA ADMINISTRASI',
                'default_unit_kode' => 'BKAKP',
            ],
            [
                'key' => 'lppm',
                'label' => '1. Rektorat — LPPM — Lembaga Penelitian & Pengabdian Masyarakat',
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'LPPM',
                'unsur_pelaksana' => 'LEMBAGA PENELITIAN DAN PENGABDIAN KEPADA MASYARAKAT',
                'default_unit_kode' => 'LPPM',
            ],
            [
                'key' => 'lpmi',
                'label' => '1. Rektorat — LPMI — Sistem Penjaminan Mutu Internal',
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'LPMI',
                'unsur_pelaksana' => 'SISTEM PENJAMINAN MUTU INTERNAL',
                'default_unit_kode' => 'LPMI',
            ],
            [
                'key' => 'feb_pimpinan',
                'label' => '2. Fakultas Ekonomi dan Bisnis — Tanggung Jawab ke Rektor (Dekanat)',
                'group_no' => 2,
                'unit_label' => 'FAKULTAS EKONOMI DAN BISNIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'TANGGUNG JAWAB KE REKTOR',
                'unsur_pelaksana' => 'PELAKSANA AKADEMIK',
                'default_unit_kode' => 'FEB',
            ],
            [
                'key' => 'feb',
                'label' => '2. Fakultas Ekonomi dan Bisnis — Unsur Pelaksana Akademik',
                'group_no' => 2,
                'unit_label' => 'FAKULTAS EKONOMI DAN BISNIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'KOORDINASI MELALUI WAKIL REKTOR I',
                'unsur_pelaksana' => 'UNSUR PELAKSANA AKADEMIK',
                'default_unit_kode' => 'FEB',
            ],
            [
                'key' => 'fst_pimpinan',
                'label' => '3. Fakultas Sains dan Teknologi — Tanggung Jawab ke Rektor (Dekanat)',
                'group_no' => 3,
                'unit_label' => 'FAKULTAS SAINS DAN TEKNOLOGI',
                'tanggung_jawab' => null,
                'koordinasi' => 'TANGGUNG JAWAB KE REKTOR',
                'unsur_pelaksana' => 'PELAKSANA AKADEMIK',
                'default_unit_kode' => 'FST',
            ],
            [
                'key' => 'fst',
                'label' => '3. Fakultas Sains dan Teknologi — Unsur Pelaksana Akademik',
                'group_no' => 3,
                'unit_label' => 'FAKULTAS SAINS DAN TEKNOLOGI',
                'tanggung_jawab' => null,
                'koordinasi' => 'KOORDINASI MELALUI WAKIL REKTOR I',
                'unsur_pelaksana' => 'UNSUR PELAKSANA AKADEMIK',
                'default_unit_kode' => 'FST',
            ],
            [
                'key' => 'fikes_pimpinan',
                'label' => '4. Fakultas Ilmu Kesehatan — Tanggung Jawab ke Rektor (Dekanat)',
                'group_no' => 4,
                'unit_label' => 'FAKULTAS ILMU KESEHATAN',
                'tanggung_jawab' => null,
                'koordinasi' => 'TANGGUNG JAWAB KE REKTOR',
                'unsur_pelaksana' => 'PELAKSANA AKADEMIK',
                'default_unit_kode' => 'FIKES',
            ],
            [
                'key' => 'fikes',
                'label' => '4. Fakultas Ilmu Kesehatan — Unsur Pelaksana Akademik',
                'group_no' => 4,
                'unit_label' => 'FAKULTAS ILMU KESEHATAN',
                'tanggung_jawab' => null,
                'koordinasi' => 'KOORDINASI MELALUI WAKIL REKTOR I',
                'unsur_pelaksana' => 'UNSUR PELAKSANA AKADEMIK',
                'default_unit_kode' => 'FIKES',
            ],
        ];
    }

    /**
     * Inisialisasi otomatis tabel OTK dari data UserRole / Pegawai jika masih kosong.
     */
    public function ensureInitialized(): void
    {
        if (! Schema::hasTable('otk_penempatans')) {
            return;
        }

        if (Schema::hasTable('otk_settings')) {
            OtkSetting::current();
        }

        if (OtkPenempatan::query()->exists()) {
            $this->normalizeOfficialColumnLabels();

            return;
        }

        $this->rebuildFromCurrentUserRoles();
    }

    /**
     * Rapikan label kolom kiri (LPPM, LPMI, dan Dekanat vs Unsur Pelaksana Akademik)
     * agar persis sesuai dokumen resmi OTK 2024-2029 tanpa mengubah urutan/susunan staf.
     */
    public function normalizeOfficialColumnLabels(): void
    {
        OtkPenempatan::query()
            ->where('unsur_pelaksana', 'LEMBAGA PENELITIAN DAN PENGABDIAN KEPADA MASYARAKAT')
            ->where('koordinasi', '!=', 'LPPM')
            ->update(['koordinasi' => 'LPPM', 'tanggung_jawab' => null]);

        OtkPenempatan::query()
            ->where('unsur_pelaksana', 'SISTEM PENJAMINAN MUTU INTERNAL')
            ->where('koordinasi', '!=', 'LPMI')
            ->update(['koordinasi' => 'LPMI', 'tanggung_jawab' => null]);

        $facultyRows = OtkPenempatan::query()
            ->whereIn('group_no', [2, 3, 4])
            ->where(function ($q): void {
                $q->whereNotNull('tanggung_jawab')
                    ->orWhere(function ($q2): void {
                        $q2->where('unsur_pelaksana', 'UNSUR PELAKSANA AKADEMIK')
                            ->where(function ($q3): void {
                                $q3->where('jabatan_label', 'like', 'Dekan%')
                                    ->orWhere('jabatan_label', 'like', 'Wakil Dekan%');
                            });
                    });
            })
            ->get(['id', 'jabatan_label', 'koordinasi', 'unsur_pelaksana', 'tanggung_jawab']);

        foreach ($facultyRows as $row) {
            $jab = mb_strtolower(trim((string) $row->jabatan_label));
            $isDekanat = str_starts_with($jab, 'dekan') || str_starts_with($jab, 'wakil dekan');

            $targetKoord = $isDekanat ? 'TANGGUNG JAWAB KE REKTOR' : 'KOORDINASI MELALUI WAKIL REKTOR I';
            $targetUnsur = $isDekanat ? 'PELAKSANA AKADEMIK' : 'UNSUR PELAKSANA AKADEMIK';

            if ($row->koordinasi !== $targetKoord || $row->unsur_pelaksana !== $targetUnsur || $row->tanggung_jawab !== null) {
                $row->update([
                    'tanggung_jawab' => null,
                    'koordinasi' => $targetKoord,
                    'unsur_pelaksana' => $targetUnsur,
                ]);
            }
        }
    }

    /**
     * Bangun ulang daftar OTK dari plotting user_roles & data pegawai saat ini.
     */
    public function rebuildFromCurrentUserRoles(): int
    {
        $unitsById = UnitKerja::query()->get()->keyBy('id');
        $jabatansById = JenisJabatanStruktural::query()->get()->keyBy('id');

        // Ambil plotting yang memiliki jabatan struktural atau unit kerja (prioritaskan jabatan struktural)
        $userRoles = UserRole::query()
            ->with(['user', 'role', 'unitKerja', 'jenisJabatanStruktural'])
            ->whereHas('user')
            ->get();

        // Kelompokkan per user_id agar 1 user tampil pada posisi OTK utamanya (prioritaskan yang punya jabatan struktural)
        $bestPlotByUser = [];
        foreach ($userRoles as $ur) {
            $uid = (int) $ur->user_id;
            if (! $ur->user) {
                continue;
            }
            if (in_array(strtolower((string) $ur->user->username), ['superadmin', 'admin'], true)) {
                continue;
            }

            $score = ($ur->jenis_jabatan_struktural_id ? 100 : 0)
                + ($ur->unit_kerja_id ? 20 : 0)
                + (in_array($ur->role?->kode, ['pimpinan_universitas', 'pimpinan_fakultas', 'kepala_lembaga', 'kabid_sdm', 'kepala_bidang', 'pimpinan_prodi'], true) ? 50 : 0);

            if (! isset($bestPlotByUser[$uid]) || $score > $bestPlotByUser[$uid]['score']) {
                $bestPlotByUser[$uid] = ['plot' => $ur, 'score' => $score];
            }
        }

        $entries = [];
        foreach ($bestPlotByUser as $item) {
            /** @var UserRole $plot */
            $plot = $item['plot'];
            $unit = $plot->unitKerja ?? ($plot->unit_kerja_id ? $unitsById->get($plot->unit_kerja_id) : null);
            $jabatan = $plot->jenisJabatanStruktural ?? ($plot->jenis_jabatan_struktural_id ? $jabatansById->get($plot->jenis_jabatan_struktural_id) : null);

            $bucket = $this->resolveSectionBucket($unit, $jabatan, $unitsById);
            $jabatanLabel = $jabatan?->nama ?: ($plot->role?->nama ?: 'Staff');
            $rankInSection = $this->jabatanPriority($jabatan?->kode, $jabatanLabel);

            $entries[] = [
                'section_order' => $bucket['section_order'],
                'rank_in_section' => $rankInSection,
                'name_sort' => mb_strtolower((string) $plot->user->name),
                'group_no' => $bucket['group_no'],
                'unit_label' => $bucket['unit_label'],
                'tanggung_jawab' => $bucket['tanggung_jawab'],
                'koordinasi' => $bucket['koordinasi'],
                'unsur_pelaksana' => $bucket['unsur_pelaksana'],
                'jabatan_label' => $jabatanLabel,
                'user_id' => $plot->user_id,
                'unit_kerja_id' => $unit?->id,
                'jenis_jabatan_struktural_id' => $jabatan?->id,
            ];
        }

        usort($entries, static function (array $a, array $b): int {
            return [$a['section_order'], $a['rank_in_section'], $a['name_sort']]
                <=> [$b['section_order'], $b['rank_in_section'], $b['name_sort']];
        });

        DB::transaction(function () use ($entries): void {
            OtkPenempatan::query()->delete();
            $now = now();
            $rows = [];
            foreach ($entries as $idx => $entry) {
                $rows[] = [
                    'group_no' => $entry['group_no'],
                    'unit_label' => $entry['unit_label'],
                    'tanggung_jawab' => $entry['tanggung_jawab'],
                    'koordinasi' => $entry['koordinasi'],
                    'unsur_pelaksana' => $entry['unsur_pelaksana'],
                    'jabatan_label' => $entry['jabatan_label'],
                    'user_id' => $entry['user_id'],
                    'atasan_user_id' => null,
                    'unit_kerja_id' => $entry['unit_kerja_id'],
                    'jenis_jabatan_struktural_id' => $entry['jenis_jabatan_struktural_id'],
                    'urutan' => $idx + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rows !== []) {
                OtkPenempatan::query()->insert($rows);
            }
        });

        $this->syncStandardRelations(false);

        return count($entries);
    }

    /**
     * Sinkronkan relasi atasan langsung secara otomatis berdasarkan hirarki OTK
     * dan (opsional) sinkronkan Unit Kerja & Jabatan ke tabel Pegawai & UserRole.
     *
     * @return array{total: int, with_supervisor: int, synced_profiles: int}
     */
    public function syncStandardRelations(bool $syncProfiles = true): array
    {
        $rows = OtkPenempatan::query()
            ->with(['user', 'unitKerja', 'jenisJabatanStruktural'])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        // Cari tokoh pimpinan utama sebagai anchor atasan langsung
        $rektorId = null;
        $wrIds = [1 => null, 2 => null, 3 => null];
        $sectionHeads = []; // key => user_id (Ka. Biro / Ka. Lembaga / Dekan)

        foreach ($rows as $row) {
            if (! $row->user_id) {
                continue;
            }
            $jab = mb_strtolower($row->jabatan_label);
            $kode = strtoupper((string) ($row->jenisJabatanStruktural?->kode ?? ''));

            if ($kode === 'R' || $jab === 'rektor') {
                $rektorId = $row->user_id;
            } elseif ($kode === 'WR1' || str_contains($jab, 'wakil rektor i') && ! str_contains($jab, 'wakil rektor ii') && ! str_contains($jab, 'wakil rektor iii')) {
                $wrIds[1] = $row->user_id;
            } elseif ($kode === 'WR2' || str_contains($jab, 'wakil rektor ii') && ! str_contains($jab, 'wakil rektor iii')) {
                $wrIds[2] = $row->user_id;
            } elseif ($kode === 'WR3' || str_contains($jab, 'wakil rektor iii')) {
                $wrIds[3] = $row->user_id;
            }

            $secKey = $this->sectionKey($row);
            if (! isset($sectionHeads[$secKey]) && $this->isSectionHead($kode, $jab)) {
                $sectionHeads[$secKey] = $row->user_id;
            }
        }

        $withSupervisor = 0;
        $syncedProfiles = 0;
        $simpegModulId = Modul::where('kode', 'simpeg')->value('id') ?? Modul::value('id');

        DB::transaction(function () use ($rows, $rektorId, $wrIds, $sectionHeads, $syncProfiles, $simpegModulId, &$withSupervisor, &$syncedProfiles): void {
            foreach ($rows as $row) {
                $jab = mb_strtolower($row->jabatan_label);
                $kode = strtoupper((string) ($row->jenisJabatanStruktural?->kode ?? ''));
                $secKey = $this->sectionKey($row);

                $atasanId = null;
                if ($row->user_id) {
                    if ($kode === 'R' || $jab === 'rektor') {
                        $atasanId = null; // Rektor adalah pimpinan tertinggi
                    } elseif (in_array($kode, ['WR1', 'WR2', 'WR3'], true) || str_starts_with($jab, 'wakil rektor') || str_contains($jab, 'senat') || str_starts_with($jab, 'dekan')) {
                        $atasanId = $rektorId;
                    } elseif ($this->isSectionHead($kode, $jab)) {
                        if (str_contains(mb_strtoupper((string) $row->koordinasi), 'WAKIL REKTOR III')) {
                            $atasanId = $wrIds[3] ?? $rektorId;
                        } elseif (str_contains(mb_strtoupper((string) $row->koordinasi), 'WAKIL REKTOR II')) {
                            $atasanId = $wrIds[2] ?? $rektorId;
                        } else {
                            $atasanId = $wrIds[1] ?? $rektorId;
                        }
                    } else {
                        $atasanId = $sectionHeads[$secKey]
                            ?? (str_contains(mb_strtoupper((string) $row->koordinasi), 'WAKIL REKTOR III') ? ($wrIds[3] ?? $rektorId)
                                : (str_contains(mb_strtoupper((string) $row->koordinasi), 'WAKIL REKTOR II') ? ($wrIds[2] ?? $rektorId)
                                    : ($wrIds[1] ?? $rektorId)));
                    }

                    if ($atasanId === $row->user_id) {
                        $atasanId = $rektorId !== $row->user_id ? $rektorId : null;
                    }
                }

                if ($row->atasan_user_id !== $atasanId) {
                    $row->update(['atasan_user_id' => $atasanId]);
                }

                if ($atasanId !== null) {
                    $withSupervisor++;
                }

                if ($syncProfiles && $row->user_id && $row->user) {
                    if (in_array(strtolower((string) $row->user->username), self::PROTECTED_USERNAMES, true)) {
                        continue;
                    }

                    $pegawai = Pegawai::query()->where('user_id', $row->user_id)->first();
                    if ($pegawai) {
                        $updates = [];
                        if ($row->unit_kerja_id && (int) $pegawai->unit_kerja_id !== (int) $row->unit_kerja_id) {
                            $updates['unit_kerja_id'] = $row->unit_kerja_id;
                        }
                        if ($row->jenis_jabatan_struktural_id && (int) $pegawai->jenis_jabatan_struktural_id !== (int) $row->jenis_jabatan_struktural_id) {
                            $updates['jenis_jabatan_struktural_id'] = $row->jenis_jabatan_struktural_id;
                        }
                        if ($updates !== []) {
                            $pegawai->update($updates);
                            $syncedProfiles++;
                        }
                    }

                    if ($simpegModulId && $row->unit_kerja_id) {
                        $roleId = Role::where('kode', 'staff')->value('id');
                        if ($roleId) {
                            UserRole::firstOrCreate([
                                'user_id' => $row->user_id,
                                'modul_id' => $simpegModulId,
                                'role_id' => $roleId,
                                'unit_kerja_id' => $row->unit_kerja_id,
                                'jenis_jabatan_struktural_id' => $row->jenis_jabatan_struktural_id,
                            ]);
                        }
                    }
                }
            }
        });

        return [
            'total' => $rows->count(),
            'with_supervisor' => $withSupervisor,
            'synced_profiles' => $syncedProfiles,
        ];
    }

    /**
     * Susun data baris OTK lengkap dengan informasi rowspan untuk 5 kolom kiri.
     *
     * @return array{rows: array<int, array<string, mixed>>, stats: array{aktif: int, atasan: int, belum: int}}
     */
    public function buildMatrixData(): array
    {
        $items = OtkPenempatan::query()
            ->with(['user:id,name,username', 'atasan:id,name', 'unitKerja:id,kode,nama', 'jenisJabatanStruktural:id,kode,nama'])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->values();

        $count = $items->count();
        $matrix = [];

        for ($i = 0; $i < $count; $i++) {
            $item = $items[$i];
            $matrix[$i] = [
                'model' => $item,
                'no_span' => 0,
                'unit_span' => 0,
                'tj_span' => 0,
                'koord_span' => 0,
                'unsur_span' => 0,
            ];
        }

        // Hitung rowspan per kolom secara berurutan (consecutive runs)
        $computeSpans = static function (array &$matrix, Collection $items, string $spanKey, callable $keyFn): void {
            $n = $items->count();
            $i = 0;
            while ($i < $n) {
                $currentKey = $keyFn($items[$i]);
                $j = $i + 1;
                while ($j < $n && $keyFn($items[$j]) === $currentKey) {
                    $j++;
                }
                $matrix[$i][$spanKey] = $j - $i;
                $i = $j;
            }
        };

        $computeSpans($matrix, $items, 'no_span', fn (OtkPenempatan $r): string => (string) $r->group_no);
        $computeSpans($matrix, $items, 'unit_span', fn (OtkPenempatan $r): string => $r->group_no.'|'.$r->unit_label);
        $computeSpans($matrix, $items, 'tj_span', fn (OtkPenempatan $r): string => $r->group_no.'|'.$r->unit_label.'|'.($r->tanggung_jawab ?? ''));
        $computeSpans($matrix, $items, 'koord_span', fn (OtkPenempatan $r): string => $r->group_no.'|'.$r->unit_label.'|'.($r->koordinasi ?? ''));
        $computeSpans($matrix, $items, 'unsur_span', fn (OtkPenempatan $r): string => $r->group_no.'|'.$r->unit_label.'|'.($r->koordinasi ?? '').'|'.($r->unsur_pelaksana ?? ''));

        $aktif = $items->filter(fn (OtkPenempatan $r): bool => $r->user_id !== null)->count();
        $atasan = $items->filter(fn (OtkPenempatan $r): bool => $r->atasan_user_id !== null)->count();
        $belum = $items->filter(fn (OtkPenempatan $r): bool => $r->user_id === null)->count();

        return [
            'rows' => $matrix,
            'stats' => [
                'aktif' => $aktif,
                'atasan' => $atasan,
                'belum' => $belum,
            ],
        ];
    }

    /**
     * Format daftar baris OTK menjadi array JSON siap-render di frontend.
     *
     * @return array{rows: array<int, array<string, mixed>>, stats: array{aktif: int, atasan: int, belum: int}}
     */
    public function serializeRows(): array
    {
        $items = OtkPenempatan::query()
            ->with(['user:id,name,username', 'atasan:id,name'])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->values();

        $rows = $items->map(fn (OtkPenempatan $r): array => [
            'id' => $r->id,
            'group_no' => $r->group_no,
            'unit_label' => $r->unit_label,
            'tanggung_jawab' => $r->tanggung_jawab ?? '',
            'koordinasi' => $r->koordinasi ?? '',
            'unsur_pelaksana' => $r->unsur_pelaksana ?? '',
            'jabatan_label' => $r->jabatan_label,
            'user_id' => $r->user_id,
            'user_name' => $r->user?->name ?? '',
            'user_username' => $r->user?->username ?? '',
            'atasan_name' => $r->atasan?->name ?? '',
            'urutan' => $r->urutan,
        ])->all();

        $aktif = $items->filter(fn (OtkPenempatan $r): bool => $r->user_id !== null)->count();
        $atasan = $items->filter(fn (OtkPenempatan $r): bool => $r->atasan_user_id !== null)->count();
        $belum = $items->filter(fn (OtkPenempatan $r): bool => $r->user_id === null)->count();

        return [
            'rows' => $rows,
            'stats' => [
                'aktif' => $aktif,
                'atasan' => $atasan,
                'belum' => $belum,
            ],
        ];
    }

    /**
     * Reorder satu atau banyak baris hasil drag-and-drop dan auto-save.
     *
     * @param  array<int, int>  $orderedIds
     * @param  array<string, mixed>|null  $movedMeta
     * @param  array<int, int>  $movedIds
     */
    public function reorder(array $orderedIds, ?array $movedMeta = null, array $movedIds = []): void
    {
        DB::transaction(function () use ($orderedIds, $movedMeta, $movedIds): void {
            $idsToUpdateMeta = array_values(array_unique(array_filter(array_map('intval', $movedIds))));
            if ($idsToUpdateMeta === [] && $movedMeta !== null && ! empty($movedMeta['id'])) {
                $idsToUpdateMeta = [(int) $movedMeta['id']];
            }

            if ($movedMeta !== null && $idsToUpdateMeta !== []) {
                OtkPenempatan::query()
                    ->whereIn('id', $idsToUpdateMeta)
                    ->update([
                        'group_no' => (int) ($movedMeta['group_no'] ?? 1),
                        'unit_label' => (string) ($movedMeta['unit_label'] ?? ''),
                        'tanggung_jawab' => ($movedMeta['tanggung_jawab'] ?? '') !== '' ? $movedMeta['tanggung_jawab'] : null,
                        'koordinasi' => ($movedMeta['koordinasi'] ?? '') !== '' ? $movedMeta['koordinasi'] : null,
                        'unsur_pelaksana' => ($movedMeta['unsur_pelaksana'] ?? '') !== '' ? $movedMeta['unsur_pelaksana'] : null,
                    ]);
            }

            foreach (array_values($orderedIds) as $index => $id) {
                OtkPenempatan::query()
                    ->where('id', (int) $id)
                    ->update(['urutan' => $index + 1]);
            }
        });

        $this->syncStandardRelations(false);
    }

    /**
     * Pindahkan baris 1 langkah ke atas atau ke bawah dan auto-save.
     */
    public function moveRow(OtkPenempatan $row, string $direction): bool
    {
        $rows = OtkPenempatan::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->values();

        $idx = $rows->search(fn (OtkPenempatan $item): bool => $item->id === $row->id);
        if ($idx === false) {
            return false;
        }

        $targetIdx = $direction === 'up' ? $idx - 1 : $idx + 1;
        if (! isset($rows[$targetIdx])) {
            return false;
        }

        $target = $rows[$targetIdx];

        DB::transaction(function () use ($rows, $idx, $targetIdx, $row, $target): void {
            // Jika berpindah lintas section, ikut adopsi metadata section tujuan
            if ($this->sectionKey($row) !== $this->sectionKey($target)) {
                $row->update([
                    'group_no' => $target->group_no,
                    'unit_label' => $target->unit_label,
                    'tanggung_jawab' => $target->tanggung_jawab,
                    'koordinasi' => $target->koordinasi,
                    'unsur_pelaksana' => $target->unsur_pelaksana,
                ]);
            }

            $ids = $rows->pluck('id')->all();
            $tmp = $ids[$idx];
            $ids[$idx] = $ids[$targetIdx];
            $ids[$targetIdx] = $tmp;

            foreach ($ids as $pos => $id) {
                OtkPenempatan::query()->where('id', $id)->update(['urutan' => $pos + 1]);
            }
        });

        $this->syncStandardRelations(false);

        return true;
    }

    /**
     * Sisipkan baris baru tepat di bawah baris tertentu (tombol +).
     */
    public function insertAfter(OtkPenempatan $afterRow, string $jabatanLabel = 'Jabatan Baru', ?int $userId = null): OtkPenempatan
    {
        return DB::transaction(function () use ($afterRow, $jabatanLabel, $userId): OtkPenempatan {
            OtkPenempatan::query()
                ->where('urutan', '>', $afterRow->urutan)
                ->increment('urutan');

            return OtkPenempatan::create([
                'group_no' => $afterRow->group_no,
                'unit_label' => $afterRow->unit_label,
                'tanggung_jawab' => $afterRow->tanggung_jawab,
                'koordinasi' => $afterRow->koordinasi,
                'unsur_pelaksana' => $afterRow->unsur_pelaksana,
                'jabatan_label' => $jabatanLabel,
                'user_id' => $userId,
                'unit_kerja_id' => $afterRow->unit_kerja_id,
                'urutan' => $afterRow->urutan + 1,
            ]);
        });
    }

    /**
     * @param  Collection<int, UnitKerja>  $unitsById
     * @return array{section_order: int, group_no: int, unit_label: string, tanggung_jawab: ?string, koordinasi: ?string, unsur_pelaksana: ?string}
     */
    private function resolveSectionBucket(?UnitKerja $unit, ?JenisJabatanStruktural $jabatan, Collection $unitsById): array
    {
        $jabKode = strtoupper((string) ($jabatan?->kode ?? ''));
        $jabNama = mb_strtolower((string) ($jabatan?->nama ?? ''));

        if (in_array($jabKode, ['R', 'WR1', 'WR2', 'WR3'], true) || str_contains($jabNama, 'rektor') && ! str_contains($jabNama, 'kasir') && ! str_contains($jabNama, 'tata usaha')) {
            return [
                'section_order' => 1,
                'group_no' => 1,
                'unit_label' => 'PIMPINAN UNIVERSITAS IBNU SINA (UIS)',
                'tanggung_jawab' => null,
                'koordinasi' => null,
                'unsur_pelaksana' => null,
            ];
        }

        $unitKode = strtoupper((string) ($unit?->kode ?? ''));
        $parentUnit = ($unit && $unit->parent_id) ? $unitsById->get($unit->parent_id) : null;
        $parentKode = strtoupper((string) ($parentUnit?->kode ?? ''));
        $effectiveKode = in_array($unitKode, ['FEB', 'FST', 'FT', 'FIKES', 'FIK', 'BAAK', 'PERPUS', 'BAUK', 'LPTI', 'BKAKP', 'LPPM', 'LPMI'], true)
            ? $unitKode
            : $parentKode;

        return match ($effectiveKode) {
            'BAAK' => [
                'section_order' => 2,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR I',
                'unsur_pelaksana' => 'UNSUR PELAKSANA ADMINISTRASI',
            ],
            'PERPUS' => [
                'section_order' => 3,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR I',
                'unsur_pelaksana' => 'PERPUSTAKAAN',
            ],
            'BAUK' => [
                'section_order' => 4,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR II',
                'unsur_pelaksana' => 'UNSUR PELAKSANA ADMINISTRASI',
            ],
            'LPTI' => [
                'section_order' => 5,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR II',
                'unsur_pelaksana' => 'UPT TEKNIK INFORMASI DAN KOMUNIKASI',
            ],
            'BKAKP' => [
                'section_order' => 6,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR III',
                'unsur_pelaksana' => 'UNSUR PELAKSANA ADMINISTRASI',
            ],
            'LPPM' => [
                'section_order' => 7,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'LPPM',
                'unsur_pelaksana' => 'LEMBAGA PENELITIAN DAN PENGABDIAN KEPADA MASYARAKAT',
            ],
            'LPMI' => [
                'section_order' => 8,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'LPMI',
                'unsur_pelaksana' => 'SISTEM PENJAMINAN MUTU INTERNAL',
            ],
            'FEB' => [
                'section_order' => 9,
                'group_no' => 2,
                'unit_label' => 'FAKULTAS EKONOMI DAN BISNIS',
                'tanggung_jawab' => null,
                'koordinasi' => (str_starts_with($jabNama, 'dekan') || str_starts_with($jabNama, 'wakil dekan'))
                    ? 'TANGGUNG JAWAB KE REKTOR'
                    : 'KOORDINASI MELALUI WAKIL REKTOR I',
                'unsur_pelaksana' => (str_starts_with($jabNama, 'dekan') || str_starts_with($jabNama, 'wakil dekan'))
                    ? 'PELAKSANA AKADEMIK'
                    : 'UNSUR PELAKSANA AKADEMIK',
            ],
            'FST', 'FT' => [
                'section_order' => 10,
                'group_no' => 3,
                'unit_label' => 'FAKULTAS SAINS DAN TEKNOLOGI',
                'tanggung_jawab' => null,
                'koordinasi' => (str_starts_with($jabNama, 'dekan') || str_starts_with($jabNama, 'wakil dekan'))
                    ? 'TANGGUNG JAWAB KE REKTOR'
                    : 'KOORDINASI MELALUI WAKIL REKTOR I',
                'unsur_pelaksana' => (str_starts_with($jabNama, 'dekan') || str_starts_with($jabNama, 'wakil dekan'))
                    ? 'PELAKSANA AKADEMIK'
                    : 'UNSUR PELAKSANA AKADEMIK',
            ],
            'FIKES', 'FIK' => [
                'section_order' => 11,
                'group_no' => 4,
                'unit_label' => 'FAKULTAS ILMU KESEHATAN',
                'tanggung_jawab' => null,
                'koordinasi' => (str_starts_with($jabNama, 'dekan') || str_starts_with($jabNama, 'wakil dekan'))
                    ? 'TANGGUNG JAWAB KE REKTOR'
                    : 'KOORDINASI MELALUI WAKIL REKTOR I',
                'unsur_pelaksana' => (str_starts_with($jabNama, 'dekan') || str_starts_with($jabNama, 'wakil dekan'))
                    ? 'PELAKSANA AKADEMIK'
                    : 'UNSUR PELAKSANA AKADEMIK',
            ],
            default => [
                'section_order' => 4,
                'group_no' => 1,
                'unit_label' => 'REKTORAT UIS',
                'tanggung_jawab' => null,
                'koordinasi' => 'WAKIL REKTOR II',
                'unsur_pelaksana' => 'UNSUR PELAKSANA ADMINISTRASI',
            ],
        };
    }

    private function jabatanPriority(?string $kode, string $nama): int
    {
        $k = strtoupper((string) $kode);
        $n = mb_strtolower($nama);

        return match (true) {
            $k === 'R' || $n === 'rektor' => 1,
            $k === 'WR1' || (str_contains($n, 'wakil rektor i') && ! str_contains($n, 'ii') && ! str_contains($n, 'iii')) => 2,
            $k === 'WR2' || (str_contains($n, 'wakil rektor ii') && ! str_contains($n, 'iii')) => 3,
            $k === 'WR3' || str_contains($n, 'wakil rektor iii') => 4,
            str_contains($n, 'ketua senat') || str_contains($n, 'ka. senat') => 5,
            str_contains($n, 'sekretaris senat') => 6,
            str_starts_with($n, 'dekan') => 10,
            str_contains($n, 'wakil dekan i') && ! str_contains($n, 'ii') => 11,
            str_contains($n, 'wakil dekan ii') => 12,
            str_starts_with($n, 'ka. b') || str_starts_with($n, 'kepala b') || str_starts_with($n, 'kepala lembaga') || str_starts_with($n, 'ka. lembaga') || str_starts_with($n, 'ka. lpp') || str_starts_with($n, 'ka. lpm') || str_starts_with($n, 'kepala perpustakaan') => 15,
            str_contains($n, 'kabid') || str_contains($n, 'kepala bidang') => 20,
            str_contains($n, 'kaprodi') || str_contains($n, 'ka. prodi') || str_contains($n, 'ketua program') => 25,
            str_contains($n, 'sekretaris prodi') || str_contains($n, 'sekprodi') => 28,
            str_contains($n, 'upmi') || str_contains($n, 'uppm') || str_contains($n, 'gkm') => 35,
            str_contains($n, 'kepala lab') => 40,
            str_contains($n, 'tata usaha') || str_contains($n, 'tu ') => 60,
            default => 50,
        };
    }

    private function isSectionHead(string $kode, string $jabLower): bool
    {
        return in_array($kode, ['KBBAAK', 'KPERP', 'KBBAUK', 'KLPTI', 'KBKAPP', 'KLPPM', 'KLPMI', 'DFB', 'DFST', 'DFT', 'DFK'], true)
            || str_starts_with($jabLower, 'dekan')
            || str_starts_with($jabLower, 'ka. b')
            || str_starts_with($jabLower, 'kepala lembaga')
            || str_starts_with($jabLower, 'ka. lembaga')
            || str_starts_with($jabLower, 'kepala perpustakaan')
            || str_starts_with($jabLower, 'ka. lppm')
            || str_starts_with($jabLower, 'ka. lpmi');
    }

    private function sectionKey(OtkPenempatan $row): string
    {
        return Str::upper($row->group_no.'|'.$row->unit_label.'|'.($row->koordinasi ?? '').'|'.($row->unsur_pelaksana ?? ''));
    }
}
