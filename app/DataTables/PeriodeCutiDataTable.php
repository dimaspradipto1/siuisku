<?php

namespace App\DataTables;

use App\Models\PeriodeCuti;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PeriodeCutiDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('tanggal_mulai', function (PeriodeCuti $item) {
                return e($item->tanggal_mulai->locale('id')->translatedFormat('j M Y'));
            })
            ->editColumn('tanggal_selesai', function (PeriodeCuti $item) {
                return e($item->tanggal_selesai->locale('id')->translatedFormat('j M Y'));
            })
            ->addColumn('action', function (PeriodeCuti $item) {
                $updateUrl = route('periode-cuti.update', $item);
                $deleteUrl = route('periode-cuti.destroy', $item);
                $csrf = csrf_field();
                $method = method_field('DELETE');

                return '
                    <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        <button type="button"
                            class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0 btn-inline-edit-periode"
                            style="width: 32px; height: 32px;"
                            title="Edit"
                            data-id="'.$item->id.'"
                            data-kode="'.e($item->kode).'"
                            data-nama="'.e($item->nama).'"
                            data-tanggal-mulai="'.$item->tanggal_mulai->format('Y-m-d').'"
                            data-tanggal-selesai="'.$item->tanggal_selesai->format('Y-m-d').'"
                            data-action="'.e($updateUrl).'">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        <form action="'.e($deleteUrl).'" method="POST" class="d-inline m-0" data-confirm="Yakin ingin menghapus periode cuti ini?" data-confirm-title="Konfirmasi Hapus" data-confirm-btn="Ya, Hapus">
                            '.$csrf.$method.'
                            <button type="submit"
                                class="btn btn-sm btn-danger d-inline-flex align-items-center justify-content-center p-0"
                                style="width: 32px; height: 32px;"
                                title="Hapus">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                ';
            })
            ->rawColumns(['action'])
            ->setRowId('id');
    }

    public function query(PeriodeCuti $model): QueryBuilder
    {
        return $model->newQuery()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('periode-cuti-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('periode-cuti.index', [], false))
            ->pageLength(25)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari:',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    'infoEmpty' => 'Menampilkan 0 sampai 0 dari 0 data',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data yang cocok',
                    'emptyTable' => 'Data periode cuti masih kosong',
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

    public function getColumns(): array
    {
        return [
            Column::make('kode')
                ->title('Kode Periode')
                ->width(120)
                ->addClass('text-center text-nowrap'),
            Column::make('nama')
                ->title('Nama Periode'),
            Column::make('tanggal_mulai')
                ->title('Tgl Mulai')
                ->width(150)
                ->addClass('text-center text-nowrap'),
            Column::make('tanggal_selesai')
                ->title('Tgl Selesai')
                ->width(150)
                ->addClass('text-center text-nowrap'),
            Column::computed('action')
                ->title('Aksi')
                ->exportable(false)
                ->printable(false)
                ->width(105)
                ->addClass('text-center text-nowrap'),
        ];
    }

    protected function filename(): string
    {
        return 'PeriodeCuti_'.date('YmdHis');
    }
}
