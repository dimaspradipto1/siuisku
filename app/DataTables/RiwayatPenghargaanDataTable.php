<?php

namespace App\DataTables;

use App\Models\RiwayatPenghargaan;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RiwayatPenghargaanDataTable extends DataTable
{
    private bool $canUpdate = false;

    private bool $canDelete = false;

    public function setAccess(bool $canUpdate, bool $canDelete): void
    {
        $this->canUpdate = $canUpdate;
        $this->canDelete = $canDelete;
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn(
                'tanggal_penghargaan',
                fn (RiwayatPenghargaan $riwayat): string => $riwayat->tanggal_penghargaan->format('d-m-Y'),
            )
            ->editColumn('jenis_penghargaan', fn (RiwayatPenghargaan $riwayat): string => $riwayat->jenis_penghargaan ?? '-')
            ->addColumn('action', function (RiwayatPenghargaan $riwayat): string {
                $actions = [];

                if ($this->canUpdate) {
                    $editUrl = route('riwayat-penghargaan.edit', $riwayat);
                    $actions[] = '<a href="'.e($editUrl).'" class="btn btn-sm btn-info text-white btn-action-icon" title="Lihat dan ubah penghargaan">'
                        .'<i class="fa-solid fa-eye"></i></a>';
                }

                if ($this->canDelete) {
                    $deleteUrl = route('riwayat-penghargaan.destroy', $riwayat);
                    $actions[] = '<form action="'.e($deleteUrl).'" method="POST" class="d-inline m-0"'
                        .' data-confirm="Yakin ingin menghapus penghargaan ini?" data-confirm-title="Konfirmasi Hapus" data-confirm-btn="Ya, Hapus">'
                        .csrf_field().method_field('DELETE')
                        .'<button type="submit" class="btn btn-sm btn-danger btn-action-icon" title="Hapus penghargaan">'
                        .'<i class="fa-solid fa-trash-can"></i></button>'
                        .'</form>';
                }

                return implode('<span class="mx-1"></span>', $actions);
            })
            ->rawColumns(['action'])
            ->setRowId('id');
    }

    public function query(RiwayatPenghargaan $model): QueryBuilder
    {
        return $model->newQuery()
            ->join('pegawais', 'pegawais.id', '=', 'riwayat_penghargaans.pegawai_id')
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->leftJoin('klasifikasi_sdms', 'klasifikasi_sdms.id', '=', 'pegawais.klasifikasi_sdm_id')
            ->leftJoin('jenis_penghargaans', 'jenis_penghargaans.id', '=', 'riwayat_penghargaans.jenis_penghargaan_id')
            ->select([
                'riwayat_penghargaans.*',
                'pegawais.nip',
                'pegawais.nama as nama_pegawai',
                'pegawais.unit_kerja_id',
                'pegawais.klasifikasi_sdm_id',
                'unit_kerjas.nama as unit_kerja',
                'klasifikasi_sdms.nama as jabatan_akademik',
                'jenis_penghargaans.nama as jenis_penghargaan',
            ])
            ->when(request()->integer('unit_kerja_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pegawais.unit_kerja_id', request()->integer('unit_kerja_id')))
            ->when(request()->integer('klasifikasi_sdm_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pegawais.klasifikasi_sdm_id', request()->integer('klasifikasi_sdm_id')))
            ->when(request()->integer('jenis_penghargaan_id') > 0, fn (QueryBuilder $query) => $query
                ->where('riwayat_penghargaans.jenis_penghargaan_id', request()->integer('jenis_penghargaan_id')))
            ->orderByDesc('riwayat_penghargaans.tanggal_penghargaan')
            ->orderByDesc('riwayat_penghargaans.id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('riwayat-penghargaan-table')
            ->columns($this->getColumns())
            ->minifiedAjax(
                route('riwayat-penghargaan.index', [], false),
                'data.unit_kerja_id = $("#filterPenghargaanUnit").val(); data.klasifikasi_sdm_id = $("#filterPenghargaanKlasifikasi").val(); data.jenis_penghargaan_id = $("#filterPenghargaanJenis").val();',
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
                    'emptyTable' => 'Belum ada riwayat penghargaan',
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
        return [
            Column::make('nip')
                ->title('NIP')
                ->name('pegawais.nip')
                ->addClass('text-nowrap'),
            Column::make('nama_pegawai')
                ->title('Nama Pegawai')
                ->name('pegawais.nama'),
            Column::make('tanggal_penghargaan')
                ->title('Tgl. Penghargaan')
                ->name('riwayat_penghargaans.tanggal_penghargaan')
                ->addClass('text-nowrap'),
            Column::make('jenis_penghargaan')
                ->title('Jenis Penghargaan')
                ->name('jenis_penghargaans.nama'),
            Column::make('nama_penghargaan')
                ->title('Penghargaan')
                ->name('riwayat_penghargaans.nama_penghargaan'),
            Column::computed('action')
                ->title('Aksi')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false)
                ->addClass('text-center text-nowrap'),
        ];
    }

    protected function filename(): string
    {
        return 'RiwayatPenghargaan_'.date('YmdHis');
    }
}
