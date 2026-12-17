<?php

namespace App\DataTables;

use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use App\Services\PresensiMesinImportService;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class MonitoringPresensiDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('pegawai', function (Pegawai $pegawai): string {
                return '<div class="fw-semibold">'.e($pegawai->pegawai_nama).'</div>'
                    .'<small class="text-muted">'.e($pegawai->unit_kerja ?? '-').'<br>'.e($pegawai->nip ?? '-').'</small>';
            })
            ->addColumn('jam_kerja', fn (Pegawai $pegawai): string => '-')
            ->editColumn('jam_masuk', fn (Pegawai $pegawai): string => $this->formatTime($pegawai->jam_masuk))
            ->editColumn('jam_keluar', fn (Pegawai $pegawai): string => $this->formatTime($pegawai->jam_keluar))
            ->addColumn('status_kehadiran', function (Pegawai $pegawai): string {
                $status = $pegawai->status_kehadiran ?? 'Alpha';
                $color = $pegawai->status_warna ?? '#DC3545';

                return '<span class="badge" style="background-color:'.e($color).'">'.e($status).'</span>';
            })
            ->addColumn('action', fn (Pegawai $pegawai): string => '')
            ->filterColumn('pegawai', function (QueryBuilder $query, string $keyword): void {
                $query->where(function (QueryBuilder $query) use ($keyword): void {
                    $query->where('pegawais.nama', 'like', "%{$keyword}%")
                        ->orWhere('pegawais.nip', 'like', "%{$keyword}%")
                        ->orWhere('unit_kerjas.nama', 'like', "%{$keyword}%");
                });
            })
            ->rawColumns(['pegawai', 'status_kehadiran'])
            ->setRowId('id');
    }

    public function query(Pegawai $model): QueryBuilder
    {
        $tanggal = PresensiMesinImportService::resolveDefaultTanggal(request()->query('tanggal'));
        $unitKerjaId = request()->query('unit_kerja_id');
        $statusId = request()->query('status_id');
        $lokasi = request()->query('lokasi');

        $logs = DB::table('presensi_mesins')
            ->select('pegawai_id')
            ->selectRaw('COALESCE(MIN(CASE WHEN tipe_absensi = ? THEN jam_absensi END), MIN(jam_absensi)) AS jam_masuk', ['Absensi Masuk'])
            ->selectRaw('COALESCE(MAX(CASE WHEN tipe_absensi = ? THEN jam_absensi END), CASE WHEN COUNT(*) > 1 AND MAX(jam_absensi) <> MIN(jam_absensi) THEN MAX(jam_absensi) END) AS jam_keluar', ['Absensi Pulang'])
            ->selectRaw('MAX(kantor) AS kantor')
            ->selectRaw('COUNT(*) AS total_logs')
            ->whereDate('tanggal_absensi', $tanggal)
            ->whereNotNull('pegawai_id')
            ->groupBy('pegawai_id');

        $manualPresensis = DB::table('presensi_harians')
            ->select([
                'id',
                'pegawai_id',
                'jenis_kehadiran_id',
                'jam_datang',
                'jam_pulang',
                'keterangan',
                'kantor',
            ])
            ->where('tanggal', $tanggal);

        $hadirId = JenisKehadiran::query()->where('kode', 'H')->value('id');
        $alphaId = JenisKehadiran::query()->where('kode', 'A')->value('id');

        $query = $model->newQuery()
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->leftJoinSub($manualPresensis, 'manual', fn ($join) => $join->on('manual.pegawai_id', '=', 'pegawais.id'))
            ->leftJoin('jenis_kehadirans as status_manual', 'status_manual.id', '=', 'manual.jenis_kehadiran_id')
            ->leftJoinSub($logs, 'logs', fn ($join) => $join->on('logs.pegawai_id', '=', 'pegawais.id'))
            ->select([
                'pegawais.id',
                'pegawais.nip',
                'pegawais.nama as pegawai_nama',
                'unit_kerjas.nama as unit_kerja',
                'manual.keterangan as catatan_masuk',
            ])
            ->selectRaw('COALESCE(manual.jenis_kehadiran_id, CASE WHEN logs.total_logs > 0 THEN ? ELSE ? END) AS status_id', [$hadirId, $alphaId])
            ->selectRaw("COALESCE(status_manual.nama, CASE WHEN logs.total_logs > 0 THEN 'Hadir' ELSE 'Alpha' END) AS status_kehadiran")
            ->selectRaw("COALESCE(status_manual.warna, CASE WHEN logs.total_logs > 0 THEN '#198754' ELSE '#DC3545' END) AS status_warna")
            ->selectRaw('COALESCE(manual.jam_datang, logs.jam_masuk) AS jam_masuk')
            ->selectRaw('COALESCE(manual.jam_pulang, logs.jam_keluar) AS jam_keluar')
            ->selectRaw(
                'CASE WHEN manual.jam_datang IS NOT NULL THEN ? WHEN logs.jam_masuk IS NOT NULL THEN ? ELSE ? END AS sumber_masuk',
                ['Input Manual', 'Mesin Finger', '-'],
            )
            ->selectRaw(
                'CASE WHEN manual.jam_pulang IS NOT NULL THEN ? WHEN logs.jam_keluar IS NOT NULL THEN ? ELSE ? END AS sumber_keluar',
                ['Input Manual', 'Mesin Finger', '-'],
            )
            ->selectRaw("COALESCE(manual.kantor, logs.kantor, '-') AS lokasi")
            ->when(is_array($scopedUnitIds = auth()->user()?->scopedUnitKerjaIds()), function (QueryBuilder $query) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }
                $query->inUnitKerjaIds($scopedUnitIds);
            })
            ->when($unitKerjaId, fn (QueryBuilder $query) => $query->inUnitKerjaIds([(int) $unitKerjaId]))
            ->when($lokasi, fn (QueryBuilder $query) => $query->whereRaw('COALESCE(manual.kantor, logs.kantor) = ?', [$lokasi]))
            ->where(function (QueryBuilder $query): void {
                $query->whereNotNull('manual.id')
                    ->orWhere('logs.total_logs', '>', 0);
            })
            ->orderBy('pegawais.nama')
            ->orderBy('pegawais.id');

        if ($statusId) {
            $query->where(function (QueryBuilder $query) use ($statusId, $hadirId, $alphaId): void {
                $query->where('manual.jenis_kehadiran_id', $statusId);

                if ((string) $statusId === (string) $hadirId) {
                    $query->orWhere(fn (QueryBuilder $query) => $query
                        ->whereNull('manual.jenis_kehadiran_id')
                        ->where('logs.total_logs', '>', 0));
                }

                if ((string) $statusId === (string) $alphaId) {
                    $query->orWhere(fn (QueryBuilder $query) => $query
                        ->whereNull('manual.jenis_kehadiran_id')
                        ->whereNull('logs.total_logs'));
                }
            });
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('monitoring-presensi-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('monitoring-presensi.index', request()->query(), false))
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Daftar Monitoring Presensi:',
                    'lengthMenu' => '_MENU_ baris',
                    'info' => 'Hal _PAGE_ dari _PAGES_ (_TOTAL_ data)',
                    'infoEmpty' => 'Belum ada data presensi',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data monitoring presensi yang cocok',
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
            Column::computed('pegawai')->title('Nama Pegawai')->searchable(true),
            Column::computed('jam_kerja')->title('Jam Kerja')->searchable(false),
            Column::make('jam_masuk')->title('Jam Masuk')->searchable(false),
            Column::make('jam_keluar')->title('Jam Keluar')->searchable(false),
            Column::make('sumber_masuk')->title('Sumber Presensi Masuk')->searchable(false),
            Column::make('sumber_keluar')->title('Sumber Presensi Keluar')->searchable(false),
            Column::make('catatan_masuk')->title('Catatan Presensi Masuk')->searchable(false),
            Column::computed('status_kehadiran')->title('Status Kehadiran')->searchable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->width(60)->addClass('text-center'),
        ];
    }

    private function formatTime(?string $time): string
    {
        return $time === null ? '-' : substr($time, 0, 5);
    }
}
