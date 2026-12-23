@extends('layouts.dashboard.template')

@section('content')
  @php
    $monthStart = \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id');
    $monthEnd = $monthStart->copy()->endOfMonth();
    $prevMonth = $monthStart->copy()->subMonth();
    $nextMonth = $monthStart->copy()->addMonth();
    $todayStr = now('Asia/Jakarta')->toDateString();

    $presensiByDate = $presensiByDate ?? [];
    $holidayMap = $holidayMap ?? [];
    $leaveMap = $leaveMap ?? [];

    // Hitung ringkasan 1 bulan
    $countLengkap = 0;
    $countBelumPulang = 0;
    $countCutiIzin = 0;
    $countAlpa = 0;

    for ($d = $monthStart->copy(); $d->lte($monthEnd); $d->addDay()) {
        $ds = $d->toDateString();
        $rec = $presensiByDate[$ds] ?? null;
        if ($rec) {
            if (filled($rec->jam_datang) && filled($rec->jam_pulang)) {
                $countLengkap++;
            } else {
                $countBelumPulang++;
            }
        } elseif (isset($leaveMap[$ds])) {
            $countCutiIzin++;
        } elseif ($d->isWeekday() && ! isset($holidayMap[$ds]) && $ds < $todayStr) {
            $countAlpa++;
        }
    }

    // Bangun sel kalender (Senin = 1 ... Minggu = 7)
    $startPad = $monthStart->dayOfWeekIso - 1;
    $daysInMonth = $monthStart->daysInMonth;
    $totalCells = (int) ceil(($startPad + $daysInMonth) / 7) * 7;
    $viewMode = request()->query('view', 'kalender');
  @endphp

  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">{{ $mode === 'kegiatan' ? 'Kegiatan Harian' : 'Riwayat Kehadiran' }}</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">{{ $mode === 'kegiatan' ? 'Kegiatan Harian' : 'Riwayat Kehadiran' }}</span>
          </nav>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Pilih tampilan">
          <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $bulan, 'tahun' => $tahun, 'view' => 'kalender']) }}"
             class="btn {{ $viewMode !== 'tabel' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-calendar3 me-1"></i>Kalender
          </a>
          <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $bulan, 'tahun' => $tahun, 'view' => 'tabel']) }}"
             class="btn {{ $viewMode === 'tabel' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-list-ul me-1"></i>Tabel
          </a>
        </div>
      </div>

      {{-- Ringkasan Kehadiran 1 Bulan --}}
      <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">HADIR LENGKAP</div>
                <div class="fs-5 fw-bold text-success">{{ $countLengkap }} <span class="fs-6 fw-normal text-muted">hari</span></div>
              </div>
              <span class="rounded-3 bg-success-subtle text-success d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-check-circle-fill"></i>
              </span>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">BELUM SCAN PULANG</div>
                <div class="fs-5 fw-bold text-warning">{{ $countBelumPulang }} <span class="fs-6 fw-normal text-muted">hari</span></div>
              </div>
              <span class="rounded-3 bg-warning-subtle text-warning d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-clock-history"></i>
              </span>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">CUTI / IZIN</div>
                <div class="fs-5 fw-bold text-info">{{ $countCutiIzin }} <span class="fs-6 fw-normal text-muted">hari</span></div>
              </div>
              <span class="rounded-3 bg-info-subtle text-info d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-calendar-heart"></i>
              </span>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted" style="font-size: 11px; font-weight: 600;">TANPA KETERANGAN</div>
                <div class="fs-5 fw-bold text-danger">{{ $countAlpa }} <span class="fs-6 fw-normal text-muted">hari</span></div>
              </div>
              <span class="rounded-3 bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                <i class="bi bi-x-circle"></i>
              </span>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $prevMonth->month, 'tahun' => $prevMonth->year, 'view' => $viewMode]) }}"
               class="btn btn-outline-secondary btn-sm" title="Bulan Sebelumnya">
              <i class="bi bi-chevron-left"></i>
            </a>
            <form method="GET" action="{{ route('portal.kehadiran') }}" class="d-flex align-items-center gap-2">
              <input type="hidden" name="mode" value="{{ $mode }}">
              <input type="hidden" name="view" value="{{ $viewMode }}">
              <select name="bulan" class="form-select form-select-sm fw-semibold" style="width: 145px;" onchange="this.form.submit()">
                @for ($m = 1; $m <= 12; $m++)
                  <option value="{{ $m }}" @selected($m === $bulan)>{{ \Carbon\Carbon::create(null, $m, 1)->locale('id')->translatedFormat('F') }}</option>
                @endfor
              </select>
              <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm fw-semibold" style="width: 86px;" min="2020" max="2100">
              <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
            </form>
            <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $nextMonth->month, 'tahun' => $nextMonth->year, 'view' => $viewMode]) }}"
               class="btn btn-outline-secondary btn-sm" title="Bulan Berikutnya">
              <i class="bi bi-chevron-right"></i>
            </a>
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 11px;">
            <span class="d-inline-flex align-items-center gap-1"><span class="att-dot att-dot-success"></span>Hadir</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="att-dot att-dot-warning"></span>Belum Pulang</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="att-dot att-dot-info"></span>Cuti/Izin</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="att-dot att-dot-danger"></span>Tanpa Ket.</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="att-dot att-dot-muted"></span>Libur</span>
          </div>
        </div>

        <div class="card-body p-3">
          @if ($viewMode === 'tabel')
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th>Tanggal</th>
                    <th>Status Kehadiran</th>
                    <th>Jam Masuk</th>
                    <th>Jam Pulang</th>
                    <th>Verifikasi / Keterangan</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($presensis as $row)
                    @php
                      $hasIn = filled($row->jam_datang);
                      $hasOut = filled($row->jam_pulang);
                    @endphp
                    <tr>
                      <td class="fw-semibold">{{ $row->tanggal?->locale('id')->translatedFormat('l, d F Y') ?: '-' }}</td>
                      <td>
                        @if ($hasIn && $hasOut)
                          <span class="badge bg-success-subtle text-success">{{ $row->jenisKehadiran?->nama ?: 'Hadir Lengkap' }}</span>
                        @elseif ($hasIn)
                          <span class="badge bg-warning-subtle text-warning">Belum Scan Pulang</span>
                        @else
                          <span class="badge bg-info-subtle text-info">{{ $row->jenisKehadiran?->nama ?: 'Hadir' }}</span>
                        @endif
                      </td>
                      <td class="fw-semibold text-success">{{ $row->jam_datang ? substr((string) $row->jam_datang, 0, 5) : '-' }}</td>
                      <td class="fw-semibold {{ $hasOut ? 'text-primary' : 'text-muted' }}">{{ $row->jam_pulang ? substr((string) $row->jam_pulang, 0, 5) : '-' }}</td>
                      <td class="text-muted">{{ $row->keterangan ?: '-' }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data kehadiran pada bulan {{ $monthStart->translatedFormat('F Y') }}.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @else
            <div class="att-calendar-wrap">
              <div class="att-calendar-grid att-calendar-head">
                <div>Senin</div>
                <div>Selasa</div>
                <div>Rabu</div>
                <div>Kamis</div>
                <div>Jumat</div>
                <div class="att-weekend-head">Sabtu</div>
                <div class="att-weekend-head">Minggu</div>
              </div>

              <div class="att-calendar-grid att-calendar-body">
                @for ($cell = 0; $cell < $totalCells; $cell++)
                  @php
                    $dayNum = $cell - $startPad + 1;
                    $inMonth = $dayNum >= 1 && $dayNum <= $daysInMonth;
                  @endphp

                  @if (! $inMonth)
                    <div class="att-cell att-cell-empty"></div>
                  @else
                    @php
                      $dateObj = \Carbon\Carbon::create($tahun, $bulan, $dayNum);
                      $ds = $dateObj->toDateString();
                      $isWeekend = $dateObj->isWeekend();
                      $isToday = $ds === $todayStr;
                      $rec = $presensiByDate[$ds] ?? null;
                      $holidayName = $holidayMap[$ds] ?? null;
                      $leave = $leaveMap[$ds] ?? null;

                      $jamIn = $rec && filled($rec->jam_datang) ? substr((string) $rec->jam_datang, 0, 5) : null;
                      $jamOut = $rec && filled($rec->jam_pulang) ? substr((string) $rec->jam_pulang, 0, 5) : null;
                      $verif = $rec?->verifikasi ?: null;

                      $cellClass = 'att-cell';
                      if ($rec) {
                          $cellClass .= ($jamIn && $jamOut) ? ' att-cell-hadir' : ' att-cell-partial';
                      } elseif ($leave) {
                          $cellClass .= ' att-cell-leave';
                      } elseif ($holidayName || $isWeekend) {
                          $cellClass .= ' att-cell-off';
                      } elseif ($ds < $todayStr) {
                          $cellClass .= ' att-cell-absent';
                      }
                      if ($isToday) {
                          $cellClass .= ' att-cell-today';
                      }
                    @endphp

                    <div class="{{ $cellClass }}">
                      <div class="att-cell-top">
                        <span class="att-day-num {{ $isToday ? 'att-day-today' : '' }}">{{ $dayNum }}</span>
                        @if ($rec)
                          @if ($jamIn && $jamOut)
                            <span class="att-pill att-pill-success">Hadir</span>
                          @else
                            <span class="att-pill att-pill-warning">Belum Pulang</span>
                          @endif
                        @elseif ($leave)
                          <span class="att-pill att-pill-info">{{ ucfirst($leave['type']) }}</span>
                        @elseif ($holidayName)
                          <span class="att-pill att-pill-muted">Libur</span>
                        @elseif ($isWeekend)
                          <span class="att-weekend-tag">Akhir Pekan</span>
                        @elseif ($ds < $todayStr)
                          <span class="att-pill att-pill-danger">Tanpa Ket.</span>
                        @endif
                      </div>

                      <div class="att-cell-times">
                        @if ($rec)
                          <div class="att-time-row att-time-in">
                            <span class="att-time-label"><i class="bi bi-box-arrow-in-right"></i> Masuk</span>
                            <span class="att-time-val">{{ $jamIn ?: '--:--' }}</span>
                          </div>
                          <div class="att-time-row {{ $jamOut ? 'att-time-out' : 'att-time-miss' }}">
                            <span class="att-time-label"><i class="bi bi-box-arrow-right"></i> Pulang</span>
                            <span class="att-time-val">{{ $jamOut ?: '--:--' }}</span>
                          </div>
                          @if ($verif)
                            <div class="att-verif"><i class="bi bi-shield-check me-1"></i>{{ $verif }}</div>
                          @endif
                        @elseif ($leave)
                          <div class="att-note text-info">{{ $leave['label'] }}</div>
                        @elseif ($holidayName)
                          <div class="att-note text-muted">{{ $holidayName }}</div>
                        @elseif (! $isWeekend && $ds < $todayStr)
                          <div class="att-note text-danger opacity-75">Tidak ada data scan</div>
                        @endif
                      </div>
                    </div>
                  @endif
                @endfor
              </div>
            </div>
          @endif
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .att-dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      display: inline-block;
    }
    .att-dot-success { background: #16a34a; }
    .att-dot-warning { background: #d97706; }
    .att-dot-info { background: #0284c7; }
    .att-dot-danger { background: #dc2626; }
    .att-dot-muted { background: #94a3b8; }

    .att-calendar-wrap {
      overflow-x: auto;
    }
    .att-calendar-grid {
      display: grid;
      grid-template-columns: repeat(7, minmax(118px, 1fr));
      gap: 8px;
    }
    .att-calendar-head {
      margin-bottom: 8px;
    }
    .att-calendar-head > div {
      text-align: center;
      font-size: 11.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #475569;
      padding: 6px 4px;
      background: #f8fafc;
      border-radius: 8px;
    }
    .att-calendar-head > div.att-weekend-head {
      color: #94a3b8;
      background: #f1f5f9;
    }

    .att-cell {
      min-height: 108px;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 8px 9px;
      background: #ffffff;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      transition: transform 0.14s ease, box-shadow 0.14s ease;
    }
    .att-cell:not(.att-cell-empty):hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.07);
    }
    .att-cell-empty {
      background: transparent;
      border: 1px dashed #eef2f7;
    }
    .att-cell-hadir {
      border-color: #bbf7d0;
      background: linear-gradient(180deg, #ffffff 0%, #f0fdf4 100%);
    }
    .att-cell-partial {
      border-color: #fde68a;
      background: linear-gradient(180deg, #ffffff 0%, #fffbeb 100%);
    }
    .att-cell-leave {
      border-color: #bae6fd;
      background: linear-gradient(180deg, #ffffff 0%, #f0f9ff 100%);
    }
    .att-cell-absent {
      border-color: #fecaca;
      background: linear-gradient(180deg, #ffffff 0%, #fef2f2 100%);
    }
    .att-cell-off {
      background: #f8fafc;
      border-color: #e2e8f0;
    }
    .att-cell-today {
      box-shadow: 0 0 0 2px #1d3a8a;
    }

    .att-cell-top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 4px;
      margin-bottom: 6px;
    }
    .att-day-num {
      font-size: 13px;
      font-weight: 700;
      color: #0f172a;
      width: 24px;
      height: 24px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
    }
    .att-day-today {
      background: #1d3a8a;
      color: #ffffff;
    }

    .att-pill {
      font-size: 9.5px;
      font-weight: 700;
      padding: 2px 6px;
      border-radius: 999px;
      white-space: nowrap;
    }
    .att-pill-success { background: #dcfce7; color: #15803d; }
    .att-pill-warning { background: #fef3c7; color: #b45309; }
    .att-pill-info { background: #e0f2fe; color: #0369a1; }
    .att-pill-danger { background: #fee2e2; color: #b91c1c; }
    .att-pill-muted { background: #e2e8f0; color: #475569; }
    .att-weekend-tag { font-size: 9.5px; color: #94a3b8; font-weight: 600; }

    .att-cell-times {
      display: flex;
      flex-direction: column;
      gap: 3px;
    }
    .att-time-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-size: 11px;
      padding: 2px 6px;
      border-radius: 6px;
    }
    .att-time-in {
      background: rgba(22, 163, 74, 0.1);
      color: #166534;
    }
    .att-time-out {
      background: rgba(29, 58, 138, 0.1);
      color: #1d3a8a;
    }
    .att-time-miss {
      background: rgba(148, 163, 184, 0.14);
      color: #64748b;
    }
    .att-time-label {
      font-size: 10px;
      opacity: 0.85;
    }
    .att-time-val {
      font-family: 'JetBrains Mono', monospace;
      font-weight: 700;
      font-size: 11px;
    }
    .att-verif {
      font-size: 9.5px;
      color: #64748b;
      margin-top: 2px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .att-note {
      font-size: 10.5px;
      line-height: 1.3;
      font-weight: 500;
    }
  </style>
@endpush
