@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">{{ $canReview ? 'Validasi Pengajuan Cuti' : 'Pengajuan Cuti' }}</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Cuti</span>
            <span class="breadcrumb-item active">Permohonan Cuti</span>
          </nav>
          <span class="small text-muted">Daftar Pengajuan Cuti</span>
        </div>
        @if ($canSubmit)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#pengajuanCutiCreateModal">
              <i class="fa-solid fa-plus me-1"></i>{{ $canReview ? 'Tambah Baru' : 'Ajukan Cuti' }}
            </button>
          </div>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Permintaan belum dapat diproses:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if (! $canReview && $pegawai === null)
        <div class="alert alert-warning" role="alert">
          Akun ini belum terhubung dengan data pegawai. Pengajuan cuti belum dapat dibuat.
        </div>
      @endif

      @if ($canCreate && ($canReview || $pegawai !== null) && ($periodeCutis->isEmpty() || $jenisCutis->isEmpty()))
        <div class="alert alert-warning" role="alert">
          Buat Periode Cuti dan Jenis Cuti terlebih dahulu sebelum menerima pengajuan.
        </div>
      @endif

      @if ($canCreate && $canReview && $pegawaiOptions->isEmpty())
        <div class="alert alert-warning" role="alert">
          Data pegawai belum tersedia untuk membuat permohonan cuti.
        </div>
      @endif

      <div class="card border-top border-success mb-3">
        <div class="card-body">
          <form action="{{ route('pengajuan-cuti.index') }}" method="GET" class="row align-items-end g-3">
            <div class="col-12 col-md-6">
              <label for="filterPengajuanCutiUnit" class="form-label fw-semibold text-primary">Unit Kerja</label>
              <select id="filterPengajuanCutiUnit" name="unit_kerja_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjas as $unitKerja)
                  <option value="{{ $unitKerja->id }}" @selected((string) $selectedUnitId === (string) $unitKerja->id)>
                    {{ $unitKerja->kode }} - {{ $unitKerja->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterPengajuanCutiPeriode" class="form-label fw-semibold text-primary">Periode Cuti</label>
              <select id="filterPengajuanCutiPeriode" name="periode_cuti_id" class="form-select form-select-sm">
                <option value="">-- Semua Periode --</option>
                @foreach ($periodeCutis as $periodeCuti)
                  <option
                    value="{{ $periodeCuti->id }}"
                    data-start="{{ $periodeCuti->tanggal_mulai->toDateString() }}"
                    data-end="{{ $periodeCuti->tanggal_selesai->toDateString() }}"
                    @selected((string) $selectedPeriodId === (string) $periodeCuti->id)
                  >
                    {{ $periodeCuti->kode }} - {{ $periodeCuti->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterPengajuanCutiStatus" class="form-label fw-semibold text-primary">Status</label>
              <select id="filterPengajuanCutiStatus" name="status" class="form-select form-select-sm">
                <option value="">-- Semua Status --</option>
                @foreach (\App\Models\PengajuanCuti::STATUSES as $status => $label)
                  <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-3">
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i>Tampilkan
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
          <h5 class="card-title mb-0">Daftar Pengajuan Cuti</h5>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" id="btnRefreshPengajuanCuti" class="btn btn-primary btn-sm" title="Muat ulang daftar">
              <i class="fa-solid fa-rotate"></i>
            </button>
            @if ($canReview)
              <button type="button" class="btn btn-success btn-sm btn-review-pengajuan" data-action="disetujui">
                <i class="fa-solid fa-check me-1"></i>Setujui
              </button>
              <button type="button" class="btn btn-danger btn-sm btn-review-pengajuan" data-action="ditolak">
                <i class="fa-solid fa-xmark me-1"></i>Tolak
              </button>
              <button type="button" class="btn btn-warning btn-sm text-white btn-review-pengajuan" data-action="dibatalkan">
                <i class="fa-solid fa-ban me-1"></i>Batalkan
              </button>
            @endif
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive pengajuan-cuti-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>

      @if ($canReview)
        <form id="bulkReviewPengajuanCutiForm" action="{{ route('pengajuan-cuti.review') }}" method="POST" class="d-none">
          @csrf
          <input type="hidden" name="action" id="bulkReviewPengajuanCutiAction">
          <input type="hidden" name="unit_kerja_id" value="{{ $selectedUnitId }}">
          <input type="hidden" name="periode_cuti_id" value="{{ $selectedPeriodId }}">
          <input type="hidden" name="status_filter" value="{{ $selectedStatus }}">
          <div id="bulkReviewPengajuanCutiIds"></div>
        </form>

        <div class="modal fade" id="approveSignatureCutiModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
              <form id="approveSignatureCutiForm" action="{{ route('pengajuan-cuti.review') }}" method="POST">
                @csrf
                <input type="hidden" name="action" value="disetujui">
                <input type="hidden" name="unit_kerja_id" value="{{ $selectedUnitId }}">
                <input type="hidden" name="periode_cuti_id" value="{{ $selectedPeriodId }}">
                <input type="hidden" name="status_filter" value="{{ $selectedStatus }}">
                <div id="approveSignatureCutiIds"></div>
                <div class="modal-header py-3">
                  <div>
                    <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #15803d;">Persetujuan &amp; Tanda Tangan Digital</div>
                    <h5 class="modal-title mb-0 fw-bold">Setujui Pengajuan Cuti (<span id="approveSigCutiCount">0</span> data)</h5>
                  </div>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-3">
                    <x-signature-pad
                      id="approverCutiSig"
                      name="signature_data"
                      label="Tanda Tangan / Paraf Digital Anda (Atasan / HRD Mengetahui / WR II)"
                      :required="true"
                      :saved-signature="Auth::user()?->digital_signature"
                      :height="135"
                    />
                  </div>
                  <div class="mb-0">
                    <label class="form-label small fw-semibold">Catatan Persetujuan <small class="text-muted fw-normal">(opsional)</small></label>
                    <input type="text" name="catatan_validasi" class="form-control form-control-sm" maxlength="500" placeholder="Catatan singkat untuk pemohon / arsip...">
                  </div>
                </div>
                <div class="modal-footer py-2">
                  <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                  <button type="submit" class="btn btn-success btn-sm px-3">
                    <i class="bi bi-check2-circle me-1"></i>Setujui &amp; Bubuhkan TTD
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>

  @if ($canSubmit)
    <div class="modal fade" id="pengajuanCutiCreateModal" tabindex="-1" aria-labelledby="pengajuanCutiCreateTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form action="{{ route('pengajuan-cuti.store') }}" method="POST">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title" id="pengajuanCutiCreateTitle">Form Pengajuan Cuti</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                @if ($canReview)
                  <div class="col-12">
                    <label for="pengajuanCutiPegawai" class="form-label">Pegawai</label>
                    <select
                      id="pengajuanCutiPegawai"
                      name="pegawai_id"
                      class="form-select select2"
                      data-placeholder="-- Pilih Pegawai --"
                      required
                    >
                      <option value="">-- Pilih Pegawai --</option>
                      @foreach ($pegawaiOptions as $pegawaiOption)
                        <option value="{{ $pegawaiOption->id }}" @selected((string) old('pegawai_id') === (string) $pegawaiOption->id)>
                          {{ $pegawaiOption->nip }} - {{ $pegawaiOption->nama }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                @endif
                <div class="col-12 col-md-6">
                  <label for="pengajuanCutiPeriode" class="form-label">Periode Cuti</label>
                  <select id="pengajuanCutiPeriode" name="periode_cuti_id" class="form-select" required>
                    <option value="">-- Pilih Periode Cuti --</option>
                    @foreach ($periodeCutis as $periodeCuti)
                      <option
                        value="{{ $periodeCuti->id }}"
                        data-start="{{ $periodeCuti->tanggal_mulai->toDateString() }}"
                        data-end="{{ $periodeCuti->tanggal_selesai->toDateString() }}"
                        @selected((string) old('periode_cuti_id', $selectedPeriodId) === (string) $periodeCuti->id)
                      >
                        {{ $periodeCuti->kode }} - {{ $periodeCuti->nama }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6">
                  <label for="pengajuanCutiJenis" class="form-label">Jenis Cuti</label>
                  <select id="pengajuanCutiJenis" name="jenis_cuti_id" class="form-select" required>
                    <option value="">-- Pilih Jenis Cuti --</option>
                    @foreach ($jenisCutis as $jenisCuti)
                      <option value="{{ $jenisCuti->id }}" @selected((string) old('jenis_cuti_id') === (string) $jenisCuti->id)>
                        {{ $jenisCuti->nama }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-md-6">
                  <label for="pengajuanCutiTanggalMulai" class="form-label">Tanggal Mulai</label>
                  <input id="pengajuanCutiTanggalMulai" type="date" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai') }}" required>
                </div>
                <div class="col-12 col-md-6">
                  <label for="pengajuanCutiTanggalSelesai" class="form-label">Tanggal Selesai</label>
                  <input id="pengajuanCutiTanggalSelesai" type="date" name="tanggal_selesai" class="form-control" value="{{ old('tanggal_selesai') }}" required>
                </div>
                <div class="col-12">
                  <label for="pengajuanCutiKeperluan" class="form-label">Keperluan</label>
                  <textarea id="pengajuanCutiKeperluan" name="keperluan" class="form-control" rows="3" maxlength="2000" required>{{ old('keperluan') }}</textarea>
                </div>
              </div>
              <div class="form-text mt-2">
                Lama cuti dihitung otomatis berdasarkan hari kerja (Senin–Jumat), dengan mengecualikan hari libur yang terdaftar.
                Pengajuan yang menunggu validasi tetap memesan jatah.
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm text-white">
                <i class="fa-solid fa-paper-plane me-1"></i>Kirim Pengajuan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <div class="modal fade" id="pengajuanCutiDetailModal" tabindex="-1" aria-labelledby="pengajuanCutiDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #1e3a8a;">Detail &amp; Milestone Pengajuan Cuti</div>
            <h5 class="modal-title mb-0" id="pengajuanCutiDetailTitle">Rincian Pengajuan Cuti</h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12 col-lg-6">
              <div class="border rounded-3 p-3 h-100" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                <h6 class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.04em;">Informasi Pengajuan</h6>
                <dl class="row mb-0 small">
                  <dt class="col-sm-4 text-muted">NUP</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="nip">-</dd>
                  <dt class="col-sm-4 text-muted">Nama Pegawai</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="nama">-</dd>
                  <dt class="col-sm-4 text-muted">Unit Kerja</dt>
                  <dd class="col-sm-8" data-detail="unit">-</dd>
                  <dt class="col-sm-4 text-muted">Jenis Cuti</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="jenis">-</dd>
                  <dt class="col-sm-4 text-muted">Periode Cuti</dt>
                  <dd class="col-sm-8" data-detail="periode">-</dd>
                  <dt class="col-sm-4 text-muted">Rentang Tanggal</dt>
                  <dd class="col-sm-8"><span data-detail="mulai">-</span> s.d. <span data-detail="selesai">-</span></dd>
                  <dt class="col-sm-4 text-muted">Lama Cuti</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="lama">-</dd>
                  <dt class="col-sm-4 text-muted">Status</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="status">-</dd>
                  <dt class="col-sm-4 text-muted">Keperluan</dt>
                  <dd class="col-sm-8 text-break mb-0" data-detail="keperluan">-</dd>
                </dl>

                <div id="cutiDetailDokumenWrap" class="border rounded bg-white p-2 mt-3 d-none">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>Dokumen Pendukung (PDF)</strong>
                    <a id="cutiDetailDokumenLink" href="#" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11px;">
                      <i class="bi bi-box-arrow-up-right me-1"></i>Tab Baru
                    </a>
                  </div>
                  <iframe id="cutiDetailDokumenFrame" title="Preview Dokumen Cuti" class="w-100 border rounded bg-white" style="height: 240px;"></iframe>
                </div>
              </div>
            </div>

            <div class="col-12 col-lg-6">
              <div class="border rounded-3 p-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <h6 class="small fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">
                  <i class="bi bi-signpost-split me-1 text-primary"></i>Milestone Persetujuan
                </h6>
                <div id="cutiDetailApprovalLogs"></div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('style')
  <style>
    .pengajuan-cuti-table-wrap,
    .pengajuan-cuti-table-wrap .dt-container,
    #pengajuan-cuti-table,
    #pengajuan-cuti-table th,
    #pengajuan-cuti-table td {
      font-size: 11px !important;
    }

    #pengajuan-cuti-table th,
    #pengajuan-cuti-table td {
      padding: 0.45rem 0.55rem;
      white-space: nowrap;
    }

    #pengajuan-cuti-table thead th {
      background-color: #0b4a81;
      color: #fff;
      vertical-align: middle;
    }

    #pengajuan-cuti-table td:nth-child(5) {
      max-width: 260px;
      overflow: hidden;
      text-overflow: ellipsis;
    }
  </style>
@endpush

@push('scripts')
  @if (app()->environment('production'))
    {!! str_replace('http:', 'https:', $dataTable->scripts()) !!}
  @else
    {!! $dataTable->scripts() !!}
  @endif
  <script>
    document.getElementById('btnRefreshPengajuanCuti')?.addEventListener('click', function () {
      window.LaravelDataTables?.['pengajuan-cuti-table']?.ajax.reload(null, false);
    });

    const syncSelectAllPengajuanCuti = function () {
      const rows = Array.from(document.querySelectorAll('#pengajuan-cuti-table tbody .pengajuan-cuti-select:not(:disabled)'));
      const checkedCount = rows.filter(cb => cb.checked).length;
      document.querySelectorAll('#selectAllPengajuanCuti').forEach(master => {
        master.checked = rows.length > 0 && checkedCount === rows.length;
        master.indeterminate = checkedCount > 0 && checkedCount < rows.length;
      });
    };

    document.addEventListener('change', function (event) {
      const target = event.target;
      if (!(target instanceof HTMLInputElement)) return;

      if (target.id === 'selectAllPengajuanCuti') {
        const isChecked = target.checked;
        document.querySelectorAll('#pengajuan-cuti-table tbody .pengajuan-cuti-select:not(:disabled)').forEach(cb => {
          cb.checked = isChecked;
        });
        document.querySelectorAll('#selectAllPengajuanCuti').forEach(master => {
          master.checked = isChecked;
          master.indeterminate = false;
        });
      } else if (target.classList.contains('pengajuan-cuti-select')) {
        syncSelectAllPengajuanCuti();
      }
    });

    if (window.jQuery) {
      jQuery('#pengajuan-cuti-table').on('draw.dt', syncSelectAllPengajuanCuti);
    }

    document.querySelectorAll('.btn-review-pengajuan').forEach(function (button) {
      button.addEventListener('click', function () {
        const selected = document.querySelectorAll('#pengajuan-cuti-table tbody .pengajuan-cuti-select:checked');
        if (selected.length === 0) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'info', title: 'Belum Ada Pilihan', text: 'Pilih minimal satu pengajuan cuti terlebih dahulu.' });
          } else {
            alert('Pilih minimal satu pengajuan cuti terlebih dahulu.');
          }
          return;
        }

        const actionLabels = {
          disetujui: 'menyetujui',
          ditolak: 'menolak',
          dibatalkan: 'membatalkan',
        };
        const submitReview = function () {
          const container = document.getElementById('bulkReviewPengajuanCutiIds');
          container.replaceChildren();
          selected.forEach(function (checkbox) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_ids[]';
            input.value = checkbox.value;
            container.appendChild(input);
          });

          document.getElementById('bulkReviewPengajuanCutiAction').value = button.dataset.action;
          document.getElementById('bulkReviewPengajuanCutiForm').submit();
        };

        if (button.dataset.action === 'disetujui') {
          const modalEl = document.getElementById('approveSignatureCutiModal');
          const idsWrap = document.getElementById('approveSignatureCutiIds');
          const countEl = document.getElementById('approveSigCutiCount');
          if (modalEl && idsWrap) {
            idsWrap.replaceChildren();
            selected.forEach(function (checkbox) {
              const input = document.createElement('input');
              input.type = 'hidden';
              input.name = 'selected_ids[]';
              input.value = checkbox.value;
              idsWrap.appendChild(input);
            });
            if (countEl) countEl.textContent = String(selected.length);
            if (typeof window.initSignaturePads === 'function') window.initSignaturePads(modalEl);
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            return;
          }
        }

        const msg = `Yakin ingin ${actionLabels[button.dataset.action]} ${selected.length} pengajuan cuti terpilih?`;
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: button.dataset.action === 'disetujui' ? 'question' : 'warning',
            title: 'Konfirmasi Proses',
            text: msg,
            showCancelButton: true,
            confirmButtonText: 'Ya, Lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: button.dataset.action === 'disetujui' ? '#198754' : '#dc3545',
            reverseButtons: true,
          }).then(res => { if (res.isConfirmed) submitReview(); });
        } else if (confirm(msg)) {
          submitReview();
        }
      });
    });

    document.getElementById('approveSignatureCutiForm')?.addEventListener('submit', function (e) {
      const sigRoot = this.querySelector('[data-sigpad-root="approverCutiSig"]');
      if (sigRoot && typeof sigRoot._sigpadValidate === 'function' && !sigRoot._sigpadValidate()) {
        e.preventDefault();
      }
    });

    document.getElementById('pengajuanCutiDetailModal')?.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      if (!(button instanceof HTMLElement)) {
        return;
      }

      this.querySelectorAll('[data-detail]').forEach(function (field) {
        const key = field.getAttribute('data-detail');
        field.textContent = button.getAttribute('data-' + key) || '-';
      });

      const docUrl = button.getAttribute('data-dokumen-url') || '';
      const docWrap = document.getElementById('cutiDetailDokumenWrap');
      const docFrame = document.getElementById('cutiDetailDokumenFrame');
      const docLink = document.getElementById('cutiDetailDokumenLink');
      if (docUrl && docWrap && docFrame && docLink) {
        docFrame.src = docUrl;
        docLink.href = docUrl;
        docWrap.classList.remove('d-none');
      } else if (docWrap && docFrame) {
        docFrame.src = 'about:blank';
        docWrap.classList.add('d-none');
      }

      const logsWrap = document.getElementById('cutiDetailApprovalLogs');
      if (logsWrap && typeof window.renderApprovalMilestones === 'function') {
        window.renderApprovalMilestones(logsWrap, button.getAttribute('data-milestones') || '[]');
      }
    });

    document.getElementById('pengajuanCutiDetailModal')?.addEventListener('hidden.bs.modal', function () {
      const docFrame = document.getElementById('cutiDetailDokumenFrame');
      if (docFrame) docFrame.src = 'about:blank';
    });

    document.getElementById('pengajuanCutiPeriode')?.addEventListener('change', function () {
      const selectedOption = this.options[this.selectedIndex];
      document.getElementById('pengajuanCutiTanggalMulai').min = selectedOption.dataset.start || '';
      document.getElementById('pengajuanCutiTanggalMulai').max = selectedOption.dataset.end || '';
      document.getElementById('pengajuanCutiTanggalSelesai').min = selectedOption.dataset.start || '';
      document.getElementById('pengajuanCutiTanggalSelesai').max = selectedOption.dataset.end || '';
    });

    document.getElementById('pengajuanCutiPeriode')?.dispatchEvent(new Event('change'));

    @if ($errors->hasAny(['pegawai_id', 'periode_cuti_id', 'jenis_cuti_id', 'tanggal_mulai', 'tanggal_selesai', 'keperluan']))
      document.getElementById('pengajuanCutiCreateModal')?.addEventListener('shown.bs.modal', function () {
        document.getElementById('pengajuanCutiKeperluan')?.focus();
      });
      window.addEventListener('load', function () {
        const modal = document.getElementById('pengajuanCutiCreateModal');
        if (modal) {
          bootstrap.Modal.getOrCreateInstance(modal).show();
        }
      });
    @endif
  </script>
@endpush
