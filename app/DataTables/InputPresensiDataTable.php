<?php

namespace App\DataTables;

use App\Http\Controllers\PortalPegawaiController;
use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use App\Services\PresensiMesinImportService;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class InputPresensiDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $canCreate = auth()->user()->hasPermission('kehadiran.create');
        $canUpdate = auth()->user()->hasPermission('kehadiran.update');
        $canDelete = auth()->user()->hasPermission('kehadiran.delete');

        // Peta NUP otomatis berdasarkan nama bersih pegawai (fallback bila baris pegawai tidak memiliki nip langsung)
        $nupByCleanName = [];
        Pegawai::query()
            ->where(function ($q): void {
                $q->where(fn ($w) => $w->whereNotNull('nip')->where('nip', '<>', ''))
                    ->orWhere(fn ($w) => $w->whereNotNull('nidn')->where('nidn', '<>', ''))
                    ->orWhere(fn ($w) => $w->whereNotNull('nuptk')->where('nuptk', '<>', ''));
            })
            ->get(['nama', 'nip', 'nidn', 'nuptk'])
            ->each(function (Pegawai $p) use (&$nupByCleanName): void {
                $val = trim((string) ($p->nip ?: $p->nidn ?: $p->nuptk));
                if ($val === '') {
                    return;
                }
                $clean = PortalPegawaiController::cleanPersonName((string) $p->nama);
                if ($clean !== '' && ! isset($nupByCleanName[$clean])) {
                    $nupByCleanName[$clean] = $val;
                }
            });

        $resolveNup = static function (Pegawai $pegawai) use ($nupByCleanName): string {
            $direct = trim((string) ($pegawai->nip ?: $pegawai->nidn ?: $pegawai->nuptk));
            if ($direct !== '') {
                return $direct;
            }
            $clean = PortalPegawaiController::cleanPersonName((string) ($pegawai->pegawai_nama ?? $pegawai->nama ?? ''));
            if ($clean !== '' && isset($nupByCleanName[$clean])) {
                return $nupByCleanName[$clean];
            }

            return '-';
        };

        return (new EloquentDataTable($query))
            ->editColumn('nip', fn (Pegawai $pegawai): string => $resolveNup($pegawai))
            ->addColumn('status', function (Pegawai $pegawai): string {
                $status = $pegawai->status ?? 'Data belum dimasukkan';
                $color = $pegawai->status_warna ?? '#6C757D';

                return '<span class="badge" style="background-color:'.e($color).'">'.e($status).'</span>';
            })
            ->editColumn('jam_datang', fn (Pegawai $pegawai): string => $this->formatTime($pegawai->jam_datang))
            ->editColumn('jam_pulang', fn (Pegawai $pegawai): string => $this->formatTime($pegawai->jam_pulang))
            ->addColumn('action', function (Pegawai $pegawai) use ($canCreate, $canUpdate, $canDelete, $resolveNup): string {
                $actions = '<div class="d-inline-flex align-items-center justify-content-center gap-1">';

                if (($pegawai->presensi_harian_id && $canUpdate) || (! $pegawai->presensi_harian_id && $canCreate)) {
                    $url = $pegawai->presensi_harian_id
                        ? route('input-presensi.update', $pegawai->presensi_harian_id)
                        : route('input-presensi.store');
                    $method = $pegawai->presensi_harian_id ? 'PUT' : 'POST';
                    $actions .= '
                        <button type="button"
                            class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0 btn-input-presensi-edit"
                            style="width: 32px; height: 32px;"
                            title="Ubah presensi"
                            data-url="'.e($url).'"
                            data-method="'.$method.'"
                            data-pegawai-id="'.e((string) $pegawai->getKey()).'"
                            data-nip="'.e($resolveNup($pegawai)).'"
                            data-nama="'.e((string) $pegawai->pegawai_nama).'"
                            data-tanggal="'.e(PresensiMesinImportService::resolveDefaultTanggal(request()->query('tanggal'))).'"
                            data-jenis-kehadiran-id="'.e((string) $pegawai->status_id).'"
                            data-jam-datang="'.e((string) $pegawai->jam_datang).'"
                            data-jam-pulang="'.e((string) $pegawai->jam_pulang).'"
                            data-keterangan="'.e((string) $pegawai->keterangan).'"
                            data-verifikasi="'.e((string) $pegawai->verifikasi).'"
                            data-tipe-absensi="'.e((string) $pegawai->tipe_absensi).'"
                            data-jabatan="'.e((string) $pegawai->jabatan).'"
                            data-kantor="'.e((string) $pegawai->kantor).'"
                            data-unit-kerja-id="'.e((string) request()->query('unit_kerja_id')).'">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>';
                }

                if ($canDelete && $pegawai->presensi_harian_id) {
                    $actions .= '
                        <form action="'.e(route('input-presensi.destroy', $pegawai->presensi_harian_id)).'" method="POST" class="d-inline m-0" data-confirm="Yakin ingin menghapus input presensi ini?" data-confirm-title="Konfirmasi Hapus" data-confirm-btn="Ya, Hapus">
                            '.csrf_field().method_field('DELETE').'
                            <button type="submit"
                                class="btn btn-sm btn-danger d-inline-flex align-items-center justify-content-center p-0"
                                style="width: 32px; height: 32px;"
                                title="Hapus">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>';
                }

                return $actions.'</div>';
            })
            ->filterColumn('nip', fn (QueryBuilder $query, string $keyword) => $query->where('pegawais.nip', 'like', "%{$keyword}%"))
            ->filterColumn('pegawai_nama', fn (QueryBuilder $query, string $keyword) => $query->where('pegawais.nama', 'like', "%{$keyword}%"))
            ->rawColumns(['status', 'action'])
            ->setRowId('id');
    }

    public function query(Pegawai $model): QueryBuilder
    {
        $tanggal = PresensiMesinImportService::resolveDefaultTanggal(request()->query('tanggal'));
        $unitKerjaId = request()->query('unit_kerja_id');
        $statusId = request()->query('status_id');

        $logs = DB::table('presensi_mesins')
            ->select('pegawai_id')
            ->selectRaw('MIN(jam_absensi) AS jam_datang')
            ->selectRaw('CASE WHEN COUNT(*) > 1 AND MAX(jam_absensi) <> MIN(jam_absensi) THEN MAX(jam_absensi) END AS jam_pulang')
            ->selectRaw('GROUP_CONCAT(DISTINCT verifikasi) AS verifikasi')
            ->selectRaw('COUNT(*) AS total_logs')
            ->whereDate('tanggal_absensi', $tanggal)
            ->whereNotNull('pegawai_id')
            ->groupBy('pegawai_id');

        $otkJabatan = DB::table('user_roles')
            ->join('jenis_jabatan_strukturals', 'jenis_jabatan_strukturals.id', '=', 'user_roles.jenis_jabatan_struktural_id')
            ->select('user_roles.user_id')
            ->selectRaw('MIN(jenis_jabatan_strukturals.nama) AS nama_jabatan_otk')
            ->whereNotNull('user_roles.jenis_jabatan_struktural_id')
            ->groupBy('user_roles.user_id');

        $manualPresensis = DB::table('presensi_harians')
            ->select([
                'id',
                'pegawai_id',
                'jenis_kehadiran_id',
                'jam_datang',
                'jam_pulang',
                'keterangan',
                'verifikasi',
                'tipe_absensi',
                'jabatan',
                'kantor',
            ])
            ->where('tanggal', $tanggal);

        $hadirId = JenisKehadiran::query()->where('kode', 'H')->value('id');
        $belumDiinputId = JenisKehadiran::query()->where('kode', 'B')->value('id');

        $query = $model->newQuery()
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->leftJoin('jabatan_strukturals', 'jabatan_strukturals.id', '=', 'pegawais.jabatan_struktural_id')
            ->leftJoin('jabatan_fungsionals', 'jabatan_fungsionals.id', '=', 'pegawais.jabatan_fungsional_id')
            ->leftJoin('klasifikasi_sdms', 'klasifikasi_sdms.id', '=', 'pegawais.klasifikasi_sdm_id')
            ->leftJoinSub($otkJabatan, 'otk_jbt', fn ($join) => $join->on('otk_jbt.user_id', '=', 'pegawais.user_id'))
            ->leftJoinSub($manualPresensis, 'manual', fn ($join) => $join->on('manual.pegawai_id', '=', 'pegawais.id'))
            ->leftJoin('jenis_kehadirans as status_manual', 'status_manual.id', '=', 'manual.jenis_kehadiran_id')
            ->leftJoinSub($logs, 'logs', fn ($join) => $join->on('logs.pegawai_id', '=', 'pegawais.id'))
            ->select([
                'pegawais.id',
                'pegawais.nip',
                'pegawais.nidn',
                'pegawais.nuptk',
                'pegawais.nama as pegawai_nama',
                'unit_kerjas.nama as unit_kerja',
                'manual.id as presensi_harian_id',
                'manual.keterangan',
            ])
            ->selectRaw('COALESCE(manual.jenis_kehadiran_id, CASE WHEN logs.total_logs > 0 THEN ? ELSE ? END) AS status_id', [$hadirId, $belumDiinputId])
            ->selectRaw("COALESCE(status_manual.nama, CASE WHEN logs.total_logs > 0 THEN 'Hadir' ELSE 'Data belum dimasukkan' END) AS status")
            ->selectRaw("COALESCE(status_manual.warna, CASE WHEN logs.total_logs > 0 THEN '#198754' ELSE '#6C757D' END) AS status_warna")
            ->selectRaw('COALESCE(manual.jam_datang, logs.jam_datang) AS jam_datang')
            ->selectRaw('COALESCE(manual.jam_pulang, logs.jam_pulang) AS jam_pulang')
            ->selectRaw('COALESCE(manual.verifikasi, logs.verifikasi) AS verifikasi')
            ->selectRaw('COALESCE(manual.jabatan, jabatan_strukturals.nama, otk_jbt.nama_jabatan_otk, jabatan_fungsionals.nama, klasifikasi_sdms.nama, unit_kerjas.nama) AS jabatan')
            ->selectRaw('COALESCE(manual.kantor, unit_kerjas.nama) AS kantor')
            ->when(is_array($scopedUnitIds = auth()->user()?->scopedUnitKerjaIds()), function (QueryBuilder $query) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }
                $query->inUnitKerjaIds($scopedUnitIds);
            })
            ->when($unitKerjaId, fn (QueryBuilder $query) => $query->inUnitKerjaIds([(int) $unitKerjaId]))
            ->where(function (QueryBuilder $query): void {
                $query->whereNotNull('manual.id')
                    ->orWhere('logs.total_logs', '>', 0);
            })
            ->orderBy('pegawais.nama')
            ->orderBy('pegawais.id');

        if ($statusId) {
            $query->where(function (QueryBuilder $query) use ($statusId, $hadirId): void {
                $query->where('manual.jenis_kehadiran_id', $statusId);

                if ((string) $statusId === (string) $hadirId) {
                    $query->orWhere(fn (QueryBuilder $query) => $query
                        ->whereNull('manual.jenis_kehadiran_id')
                        ->where('logs.total_logs', '>', 0));
                }

            });
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('input-presensi-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('input-presensi.index', request()->query(), false))
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Input Presensi:',
                    'lengthMenu' => '_MENU_ baris',
                    'info' => 'Hal _PAGE_ dari _PAGES_ (_TOTAL_ data)',
                    'infoEmpty' => 'Belum ada data presensi',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data presensi yang cocok',
                    'emptyTable' => 'Belum ada data presensi pada tanggal ini',
                    'paginate' => [
                        'first' => 'Pertama',
                        'last' => 'Terakhir',
                        'next' => 'Berikutnya',
                        'previous' => 'Sebelumnya',
                    ],
                ],
            ])
            ->addTableClass('table table-hover align-middle w-100');
    }

    /**
     * @return array<int, Column>
     */
    public function getColumns(): array
    {
        return [
            Column::make('nip')->title('NUP')->searchable(true),
            Column::make('pegawai_nama')->title('Pegawai')->searchable(true),
            Column::computed('status')->title('Status')->searchable(false),
            Column::make('jam_datang')->title('Jam Masuk')->searchable(false),
            Column::make('jam_pulang')->title('Jam Pulang')->searchable(false),
            Column::make('verifikasi')->title('Verifikasi')->searchable(false),
            Column::make('jabatan')->title('Jabatan')->searchable(false),
            Column::make('keterangan')->title('Keterangan')->searchable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->width(90)->addClass('text-center text-nowrap'),
        ];
    }

    private function formatTime(?string $time): string
    {
        return $time === null ? '' : substr($time, 0, 5);
    }
}
