@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Pinjaman Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll Saya</span>
            <span class="breadcrumb-item active">Pinjaman Saya</span>
          </nav>
        </div>
        @if ($pegawai && $jenisPinjamans->isNotEmpty())
          <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#ajukanPinjamanModal">
            <i class="fa-solid fa-plus me-1"></i>Ajukan Pinjaman
          </button>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
          <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
      @endif

      <div class="card border-top border-primary">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Jenis Pinjaman</th>
                  <th>Tgl. Ajukan</th>
                  <th class="text-end">Pokok</th>
                  <th class="text-end">Cicilan / Bln</th>
                  <th class="text-end">Sisa</th>
                  <th>Dokumen</th>
                  <th>Status &amp; Alur</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td>
                      <div class="fw-semibold">{{ $item->jenisPinjaman?->nama ?: '-' }}</div>
                      @if ($item->catatan)
                        <div class="text-muted" style="font-size: 11px;">{{ str($item->catatan)->limit(60) }}</div>
                      @endif
                    </td>
                    <td>{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                    <td class="text-end">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end">
                      Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }}
                      <div class="text-muted" style="font-size: 10px;">{{ $item->tenor_bulan }} bulan</div>
                    </td>
                    <td class="text-end fw-bold text-danger">Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</td>
                    <td>
                      @if ($item->dokumen_path)
                        <a href="{{ route('portal.pinjaman.dokumen', $item) }}" target="_blank" class="btn btn-outline-danger btn-sm btn-action-icon" title="Lihat PDF">
                          <i class="bi bi-file-earmark-pdf"></i>
                        </a>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>
                      <span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
                      @if ($item->approvalLogs->isNotEmpty())
                        <div class="text-muted mt-1" style="font-size: 10px;">
                          @foreach ($item->approvalLogs as $log)
                            <div>• Tahap {{ $log->step_order }}: {{ ucfirst($log->action) }} ({{ $log->approver?->name }})</div>
                          @endforeach
                        </div>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan atau catatan pinjaman aktif.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($pegawai && $jenisPinjamans->isNotEmpty())
    <div class="modal fade" id="ajukanPinjamanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form action="{{ route('portal.pinjaman.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title fw-bold">Ajukan Pinjaman Pegawai</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="alert alert-info py-2 px-3 small mb-3">
                <i class="bi bi-diagram-3 me-1"></i>
                <strong>Alur Persetujuan (3 Tahap):</strong>
                Tahap 1 Verifikasi Atasan Unit → Tahap 2 Verifikasi Keuangan (BAUK) → Tahap 3 Persetujuan &amp; Report Wakil Rektor II.
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold">Jenis Pinjaman <span class="text-danger">*</span></label>
                  <select name="jenis_pinjaman_id" id="pinjJenisSelect" class="form-select form-select-sm" required>
                    @foreach ($jenisPinjamans as $jp)
                      <option value="{{ $jp->id }}" data-max-tenor="{{ $jp->maks_tenor_bulan ?? 60 }}" data-bunga="{{ $jp->bunga_persen ?? 0 }}">
                        {{ $jp->nama }} (Maks. {{ $jp->maks_tenor_bulan ?? '-' }} bln{{ ($jp->bunga_persen ?? 0) > 0 ? ', Bunga '.$jp->bunga_persen.'%' : ', 0% Bunga' }})
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold">Mulai Potong Gaji (YYYY-MM)</label>
                  <input type="month" name="mulai_potong_periode" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->addMonth()->format('Y-m') }}">
                </div>
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold">Nominal Pinjaman (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="pokok_pinjaman" id="pinjPokokInput" class="form-control form-control-sm" min="100000" step="50000" value="{{ old('pokok_pinjaman', 2000000) }}" required>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold">Tenor (Bulan) <span class="text-danger">*</span></label>
                  <input type="number" name="tenor_bulan" id="pinjTenorInput" class="form-control form-control-sm" min="1" max="120" value="{{ old('tenor_bulan', 12) }}" required>
                </div>
              </div>

              {{-- Live Simulation & THP Ratio Card --}}
              <div class="border rounded p-2 px-3 bg-light mb-2 small">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                  <div>
                    <span class="text-muted">Estimasi Cicilan / Bulan:</span>
                    <strong class="text-primary fs-6 ms-1" id="pinjSimCicilan">Rp 0</strong>
                  </div>
                  @if ($latestThp > 0)
                    <div>
                      <span class="text-muted">Total Rasio Cicilan vs THP:</span>
                      <span class="badge bg-success-subtle text-success ms-1" id="pinjSimRatio">0%</span>
                    </div>
                  @endif
                </div>
                <div id="pinjRatioWarning" class="text-danger mt-1 d-none" style="font-size: 11px;">
                  <i class="bi bi-exclamation-triangle-fill me-1"></i>Perhatian: Total cicilan melebihi 35% dari THP terakhir Anda (Rp {{ number_format($latestThp, 0, ',', '.') }}). Keuangan &amp; WR II akan meninjau kelayakan.
                </div>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Keperluan / Alasan Pinjaman <span class="text-danger">*</span></label>
                <textarea name="catatan" class="form-control form-control-sm" rows="3" placeholder="Jelaskan keperluan pengajuan pinjaman..." required>{{ old('catatan') }}</textarea>
              </div>

              <div class="mb-0">
                <label class="form-label small fw-semibold">Dokumen Pendukung (PDF) <small class="text-muted fw-normal">(opsional, maks. 20 MB)</small></label>
                <input type="file" name="dokumen" accept=".pdf,application/pdf" class="form-control form-control-sm">
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>Kirim Pengajuan Pinjaman</button>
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
      const jenisEl = document.getElementById('pinjJenisSelect');
      const pokokEl = document.getElementById('pinjPokokInput');
      const tenorEl = document.getElementById('pinjTenorInput');
      const simCicilanEl = document.getElementById('pinjSimCicilan');
      const simRatioEl = document.getElementById('pinjSimRatio');
      const warnEl = document.getElementById('pinjRatioWarning');
      const latestThp = @json((int) $latestThp);
      const existingCicilan = @json((int) $existingCicilan);

      function updateSim() {
        if (!pokokEl || !tenorEl || !simCicilanEl) return;
        const opt = jenisEl ? jenisEl.options[jenisEl.selectedIndex] : null;
        const bunga = opt ? parseFloat(opt.dataset.bunga || '0') : 0;
        const maxTenor = opt ? parseInt(opt.dataset.maxTenor || '120', 10) : 120;
        if (tenorEl && maxTenor > 0) tenorEl.max = String(maxTenor);

        const pokok = Math.max(0, parseInt(pokokEl.value || '0', 10));
        const tenor = Math.max(1, parseInt(tenorEl.value || '1', 10));
        const total = Math.round(pokok * (1 + (bunga / 100)));
        const cicilan = Math.ceil(total / tenor);
        simCicilanEl.textContent = 'Rp ' + cicilan.toLocaleString('id-ID');

        if (latestThp > 0 && simRatioEl) {
          const ratio = ((existingCicilan + cicilan) / latestThp) * 100;
          simRatioEl.textContent = ratio.toFixed(1) + '%';
          if (ratio > 35) {
            simRatioEl.className = 'badge bg-danger-subtle text-danger ms-1';
            warnEl?.classList.remove('d-none');
          } else {
            simRatioEl.className = 'badge bg-success-subtle text-success ms-1';
            warnEl?.classList.add('d-none');
          }
        }
      }

      jenisEl?.addEventListener('change', updateSim);
      pokokEl?.addEventListener('input', updateSim);
      tenorEl?.addEventListener('input', updateSim);
      updateSim();
    })();
  </script>
@endpush
