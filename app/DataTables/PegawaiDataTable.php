<?php

namespace App\DataTables;

use App\Models\Pegawai;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PegawaiDataTable extends DataTable
{
    /**
     * @var array<string, mixed>
     */
    private array $filters = [];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function withFilters(array $filters): static
    {
        $this->filters = $filters;

        return $this;
    }

    /**
     * @param  QueryBuilder<Pegawai>  $query
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addColumn('select', fn (Pegawai $pegawai) => '<input type="checkbox" class="form-check-input pegawai-row-select" value="'.$pegawai->id.'" aria-label="Pilih '.e($pegawai->nama).'">')
            ->editColumn('nip', fn (Pegawai $pegawai) => filled($pegawai->nip) ? $pegawai->nip : '-')
            ->editColumn('nidn', fn (Pegawai $pegawai) => filled($pegawai->nidn) ? $pegawai->nidn : '-')
            ->editColumn('nuptk', fn (Pegawai $pegawai) => filled($pegawai->nuptk) ? $pegawai->nuptk : '-')
            ->addColumn('nama_pegawai', fn (Pegawai $pegawai) => trim(
                ($pegawai->gelar_depan ? $pegawai->gelar_depan.' ' : '')
                .$pegawai->nama
                .($pegawai->gelar_belakang ? ', '.$pegawai->gelar_belakang : '')
            ))
            ->addColumn('jenis_kelamin_label', fn (Pegawai $pegawai) => match ($pegawai->jenis_kelamin) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => '-',
            })
            ->addColumn('unit_kerja', fn (Pegawai $pegawai) => $pegawai->unitKerja?->nama ?: '-')
            ->addColumn('status', fn (Pegawai $pegawai) => $pegawai->statusAktif?->kode ?: '-')
            ->addColumn('action', function (Pegawai $pegawai): string {
                $user = request()->user();
                $buttons = '<div class="d-inline-flex align-items-center gap-1">';
                $buttons .= '<a href="'.e(route('pegawai.show', $pegawai)).'" class="btn btn-info btn-sm text-white btn-action-icon" title="Lihat pegawai" aria-label="Lihat pegawai"><i class="fa-solid fa-eye"></i></a>';

                if ($user->hasPermission('pegawai.update')) {
                    $buttons .= '<a href="'.e(route('pegawai.edit', $pegawai)).'" class="btn btn-warning btn-sm text-white btn-action-icon" title="Edit pegawai" aria-label="Edit pegawai"><i class="fa-solid fa-pen"></i></a>';
                }

                if ($user->hasPermission('pegawai.delete')) {
                    $buttons .= '<form action="'.e(route('pegawai.destroy', $pegawai)).'" method="POST" class="d-inline" data-confirm="Yakin ingin menghapus data pegawai '.e($pegawai->nama).'? Seluruh riwayat dan data terkait pegawai ini akan ikut dihapus." data-confirm-title="Hapus Data Pegawai?" data-confirm-btn="Ya, Hapus">'
                        .csrf_field()
                        .method_field('DELETE')
                        .'<button type="submit" class="btn btn-danger btn-sm btn-action-icon" title="Hapus pegawai" aria-label="Hapus pegawai"><i class="fa-solid fa-trash-can"></i></button></form>';
                }

                return $buttons.'</div>';
            })
            ->rawColumns(['select', 'action'])
            ->setRowId('id');
    }

    /**
     * @return QueryBuilder<Pegawai>
     */
    public function query(Pegawai $model): QueryBuilder
    {
        $scopedUnitIds = request()->user()?->scopedUnitKerjaIds();

        return $model->newQuery()
            ->when(is_array($scopedUnitIds), function (QueryBuilder $query) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->whereIn('unit_kerja_id', $scopedUnitIds);
            })
            ->select([
                'id',
                'nip',
                'nidn',
                'nuptk',
                'nama',
                'gelar_depan',
                'gelar_belakang',
                'jenis_kelamin',
                'unit_kerja_id',
                'status_aktif_id',
                'hubungan_kerja_id',
                'klasifikasi_sdm_id',
            ])
            ->with([
                'unitKerja:id,nama',
                'statusAktif:id,kode,nama',
            ])
            ->when(filled($this->filters['pegawai_search'] ?? null), function (QueryBuilder $query): void {
                $search = $this->filters['pegawai_search'];

                $query->where(function (QueryBuilder $searchQuery) use ($search): void {
                    $searchQuery
                        ->where('nip', 'like', "%{$search}%")
                        ->orWhere('nidn', 'like', "%{$search}%")
                        ->orWhere('nuptk', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('gelar_depan', 'like', "%{$search}%")
                        ->orWhere('gelar_belakang', 'like', "%{$search}%")
                        ->orWhereHas('unitKerja', fn (QueryBuilder $unitQuery) => $unitQuery->where('nama', 'like', "%{$search}%"));
                });
            })
            ->when(filled($this->filters['unit_kerja_id'] ?? null), fn (QueryBuilder $query) => $query
                ->where('unit_kerja_id', $this->filters['unit_kerja_id']))
            ->when(filled($this->filters['homebase_unit_id'] ?? null), fn (QueryBuilder $query) => $query
                ->whereHas('currentHomebase', fn (QueryBuilder $homebaseQuery) => $homebaseQuery
                    ->where('homebase_unit_id', $this->filters['homebase_unit_id'])))
            ->when(filled($this->filters['hubungan_kerja_id'] ?? null), fn (QueryBuilder $query) => $query
                ->where('hubungan_kerja_id', $this->filters['hubungan_kerja_id']))
            ->when(filled($this->filters['status_aktif_id'] ?? null), fn (QueryBuilder $query) => $query
                ->where('status_aktif_id', $this->filters['status_aktif_id']))
            ->when(filled($this->filters['klasifikasi_sdm_id'] ?? null), fn (QueryBuilder $query) => $query
                ->where('klasifikasi_sdm_id', $this->filters['klasifikasi_sdm_id']))
            ->orderBy('nama')
            ->orderBy('id');
    }

    public function html(): HtmlBuilder
    {
        $ajaxUrl = route('pegawai.index', request()->query(), false);

        return $this->builder()
            ->setTableId('pegawai-table')
            ->columns($this->getColumns())
            ->minifiedAjax($ajaxUrl)
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'paging' => true,
                'info' => true,
                'lengthChange' => true,
                'ordering' => false,
                'searching' => false,
                'language' => [
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    'infoEmpty' => 'Menampilkan 0 sampai 0 dari 0 data',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Data tidak ditemukan',
                    'emptyTable' => 'Belum ada data pegawai.',
                    'paginate' => [
                        'first' => '<i class="bi bi-chevron-double-left" title="Pertama" aria-label="Pertama"></i>',
                        'previous' => '<i class="bi bi-chevron-left" title="Sebelumnya" aria-label="Sebelumnya"></i>',
                        'next' => '<i class="bi bi-chevron-right" title="Berikutnya" aria-label="Berikutnya"></i>',
                        'last' => '<i class="bi bi-chevron-double-right" title="Terakhir" aria-label="Terakhir"></i>',
                    ],
                ],
            ])
            ->addTableClass('table table-striped table-hover align-middle w-100');
    }

    public function getColumns(): array
    {
        $columns = [];

        if (request()->user()->hasPermission('pegawai.delete')) {
            $columns[] = Column::computed('select')
                ->title('<input id="selectAllPegawai" type="checkbox" class="form-check-input" aria-label="Pilih semua pegawai di halaman ini">')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false)
                ->width(38)
                ->addClass('text-center');
        }

        return [
            ...$columns,
            Column::make('nip')->title('NUP'),
            Column::make('nidn')->title('NIDN'),
            Column::make('nuptk')->title('NUPTK'),
            Column::computed('nama_pegawai')->title('Nama Pegawai'),
            Column::computed('jenis_kelamin_label')->title('Jenis Kelamin'),
            Column::computed('unit_kerja')->title('Unit Kerja'),
            Column::computed('status')->title('Status'),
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
        return 'Pegawai_'.date('YmdHis');
    }
}
