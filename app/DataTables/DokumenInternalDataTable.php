<?php

namespace App\DataTables;

use App\Models\DokumenInternal;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class DokumenInternalDataTable extends DataTable
{
    private bool $canDelete = false;

    public function setCanDelete(bool $canDelete): void
    {
        $this->canDelete = $canDelete;
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('select', fn (DokumenInternal $dokumenInternal): string => '<input type="checkbox" class="dokumen-internal-checkbox" value="'.$dokumenInternal->id.'">')
            ->addColumn('uploaded_by', function (DokumenInternal $dokumenInternal): string {
                $pegawai = $dokumenInternal->user?->pegawai;

                return $pegawai?->label ?? $dokumenInternal->user?->name ?? '-';
            })
            ->addColumn('file', function (DokumenInternal $dokumenInternal): string {
                if ($dokumenInternal->file_name === null) {
                    return '-';
                }

                $url = route('dokumen-internal.file', $dokumenInternal);

                return '<a href="'.e($url).'">'.e($dokumenInternal->file_name).'</a>';
            })
            ->addColumn('action', function (DokumenInternal $dokumenInternal): string {
                $showUrl = route('dokumen-internal.show', $dokumenInternal);
                $actions = [
                    '<a href="'.e($showUrl).'" class="btn btn-sm btn-info text-white btn-action-icon" title="Lihat dokumen">'
                    .'<i class="fa-solid fa-eye"></i></a>',
                ];

                if ($this->canDelete) {
                    $deleteUrl = route('dokumen-internal.destroy', $dokumenInternal);
                    $actions[] = '<form action="'.e($deleteUrl).'" method="POST" class="d-inline m-0"'
                        .' data-confirm="Yakin ingin menghapus dokumen ini?" data-confirm-title="Konfirmasi Hapus" data-confirm-btn="Ya, Hapus">'
                        .csrf_field().method_field('DELETE')
                        .'<button type="submit" class="btn btn-sm btn-danger btn-action-icon" title="Hapus dokumen">'
                        .'<i class="fa-solid fa-trash-can"></i></button>'
                        .'</form>';
                }

                return implode('<span class="mx-1"></span>', $actions);
            })
            ->rawColumns(['select', 'file', 'action'])
            ->setRowId('id');
    }

    public function query(DokumenInternal $model): QueryBuilder
    {
        return $model->newQuery()
            ->with(['user.pegawai'])
            ->when(filled(request('jenis_dokumen')), fn (QueryBuilder $query) => $query
                ->where('jenis_dokumen', request('jenis_dokumen')))
            ->when(filled(request('menu_referensi')), fn (QueryBuilder $query) => $query
                ->where('menu_referensi', request('menu_referensi')))
            ->when(filled(request('status_dokumen')), fn (QueryBuilder $query) => $query
                ->where('status_dokumen', request('status_dokumen')))
            ->orderByDesc('tanggal_dokumen')
            ->orderByDesc('id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('dokumen-internal-table')
            ->columns($this->getColumns())
            ->minifiedAjax(
                route('dokumen-internal.index', [], false),
                'data.jenis_dokumen = $("#filterJenisDokumen").val(); data.menu_referensi = $("#filterMenuReferensi").val(); data.status_dokumen = $("#filterStatusDokumen").val();',
            )
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'language' => [
                    'search' => 'Cari:',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    'infoEmpty' => 'Menampilkan 0 sampai 0 dari 0 data',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data yang cocok',
                    'emptyTable' => 'Belum ada dokumen internal',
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

    /**
     * @return array<int, Column>
     */
    public function getColumns(): array
    {
        $columns = [];

        if ($this->canDelete) {
            $columns[] = Column::computed('select')
                ->title('<input type="checkbox" id="selectAllDokumenInternal">')
                ->searchable(false)
                ->orderable(false)
                ->addClass('text-center');
        }

        return array_merge($columns, [
            Column::computed('uploaded_by')->title('Diunggah Oleh')->searchable(false)->orderable(false),
            Column::make('no_dokumen')->title('No. Dokumen'),
            Column::make('nama_dokumen')->title('Nama Dokumen'),
            Column::make('jenis_dokumen')->title('Jenis Dokumen'),
            Column::make('menu_referensi')->title('Menu Referensi'),
            Column::make('status_dokumen')->title('Status Dokumen'),
            Column::computed('file')->title('File')->searchable(false)->orderable(false),
            Column::computed('action')
                ->title('Aksi')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false)
                ->addClass('text-center text-nowrap'),
        ]);
    }

    protected function filename(): string
    {
        return 'DokumenInternal_'.date('YmdHis');
    }
}
