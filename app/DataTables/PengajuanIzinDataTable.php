<?php

namespace App\DataTables;

use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class PengajuanIzinDataTable extends DataTable
{
    private bool $canReview = false;

    private bool $canCancelOwn = false;

    public function setAccess(bool $canReview, bool $canCancelOwn): void
    {
        $this->canReview = $canReview;
        $this->canCancelOwn = $canCancelOwn;
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->editColumn('keterangan', fn (PengajuanIzin $pengajuan): string => str($pengajuan->keterangan)->limit(70)->toString())
            ->editColumn('lama_izin', fn (PengajuanIzin $pengajuan): string => $pengajuan->lama_izin.' Hari')
            ->editColumn('status', fn (PengajuanIzin $pengajuan): string => '<span class="badge '.$pengajuan->statusBadgeClass().'">'.$pengajuan->statusLabel().'</span>')
            ->editColumn('created_at', fn (PengajuanIzin $pengajuan): string => $pengajuan->created_at?->format('d M Y') ?? '-')
            ->addColumn('select', function (PengajuanIzin $pengajuan): string {
                if (
                    $pengajuan->status !== PengajuanIzin::STATUS_DIAJUKAN
                    || (! $this->canReview && ! $this->canCancelOwn)
                ) {
                    return '';
                }

                return '<input type="checkbox" class="form-check-input pengajuan-izin-select" value="'.e((string) $pengajuan->id).'" aria-label="Pilih permohonan izin '.$pengajuan->id.'">';
            })
            ->addColumn('action', function (PengajuanIzin $pengajuan): string {
                $details = [
                    'data-nip' => $pengajuan->nip,
                    'data-nama' => $pengajuan->nama_pegawai,
                    'data-unit' => $pengajuan->unit_kerja,
                    'data-jenis' => $pengajuan->jenis_izin,
                    'data-mulai' => $pengajuan->tanggal_mulai?->format('d M Y'),
                    'data-selesai' => $pengajuan->tanggal_selesai?->format('d M Y'),
                    'data-lama' => $pengajuan->lama_izin.' Hari Kalender',
                    'data-keterangan' => $pengajuan->keterangan,
                    'data-status' => $pengajuan->statusLabel(),
                    'data-potong' => $pengajuan->potong_cuti ? 'Ya' : 'Tidak',
                ];
                $attributes = '';

                foreach ($details as $attribute => $value) {
                    $attributes .= ' '.$attribute.'="'.e((string) ($value ?? '-')).'"';
                }

                return '<button type="button" class="btn btn-sm btn-info text-white btn-action-icon" title="Lihat rincian"'
                    .' data-bs-toggle="modal" data-bs-target="#pengajuanIzinDetailModal"'.$attributes.'>'
                    .'<i class="fa-solid fa-eye"></i></button>';
            })
            ->rawColumns(['select', 'status', 'action'])
            ->setRowId('id');
    }

    public function query(PengajuanIzin $model): QueryBuilder
    {
        $canReview = request()->user()?->hasPermission('cuti.approve') ?? false;
        $pegawaiId = $canReview
            ? null
            : Pegawai::query()->where('user_id', request()->user()?->id)->value('id');

        return $model->newQuery()
            ->join('pegawais', 'pegawais.id', '=', 'pengajuan_izins.pegawai_id')
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->join('jenis_izins', 'jenis_izins.id', '=', 'pengajuan_izins.jenis_izin_id')
            ->select([
                'pengajuan_izins.*',
                'pegawais.nip',
                'pegawais.nama as nama_pegawai',
                'pegawais.unit_kerja_id',
                'unit_kerjas.nama as unit_kerja',
                'jenis_izins.nama as jenis_izin',
            ])
            ->when(! $canReview, function (QueryBuilder $query) use ($pegawaiId): void {
                if ($pegawaiId === null) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where('pengajuan_izins.pegawai_id', $pegawaiId);
            })
            ->when(request()->integer('unit_kerja_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pegawais.unit_kerja_id', request()->integer('unit_kerja_id')))
            ->when(request()->integer('jenis_izin_id') > 0, fn (QueryBuilder $query) => $query
                ->where('pengajuan_izins.jenis_izin_id', request()->integer('jenis_izin_id')))
            ->when(
                request()->filled('status') && array_key_exists((string) request()->query('status'), PengajuanIzin::STATUSES),
                fn (QueryBuilder $query) => $query->where('pengajuan_izins.status', request()->query('status')),
            )
            ->orderByDesc('pengajuan_izins.created_at')
            ->orderByDesc('pengajuan_izins.id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('pengajuan-izin-table')
            ->columns($this->getColumns())
            ->minifiedAjax(
                route('pengajuan-izin.index', [], false),
                'data.unit_kerja_id = $("#filterPengajuanIzinUnit").val(); data.jenis_izin_id = $("#filterPengajuanIzinJenis").val(); data.status = $("#filterPengajuanIzinStatus").val();',
            )
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Pengajuan Izin',
                    'lengthMenu' => '_MENU_ baris',
                    'info' => 'Hal _PAGE_ dari _PAGES_ (_TOTAL_ data)',
                    'infoEmpty' => 'Belum ada permohonan izin',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada permohonan izin yang cocok',
                    'emptyTable' => 'Data kosong',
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
            Column::computed('select')->title(($this->canReview || $this->canCancelOwn)
                ? '<input type="checkbox" class="form-check-input" id="selectAllPengajuanIzin" aria-label="Pilih semua">'
                : '')
                ->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(44)->addClass('text-center'),
            Column::make('nip')->title('NIP')->searchable(true)->width(100),
            Column::make('nama_pegawai')->title('Nama Pegawai')->searchable(true),
            Column::make('jenis_izin')->title('Jenis Izin')->searchable(true),
            Column::make('keterangan')->title('Keterangan Izin')->searchable(true),
            Column::make('lama_izin')->title('Lama Izin')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('status')->title('Status')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('created_at')->title('Tgl. Diajukan')->searchable(false)->width(105)->addClass('text-center text-nowrap'),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(55)->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'PengajuanIzin_'.date('YmdHis');
    }
}
