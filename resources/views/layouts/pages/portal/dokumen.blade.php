@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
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

      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th class="ps-3" style="width: 56px;">No</th>
                  <th>Nama Dokumen</th>
                  <th>File</th>
                  <th>Tanggal Upload</th>
                  <th class="text-end pe-3">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $idx => $doc)
                  @php $isOwner = (int) $doc->user_id === (int) Auth::id(); @endphp
                  <tr>
                    <td class="ps-3 text-muted">{{ $idx + 1 }}</td>
                    <td class="fw-semibold">{{ $doc->nama_dokumen ?: '-' }}</td>
                    <td>
                      @if ($doc->file_path)
                        <a href="{{ route('portal.dokumen.file', $doc) }}" target="_blank" class="text-decoration-none d-inline-flex align-items-center gap-1">
                          <i class="bi bi-file-earmark-text text-primary"></i>
                          <span>{{ $doc->file_name ?: 'Lihat Dokumen' }}</span>
                        </a>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td class="text-nowrap text-muted">{{ $doc->created_at?->format('d M Y') ?: ($doc->tanggal_dokumen?->format('d M Y') ?: '-') }}</td>
                    <td class="text-end text-nowrap pe-3">
                      <div class="d-inline-flex align-items-center gap-1">
                        @if ($doc->file_path)
                          <a href="{{ route('portal.dokumen.file', $doc) }}" target="_blank" class="btn btn-outline-primary btn-sm" title="Lihat / Unduh File">
                            <i class="bi bi-eye"></i>
                          </a>
                        @endif
                        @if ($isOwner && $doc->status_dokumen !== 'Disetujui')
                          <form action="{{ route('portal.dokumen.destroy', $doc) }}" method="POST" data-confirm="Hapus dokumen internal ini?" data-confirm-title="Hapus Dokumen?" data-confirm-btn="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Dokumen">
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="5" class="text-center py-5">
                      <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-muted mb-2" style="width: 52px; height: 52px; font-size: 22px;">
                        <i class="bi bi-folder2-open"></i>
                      </div>
                      <div class="fw-semibold text-body">Belum ada dokumen internal</div>
                      <div class="text-muted small">Klik tombol <strong>Tambah Dokumen</strong> untuk mengunggah file dokumen Anda.</div>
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
    <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        <form action="{{ route('portal.dokumen.store') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-header border-bottom px-4 py-3">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 38px; height: 38px; font-size: 18px;">
                <i class="bi bi-file-earmark-plus"></i>
              </div>
              <div>
                <h5 class="modal-title fs-6 fw-bold mb-0">Tambah Dokumen Internal</h5>
                <div class="text-muted" style="font-size: 11.5px;">Unggah dokumen pendukung Anda (PDF, JPG, PNG, DOC, DOCX — maks. 10 MB).</div>
              </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>

          <div class="modal-body px-4 py-3">
            <div class="mb-3">
              <label class="form-label small fw-semibold mb-1">Nama Dokumen <span class="text-danger">*</span></label>
              <input type="text" name="nama_dokumen" class="form-control" value="{{ old('nama_dokumen') }}" placeholder="Contoh: Surat Tugas Pelatihan / Sertifikat" required>
            </div>

            <div class="mb-2">
              <label class="form-label small fw-semibold mb-1">Upload File <span class="text-danger">*</span></label>
              <input type="file" name="file" id="portalDokumenFile" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
              <div class="form-text" style="font-size: 11px;">
                Format: PDF, JPG, PNG, DOC, DOCX (maks. 10 MB).
                <br>Jika mengunggah <strong>PDF Kartu Keluarga (KK)</strong>, data Pasangan, Anak, &amp; Orang Tua akan terbaca otomatis ke menu Keluarga.
              </div>
            </div>

            <div class="d-none mt-3" id="portalDokumenPreviewWrap">
              <label class="form-label small fw-semibold mb-1">Preview PDF</label>
              <iframe id="portalDokumenPreviewFrame" class="w-100 border rounded-3" style="height: 240px;"></iframe>
            </div>
          </div>

          <div class="modal-footer border-top bg-light bg-opacity-50 px-4 py-3">
            <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm px-3">
              <i class="bi bi-upload me-1"></i> Simpan Dokumen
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
