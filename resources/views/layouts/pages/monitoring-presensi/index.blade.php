@extends('layouts.dashboard.template')

@section('content')
  @php
    $isCalendarMode = in_array($viewMode ?? 'tabel', ['kalender', 'tahunan'], true);
    $isYearly = ($viewMode ?? 'tabel') === 'tahunan';
    $baseQuery = array_filter([
        'unit_kerja_id' => $unitKerjaId,
        'month' => $month,
        'year' => $year,
        'pegawai_id' => $selectedPegawai->id ?? request('pegawai_id'),
    ]);
  @endphp

  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Monitoring Presensi</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Monitoring Presensi</span>
          </nav>
        </div>
        <div class="page-header-actions d-flex flex-wrap align-items-center gap-2">
          <div class="btn-group btn-group-sm" role="group" aria-label="Mode tampilan">
            <a href="{{ route('monitoring-presensi.index', array_merge($baseQuery, ['view' => 'tabel'])) }}"
               class="btn {{ ! $isCalendarMode ? 'btn-primary' : 'btn-outline-primary' }}">
              <i class="bi bi-table me-1"></i>Tabel
            </a>
            <a href="{{ route('monitoring-presensi.index', array_merge($baseQuery, ['view' => 'kalender'])) }}"
               class="btn {{ ($viewMode ?? 'tabel') === 'kalender' ? 'btn-primary' : 'btn-outline-primary' }}">
              <i class="bi bi-calendar-month me-1"></i>Kalender
            </a>
            <a href="{{ route('monitoring-presensi.index', array_merge($baseQuery, ['view' => 'tahunan'])) }}"
               class="btn {{ $isYearly ? 'btn-primary' : 'btn-outline-primary' }}">
              <i class="bi bi-calendar3 me-1"></i>Tahunan (12 Bln)
            </a>
          </div>
          @if (! $isCalendarMode)
            <button type="button" id="btnRefreshMonitoringPresensi" class="btn btn-outline-secondary btn-sm" title="Muat ulang daftar">
              <i class="fa-solid fa-rotate"></i>
            </button>
          @endif
        </div>
      </div>

      @if (! $isCalendarMode)
        {{-- MODE TABEL MATRIKS --}}
        <div class="card border-top border-success mb-3">
          <div class="card-header bg-white">
            <h5 class="card-title mb-0">Filter Monitoring Presensi</h5>
          </div>
          <div class="card-body">
            <form action="{{ route('monitoring-presensi.index') }}" method="GET" class="row align-items-end g-3">
              <input type="hidden" name="view" value="tabel">
              <div class="col-12 col-md-6 col-xl-3">
                <label for="filterMonitoringUnit" class="form-label fw-semibold text-primary">Unit Kerja</label>
                <select id="filterMonitoringUnit" name="unit_kerja_id" class="form-select form-select-sm select2">
                  <option value="">-- Semua Unit Kerja --</option>
                  @foreach ($unitKerjas as $unitKerja)
                    <option value="{{ $unitKerja->id }}" @selected((string) $unitKerjaId === (string) $unitKerja->id)>
                      {{ $unitKerja->kode ? $unitKerja->kode . ' - ' : '' }}{{ $unitKerja->nama }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-6 col-xl-2">
                <label for="filterMonitoringMonth" class="form-label fw-semibold text-primary">Bulan</label>
                <select id="filterMonitoringMonth" name="month" class="form-select form-select-sm" required>
                  @foreach ($months as $monthNumber => $monthName)
                    <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-6 col-xl-2">
                <label for="filterMonitoringYear" class="form-label fw-semibold text-primary">Tahun</label>
                <select id="filterMonitoringYear" name="year" class="form-select form-select-sm" required>
                  @foreach ($years as $yearOption)
                    <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-6 col-xl-3">
                <label for="filterMonitoringStatus" class="form-label fw-semibold text-primary">Status Presensi</label>
                <select id="filterMonitoringStatus" name="status_id" class="form-select form-select-sm">
                  <option value="">-- Semua Status Presensi --</option>
                  @foreach ($jenisKehadirans as $jenisKehadiran)
                    <option value="{{ $jenisKehadiran->id }}" @selected((string) $statusId === (string) $jenisKehadiran->id)>
                      {{ $jenisKehadiran->nama }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-6 col-xl-2">
                <label for="filterMonitoringLokasi" class="form-label fw-semibold text-primary">Lokasi</label>
                <select id="filterMonitoringLokasi" name="lokasi" class="form-select form-select-sm">
                  <option value="">-- Semua Lokasi --</option>
                  @foreach ($lokasis as $namaLokasi)
                    <option value="{{ $namaLokasi }}" @selected($lokasi === $namaLokasi)>{{ $namaLokasi }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-xl-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                  <i class="fa-solid fa-filter me-1"></i>Tampilkan
                </button>
              </div>
            </form>
          </div>
        </div>

        <div class="alert alert-light border py-2 small" role="note">
          Periode gaji: {{ $periodStart->locale('id')->translatedFormat('d F Y') }} – {{ $periodEnd->locale('id')->translatedFormat('d F Y') }}. Klik ikon <i class="bi bi-calendar3 text-primary"></i> di samping nama pegawai untuk melihat tampilan <strong>Kalender Kehadiran</strong>.
        </div>

        <div class="card border-top border-success">
          <div class="card-header">
            <div>
              <h5 class="card-title mb-1">Rincian Kehadiran</h5>
              <p class="small text-muted mb-0">Status dan jam presensi pegawai per hari pada periode terpilih.</p>
            </div>
          </div>
          <div class="card-body">
            <div class="monitoring-presensi-table-wrap">
              {!! $dataTable->table() !!}
            </div>
          </div>
        </div>
      @else
        {{-- MODE KALENDER PEMERINTAH (BULANAN / TAHUNAN 12 BULAN) --}}
        <div class="card border-top border-success mb-3">
          <div class="card-body py-3">
            <form action="{{ route('monitoring-presensi.index') }}" method="GET" class="row align-items-end g-2">
              <input type="hidden" name="view" value="{{ $viewMode }}">
              <div class="col-12 col-md-4 col-xl-3">
                <label for="calFilterUnit" class="form-label small fw-semibold text-muted mb-1">Unit Kerja</label>
                <select id="calFilterUnit" name="unit_kerja_id" class="form-select form-select-sm select2" onchange="this.form.submit()">
                  <option value="">-- Semua Unit Kerja --</option>
                  @foreach ($unitKerjas as $unitKerja)
                    <option value="{{ $unitKerja->id }}" @selected((string) $unitKerjaId === (string) $unitKerja->id)>
                      {{ $unitKerja->kode ? $unitKerja->kode . ' - ' : '' }}{{ $unitKerja->nama }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-md-4 col-xl-4">
                <label for="calFilterPegawai" class="form-label small fw-semibold text-muted mb-1">Pilih Pegawai</label>
                <select id="calFilterPegawai" name="pegawai_id" class="form-select form-select-sm select2" onchange="this.form.submit()">
                  @forelse ($pegawaiOptions ?? [] as $pg)
                    <option value="{{ $pg->id }}" @selected(($selectedPegawai->id ?? null) === $pg->id)>
                      {{ $pg->nama }}{{ $pg->nip ? ' ('.$pg->nip.')' : '' }}
                    </option>
                  @empty
                    <option value="">-- Tidak ada pegawai --</option>
                  @endforelse
                </select>
              </div>
              @if (! $isYearly)
                <div class="col-6 col-md-2 col-xl-2">
                  <label for="calFilterMonth" class="form-label small fw-semibold text-muted mb-1">Bulan</label>
                  <select id="calFilterMonth" name="month" class="form-select form-select-sm">
                    @foreach ($months as $monthNumber => $monthName)
                      <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>
                    @endforeach
                  </select>
                </div>
              @else
                <input type="hidden" name="month" value="{{ $month }}">
              @endif
              <div class="col-6 col-md-2 col-xl-1">
                <label for="calFilterYear" class="form-label small fw-semibold text-muted mb-1">Tahun</label>
                <select id="calFilterYear" name="year" class="form-select form-select-sm">
                  @foreach ($years as $yearOption)
                    <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12 col-xl-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                  <i class="bi bi-search me-1"></i>Tampilkan
                </button>
              </div>
            </form>
          </div>
        </div>

        @if (! $selectedPegawai)
          <div class="alert alert-warning">Tidak ada pegawai yang ditemukan pada filter unit kerja terpilih.</div>
        @else
          {{-- Strip Ringkasan Pegawai --}}
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 bg-white border rounded-3 px-3 py-2 shadow-sm">
            <div>
              <div class="fs-5 fw-bold text-dark" style="line-height: 1.25;">{{ $selectedPegawai->nama }}</div>
              <div class="small text-muted">{{ $selectedPegawai->nip ?: '-' }} · {{ $selectedPegawai->unitKerja?->nama ?: '-' }}</div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3 small">
              <span><span class="gov-dot gov-dot-hadir me-1"></span>Hadir Lengkap: <strong class="text-success">{{ $summary['hadir'] ?? 0 }}</strong></span>
              <span><span class="gov-dot gov-dot-partial me-1"></span>Belum Pulang: <strong class="text-warning">{{ $summary['belum_pulang'] ?? 0 }}</strong></span>
              <span><span class="gov-dot gov-dot-leave me-1"></span>Cuti/Izin: <strong class="text-info">{{ $summary['cuti_izin'] ?? 0 }}</strong></span>
              <span><span class="gov-dot gov-dot-alpa me-1"></span>Tanpa Ket.: <strong class="text-danger">{{ $summary['alpa'] ?? 0 }}</strong></span>
              <span class="border-start ps-3 d-none d-md-inline">
                <span class="gov-leg gov-leg-nasional me-1 align-middle"></span>Libur Nasional
                <span class="gov-leg gov-leg-akademik ms-2 me-1 align-middle"></span>Libur Akademik
              </span>
            </div>
          </div>

          @php
            $monthsToRender = $isYearly ? range(1, 12) : [$month];
            $todayStr = now('Asia/Jakarta')->toDateString();
          @endphp

          <div class="row g-3">
            @foreach ($monthsToRender as $mNum)
              @php
                $mStart = \Carbon\Carbon::create($year, $mNum, 1)->locale('id');
                $mEnd = (clone $mStart)->endOfMonth();
                $mDays = $mStart->daysInMonth;
                $firstDow = $mStart->dayOfWeek; // 0 = Minggu
                $prevMDays = (clone $mStart)->subMonth()->daysInMonth;
                $totalGrid = (int) (ceil(($firstDow + $mDays) / 7) * 7);

                $monthHolidays = ($holidayList ?? collect())->filter(function ($h) use ($mStart, $mEnd) {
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
                    <div class="gov-cal-year">{{ $year }}</div>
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
                            $cDate = \Carbon\Carbon::create($year, $mNum, $dayNum)->locale('id');
                            $ds = $cDate->toDateString();
                            $isSun = $cDate->isSunday();
                            $isSat = $cDate->isSaturday();
                            $isToday = $ds === $todayStr;
                            $rec = ($byDate ?? [])[$ds] ?? null;
                            $hol = ($holidayMap ?? [])[$ds] ?? null;
                            $lv = ($leaveMap ?? [])[$ds] ?? null;

                            $jamIn = $rec && filled($rec->jam_datang) ? substr((string) $rec->jam_datang, 0, 5) : '-';
                            $jamOut = $rec && filled($rec->jam_pulang) ? substr((string) $rec->jam_pulang, 0, 5) : '-';
                            $verif = $rec?->verifikasi ?: '-';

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
      @endif
    </div>
  </main>

  @if ($isCalendarMode)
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

    {{-- Modal Detail Absensi (Static) --}}
    <div class="modal fade" id="monitoringKehadiranDetailModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-primary text-white py-3" style="border-top: 0;">
            <div>
              <h5 class="modal-title fs-6 fw-bold mb-0 text-white" style="color: #ffffff !important;">
                <i class="bi bi-calendar-check me-2"></i>Detail Kehadiran — {{ $selectedPegawai->nama ?? '' }}
              </h5>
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
  @endif
@endsection

@push('style')
  <style>
    .monitoring-presensi-table-wrap {
      width: 100%;
      max-width: 100%;
      min-width: 0;
      overflow: hidden;
    }

    .monitoring-presensi-table-wrap .dt-container {
      width: 100%;
      max-width: 100%;
      min-width: 0;
      font-size: 12px !important;
    }

    .monitoring-presensi-table-wrap .dt-container > .row {
      margin-left: 0;
      margin-right: 0;
      max-width: 100%;
    }

    .monitoring-presensi-table-wrap .dt-layout-row.dt-layout-table,
    .monitoring-presensi-table-wrap .col-12:has(> #monitoring-presensi-table),
    .monitoring-presensi-table-wrap .monitoring-table-scroll-x {
      width: 100%;
      max-width: 100%;
      min-width: 0;
      padding-left: 0;
      padding-right: 0;
      overflow-x: auto !important;
      overflow-y: visible;
      -webkit-overflow-scrolling: touch;
      scrollbar-color: #94a3b8 #f1f5f9;
      scrollbar-width: thin;
      padding-bottom: 6px;
    }

    #monitoring-presensi-table,
    #monitoring-presensi-table th,
    #monitoring-presensi-table td {
      font-size: 12px !important;
    }

    #monitoring-presensi-table th,
    #monitoring-presensi-table td {
      padding: 0.6rem 0.65rem;
      white-space: nowrap;
    }

    #monitoring-presensi-table thead th {
      background-color: #0b4a81;
      color: #fff;
      font-weight: 600;
      letter-spacing: 0.02em;
      vertical-align: middle;
    }

    #monitoring-presensi-table th:first-child,
    #monitoring-presensi-table td:first-child {
      min-width: 240px;
      position: sticky;
      left: 0;
      z-index: 1;
      background-color: #fff;
      white-space: normal;
    }

    #monitoring-presensi-table thead th:first-child {
      z-index: 2;
      background-color: #0b4a81;
    }

    #monitoring-presensi-table th:not(:first-child),
    #monitoring-presensi-table td:not(:first-child) {
      min-width: 92px;
    }

    .monitoring-pegawai-name {
      font-size: 13.5px !important;
      font-weight: 700;
      color: #0f172a;
      line-height: 1.3;
    }

    .monitoring-pegawai-meta {
      display: block;
      font-size: 11px !important;
      color: #64748b;
      line-height: 1.35;
      margin-top: 2px;
    }

    [data-theme="dark"] .monitoring-pegawai-name {
      color: #f1f5f9;
    }

    .monitoring-attendance-cell {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.2rem;
    }

    .monitoring-attendance-cell .badge {
      max-width: 78px;
      overflow: hidden;
      padding: 0.3rem 0.6rem;
      border-radius: 999px;
      text-overflow: ellipsis;
      font-size: 10px;
      font-weight: 600;
    }

    .monitoring-attendance-cell .text-muted {
      font-variant-numeric: tabular-nums;
      font-size: 11px;
    }

    /* Government-style Calendar */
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
    .gov-cal-full .gov-cal-footer { font-size: 12.5px; gap: 6px; }
    .gov-cal-footer-empty { color: #94a3b8; font-size: 10.5px; font-style: italic; }
    .gov-hol-item { display: flex; align-items: baseline; gap: 6px; line-height: 1.3; }
    .gov-hol-date { font-weight: 800; padding: 1px 6px; border-radius: 4px; white-space: nowrap; font-size: 10px; flex-shrink: 0; }
    .gov-cal-full .gov-hol-date { font-size: 11px; padding: 2px 8px; }
    .gov-hol-nasional .gov-hol-date { background: #dc2626; color: #ffffff; }
    .gov-hol-nasional .gov-hol-name { color: #991b1b; font-weight: 600; }
    .gov-hol-akademik .gov-hol-date { background: #facc15; color: #111827; }
    .gov-hol-akademik .gov-hol-name { color: #854d0e; font-weight: 600; }

    .gov-cal-header { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px; padding: 0 4px; }
    .gov-cal-month, .gov-cal-year { font-size: 24px; font-weight: 900; letter-spacing: 0.06em; color: #5b0e6b; }
    .gov-cal-compact .gov-cal-month, .gov-cal-compact .gov-cal-year { font-size: 16px; }

    .gov-cal-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; margin-bottom: 6px; }
    .gov-day-head { text-align: center; font-size: 11px; font-weight: 800; color: #1e3a8a; background: #ffffff; border: 1px solid #cbd5e1; border-top: 3px solid #1e3a8a; border-radius: 6px; padding: 5px 2px; letter-spacing: 0.02em; }
    .gov-day-sun, .gov-day-sat { color: #b91c1c; border-top-color: #dc2626; }
    .gov-cal-compact .gov-day-head { font-size: 9px; padding: 3px 1px; }

    .gov-cal-frame { background: #7cb342; padding: 7px; border-radius: 12px; box-shadow: inset 0 1px 4px rgba(0, 0, 0, 0.12); }
    .gov-cal-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; }
    .gov-cal-compact .gov-cal-frame { padding: 5px; }
    .gov-cal-compact .gov-cal-grid { gap: 4px; }

    .gov-cell { position: relative; border: 0; border-radius: 14px 4px 14px 4px; background: #faf8b4; color: #111827; min-height: 76px; padding: 6px 4px; display: flex; flex-direction: column; align-items: center; justify-content: center; transition: transform 0.14s ease, box-shadow 0.14s ease; cursor: pointer; }
    .gov-cal-compact .gov-cell { min-height: 44px; border-radius: 8px 3px 8px 3px; padding: 3px 2px; }
    .gov-cell-active:hover { transform: translateY(-2px) scale(1.03); box-shadow: 0 8px 16px rgba(15, 23, 42, 0.22); z-index: 3; }
    .gov-cell-out { background: #e5e7eb; color: #9ca3af; cursor: default; }
    .gov-cell-sun { background: #ffffff; color: #dc2626; }
    .gov-cell-nasional { background: #dc2626 !important; color: #ffffff !important; }
    .gov-cell-akademik { background: #facc15 !important; color: #111827 !important; }
    .gov-cell-today { box-shadow: 0 0 0 3px #1d3a8a; }

    .gov-num { font-size: 28px; font-weight: 900; line-height: 1; }
    .gov-cal-compact .gov-num { font-size: 16px; }
    .gov-mini-info { font-size: 10px; font-weight: 700; margin-top: 4px; opacity: 0.88; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 96%; }
    .gov-cell-dot { position: absolute; top: 6px; right: 6px; width: 9px; height: 9px; border-radius: 50%; border: 1.5px solid #ffffff; }
    .gov-cal-compact .gov-cell-dot { width: 7px; height: 7px; top: 3px; right: 3px; }

    .gov-hover-card { position: fixed; z-index: 1080; width: 245px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 12px; box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18); pointer-events: none; }

    [data-theme="dark"] .monitoring-presensi-table-wrap .monitoring-table-scroll-x,
    [data-theme="dark"] .monitoring-presensi-table-wrap .col-12:has(> #monitoring-presensi-table) {
      scrollbar-color: #475569 #111a2e;
    }

    [data-theme="dark"] #monitoring-presensi-table td:first-child {
      background-color: #111a2e;
    }

    [data-theme="dark"] #monitoring-presensi-table thead th:first-child {
      background-color: #0b4a81;
    }
  </style>
@endpush

@push('scripts')
  @if (! $isCalendarMode)
    @if (app()->environment('production'))
      {!! str_replace('http:', 'https:', $dataTable->scripts()) !!}
    @else
      {!! $dataTable->scripts() !!}
    @endif

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const tableEl = document.getElementById('monitoring-presensi-table');
        const applyScrollContainer = function () {
          if (!tableEl) return;
          const colWrap = tableEl.closest('.col-12') || tableEl.parentElement;
          if (colWrap) {
            colWrap.classList.add('monitoring-table-scroll-x');
          }
        };

        applyScrollContainer();
        if (tableEl) {
          tableEl.addEventListener('init.dt', applyScrollContainer);
        }

        const table = window.LaravelDataTables && window.LaravelDataTables['monitoring-presensi-table'];
        const refreshButton = document.getElementById('btnRefreshMonitoringPresensi');

        if (refreshButton && table) {
          refreshButton.addEventListener('click', function () {
            table.ajax.reload(null, false);
          });
        }
      });
    </script>
  @else
    <script>
      (function () {
        const hoverCard = document.getElementById('govHoverCard');
        const modalEl = document.getElementById('monitoringKehadiranDetailModal');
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
  @endif
@endpush
