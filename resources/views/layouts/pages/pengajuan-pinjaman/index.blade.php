@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Pengajuan &amp; Report Pinjaman Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Pengajuan &amp; Report Pinjaman</span>
          </nav>
          <span class="small text-muted">Validasi &amp; ACC Pengajuan Pinjaman, Monitoring Milestone Pemotongan Bulanan, dan Pelunasan Otomatis</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
          @if (Auth::user()?->hasPermission('payroll.view') && Route::has('pinjaman-pegawai.index'))
            <a href="{{ route('pinjaman-pegawai.index') }}" class="btn btn-outline-primary btn-sm">
              <i class="bi bi-wallet2 me-1"></i>Kelola Pinjaman Aktif
            </a>
          @endif
          <a href="{{ route('pengajuan-pinjaman.export') }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Export Report Excel
          </a>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
          <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 small">
          <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}
          <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
      @endif

      {{-- KPI Summary Cards --}}
      <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['tahap' => 1]) }}" class="card text-decoration-none h-100 border-0 shadow-sm">
            <div class="card-body py-3">
              <div class="small text-muted">Tahap 1: Verifikasi Keuangan</div>
              <div class="fs-4 fw-bold text-primary">{{ $summary['tahap_1'] }}</div>
              <div class="text-muted" style="font-size: 11px;">Cek kelayakan 40%/50% &amp; kas</div>
            </div>
          </a>
        </div>
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['tahap' => 2]) }}" class="card text-decoration-none h-100 border-0 shadow-sm">
            <div class="card-body py-3">
              <div class="small text-muted">Tahap 2: Persetujuan WR II</div>
              <div class="fs-4 fw-bold text-warning">{{ $summary['tahap_2'] }}</div>
              <div class="text-muted" style="font-size: 11px;">Siap otorisasi Wakil Rektor II</div>
            </div>
          </a>
        </div>
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'aktif']) }}" class="card text-decoration-none h-100 border-0 shadow-sm">
            <div class="card-body py-3">
              <div class="small text-muted">Pinjaman Aktif ({{ $summary['aktif_count'] }})</div>
              <div class="fs-5 fw-bold text-danger">Rp {{ number_format($summary['aktif_sisa'], 0, ',', '.') }}</div>
              <div class="text-muted" style="font-size: 11px;">Total sisa pokok berjalan</div>
            </div>
          </a>
        </div>
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'lunas']) }}" class="card text-decoration-none h-100 border-0 shadow-sm">
            <div class="card-body py-3">
              <div class="small text-muted">Pinjaman Lunas (Otomatis)</div>
              <div class="fs-4 fw-bold text-success">{{ $summary['lunas_count'] }}</div>
              <div class="text-muted" style="font-size: 11px;">Otomatis lunas saat sisa Rp 0</div>
            </div>
          </a>
        </div>
      </div>

      <div class="card border-top border-primary">
        <div class="card-body">
          {{-- Filter Bar Rapi Tanpa Terpotong --}}
          <form method="GET" action="{{ route('pengajuan-pinjaman.index') }}" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-3 border-bottom">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <select name="status" class="form-select form-select-sm pinj-filter-select" style="min-width: 175px;" onchange="this.form.submit()">
                <option value="">-- Semua Status --</option>
                @foreach (\App\Models\PinjamanPegawai::STATUSES as $k => $lbl)
                  <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
              </select>
              <select name="sumber" class="form-select form-select-sm pinj-filter-select" style="min-width: 235px;" onchange="this.form.submit()">
                <option value="">-- Semua Sumber Potong --</option>
                @foreach (\App\Models\PinjamanPegawai::SUMBER_FILTERS as $sk => $slbl)
                  <option value="{{ $sk }}" {{ $sumber === $sk ? 'selected' : '' }}>{{ $slbl }}</option>
                @endforeach
              </select>
              <select name="tahap" class="form-select form-select-sm pinj-filter-select" style="min-width: 195px;" onchange="this.form.submit()">
                <option value="">-- Semua Tahap --</option>
                <option value="1" {{ $tahap === 1 ? 'selected' : '' }}>Tahap 1 (Keuangan)</option>
                <option value="2" {{ $tahap === 2 ? 'selected' : '' }}>Tahap 2 (WR II)</option>
              </select>
              @if ($status !== '' || $sumber !== '' || $tahap > 0 || $search !== '')
                <a href="{{ route('pengajuan-pinjaman.index') }}" class="btn btn-outline-secondary btn-sm">
                  <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                </a>
              @endif
            </div>
            <div class="small text-muted">
              <i class="bi bi-check2-circle text-success me-1"></i>Pelunasan otomatis saat sisa pokok Rp 0
            </div>
          </form>

          <div class="table-responsive pinj-datatable-wrap">
            <table id="pengajuan-pinjaman-table" class="table table-striped table-hover align-middle w-100" style="font-size: 11.5px;">
              <thead>
                <tr>
                  <th class="text-center" style="width: 44px;">No</th>
                  <th>Pegawai &amp; Unit</th>
                  <th>Jenis, Sumber &amp; Komitmen</th>
                  <th class="text-end">Pokok</th>
                  <th class="text-end">Cicilan / Bln</th>
                  <th class="text-end">Sisa &amp; Progres</th>
                  <th>Status &amp; Alur</th>
                  <th class="text-center" style="width: 135px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($items as $idx => $item)
                  @php
                    $canAct = (bool) ($canApproveMap[$item->id] ?? false);
                    $dendaBerjalan = $item->runningLateFee();
                    $lateMonths = $item->lateMonthsCount();
                    $monthly = $monthlyMilestonesMap[$item->id] ?? ['paid_count' => 0, 'total_months' => max(1, (int) $item->tenor_bulan), 'progress_percent' => 0, 'is_auto_lunas' => false, 'items' => []];
                    $approvalMilestones = $approvalMilestonesMap[$item->id] ?? [];
                    $detailPayload = [
                        'pegawai' => $item->pegawai?->nama ?: '-',
                        'nip' => $item->pegawai?->nip ?: '-',
                        'unit' => $item->pegawai?->displayUnitName() ?: '-',
                        'jenis' => $item->jenisPinjaman?->nama ?: '-',
                        'sumber' => $item->sumberPotongLabel(),
                        'komitmen_mulai' => $item->mulaiPotongPeriodeLabel(),
                        'komitmen_ket' => $item->komitmen_pembayaran ?: ($item->catatan ?: '-'),
                        'pokok' => (int) $item->pokok_pinjaman,
                        'tenor' => (int) $item->tenor_bulan,
                        'cicilan' => (int) $item->cicilan_per_bulan,
                        'terbayar' => (int) $item->total_terbayar,
                        'sisa' => (int) $item->sisa_pinjaman,
                        'denda' => (int) $dendaBerjalan,
                        'status_label' => $item->statusLabel(),
                        'status_class' => $item->statusBadgeClass(),
                        'lunas_at' => $item->lunas_at?->locale('id')->translatedFormat('d M Y, H:i'),
                        'approval_milestones' => $approvalMilestones,
                        'monthly' => $monthly,
                    ];
                  @endphp
                  <tr>
                    <td class="text-center text-muted">{{ $idx + 1 }}</td>
                    <td>
                      <div class="fw-semibold">{{ $item->pegawai?->nama ?: '-' }}</div>
                      <div class="text-muted" style="font-size: 10px;">{{ $item->pegawai?->nip ?: '-' }} • {{ $item->pegawai?->displayUnitName() ?: '-' }}</div>
                    </td>
                    <td>
                      <div class="fw-semibold">{{ $item->jenisPinjaman?->nama ?: '-' }}</div>
                      <span class="badge bg-info-subtle text-info" style="font-size: 9.5px;">{{ $item->sumberPotongLabel() }}</span>
                      <div class="text-muted mt-1" style="font-size: 10px;">Komitmen: <strong>{{ $item->mulaiPotongPeriodeLabel() }}</strong> — {{ str($item->komitmen_pembayaran ?: $item->catatan ?: '-')->limit(50) }}</div>
                    </td>
                    <td class="text-end text-nowrap" data-order="{{ $item->pokok_pinjaman }}">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end text-nowrap" data-order="{{ $item->cicilan_per_bulan }}">
                      Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }}
                      <div class="text-muted" style="font-size: 10px;">{{ $item->tenor_bulan }} bln</div>
                    </td>
                    <td class="text-end text-nowrap" data-order="{{ $item->sisa_pinjaman }}">
                      <div class="fw-semibold {{ $item->sisa_pinjaman > 0 ? 'text-danger' : 'text-success' }}">
                        Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}
                      </div>
                      <div class="d-flex align-items-center justify-content-end gap-1 mt-1">
                        <div class="progress" style="width: 68px; height: 5px;">
                          <div class="progress-bar {{ $monthly['is_auto_lunas'] ? 'bg-success' : 'bg-primary' }}" style="width: {{ $monthly['progress_percent'] }}%;"></div>
                        </div>
                        <span class="text-muted" style="font-size: 9.5px;">{{ $monthly['paid_count'] }}/{{ $monthly['total_months'] }} bln</span>
                      </div>
                      @if ($dendaBerjalan > 0)
                        <span class="badge bg-danger-subtle text-danger mt-1" style="font-size: 9.5px;">
                          Denda ({{ $lateMonths }} bln): Rp {{ number_format($dendaBerjalan, 0, ',', '.') }}
                        </span>
                      @endif
                    </td>
                    <td>
                      <div class="d-flex flex-wrap align-items-center gap-1">
                        <span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
                        @if ($monthly['is_auto_lunas'])
                          <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 9.5px;">
                            <i class="bi bi-check2-all me-1"></i>Lunas Otomatis
                          </span>
                        @endif
                      </div>
                      @if ($item->approvalLogs->isNotEmpty())
                        <div class="text-muted mt-1" style="font-size: 10px;">
                          @foreach ($item->approvalLogs as $log)
                            <div>• T{{ $log->step_order }}: {{ ucfirst($log->action) }} ({{ $log->approver?->name }})</div>
                          @endforeach
                        </div>
                      @endif
                    </td>
                    <td class="text-center text-nowrap">
                      <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        <button type="button"
                          class="btn btn-outline-primary btn-sm btn-action-icon js-pinj-detail-btn"
                          data-detail='@json($detailPayload)'
                          title="Detail &amp; Milestone Pemotongan Bulanan">
                          <i class="bi bi-eye"></i>
                        </button>
                        @if ($item->dokumen_path)
                          <a href="{{ route('portal.pinjaman.dokumen', $item) }}" target="_blank" class="btn btn-outline-danger btn-sm btn-action-icon" title="Lihat Dokumen PDF">
                            <i class="bi bi-file-earmark-pdf"></i>
                          </a>
                        @endif
                        @if ($canAct)
                          <button type="button" class="btn btn-success btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#reviewPinj{{ $item->id }}" title="Proses Verifikasi / Persetujuan">
                            <i class="bi bi-check2-circle"></i>
                          </button>
                        @endif
                        @if ($canManagePayment && $item->status === \App\Models\PinjamanPegawai::STATUS_AKTIF && $item->sisa_pinjaman > 0)
                          <button type="button" class="btn btn-info btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#potongInsentifPinj{{ $item->id }}" title="Catat Potongan Insentif Panitia (≤50%)">
                            <i class="bi bi-coin"></i>
                          </button>
                        @endif
                        @if ($canManagePayment)
                          <form action="{{ route('pengajuan-pinjaman.destroy', array_merge(['pinjamanPegawai' => $item->id], request()->only(['status', 'sumber', 'tahap', 'q']))) }}" method="POST" class="d-inline m-0" data-confirm="Hapus data pinjaman {{ $item->pegawai?->nama }} ({{ $item->jenisPinjaman?->nama }}) beserta riwayat pembayarannya?" data-confirm-title="Konfirmasi Hapus Pinjaman" data-confirm-btn="Ya, Hapus" data-confirm-type="danger">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm text-white btn-action-icon" title="Hapus Data Pinjaman">
                              <i class="bi bi-trash3"></i>
                            </button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  {{-- Modal Detail & Milestone Pemotongan Bulanan --}}
  <div class="modal fade" id="detailPinjamanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header py-3">
          <div>
            <h5 class="modal-title fw-bold mb-0"><i class="bi bi-diagram-3 text-primary me-1"></i>Detail Pinjaman &amp; Milestone Pemotongan Bulanan</h5>
            <div class="small text-muted" id="detPinjSubtitle">-</div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            {{-- Sisi Kiri: Ringkasan & Milestone Persetujuan --}}
            <div class="col-lg-5">
              <div class="border rounded-3 p-3 bg-light mb-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <span class="fw-bold small text-uppercase text-muted">Ringkasan Pinjaman</span>
                  <span id="detPinjStatusBadge" class="badge bg-secondary">-</span>
                </div>
                <dl class="row mb-0 small">
                  <dt class="col-5 text-muted">Jenis Pinjaman</dt>
                  <dd class="col-7 fw-semibold mb-1" id="detPinjJenis">-</dd>
                  <dt class="col-5 text-muted">Sumber Potong</dt>
                  <dd class="col-7 mb-1" id="detPinjSumber">-</dd>
                  <dt class="col-5 text-muted">Komitmen Mulai</dt>
                  <dd class="col-7 fw-semibold mb-1" id="detPinjKomitmenMulai">-</dd>
                  <dt class="col-5 text-muted">Pokok / Tenor</dt>
                  <dd class="col-7 mb-1" id="detPinjPokokTenor">-</dd>
                  <dt class="col-5 text-muted">Cicilan / Bulan</dt>
                  <dd class="col-7 mb-1" id="detPinjCicilan">-</dd>
                  <dt class="col-5 text-muted">Total Terbayar</dt>
                  <dd class="col-7 fw-semibold text-success mb-1" id="detPinjTerbayar">-</dd>
                  <dt class="col-5 text-muted">Sisa Pokok</dt>
                  <dd class="col-7 fw-semibold text-danger mb-1" id="detPinjSisa">-</dd>
                  <dt class="col-5 text-muted">Denda Berjalan</dt>
                  <dd class="col-7 mb-1" id="detPinjDenda">-</dd>
                  <dt class="col-5 text-muted">Keterangan</dt>
                  <dd class="col-7 mb-0" id="detPinjKet">-</dd>
                </dl>
              </div>

              <div class="border rounded-3 p-3">
                <div class="fw-bold small text-uppercase text-muted mb-2">Milestone Persetujuan</div>
                <div id="detPinjApprovalTimeline"></div>
              </div>
            </div>

            {{-- Sisi Kanan: Milestone Pemotongan Bulanan & Status Pelunasan Otomatis --}}
            <div class="col-lg-7">
              <div class="border rounded-3 p-3 h-100">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                  <div>
                    <div class="fw-bold small text-uppercase text-muted">Milestone Pemotongan Bulanan</div>
                    <div class="small text-muted" id="detPinjProgressSummary">-</div>
                  </div>
                  <span id="detPinjAutoLunasPill" class="badge bg-success-subtle text-success border border-success-subtle d-none">
                    <i class="bi bi-check2-all me-1"></i>Pelunasan Otomatis Tercapai
                  </span>
                </div>
                <div class="progress mb-3" style="height: 8px;">
                  <div id="detPinjProgressBar" class="progress-bar bg-primary" style="width: 0%;"></div>
                </div>
                <div class="table-responsive">
                  <table class="table table-sm table-bordered align-middle mb-0" style="font-size: 11.5px;">
                    <thead class="table-light">
                      <tr>
                        <th class="text-center" style="width: 58px;">Bln</th>
                        <th>Periode</th>
                        <th class="text-end">Target</th>
                        <th class="text-end">Terpotong</th>
                        <th>Sumber &amp; Tgl</th>
                        <th class="text-center">Status</th>
                      </tr>
                    </thead>
                    <tbody id="detPinjMonthlyBody"></tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer py-2">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  {{-- Modals Aksi per Item --}}
  @foreach ($items as $item)
    @php($dendaBerjalan = $item->runningLateFee())
    @if (! empty($canApproveMap[$item->id]))
      <div class="modal fade js-pinj-tiny-modal" id="reviewPinj{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pengajuan-pinjaman.review', $item) }}" method="POST" class="js-pinj-tiny-form">
              @csrf
              <div class="modal-header py-2">
                <h6 class="modal-title fw-bold">Verifikasi Pinjaman — Tahap {{ $item->current_step }}/{{ $item->total_steps }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body small">
                <div class="mb-2"><strong>Pegawai:</strong> {{ $item->pegawai?->nama }} ({{ $item->pegawai?->displayUnitName() }})</div>
                <div class="mb-2"><strong>Pinjaman:</strong> {{ $item->jenisPinjaman?->nama }} — Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }} ({{ $item->tenor_bulan }} bln × Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }})</div>
                <div class="mb-2"><strong>Sumber Potong:</strong> <span class="badge bg-info-subtle text-info">{{ $item->sumberPotongLabel() }}</span> | <strong>Mulai:</strong> {{ $item->mulaiPotongPeriodeLabel() }}</div>
                <div class="mb-2"><strong>Keperluan:</strong> {{ $item->catatan ?: '-' }}</div>
                @if ($item->komitmen_pembayaran)
                  <div class="mb-2"><strong>Komitmen:</strong> {{ $item->komitmen_pembayaran }}</div>
                @endif
                <div class="mb-2">
                  <label class="form-label fw-semibold">Keputusan <span class="text-danger">*</span></label>
                  <select name="action" class="form-select form-select-sm" required>
                    <option value="disetujui">Setujui ({{ $item->current_step >= $item->total_steps ? 'Final — Aktifkan Pinjaman' : 'Teruskan ke WR II (Tahap 2/2)' }})</option>
                    <option value="ditolak">Tolak Pengajuan</option>
                  </select>
                </div>
                <div class="mb-0">
                  <label class="form-label fw-semibold">Catatan Validator <small class="text-muted">(opsional)</small></label>
                  <textarea id="reviewNotePinj{{ $item->id }}" name="catatan_validasi" rows="3" class="form-control form-control-sm js-tinymce-plain" placeholder="Catatan rekomendasi / alasan penolakan..."></textarea>
                </div>
              </div>
              <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Simpan Keputusan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif

    @if ($canManagePayment && $item->status === \App\Models\PinjamanPegawai::STATUS_AKTIF && $item->sisa_pinjaman > 0)
      {{-- Modal Catat Potongan Insentif Panitia --}}
      <div class="modal fade js-pinj-tiny-modal" id="potongInsentifPinj{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pinjaman-pegawai.potong-insentif', $item) }}" method="POST" class="js-pinj-tiny-form">
              @csrf
              <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-coin me-1 text-info"></i>Catat Potongan Insentif Panitia</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body small">
                <div class="mb-2"><strong>Pegawai:</strong> {{ $item->pegawai?->nama }} | <strong>Sisa Pokok:</strong> Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}@if($dendaBerjalan > 0) <span class="text-danger">(+ Denda Rp {{ number_format($dendaBerjalan, 0, ',', '.') }})</span>@endif</div>
                <div class="mb-2">
                  <label class="form-label fw-semibold">Sumber / Nama Kegiatan Insentif <span class="text-danger">*</span></label>
                  <input type="text" name="sumber_keterangan" class="form-control form-control-sm" placeholder="Contoh: Panitia Wisuda 2026 / Panitia PMB" required>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-md-5">
                    <label class="form-label fw-semibold">Tanggal Cair <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}" required>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold">Insentif Bruto (Rp) <span class="text-danger">*</span></label>
                    <input type="number" name="nominal_insentif_bruto" class="form-control form-control-sm" min="1000" step="10000" required>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label fw-semibold">Potong (%) <span class="text-danger">*</span></label>
                    <input type="number" name="persen_potongan" class="form-control form-control-sm" min="1" max="50" step="1" value="50" required>
                  </div>
                </div>
                <div class="form-text mb-2">Batas maksimal potongan dari insentif panitia adalah <strong>50%</strong>. Jika sisa pokok menjadi Rp 0, status pinjaman otomatis berubah menjadi <strong>Lunas</strong>.</div>
                <div class="mb-0">
                  <label class="form-label fw-semibold">Catatan <small class="text-muted">(opsional)</small></label>
                  <textarea id="insentifNotePinj{{ $item->id }}" name="catatan" rows="3" class="form-control form-control-sm js-tinymce-plain" placeholder="Nomor SK / keterangan tambahan..."></textarea>
                </div>
              </div>
              <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info text-white btn-sm"><i class="bi bi-save me-1"></i>Simpan Potongan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endforeach
@endsection

@push('style')
  <style>
    .pinj-filter-select {
      width: auto !important;
      padding-right: 2.25rem !important;
      white-space: nowrap;
    }

    .pinj-datatable-wrap,
    .pinj-datatable-wrap .dt-container,
    #pengajuan-pinjaman-table,
    #pengajuan-pinjaman-table th,
    #pengajuan-pinjaman-table td {
      font-size: 11.5px !important;
    }

    #pengajuan-pinjaman-table thead th {
      background-color: #0b4a81;
      color: #ffffff;
      vertical-align: middle;
      white-space: nowrap;
    }

    @media (max-width: 767.98px) {
      .pinj-filter-select,
      .pinj-filter-select ~ a.btn {
        width: 100% !important;
        min-width: 100% !important;
      }
    }
  </style>
@endpush

@push('scripts')
  <script>
    (function () {
      const rp = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID');
      const esc = (s) => String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

      // 1. DataTables
      if (window.jQuery && window.jQuery.fn?.DataTable) {
        window.jQuery('#pengajuan-pinjaman-table').DataTable({
          pageLength: 10,
          lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
          ordering: true,
          columnDefs: [
            { orderable: false, targets: [0, 7] },
            { searchable: false, targets: [0, 7] },
          ],
          language: {
            search: 'Cari Pinjaman:',
            lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ data',
            infoEmpty: 'Menampilkan 0 sampai 0 dari 0 data',
            infoFiltered: '(disaring dari _MAX_ total data)',
            zeroRecords: 'Tidak ada data pinjaman yang cocok',
            emptyTable: 'Belum ada pengajuan pinjaman pegawai',
            paginate: {
              first: 'Pertama',
              last: 'Terakhir',
              next: 'Berikutnya',
              previous: 'Sebelumnya',
            },
          },
        });
      }

      // 2. Modal Detail & Milestone Pemotongan Bulanan
      const detailModalEl = document.getElementById('detailPinjamanModal');
      document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-pinj-detail-btn');
        if (!btn || !detailModalEl) return;

        let d = {};
        try {
          d = JSON.parse(btn.getAttribute('data-detail') || '{}');
        } catch (_) {
          return;
        }

        document.getElementById('detPinjSubtitle').textContent = `${d.pegawai} (${d.nip}) — ${d.unit}`;
        const statusBadge = document.getElementById('detPinjStatusBadge');
        statusBadge.className = 'badge ' + (d.status_class || 'bg-secondary');
        statusBadge.textContent = d.status_label || '-';

        document.getElementById('detPinjJenis').textContent = d.jenis || '-';
        document.getElementById('detPinjSumber').textContent = d.sumber || '-';
        document.getElementById('detPinjKomitmenMulai').textContent = d.komitmen_mulai || '-';
        document.getElementById('detPinjPokokTenor').textContent = `${rp(d.pokok)} (${d.tenor} bulan)`;
        document.getElementById('detPinjCicilan').textContent = rp(d.cicilan);
        document.getElementById('detPinjTerbayar').textContent = rp(d.terbayar);
        document.getElementById('detPinjSisa').textContent = rp(d.sisa);
        document.getElementById('detPinjDenda').textContent = d.denda > 0 ? rp(d.denda) : 'Rp 0';
        document.getElementById('detPinjKet').textContent = d.komitmen_ket || '-';

        // Approval Milestones
        const approvalWrap = document.getElementById('detPinjApprovalTimeline');
        if (typeof window.renderApprovalMilestones === 'function' && Array.isArray(d.approval_milestones)) {
          approvalWrap.innerHTML = window.renderApprovalMilestones(d.approval_milestones);
        } else {
          approvalWrap.innerHTML = '<div class="text-muted small">Belum ada riwayat persetujuan.</div>';
        }

        // Monthly Deduction Milestones
        const monthly = d.monthly || { paid_count: 0, total_months: d.tenor || 1, progress_percent: 0, is_auto_lunas: false, items: [] };
        document.getElementById('detPinjProgressSummary').textContent =
          `Progres pelunasan: ${monthly.paid_count} dari ${monthly.total_months} bulan (${monthly.progress_percent}%)` +
          (d.lunas_at ? ` • Lunas pada ${d.lunas_at}` : '');
        const bar = document.getElementById('detPinjProgressBar');
        bar.style.width = `${monthly.progress_percent}%`;
        bar.className = 'progress-bar ' + (monthly.is_auto_lunas ? 'bg-success' : 'bg-primary');
        document.getElementById('detPinjAutoLunasPill').classList.toggle('d-none', !monthly.is_auto_lunas);

        const body = document.getElementById('detPinjMonthlyBody');
        const rowsHtml = (monthly.items || []).map((m) => {
          const badgeCls = m.state === 'done'
            ? 'bg-success-subtle text-success'
            : m.state === 'late'
              ? 'bg-danger-subtle text-danger'
              : m.state === 'current'
                ? 'bg-warning-subtle text-warning-emphasis'
                : 'bg-light text-muted border';
          const icon = m.state === 'done' ? '<i class="bi bi-check-circle-fill me-1"></i>' : '';
          const paidText = m.paid_pokok > 0
            ? rp(m.paid_pokok) + (m.paid_denda > 0 ? `<div class="text-danger" style="font-size:10px;">+ Denda ${rp(m.paid_denda)}</div>` : '')
            : '<span class="text-muted">-</span>';
          const srcText = m.sumber
            ? `<div>${esc(m.sumber)}</div><div class="text-muted" style="font-size:10px;">${esc(m.tanggal_bayar)}</div>`
            : '<span class="text-muted">-</span>';

          return `
            <tr>
              <td class="text-center fw-semibold">${m.bulan_ke}</td>
              <td class="fw-medium text-nowrap">${esc(m.periode_label)}</td>
              <td class="text-end text-nowrap">${rp(m.target_nominal)}</td>
              <td class="text-end text-nowrap">${paidText}</td>
              <td>${srcText}</td>
              <td class="text-center text-nowrap"><span class="badge ${badgeCls}">${icon}${esc(m.status_text)}</span></td>
            </tr>
          `;
        }).join('');
        body.innerHTML = rowsHtml || '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada jadwal pemotongan.</td></tr>';

        window.bootstrap.Modal.getOrCreateInstance(detailModalEl).show();
      });

      // 3. TinyMCE untuk semua textarea modal + hilangkan tag HTML saat submit
      function initTinyOnModal(modalEl) {
        if (typeof window.tinymce === 'undefined') return;
        modalEl.querySelectorAll('textarea.js-tinymce-plain').forEach((ta) => {
          if (!ta.id) return;
          if (window.tinymce.get(ta.id)) return;
          window.tinymce.init({
            selector: '#' + ta.id,
            license_key: 'gpl',
            height: 120,
            menubar: false,
            statusbar: false,
            branding: false,
            plugins: 'lists',
            toolbar: 'undo redo | bold italic underline | bullist numlist | removeformat',
            content_style: 'body { font-family: inherit; font-size: 13px; margin: 8px; }',
          });
        });
      }

      document.querySelectorAll('.js-pinj-tiny-modal').forEach((modalEl) => {
        modalEl.addEventListener('shown.bs.modal', function () {
          initTinyOnModal(modalEl);
        });
      });

      document.querySelectorAll('form.js-pinj-tiny-form').forEach((form) => {
        form.addEventListener('submit', function () {
          if (typeof window.tinymce === 'undefined') return;
          form.querySelectorAll('textarea.js-tinymce-plain').forEach((ta) => {
            const ed = ta.id ? window.tinymce.get(ta.id) : null;
            if (ed) {
              ta.value = ed.getContent({ format: 'text' }).trim();
            }
          });
        });
      });
    })();
  </script>
@endpush
