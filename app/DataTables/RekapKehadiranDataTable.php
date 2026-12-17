<?php

namespace App\DataTables;

use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Database\Query\Builder as BaseQueryBuilder;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RekapKehadiranDataTable extends DataTable
{
    /**
     * @var array<string, string>
     */
    private const STATUS_COLUMNS = [
        'H' => 'hadir',
        'HL' => 'hadir_libur',
        'T' => 'terlambat',
        'PD' => 'pulang_awal',
        'S' => 'sakit',
        'I' => 'izin',
        'A' => 'alpha',
        'C' => 'cuti',
    ];

    /**
     * @param  QueryBuilder<Pegawai>  $query
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('action', fn (Pegawai $pegawai): string => '-')
            ->filterColumn('nip', fn (QueryBuilder $query, string $keyword) => $query->where('pegawais.nip', 'like', "%{$keyword}%"))
            ->filterColumn('nama', fn (QueryBuilder $query, string $keyword) => $query->where('pegawais.nama', 'like', "%{$keyword}%"))
            ->filterColumn('unit_kerja', fn (QueryBuilder $query, string $keyword) => $query->where('unit_kerjas.nama', 'like', "%{$keyword}%"))
            ->setRowId('id');
    }

    /**
     * @return QueryBuilder<Pegawai>
     */
    public function query(Pegawai $model): QueryBuilder
    {
        $tanggalAwal = request()->query('tanggal_awal', now()->toDateString());
        $tanggalAkhir = request()->query('tanggal_akhir', $tanggalAwal);
        $unitKerjaId = request()->query('unit_kerja_id');
        $statusIds = JenisKehadiran::query()->pluck('id', 'kode')->all();

        $manualRows = DB::table('presensi_harians')
            ->select('pegawai_id')
            ->selectRaw('tanggal AS tanggal')
            ->addSelect('jenis_kehadiran_id')
            ->whereBetween('tanggal', [$tanggalAwal, $tanggalAkhir])
            ->whereNotNull('pegawai_id');

        $machineRows = DB::table('presensi_mesins as mesin')
            ->select('mesin.pegawai_id')
            ->selectRaw('mesin.tanggal_absensi AS tanggal')
            ->selectRaw('? AS jenis_kehadiran_id', [$statusIds['H'] ?? null])
            ->whereBetween('mesin.tanggal_absensi', [$tanggalAwal, $tanggalAkhir])
            ->whereNotNull('mesin.pegawai_id')
            ->whereNotExists(function (BaseQueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('presensi_harians as manual')
                    ->whereColumn('manual.pegawai_id', 'mesin.pegawai_id')
                    ->whereColumn('manual.tanggal', 'mesin.tanggal_absensi');
            })
            ->groupBy('mesin.pegawai_id', 'mesin.tanggal_absensi');

        $dailyRows = $manualRows->unionAll($machineRows);
        $summary = DB::query()
            ->fromSub($dailyRows, 'daily')
            ->select('pegawai_id')
            ->selectRaw('COUNT(*) AS hari_kerja');

        $trackedStatusIds = [];

        foreach (self::STATUS_COLUMNS as $code => $column) {
            $statusId = $statusIds[$code] ?? null;

            if ($statusId === null) {
                $summary->selectRaw("0 AS {$column}");

                continue;
            }

            $summary->selectRaw("SUM(CASE WHEN jenis_kehadiran_id = ? THEN 1 ELSE 0 END) AS {$column}", [$statusId]);
            $trackedStatusIds[] = $statusId;
        }

        if ($trackedStatusIds === []) {
            $summary->selectRaw('COUNT(*) AS lainnya');
        } else {
            $placeholders = implode(', ', array_fill(0, count($trackedStatusIds), '?'));

            $summary->selectRaw(
                "SUM(CASE WHEN jenis_kehadiran_id IS NULL OR jenis_kehadiran_id NOT IN ({$placeholders}) THEN 1 ELSE 0 END) AS lainnya",
                $trackedStatusIds,
            );
        }

        $summary->groupBy('pegawai_id');

        $columns = [
            'pegawais.id',
            'pegawais.nip',
            'pegawais.nama',
            'unit_kerjas.nama AS unit_kerja',
            'rekap.hari_kerja',
        ];

        foreach (self::STATUS_COLUMNS as $column) {
            $columns[] = "rekap.{$column}";
        }

        $columns[] = 'rekap.lainnya';

        return $model->newQuery()
            ->joinSub($summary, 'rekap', fn ($join) => $join->on('rekap.pegawai_id', '=', 'pegawais.id'))
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->select($columns)
            ->when(is_array($scopedUnitIds = auth()->user()?->scopedUnitKerjaIds()), function (QueryBuilder $query) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }
                $query->inUnitKerjaIds($scopedUnitIds);
            })
            ->when($unitKerjaId, fn (QueryBuilder $query) => $query->inUnitKerjaIds([(int) $unitKerjaId]))
            ->orderBy('pegawais.nama')
            ->orderBy('pegawais.id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('rekap-kehadiran-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('rekap-kehadiran.index', request()->query(), false))
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Rekap Kehadiran:',
                    'lengthMenu' => '_MENU_ baris',
                    'info' => 'Hal _PAGE_ dari _PAGES_ (_TOTAL_ data)',
                    'infoEmpty' => 'Belum ada data presensi',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data rekap yang cocok',
                    'emptyTable' => 'Belum ada data presensi pada rentang tanggal ini',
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
            Column::make('nip')->title('NUP'),
            Column::make('nama')->title('Nama Pegawai'),
            Column::make('unit_kerja')->title('Unit Kerja'),
            Column::make('hari_kerja')->title('Hari Kerja')->searchable(false)->addClass('text-center'),
            Column::make('hadir')->title('Hadir')->searchable(false)->addClass('text-center'),
            Column::make('hadir_libur')->title('Hadir Libur')->searchable(false)->addClass('text-center'),
            Column::make('terlambat')->title('Terlambat')->searchable(false)->addClass('text-center'),
            Column::make('pulang_awal')->title('Pulang Awal')->searchable(false)->addClass('text-center'),
            Column::make('sakit')->title('Sakit')->searchable(false)->addClass('text-center'),
            Column::make('izin')->title('Izin')->searchable(false)->addClass('text-center'),
            Column::make('alpha')->title('Alpha')->searchable(false)->addClass('text-center'),
            Column::make('cuti')->title('Cuti')->searchable(false)->addClass('text-center'),
            Column::make('lainnya')->title('Lainnya')->searchable(false)->addClass('text-center'),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->width(60)->addClass('text-center'),
        ];
    }
}
