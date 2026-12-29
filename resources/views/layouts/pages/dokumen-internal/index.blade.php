@extends('layouts.dashboard.template')

@push('style')
  <style>
    .di-shell {
      --di-ink: #0f172a;
      --di-ink-soft: #334155;
      --di-muted: #64748b;
      --di-border: #e2e8f0;
      --di-border-strong: #cbd5e1;
      --di-subtle: #f8fafc;
      --di-brand: #1e3a8a;
    }

    .di-num {
      font-variant-numeric: tabular-nums;
    }

    /* Architectural Card */
    .di-card {
      background: #ffffff;
      border: 1px solid var(--di-border);
      border-radius: 12px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
      overflow: hidden;
    }

    .di-card-head {
      padding: 1rem 1.25rem;
      border-bottom: 1px solid var(--di-border);
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      background: #ffffff;
    }

    .di-card-title {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--di-ink);
      margin: 0;
      letter-spacing: -0.01em;
    }

    .di-card-sub {
      font-size: 12px;
      color: var(--di-muted);
      margin-top: 2px;
    }

    .di-stat-meta {
      font-size: 12px;
      font-weight: 600;
      color: var(--di-ink-soft);
      background: var(--di-subtle);
      border: 1px solid var(--di-border);
      border-radius: 8px;
      padding: 0.35rem 0.75rem;
    }

    /* Cohesive Action Buttons */
    .di-btn-secondary {
      background: #ffffff;
      border: 1px solid var(--di-border-strong);
      color: var(--di-ink);
      font-size: 12.5px;
      font-weight: 600;
      border-radius: 8px;
      padding: 0.42rem 0.85rem;
      transition: all 0.15s ease;
    }

    .di-btn-secondary:hover {
      background: var(--di-subtle);
      border-color: #94a3b8;
      color: var(--di-ink);
    }

    .di-btn-primary {
      background: var(--di-brand);
      border: 1px solid var(--di-brand);
      color: #ffffff;
      font-size: 12.5px;
      font-weight: 600;
      border-radius: 8px;
      padding: 0.42rem 0.9rem;
      transition: all 0.15s ease;
    }

    .di-btn-primary:hover {
      background: #172554;
      border-color: #172554;
      color: #ffffff;
    }

    .di-row-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      height: 30px;
      padding: 0 0.7rem;
      font-size: 12px;
      font-weight: 600;
      border-radius: 7px;
      border: 1px solid var(--di-border-strong);
      background: #ffffff;
      color: var(--di-ink);
      text-decoration: none;
      transition: all 0.15s ease;
    }

    .di-row-btn:hover {
      border-color: var(--di-brand);
      color: var(--di-brand);
      background: #f8fafc;
    }

    .di-row-btn-icon {
      width: 30px;
      padding: 0;
      color: var(--di-ink-soft);
    }

    /* Clean DataTables Layout & Typography */
    .di-dt-body {
      padding: 0;
    }

    .di-dt-body .dt-container {
      width: 100%;
    }

    .di-dt-body .dt-container > .row:first-child {
      margin: 0;
      padding: 0.85rem 1.25rem;
      border-bottom: 1px solid #f1f5f9;
      align-items: center;
      row-gap: 0.5rem;
    }

    .di-dt-body .dt-container > .row:first-child > [class*="col-"] {
      padding-left: 0;
      padding-right: 0;
    }

    .di-dt-body .dt-container > .row:nth-child(2) {
      margin: 0;
    }

    .di-dt-body .dt-container > .row:nth-child(2) > [class*="col-"] {
      padding-left: 0;
      padding-right: 0;
      overflow-x: auto;
    }

    .di-dt-body .dt-container > .row:last-child {
      margin: 0;
      padding: 0.8rem 1.25rem;
      border-top: 1px solid var(--di-border);
      background: #fcfcfd;
      align-items: center;
      row-gap: 0.5rem;
    }

    .di-dt-body .dt-container > .row:last-child > [class*="col-"] {
      padding-left: 0;
      padding-right: 0;
    }

    .di-dt-body .dt-length label,
    .di-dt-body .dt-search label,
    .di-dt-body .dt-info {
      font-size: 12px;
      color: var(--di-muted);
      margin-bottom: 0;
    }

    .di-dt-body .dt-length select.form-select {
      font-size: 12px;
      border-color: var(--di-border-strong);
      border-radius: 7px;
      padding: 0.28rem 1.75rem 0.28rem 0.6rem;
      min-height: 32px;
    }

    .di-dt-body .dt-search input.form-control {
      font-size: 12.5px;
      border-color: var(--di-border-strong);
      border-radius: 8px;
      padding: 0.32rem 0.75rem;
      min-height: 32px;
      width: 240px;
    }

    .di-dt-body .dt-search input.form-control:focus {
      border-color: var(--di-brand);
      box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.1);
    }

    .di-dt-body .pagination {
      margin-bottom: 0;
      gap: 4px;
    }

    .di-dt-body .pagination .page-link {
      font-size: 12px;
      font-weight: 500;
      color: var(--di-ink-soft);
      border: 1px solid var(--di-border);
      border-radius: 7px;
      padding: 0.3rem 0.65rem;
    }

    .di-dt-body .pagination .page-item.active .page-link {
      background: var(--di-brand);
      border-color: var(--di-brand);
      color: #ffffff;
    }

    /* Table Styling */
    .di-table {
      font-size: 12.5px;
      margin-bottom: 0 !important;
      border-collapse: collapse;
    }

    .di-table thead th {
      background: var(--di-subtle);
      color: #475569;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      border-top: 0;
      border-bottom: 1px solid var(--di-border);
      padding: 0.7rem 0.9rem;
      white-space: nowrap;
    }

    .di-table tbody td {
      padding: 0.85rem 0.9rem;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
      color: var(--di-ink);
    }

    .di-table tbody tr:last-child td {
      border-bottom: 0;
    }

    .di-table tbody tr:hover {
      background-color: #f8fafc;
    }

    .di-doc-chip {
      display: inline-flex;
      align-items: center;
      padding: 0.18rem 0.5rem;
      font-size: 11px;
      font-weight: 600;
      border-radius: 5px;
      background: #f8fafc;
      color: #334155;
      border: 1px solid var(--di-border);
      line-height: 1.3;
    }

    .di-count-text {
      font-size: 12.5px;
      font-weight: 700;
      color: var(--di-ink);
    }

    /* Editorial Modal */
    .di-modal .modal-content {
      border: 1px solid var(--di-border);
      border-radius: 14px;
      box-shadow: 0 20px 45px rgba(15, 23, 42, 0.14);
      overflow: hidden;
    }

    .di-modal .modal-header {
      background: #ffffff;
      border-bottom: 1px solid var(--di-border);
      padding: 1.15rem 1.4rem;
      position: relative;
    }

    .di-modal .modal-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: var(--di-brand);
    }

    .di-modal .modal-body {
      padding: 1.25rem 1.4rem;
    }

    .di-modal .modal-footer {
      background: var(--di-subtle);
      border-top: 1px solid var(--di-border);
      padding: 0.85rem 1.4rem;
    }
  </style>
@endpush

@section('content')
  @php
    $totalAllDocs = $groupedUploaders->sum('total');
  @endphp
  <main class="main di-shell">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Dokumen Internal</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Dokumen Internal</span>
          </nav>
        </div>
        <div class="page-header-actions d-flex flex-wrap gap-2">
          @if ($groupedUploaders->isNotEmpty())
            <a href="{{ route('dokumen-internal.export-zip') }}" class="btn di-btn-secondary">
              <i class="bi bi-file-earmark-zip me-1"></i>Export Semua (ZIP)
            </a>
          @endif
          @if ($canCreate)
            <a href="{{ route('dokumen-internal.create') }}" class="btn di-btn-primary">
              <i class="bi bi-plus-lg me-1"></i>Tambah Dokumen
            </a>
          @endif
        </div>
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

      <section class="di-card">
        <div class="di-card-head">
          <div>
            <h5 class="di-card-title">Daftar Dokumen Internal</h5>
            <div class="di-card-sub">Dikelompokkan per pegawai. Klik <strong>Detail</strong> untuk pratinjau berkas atau ikon ZIP untuk mengunduh seluruh file pegawai.</div>
          </div>
          <div class="di-stat-meta di-num">
            {{ $groupedUploaders->count() }} Pegawai · {{ $totalAllDocs }} Dokumen
          </div>
        </div>

        <div class="di-dt-body">
          <table id="dokumenGroupedTable" class="table di-table w-100">
            <thead>
              <tr>
                <th style="width: 48px;" class="text-center">No</th>
                <th>Pegawai / Pengunggah</th>
                <th class="text-center" style="width: 110px;">Jumlah</th>
                <th>Daftar Dokumen</th>
                <th class="text-nowrap" style="width: 140px;">Terakhir Upload</th>
                <th class="text-end" style="width: 140px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($groupedUploaders as $idx => $group)
                @php
                  $docsPayload = $group->docs->map(fn ($doc) => [
                      'id' => $doc->id,
                      'no_dokumen' => $doc->no_dokumen ?: '-',
                      'nama_dokumen' => $doc->nama_dokumen ?: '-',
                      'jenis_dokumen' => $doc->jenis_dokumen ?: '-',
                      'menu_referensi' => $doc->menu_referensi ?: '-',
                      'status_dokumen' => $doc->status_dokumen ?: 'Baru',
                      'file_name' => $doc->file_name ?: '',
                      'file_url' => $doc->file_path ? route('dokumen-internal.file', $doc) : '',
                      'tanggal' => ($doc->created_at ?: $doc->tanggal_dokumen)?->locale('id')->translatedFormat('d M Y') ?: '-',
                      'show_url' => route('dokumen-internal.show', $doc),
                      'edit_url' => route('dokumen-internal.edit', $doc),
                      'delete_url' => route('dokumen-internal.destroy', $doc),
                  ])->values();

                  $zipUrl = route('dokumen-internal.export-zip', array_filter([
                      'pegawai_id' => $group->pegawai_id,
                      'user_id' => $group->user_id,
                  ]));
                @endphp
                <tr>
                  <td class="text-center di-num text-muted">{{ $idx + 1 }}</td>
                  <td>
                    <div class="fw-semibold" style="color: #0f172a;">{{ $group->nama }}</div>
                    <div class="small text-muted di-num">{{ $group->nip }} · {{ $group->unit }}</div>
                  </td>
                  <td class="text-center di-num" data-order="{{ $group->total }}">
                    <span class="di-count-text">{{ $group->total }}</span>
                    <span class="text-muted small">file</span>
                  </td>
                  <td>
                    <div class="d-flex flex-wrap gap-1">
                      @foreach ($group->docs->take(6) as $d)
                        <span class="di-doc-chip">{{ $d->nama_dokumen }}</span>
                      @endforeach
                      @if ($group->total > 6)
                        <span class="di-doc-chip di-num">+{{ $group->total - 6 }}</span>
                      @endif
                    </div>
                  </td>
                  <td class="text-nowrap text-muted di-num" data-order="{{ $group->latest_date?->format('Y-m-d H:i:s') }}">
                    {{ $group->latest_date?->locale('id')->translatedFormat('d M Y') ?: '-' }}
                  </td>
                  <td class="text-end text-nowrap">
                    <div class="d-inline-flex align-items-center gap-1">
                      <button type="button"
                              class="di-row-btn btn-view-uploader-docs"
                              data-nama="{{ $group->nama }}"
                              data-nip="{{ $group->nip }}"
                              data-unit="{{ $group->unit }}"
                              data-zip-url="{{ $zipUrl }}"
                              data-docs='@json($docsPayload)'>
                        <i class="bi bi-folder2-open"></i>Detail
                      </button>
                      <a href="{{ $zipUrl }}" class="di-row-btn di-row-btn-icon" title="Unduh Semua File Pegawai (ZIP)" aria-label="Unduh ZIP">
                        <i class="bi bi-file-earmark-zip"></i>
                      </a>
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </main>

  {{-- Modal Detail Semua Dokumen Pegawai --}}
  <div class="modal fade di-modal" id="detailDokumenUploaderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header align-items-start">
          <div>
            <div style="font-size: 11px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #1e3a8a;">Detail Dokumen Internal</div>
            <h5 class="mb-0 fw-bold mt-1" style="font-size: 1.1rem; color: #0f172a;" id="diModalNama">-</h5>
            <div class="small text-muted di-num mt-1" id="diModalMeta">-</div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="#" id="diModalZipBtn" class="btn di-btn-secondary btn-sm d-none">
              <i class="bi bi-file-earmark-zip me-1"></i>Unduh ZIP
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
        </div>
        <div class="modal-body">
          @if ($canDelete)
            <form id="bulkDeleteDokumenForm" action="{{ route('dokumen-internal.bulk-destroy') }}" method="POST" class="d-none">
              @csrf
              @method('DELETE')
              <div id="bulkDeleteDokumenIds"></div>
            </form>
          @endif

          <div class="border rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="table-responsive">
              <table class="table di-table mb-0">
                <thead>
                  <tr>
                    @if ($canDelete)
                      <th style="width: 36px;" class="text-center">
                        <input type="checkbox" class="form-check-input" id="selectAllDokumenInternal" title="Pilih semua">
                      </th>
                    @endif
                    <th style="width: 44px;" class="text-center">No</th>
                    <th>Nama Dokumen</th>
                    <th>File (Klik untuk Preview)</th>
                    <th>Jenis &amp; Referensi</th>
                    <th class="text-center">Status</th>
                    <th>Tanggal Upload</th>
                    <th class="text-end" style="width: 100px;">Aksi</th>
                  </tr>
                </thead>
                <tbody id="diModalDocsBody"></tbody>
              </table>
            </div>
          </div>

          {{-- Panel Preview File Inline (PDF / Gambar) --}}
          <div id="diPreviewPanel" class="mt-3 border rounded-3 overflow-hidden d-none" style="border-color: #e2e8f0 !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom" style="background: #f8fafc; border-color: #e2e8f0 !important;">
              <div class="d-flex align-items-center gap-2 small fw-semibold" style="color: #0f172a;">
                <i class="bi bi-file-earmark-text text-primary"></i>
                <span id="diPreviewFileName">Preview File</span>
              </div>
              <div class="d-flex align-items-center gap-2">
                <a href="#" id="diPreviewOpenTab" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11.5px;">
                  <i class="bi bi-box-arrow-up-right me-1"></i>Tab Baru
                </a>
                <a href="#" id="diPreviewDownload" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11.5px;">
                  <i class="bi bi-download me-1"></i>Unduh
                </a>
                <button type="button" id="diPreviewClose" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 11.5px;" aria-label="Tutup Preview">
                  <i class="bi bi-x-lg"></i>
                </button>
              </div>
            </div>
            <div id="diPreviewContent" class="bg-white text-center" style="min-height: 420px;"></div>
          </div>
        </div>
        <div class="modal-footer d-flex justify-content-between align-items-center">
          <div>
            @if ($canDelete)
              <button type="button" id="bulkDeleteDokumenButton" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-trash me-1"></i>Hapus Terpilih
              </button>
            @endif
          </div>
          <button type="button" class="btn di-btn-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      const csrfToken = @json(csrf_token());
      const canUpdate = @json($canUpdate);
      const canDelete = @json($canDelete);

      function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function (m) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
      }

      document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.DataTable !== 'undefined' && document.getElementById('dokumenGroupedTable')) {
          new window.DataTable('#dokumenGroupedTable', {
            pageLength: 10,
            order: [[4, 'desc']],
            columnDefs: [{ orderable: false, targets: [0, 3, 5] }],
            language: {
              search: '',
              searchPlaceholder: 'Cari nama, NUP, unit, dokumen...',
              lengthMenu: 'Tampilkan _MENU_',
              info: 'Menampilkan _START_–_END_ dari _TOTAL_ pegawai',
              infoEmpty: 'Belum ada dokumen internal',
              zeroRecords: 'Tidak ada data yang cocok',
              emptyTable: 'Belum ada dokumen internal yang diunggah.',
              paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            }
          });
        }
      });

      const modalEl = document.getElementById('detailDokumenUploaderModal');
      const selectAllEl = document.getElementById('selectAllDokumenInternal');
      const previewPanel = document.getElementById('diPreviewPanel');
      const previewContent = document.getElementById('diPreviewContent');
      const previewFileName = document.getElementById('diPreviewFileName');
      const previewOpenTab = document.getElementById('diPreviewOpenTab');
      const previewDownload = document.getElementById('diPreviewDownload');

      function closePreview() {
        if (previewPanel) previewPanel.classList.add('d-none');
        if (previewContent) previewContent.innerHTML = '';
      }

      function openPreview(fileUrl, fileName) {
        if (!previewPanel || !previewContent || !fileUrl) return;
        const lower = String(fileName || '').toLowerCase();
        const isImage = /\.(jpg|jpeg|png|webp|gif)$/.test(lower);
        const isPdf = /\.pdf$/.test(lower);

        previewFileName.textContent = fileName || 'Preview Dokumen';
        previewOpenTab.href = fileUrl;
        previewDownload.href = fileUrl + (fileUrl.includes('?') ? '&' : '?') + 'download=1';

        if (isPdf) {
          previewContent.innerHTML = `<iframe src="${escapeHtml(fileUrl)}" class="w-100 border-0" style="height: 480px;" title="${escapeHtml(fileName)}"></iframe>`;
        } else if (isImage) {
          previewContent.innerHTML = `<div class="p-3"><img src="${escapeHtml(fileUrl)}" alt="${escapeHtml(fileName)}" class="img-fluid rounded border" style="max-height: 480px;"></div>`;
        } else {
          previewContent.innerHTML = `<div class="py-5 text-muted small">Format file <strong>${escapeHtml(fileName)}</strong> tidak mendukung preview langsung di browser. Silakan klik tombol <strong>Unduh</strong> di kanan atas.</div>`;
        }

        previewPanel.classList.remove('d-none');
        previewPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }

      document.getElementById('diPreviewClose')?.addEventListener('click', closePreview);
      modalEl?.addEventListener('hidden.bs.modal', closePreview);

      document.addEventListener('click', function (e) {
        const previewBtn = e.target.closest('.btn-preview-dokumen-file');
        if (previewBtn) {
          e.preventDefault();
          openPreview(previewBtn.dataset.fileUrl, previewBtn.dataset.fileName);
          return;
        }

        const btn = e.target.closest('.btn-view-uploader-docs');
        if (!btn || !modalEl) return;

        closePreview();
        let docs = [];
        try { docs = JSON.parse(btn.dataset.docs || '[]'); } catch (_) {}

        document.getElementById('diModalNama').textContent = btn.dataset.nama || '-';
        document.getElementById('diModalMeta').textContent = `${btn.dataset.nip || '-'} · ${btn.dataset.unit || '-'} · ${docs.length} dokumen`;
        const zipBtn = document.getElementById('diModalZipBtn');
        if (zipBtn) {
          if (btn.dataset.zipUrl) {
            zipBtn.href = btn.dataset.zipUrl;
            zipBtn.classList.remove('d-none');
          } else {
            zipBtn.classList.add('d-none');
          }
        }
        if (selectAllEl) selectAllEl.checked = false;

        const tbody = document.getElementById('diModalDocsBody');
        tbody.innerHTML = docs.map(function (d, i) {
          const checkTd = canDelete
            ? `<td class="text-center"><input type="checkbox" class="form-check-input dokumen-internal-checkbox" value="${d.id}"></td>`
            : '';
          const fileHtml = d.file_url
            ? `<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none d-inline-flex align-items-center gap-1 fw-semibold btn-preview-dokumen-file" style="color: #1e3a8a;" data-file-url="${escapeHtml(d.file_url)}" data-file-name="${escapeHtml(d.file_name || 'Lihat File')}"><i class="bi bi-file-earmark-text"></i><span>${escapeHtml(d.file_name || 'Lihat File')}</span></button>`
            : '<span class="text-muted">-</span>';

          let aksiHtml = '';
          if (canUpdate) {
            aksiHtml += `<a href="${escapeHtml(d.edit_url)}" class="di-row-btn di-row-btn-icon" title="Ubah"><i class="bi bi-pencil"></i></a>`;
          }
          if (canDelete) {
            aksiHtml += `
              <form method="POST" action="${escapeHtml(d.delete_url)}" class="d-inline" onsubmit="return confirm('Hapus dokumen ${escapeHtml(d.nama_dokumen)}?')">
                <input type="hidden" name="_token" value="${csrfToken}">
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="di-row-btn di-row-btn-icon text-danger" title="Hapus"><i class="bi bi-trash"></i></button>
              </form>`;
          }
          if (!aksiHtml) {
            aksiHtml = '<span class="text-muted small">-</span>';
          }

          return `
            <tr>
              ${checkTd}
              <td class="text-center di-num text-muted">${i + 1}</td>
              <td>
                <div class="fw-semibold" style="color: #0f172a;">${escapeHtml(d.nama_dokumen)}</div>
                <div class="small text-muted di-num">${escapeHtml(d.no_dokumen)}</div>
              </td>
              <td>${fileHtml}</td>
              <td>
                <div>${escapeHtml(d.jenis_dokumen)}</div>
                <div class="small text-muted">${escapeHtml(d.menu_referensi)}</div>
              </td>
              <td class="text-center"><span class="di-doc-chip">${escapeHtml(d.status_dokumen)}</span></td>
              <td class="text-nowrap text-muted di-num">${escapeHtml(d.tanggal)}</td>
              <td class="text-end text-nowrap"><div class="d-inline-flex gap-1">${aksiHtml}</div></td>
            </tr>`;
        }).join('');

        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      });

      selectAllEl?.addEventListener('change', function () {
        document.querySelectorAll('.dokumen-internal-checkbox').forEach(function (cb) {
          cb.checked = selectAllEl.checked;
        });
      });

      document.getElementById('bulkDeleteDokumenButton')?.addEventListener('click', function () {
        const selectedIds = Array.from(document.querySelectorAll('.dokumen-internal-checkbox:checked')).map(cb => cb.value);
        if (!selectedIds.length) {
          window.alert('Pilih minimal satu dokumen untuk dihapus.');
          return;
        }
        if (!window.confirm(`Yakin ingin menghapus ${selectedIds.length} dokumen yang dipilih?`)) {
          return;
        }
        const container = document.getElementById('bulkDeleteDokumenIds');
        container.replaceChildren();
        selectedIds.forEach(function (id) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'dokumen_ids[]';
          input.value = id;
          container.appendChild(input);
        });
        document.getElementById('bulkDeleteDokumenForm').submit();
      });
    })();
  </script>
@endpush
