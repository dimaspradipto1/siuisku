<?php

namespace App\DataTables;

use App\Models\RiwayatPelanggaran;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class RiwayatPelanggaranDataTable extends DataTable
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
                'tanggal_pelanggaran',
                fn (RiwayatPelanggaran $riwayat): string => $riwayat->tanggal_pelanggaran->format('d-m-Y'),
            )
            ->addColumn('action', function (RiwayatPelanggaran $riwayat): string {
                $actions = [];

                if ($this->canUpdate) {
                    $editUrl = route('riwayat-pelanggaran.edit', $riwayat);
                    $actions[] = '<a href="'.e($editUrl).'" class="btn btn-sm btn-info text-white btn-action-icon" title="Lihat dan ubah pelanggaran">'
                        .'<i class="fa-solid fa-eye"></i></a>';
                }

                if ($this->canDelete) {
                    $deleteUrl = route('riwayat-pelanggaran.destroy', $riwayat);
                    $actions[] = '<form action="'.e($deleteUrl).'" method="POST" class="d-inline m-0"'
                        .' data-confirm="Yakin ingin menghapus pelanggaran ini?" data-confirm-title="Konfirmasi Hapus" data-confirm-btn="Ya, Hapus">'
                        .csrf_field().method_field('DELETE')
                        .'<button type="submit" class="btn btn-sm btn-danger btn-action-icon" title="Hapus pelanggaran">'
                        .'<i class="fa-solid fa-trash-can"></i></button>'
                        .'</form>';
                }

                return implode('<span class="mx-1"></span>', $actions);
            })
            ->rawColumns(['action'])
            ->setRowId('id');
    }

    public function query(RiwayatPelanggaran $model): QueryBuilder
    {
        return $model->newQuery()
            ->join('pegawais', 'pegawais.id', '=', 'riwayat_pelanggarans.pegawai_id')
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->leftJoin('klasifikasi_sdms', 'klasifikasi_sdms.id', '=', 'pegawais.klasifikasi_sdm_id')
            ->join('jenis_pelanggarans', 'jenis_pelanggarans.id', '=', 'riwayat_pelanggarans.jenis_pelanggaran_id')
            ->select([
                'riwayat_pelanggarans.*',
                'pegawais.nip',
                'pegawais.nama as nama_pegawai',
                'pegawais.unit_kerja_id',
                'pegawais.klasifikasi_sdm_id',
                'unit_kerjas.nama as unit_kerja',
                'klasifikasi_sdms.nama as jabatan_akademik',
                'jenis_pelanggarans.nama as jenis_pelanggaran',
            ])
            ->when(request()->integer('unit_kerja_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pegawais.unit_kerja_id', request()->integer('unit_kerja_id')))
            ->when(request()->integer('klasifikasi_sdm_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pegawais.klasifikasi_sdm_id', request()->integer('klasifikasi_sdm_id')))
            ->when(request()->integer('jenis_pelanggaran_id') > 0, fn (QueryBuilder $query) => $query
                ->where('riwayat_pelanggarans.jenis_pelanggaran_id', request()->integer('jenis_pelanggaran_id')))
            ->orderByDesc('riwayat_pelanggarans.tanggal_pelanggaran')
            ->orderByDesc('riwayat_pelanggarans.id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('riwayat-pelanggaran-table')
            ->columns($this->getColumns())
            ->minifiedAjax(
                route('riwayat-pelanggaran.index', [], false),
                'data.unit_kerja_id = $("#filterPelanggaranUnit").val(); data.klasifikasi_sdm_id = $("#filterPelanggaranKlasifikasi").val(); data.jenis_pelanggaran_id = $("#filterPelanggaranJenis").val();',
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
                    'emptyTable' => 'Belum ada riwayat pelanggaran',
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
                ->title('NUP')
                ->name('pegawais.nip')
                ->addClass('text-nowrap'),
            Column::make('nama_pegawai')
                ->title('Nama Pegawai')
                ->name('pegawais.nama'),
            Column::make('tanggal_pelanggaran')
                ->title('Tgl. Pelanggaran')
                ->name('riwayat_pelanggarans.tanggal_pelanggaran')
                ->addClass('text-nowrap'),
            Column::make('jenis_pelanggaran')
                ->title('Jenis Pelanggaran')
                ->name('jenis_pelanggarans.nama'),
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
        return 'RiwayatPelanggaran_'.date('YmdHis');
    }
}
