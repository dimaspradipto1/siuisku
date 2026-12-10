<?php

namespace App\DataTables;

use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class MonitoringKegiatanDataTable extends DataTable
{
    /**
     * @param  QueryBuilder<Pegawai>  $query
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('jam_masuk', function (Pegawai $pegawai): string {
                $location = trim((string) $pegawai->kantor);
                $html = '<div>'.e($this->formatTime($pegawai->jam_masuk)).'</div>';

                if ($location !== '') {
                    $html .= '<small class="text-muted">Lokasi: '.e($location).'</small>';
                }

                return $html;
            })
            ->editColumn('jam_keluar', fn (Pegawai $pegawai): string => $this->formatTime($pegawai->jam_keluar))
            ->addColumn('rencana_kegiatan', '-')
            ->addColumn('realisasi_kegiatan', '-')
            ->addColumn('file', '-')
            ->addColumn('foto_masuk', '-')
            ->addColumn('foto_keluar', '-')
            ->addColumn('status_kehadiran', function (Pegawai $pegawai): string {
                $status = $pegawai->status_kehadiran ?? 'Belum ditentukan';
                $color = $pegawai->status_warna ?? '#6C757D';

                return '<span class="badge" style="background-color:'.e($color).'">'.e($status).'</span>';
            })
            ->editColumn('verifikasi', function (Pegawai $pegawai): string {
                $verification = (string) $pegawai->verifikasi;

                return trim($verification) === '' ? '-' : $verification;
            })
            ->addColumn('action', function (Pegawai $pegawai): string {
                $details = [
                    'data-nip' => $pegawai->nip,
                    'data-nama' => $pegawai->pegawai_nama,
                    'data-jam-masuk' => $this->formatTime($pegawai->jam_masuk),
                    'data-jam-keluar' => $this->formatTime($pegawai->jam_keluar),
                    'data-status' => $pegawai->status_kehadiran,
                    'data-verifikasi' => $pegawai->verifikasi,
                    'data-tipe-absensi' => $pegawai->tipe_absensi,
                    'data-keterangan' => $pegawai->keterangan,
                    'data-kantor' => $pegawai->kantor,
                ];
                $attributes = '';

                foreach ($details as $attribute => $value) {
                    $attributes .= ' '.$attribute.'="'.e((string) ($value ?? '-')).'"';
                }

                return '<button type="button" class="btn btn-sm btn-info text-white btn-action-icon" title="Lihat rincian"'
                    .' data-bs-toggle="modal" data-bs-target="#monitoringKegiatanDetailModal"'.$attributes.'>'
                    .'<i class="fa-solid fa-eye"></i></button>';
            })
            ->filterColumn('nip', fn (QueryBuilder $query, string $keyword) => $query->where('pegawais.nip', 'like', "%{$keyword}%"))
            ->filterColumn('pegawai_nama', function (QueryBuilder $query, string $keyword): void {
                $query->where('pegawais.nama', 'like', "%{$keyword}%");
            })
            ->rawColumns(['jam_masuk', 'status_kehadiran', 'action'])
            ->setRowId('id');
    }

    public function query(Pegawai $model): QueryBuilder
    {
        $tanggal = request()->query('tanggal', now()->toDateString());
        $unitKerjaId = request()->query('unit_kerja_id');
        $statusId = request()->query('status_id');

        $logs = DB::table('presensi_mesins')
            ->select('pegawai_id')
            ->selectRaw('MIN(CASE WHEN tipe_absensi = ? THEN jam_absensi END) AS jam_masuk', ['Absensi Masuk'])
            ->selectRaw('MAX(CASE WHEN tipe_absensi = ? THEN jam_absensi END) AS jam_keluar', ['Absensi Pulang'])
            ->selectRaw('MAX(verifikasi) AS verifikasi')
            ->selectRaw('MAX(tipe_absensi) AS tipe_absensi')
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
                'verifikasi',
                'tipe_absensi',
                'kantor',
            ])
            ->where('tanggal', $tanggal);

        $hadirId = JenisKehadiran::query()->where('kode', 'H')->value('id');

        $scopedUnitIds = request()->user()?->scopedUnitKerjaIds();

        /** @var QueryBuilder<Pegawai> $query */
        $query = $model->newQuery()
            ->when(is_array($scopedUnitIds), function (QueryBuilder $q) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $q->whereRaw('1 = 0');

                    return;
                }

                $q->whereIn('pegawais.unit_kerja_id', $scopedUnitIds);
            })
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->leftJoinSub($manualPresensis, 'manual', fn ($join) => $join->on('manual.pegawai_id', '=', 'pegawais.id'))
            ->leftJoin('jenis_kehadirans as status_manual', 'status_manual.id', '=', 'manual.jenis_kehadiran_id')
            ->leftJoinSub($logs, 'logs', fn ($join) => $join->on('logs.pegawai_id', '=', 'pegawais.id'))
            ->select([
                'pegawais.id',
                'pegawais.nip',
                'pegawais.nama as pegawai_nama',
                'unit_kerjas.nama as unit_kerja',
                'manual.keterangan',
            ])
            ->selectRaw('COALESCE(manual.jenis_kehadiran_id, CASE WHEN logs.total_logs > 0 THEN ? END) AS status_id', [$hadirId])
            ->selectRaw("COALESCE(status_manual.nama, CASE WHEN logs.total_logs > 0 THEN 'Hadir' WHEN manual.id IS NOT NULL THEN 'Belum ditentukan' END) AS status_kehadiran")
            ->selectRaw("COALESCE(status_manual.warna, CASE WHEN logs.total_logs > 0 THEN '#198754' ELSE '#6C757D' END) AS status_warna")
            ->selectRaw('COALESCE(manual.jam_datang, logs.jam_masuk) AS jam_masuk')
            ->selectRaw('COALESCE(manual.jam_pulang, logs.jam_keluar) AS jam_keluar')
            ->selectRaw("COALESCE(manual.verifikasi, logs.verifikasi, '-') AS verifikasi")
            ->selectRaw("COALESCE(manual.tipe_absensi, logs.tipe_absensi, '-') AS tipe_absensi")
            ->selectRaw('COALESCE(manual.kantor, logs.kantor) AS kantor')
            ->when($unitKerjaId, fn (QueryBuilder $query) => $query->where('pegawais.unit_kerja_id', $unitKerjaId))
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
            ->setTableId('monitoring-kegiatan-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('monitoring-kegiatan.index', request()->query(), false))
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Monitoring Kegiatan:',
                    'lengthMenu' => '_MENU_ baris',
                    'info' => 'Hal _PAGE_ dari _PAGES_ (_TOTAL_ data)',
                    'infoEmpty' => 'Belum ada data kegiatan',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data monitoring kegiatan yang cocok',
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
            Column::make('nip')->title('NIP')->searchable(true),
            Column::make('pegawai_nama')->title('Nama')->searchable(true),
            Column::computed('jam_masuk')->title('Jam Masuk')->searchable(false),
            Column::make('jam_keluar')->title('Jam Keluar')->searchable(false),
            Column::computed('rencana_kegiatan')->title('Rencana Pekerjaan')->searchable(false),
            Column::computed('realisasi_kegiatan')->title('Realisasi Pekerjaan')->searchable(false),
            Column::computed('file')->title('File')->searchable(false),
            Column::computed('foto_masuk')->title('Foto Masuk')->searchable(false),
            Column::computed('foto_keluar')->title('Foto Keluar')->searchable(false),
            Column::computed('status_kehadiran')->title('Status')->searchable(false),
            Column::make('verifikasi')->title('Verifikasi')->searchable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->width(60)->addClass('text-center'),
        ];
    }

    private function formatTime(?string $time): string
    {
        return $time === null ? '-' : substr($time, 0, 5);
    }
}
