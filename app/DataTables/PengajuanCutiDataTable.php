<?php

namespace App\DataTables;

use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PengajuanCutiDataTable extends DataTable
{
    private bool $canReview = false;

    public function setReviewAccess(bool $canReview): void
    {
        $this->canReview = $canReview;
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('keperluan', fn (PengajuanCuti $pengajuan): string => str($pengajuan->keperluan)->limit(70)->toString())
            ->editColumn('lama_cuti', fn (PengajuanCuti $pengajuan): string => $pengajuan->lama_cuti.' Hari')
            ->editColumn('status', fn (PengajuanCuti $pengajuan): string => '<span class="badge '.$pengajuan->statusBadgeClass().'">'.$pengajuan->statusLabel().'</span>')
            ->editColumn('created_at', fn (PengajuanCuti $pengajuan): string => $pengajuan->created_at?->format('d M Y') ?? '-')
            ->addColumn('select', function (PengajuanCuti $pengajuan): string {
                if (! $this->canReview) {
                    return '';
                }

                return '<input type="checkbox" class="form-check-input pengajuan-cuti-select" value="'.e((string) $pengajuan->id).'" aria-label="Pilih pengajuan '.$pengajuan->id.'">';
            })
            ->addColumn('action', function (PengajuanCuti $pengajuan): string {
                $details = [
                    'data-nip' => $pengajuan->nip,
                    'data-nama' => $pengajuan->nama_pegawai,
                    'data-unit' => $pengajuan->unit_kerja,
                    'data-jenis' => $pengajuan->jenis_cuti,
                    'data-periode' => $pengajuan->periode_kode.' - '.$pengajuan->periode_nama,
                    'data-mulai' => $pengajuan->tanggal_mulai?->format('d M Y'),
                    'data-selesai' => $pengajuan->tanggal_selesai?->format('d M Y'),
                    'data-lama' => $pengajuan->lama_cuti.' Hari Kerja',
                    'data-keperluan' => $pengajuan->keperluan,
                    'data-status' => $pengajuan->statusLabel(),
                ];
                $attributes = '';

                foreach ($details as $attribute => $value) {
                    $attributes .= ' '.$attribute.'="'.e((string) ($value ?? '-')).'"';
                }

                return '<button type="button" class="btn btn-sm btn-info text-white btn-action-icon" title="Lihat rincian"'
                    .' data-bs-toggle="modal" data-bs-target="#pengajuanCutiDetailModal"'.$attributes.'>'
                    .'<i class="fa-solid fa-eye"></i></button>';
            })
            ->rawColumns(['select', 'status', 'action'])
            ->setRowId('id');
    }

    public function query(PengajuanCuti $model): QueryBuilder
    {
        $canReview = request()->user()?->hasPermission('cuti.approve') ?? false;
        $pegawaiId = $canReview
            ? null
            : Pegawai::query()->where('user_id', request()->user()?->id)->value('id');

        return $model->newQuery()
            ->join('pegawais', 'pegawais.id', '=', 'pengajuan_cutis.pegawai_id')
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->join('jenis_cutis', 'jenis_cutis.id', '=', 'pengajuan_cutis.jenis_cuti_id')
            ->join('periode_cutis', 'periode_cutis.id', '=', 'pengajuan_cutis.periode_cuti_id')
            ->select([
                'pengajuan_cutis.*',
                'pegawais.nip',
                'pegawais.nama as nama_pegawai',
                'pegawais.unit_kerja_id',
                'unit_kerjas.nama as unit_kerja',
                'jenis_cutis.nama as jenis_cuti',
                'periode_cutis.kode as periode_kode',
                'periode_cutis.nama as periode_nama',
            ])
            ->when(! $canReview, function (QueryBuilder $query) use ($pegawaiId): void {
                if ($pegawaiId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('pengajuan_cutis.pegawai_id', $pegawaiId);
            })
            ->when(request()->integer('unit_kerja_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pegawais.unit_kerja_id', request()->integer('unit_kerja_id')))
            ->when(request()->integer('periode_cuti_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pengajuan_cutis.periode_cuti_id', request()->integer('periode_cuti_id')))
            ->when(
                request()->filled('status') && array_key_exists((string) request()->query('status'), PengajuanCuti::STATUSES),
                fn (QueryBuilder $query) => $query->where('pengajuan_cutis.status', request()->query('status')),
            )
            ->orderByDesc('pengajuan_cutis.created_at')
            ->orderByDesc('pengajuan_cutis.id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('pengajuan-cuti-table')
            ->columns($this->getColumns())
            ->minifiedAjax(
                route('pengajuan-cuti.index', [], false),
                'data.unit_kerja_id = $("#filterPengajuanCutiUnit").val(); data.periode_cuti_id = $("#filterPengajuanCutiPeriode").val(); data.status = $("#filterPengajuanCutiStatus").val();',
            )
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Validasi Pengajuan Cuti',
                    'lengthMenu' => '_MENU_ baris',
                    'info' => 'Hal _PAGE_ dari _PAGES_ (_TOTAL_ data)',
                    'infoEmpty' => 'Belum ada pengajuan cuti',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada pengajuan cuti yang cocok',
                    'emptyTable' => 'Belum ada data pengajuan cuti',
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
            Column::computed('select')->title($this->canReview
                ? '<input type="checkbox" class="form-check-input" id="selectAllPengajuanCuti" aria-label="Pilih semua">'
                : '')
                ->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(44)->addClass('text-center'),
            Column::make('nip')->title('NIP')->searchable(true)->width(100),
            Column::make('nama_pegawai')->title('Nama Pegawai')->searchable(true),
            Column::make('jenis_cuti')->title('Jenis Cuti')->searchable(true),
            Column::make('keperluan')->title('Keperluan')->searchable(true),
            Column::make('lama_cuti')->title('Lama Cuti')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('status')->title('Status')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('created_at')->title('Tgl. Diajukan')->searchable(false)->width(105)->addClass('text-center text-nowrap'),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(55)->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'PengajuanCuti_'.date('YmdHis');
    }
}
