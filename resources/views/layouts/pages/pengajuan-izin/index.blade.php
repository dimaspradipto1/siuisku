@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Pengajuan Izin</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Cuti</span>
            <span class="breadcrumb-item active">Permohonan Izin</span>
          </nav>
          <span class="small text-muted">Daftar Pengajuan Izin</span>
        </div>
        @if ($canSubmit)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#pengajuanIzinCreateModal">
              <i class="fa-solid fa-plus me-1"></i>{{ $canReview ? 'Tambah Baru' : 'Ajukan Izin' }}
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

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Permohonan belum dapat diproses:</strong>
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
          Akun ini belum terhubung dengan data pegawai. Permohonan izin belum dapat dibuat.
        </div>
      @endif

      @if ($canCreate && ($canReview || $pegawai !== null) && $jenisIzins->isEmpty())
        <div class="alert alert-warning" role="alert">
          Tambahkan Jenis Izin terlebih dahulu sebelum menerima permohonan.
        </div>
      @endif

      @if ($canCreate && $canReview && $pegawaiOptions->isEmpty())
        <div class="alert alert-warning" role="alert">
          Data pegawai belum tersedia untuk membuat permohonan izin.
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
          <h5 class="card-title mb-0">Daftar Pengajuan Izin</h5>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" id="btnRefreshPengajuanIzin" class="btn btn-primary btn-sm" title="Muat ulang daftar">
              <i class="fa-solid fa-rotate"></i>
            </button>
            @if ($canReview)
              <button type="button" class="btn btn-success btn-sm btn-proses-pengajuan-izin" data-action="disetujui">
                <i class="fa-solid fa-check me-1"></i>Setujui
              </button>
              <button type="button" class="btn btn-danger btn-sm btn-proses-pengajuan-izin" data-action="ditolak">
                <i class="fa-solid fa-xmark me-1"></i>Tolak
              </button>
              <button type="button" class="btn btn-warning btn-sm text-white btn-proses-pengajuan-izin" data-action="dibatalkan">
                <i class="fa-solid fa-ban me-1"></i>Batalkan
              </button>
            @elseif ($canCancelOwn)
              <button type="button" class="btn btn-warning btn-sm text-white btn-proses-pengajuan-izin" data-action="cancel-own">
                <i class="fa-solid fa-ban me-1"></i>Batalkan
              </button>
            @endif
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive pengajuan-izin-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>

      @if ($canReview || $canCancelOwn)
        <form
          id="bulkPengajuanIzinForm"
          data-review-url="{{ route('pengajuan-izin.review') }}"
          data-cancel-url="{{ route('pengajuan-izin.cancel') }}"
          method="POST"
          class="d-none"
        >
          @csrf
          <input type="hidden" name="action" id="bulkPengajuanIzinAction">
          <input type="hidden" name="unit_kerja_id" value="{{ $selectedUnitId }}">
          <input type="hidden" name="jenis_izin_id" value="{{ $selectedJenisId }}">
          <input type="hidden" name="status_filter" value="{{ $selectedStatus }}">
          <div id="bulkPengajuanIzinIds"></div>
        </form>

        @if ($canReview)
          <div class="modal fade" id="approveSignatureIzinModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
              <div class="modal-content">
                <form id="approveSignatureIzinForm" action="{{ route('pengajuan-izin.review') }}" method="POST">
                  @csrf
                  <input type="hidden" name="action" value="disetujui">
                  <input type="hidden" name="unit_kerja_id" value="{{ $selectedUnitId }}">
                  <input type="hidden" name="jenis_izin_id" value="{{ $selectedJenisId }}">
                  <input type="hidden" name="status_filter" value="{{ $selectedStatus }}">
                  <div id="approveSignatureIzinIds"></div>
                  <div class="modal-header py-3">
                    <div>
                      <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #15803d;">Persetujuan &amp; Tanda Tangan Digital</div>
                      <h5 class="modal-title mb-0 fw-bold">Setujui Permohonan Izin (<span id="approveSigIzinCount">0</span> data)</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-3">
                      <x-signature-pad
                        id="approverIzinSig"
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
      @endif
    </div>
  </main>

  @if ($canSubmit)
    <div class="modal fade" id="pengajuanIzinCreateModal" tabindex="-1" aria-labelledby="pengajuanIzinCreateTitle" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
          <form action="{{ route('pengajuan-izin.store') }}" method="POST">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title" id="pengajuanIzinCreateTitle">Form Permohonan Izin</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                @if ($canReview)
                  <div class="col-12">
                    <label for="pengajuanIzinPegawai" class="form-label">Pegawai</label>
                    <select
                      id="pengajuanIzinPegawai"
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
                <div class="col-12">
                  <label for="pengajuanIzinJenis" class="form-label">Jenis Izin</label>
                  <select id="pengajuanIzinJenis" name="jenis_izin_id" class="form-select" required>
                    <option value="">-- Pilih Jenis Izin --</option>
                    @foreach ($jenisIzins as $jenisIzin)
                      <option
                        value="{{ $jenisIzin->id }}"
                        data-max-hari="{{ $jenisIzin->maksimal_hari ?? '' }}"
                        data-potong-cuti="{{ $jenisIzin->potong_cuti ? '1' : '0' }}"
                        @selected((string) old('jenis_izin_id') === (string) $jenisIzin->id)
                      >
                        {{ $jenisIzin->nama }}
                      </option>
                    @endforeach
                  </select>
                  <div class="form-text" id="pengajuanIzinJenisNote">Pilih jenis izin untuk melihat ketentuannya.</div>
                </div>
                <div class="col-12 col-md-6">
                  <label for="pengajuanIzinTanggalMulai" class="form-label">Tanggal Mulai</label>
                  <input id="pengajuanIzinTanggalMulai" type="date" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai') }}" required>
                </div>
                <div class="col-12 col-md-6">
                  <label for="pengajuanIzinTanggalSelesai" class="form-label">Tanggal Selesai</label>
                  <input id="pengajuanIzinTanggalSelesai" type="date" name="tanggal_selesai" class="form-control" value="{{ old('tanggal_selesai') }}" required>
                </div>
                <div class="col-12 col-md-6">
                  <label for="pengajuanIzinLama" class="form-label">Lama Izin</label>
                  <input id="pengajuanIzinLama" type="text" class="form-control" value="" readonly aria-describedby="pengajuanIzinLamaNote">
                  <div class="form-text" id="pengajuanIzinLamaNote">Dihitung dalam hari kalender, termasuk akhir pekan.</div>
                </div>
                <div class="col-12">
                  <label for="pengajuanIzinKeterangan" class="form-label">Keterangan Izin</label>
                  <textarea id="pengajuanIzinKeterangan" name="keterangan" class="form-control" rows="3" maxlength="2000" required>{{ old('keterangan') }}</textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm text-white">
                <i class="fa-solid fa-paper-plane me-1"></i>Kirim Permohonan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <div class="modal fade" id="pengajuanIzinDetailModal" tabindex="-1" aria-labelledby="pengajuanIzinDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #1e3a8a;">Detail &amp; Milestone Pengajuan Izin</div>
            <h5 class="modal-title mb-0" id="pengajuanIzinDetailTitle">Rincian Pengajuan Izin</h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12 col-lg-6">
              <div class="border rounded-3 p-3 h-100" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                <h6 class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.04em;">Informasi Permohonan</h6>
                <dl class="row mb-0 small">
                  <dt class="col-sm-4 text-muted">NUP</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="nip">-</dd>
                  <dt class="col-sm-4 text-muted">Nama Pegawai</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="nama">-</dd>
                  <dt class="col-sm-4 text-muted">Unit Kerja</dt>
                  <dd class="col-sm-8" data-detail="unit">-</dd>
                  <dt class="col-sm-4 text-muted">Jenis Izin</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="jenis">-</dd>
                  <dt class="col-sm-4 text-muted">Rentang Tanggal</dt>
                  <dd class="col-sm-8"><span data-detail="mulai">-</span> s.d. <span data-detail="selesai">-</span></dd>
                  <dt class="col-sm-4 text-muted">Lama Izin</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="lama">-</dd>
                  <dt class="col-sm-4 text-muted">Potong Cuti</dt>
                  <dd class="col-sm-8" data-detail="potong">-</dd>
                  <dt class="col-sm-4 text-muted">Status</dt>
                  <dd class="col-sm-8 fw-semibold" data-detail="status">-</dd>
                  <dt class="col-sm-4 text-muted">Keterangan</dt>
                  <dd class="col-sm-8 text-break mb-0" data-detail="keterangan">-</dd>
                </dl>

                <div id="izinDetailDokumenWrap" class="border rounded bg-white p-2 mt-3 d-none">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong class="small"><i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>Dokumen Pendukung (PDF)</strong>
                    <a id="izinDetailDokumenLink" href="#" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11px;">
                      <i class="bi bi-box-arrow-up-right me-1"></i>Tab Baru
                    </a>
                  </div>
                  <iframe id="izinDetailDokumenFrame" title="Preview Dokumen Izin" class="w-100 border rounded bg-white" style="height: 240px;"></iframe>
                </div>
              </div>
            </div>

            <div class="col-12 col-lg-6">
              <div class="border rounded-3 p-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <h6 class="small fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">
                  <i class="bi bi-signpost-split me-1 text-primary"></i>Milestone Persetujuan
                </h6>
                <div id="izinDetailApprovalLogs"></div>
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
    .pengajuan-izin-table-wrap,
    .pengajuan-izin-table-wrap .dt-container,
    #pengajuan-izin-table,
    #pengajuan-izin-table th,
    #pengajuan-izin-table td {
      font-size: 11px !important;
    }

    #pengajuan-izin-table th,
    #pengajuan-izin-table td {
      padding: 0.45rem 0.55rem;
      white-space: nowrap;
    }

    #pengajuan-izin-table thead th {
      background-color: #0b4a81;
      color: #fff;
      vertical-align: middle;
    }

    #pengajuan-izin-table td:nth-child(5) {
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
    document.getElementById('btnRefreshPengajuanIzin')?.addEventListener('click', function () {
      window.LaravelDataTables?.['pengajuan-izin-table']?.ajax.reload(null, false);
    });

    const syncSelectAllPengajuanIzin = function () {
      const rows = Array.from(document.querySelectorAll('#pengajuan-izin-table tbody .pengajuan-izin-select:not(:disabled)'));
      const checkedCount = rows.filter(cb => cb.checked).length;
      document.querySelectorAll('#selectAllPengajuanIzin').forEach(master => {
        master.checked = rows.length > 0 && checkedCount === rows.length;
        master.indeterminate = checkedCount > 0 && checkedCount < rows.length;
      });
    };

    document.addEventListener('change', function (event) {
      const target = event.target;
      if (!(target instanceof HTMLInputElement)) return;

      if (target.id === 'selectAllPengajuanIzin') {
        const isChecked = target.checked;
        document.querySelectorAll('#pengajuan-izin-table tbody .pengajuan-izin-select:not(:disabled)').forEach(cb => {
          cb.checked = isChecked;
        });
        document.querySelectorAll('#selectAllPengajuanIzin').forEach(master => {
          master.checked = isChecked;
          master.indeterminate = false;
        });
      } else if (target.classList.contains('pengajuan-izin-select')) {
        syncSelectAllPengajuanIzin();
      }
    });

    if (window.jQuery) {
      jQuery('#pengajuan-izin-table').on('draw.dt', syncSelectAllPengajuanIzin);
    }

    document.querySelectorAll('.btn-proses-pengajuan-izin').forEach(function (button) {
      button.addEventListener('click', function () {
        const selected = document.querySelectorAll('#pengajuan-izin-table tbody .pengajuan-izin-select:checked');
        if (selected.length === 0) {
          if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: 'info', title: 'Belum Ada Pilihan', text: 'Pilih minimal satu permohonan izin terlebih dahulu.' });
          } else {
            alert('Pilih minimal satu permohonan izin terlebih dahulu.');
          }
          return;
        }

        const labels = {
          disetujui: 'menyetujui',
          ditolak: 'menolak',
          dibatalkan: 'membatalkan',
          'cancel-own': 'membatalkan',
        };
        const submitIzin = function () {
          const form = document.getElementById('bulkPengajuanIzinForm');
          const actionInput = document.getElementById('bulkPengajuanIzinAction');
          const container = document.getElementById('bulkPengajuanIzinIds');
          container.replaceChildren();
          selected.forEach(function (checkbox) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_ids[]';
            input.value = checkbox.value;
            container.appendChild(input);
          });

          if (button.dataset.action === 'cancel-own') {
            form.action = form.dataset.cancelUrl;
            actionInput.disabled = true;
          } else {
            form.action = form.dataset.reviewUrl;
            actionInput.disabled = false;
            actionInput.value = button.dataset.action;
          }
          form.submit();
        };

        if (button.dataset.action === 'disetujui') {
          const modalEl = document.getElementById('approveSignatureIzinModal');
          const idsWrap = document.getElementById('approveSignatureIzinIds');
          const countEl = document.getElementById('approveSigIzinCount');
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

        const msg = `Yakin ingin ${labels[button.dataset.action]} ${selected.length} permohonan izin terpilih?`;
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
          }).then(res => { if (res.isConfirmed) submitIzin(); });
        } else if (confirm(msg)) {
          submitIzin();
        }
      });
    });

    document.getElementById('approveSignatureIzinForm')?.addEventListener('submit', function (e) {
      const sigRoot = this.querySelector('[data-sigpad-root="approverIzinSig"]');
      if (sigRoot && typeof sigRoot._sigpadValidate === 'function' && !sigRoot._sigpadValidate()) {
        e.preventDefault();
      }
    });

    document.getElementById('pengajuanIzinDetailModal')?.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      if (!(button instanceof HTMLElement)) {
        return;
      }

      this.querySelectorAll('[data-detail]').forEach(function (field) {
        const key = field.getAttribute('data-detail');
        field.textContent = button.getAttribute('data-' + key) || '-';
      });

      const docUrl = button.getAttribute('data-dokumen-url') || '';
      const docWrap = document.getElementById('izinDetailDokumenWrap');
      const docFrame = document.getElementById('izinDetailDokumenFrame');
      const docLink = document.getElementById('izinDetailDokumenLink');
      if (docUrl && docWrap && docFrame && docLink) {
        docFrame.src = docUrl;
        docLink.href = docUrl;
        docWrap.classList.remove('d-none');
      } else if (docWrap && docFrame) {
        docFrame.src = 'about:blank';
        docWrap.classList.add('d-none');
      }

      const logsWrap = document.getElementById('izinDetailApprovalLogs');
      if (logsWrap && typeof window.renderApprovalMilestones === 'function') {
        window.renderApprovalMilestones(logsWrap, button.getAttribute('data-milestones') || '[]');
      }
    });

    document.getElementById('pengajuanIzinDetailModal')?.addEventListener('hidden.bs.modal', function () {
      const docFrame = document.getElementById('izinDetailDokumenFrame');
      if (docFrame) docFrame.src = 'about:blank';
    });

    function updateIzinDuration() {
      const startValue = document.getElementById('pengajuanIzinTanggalMulai')?.value;
      const endValue = document.getElementById('pengajuanIzinTanggalSelesai')?.value;
      const durationField = document.getElementById('pengajuanIzinLama');
      if (!durationField) {
        return;
      }

      if (!startValue || !endValue) {
        durationField.value = '';
        return;
      }

      const startParts = startValue.split('-').map(Number);
      const endParts = endValue.split('-').map(Number);
      const start = Date.UTC(startParts[0], startParts[1] - 1, startParts[2]);
      const end = Date.UTC(endParts[0], endParts[1] - 1, endParts[2]);
      durationField.value = end >= start ? `${Math.floor((end - start) / 86400000) + 1} Hari` : '';
    }

    document.getElementById('pengajuanIzinTanggalMulai')?.addEventListener('change', updateIzinDuration);
    document.getElementById('pengajuanIzinTanggalSelesai')?.addEventListener('change', updateIzinDuration);
    updateIzinDuration();

    document.getElementById('pengajuanIzinJenis')?.addEventListener('change', function () {
      const option = this.options[this.selectedIndex];
      const note = document.getElementById('pengajuanIzinJenisNote');
      if (!option.value) {
        note.textContent = 'Pilih jenis izin untuk melihat ketentuannya.';
      } else {
        const maximum = option.dataset.maxHari
          ? `Maksimal ${option.dataset.maxHari} hari kalender. `
          : '';
        const deduction = option.dataset.potongCuti === '1'
          ? 'Jatah Tahunan dicadangkan saat menunggu validasi dan dipotong setelah disetujui.'
          : 'Tidak memotong jatah cuti.';
        note.textContent = maximum + deduction;
      }
    });
    document.getElementById('pengajuanIzinJenis')?.dispatchEvent(new Event('change'));

    @if ($errors->hasAny(['pegawai_id', 'jenis_izin_id', 'tanggal_mulai', 'tanggal_selesai', 'keterangan']))
      window.addEventListener('load', function () {
        const modal = document.getElementById('pengajuanIzinCreateModal');
        if (modal) {
          bootstrap.Modal.getOrCreateInstance(modal).show();
        }
      });
    @endif
  </script>
@endpush
