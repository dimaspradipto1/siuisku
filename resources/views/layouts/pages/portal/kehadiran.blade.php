@extends('layouts.dashboard.template')

@section('content')
  @php
    $viewMode = $viewMode ?? request()->query('view', 'kalender');
    $isYearly = $viewMode === 'tahunan';
    $monthStart = \Carbon\Carbon::create($tahun, $bulan, 1)->locale('id');
    $monthEnd = $monthStart->copy()->endOfMonth();
    $prevMonth = $monthStart->copy()->subMonth();
    $nextMonth = $monthStart->copy()->addMonth();
    $todayStr = now('Asia/Jakarta')->toDateString();

    $presensiByDate = $presensiByDate ?? [];
    $holidayMap = $holidayMap ?? [];
    $holidayList = $holidayList ?? collect();
    $leaveMap = $leaveMap ?? [];

    $summaryStart = $isYearly ? \Carbon\Carbon::create($tahun, 1, 1) : $monthStart->copy();
    $summaryEnd = $isYearly ? \Carbon\Carbon::create($tahun, 12, 31) : $monthEnd->copy();

    $countLengkap = 0;
    $countBelumPulang = 0;
    $countCutiIzin = 0;
    $countAlpa = 0;

    for ($d = $summaryStart->copy(); $d->lte($summaryEnd); $d->addDay()) {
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

    $monthsToRender = $isYearly ? range(1, 12) : [$bulan];
    $liburNasionalList = $holidayList->filter(fn ($h) => ($h->kategori ?? 'nasional') === 'nasional')->values();
    $liburAkademikList = $holidayList->filter(fn ($h) => ($h->kategori ?? 'nasional') === 'akademik')->values();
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
             class="btn {{ $viewMode === 'kalender' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-calendar-month me-1"></i>Bulanan
          </a>
          <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $bulan, 'tahun' => $tahun, 'view' => 'tahunan']) }}"
             class="btn {{ $viewMode === 'tahunan' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-calendar3 me-1"></i>Tahunan (12 Bln)
          </a>
          <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $bulan, 'tahun' => $tahun, 'view' => 'tabel']) }}"
             class="btn {{ $viewMode === 'tabel' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-list-ul me-1"></i>Tabel
          </a>
        </div>
      </div>

      {{-- Ringkasan Kehadiran --}}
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

      {{-- Toolbar Navigasi & Legend --}}
      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex flex-wrap align-items-center gap-2">
            @if ($isYearly)
              <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $bulan, 'tahun' => $tahun - 1, 'view' => 'tahunan']) }}"
                 class="btn btn-outline-secondary btn-sm" title="Tahun Sebelumnya"><i class="bi bi-chevron-left"></i></a>
              <form method="GET" action="{{ route('portal.kehadiran') }}" class="d-flex align-items-center gap-2">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <input type="hidden" name="view" value="tahunan">
                <input type="hidden" name="bulan" value="{{ $bulan }}">
                <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm fw-bold text-center" style="width: 90px;" min="2020" max="2100">
                <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
              </form>
              <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $bulan, 'tahun' => $tahun + 1, 'view' => 'tahunan']) }}"
                 class="btn btn-outline-secondary btn-sm" title="Tahun Berikutnya"><i class="bi bi-chevron-right"></i></a>
            @else
              <a href="{{ route('portal.kehadiran', ['mode' => $mode, 'bulan' => $prevMonth->month, 'tahun' => $prevMonth->year, 'view' => $viewMode]) }}"
                 class="btn btn-outline-secondary btn-sm" title="Bulan Sebelumnya"><i class="bi bi-chevron-left"></i></a>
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
                 class="btn btn-outline-secondary btn-sm" title="Bulan Berikutnya"><i class="bi bi-chevron-right"></i></a>
            @endif
          </div>

          <div class="d-flex flex-wrap align-items-center gap-2" style="font-size: 11px;">
            <span class="d-inline-flex align-items-center gap-1"><span class="gov-leg gov-leg-nasional"></span>Libur Nasional</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="gov-leg gov-leg-akademik"></span>Libur Akademik</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="gov-dot gov-dot-hadir"></span>Hadir</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="gov-dot gov-dot-partial"></span>Belum Pulang</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="gov-dot gov-dot-leave"></span>Cuti/Izin</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="gov-dot gov-dot-alpa"></span>Tanpa Ket.</span>
          </div>
        </div>
      </div>

      @if ($viewMode === 'tabel')
        <div class="card border-0 shadow-sm">
          <div class="card-body">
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
          </div>
        </div>
      @else
        {{-- KALENDER GAYA PEMERINTAH INDONESIA (BULANAN / TAHUNAN 12 BULAN) --}}
        <div class="row g-3">
          @foreach ($monthsToRender as $mNum)
            @php
              $mStart = \Carbon\Carbon::create($tahun, $mNum, 1)->locale('id');
              $mEnd = $mStart->copy()->endOfMonth();
              $mDays = $mStart->daysInMonth;
              // Minggu = 0 ... Sabtu = 6
              $firstDow = (int) $mStart->dayOfWeek;
              $prevM = $mStart->copy()->subMonth();
              $prevMDays = $prevM->daysInMonth;
              $totalGrid = (int) ceil(($firstDow + $mDays) / 7) * 7;

              $monthHolidays = $holidayList->filter(function ($h) use ($mStart, $mEnd): bool {
                  $hs = \Carbon\Carbon::parse($h->tanggal_mulai);
                  $he = \Carbon\Carbon::parse($h->tanggal_selesai ?? $h->tanggal_mulai);

                  return $hs->lte($mEnd) && $he->gte($mStart);
              })->values();
              $mNasional = $monthHolidays->filter(fn ($h) => ($h->kategori ?? 'nasional') === 'nasional')->values();
              $mAkademik = $monthHolidays->filter(fn ($h) => ($h->kategori ?? 'nasional') === 'akademik')->values();
            @endphp
            <div class="{{ $isYearly ? 'col-12 col-md-6 col-xl-4' : 'col-12' }}">
              <div class="gov-cal-card {{ $isYearly ? 'gov-cal-compact' : 'gov-cal-full' }}">
                <div class="gov-cal-header">
                  <div class="gov-cal-month">{{ mb_strtoupper($mStart->translatedFormat('F')) }}</div>
                  <div class="gov-cal-year">{{ $tahun }}</div>
                </div>

                <div class="gov-cal-days">
                  <div class="gov-day-head gov-day-sun">MINGGU</div>
                  <div class="gov-day-head">SENIN</div>
                  <div class="gov-day-head">SELASA</div>
                  <div class="gov-day-head">RABU</div>
                  <div class="gov-day-head">KAMIS</div>
                  <div class="gov-day-head">JUMAT</div>
                  <div class="gov-day-head gov-day-sat">SABTU</div>
                </div>

                <div class="gov-cal-frame">
                  <div class="gov-cal-grid">
                    @for ($i = 0; $i < $totalGrid; $i++)
                      @php
                        $dayNum = $i - $firstDow + 1;
                        $isPrev = $dayNum < 1;
                        $isNext = $dayNum > $mDays;
                      @endphp

                      @if ($isPrev || $isNext)
                        @php $outNum = $isPrev ? ($prevMDays + $dayNum) : ($dayNum - $mDays); @endphp
                        <div class="gov-cell gov-cell-out">
                          <span class="gov-num">{{ $outNum }}</span>
                        </div>
                      @else
                        @php
                          $cDate = \Carbon\Carbon::create($tahun, $mNum, $dayNum)->locale('id');
                          $ds = $cDate->toDateString();
                          $isSun = $cDate->isSunday();
                          $isSat = $cDate->isSaturday();
                          $isToday = $ds === $todayStr;
                          $rec = $presensiByDate[$ds] ?? null;
                          $hol = $holidayMap[$ds] ?? null;
                          $lv = $leaveMap[$ds] ?? null;

                          $jamIn = $rec && filled($rec->jam_datang) ? substr((string) $rec->jam_datang, 0, 5) : '-';
                          $jamOut = $rec && filled($rec->jam_pulang) ? substr((string) $rec->jam_pulang, 0, 5) : '-';
                          $verif = $rec?->verifikasi ?: '-';

                          // Tentukan status & warna sel
                          $cellCls = 'gov-cell gov-cell-active';
                          $dotCls = '';
                          $statusText = 'Belum Ada Data';
                          $statusBadge = 'bg-secondary-subtle text-secondary';
                          $noteText = '-';

                          if ($hol && ($hol['kategori'] ?? 'nasional') === 'nasional') {
                              $cellCls .= ' gov-cell-nasional';
                              $statusText = 'Libur Nasional';
                              $statusBadge = 'bg-danger text-white';
                              $noteText = $hol['nama'];
                          } elseif ($hol && ($hol['kategori'] ?? '') === 'akademik') {
                              $cellCls .= ' gov-cell-akademik';
                              $statusText = 'Libur Akademik';
                              $statusBadge = 'bg-warning text-dark';
                              $noteText = $hol['nama'];
                          } elseif ($isSun) {
                              $cellCls .= ' gov-cell-sun';
                              $statusText = 'Hari Minggu (Libur)';
                              $statusBadge = 'bg-danger-subtle text-danger';
                              $noteText = 'Akhir Pekan';
                          } elseif ($isSat) {
                              $statusText = 'Hari Sabtu (Akhir Pekan)';
                              $statusBadge = 'bg-secondary-subtle text-secondary';
                              $noteText = 'Akhir Pekan';
                          }

                          if ($rec) {
                              if ($jamIn !== '-' && $jamOut !== '-') {
                                  $dotCls = 'gov-dot-hadir';
                                  $statusText = $rec->jenisKehadiran?->nama ?: 'Hadir Lengkap';
                                  $statusBadge = 'bg-success text-white';
                              } else {
                                  $dotCls = 'gov-dot-partial';
                                  $statusText = 'Hadir (Belum Scan Pulang)';
                                  $statusBadge = 'bg-warning text-white';
                              }
                              $noteText = $rec->keterangan ?: ($hol['nama'] ?? 'Tercatat di sistem');
                          } elseif ($lv) {
                              $dotCls = 'gov-dot-leave';
                              $statusText = ucfirst($lv['type']);
                              $statusBadge = 'bg-info text-white';
                              $noteText = $lv['label'];
                          } elseif (! $isSun && ! $isSat && ! $hol && $ds < $todayStr) {
                              $dotCls = 'gov-dot-alpa';
                              $statusText = 'Tanpa Keterangan';
                              $statusBadge = 'bg-danger-subtle text-danger';
                              $noteText = 'Tidak ada data scan pada hari kerja';
                          }

                          if ($isToday) {
                              $cellCls .= ' gov-cell-today';
                          }
                        @endphp

                        <button type="button"
                                class="{{ $cellCls }}"
                                data-date-label="{{ $cDate->translatedFormat('l, d F Y') }}"
                                data-status="{{ $statusText }}"
                                data-badge="{{ $statusBadge }}"
                                data-masuk="{{ $jamIn }}"
                                data-pulang="{{ $jamOut }}"
                                data-verif="{{ $verif }}"
                                data-note="{{ $noteText }}"
                                data-holiday="{{ $hol ? (($hol['kategori'] === 'akademik' ? 'Libur Akademik: ' : 'Libur Nasional: ').$hol['nama']) : '' }}">
                          <span class="gov-num">{{ $dayNum }}</span>
                          @if (! $isYearly && ($rec || $hol || $lv))
                            <span class="gov-mini-info">
                              @if ($rec)
                                {{ $jamIn }} / {{ $jamOut }}
                              @elseif ($hol)
                                {{ \Illuminate\Support\Str::limit($hol['nama'], 12) }}
                              @elseif ($lv)
                                {{ ucfirst($lv['type']) }}
                              @endif
                            </span>
                          @endif
                          @if ($dotCls !== '')
                            <span class="gov-cell-dot {{ $dotCls }}"></span>
                          @endif
                        </button>
                      @endif
                    @endfor
                  </div>
                </div>

                {{-- Daftar Libur Nasional & Libur Akademik khusus bulan ini --}}
                <div class="gov-cal-footer">
                  @if ($mNasional->isEmpty() && $mAkademik->isEmpty())
                    <div class="gov-cal-footer-empty">Tidak ada libur nasional / akademik</div>
                  @else
                    @foreach ($mNasional as $ln)
                      @php
                        $hs = \Carbon\Carbon::parse($ln->tanggal_mulai)->max($mStart);
                        $he = \Carbon\Carbon::parse($ln->tanggal_selesai ?? $ln->tanggal_mulai)->min($mEnd);
                        $tglTxt = $hs->eq($he)
                            ? $hs->format('j').' '.$mStart->translatedFormat('M')
                            : $hs->format('j').'–'.$he->format('j').' '.$mStart->translatedFormat('M');
                      @endphp
                      <div class="gov-hol-item gov-hol-nasional">
                        <span class="gov-hol-date">{{ $tglTxt }}</span>
                        <span class="gov-hol-name">{{ $ln->nama }}</span>
                      </div>
                    @endforeach
                    @foreach ($mAkademik as $la)
                      @php
                        $hs = \Carbon\Carbon::parse($la->tanggal_mulai)->max($mStart);
                        $he = \Carbon\Carbon::parse($la->tanggal_selesai ?? $la->tanggal_mulai)->min($mEnd);
                        $tglTxt = $hs->eq($he)
                            ? $hs->format('j').' '.$mStart->translatedFormat('M')
                            : $hs->format('j').'–'.$he->format('j').' '.$mStart->translatedFormat('M');
                      @endphp
                      <div class="gov-hol-item gov-hol-akademik">
                        <span class="gov-hol-date">{{ $tglTxt }}</span>
                        <span class="gov-hol-name">{{ $la->nama }}</span>
                      </div>
                    @endforeach
                  @endif
                </div>
              </div>
            </div>
          @endforeach
        </div>
      @endif
    </div>
  </main>

  {{-- Floating Hover Preview Card --}}
  <div id="govHoverCard" class="gov-hover-card d-none" role="tooltip">
    <div class="fw-bold text-dark mb-1" id="hoverDateLabel">-</div>
    <div class="mb-2"><span id="hoverStatusBadge" class="badge bg-secondary">-</span></div>
    <div class="d-flex justify-content-between small mb-1">
      <span class="text-muted">Jam Masuk:</span>
      <strong class="text-success" id="hoverMasuk">-</strong>
    </div>
    <div class="d-flex justify-content-between small mb-1">
      <span class="text-muted">Jam Pulang:</span>
      <strong class="text-primary" id="hoverPulang">-</strong>
    </div>
    <div class="small text-muted border-top pt-1 mt-1" id="hoverNote">-</div>
    <div class="text-primary mt-1" style="font-size: 10px;"><i class="bi bi-hand-index-thumb me-1"></i>Klik tanggal untuk membuka detail penuh</div>
  </div>

  {{-- Modal Detail Absensi (Static: hanya bisa ditutup lewat tombol Close / Tutup) --}}
  <div class="modal fade" id="kehadiranDetailModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        <div class="modal-header bg-primary text-white py-3">
          <div>
            <h5 class="modal-title fs-6 fw-bold mb-0 text-white" style="color: #ffffff !important;"><i class="bi bi-calendar-check me-2"></i>Detail Kehadiran</h5>
            <div class="small text-white opacity-75" id="modalDateLabel">-</div>
          </div>
        </div>
        <div class="modal-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="text-muted small fw-semibold">STATUS KEHADIRAN</span>
            <span id="modalStatusBadge" class="badge bg-secondary fs-6">-</span>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <div class="p-3 rounded-3 border bg-success-subtle bg-opacity-25 text-center">
                <div class="small text-muted fw-semibold">JAM MASUK</div>
                <div class="fs-4 fw-bold text-success font-monospace mt-1" id="modalMasuk">-</div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-3 border bg-primary-subtle bg-opacity-25 text-center">
                <div class="small text-muted fw-semibold">JAM PULANG</div>
                <div class="fs-4 fw-bold text-primary font-monospace mt-1" id="modalPulang">-</div>
              </div>
            </div>
          </div>

          <div id="modalHolidayAlert" class="alert alert-danger py-2 px-3 small d-none mb-3"></div>

          <dl class="row mb-0 small">
            <dt class="col-4 text-muted">Verifikasi</dt>
            <dd class="col-8 fw-semibold" id="modalVerif">-</dd>
            <dt class="col-4 text-muted">Keterangan</dt>
            <dd class="col-8" id="modalNote">-</dd>
          </dl>
        </div>
        <div class="modal-footer bg-light py-2">
          <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
            <i class="bi bi-x-lg me-1"></i>Tutup
          </button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('style')
  <style>
    .gov-leg { width: 13px; height: 13px; border-radius: 4px; display: inline-block; }
    .gov-leg-nasional { background: #dc2626; }
    .gov-leg-akademik { background: #facc15; border: 1px solid #ca8a04; }
    .gov-dot { width: 9px; height: 9px; border-radius: 50%; display: inline-block; }
    .gov-dot-hadir { background: #16a34a; }
    .gov-dot-partial { background: #ea580c; }
    .gov-dot-leave { background: #0284c7; }
    .gov-dot-alpa { background: #dc2626; }

    .gov-cal-card {
      background: #ffffff;
      border-radius: 14px;
      padding: 14px;
      box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
      border: 1px solid #e2e8f0;
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    .gov-cal-footer {
      margin-top: 10px;
      padding-top: 8px;
      border-top: 1px dashed #e2e8f0;
      display: flex;
      flex-direction: column;
      gap: 4px;
      font-size: 11px;
    }
    .gov-cal-full .gov-cal-footer {
      font-size: 12.5px;
      gap: 6px;
    }
    .gov-cal-footer-empty {
      color: #94a3b8;
      font-size: 10.5px;
      font-style: italic;
    }
    .gov-hol-item {
      display: flex;
      align-items: baseline;
      gap: 6px;
      line-height: 1.3;
    }
    .gov-hol-date {
      font-weight: 800;
      padding: 1px 6px;
      border-radius: 4px;
      white-space: nowrap;
      font-size: 10px;
      flex-shrink: 0;
    }
    .gov-cal-full .gov-hol-date {
      font-size: 11px;
      padding: 2px 8px;
    }
    .gov-hol-nasional .gov-hol-date {
      background: #dc2626;
      color: #ffffff;
    }
    .gov-hol-nasional .gov-hol-name {
      color: #991b1b;
      font-weight: 600;
    }
    .gov-hol-akademik .gov-hol-date {
      background: #facc15;
      color: #111827;
    }
    .gov-hol-akademik .gov-hol-name {
      color: #854d0e;
      font-weight: 600;
    }
    .gov-cal-header {
      display: flex;
      justify-content: space-between;
      align-items: baseline;
      margin-bottom: 10px;
      padding: 0 4px;
    }
    .gov-cal-month {
      font-size: 24px;
      font-weight: 900;
      letter-spacing: 0.06em;
      color: #5b0e6b;
    }
    .gov-cal-year {
      font-size: 24px;
      font-weight: 900;
      color: #5b0e6b;
    }
    .gov-cal-compact .gov-cal-month,
    .gov-cal-compact .gov-cal-year {
      font-size: 16px;
    }

    .gov-cal-days {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 5px;
      margin-bottom: 6px;
    }
    .gov-day-head {
      text-align: center;
      font-size: 11px;
      font-weight: 800;
      color: #1e3a8a;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-top: 3px solid #1e3a8a;
      border-radius: 6px;
      padding: 5px 2px;
      letter-spacing: 0.02em;
    }
    .gov-day-sun,
    .gov-day-sat {
      color: #b91c1c;
      border-top-color: #dc2626;
    }
    .gov-cal-compact .gov-day-head {
      font-size: 9px;
      padding: 3px 1px;
    }

    .gov-cal-frame {
      background: #7cb342;
      padding: 7px;
      border-radius: 12px;
      box-shadow: inset 0 1px 4px rgba(0, 0, 0, 0.12);
    }
    .gov-cal-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 6px;
    }
    .gov-cal-compact .gov-cal-frame {
      padding: 5px;
    }
    .gov-cal-compact .gov-cal-grid {
      gap: 4px;
    }

    .gov-cell {
      position: relative;
      border: 0;
      border-radius: 14px 4px 14px 4px;
      background: #faf8b4;
      color: #111827;
      min-height: 76px;
      padding: 6px 4px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      transition: transform 0.14s ease, box-shadow 0.14s ease;
      cursor: pointer;
    }
    .gov-cal-compact .gov-cell {
      min-height: 44px;
      border-radius: 8px 3px 8px 3px;
      padding: 3px 2px;
    }
    .gov-cell-active:hover {
      transform: translateY(-2px) scale(1.03);
      box-shadow: 0 8px 16px rgba(15, 23, 42, 0.22);
      z-index: 3;
    }
    .gov-cell-out {
      background: #e5e7eb;
      color: #9ca3af;
      cursor: default;
    }
    .gov-cell-sun {
      background: #ffffff;
      color: #dc2626;
    }
    .gov-cell-nasional {
      background: #dc2626 !important;
      color: #ffffff !important;
    }
    .gov-cell-akademik {
      background: #facc15 !important;
      color: #111827 !important;
    }
    .gov-cell-today {
      box-shadow: 0 0 0 3px #1d3a8a;
    }

    .gov-num {
      font-size: 28px;
      font-weight: 900;
      line-height: 1;
    }
    .gov-cal-compact .gov-num {
      font-size: 16px;
    }
    .gov-mini-info {
      font-size: 10px;
      font-weight: 700;
      margin-top: 4px;
      opacity: 0.88;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 96%;
    }
    .gov-cell-dot {
      position: absolute;
      top: 6px;
      right: 6px;
      width: 9px;
      height: 9px;
      border-radius: 50%;
      border: 1.5px solid #ffffff;
    }
    .gov-cal-compact .gov-cell-dot {
      width: 7px;
      height: 7px;
      top: 3px;
      right: 3px;
    }

    .gov-hover-card {
      position: fixed;
      z-index: 1080;
      width: 245px;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 12px;
      padding: 10px 12px;
      box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
      pointer-events: none;
    }
  </style>
@endpush

@push('scripts')
  <script>
    (function () {
      const hoverCard = document.getElementById('govHoverCard');
      const modalEl = document.getElementById('kehadiranDetailModal');
      const cells = document.querySelectorAll('.gov-cell-active');

      function positionHover(e) {
        if (!hoverCard || hoverCard.classList.contains('d-none')) return;
        const pad = 14;
        const w = hoverCard.offsetWidth || 245;
        const h = hoverCard.offsetHeight || 150;
        let x = e.clientX + pad;
        let y = e.clientY + pad;
        if (x + w > window.innerWidth - 10) x = e.clientX - w - pad;
        if (y + h > window.innerHeight - 10) y = e.clientY - h - pad;
        hoverCard.style.left = Math.max(8, x) + 'px';
        hoverCard.style.top = Math.max(8, y) + 'px';
      }

      cells.forEach(function (cell) {
        cell.addEventListener('mouseenter', function (e) {
          if (!hoverCard) return;
          document.getElementById('hoverDateLabel').textContent = cell.dataset.dateLabel || '-';
          const badge = document.getElementById('hoverStatusBadge');
          badge.textContent = cell.dataset.status || '-';
          badge.className = 'badge ' + (cell.dataset.badge || 'bg-secondary');
          document.getElementById('hoverMasuk').textContent = cell.dataset.masuk || '-';
          document.getElementById('hoverPulang').textContent = cell.dataset.pulang || '-';
          document.getElementById('hoverNote').textContent = cell.dataset.holiday || cell.dataset.note || '-';
          hoverCard.classList.remove('d-none');
          positionHover(e);
        });

        cell.addEventListener('mousemove', positionHover);

        cell.addEventListener('mouseleave', function () {
          hoverCard?.classList.add('d-none');
        });

        cell.addEventListener('click', function () {
          hoverCard?.classList.add('d-none');
          if (!modalEl || !window.bootstrap) return;

          document.getElementById('modalDateLabel').textContent = cell.dataset.dateLabel || '-';
          const mBadge = document.getElementById('modalStatusBadge');
          mBadge.textContent = cell.dataset.status || '-';
          mBadge.className = 'badge ' + (cell.dataset.badge || 'bg-secondary');
          document.getElementById('modalMasuk').textContent = cell.dataset.masuk || '-';
          document.getElementById('modalPulang').textContent = cell.dataset.pulang || '-';
          document.getElementById('modalVerif').textContent = cell.dataset.verif || '-';
          document.getElementById('modalNote').textContent = cell.dataset.note || '-';

          const holAlert = document.getElementById('modalHolidayAlert');
          if (cell.dataset.holiday) {
            holAlert.textContent = cell.dataset.holiday;
            holAlert.classList.remove('d-none');
            holAlert.className = cell.dataset.holiday.startsWith('Libur Akademik')
              ? 'alert alert-warning py-2 px-3 small mb-3'
              : 'alert alert-danger py-2 px-3 small mb-3';
          } else {
            holAlert.classList.add('d-none');
          }

          bootstrap.Modal.getOrCreateInstance(modalEl, { backdrop: 'static', keyboard: false }).show();
        });
      });
    })();
  </script>
@endpush
