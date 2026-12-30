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

      @if (! $pegawai)
        <div class="alert alert-warning py-2 small">
          <i class="bi bi-exclamation-triangle-fill me-1"></i>
          Akun Anda belum tertaut ke Data Pegawai. Hubungi Admin SDM agar dapat mengajukan pinjaman.
        </div>
      @endif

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
            <table class="table table-striped table-hover table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Jenis &amp; Sumber Potong</th>
                  <th>Komitmen Mulai</th>
                  <th class="text-end">Pokok</th>
                  <th class="text-end">Cicilan / Bln</th>
                  <th class="text-end">Sisa &amp; Denda</th>
                  <th class="text-center">Lampiran</th>
                  <th>Status &amp; Alur Validasi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  @php
                    $dendaBerjalan = $item->runningLateFee();
                    $lateMonths = $item->lateMonthsCount();
                  @endphp
                  <tr>
                    <td>
                      <div class="fw-semibold">{{ $item->jenisPinjaman?->nama ?: '-' }}</div>
                      <span class="badge bg-info-subtle text-info" style="font-size: 10px;">{{ $item->sumberPotongLabel() }}</span>
                      @if ($item->catatan)
                        <div class="text-muted mt-1" style="font-size: 10.5px;">{{ str($item->catatan)->limit(55) }}</div>
                      @endif
                    </td>
                    <td class="text-nowrap">
                      <div class="fw-medium">{{ $item->mulaiPotongPeriodeLabel() }}</div>
                      <div class="text-muted" style="font-size: 10px;">Ajukan: {{ $item->tanggal_pinjam?->format('d/m/Y') ?: '-' }}</div>
                      @if ($item->komitmen_pembayaran)
                        <div class="text-muted" style="font-size: 10px;" title="{{ $item->komitmen_pembayaran }}">{{ str($item->komitmen_pembayaran)->limit(38) }}</div>
                      @endif
                    </td>
                    <td class="text-end text-nowrap">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end text-nowrap">
                      Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }}
                      <div class="text-muted" style="font-size: 10px;">{{ $item->tenor_bulan }} bulan</div>
                    </td>
                    <td class="text-end text-nowrap">
                      <div class="fw-semibold text-danger">Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</div>
                      @if ($dendaBerjalan > 0)
                        <span class="badge bg-danger-subtle text-danger" style="font-size: 10px;">
                          Denda ({{ $lateMonths }} bln): Rp {{ number_format($dendaBerjalan, 0, ',', '.') }}
                        </span>
                      @elseif ($item->status === \App\Models\PinjamanPegawai::STATUS_AKTIF)
                        <div class="text-success" style="font-size: 10px;">Denda: Rp 0 (Lancar)</div>
                      @endif
                      @if ($item->pembayarans && $item->pembayarans->isNotEmpty())
                        <div class="mt-1">
                          <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 10.5px;" data-bs-toggle="modal" data-bs-target="#riwayatBayarPortal{{ $item->id }}">
                            <i class="bi bi-clock-history"></i> {{ $item->pembayarans->count() }} riwayat bayar
                          </button>
                        </div>
                      @endif
                    </td>
                    <td class="text-center">
                      @if ($item->dokumen_path)
                        <a href="{{ route('portal.pinjaman.dokumen', $item) }}" target="_blank" class="btn btn-outline-danger btn-sm btn-action-icon" title="Lihat Dokumen PDF">
                          <i class="bi bi-file-earmark-pdf"></i>
                        </a>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td>
                      <span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span>
                      @if ($item->approvalLogs->isNotEmpty())
                        <div class="mt-1 text-muted" style="font-size: 10.5px;">
                          @foreach ($item->approvalLogs as $log)
                            <div>• T{{ $log->step_order }}: {{ ucfirst($log->action) }} ({{ $log->approver?->name ?: 'Validator' }})</div>
                          @endforeach
                        </div>
                      @endif
                      @if ($item->catatan_validasi)
                        <div class="text-muted fst-italic mt-1" style="font-size: 10.5px;">"{{ $item->catatan_validasi }}"</div>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="7" class="text-center text-muted py-4">Belum ada pengajuan atau catatan pinjaman aktif.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  {{-- Modal Riwayat Pembayaran per Pinjaman --}}
  @foreach ($items as $item)
    @if ($item->pembayarans && $item->pembayarans->isNotEmpty())
      <div class="modal fade" id="riwayatBayarPortal{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
          <div class="modal-content">
            <div class="modal-header py-2">
              <h6 class="modal-title fw-bold"><i class="bi bi-clock-history me-1"></i>Riwayat Pembayaran — {{ $item->jenisPinjaman?->nama }}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
              <div class="table-responsive">
                <table class="table table-sm table-striped mb-0" style="font-size: 11.5px;">
                  <thead class="table-light">
                    <tr>
                      <th>Tanggal</th>
                      <th>Sumber</th>
                      <th class="text-end">Pokok</th>
                      <th class="text-end">Denda</th>
                      <th class="text-end">Total</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($item->pembayarans as $pay)
                      <tr>
                        <td class="text-nowrap">{{ $pay->tanggal_bayar?->format('d/m/Y') ?: '-' }} <small class="text-muted">({{ $pay->periode_kode ?: '-' }})</small></td>
                        <td>
                          <div class="fw-semibold">{{ $pay->sumberLabel() }}</div>
                          @if ($pay->sumber_keterangan)
                            <div class="text-muted" style="font-size: 10.5px;">{{ $pay->sumber_keterangan }}</div>
                          @endif
                        </td>
                        <td class="text-end">Rp {{ number_format($pay->nominal_pokok, 0, ',', '.') }}</td>
                        <td class="text-end text-danger">Rp {{ number_format($pay->nominal_denda, 0, ',', '.') }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($pay->total_bayar, 0, ',', '.') }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    @endif
  @endforeach

  @if ($pegawai && $jenisPinjamans->isNotEmpty())
    <div class="modal fade" id="ajukanPinjamanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form action="{{ route('portal.pinjaman.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header py-2">
              <h6 class="modal-title fw-bold"><i class="bi bi-cash-coin me-1 text-primary"></i>Ajukan Pinjaman Pegawai</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="alert alert-info py-2 small mb-3">
                <i class="bi bi-info-circle-fill me-1"></i>
                Alur validasi <strong>2 Tahap</strong>: <strong>Tahap 1 Keuangan (BAUK)</strong> → <strong>Tahap 2 Wakil Rektor II</strong>.
                Potongan gaji maks. <strong>40%</strong>, potongan insentif panitia maks. <strong>50%</strong>, dan denda keterlambatan <strong>Rp 100.000/bulan</strong> jika melewati &gt;1 bulan dari komitmen tanpa pembayaran.
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold">Jenis Pinjaman <span class="text-danger">*</span></label>
                  <select name="jenis_pinjaman_id" id="pinjJenisSelect" class="form-select form-select-sm" required>
                    @foreach ($jenisPinjamans as $j)
                      <option value="{{ $j->id }}" data-max-tenor="{{ (int) ($j->maks_tenor_bulan ?? 60) }}">
                        {{ $j->nama }} (Maks {{ $j->maks_tenor_bulan }} bln — Denda Rp {{ number_format((int) ($j->denda_per_bulan ?? 100000), 0, ',', '.') }}/bln)
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold">Komitmen Mulai Potong <span class="text-danger">*</span></label>
                  <input type="month" name="mulai_potong_periode" class="form-control form-control-sm" value="{{ old('mulai_potong_periode', now('Asia/Jakarta')->addMonth()->format('Y-m')) }}" required>
                </div>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Nominal Pinjaman (Rp) <span class="text-danger">*</span></label>
                <input type="number" name="pokok_pinjaman" id="pinjPokokInput" class="form-control form-control-sm" min="100000" step="50000" value="{{ old('pokok_pinjaman', 2000000) }}" required>
              </div>

              {{-- Multi-Checkbox Sumber Pemotongan --}}
              <div class="border rounded p-2 mb-2 bg-light-subtle">
                <label class="form-label small fw-semibold mb-1">Sumber Pemotongan Pembayaran <span class="text-danger">*</span> <span class="text-muted fw-normal">(dapat pilih satu atau keduanya)</span></label>
                <div class="d-flex flex-wrap gap-3">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="potong_gaji" id="chkPotongGaji" value="1" {{ old('potong_gaji', '1') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="chkPotongGaji">
                      <strong>Potong dari Gaji Bulanan</strong> <span class="text-muted">(Maks. 40% dari Gaji)</span>
                    </label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="potong_insentif" id="chkPotongInsentif" value="1" {{ old('potong_insentif') ? 'checked' : '' }}>
                    <label class="form-check-label small" for="chkPotongInsentif">
                      <strong>Potong dari Insentif Panitia</strong> <span class="text-muted">(Maks. 50% dari Insentif)</span>
                    </label>
                  </div>
                </div>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Keperluan / Alasan Pinjaman <span class="text-danger">*</span></label>
                <textarea id="portalPinjCatatan" name="catatan" rows="2" class="form-control form-control-sm js-portal-pinj-tiny" placeholder="Contoh: Biaya pendidikan anak / keperluan keluarga mendesak...">{{ old('catatan') }}</textarea>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Keterangan Komitmen Pembayaran <span class="text-danger">*</span></label>
                <textarea id="portalPinjKomitmen" name="komitmen_pembayaran" rows="2" class="form-control form-control-sm js-portal-pinj-tiny" placeholder="Contoh: Saya berkomitmen mulai pemotongan sesuai periode di atas dan bersedia dikenakan denda Rp 100.000/bulan jika melewati komitmen lebih dari 1 bulan.">{{ old('komitmen_pembayaran') }}</textarea>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Dokumen Pendukung (PDF) <small class="text-muted fw-normal">(opsional, maks. 10 MB)</small></label>
                <input type="file" name="dokumen" id="pinjDokumenInput" class="form-control form-control-sm" accept="application/pdf">
              </div>

              <div id="pinjPdfPreviewWrap" class="d-none border rounded p-2 bg-light">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <small class="fw-semibold text-danger"><i class="bi bi-file-earmark-pdf me-1"></i>Preview Dokumen PDF</small>
                  <button type="button" class="btn btn-sm btn-link text-danger p-0" id="pinjPdfClearBtn">Hapus</button>
                </div>
                <iframe id="pinjPdfPreviewFrame" style="width:100%; height:240px; border:0; border-radius:4px;"></iframe>
              </div>
            </div>
            <div class="modal-footer py-2">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" id="pinjSubmitBtn" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>Kirim Pengajuan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const chkGaji = document.getElementById('chkPotongGaji');
  const chkInsentif = document.getElementById('chkPotongInsentif');
  const submitBtn = document.getElementById('pinjSubmitBtn');

  function updateSubmitState() {
    const anyChecked = (chkGaji && chkGaji.checked) || (chkInsentif && chkInsentif.checked);
    if (submitBtn) {
      submitBtn.disabled = !anyChecked;
    }
  }

  [chkGaji, chkInsentif].forEach(el => {
    if (!el) return;
    el.addEventListener('change', updateSubmitState);
  });
  updateSubmitState();

  const fileInput = document.getElementById('pinjDokumenInput');
  const wrap = document.getElementById('pinjPdfPreviewWrap');
  const frame = document.getElementById('pinjPdfPreviewFrame');
  const clearBtn = document.getElementById('pinjPdfClearBtn');
  let objUrl = null;

  fileInput?.addEventListener('change', function () {
    if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
    const f = this.files?.[0];
    if (f && f.type === 'application/pdf') {
      objUrl = URL.createObjectURL(f);
      frame.src = objUrl;
      wrap.classList.remove('d-none');
    } else {
      wrap.classList.add('d-none');
      frame.src = '';
    }
  });
  clearBtn?.addEventListener('click', function () {
    if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
    fileInput.value = '';
    frame.src = '';
    wrap.classList.add('d-none');
  });

  const ajukanModal = document.getElementById('ajukanPinjamanModal');
  ajukanModal?.addEventListener('shown.bs.modal', function () {
    if (typeof window.tinymce === 'undefined') return;
    ajukanModal.querySelectorAll('textarea.js-portal-pinj-tiny').forEach((ta) => {
      if (!ta.id || window.tinymce.get(ta.id)) return;
      window.tinymce.init({
        selector: '#' + ta.id,
        license_key: 'gpl',
        height: 115,
        menubar: false,
        statusbar: false,
        branding: false,
        plugins: 'lists',
        toolbar: 'undo redo | bold italic underline | bullist numlist | removeformat',
        content_style: 'body { font-family: inherit; font-size: 13px; margin: 8px; }',
      });
    });
  });

  ajukanModal?.querySelector('form')?.addEventListener('submit', function () {
    if (typeof window.tinymce === 'undefined') return;
    this.querySelectorAll('textarea.js-portal-pinj-tiny').forEach((ta) => {
      const ed = ta.id ? window.tinymce.get(ta.id) : null;
      if (ed) {
        ta.value = ed.getContent({ format: 'text' }).trim();
      }
    });
  });

  @if ($errors->any())
    const modalEl = document.getElementById('ajukanPinjamanModal');
    if (modalEl && window.bootstrap) {
      new bootstrap.Modal(modalEl).show();
    }
  @endif
});
</script>
@endpush
