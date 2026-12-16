@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Dokumen Internal</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Dokumen Internal</span>
          </nav>
        </div>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#tambahDokumenModal">
          <i class="bi bi-plus-lg me-1"></i> Tambah Dokumen
        </button>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
          <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>No. Dokumen</th>
                  <th>Nama / Perihal</th>
                  <th>Jenis &amp; Tingkat</th>
                  <th>Tanggal</th>
                  <th>Status</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $doc)
                  @php
                    $statusClass = match ($doc->status_dokumen) {
                        'Disetujui' => 'bg-success-subtle text-success',
                        'Ditolak' => 'bg-danger-subtle text-danger',
                        'Dalam Proses' => 'bg-warning-subtle text-warning',
                        default => 'bg-primary-subtle text-primary',
                    };
                    $isOwner = (int) $doc->user_id === (int) Auth::id();
                  @endphp
                  <tr>
                    <td class="text-nowrap fw-medium">{{ $doc->no_dokumen ?: '-' }}</td>
                    <td>
                      <div class="fw-semibold">{{ $doc->nama_dokumen ?: '-' }}</div>
                      @if ($doc->uraian_singkat)
                        <div class="text-muted" style="font-size: 11px;">{{ str($doc->uraian_singkat)->limit(80) }}</div>
                      @endif
                    </td>
                    <td>
                      <div>{{ $doc->jenis_dokumen ?: '-' }}</div>
                      <div class="text-muted" style="font-size: 10.5px;">{{ $doc->menu_referensi ?: '-' }} • {{ $doc->tingkat ?: '-' }}</div>
                    </td>
                    <td class="text-nowrap">{{ $doc->tanggal_dokumen?->format('d/m/Y') ?: ($doc->created_at?->format('d/m/Y') ?: '-') }}</td>
                    <td>
                      <span class="badge {{ $statusClass }}">{{ $doc->status_dokumen ?: 'Baru' }}</span>
                    </td>
                    <td class="text-center text-nowrap">
                      <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        @if ($doc->file_path)
                          <a href="{{ route('portal.dokumen.file', $doc) }}" target="_blank" class="btn btn-outline-danger btn-sm btn-action-icon" title="Lihat / Unduh Lampiran ({{ $doc->file_name ?: 'File' }})">
                            <i class="bi bi-file-earmark-pdf"></i>
                          </a>
                        @endif
                        @if ($doc->url_dokumen)
                          <a href="{{ $doc->url_dokumen }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm btn-action-icon" title="Buka Tautan Dokumen">
                            <i class="bi bi-link-45deg"></i>
                          </a>
                        @endif
                        @if ($isOwner && $doc->status_dokumen !== 'Disetujui')
                          <form action="{{ route('portal.dokumen.destroy', $doc) }}" method="POST" data-confirm="Hapus dokumen internal ini?" data-confirm-title="Hapus Dokumen?" data-confirm-btn="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm btn-action-icon" title="Hapus Dokumen">
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                      Belum ada dokumen internal. Klik tombol <strong>Tambah Dokumen</strong> untuk mengunggah dokumen Anda.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  <div class="modal fade" id="tambahDokumenModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('portal.dokumen.store') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-file-earmark-plus me-1"></i> Tambah Dokumen Internal</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">No. Dokumen <span class="text-danger">*</span></label>
                <input type="text" name="no_dokumen" class="form-control form-control-sm" value="{{ old('no_dokumen') }}" placeholder="Contoh: 012/ST/UIS/2026" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Tanggal Dokumen <span class="text-danger">*</span></label>
                <input type="date" name="tanggal_dokumen" class="form-control form-control-sm" value="{{ old('tanggal_dokumen', now()->format('Y-m-d')) }}" required>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Nama / Perihal Dokumen <span class="text-danger">*</span></label>
                <input type="text" name="nama_dokumen" class="form-control form-control-sm" value="{{ old('nama_dokumen') }}" placeholder="Contoh: Surat Tugas Pelatihan Sistem Informasi" required>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Jenis Dokumen <span class="text-danger">*</span></label>
                <select name="jenis_dokumen" class="form-select form-select-sm" required>
                  @foreach ($jenisOptions as $opt)
                    <option value="{{ $opt }}" {{ old('jenis_dokumen') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Kategori / Referensi <span class="text-danger">*</span></label>
                <select name="menu_referensi" class="form-select form-select-sm" required>
                  @foreach ($menuOptions as $opt)
                    <option value="{{ $opt }}" {{ old('menu_referensi', 'Penunjang Lain') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Tingkat <span class="text-danger">*</span></label>
                <select name="tingkat" class="form-select form-select-sm" required>
                  @foreach ($tingkatOptions as $opt)
                    <option value="{{ $opt }}" {{ old('tingkat', 'Universitas') === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Uraian Singkat <span class="text-muted fw-normal">(Opsional)</span></label>
                <textarea name="uraian_singkat" rows="2" class="form-control form-control-sm" placeholder="Keterangan ringkas mengenai isi dokumen...">{{ old('uraian_singkat') }}</textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Upload Lampiran <span class="text-muted fw-normal">(Opsional, maks 10 MB)</span></label>
                <input type="file" name="file" id="portalDokumenFile" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                <div class="form-text">Format: PDF, JPG, PNG, DOC, DOCX (maks. 10 MB).</div>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Tautan / URL Dokumen <span class="text-muted fw-normal">(Opsional)</span></label>
                <input type="url" name="url_dokumen" class="form-control form-control-sm" value="{{ old('url_dokumen') }}" placeholder="https://drive.google.com/...">
              </div>
              <div class="col-12 d-none" id="portalDokumenPreviewWrap">
                <label class="form-label small fw-semibold">Preview PDF</label>
                <iframe id="portalDokumenPreviewFrame" class="w-100 border rounded" style="height: 260px;"></iframe>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm">
              <i class="bi bi-save me-1"></i> Simpan Dokumen
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('script')
  <script>
    (function () {
      const input = document.getElementById('portalDokumenFile');
      const wrap = document.getElementById('portalDokumenPreviewWrap');
      const frame = document.getElementById('portalDokumenPreviewFrame');
      let objectUrl = null;

      if (input && wrap && frame) {
        input.addEventListener('change', function () {
          if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
          }
          const file = this.files && this.files[0];
          if (file && file.type === 'application/pdf') {
            objectUrl = URL.createObjectURL(file);
            frame.src = objectUrl;
            wrap.classList.remove('d-none');
          } else {
            frame.src = '';
            wrap.classList.add('d-none');
          }
        });
      }

      @if ($errors->any())
        const modalEl = document.getElementById('tambahDokumenModal');
        if (modalEl && window.bootstrap) {
          new bootstrap.Modal(modalEl).show();
        }
      @endif
    })();
  </script>
@endpush
