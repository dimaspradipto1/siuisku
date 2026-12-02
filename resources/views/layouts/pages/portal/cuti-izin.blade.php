@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Pengajuan {{ ucfirst($tipe) }} Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Pengajuan {{ ucfirst($tipe) }}</span>
          </nav>
        </div>
        @if ($pegawai)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPengajuanModal">
            <i class="fa-solid fa-plus me-1"></i>Ajukan {{ ucfirst($tipe) }}
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr><th>Jenis {{ ucfirst($tipe) }}</th><th>Tanggal</th><th>Alasan / Keperluan</th><th>Dokumen PDF</th><th>Status</th></tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td class="fw-semibold">{{ $tipe === 'cuti' ? ($item->jenisCuti?->nama ?: '-') : ($item->jenisIzin?->nama ?: '-') }}</td>
                    <td>{{ $item->tanggal_mulai?->format('d/m/Y') }} – {{ $item->tanggal_selesai?->format('d/m/Y') }}</td>
                    <td>{{ $tipe === 'cuti' ? ($item->keperluan ?: '-') : ($item->keterangan ?: '-') }}</td>
                    <td>
                      @if ($item->dokumen_path)
                        @php($docUrl = $tipe === 'cuti' ? route('portal.cuti.dokumen', $item) : route('portal.izin.dokumen', $item))
                        <div class="d-inline-flex align-items-center gap-1">
                          <button type="button" class="btn btn-outline-danger btn-sm py-0 px-2 btn-preview-pdf" data-pdf-url="{{ $docUrl }}" data-pdf-title="Dokumen {{ ucfirst($tipe) }} ({{ $item->tanggal_mulai?->format('d/m/Y') }})" style="font-size: 11px;">
                            <i class="bi bi-eye me-1"></i>Preview PDF
                          </button>
                          <a href="{{ $docUrl }}" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-1" title="Buka di tab baru" style="font-size: 11px;">
                            <i class="bi bi-box-arrow-up-right"></i>
                          </a>
                        </div>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst($item->status) }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengajuan {{ $tipe }}.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($pegawai)
    <div class="modal fade" id="addPengajuanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" id="addPengajuanModalDialog">
        <div class="modal-content">
          <form action="{{ $tipe === 'cuti' ? route('portal.cuti.store') : route('portal.izin.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Ajukan {{ ucfirst($tipe) }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="mb-2">
                <label class="form-label">Jenis {{ ucfirst($tipe) }}</label>
                <select name="{{ $tipe === 'cuti' ? 'jenis_cuti_id' : 'jenis_izin_id' }}" class="form-select form-select-sm" required>
                  @foreach ($jenisOptions as $opt)<option value="{{ $opt->id }}">{{ $opt->nama }}</option>@endforeach
                </select>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Tanggal Mulai</label><input type="date" name="tanggal_mulai" class="form-control form-control-sm" required></div>
                <div class="col-6"><label class="form-label">Tanggal Selesai</label><input type="date" name="tanggal_selesai" class="form-control form-control-sm" required></div>
              </div>
              <div class="mb-2"><label class="form-label">Alasan</label><textarea name="alasan" class="form-control form-control-sm" rows="3" required></textarea></div>
              <div class="mb-2">
                <label class="form-label">Dokumen Pendukung (PDF) <small class="text-muted">(opsional, maks. 20 MB)</small></label>
                <input type="file" id="dokumenPdfInput" name="dokumen" accept=".pdf,application/pdf" class="form-control form-control-sm">
                <div id="dokumenPdfError" class="text-danger small mt-1 d-none"></div>
              </div>
              <div id="dokumenPdfPreviewWrap" class="border rounded bg-light p-2 mt-2 d-none">
                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                  <div class="small text-truncate">
                    <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>
                    <strong id="dokumenPdfFileName"></strong>
                    <span id="dokumenPdfFileSize" class="text-muted ms-1"></span>
                  </div>
                  <div class="d-inline-flex gap-1 flex-shrink-0">
                    <a id="dokumenPdfOpenTab" href="#" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11px;">
                      <i class="bi bi-box-arrow-up-right me-1"></i>Tab Baru
                    </a>
                    <button type="button" id="dokumenPdfClearBtn" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 11px;">
                      <i class="bi bi-x-lg me-1"></i>Hapus
                    </button>
                  </div>
                </div>
                <iframe id="dokumenPdfPreviewFrame" title="Preview Dokumen PDF" class="w-100 border rounded bg-white" style="height: 360px;"></iframe>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm">Kirim Pengajuan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <div class="modal fade" id="previewPdfModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h6 class="modal-title mb-0" id="previewPdfModalTitle">Preview Dokumen PDF</h6>
          <div class="d-inline-flex align-items-center gap-2">
            <a id="previewPdfModalOpenTab" href="#" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 12px;">
              <i class="bi bi-box-arrow-up-right me-1"></i>Buka di Tab Baru
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
        </div>
        <div class="modal-body p-2 bg-light">
          <iframe id="previewPdfModalFrame" title="Preview Dokumen PDF" class="w-100 border rounded bg-white" style="height: 78vh;"></iframe>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      const input = document.getElementById('dokumenPdfInput');
      const wrap = document.getElementById('dokumenPdfPreviewWrap');
      const frame = document.getElementById('dokumenPdfPreviewFrame');
      const fileNameEl = document.getElementById('dokumenPdfFileName');
      const fileSizeEl = document.getElementById('dokumenPdfFileSize');
      const openTabEl = document.getElementById('dokumenPdfOpenTab');
      const clearBtn = document.getElementById('dokumenPdfClearBtn');
      const errorEl = document.getElementById('dokumenPdfError');
      const dialogEl = document.getElementById('addPengajuanModalDialog');
      const addModalEl = document.getElementById('addPengajuanModal');
      const MAX_BYTES = 20 * 1024 * 1024;
      let currentBlobUrl = null;

      function clearPreview(resetInput) {
        if (currentBlobUrl) {
          URL.revokeObjectURL(currentBlobUrl);
          currentBlobUrl = null;
        }
        if (frame) frame.src = 'about:blank';
        if (openTabEl) openTabEl.href = '#';
        if (wrap) wrap.classList.add('d-none');
        if (dialogEl) dialogEl.classList.remove('modal-lg');
        if (resetInput && input) input.value = '';
      }

      function showError(msg) {
        if (!errorEl) return;
        errorEl.textContent = msg;
        errorEl.classList.remove('d-none');
      }

      function hideError() {
        if (!errorEl) return;
        errorEl.textContent = '';
        errorEl.classList.add('d-none');
      }

      if (input) {
        input.addEventListener('change', function () {
          hideError();
          const file = this.files && this.files[0];
          if (!file) {
            clearPreview(false);
            return;
          }

          const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
          if (!isPdf) {
            clearPreview(true);
            showError('Dokumen pendukung harus berupa file PDF.');
            return;
          }

          if (file.size > MAX_BYTES) {
            clearPreview(true);
            showError('Ukuran dokumen PDF maksimal 20 MB.');
            return;
          }

          clearPreview(false);
          currentBlobUrl = URL.createObjectURL(file);
          fileNameEl.textContent = file.name;
          fileSizeEl.textContent = '(' + (file.size / (1024 * 1024)).toFixed(2) + ' MB)';
          frame.src = currentBlobUrl;
          openTabEl.href = currentBlobUrl;
          wrap.classList.remove('d-none');
          if (dialogEl) dialogEl.classList.add('modal-lg');
        });
      }

      if (clearBtn) {
        clearBtn.addEventListener('click', function () {
          hideError();
          clearPreview(true);
        });
      }

      if (addModalEl) {
        addModalEl.addEventListener('hidden.bs.modal', function () {
          hideError();
          clearPreview(true);
        });
      }

      // Preview modal for uploaded PDFs in table
      const previewModalEl = document.getElementById('previewPdfModal');
      const previewModalFrame = document.getElementById('previewPdfModalFrame');
      const previewModalTitle = document.getElementById('previewPdfModalTitle');
      const previewModalOpenTab = document.getElementById('previewPdfModalOpenTab');

      document.querySelectorAll('.btn-preview-pdf').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const url = this.getAttribute('data-pdf-url');
          const title = this.getAttribute('data-pdf-title') || 'Preview Dokumen PDF';
          if (!url || !previewModalEl) return;
          previewModalTitle.textContent = title;
          previewModalFrame.src = url;
          previewModalOpenTab.href = url;
          bootstrap.Modal.getOrCreateInstance(previewModalEl).show();
        });
      });

      if (previewModalEl) {
        previewModalEl.addEventListener('hidden.bs.modal', function () {
          if (previewModalFrame) previewModalFrame.src = 'about:blank';
        });
      }
    })();
  </script>
@endpush
