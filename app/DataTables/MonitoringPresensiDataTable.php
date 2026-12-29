<?php

namespace App\DataTables;

use App\Http\Controllers\SettingKalenderController;
use App\Models\HariLibur;
use App\Models\JenisKehadiran;
use App\Models\Pegawai;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class MonitoringPresensiDataTable extends DataTable
{
    /**
     * @var array<int, CarbonImmutable>
     */
    private array $periodDates = [];

    private string $periodStart;

    private string $periodEnd;

    private int $periodMonth = 1;

    private int $periodYear = 2026;

    /** @var array<string, array{kategori: string, nama: string}> */
    private array $holidayMap = [];

    public function forPeriod(CarbonImmutable $periodStart, CarbonImmutable $periodEnd): self
    {
        $this->periodStart = $periodStart->toDateString();
        $this->periodEnd = $periodEnd->toDateString();
        $this->periodMonth = $periodEnd->month;
        $this->periodYear = $periodEnd->year;
        $this->periodDates = [];

        for ($date = $periodStart; $date->lte($periodEnd); $date = $date->addDay()) {
            $this->periodDates[] = $date;
        }

        // Load National & Academic Holidays for this period so weekends/holidays aren't marked Alpha
        $this->holidayMap = [];
        SettingKalenderController::ensureNationalHolidaysForYear($periodStart->year);
        if ($periodEnd->year !== $periodStart->year) {
            SettingKalenderController::ensureNationalHolidaysForYear($periodEnd->year);
        }

        if (Schema::hasTable('hari_liburs')) {
            $hasKategori = Schema::hasColumn('hari_liburs', 'kategori');
            $holidays = HariLibur::query()
                ->whereDate('tanggal_mulai', '<=', $this->periodEnd)
                ->where(function ($q): void {
                    $q->whereNull('tanggal_selesai')
                        ->orWhereDate('tanggal_selesai', '>=', $this->periodStart);
                })
                ->get();

            foreach ($holidays as $h) {
                $kat = $hasKategori ? ($h->kategori ?: 'nasional') : 'nasional';
                $s = Carbon::parse($h->tanggal_mulai)->max(Carbon::parse($this->periodStart));
                $e = Carbon::parse($h->tanggal_selesai ?? $h->tanggal_mulai)->min(Carbon::parse($this->periodEnd));
                for ($d = $s->copy(); $d->lte($e); $d->addDay()) {
                    $ds = $d->toDateString();
                    if (! isset($this->holidayMap[$ds]) || $kat === 'nasional') {
                        $this->holidayMap[$ds] = ['kategori' => $kat, 'nama' => $h->nama ?: 'Hari Libur'];
                    }
                }
            }
        }

        return $this;
    }

    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $month = $this->periodMonth;
        $year = $this->periodYear;
        $unitKerjaId = request()->query('unit_kerja_id');

        $dataTable = (new EloquentDataTable($query))
            ->addColumn('pegawai', function (Pegawai $pegawai) use ($month, $year, $unitKerjaId): string {
                $calUrl = route('monitoring-presensi.index', array_filter([
                    'view' => 'kalender',
                    'pegawai_id' => $pegawai->id,
                    'month' => $month,
                    'year' => $year,
                    'unit_kerja_id' => $unitKerjaId,
                ]));

                return '<div class="d-flex justify-content-between align-items-start gap-2">'
                    .'<div>'
                    .'<div class="monitoring-pegawai-name">'.e($pegawai->pegawai_nama).'</div>'
                    .'<small class="monitoring-pegawai-meta text-muted">'.e($pegawai->unit_kerja ?? '-').'<br>'.e($pegawai->nip ?? '-').'</small>'
                    .'</div>'
                    .'<a href="'.e($calUrl).'" class="btn btn-outline-primary btn-sm flex-shrink-0" style="height:26px;min-height:26px;padding:0 7px;font-size:11px;" title="Lihat Kalender Kehadiran"><i class="bi bi-calendar3"></i></a>'
                    .'</div>';
            })
            ->filterColumn('pegawai', function (QueryBuilder $query, string $keyword): void {
                $query->where(function (QueryBuilder $query) use ($keyword): void {
                    $query->where('pegawais.nama', 'like', "%{$keyword}%")
                        ->orWhere('pegawais.nip', 'like', "%{$keyword}%")
                        ->orWhere('unit_kerjas.nama', 'like', "%{$keyword}%");
                });
            });

        $rawColumns = ['pegawai'];

        foreach ($this->periodDates as $date) {
            $column = $this->dateColumn($date);
            $dateStr = $date->toDateString();
            $isWeekend = $date->isWeekend();
            $hol = $this->holidayMap[$dateStr] ?? null;
            $rawColumns[] = $column;

            $dataTable->addColumn($column, function (Pegawai $pegawai) use ($column, $isWeekend, $hol): string {
                $status = (string) ($pegawai->{$column} ?? 'Alpha');
                $color = (string) ($pegawai->{$column.'_color'} ?? '#DC3545');
                $jamMasuk = $this->formatTime($pegawai->{$column.'_masuk'} ?? null);
                $jamKeluar = $this->formatTime($pegawai->{$column.'_keluar'} ?? null);
                $times = array_values(array_filter([$jamMasuk, $jamKeluar], static fn (?string $time): bool => $time !== null));
                $timeLabel = $times === [] ? '' : '<small class="text-muted">'.e(implode(' - ', $times)).'</small>';

                if ($status === 'Alpha' && $times === []) {
                    if ($hol !== null) {
                        $label = $hol['kategori'] === 'akademik' ? 'Libur Akd.' : 'Libur Nas.';
                        $bg = $hol['kategori'] === 'akademik' ? '#d97706' : '#dc2626';

                        return '<div class="monitoring-attendance-cell">'
                            .'<span class="badge" title="'.e($hol['nama']).'" style="background-color:'.$bg.'">'.e($label).'</span>'
                            .'</div>';
                    }
                    if ($isWeekend) {
                        return '<div class="monitoring-attendance-cell">'
                            .'<span class="badge" title="Akhir Pekan" style="background-color:#94a3b8">Libur</span>'
                            .'</div>';
                    }
                }

                return '<div class="monitoring-attendance-cell">'
                    .'<span class="badge" title="'.e($status).'" style="background-color:'.e($color).'">'.e($status).'</span>'
                    .$timeLabel
                    .'</div>';
            });
        }

        return $dataTable
            ->rawColumns($rawColumns)
            ->setRowId('id');
    }

    public function query(Pegawai $model): QueryBuilder
    {
        $unitKerjaId = request()->query('unit_kerja_id');
        $statusId = request()->query('status_id');
        $lokasi = request()->query('lokasi');
        $hadirId = JenisKehadiran::query()->where('kode', 'H')->value('id');
        $alphaId = JenisKehadiran::query()->where('kode', 'A')->value('id');

        $manualRows = DB::table('presensi_harians as manual')
            ->leftJoin('jenis_kehadirans as status_manual', 'status_manual.id', '=', 'manual.jenis_kehadiran_id')
            ->select('manual.pegawai_id')
            ->selectRaw('manual.tanggal AS tanggal')
            ->selectRaw('manual.jenis_kehadiran_id AS status_id')
            ->selectRaw("COALESCE(status_manual.nama, 'Alpha') AS status")
            ->selectRaw("COALESCE(status_manual.warna, '#DC3545') AS warna")
            ->selectRaw('manual.jam_datang AS jam_masuk')
            ->selectRaw('manual.jam_pulang AS jam_keluar')
            ->selectRaw('manual.kantor AS lokasi')
            ->whereBetween('manual.tanggal', [$this->periodStart, $this->periodEnd])
            ->whereNotNull('manual.pegawai_id');

        $machineRows = DB::table('presensi_mesins as mesin')
            ->select('mesin.pegawai_id')
            ->selectRaw('mesin.tanggal_absensi AS tanggal')
            ->selectRaw('? AS status_id', [$hadirId])
            ->selectRaw('? AS status', ['Hadir'])
            ->selectRaw('? AS warna', ['#198754'])
            ->selectRaw('MIN(mesin.jam_absensi) AS jam_masuk')
            ->selectRaw('CASE WHEN COUNT(*) > 1 AND MAX(mesin.jam_absensi) <> MIN(mesin.jam_absensi) THEN MAX(mesin.jam_absensi) END AS jam_keluar')
            ->selectRaw('MAX(mesin.kantor) AS lokasi')
            ->whereBetween('mesin.tanggal_absensi', [$this->periodStart, $this->periodEnd])
            ->whereNotNull('mesin.pegawai_id')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('presensi_harians as manual')
                    ->whereColumn('manual.pegawai_id', 'mesin.pegawai_id')
                    ->whereColumn('manual.tanggal', 'mesin.tanggal_absensi');
            })
            ->groupBy('mesin.pegawai_id', 'mesin.tanggal_absensi');

        $dailyRows = $manualRows->unionAll($machineRows);
        $attendanceSummary = DB::query()
            ->fromSub($dailyRows, 'daily')
            ->select('daily.pegawai_id');

        foreach ($this->periodDates as $date) {
            $column = $this->dateColumn($date);
            $dateValue = $date->toDateString();

            $attendanceSummary
                ->selectRaw("MAX(CASE WHEN daily.tanggal = ? THEN daily.status_id END) AS {$column}_status_id", [$dateValue])
                ->selectRaw("COALESCE(MAX(CASE WHEN daily.tanggal = ? THEN daily.status END), 'Alpha') AS {$column}", [$dateValue])
                ->selectRaw("COALESCE(MAX(CASE WHEN daily.tanggal = ? THEN daily.warna END), '#DC3545') AS {$column}_color", [$dateValue])
                ->selectRaw("MAX(CASE WHEN daily.tanggal = ? THEN daily.jam_masuk END) AS {$column}_masuk", [$dateValue])
                ->selectRaw("MAX(CASE WHEN daily.tanggal = ? THEN daily.jam_keluar END) AS {$column}_keluar", [$dateValue]);
        }

        if (filled($lokasi)) {
            $attendanceSummary->selectRaw('MAX(CASE WHEN daily.lokasi = ? THEN 1 ELSE 0 END) AS has_location', [$lokasi]);
        }

        $attendanceSummary->selectRaw('COUNT(DISTINCT daily.tanggal) AS recorded_days');

        if ($alphaId !== null) {
            $attendanceSummary->selectRaw(
                'MAX(CASE WHEN daily.status_id = ? OR daily.status_id IS NULL THEN 1 ELSE 0 END) AS has_alpha_status',
                [$alphaId],
            );
        }

        $attendanceSummary->groupBy('daily.pegawai_id');

        $query = $model->newQuery()
            ->joinSub($attendanceSummary, 'attendance', fn ($join) => $join->on('attendance.pegawai_id', '=', 'pegawais.id'))
            ->leftJoin('unit_kerjas', 'unit_kerjas.id', '=', 'pegawais.unit_kerja_id')
            ->select([
                'pegawais.id',
                'pegawais.nip',
                'pegawais.nama as pegawai_nama',
                'unit_kerjas.nama as unit_kerja',
            ])
            ->when(filled($lokasi), fn (QueryBuilder $query) => $query->where('attendance.has_location', 1))
            ->when(is_array($scopedUnitIds = auth()->user()?->scopedUnitKerjaIds()), function (QueryBuilder $query) use ($scopedUnitIds): void {
                if ($scopedUnitIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }
                $query->inUnitKerjaIds($scopedUnitIds);
            })
            ->when($unitKerjaId, fn (QueryBuilder $query) => $query->inUnitKerjaIds([(int) $unitKerjaId]))
            ->orderBy('pegawais.nama')
            ->orderBy('pegawais.id');

        if ($statusId) {
            if ($alphaId !== null && (string) $statusId === (string) $alphaId) {
                $query->where(function (QueryBuilder $query): void {
                    $query->where('attendance.recorded_days', '<', count($this->periodDates))
                        ->orWhere('attendance.has_alpha_status', 1);
                });
            } else {
                $statusPegawaiIds = DB::query()
                    ->fromSub(clone $dailyRows, 'status_daily')
                    ->select('status_daily.pegawai_id')
                    ->where('status_daily.status_id', (int) $statusId);

                $query->whereIn('pegawais.id', $statusPegawaiIds);
            }
        }

        foreach ($this->periodDates as $date) {
            $column = $this->dateColumn($date);
            $query->addSelect([
                "attendance.{$column}_status_id",
                "attendance.{$column}",
                "attendance.{$column}_color",
                "attendance.{$column}_masuk",
                "attendance.{$column}_keluar",
            ]);
        }

        return $query;
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('monitoring-presensi-table')
            ->columns($this->getColumns())
            ->minifiedAjax(route('monitoring-presensi.index', request()->query(), false))
            ->pageLength(10)
            ->lengthMenu([[10, 25, 50, 100], [10, 25, 50, 100]])
            ->parameters([
                'ordering' => false,
                'scrollX' => false,
                'autoWidth' => false,
                'language' => [
                    'search' => 'Cari Daftar Monitoring Presensi:',
                    'lengthMenu' => '_MENU_ baris',
                    'info' => 'Hal _PAGE_ dari _PAGES_ (_TOTAL_ data)',
                    'infoEmpty' => 'Belum ada data presensi',
                    'infoFiltered' => '(disaring dari _MAX_ total data)',
                    'zeroRecords' => 'Tidak ada data monitoring presensi yang cocok',
                    'emptyTable' => 'Belum ada data presensi pada periode ini',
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
        $columns = [
            Column::computed('pegawai')->title('Nama Pegawai')->searchable(true),
        ];

        foreach ($this->periodDates as $date) {
            $columns[] = Column::computed($this->dateColumn($date))
                ->title($date->locale('id')->isoFormat('D MMM'))
                ->searchable(false)
                ->addClass('text-center');
        }

        return $columns;
    }

    private function dateColumn(CarbonImmutable $date): string
    {
        return 'day_'.$date->format('Ymd');
    }

    private function formatTime(?string $time): string
    {
        return $time === null ? '-' : substr($time, 0, 5);
    }
}
