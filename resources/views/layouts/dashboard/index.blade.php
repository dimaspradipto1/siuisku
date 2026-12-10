@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      @if ($roleTier === 'pegawai')
        {{-- ============================================================
             DASHBOARD PENGGUNA / PEGAWAI (ESS — KOMBINASI)
             ============================================================ --}}
        @php
          $pegawai = $portalData['pegawai'];
          $latestSlip = $portalData['latest_slip'];
          $attChart = $portalData['attendance_chart'];
          $presensiToday = $portalData['presensi_hari_ini'];
          $latestCuti = $portalData['latest_cuti'];
          $riwayatPct = (int) ($portalData['riwayat_percent'] ?? 0);
          $ringColor = $riwayatPct >= 80 ? '#198754' : ($riwayatPct >= 50 ? '#f59e0b' : '#ef4444');
          $ringDash = round(($riwayatPct / 100) * 163.36, 2);
        @endphp

        <div class="uis-hero p-3 p-md-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="position-relative" style="z-index: 1;">
            <h1 class="uis-hero-title fs-4 mb-1"><span class="js-local-greeting">{{ $greeting }}</span>, {{ $pegawai?->nama ?: auth()->user()->name }}</h1>
            <div class="uis-hero-meta small d-flex flex-wrap align-items-center gap-2">
              <span><i class="bi bi-calendar3 me-1"></i><span id="staffLiveDateTime">{{ now()->translatedFormat('l, d F Y, H:i:s') }}</span></span>
              @if ($pegawai?->unitKerja?->nama)
                <span class="uis-unit-pill">{{ $pegawai->unitKerja->nama }}</span>
              @endif
            </div>
          </div>
          <div class="d-flex flex-wrap align-items-center gap-2 position-relative" style="z-index: 1;">
            @if ($pegawai)
              @php
                $isPulangMode = $presensiToday && filled($presensiToday->jam_datang) && blank($presensiToday->jam_pulang);
              @endphp
              @if (! $presensiToday || blank($presensiToday->jam_datang))
                <button type="button" class="btn btn-uis-gold btn-sm" data-bs-toggle="modal" data-bs-target="#portalPresensiModal">
                  <i class="bi bi-clock me-1"></i>Absen Masuk
                </button>
              @elseif ($isPulangMode)
                <button type="button" class="btn btn-uis-gold btn-sm" data-bs-toggle="modal" data-bs-target="#portalPresensiModal">
                  <i class="bi bi-box-arrow-right me-1"></i>Absen Pulang
                </button>
              @else
                <span class="btn btn-sm disabled" style="background: rgba(254,216,2,0.22); color: #FED802; border: 1px solid rgba(254,216,2,0.4);">
                  <i class="bi bi-check-circle me-1"></i>Sudah Absen ({{ substr($presensiToday->jam_datang, 0, 5) }}–{{ substr($presensiToday->jam_pulang, 0, 5) }})
                </span>
              @endif
            @endif
            <a href="{{ route('portal.kehadiran') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-list-check me-1"></i>Riwayat Hadir</a>
            <a href="{{ route('portal.biodata') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-person-vcard me-1"></i>Biodata Saya</a>
            <a href="{{ route('portal.slip-gaji') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-receipt me-1"></i>Slip Gaji Saya</a>
            <a href="{{ route('portal.cuti') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-calendar-plus me-1"></i>Ajukan Cuti</a>
          </div>
        </div>

        @if (session('success'))
          <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        @endif

        {{-- Row 1: 4 KPI Cards --}}
        <div class="row g-3 mb-3">
          <div class="col-6 col-xl-3">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="small text-muted">Status Kepegawaian</div>
                  <div class="fs-5 fw-bold mt-1">{{ $pegawai?->statusAktif?->nama ?: 'Aktif' }}</div>
                  <div class="small text-muted">{{ $pegawai?->hubunganKerja?->nama ?: ($pegawai?->klasifikasiSdm?->nama ?: 'Pegawai UIS') }}</div>
                </div>
                <span class="uis-kpi-icon green"><i class="bi bi-person-badge"></i></span>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="small text-muted">Kehadiran Bulan Ini</div>
                  <div class="fs-4 fw-bold mt-1">{{ $portalData['hadir_bulan_ini'] }} <span class="fs-6 fw-normal text-muted">hari</span></div>
                  <a href="{{ route('portal.kehadiran') }}" class="small text-decoration-none">Lihat riwayat presensi →</a>
                </div>
                <span class="uis-kpi-icon blue"><i class="bi bi-calendar-check"></i></span>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="small text-muted">Pengajuan Cuti &amp; Izin</div>
                  <div class="fs-4 fw-bold mt-1">{{ $portalData['total_pengajuan'] }}</div>
                  <a href="{{ route('portal.cuti') }}" class="small text-decoration-none">Kelola pengajuan →</a>
                </div>
                <span class="uis-kpi-icon gold"><i class="bi bi-calendar2-week"></i></span>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="small text-muted">Gaji Bersih Terakhir ({{ $latestSlip?->periode?->nama ?: '-' }})</div>
                  <div class="fs-5 fw-bold text-success mt-1">
                    {{ $latestSlip ? 'Rp '.number_format($latestSlip->take_home_pay, 0, ',', '.') : '-' }}
                  </div>
                  @if ($latestSlip)
                    <a href="{{ route('portal.slip-gaji.show', $latestSlip) }}" target="_blank" class="small text-decoration-none">Cetak slip gaji →</a>
                  @else
                    <span class="small text-muted">Belum ada slip diterbitkan</span>
                  @endif
                </div>
                <span class="uis-kpi-icon teal"><i class="bi bi-wallet2"></i></span>
              </div>
            </div>
          </div>
        </div>

        {{-- Row 2: Grafik Status Kehadiran + Informasi & Status + Kelengkapan Riwayat --}}
        <div class="row g-3 mb-3">
          <div class="col-12 col-lg-7 d-flex flex-column gap-3">
            <div class="card border-top border-success">
              <div class="card-body py-2">
                <form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-center">
                  <div class="col-sm-5 d-flex align-items-center gap-2">
                    <label class="small fw-semibold text-primary text-nowrap mb-0">Tgl.</label>
                    <input type="date" name="tgl_mulai" value="{{ $portalData['tgl_mulai'] }}" class="form-control form-control-sm">
                  </div>
                  <div class="col-sm-5 d-flex align-items-center gap-2">
                    <label class="small fw-semibold text-primary text-nowrap mb-0">Sampai Tgl.</label>
                    <input type="date" name="tgl_selesai" value="{{ $portalData['tgl_selesai'] }}" class="form-control form-control-sm">
                  </div>
                  <div class="col-sm-2 text-end">
                    <button type="submit" class="btn btn-success btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                  </div>
                </form>
              </div>
            </div>

            <div class="card border-top border-success flex-grow-1">
              <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                  <h5 class="card-title mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Grafik Status Kehadiran</h5>
                  <div class="text-muted" style="font-size: 11px;">Acuan utama: Import Excel / Mesin Finger (presensi online bersifat opsional)</div>
                </div>
                <span class="small text-muted">{{ \Carbon\Carbon::parse($portalData['tgl_mulai'])->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($portalData['tgl_selesai'])->format('d/m/Y') }}</span>
              </div>
              <div class="card-body d-flex align-items-center justify-content-center">
                <div id="staffAttendancePieChart" class="w-100" style="min-height: 270px;"></div>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-5 d-flex flex-column gap-3">
            <div class="card border-top border-warning">
              <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h6 class="card-title mb-0 text-warning fw-semibold"><i class="bi bi-info-circle-fill me-1"></i>Informasi dan Status</h6>
              </div>
              <div class="card-body py-2 small">
                <div class="d-flex align-items-start gap-2 py-1">
                  <i class="bi bi-check2-square text-info mt-1"></i>
                  <div>
                    @if ($presensiToday)
                      Hari ini Anda tercatat <strong>Hadir</strong>{{ $presensiToday->jam_datang ? ' pukul '.$presensiToday->jam_datang : '' }}.
                    @else
                      Hari ini Anda belum tercatat hadir.
                    @endif
                  </div>
                </div>
                <div class="d-flex align-items-start gap-2 py-1">
                  <i class="bi bi-check2-square text-info mt-1"></i>
                  <div>
                    Anda sudah ambil cuti <strong>{{ $portalData['cuti_diambil'] }}</strong> hari, sisa cuti <strong>{{ $portalData['sisa_cuti'] }}</strong> hari.
                  </div>
                </div>
                <div class="d-flex align-items-start gap-2 py-1">
                  <i class="bi bi-check2-square text-info mt-1"></i>
                  <div>
                    @if ($latestCuti)
                      Pengajuan {{ $latestCuti->jenisCuti?->nama ?: 'Cuti' }} Anda
                      <span class="badge {{ $latestCuti->statusBadgeClass() }} ms-1">{{ $latestCuti->statusLabel() }}</span>
                    @else
                      Belum ada pengajuan cuti terbaru.
                    @endif
                  </div>
                </div>
              </div>
            </div>

            <div class="card border-top" style="border-top-color: {{ $ringColor }} !important;">
              <div class="card-body py-3 d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                  <div class="position-relative d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 62px; height: 62px;">
                    <svg width="62" height="62" viewBox="0 0 62 62" style="transform: rotate(-90deg);">
                      <circle cx="31" cy="31" r="26" fill="none" stroke="#f1f5f9" stroke-width="6"></circle>
                      <circle cx="31" cy="31" r="26" fill="none" stroke="{{ $ringColor }}" stroke-width="6" stroke-dasharray="{{ $ringDash }} 163.36" stroke-linecap="round"></circle>
                    </svg>
                    <span class="position-absolute fw-bold" style="font-size: 13px; color: {{ $ringColor }};">{{ $riwayatPct }}%</span>
                  </div>
                  <div>
                    <div class="fw-semibold" style="color: {{ $ringColor }}; font-size: 13px;">
                      @if ($riwayatPct >= 80)
                        Data Riwayat &amp; Biodata Lengkap
                      @elseif ($riwayatPct > 0)
                        Lengkapi Data Riwayat &amp; Biodata Anda
                      @else
                        Anda Belum Melakukan Pengisian Data Riwayat
                      @endif
                    </div>
                    <div class="small text-muted">Pastikan biodata, keluarga, dan riwayat kepegawaian mutakhir.</div>
                  </div>
                </div>
                <a href="{{ route('portal.biodata') }}" class="btn btn-sm text-white flex-shrink-0" style="background-color: {{ $ringColor }};">Lihat Detail</a>
              </div>
            </div>

            <div class="card border-top border-info flex-grow-1">
              <div class="card-header d-flex justify-content-between align-items-center py-2">
                <h6 class="card-title mb-0 text-info fw-semibold"><i class="bi bi-bell-fill me-1"></i>Pemberitahuan</h6>
                <a href="{{ route('notifications.index') }}" class="small text-decoration-none">Semua</a>
              </div>
              <div class="card-body py-2 small">
                @forelse (($headerNotifications ?? collect())->take(3) as $notif)
                  <a href="{{ $notif['url'] ?? '#' }}" class="d-flex justify-content-between align-items-start gap-2 border-bottom py-1 text-decoration-none text-body">
                    <div class="text-truncate">
                      <span class="fw-semibold">{{ $notif['title'] ?? 'Notifikasi' }}</span>
                      <div class="text-muted text-truncate" style="font-size: 11px;">{{ $notif['text'] ?? '' }}</div>
                    </div>
                    <span class="text-muted text-nowrap" style="font-size: 10px;">{{ $notif['time'] ?? '' }}</span>
                  </a>
                @empty
                  <div class="text-muted py-2">Belum ada pemberitahuan terbaru.</div>
                @endforelse
              </div>
            </div>
          </div>
        </div>

        {{-- Row 3: Riwayat Slip Gaji + Pinjaman Aktif + Dokumen Internal --}}
        <div class="row g-3">
          <div class="col-12 col-lg-7">
            <div class="card h-100">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="bi bi-wallet2 me-2 text-success"></i>Riwayat Slip Gaji Terakhir</h5>
                <a href="{{ route('portal.slip-gaji') }}" class="small text-decoration-none">Lihat semua</a>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                    <thead class="table-light">
                      <tr><th>Periode</th><th class="text-end">Bruto</th><th class="text-end">Potongan</th><th class="text-end">THP (Bersih)</th><th class="text-center">Slip</th></tr>
                    </thead>
                    <tbody>
                      @forelse ($portalData['slips'] as $slip)
                        <tr>
                          <td class="fw-semibold">{{ $slip->periode?->nama ?: '-' }}</td>
                          <td class="text-end">Rp {{ number_format($slip->penghasilan_bruto, 0, ',', '.') }}</td>
                          <td class="text-end text-danger">Rp {{ number_format($slip->total_potongan, 0, ',', '.') }}</td>
                          <td class="text-end fw-bold text-success">Rp {{ number_format($slip->take_home_pay, 0, ',', '.') }}</td>
                          <td class="text-center"><a href="{{ route('portal.slip-gaji.show', $slip) }}" target="_blank" class="btn btn-info btn-sm text-white btn-action-icon" title="Cetak Slip"><i class="bi bi-printer"></i></a></td>
                        </tr>
                      @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat slip gaji.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-5">
            <div class="card mb-3">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="bi bi-cash-stack me-2 text-warning"></i>Pinjaman Aktif</h5>
                <a href="{{ route('portal.pinjaman') }}" class="small text-decoration-none">Detail</a>
              </div>
              <div class="card-body py-2">
                @if ($portalData['active_loans']->isEmpty())
                  <div class="small text-muted py-2">Tidak ada pinjaman aktif.</div>
                @else
                  @foreach ($portalData['active_loans'] as $loan)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                      <div>
                        <div class="fw-semibold">{{ $loan->jenisPinjaman?->nama ?: 'Pinjaman' }}</div>
                        <div class="text-muted">Cicilan Rp {{ number_format($loan->cicilan_per_bulan, 0, ',', '.') }}/bln</div>
                      </div>
                      <div class="text-end">
                        <div class="fw-bold text-danger">Sisa Rp {{ number_format($loan->sisa_pinjaman, 0, ',', '.') }}</div>
                      </div>
                    </div>
                  @endforeach
                @endif
              </div>
            </div>

            <div class="card">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Dokumen Internal Terbaru</h5>
                <a href="{{ route('portal.dokumen') }}" class="small text-decoration-none">Semua</a>
              </div>
              <div class="card-body py-2">
                @forelse ($portalData['dokumens'] as $doc)
                  <div class="d-flex justify-content-between border-bottom py-1 small">
                    <span>{{ $doc->nama_dokumen ?? $doc->judul ?? 'Dokumen' }}</span>
                    <span class="text-muted">{{ $doc->created_at?->format('d/m/Y') }}</span>
                  </div>
                @empty
                  <div class="small text-muted py-2">Belum ada dokumen internal terbaru.</div>
                @endforelse
              </div>
            </div>
          </div>
        </div>
      @else
        {{-- ============================================================
             DASHBOARD SUPER ADMIN & ADMIN HR / PIMPINAN
             ============================================================ --}}
        @php
          $isSuperAdmin = $roleTier === 'super_admin';
          $isUnitLeader = (bool) ($adminData['is_unit_leader'] ?? false);
          $canViewPayroll = (bool) ($adminData['can_view_payroll'] ?? false);
          $latestPeriode = $adminData['latest_periode'];
          $paySum = $adminData['payroll_summary'];
        @endphp

        <div class="uis-hero p-3 p-md-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div class="position-relative" style="z-index: 1;">
            <h1 class="uis-hero-title fs-4 mb-1">
              @if ($isSuperAdmin)
                Dashboard Super Admin
              @else
                Dashboard {{ $adminData['role_name'] }}
              @endif
            </h1>
            <div class="uis-hero-meta small d-flex flex-wrap align-items-center gap-2">
              <span><span class="js-local-greeting">{{ $greeting }}</span>, <strong>{{ auth()->user()->name }}</strong> • <span class="js-local-date">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span></span>
              @if ($isUnitLeader && ! empty($adminData['scoped_unit_names']))
                <span class="uis-unit-pill">{{ $adminData['scoped_unit_names'] }}</span>
              @endif
            </div>
          </div>
          <div class="d-flex flex-wrap gap-2 position-relative" style="z-index: 1;">
            @if (auth()->user()->hasPermission('pegawai.view'))
              <a href="{{ route('pegawai.index') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-people me-1"></i>{{ $isUnitLeader ? 'Staff Unit Saya' : 'Data Pegawai' }}</a>
            @endif
            @if ($canViewPayroll)
              <a href="{{ route('proses-payroll.index') }}" class="btn btn-uis-gold btn-sm"><i class="bi bi-wallet2 me-1"></i>Proses Payroll</a>
            @endif
            @if ($isUnitLeader && auth()->user()->pegawai)
              <a href="{{ route('portal.slip-gaji') }}" class="btn btn-uis-gold btn-sm"><i class="bi bi-receipt me-1"></i>Slip Gaji Saya</a>
              <a href="{{ route('portal.cuti') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-calendar-plus me-1"></i>Ajukan Cuti</a>
            @endif
            @if ($isSuperAdmin)
              <a href="{{ route('users.index') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-person-gear me-1"></i>Users</a>
              <a href="{{ route('hak-akses.index') }}" class="btn btn-sm" style="background: rgba(255,255,255,0.14); color: #fff; border: 1px solid rgba(255,255,255,0.24);"><i class="bi bi-shield-lock me-1"></i>Hak Akses</a>
            @endif
          </div>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-6 col-xl-3">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="small text-muted">{{ $isUnitLeader ? 'Total Staff di Unit Anda' : 'Total Pegawai Terdaftar' }}</div>
                  <div class="fs-3 fw-bold mt-1">{{ number_format($adminData['total_pegawai']) }}</div>
                  <div class="small text-muted">L: {{ $adminData['gender']['L'] }} • P: {{ $adminData['gender']['P'] }} • {{ $adminData['total_unit_kerja'] }} Unit</div>
                </div>
                <span class="uis-kpi-icon green"><i class="bi bi-people-fill"></i></span>
              </div>
            </div>
          </div>
          <div class="col-6 col-xl-3">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                  <div class="small text-muted">{{ $isUnitLeader ? 'Menunggu Persetujuan Unit' : 'Menunggu Persetujuan' }}</div>
                  <div class="fs-3 fw-bold mt-1">{{ number_format($adminData['total_pending']) }}</div>
                  <div class="small text-muted">Cuti: {{ $adminData['pending_cuti'] }} • Izin: {{ $adminData['pending_izin'] }} • Validasi: {{ $adminData['pending_validasi'] }}</div>
                </div>
                <span class="uis-kpi-icon gold"><i class="bi bi-hourglass-split"></i></span>
              </div>
            </div>
          </div>
          @if ($canViewPayroll)
            <div class="col-6 col-xl-3">
              <div class="card card-body py-3 h-100 uis-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="small text-muted">Total THP ({{ $latestPeriode?->nama ?: 'Payroll' }})</div>
                    <div class="fs-5 fw-bold text-success mt-1">Rp {{ number_format($paySum['thp'], 0, ',', '.') }}</div>
                    <div class="small text-muted">{{ $paySum['count'] }} pegawai • Bruto Rp {{ number_format($paySum['bruto'], 0, ',', '.') }}</div>
                  </div>
                  <span class="uis-kpi-icon teal"><i class="bi bi-cash-coin"></i></span>
                </div>
              </div>
            </div>
            <div class="col-6 col-xl-3">
              <div class="card card-body py-3 h-100 uis-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  @if ($isSuperAdmin)
                    <div>
                      <div class="small text-muted">Akun Pengguna &amp; Modul</div>
                      <div class="fs-3 fw-bold mt-1">{{ number_format($adminData['total_users']) }}</div>
                      <div class="small text-muted">{{ $adminData['total_moduls'] }} modul aktif di SIUISKU</div>
                    </div>
                    <span class="uis-kpi-icon blue"><i class="bi bi-shield-check"></i></span>
                  @else
                    <div>
                      <div class="small text-muted">Status Payroll Terakhir</div>
                      <div class="fs-5 fw-bold mt-1">{{ $latestPeriode ? (\App\Models\PeriodePayroll::STATUS_LABELS[$latestPeriode->status] ?? $latestPeriode->status) : '-' }}</div>
                      <div class="small text-muted">Potongan: Rp {{ number_format($paySum['potongan'], 0, ',', '.') }}</div>
                    </div>
                    <span class="uis-kpi-icon blue"><i class="bi bi-clipboard2-check"></i></span>
                  @endif
                </div>
              </div>
            </div>
          @else
            <div class="col-6 col-xl-3">
              <div class="card card-body py-3 h-100 uis-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="small text-muted">Staff Hadir Hari Ini</div>
                    <div class="fs-3 fw-bold text-success mt-1">{{ number_format($adminData['hadir_unit_hari_ini'] ?? 0) }}</div>
                    <a href="{{ route('monitoring-kegiatan.index') }}" class="small text-decoration-none">Lihat kehadiran unit →</a>
                  </div>
                  <span class="uis-kpi-icon teal"><i class="bi bi-calendar-check-fill"></i></span>
                </div>
              </div>
            </div>
            <div class="col-6 col-xl-3">
              <div class="card card-body py-3 h-100 uis-kpi-card">
                <div class="d-flex justify-content-between align-items-start gap-2">
                  <div>
                    <div class="small text-muted">Permohonan Cuti &amp; Izin Unit</div>
                    <div class="fs-3 fw-bold mt-1">{{ number_format($adminData['pending_cuti'] + $adminData['pending_izin']) }}</div>
                    <a href="{{ route('pengajuan-cuti.index') }}" class="small text-decoration-none">Proses persetujuan →</a>
                  </div>
                  <span class="uis-kpi-icon blue"><i class="bi bi-journal-check"></i></span>
                </div>
              </div>
            </div>
          @endif
        </div>

        <div class="row g-3 mb-3">
          <div class="col-12 col-lg-8">
            <div class="card h-100">
              <div class="card-header"><h5 class="card-title mb-0">Sebaran Pegawai per Unit Kerja (Top 8)</h5></div>
              <div class="card-body">
                <div id="unitKerjaBarChart" style="min-height: 270px;"></div>
              </div>
            </div>
          </div>
          <div class="col-12 col-lg-4">
            <div class="card h-100">
              <div class="card-header"><h5 class="card-title mb-0">Komposisi Jenis Kelamin</h5></div>
              <div class="card-body d-flex align-items-center justify-content-center">
                <div id="genderDonutChart" class="w-100" style="min-height: 270px;"></div>
              </div>
            </div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-12 col-lg-6">
            <div class="card h-100">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Pengajuan Cuti Menunggu Persetujuan</h5>
                <a href="{{ route('pengajuan-cuti.index') }}" class="small text-decoration-none">Kelola semua</a>
              </div>
              <div class="card-body py-2">
                @forelse ($adminData['recent_cuti'] as $cuti)
                  <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
                    <div>
                      <div class="fw-semibold">{{ $cuti->pegawai?->nama ?: '-' }}</div>
                      <div class="text-muted">{{ $cuti->jenisCuti?->nama ?: 'Cuti' }} • {{ $cuti->tanggal_mulai?->format('d/m/Y') }} – {{ $cuti->tanggal_selesai?->format('d/m/Y') }}</div>
                    </div>
                    <span class="badge bg-warning-subtle text-warning">Diajukan</span>
                  </div>
                @empty
                  <div class="text-center text-muted small py-4">Tidak ada pengajuan cuti yang menunggu persetujuan.</div>
                @endforelse
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-6">
            <div class="card h-100">
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">{{ $isSuperAdmin ? 'Aktivitas Sistem Terbaru' : 'Aktivitas Anda Terbaru' }}</h5>
                <a href="{{ route('activity.index') }}" class="small text-decoration-none">Activity Log</a>
              </div>
              <div class="card-body py-2">
                @forelse ($adminData['recent_activities'] as $act)
                  <div class="d-flex justify-content-between align-items-start border-bottom py-2 small">
                    <div>
                      <div class="fw-semibold">{{ $act->title }}</div>
                      <div class="text-muted">{{ $act->user?->name ? $act->user->name.' — ' : '' }}{{ $act->description }}</div>
                    </div>
                    <span class="text-muted text-nowrap ms-2">{{ $act->created_at?->diffForHumans() }}</span>
                  </div>
                @empty
                  <div class="text-center text-muted small py-4">Belum ada catatan aktivitas.</div>
                @endforelse
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>

  @if ($roleTier === 'pegawai' && $pegawai && (! $presensiToday || blank($presensiToday->jam_datang) || blank($presensiToday->jam_pulang)))
    @php
      $isPulang = $presensiToday && filled($presensiToday->jam_datang) && blank($presensiToday->jam_pulang);
    @endphp
    <div class="modal fade" id="portalPresensiModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form action="{{ route('portal.kehadiran.absen') }}" method="POST" enctype="multipart/form-data" id="portalPresensiForm">
            @csrf
            <input type="hidden" name="foto_base64" id="presensiFotoBase64">
            <input type="hidden" name="lokasi_nama" id="presensiLokasiInput" value="Universitas Ibnu Sina">
            <input type="hidden" name="latitude" id="presensiLatInput">
            <input type="hidden" name="longitude" id="presensiLngInput">

            <div class="modal-header">
              <h5 class="modal-title fw-bold">Presensi</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
              <div class="mb-3">
                <div class="small fw-semibold text-primary">{{ $isPulang ? 'Jam Pulang' : 'Jam Masuk' }}</div>
                <div class="small text-muted" id="presensiModalClock">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y, H:i:s') }}</div>
              </div>

              <div class="mb-3">
                <div class="small fw-semibold text-primary">Lokasi</div>
                <div class="small" id="presensiModalLokasi">Anda berada di [Universitas Ibnu Sina]</div>
              </div>

              {{-- STEP 1: Kamera (Opsional) --}}
              <div id="presensiStep1">
                <div class="mb-2">
                  <div class="small fw-semibold text-primary mb-1">Kamera <span class="text-muted fw-normal">(opsional)</span></div>
                  <div class="border rounded bg-light position-relative overflow-hidden d-flex align-items-center justify-content-center" style="min-height: 280px;">
                    <video id="presensiVideo" autoplay playsinline muted class="w-100 d-none" style="max-height: 320px; object-fit: cover;"></video>
                    <img id="presensiSnapshotImg" alt="Foto Presensi" class="w-100 d-none" style="max-height: 320px; object-fit: cover;">
                    <canvas id="presensiCanvas" class="d-none"></canvas>
                    <div id="presensiCamFallback" class="text-center text-muted p-4 small">
                      <i class="bi bi-camera-video-off fs-2 d-block mb-2"></i>
                      <span id="presensiCamStatusText">Menyiapkan kamera... (Anda tetap bisa melanjutkan tanpa foto)</span>
                    </div>
                  </div>
                  <div class="mt-2 d-flex align-items-center gap-2">
                    <button type="button" id="btnCapturePresensi" class="btn btn-info btn-sm text-white" title="Ambil Foto">
                      <i class="bi bi-camera-fill me-1"></i>Ambil Foto
                    </button>
                    <button type="button" id="btnRetakePresensi" class="btn btn-outline-secondary btn-sm d-none">
                      <i class="bi bi-arrow-counterclockwise me-1"></i>Ulangi
                    </button>
                  </div>
                </div>

                <div class="alert alert-info border-start border-4 border-info py-2 px-3 small mt-3 mb-0">
                  <div class="fw-semibold mb-1">Keterangan :</div>
                  Dianjurkan menggunakan Handphone (HP) / Smartphone agar lokasi saat melakukan presensi lebih akurat. Presensi online bersifat opsional; data acuan resmi tetap mengacu pada <strong>Import Excel / Mesin Finger</strong>.
                </div>
              </div>

              {{-- STEP 2: Rencana / Realisasi Pekerjaan & Upload Berkas (Semua Opsional) --}}
              <div id="presensiStep2" class="d-none">
                <div class="mb-3">
                  <label for="presensiRencanaInput" class="form-label small fw-semibold text-primary">
                    {{ $isPulang ? 'Realisasi Pekerjaan' : 'Rencana Pekerjaan' }} <span class="text-muted fw-normal">(opsional)</span>
                  </label>
                  <textarea id="presensiRencanaInput" name="rencana_pekerjaan" class="form-control form-control-sm" rows="4" placeholder="{{ $isPulang ? 'Apa yang telah Anda kerjakan hari ini?' : 'Apa yang ingin Anda kerjakan hari ini?' }}"></textarea>
                </div>

                <div class="mb-3">
                  <label for="presensiBerkasInput" class="form-label small fw-semibold text-primary">
                    Upload Berkas <span class="text-muted fw-normal">(opsional)</span>
                  </label>
                  <input type="file" id="presensiBerkasInput" name="berkas" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.ppt,.pptx,.xls,.xlsx">
                  <div class="form-text text-primary" style="font-size: 11px;">pdf, jpg, jpeg, png, doc, docx, ppt, pptx, xls, xlsx (maks. 20 MB)</div>
                </div>

                <div class="alert alert-info border-start border-4 border-info py-2 px-3 small mb-0">
                  <div class="fw-semibold mb-1">Keterangan :</div>
                  Semua isian di atas bersifat <strong>opsional</strong>. Anda dapat langsung menekan tombol <strong>{{ $isPulang ? 'Absen Pulang' : 'Absen Masuk' }}</strong>.
                </div>
              </div>
            </div>

            <div class="modal-footer">
              <button type="button" id="btnPresensiNext" class="btn btn-info btn-sm text-white">
                Lanjut <i class="bi bi-arrow-right ms-1"></i>
              </button>
              <button type="button" id="btnPresensiPrev" class="btn btn-info btn-sm text-white d-none">
                <i class="bi bi-arrow-left me-1"></i>Sebelumnya
              </button>
              <button type="submit" id="btnPresensiSubmit" class="btn btn-primary btn-sm d-none">
                <i class="bi bi-clock me-1"></i>{{ $isPulang ? 'Absen Pulang' : 'Absen Masuk' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script>
    (function () {
      function resolveLocalGreeting(hour) {
        if (hour >= 4 && hour < 11) return 'Selamat Pagi';
        if (hour >= 11 && hour < 15) return 'Selamat Siang';
        if (hour >= 15 && hour < 18) return 'Selamat Sore';
        return 'Selamat Malam';
      }

      function syncLocalGreeting() {
        const now = new Date();
        const text = resolveLocalGreeting(now.getHours());
        document.querySelectorAll('.js-local-greeting').forEach(function (el) {
          el.textContent = text;
        });
      }

      document.addEventListener('DOMContentLoaded', function () {
        syncLocalGreeting();
        setInterval(syncLocalGreeting, 60000);
      });
    })();
  </script>
@endpush

@if ($roleTier === 'pegawai')
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        // Live clock
        const clockEl = document.getElementById('staffLiveDateTime');
        if (clockEl) {
          const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
          const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
          setInterval(function () {
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            clockEl.textContent = days[now.getDay()] + ', ' + pad(now.getDate()) + ' ' + months[now.getMonth()] + ' ' + now.getFullYear() + ', ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
          }, 1000);
        }

        // Attendance Status Pie Chart (Authoritative: Import Excel / Mesin Finger)
        const pieEl = document.querySelector('#staffAttendancePieChart');
        if (pieEl && typeof ApexCharts !== 'undefined') {
          const att = @json($portalData['attendance_chart']);
          new ApexCharts(pieEl, {
            series: [att.hadir, att.cuti_izin, att.sakit, att.alpa, att.libur],
            labels: ['Hadir', 'Cuti / Izin', 'Sakit', 'Alpa', 'Libur'],
            chart: { type: 'pie', height: 275, toolbar: { show: true }, fontFamily: 'inherit' },
            colors: ['#16A34A', '#F59E0B', '#3B82F6', '#EF4444', '#4B5563'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: true },
            tooltip: {
              y: { formatter: function (val) { return val + ' hari'; } }
            },
            noData: { text: 'Belum ada data kehadiran pada rentang ini' }
          }).render();
        }

        // 2-Step Presensi Modal (Camera + GPS + Optional Rencana & Berkas)
        const presensiModal = document.getElementById('portalPresensiModal');
        if (presensiModal) {
          const step1 = document.getElementById('presensiStep1');
          const step2 = document.getElementById('presensiStep2');
          const btnNext = document.getElementById('btnPresensiNext');
          const btnPrev = document.getElementById('btnPresensiPrev');
          const btnSubmit = document.getElementById('btnPresensiSubmit');
          const video = document.getElementById('presensiVideo');
          const canvas = document.getElementById('presensiCanvas');
          const snapImg = document.getElementById('presensiSnapshotImg');
          const camFallback = document.getElementById('presensiCamFallback');
          const camStatus = document.getElementById('presensiCamStatusText');
          const fotoInput = document.getElementById('presensiFotoBase64');
          const btnCapture = document.getElementById('btnCapturePresensi');
          const btnRetake = document.getElementById('btnRetakePresensi');
          const modalClock = document.getElementById('presensiModalClock');
          const modalLokasi = document.getElementById('presensiModalLokasi');
          const latInput = document.getElementById('presensiLatInput');
          const lngInput = document.getElementById('presensiLngInput');
          let mediaStream = null;
          let modalTimer = null;

          function stopCamera() {
            if (mediaStream) {
              mediaStream.getTracks().forEach((t) => t.stop());
              mediaStream = null;
            }
          }

          function startCamera() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
              if (camStatus) camStatus.textContent = 'Kamera tidak tersedia di perangkat ini (opsional, Anda tetap bisa klik Lanjut).';
              return;
            }
            navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
              .then(function (stream) {
                mediaStream = stream;
                video.srcObject = stream;
                video.classList.remove('d-none');
                snapImg.classList.add('d-none');
                camFallback.classList.add('d-none');
              })
              .catch(function () {
                if (camStatus) camStatus.textContent = 'Izin kamera tidak aktif (opsional, Anda tetap bisa klik Lanjut).';
              });
          }

          function goToStep(stepNum) {
            if (stepNum === 2) {
              step1.classList.add('d-none');
              step2.classList.remove('d-none');
              btnNext.classList.add('d-none');
              btnPrev.classList.remove('d-none');
              btnSubmit.classList.remove('d-none');
            } else {
              step2.classList.add('d-none');
              step1.classList.remove('d-none');
              btnNext.classList.remove('d-none');
              btnPrev.classList.add('d-none');
              btnSubmit.classList.add('d-none');
            }
          }

          btnNext?.addEventListener('click', () => goToStep(2));
          btnPrev?.addEventListener('click', () => goToStep(1));

          btnCapture?.addEventListener('click', function () {
            if (!video || video.classList.contains('d-none')) return;
            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
            fotoInput.value = dataUrl;
            snapImg.src = dataUrl;
            snapImg.classList.remove('d-none');
            video.classList.add('d-none');
            btnCapture.classList.add('d-none');
            btnRetake.classList.remove('d-none');
          });

          btnRetake?.addEventListener('click', function () {
            fotoInput.value = '';
            snapImg.classList.add('d-none');
            video.classList.remove('d-none');
            btnRetake.classList.add('d-none');
            btnCapture.classList.remove('d-none');
          });

          presensiModal.addEventListener('shown.bs.modal', function () {
            goToStep(1);
            startCamera();

            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const tick = () => {
              const now = new Date();
              const pad = (n) => String(n).padStart(2, '0');
              if (modalClock) {
                modalClock.textContent = days[now.getDay()] + ', ' + pad(now.getDate()) + ' ' + months[now.getMonth()] + ' ' + now.getFullYear() + ', ' + pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
              }
            };
            tick();
            modalTimer = setInterval(tick, 1000);

            if (navigator.geolocation) {
              navigator.geolocation.getCurrentPosition(function (pos) {
                latInput.value = pos.coords.latitude.toFixed(7);
                lngInput.value = pos.coords.longitude.toFixed(7);
                if (modalLokasi) {
                  modalLokasi.textContent = 'Anda berada di [Universitas Ibnu Sina] (' + latInput.value + ', ' + lngInput.value + ')';
                }
              });
            }
          });

          presensiModal.addEventListener('hidden.bs.modal', function () {
            stopCamera();
            if (modalTimer) {
              clearInterval(modalTimer);
              modalTimer = null;
            }
          });
        }
      });
    </script>
  @endpush
@else
  @push('scripts')
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        if (typeof ApexCharts === 'undefined') return;

        const unitEl = document.querySelector('#unitKerjaBarChart');
        if (unitEl) {
          new ApexCharts(unitEl, {
            series: [{ name: 'Jumlah Pegawai', data: @json($adminData['unit_chart_counts']) }],
            chart: { type: 'bar', height: 265, toolbar: { show: false }, fontFamily: 'inherit' },
            colors: ['#1E40AF'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '50%' } },
            dataLabels: { enabled: true },
            xaxis: { categories: @json($adminData['unit_chart_labels']) },
            noData: { text: 'Belum ada data unit kerja pegawai' }
          }).render();
        }

        const genderEl = document.querySelector('#genderDonutChart');
        if (genderEl) {
          new ApexCharts(genderEl, {
            series: [@json($adminData['gender']['L']), @json($adminData['gender']['P']), @json($adminData['gender']['other'])],
            labels: ['Laki-laki', 'Perempuan', 'Belum diisi'],
            chart: { type: 'donut', height: 265, fontFamily: 'inherit' },
            colors: ['#1E40AF', '#EAB308', '#94A3B8'],
            legend: { position: 'bottom' },
            noData: { text: 'Belum ada data pegawai' }
          }).render();
        }
      });
    </script>
  @endpush
@endif
