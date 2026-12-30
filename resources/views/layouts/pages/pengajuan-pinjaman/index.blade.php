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
          <span class="small text-muted">Validasi &amp; ACC Pengajuan Baru (Keuangan → WR II) serta Rekap Report Excel</span>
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

      {{-- KPI Summary Cards (2-Stage Workflow: Keuangan -> WR II) --}}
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
              <div class="small text-muted">Pinjaman Lunas</div>
              <div class="fs-4 fw-bold text-success">{{ $summary['lunas_count'] }}</div>
              <div class="text-muted" style="font-size: 11px;">Selesai / telah dilunasi</div>
            </div>
          </a>
        </div>
      </div>

      <div class="card border-top border-primary">
        <div class="card-body">
          <form method="GET" action="{{ route('pengajuan-pinjaman.index') }}" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
              <select name="status" class="form-select form-select-sm" style="width: 155px;" onchange="this.form.submit()">
                <option value="">- Semua Status -</option>
                @foreach (\App\Models\PinjamanPegawai::STATUSES as $k => $lbl)
                  <option value="{{ $k }}" {{ $status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                @endforeach
              </select>
              <select name="sumber" class="form-select form-select-sm" style="width: 195px;" onchange="this.form.submit()">
                <option value="">- Semua Sumber Potong -</option>
                @foreach (\App\Models\PinjamanPegawai::SUMBER_FILTERS as $sk => $slbl)
                  <option value="{{ $sk }}" {{ $sumber === $sk ? 'selected' : '' }}>{{ $slbl }}</option>
                @endforeach
              </select>
              <select name="tahap" class="form-select form-select-sm" style="width: 165px;" onchange="this.form.submit()">
                <option value="">- Semua Tahap -</option>
                <option value="1" {{ $tahap === 1 ? 'selected' : '' }}>Tahap 1 (Keuangan)</option>
                <option value="2" {{ $tahap === 2 ? 'selected' : '' }}>Tahap 2 (WR II)</option>
              </select>
              <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari NUP / Nama Pegawai..." style="width: 200px;">
              <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
              @if ($status !== '' || $sumber !== '' || $tahap > 0 || $search !== '')
                <a href="{{ route('pengajuan-pinjaman.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
              @endif
            </div>
            <div class="small text-muted">Menampilkan {{ $items->total() }} data pinjaman</div>
          </form>

          <div class="table-responsive">
            <table class="table table-striped table-hover table-sm align-middle" style="font-size: 11.5px;">
              <thead class="table-light">
                <tr>
                  <th>Pegawai &amp; Unit</th>
                  <th>Jenis, Sumber &amp; Komitmen</th>
                  <th class="text-end">Pokok</th>
                  <th class="text-end">Cicilan / Bln</th>
                  <th class="text-end">Sisa &amp; Denda</th>
                  <th>Status &amp; Alur</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  @php
                    $canAct = (bool) ($canApproveMap[$item->id] ?? false);
                    $dendaBerjalan = $item->runningLateFee();
                    $lateMonths = $item->lateMonthsCount();
                  @endphp
                  <tr>
                    <td>
                      <div class="fw-semibold">{{ $item->pegawai?->nama ?: '-' }}</div>
                      <div class="text-muted" style="font-size: 10px;">{{ $item->pegawai?->nip ?: '-' }} • {{ $item->pegawai?->displayUnitName() ?: '-' }}</div>
                    </td>
                    <td>
                      <div class="fw-semibold">{{ $item->jenisPinjaman?->nama ?: '-' }}</div>
                      <span class="badge bg-info-subtle text-info" style="font-size: 9.5px;">{{ $item->sumberPotongLabel() }}</span>
                      <div class="text-muted mt-1" style="font-size: 10px;">Komitmen: <strong>{{ $item->mulaiPotongPeriodeLabel() }}</strong> — {{ str($item->komitmen_pembayaran ?: $item->catatan ?: '-')->limit(50) }}</div>
                    </td>
                    <td class="text-end text-nowrap">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end text-nowrap">
                      Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }}
                      <div class="text-muted" style="font-size: 10px;">{{ $item->tenor_bulan }} bln</div>
                    </td>
                    <td class="text-end text-nowrap">
                      <div class="fw-semibold text-danger">Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</div>
                      @if ($dendaBerjalan > 0)
                        <span class="badge bg-danger-subtle text-danger" style="font-size: 9.5px;">
                          Denda ({{ $lateMonths }} bln): Rp {{ number_format($dendaBerjalan, 0, ',', '.') }}
                        </span>
                      @endif
                    </td>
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
                        @if ($canManagePayment && $item->status === \App\Models\PinjamanPegawai::STATUS_AKTIF && $item->sisa_pinjaman > 0)
                          <button type="button" class="btn btn-info btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#potongInsentifPinj{{ $item->id }}" title="Catat Potongan Insentif Panitia (≤50%)">
                            <i class="bi bi-coin"></i>
                          </button>
                          <button type="button" class="btn btn-primary btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#lunasPinj{{ $item->id }}" title="Checklist Pelunasan (Tandai Lunas)">
                            <i class="bi bi-check-all"></i>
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

  {{-- Modals --}}
  @foreach ($items as $item)
    @php($dendaBerjalan = $item->runningLateFee())
    @if (! empty($canApproveMap[$item->id]))
      <div class="modal fade" id="reviewPinj{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pengajuan-pinjaman.review', $item) }}" method="POST">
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
                  <textarea name="catatan_validasi" rows="2" class="form-control form-control-sm" placeholder="Catatan rekomendasi / alasan penolakan..."></textarea>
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
      <div class="modal fade" id="potongInsentifPinj{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pinjaman-pegawai.potong-insentif', $item) }}" method="POST">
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
                <div class="form-text mb-2">Batas maksimal potongan dari insentif panitia adalah <strong>50%</strong> (otomatis dibatasi tidak melebihi total tagihan).</div>
                <div class="mb-0">
                  <label class="form-label fw-semibold">Catatan <small class="text-muted">(opsional)</small></label>
                  <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Nomor SK / keterangan tambahan...">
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

      {{-- Modal Checklist Pelunasan --}}
      <div class="modal fade" id="lunasPinj{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pinjaman-pegawai.lunas', $item) }}" method="POST">
              @csrf
              <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-check-all me-1 text-primary"></i>Checklist Pelunasan Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body small">
                <div class="mb-2"><strong>Pegawai:</strong> {{ $item->pegawai?->nama }}</div>
                <div class="p-2 rounded bg-light border mb-2">
                  <div class="d-flex justify-content-between"><span>Sisa Pokok Pinjaman:</span><strong>Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</strong></div>
                  <div class="d-flex justify-content-between text-danger"><span>Denda Keterlambatan Berjalan:</span><strong>Rp {{ number_format($dendaBerjalan, 0, ',', '.') }}</strong></div>
                  <hr class="my-1">
                  <div class="d-flex justify-content-between"><span>Total Pelunasan:</span><strong class="text-primary">Rp {{ number_format($item->sisa_pinjaman + $dendaBerjalan, 0, ',', '.') }}</strong></div>
                </div>
                <div class="mb-2">
                  <label class="form-label fw-semibold">Tanggal Pelunasan</label>
                  <input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}">
                </div>
                @if ($dendaBerjalan > 0)
                  <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="bebaskan_denda" value="1" id="bebaskanDenda{{ $item->id }}">
                    <label class="form-check-label" for="bebaskanDenda{{ $item->id }}">Bebaskan denda keterlambatan (kebijakan WR II / Keuangan)</label>
                  </div>
                @endif
                <div class="mb-0">
                  <label class="form-label fw-semibold">Catatan Pelunasan <small class="text-muted">(opsional)</small></label>
                  <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Contoh: Pelunasan tunai / transfer langsung ke kas yayasan">
                </div>
              </div>
              <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check2-all me-1"></i>Konfirmasi &amp; Tandai Lunas</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endforeach
@endsection
