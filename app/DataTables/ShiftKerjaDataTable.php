<?php

namespace App\DataTables;

use App\Models\JamKerja;
use App\Models\ShiftKerja;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ShiftKerjaDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $dataTable = new EloquentDataTable($query);
        $canDelete = auth()->user()->hasPermission('kehadiran.delete');
        $canUpdate = auth()->user()->hasPermission('kehadiran.update');

        foreach ([
            'senin' => 'seninJamKerja',
            'selasa' => 'selasaJamKerja',
            'rabu' => 'rabuJamKerja',
            'kamis' => 'kamisJamKerja',
            'jumat' => 'jumatJamKerja',
            'sabtu' => 'sabtuJamKerja',
            'minggu' => 'mingguJamKerja',
        ] as $day => $relationship) {
            $dataTable->addColumn($day, function (ShiftKerja $shiftKerja) use ($relationship): string {
                $jamKerja = $shiftKerja->{$relationship};

                return $jamKerja instanceof JamKerja
                    ? "{$jamKerja->jam_datang} s/d {$jamKerja->jam_pulang}"
                    : 'Libur';
            });
        }

        return $dataTable
            ->addColumn('select', function (ShiftKerja $shiftKerja) use ($canDelete): string {
                if (! $canDelete) {
                    return '';
                }

                return '<input type="checkbox" class="form-check-input shift-kerja-select" value="'.$shiftKerja->getKey().'" aria-label="Pilih shift '.e($shiftKerja->nama).'">';
            })
            ->addColumn('action', function (ShiftKerja $shiftKerja) use ($canUpdate, $canDelete): string {
                $showUrl = route('shift-kerja.show', $shiftKerja);
                $editUrl = route('shift-kerja.edit', $shiftKerja);
                $deleteUrl = route('shift-kerja.destroy', $shiftKerja);
                $csrf = csrf_field();
                $method = method_field('DELETE');
                $actions = '
                    <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        <a href="'.e($showUrl).'"
                            class="btn btn-sm btn-info text-white d-inline-flex align-items-center justify-content-center p-0"
                            style="width: 32px; height: 32px;"
                            title="Lihat">
                            <i class="fa-solid fa-eye"></i>
                        </a>';

                if ($canUpdate) {
                    $actions .= '
                        <a href="'.e($editUrl).'"
                            class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0"
                            style="width: 32px; height: 32px;"
                            title="Edit">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>';
                }

                if ($canDelete) {
                    $actions .= '
                        <form action="'.e($deleteUrl).'" method="POST" class="d-inline m-0" data-confirm="Yakin ingin menghapus shift kerja ini?" data-confirm-title="Konfirmasi Hapus" data-confirm-btn="Ya, Hapus">
                            '.$csrf.$method.'
                            <button type="submit"
                                class="btn btn-sm btn-danger d-inline-flex align-items-center justify-content-center p-0"
                                style="width: 32px; height: 32px;"
                                title="Hapus">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>';
                }

                return $actions.'</div>';
            })
            ->rawColumns(['select', 'action'])
            ->setRowId('id');
    }

    public function query(ShiftKerja $model): QueryBuilder
    {
        return $model->newQuery()
            ->with([
                'seninJamKerja:id,jam_datang,jam_pulang',
                'selasaJamKerja:id,jam_datang,jam_pulang',
                'rabuJamKerja:id,jam_datang,jam_pulang',
                'kamisJamKerja:id,jam_datang,jam_pulang',
                'jumatJamKerja:id,jam_datang,jam_pulang',
                'sabtuJamKerja:id,jam_datang,jam_pulang',
                'mingguJamKerja:id,jam_datang,jam_pulang',
            ])
            ->orderBy('nama')
            ->orderBy('id');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('shift-kerja-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('shift-kerja.index', [], false))
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'language' => [
                    'search' => 'Cari Shift Kerja:',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
                    'infoEmpty' => 'Menampilkan 0 sampai 0 dari 0 data',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada shift kerja yang cocok',
                    'emptyTable' => 'Belum ada data shift kerja',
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
            Column::computed('select')->title('')->searchable(false)->orderable(false)->width(40)->addClass('text-center shift-kerja-select-column'),
            Column::make('nama')->title('Nama Shift'),
            Column::computed('senin')->title('Senin')->searchable(false),
            Column::computed('selasa')->title('Selasa')->searchable(false),
            Column::computed('rabu')->title('Rabu')->searchable(false),
            Column::computed('kamis')->title('Kamis')->searchable(false),
            Column::computed('jumat')->title('Jumat')->searchable(false),
            Column::computed('sabtu')->title('Sabtu')->searchable(false),
            Column::computed('minggu')->title('Minggu')->searchable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)->width(120)->addClass('text-center text-nowrap'),
        ];
    }
}
