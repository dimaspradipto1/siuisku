<?php

namespace App\DataTables;

use App\Models\JatahCuti;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class MonitoringSisaCutiDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('unit_kerja', function (JatahCuti $item) {
                return $item->unit_kerja ? e($item->unit_kerja) : '<span class="text-muted">-</span>';
            })
            ->editColumn('jumlah_cuti', function (JatahCuti $item) {
                return e($this->formatQuantity((float) $item->jumlah_cuti));
            })
            ->addColumn('cuti_dipakai', fn (JatahCuti $item): string => '<span class="fw-semibold text-danger">'.e($this->formatQuantity((float) $item->cuti_dipakai_terhitung)).'</span>')
            ->addColumn('sisa_cuti', fn (JatahCuti $item): string => '<span class="fw-semibold text-success">'.e($this->formatQuantity(
                (float) $item->jumlah_cuti - (float) $item->cuti_dipakai_terhitung,
            )).'</span>')
            ->addColumn('action', function (JatahCuti $item) {
                $updateUrl = route('monitoring-sisa-cuti.update', array_merge(
                    ['jatah_cuti' => $item->id],
                    request()->only(['unit_kerja_id', 'periode_cuti_id', 'jenis_cuti_id']),
                ));
                $cutiDipakai = $this->formatQuantity((float) $item->cuti_dipakai_terhitung);
                $sisaCuti = $this->formatQuantity((float) $item->jumlah_cuti - (float) $item->cuti_dipakai_terhitung);

                return '
                    <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        <button type="button"
                            class="btn btn-sm btn-info text-white d-inline-flex align-items-center justify-content-center p-0"
                            style="width: 32px; height: 32px;"
                            title="Lihat rincian"
                            data-bs-toggle="modal"
                            data-bs-target="#sisaCutiDetailModal"
                            data-nip="'.e($item->nip).'"
                            data-nama="'.e($item->nama_pegawai).'"
                            data-unit="'.e($item->unit_kerja ?? '-').'"
                            data-periode="'.e($item->periode_kode.' - '.$item->periode_nama).'"
                            data-jenis="'.e($item->jenis_cuti).'"
                            data-jumlah="'.e($this->formatQuantity((float) $item->jumlah_cuti)).'"
                            data-dipakai="'.e($cutiDipakai).'"
                            data-sisa="'.e($sisaCuti).'">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                        <button type="button"
                            class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0"
                            style="width: 32px; height: 32px;"
                            title="Ubah jumlah cuti"
                            data-bs-toggle="modal"
                            data-bs-target="#sisaCutiEditModal"
                            data-action="'.e($updateUrl).'"
                            data-jumlah="'.e($item->jumlah_cuti).'">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                    </div>
                ';
            })
            ->rawColumns(['unit_kerja', 'cuti_dipakai', 'sisa_cuti', 'action'])
            ->setRowId('id');
    }

    public function query(JatahCuti $model): QueryBuilder
    {
        $approvedCutiSubquery = '(
            SELECT COALESCE(SUM(pc.lama_cuti), 0)
            FROM pengajuan_cutis pc
            WHERE pc.pegawai_id = jatah_cutis.pegawai_id
              AND pc.status = ?
              AND pc.jenis_cuti_id = jatah_cutis.jenis_cuti_id
              AND (
                  pc.periode_cuti_id = jatah_cutis.periode_cuti_id
                  OR (
                      pc.tanggal_mulai >= periode_cutis.tanggal_mulai
                      AND pc.tanggal_mulai <= periode_cutis.tanggal_selesai
                  )
                  OR (
                      jenis_cutis.kode = ?
                      AND SUBSTR(pc.tanggal_mulai, 1, 4) = SUBSTR(periode_cutis.tanggal_mulai, 1, 4)
                  )
              )
        )';

        $approvedIzinSubquery = '(
            SELECT COALESCE(SUM(pi.lama_izin), 0)
            FROM pengajuan_izins pi
            WHERE pi.pegawai_id = jatah_cutis.pegawai_id
              AND pi.status = ?
              AND pi.potong_cuti = 1
              AND (
                  pi.periode_cuti_id = jatah_cutis.periode_cuti_id
                  OR (
                      pi.tanggal_mulai >= periode_cutis.tanggal_mulai
                      AND pi.tanggal_mulai <= periode_cutis.tanggal_selesai
                  )
                  OR SUBSTR(pi.tanggal_mulai, 1, 4) = SUBSTR(periode_cutis.tanggal_mulai, 1, 4)
              )
        )';

        return $model->newQuery()
            ->join('pegawais', 'pegawais.id', '=', 'jatah_cutis.pegawai_id')
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->join('periode_cutis', 'periode_cutis.id', '=', 'jatah_cutis.periode_cuti_id')
            ->join('jenis_cutis', 'jenis_cutis.id', '=', 'jatah_cutis.jenis_cuti_id')
            ->select([
                'jatah_cutis.*',
                'pegawais.nip',
                'pegawais.nama as nama_pegawai',
                'unit_kerjas.nama as unit_kerja',
                'periode_cutis.kode as periode_kode',
                'periode_cutis.nama as periode_nama',
                'jenis_cutis.nama as jenis_cuti',
            ])
            ->selectRaw(
                "{$approvedCutiSubquery} + CASE WHEN jenis_cutis.kode = ? THEN {$approvedIzinSubquery} ELSE 0 END AS cuti_dipakai_terhitung",
                [
                    PengajuanCuti::STATUS_DISETUJUI,
                    JenisCuti::KODE_TAHUNAN,
                    JenisCuti::KODE_TAHUNAN,
                    PengajuanIzin::STATUS_DISETUJUI,
                ],
            )
            ->when(request()->integer('unit_kerja_id') > 0, function (QueryBuilder $query): void {
                $query->where('pegawais.unit_kerja_id', request()->integer('unit_kerja_id'));
            })
            ->when(request()->integer('periode_cuti_id') > 0, function (QueryBuilder $query): void {
                $query->where('jatah_cutis.periode_cuti_id', request()->integer('periode_cuti_id'));
            })
            ->when(request()->integer('jenis_cuti_id') > 0, function (QueryBuilder $query): void {
                $query->where('jatah_cutis.jenis_cuti_id', request()->integer('jenis_cuti_id'));
            })
            ->orderBy('pegawais.nip')
            ->orderBy('jatah_cutis.id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('monitoring-sisa-cuti-table')
            ->columns($this->getColumns())
            ->minifiedAjax(
                route('monitoring-sisa-cuti.index', [], false),
                'data.unit_kerja_id = $("#filterSisaCutiUnit").val(); data.periode_cuti_id = $("#filterSisaCutiPeriode").val(); data.jenis_cuti_id = $("#filterSisaCutiJenis").val();',
            )
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Sisa Cuti Pegawai:',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    'infoEmpty' => 'Menampilkan 0 sampai 0 dari 0 data',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data yang cocok',
                    'emptyTable' => 'Belum ada data jatah cuti',
                    'paginate' => [
                        'first' => 'Pertama',
                        'last' => 'Terakhir',
                        'next' => 'Berikutnya',
                        'previous' => 'Sebelumnya',
                    ],
                ],
            ])
            ->addTableClass('table table-striped table-hover align-middle w-100');
    }

    public function getColumns(): array
    {
        return [
            Column::make('nip')
                ->title('NUP')
                ->width(140)
                ->addClass('text-center text-nowrap'),
            Column::make('nama_pegawai')
                ->title('Nama Pegawai'),
            Column::make('unit_kerja')
                ->title('Unit Kerja'),
            Column::computed('sisa_cuti')
                ->title('Sisa Cuti')
                ->searchable(false)
                ->orderable(false)
                ->width(100)
                ->addClass('text-center text-nowrap'),
            Column::computed('cuti_dipakai')
                ->title('Cuti Dipakai')
                ->searchable(false)
                ->orderable(false)
                ->width(110)
                ->addClass('text-center text-nowrap'),
            Column::make('jumlah_cuti')
                ->title('Jumlah Cuti')
                ->searchable(false)
                ->orderable(false)
                ->width(110)
                ->addClass('text-center text-nowrap'),
            Column::computed('action')
                ->title('Aksi')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false)
                ->width(90)
                ->addClass('text-center text-nowrap'),
        ];
    }

    protected function filename(): string
    {
        return 'MonitoringSisaCuti_'.date('YmdHis');
    }

    private function formatQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 2, ',', '.'), '0'), ',');
    }
}
