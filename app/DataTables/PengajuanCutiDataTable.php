<?php

namespace App\DataTables;

use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Services\ApprovalWorkflowService;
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
            ->editColumn('created_at', fn (PengajuanCuti $pengajuan): string => $pengajuan->created_at?->locale('id')->translatedFormat('d M Y') ?? '-')
            ->addColumn('select', function (PengajuanCuti $pengajuan): string {
                if (! $this->canReview) {
                    return '';
                }

                $user = request()->user();
                $canAct = $user !== null
                    && $pengajuan->status === PengajuanCuti::STATUS_DIAJUKAN
                    && app(ApprovalWorkflowService::class)->canApprove($user, $pengajuan, ApprovalWorkflowService::KODE_CUTI);

                if (! $canAct) {
                    return '<input type="checkbox" class="form-check-input" disabled title="Menunggu tahap validasi lainnya atau sudah diproses" aria-label="Tidak dapat diproses pada tahap Anda">';
                }

                return '<input type="checkbox" class="form-check-input pengajuan-cuti-select" value="'.e((string) $pengajuan->id).'" aria-label="Pilih pengajuan '.$pengajuan->id.'">';
            })
            ->addColumn('action', function (PengajuanCuti $pengajuan): string {
                $milestones = app(ApprovalWorkflowService::class)->buildMilestoneTimeline(
                    $pengajuan,
                    ApprovalWorkflowService::KODE_CUTI,
                    $pengajuan->nama_pegawai,
                );

                $details = [
                    'data-nip' => $pengajuan->nip,
                    'data-nama' => $pengajuan->nama_pegawai,
                    'data-unit' => $pengajuan->unit_kerja,
                    'data-jenis' => $pengajuan->jenis_cuti,
                    'data-periode' => $pengajuan->periode_kode.' - '.$pengajuan->periode_nama,
                    'data-mulai' => $pengajuan->tanggal_mulai?->locale('id')->translatedFormat('d F Y'),
                    'data-selesai' => $pengajuan->tanggal_selesai?->locale('id')->translatedFormat('d F Y'),
                    'data-lama' => $pengajuan->lama_cuti.' Hari Kerja',
                    'data-keperluan' => $pengajuan->keperluan,
                    'data-status' => $pengajuan->statusLabel(),
                    'data-status-badge' => $pengajuan->statusBadgeClass(),
                    'data-dokumen-url' => $pengajuan->dokumen_path ? route('portal.cuti.dokumen', $pengajuan) : '',
                    'data-milestones' => json_encode($milestones, JSON_UNESCAPED_UNICODE),
                ];
                $attributes = '';

                foreach ($details as $attribute => $value) {
                    $attributes .= ' '.$attribute.'="'.e((string) ($value ?? '-')).'"';
                }

                $buttons = '<div class="d-inline-flex align-items-center justify-content-center gap-1">';
                $buttons .= '<a href="'.e(route('surat.cuti.show', $pengajuan)).'" target="_blank" class="btn btn-sm btn-outline-success btn-action-icon" title="Lihat / Cetak Surat Resmi A4">'
                    .'<i class="bi bi-printer"></i></a>';
                $buttons .= '<button type="button" class="btn btn-sm btn-outline-primary" title="Lihat Detail & Milestone"'
                    .' data-bs-toggle="modal" data-bs-target="#pengajuanCutiDetailModal"'.$attributes.'>'
                    .'<i class="bi bi-eye me-1"></i>Detail</button>';
                if ($pengajuan->dokumen_path) {
                    $buttons .= '<a href="'.e(route('portal.cuti.dokumen', $pengajuan)).'" target="_blank" class="btn btn-sm btn-outline-danger btn-action-icon" title="Lihat Dokumen PDF">'
                        .'<i class="bi bi-file-earmark-pdf"></i></a>';
                }
                if (request()->user()?->isSuperAdmin()) {
                    $buttons .= '<form action="'.e(route('pengajuan-cuti.destroy', $pengajuan)).'" method="POST" class="d-inline" onsubmit="return confirm(\'Hapus permanen data pengajuan cuti ini?\')">'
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

    public function query(PengajuanCuti $model): QueryBuilder
    {
        $user = request()->user();
        $canReview = $user?->hasPermission('cuti.approve') ?? false;
        $scopedUnitIds = $canReview ? $user?->scopedUnitKerjaIds() : null;
        $pegawaiId = $canReview
            ? null
            : Pegawai::query()->where('user_id', $user?->id)->value('id');

        return $model->newQuery()
            ->with(['approvalLogs.approver:id,name', 'pegawai.user.userRoles'])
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
            Column::make('nip')->title('NUP')->searchable(true)->width(100),
            Column::make('nama_pegawai')->title('Nama Pegawai')->searchable(true),
            Column::make('jenis_cuti')->title('Jenis Cuti')->searchable(true),
            Column::make('keperluan')->title('Keperluan')->searchable(true),
            Column::make('lama_cuti')->title('Lama Cuti')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('status')->title('Status')->searchable(false)->width(95)->addClass('text-center'),
            Column::make('created_at')->title('Tgl. Diajukan')->searchable(false)->width(105)->addClass('text-center text-nowrap'),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->searchable(false)->orderable(false)->width(80)->addClass('text-center text-nowrap'),
        ];
    }

    protected function filename(): string
    {
        return 'PengajuanCuti_'.date('YmdHis');
    }
}
