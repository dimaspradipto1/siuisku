@extends('layouts.dashboard.template')

@push('style')
  <style>
    .di-shell {
      --di-ink: #0f172a;
      --di-muted: #64748b;
      --di-border: #e2e8f0;
      --di-subtle: #f8fafc;
      --di-brand: #1e3a8a;
    }

    .di-num {
      font-variant-numeric: tabular-nums;
    }

    .di-card {
      background: #ffffff;
      border: 1px solid var(--di-border);
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
      overflow: hidden;
    }

    .di-table {
      font-size: 12.5px;
      margin-bottom: 0;
    }

    .di-table thead th {
      background: var(--di-subtle);
      color: #475569;
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      border-bottom: 1px solid var(--di-border);
      padding: 0.7rem 0.75rem;
      white-space: nowrap;
    }

    .di-table tbody td {
      padding: 0.75rem;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
      color: var(--di-ink);
    }

    .di-table tbody tr:hover {
      background-color: #f8fafc;
    }

    .di-tag {
      display: inline-flex;
      align-items: center;
      padding: 0.18rem 0.5rem;
      font-size: 11px;
      font-weight: 600;
      border-radius: 6px;
      background: #f1f5f9;
      color: #334155;
      border: 1px solid #e2e8f0;
      line-height: 1.3;
    }

    .di-tag-primary {
      background: #eff6ff;
      color: #1d4ed8;
      border-color: #bfdbfe;
    }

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
            <a href="{{ route('dokumen-internal.export-zip', request()->only(['jenis_dokumen', 'menu_referensi', 'status_dokumen'])) }}" class="btn btn-outline-success btn-sm px-3">
              <i class="bi bi-file-earmark-zip me-1"></i>Export Semua (ZIP + Excel)
            </a>
          @endif
          @if ($canCreate)
            <a href="{{ route('dokumen-internal.create') }}" class="btn btn-primary btn-sm px-3">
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

      <div class="di-card mb-3">
        <div class="p-3">
          <form method="GET" action="{{ route('dokumen-internal.index') }}" class="row g-3 align-items-end">
            <div class="col-12 col-md-4">
              <label for="filterJenisDokumen" class="form-label small fw-semibold text-muted mb-1">Jenis Dokumen</label>
              <select id="filterJenisDokumen" name="jenis_dokumen" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Jenis Dokumen</option>
                @foreach ($jenisDokumenOptions as $jenisDokumen)
                  <option value="{{ $jenisDokumen }}" @selected($selectedJenisDokumen === $jenisDokumen)>{{ $jenisDokumen }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label for="filterMenuReferensi" class="form-label small fw-semibold text-muted mb-1">Menu Referensi</label>
              <select id="filterMenuReferensi" name="menu_referensi" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Menu Referensi</option>
                @foreach ($menuReferensiOptions as $menuReferensi)
                  <option value="{{ $menuReferensi }}" @selected($selectedMenuReferensi === $menuReferensi)>{{ $menuReferensi }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-3">
              <label for="filterStatusDokumen" class="form-label small fw-semibold text-muted mb-1">Status Dokumen</label>
              <select id="filterStatusDokumen" name="status_dokumen" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">Semua Status Dokumen</option>
                @foreach ($statusDokumenOptions as $statusDokumen)
                  <option value="{{ $statusDokumen }}" @selected($selectedStatusDokumen === $statusDokumen)>{{ $statusDokumen }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-1">
              <a href="{{ route('dokumen-internal.index') }}" class="btn btn-outline-secondary btn-sm w-100" title="Reset Filter">
                <i class="bi bi-arrow-counterclockwise"></i>
              </a>
            </div>
          </form>
        </div>
      </div>

      <section class="di-card">
        <div class="px-3 py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: #e2e8f0 !important;">
          <div>
            <h5 class="mb-0 fw-bold" style="font-size: 0.95rem; color: #0f172a;">Daftar Dokumen Internal</h5>
            <div class="small text-muted">Dikelompokkan per pegawai. Klik tombol <strong>Detail</strong> untuk melihat seluruh dokumen yang diunggah.</div>
          </div>
          <span class="di-tag di-tag-primary di-num">{{ $groupedUploaders->count() }} Pegawai</span>
        </div>
        <div class="p-3">
          <div class="table-responsive">
            <table id="dokumenGroupedTable" class="table di-table w-100">
              <thead>
                <tr>
                  <th style="width: 44px;" class="text-center">No</th>
                  <th>Pegawai / Pengunggah</th>
                  <th class="text-center" style="width: 130px;">Jumlah Dokumen</th>
                  <th>Daftar Dokumen</th>
                  <th class="text-nowrap" style="width: 140px;">Terakhir Upload</th>
                  <th class="text-center" style="width: 120px;">Aksi</th>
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
                  @endphp
                  <tr>
                    <td class="text-center di-num text-muted">{{ $idx + 1 }}</td>
                    <td>
                      <div class="fw-semibold" style="color: #0f172a;">{{ $group->nama }}</div>
                      <div class="small text-muted di-num">{{ $group->nip }} · {{ $group->unit }}</div>
                    </td>
                    <td class="text-center">
                      <span class="di-tag di-tag-primary di-num">{{ $group->total }} dokumen</span>
                    </td>
                    <td>
                      <div class="d-flex flex-wrap gap-1">
                        @foreach ($group->docs->take(5) as $d)
                          <span class="di-tag">{{ $d->nama_dokumen }}</span>
                        @endforeach
                        @if ($group->total > 5)
                          <span class="di-tag di-num">+{{ $group->total - 5 }} lainnya</span>
                        @endif
                      </div>
                    </td>
                    <td class="text-nowrap text-muted di-num" data-order="{{ $group->latest_date?->format('Y-m-d H:i:s') }}">
                      {{ $group->latest_date?->locale('id')->translatedFormat('d M Y') ?: '-' }}
                    </td>
                    <td class="text-center text-nowrap">
                      @php
                        $zipUrl = route('dokumen-internal.export-zip', array_filter(array_merge(
                            request()->only(['jenis_dokumen', 'menu_referensi', 'status_dokumen']),
                            ['pegawai_id' => $group->pegawai_id, 'user_id' => $group->user_id]
                        )));
                      @endphp
                      <div class="d-inline-flex gap-1">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-view-uploader-docs"
                                data-nama="{{ $group->nama }}"
                                data-nip="{{ $group->nip }}"
                                data-unit="{{ $group->unit }}"
                                data-zip-url="{{ $zipUrl }}"
                                data-docs='@json($docsPayload)'>
                          <i class="bi bi-eye me-1"></i>Detail
                        </button>
                        <a href="{{ $zipUrl }}" class="btn btn-sm btn-outline-success" title="Unduh Semua File Pegawai (ZIP + Excel)">
                          <i class="bi bi-file-earmark-zip"></i>
                        </a>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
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
            <div style="font-size: 11px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: #1e3a8a;">Detail Dokumen Internal</div>
            <h5 class="mb-0 fw-bold mt-1" style="font-size: 1.1rem; color: #0f172a;" id="diModalNama">-</h5>
            <div class="small text-muted di-num mt-1" id="diModalMeta">-</div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="#" id="diModalZipBtn" class="btn btn-outline-success btn-sm d-none">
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
                    <th>File</th>
                    <th>Jenis &amp; Referensi</th>
                    <th class="text-center">Status</th>
                    <th>Tanggal Upload</th>
                    <th class="text-center" style="width: 120px;">Aksi</th>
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
                <button type="button" id="diPreviewClose" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 11.5px;">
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
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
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
              search: 'Cari Pegawai / Dokumen:',
              lengthMenu: 'Tampilkan _MENU_ data',
              info: 'Menampilkan _START_–_END_ dari _TOTAL_ pegawai',
              infoEmpty: 'Belum ada dokumen internal',
              zeroRecords: 'Tidak ada data dokumen yang cocok',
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
            ? `<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none d-inline-flex align-items-center gap-1 fw-semibold btn-preview-dokumen-file" data-file-url="${escapeHtml(d.file_url)}" data-file-name="${escapeHtml(d.file_name || 'Lihat File')}"><i class="bi bi-file-earmark-text text-primary"></i><span>${escapeHtml(d.file_name || 'Lihat File')}</span></button>`
            : '<span class="text-muted">-</span>';

          let aksiHtml = '';
          if (canUpdate) {
            aksiHtml += `<a href="${escapeHtml(d.edit_url)}" class="btn btn-outline-secondary btn-sm" title="Ubah"><i class="bi bi-pencil"></i></a>`;
          }
          if (canDelete) {
            aksiHtml += `
              <form method="POST" action="${escapeHtml(d.delete_url)}" class="d-inline" onsubmit="return confirm('Hapus dokumen ${escapeHtml(d.nama_dokumen)}?')">
                <input type="hidden" name="_token" value="${csrfToken}">
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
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
              <td class="text-center"><span class="di-tag">${escapeHtml(d.status_dokumen)}</span></td>
              <td class="text-nowrap text-muted di-num">${escapeHtml(d.tanggal)}</td>
              <td class="text-center text-nowrap"><div class="d-inline-flex gap-1">${aksiHtml}</div></td>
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
