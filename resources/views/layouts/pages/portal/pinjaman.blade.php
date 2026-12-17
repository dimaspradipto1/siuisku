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
                      <div class="fw-medium">{{ $item->mulai_potong_periode ?: '-' }}</div>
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
                      <option value="{{ $j->id }}" data-bunga="{{ (float) ($j->bunga_persen ?? 0) }}" data-max-tenor="{{ (int) ($j->maks_tenor_bulan ?? 60) }}">
                        {{ $j->nama }} (Maks {{ $j->maks_tenor_bulan }} bln{{ $j->bunga_persen > 0 ? ', Bunga '.$j->bunga_persen.'%' : '' }})
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold">Komitmen Mulai Potong <span class="text-danger">*</span></label>
                  <input type="month" name="mulai_potong_periode" class="form-control form-control-sm" value="{{ old('mulai_potong_periode', now('Asia/Jakarta')->addMonth()->format('Y-m')) }}" required>
                </div>
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Nominal Pinjaman (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="pokok_pinjaman" id="pinjPokokInput" class="form-control form-control-sm" min="100000" step="50000" value="{{ old('pokok_pinjaman', 2000000) }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tenor (Bulan) <span class="text-danger">*</span></label>
                  <input type="number" name="tenor_bulan" id="pinjTenorInput" class="form-control form-control-sm" min="1" max="120" value="{{ old('tenor_bulan', 6) }}" required>
                </div>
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

              {{-- Simulasi Cicilan & Rasio 40% Gaji --}}
              <div class="p-2 rounded border bg-light mb-2" style="font-size: 11.5px;">
                <div class="d-flex justify-content-between">
                  <span>Estimasi Cicilan / Bulan:</span>
                  <strong class="text-primary" id="pinjSimulasiCicilan">Rp 0</strong>
                </div>
                @if ($latestThp > 0)
                  <div class="d-flex justify-content-between text-muted">
                    <span>Batas 40% Gaji (THP Rp {{ number_format($latestThp, 0, ',', '.') }}):</span>
                    <strong id="pinjSimulasiRasio">0%</strong>
                  </div>
                  <div id="pinjWarningRasio" class="text-danger fw-semibold mt-1 d-none">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Total cicilan potong gaji melebihi 40% dari gaji! Perkecil nominal atau perpanjang tenor.
                  </div>
                @else
                  <div class="text-muted" style="font-size: 10.5px;">
                    <i class="bi bi-info-circle me-1"></i>Estimasi gaji bulanan belum tercatat; kelayakan batas 40% akan diverifikasi Keuangan pada Tahap 1.
                  </div>
                @endif

                <div id="pinjSimulasiInsentifWrap" class="mt-2 pt-2 border-top d-none">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold text-success"><i class="bi bi-award me-1"></i>Simulasi Potongan Insentif Panitia (Maks. 50%)</span>
                    @if (($latestInsentif ?? 0) > 0)
                      <span class="badge bg-info-subtle text-info">Terakhir: Rp {{ number_format($latestInsentif, 0, ',', '.') }}</span>
                    @endif
                  </div>
                  <div class="input-group input-group-sm mb-1">
                    <span class="input-group-text">Estimasi Insentif (Rp)</span>
                    <input type="number" id="pinjSimulasiInsentifInput" class="form-control" min="0" step="50000" value="{{ ($latestInsentif ?? 0) > 0 ? $latestInsentif : 1000000 }}" placeholder="Masukkan perkiraan insentif">
                  </div>
                  <div class="d-flex justify-content-between text-muted">
                    <span>Maks. Potongan 50% dari Insentif:</span>
                    <strong class="text-warning" id="pinjSimulasiInsentifPotong">Rp 0</strong>
                  </div>
                  <div class="d-flex justify-content-between text-muted">
                    <span>Estimasi Insentif Bersih Diterima:</span>
                    <strong class="text-success" id="pinjSimulasiInsentifBersih">Rp 0</strong>
                  </div>
                  <div class="d-flex justify-content-between text-muted">
                    <span>Minimal Insentif untuk 1× Cicilan Penuh:</span>
                    <strong class="text-dark" id="pinjSimulasiInsentifMin">Rp 0</strong>
                  </div>
                </div>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Keperluan / Alasan Pinjaman <span class="text-danger">*</span></label>
                <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Contoh: Biaya pendidikan anak / keperluan keluarga mendesak..." required>{{ old('catatan') }}</textarea>
              </div>

              <div class="mb-2">
                <label class="form-label small fw-semibold">Keterangan Komitmen Pembayaran <span class="text-danger">*</span></label>
                <textarea name="komitmen_pembayaran" rows="2" class="form-control form-control-sm" placeholder="Contoh: Saya berkomitmen mulai pemotongan sesuai periode di atas dan bersedia dikenakan denda Rp 100.000/bulan jika melewati komitmen lebih dari 1 bulan." required>{{ old('komitmen_pembayaran') }}</textarea>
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
  const jenisEl = document.getElementById('pinjJenisSelect');
  const pokokEl = document.getElementById('pinjPokokInput');
  const tenorEl = document.getElementById('pinjTenorInput');
  const chkGaji = document.getElementById('chkPotongGaji');
  const chkInsentif = document.getElementById('chkPotongInsentif');
  const cicilanOut = document.getElementById('pinjSimulasiCicilan');
  const rasioOut = document.getElementById('pinjSimulasiRasio');
  const warningEl = document.getElementById('pinjWarningRasio');
  const submitBtn = document.getElementById('pinjSubmitBtn');
  const latestThp = {{ (int) $latestThp }};
  const existingCicilan = {{ (int) $existingCicilan }};
  const insentifWrap = document.getElementById('pinjSimulasiInsentifWrap');
  const insentifInput = document.getElementById('pinjSimulasiInsentifInput');
  const insentifPotongOut = document.getElementById('pinjSimulasiInsentifPotong');
  const insentifBersihOut = document.getElementById('pinjSimulasiInsentifBersih');
  const insentifMinOut = document.getElementById('pinjSimulasiInsentifMin');

  function updateSimulasi() {
    if (!pokokEl || !tenorEl || !cicilanOut) return;
    const pokok = Math.max(0, parseInt(pokokEl.value || '0', 10));
    const tenor = Math.max(1, parseInt(tenorEl.value || '1', 10));
    const opt = jenisEl?.options[jenisEl.selectedIndex];
    const bunga = opt ? parseFloat(opt.dataset.bunga || '0') : 0;
    const total = Math.round(pokok * (1 + bunga / 100));
    const cicilan = Math.ceil(total / tenor);
    cicilanOut.textContent = 'Rp ' + cicilan.toLocaleString('id-ID');

    const isPotongGaji = chkGaji ? chkGaji.checked : true;
    const isPotongInsentif = chkInsentif ? chkInsentif.checked : false;
    const anyChecked = isPotongGaji || isPotongInsentif;

    let overCap = false;
    if (latestThp > 0 && rasioOut) {
      if (isPotongGaji) {
        const pct = (((existingCicilan + cicilan) / latestThp) * 100);
        rasioOut.textContent = pct.toFixed(1) + '% / 40%';
        overCap = pct > 40;
        rasioOut.classList.toggle('text-danger', overCap);
        rasioOut.classList.toggle('text-success', !overCap);
        if (warningEl) warningEl.classList.toggle('d-none', !overCap);
      } else {
        rasioOut.textContent = '0% (Via Insentif Panitia ≤ 50%)';
        rasioOut.classList.remove('text-danger');
        rasioOut.classList.add('text-success');
        if (warningEl) warningEl.classList.add('d-none');
      }
    }

    if (insentifWrap) {
      insentifWrap.classList.toggle('d-none', !isPotongInsentif);
      if (isPotongInsentif) {
        const estInsentif = Math.max(0, parseInt(insentifInput?.value || '0', 10));
        const maxPotong50 = Math.round(estInsentif * 0.5);
        const potongAktual = Math.min(maxPotong50, total);
        const bersih = Math.max(0, estInsentif - potongAktual);
        if (insentifPotongOut) insentifPotongOut.textContent = 'Rp ' + potongAktual.toLocaleString('id-ID');
        if (insentifBersihOut) insentifBersihOut.textContent = 'Rp ' + bersih.toLocaleString('id-ID');
        if (insentifMinOut) insentifMinOut.textContent = 'Rp ' + (cicilan * 2).toLocaleString('id-ID');
      }
    }

    if (submitBtn) {
      submitBtn.disabled = !anyChecked || overCap;
    }
  }

  [jenisEl, pokokEl, tenorEl, chkGaji, chkInsentif, insentifInput].forEach(el => {
    if (!el) return;
    el.addEventListener('input', updateSimulasi);
    el.addEventListener('change', updateSimulasi);
  });
  updateSimulasi();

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

  @if ($errors->any())
    const modalEl = document.getElementById('ajukanPinjamanModal');
    if (modalEl && window.bootstrap) {
      new bootstrap.Modal(modalEl).show();
    }
  @endif
});
</script>
@endpush
