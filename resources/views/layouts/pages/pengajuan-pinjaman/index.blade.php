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
        </div>
        <div class="d-flex gap-2">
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
          {{ session('error') }}
          <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
      @endif

      {{-- 4 KPI Report Cards (Tahap 1 Atasan, Tahap 2 Keuangan, Tahap 3 WR II, Pinjaman Aktif) --}}
      <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'diajukan', 'tahap' => 1]) }}" class="text-decoration-none">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="small text-muted">Tahap 1: Verifikasi Atasan</div>
              <div class="fs-3 fw-bold text-primary mt-1">{{ $summary['tahap_1'] }}</div>
              <div class="small text-muted">Menunggu atasan unit</div>
            </div>
          </a>
        </div>
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'diajukan', 'tahap' => 2]) }}" class="text-decoration-none">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="small text-muted">Tahap 2: Verifikasi Keuangan</div>
              <div class="fs-3 fw-bold text-info mt-1">{{ $summary['tahap_2'] }}</div>
              <div class="small text-muted">Cek kelayakan &amp; kas BAUK</div>
            </div>
          </a>
        </div>
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'diajukan', 'tahap' => 3]) }}" class="text-decoration-none">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="small text-muted">Tahap 3: Report &amp; Persetujuan WR II</div>
              <div class="fs-3 fw-bold text-warning mt-1">{{ $summary['tahap_3'] }}</div>
              <div class="small text-muted">Siap otorisasi Wakil Rektor II</div>
            </div>
          </a>
        </div>
        <div class="col-6 col-xl-3">
          <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'aktif']) }}" class="text-decoration-none">
            <div class="card card-body py-3 h-100 uis-kpi-card">
              <div class="small text-muted">Pinjaman Aktif ({{ $summary['aktif_count'] }})</div>
              <div class="fs-5 fw-bold text-success mt-1">Rp {{ number_format($summary['aktif_sisa'], 0, ',', '.') }}</div>
              <div class="small text-muted">Total sisa berjalan (potong gaji)</div>
            </div>
          </a>
        </div>
      </div>

      <div class="card border-top border-primary">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <form method="GET" action="{{ route('pengajuan-pinjaman.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="status" class="form-select form-select-sm" style="width: 165px;" onchange="this.form.submit()">
              <option value="">-- Semua Status --</option>
              @foreach (\App\Models\PinjamanPegawai::STATUSES as $k => $lbl)
                <option value="{{ $k }}" @selected($status === $k)>{{ $lbl }}</option>
              @endforeach
            </select>
            <select name="tahap" class="form-select form-select-sm" style="width: 185px;" onchange="this.form.submit()">
              <option value="">-- Semua Tahap --</option>
              <option value="1" @selected($tahap === 1)>Tahap 1 (Atasan Unit)</option>
              <option value="2" @selected($tahap === 2)>Tahap 2 (Keuangan)</option>
              <option value="3" @selected($tahap === 3)>Tahap 3 (WR II)</option>
            </select>
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari NUP / Nama Pegawai..." style="width: 220px;">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
            @if ($status !== '' || $tahap > 0 || $search !== '')
              <a href="{{ route('pengajuan-pinjaman.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
          </form>
          <span class="small text-muted">Menampilkan {{ $items->total() }} data pinjaman</span>
        </div>

        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover table-sm align-middle" style="font-size: 11.5px;">
              <thead class="table-light">
                <tr>
                  <th>Pegawai &amp; Unit</th>
                  <th>Jenis &amp; Keperluan</th>
                  <th class="text-end">Pokok</th>
                  <th class="text-end">Cicilan / Bln</th>
                  <th class="text-end">Sisa</th>
                  <th>Status &amp; Alur</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  @php($canAct = (bool) ($canApproveMap[$item->id] ?? false))
                  <tr>
                    <td>
                      <div class="fw-semibold">{{ $item->pegawai?->nama ?: '-' }}</div>
                      <div class="text-muted" style="font-size: 10px;">{{ $item->pegawai?->nip ?: '-' }} • {{ $item->pegawai?->displayUnitName() ?: '-' }}</div>
                    </td>
                    <td>
                      <div class="fw-semibold">{{ $item->jenisPinjaman?->nama ?: '-' }}</div>
                      <div class="text-muted" style="font-size: 10.5px;">{{ str($item->catatan ?: '-')->limit(55) }}</div>
                    </td>
                    <td class="text-end text-nowrap">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end text-nowrap">
                      Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }}
                      <div class="text-muted" style="font-size: 10px;">{{ $item->tenor_bulan }} bln ({{ $item->mulai_potong_periode ?: '-' }})</div>
                    </td>
                    <td class="text-end fw-semibold text-danger text-nowrap">Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</td>
                    <td>
                      <span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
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
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan pinjaman pegawai.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="mt-2">{{ $items->links() }}</div>
        </div>
      </div>
    </div>
  </main>

  @foreach ($items as $item)
    @if ($canApproveMap[$item->id] ?? false)
      <div class="modal fade" id="reviewPinj{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pengajuan-pinjaman.review', $item) }}" method="POST">
              @csrf
              <input type="hidden" name="status" value="{{ $status }}">
              <input type="hidden" name="tahap" value="{{ $tahap }}">
              <input type="hidden" name="q" value="{{ $search }}">
              <div class="modal-header">
                <h5 class="modal-title fw-bold">Verifikasi Pinjaman — Tahap {{ $item->current_step }}/{{ $item->total_steps }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body small">
                <dl class="row mb-2">
                  <dt class="col-4">Pegawai</dt><dd class="col-8 fw-semibold">{{ $item->pegawai?->nama }}</dd>
                  <dt class="col-4">Unit Kerja</dt><dd class="col-8">{{ $item->pegawai?->unitKerja?->nama ?: '-' }}</dd>
                  <dt class="col-4">Jenis</dt><dd class="col-8">{{ $item->jenisPinjaman?->nama }}</dd>
                  <dt class="col-4">Nominal</dt><dd class="col-8 fw-bold text-primary">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }} ({{ $item->tenor_bulan }}x @ Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }})</dd>
                  <dt class="col-4">Keperluan</dt><dd class="col-8">{{ $item->catatan ?: '-' }}</dd>
                </dl>
                <div class="mb-2">
                  <label class="form-label fw-semibold">Keputusan <span class="text-danger">*</span></label>
                  <select name="action" class="form-select form-select-sm" required>
                    <option value="disetujui">
                      {{ $item->current_step >= $item->total_steps ? 'Setujui Final (Aktifkan & Potong Slip Gaji)' : 'Setujui & Teruskan ke Tahap '.($item->current_step + 1) }}
                    </option>
                    <option value="ditolak">Tolak Pengajuan</option>
                  </select>
                </div>
                <div class="mb-0">
                  <label class="form-label fw-semibold">Catatan Verifikasi</label>
                  <textarea name="catatan_validasi" class="form-control form-control-sm" rows="2" placeholder="Opsional: catatan atasan / kelayakan keuangan / disposisi WR II..."></textarea>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check2-circle me-1"></i>Simpan Keputusan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endforeach
@endsection
