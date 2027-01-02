<?php

namespace App\DataTables;

use App\Models\Pegawai;
use App\Models\PengajuanIzin;
use App\Services\ApprovalWorkflowService;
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
            ->editColumn('created_at', fn (PengajuanIzin $pengajuan): string => $pengajuan->created_at?->locale('id')->translatedFormat('d M Y') ?? '-')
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
                $milestones = app(ApprovalWorkflowService::class)->buildMilestoneTimeline(
                    $pengajuan,
                    ApprovalWorkflowService::KODE_IZIN,
                    $pengajuan->nama_pegawai,
                );

                $details = [
                    'data-nip' => $pengajuan->nip,
                    'data-nama' => $pengajuan->nama_pegawai,
                    'data-unit' => $pengajuan->unit_kerja,
                    'data-jenis' => $pengajuan->jenis_izin,
                    'data-mulai' => $pengajuan->tanggal_mulai?->locale('id')->translatedFormat('d F Y'),
                    'data-selesai' => $pengajuan->tanggal_selesai?->locale('id')->translatedFormat('d F Y'),
                    'data-lama' => $pengajuan->lama_izin.' Hari Kalender',
                    'data-keterangan' => $pengajuan->keterangan,
                    'data-status' => $pengajuan->statusLabel(),
                    'data-status-badge' => $pengajuan->statusBadgeClass(),
                    'data-potong' => $pengajuan->potong_cuti ? 'Ya' : 'Tidak',
                    'data-dokumen-url' => $pengajuan->dokumen_path ? route('portal.izin.dokumen', $pengajuan) : '',
                    'data-milestones' => json_encode($milestones, JSON_UNESCAPED_UNICODE),
                ];
                $attributes = '';

                foreach ($details as $attribute => $value) {
                    $attributes .= ' '.$attribute.'="'.e((string) ($value ?? '-')).'"';
                }

                $buttons = '<div class="d-inline-flex align-items-center justify-content-center gap-1">';
                $buttons .= '<a href="'.e(route('surat.izin.show', $pengajuan)).'" target="_blank" class="btn btn-sm btn-outline-success btn-action-icon" title="Lihat / Cetak Surat Resmi A4">'
                    .'<i class="bi bi-printer"></i></a>';
                $buttons .= '<button type="button" class="btn btn-sm btn-outline-primary" title="Lihat Detail & Milestone"'
                    .' data-bs-toggle="modal" data-bs-target="#pengajuanIzinDetailModal"'.$attributes.'>'
                    .'<i class="bi bi-eye me-1"></i>Detail</button>';
                if ($pengajuan->dokumen_path) {
                    $buttons .= '<a href="'.e(route('portal.izin.dokumen', $pengajuan)).'" target="_blank" class="btn btn-sm btn-outline-danger btn-action-icon" title="Lihat Dokumen PDF">'
                        .'<i class="bi bi-file-earmark-pdf"></i></a>';
                }
                if (request()->user()?->isSuperAdmin()) {
                    $buttons .= '<form action="'.e(route('pengajuan-izin.destroy', $pengajuan)).'" method="POST" class="d-inline" onsubmit="return confirm(\'Hapus permanen data permohonan izin ini?\')">'
                        .csrf_field()
                        .method_field('DELETE')
                        .'<button type="submit" class="btn btn-sm btn-danger btn-action-icon" title="Hapus Permanen (Super Admin)"><i class="bi bi-trash"></i></button>'
                        .'</form>';
                }
                $buttons .= '</div>';

                return $buttons;
            })
            ->rawColumns(['select', 'status', 'action'])
            ->setRowId('id');
    }

    public function query(PengajuanIzin $model): QueryBuilder
    {
        $user = request()->user();
        $canReview = $user?->hasPermission('cuti.approve') ?? false;
        $scopedUnitIds = $canReview ? $user?->scopedUnitKerjaIds() : null;
        $pegawaiId = $canReview
            ? null
            : Pegawai::query()->where('user_id', $user?->id)->value('id');

        return $model->newQuery()
            ->with('approvalLogs.approver:id,name')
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
            ->when($canReview && is_array($scopedUnitIds), function (QueryBuilder $query) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->where(function (QueryBuilder $q) use ($scopedUnitIds): void {
                    $q->whereIn('pegawais.unit_kerja_id', $scopedUnitIds)
                        ->orWhereExists(function ($sub) use ($scopedUnitIds): void {
                            $sub->selectRaw('1')
                                ->from('user_roles')
                                ->whereColumn('user_roles.user_id', 'pegawais.user_id')
                                ->whereIn('user_roles.unit_kerja_id', $scopedUnitIds);
                        });
                });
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
            Column::make('nip')->title('NUP')->searchable(true)->width(100),
            Column::make('nama_pegawai')->title('Nama Pegawai')->searchable(true),
            Column::make('jenis_izin')->title('Jenis Izin')->searchable(true),
            Column::make('keterangan')->title('Keterangan Izin')->searchable(true),
            Column::make('lama_izin')->title('Lama Izin')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('status')->title('Status')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('created_at')->title('Tgl. Diajukan')->searchable(false)->width(105)->addClass('text-center text-nowrap'),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(80)->addClass('text-center text-nowrap'),
        ];
    }

    protected function filename(): string
    {
        return 'PengajuanIzin_'.date('YmdHis');
    }
}
