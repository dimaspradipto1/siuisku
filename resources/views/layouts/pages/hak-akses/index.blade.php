@extends('layouts.dashboard.template')

@section('content')
  @php
    $activeTab = request('tab', 'roles');
  @endphp

  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Hak Akses &amp; Role (OTK)</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Home</a>
            <span class="breadcrumb-item">Pengaturan</span>
            <span class="breadcrumb-item active">Hak Akses</span>
          </nav>
        </div>
        <div class="page-header-actions d-flex gap-2">
          <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPlottingRole">
            <i class="bi bi-person-plus me-1"></i> Plotting Role User
          </button>
          <a href="{{ route('hak-akses.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Role
          </a>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Terjadi kesalahan input:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item" role="presentation">
          <button
            class="nav-link {{ ! in_array($activeTab, ['plotting', 'import-otk'], true) ? 'active' : '' }}"
            id="tab-roles"
            data-bs-toggle="tab"
            data-bs-target="#pane-roles"
            type="button"
            role="tab"
          >
            <i class="bi bi-shield-lock me-1"></i> Master Role &amp; Matrix Permission
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button
            class="nav-link {{ $activeTab === 'plotting' ? 'active' : '' }}"
            id="tab-plotting"
            data-bs-toggle="tab"
            data-bs-target="#pane-plotting"
            type="button"
            role="tab"
          >
            <i class="bi bi-diagram-3 me-1"></i> Plotting Role User (OTK)
            <span class="badge bg-primary-subtle text-primary ms-1">{{ count($otkMatrix['rows']) }}</span>
          </button>
        </li>
        <li class="nav-item" role="presentation">
          <button
            class="nav-link {{ $activeTab === 'import-otk' ? 'active' : '' }}"
            id="tab-import-otk"
            data-bs-toggle="tab"
            data-bs-target="#pane-import-otk"
            type="button"
            role="tab"
          >
            <i class="bi bi-file-earmark-excel me-1"></i> Import OTK (Excel)
          </button>
        </li>
      </ul>

      <div class="tab-content">
        <!-- Tab 1: Master Role -->
        <div class="tab-pane fade {{ ! in_array($activeTab, ['plotting', 'import-otk'], true) ? 'show active' : '' }}" id="pane-roles" role="tabpanel">
          <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
              <h5 class="card-title mb-0">Daftar Role Hak Akses</h5>
              <span class="badge bg-primary-subtle text-primary">{{ $roles->count() }} Role</span>
            </div>
            <div class="card-body">
              <div class="table-responsive hak-akses-table-wrap">
                {!! $dataTable->table() !!}
              </div>
            </div>
          </div>
        </div>

        <!-- Tab 2: Plotting Role User (OTK) — Matriks SIM Kinerja -->
        <div class="tab-pane fade {{ $activeTab === 'plotting' ? 'show active' : '' }}" id="pane-plotting" role="tabpanel">
          @include('layouts.pages.hak-akses.partials.otk-matrix')
        </div>

        <!-- Tab 3: Import OTK (Excel) -->
        <div class="tab-pane fade {{ $activeTab === 'import-otk' ? 'show active' : '' }}" id="pane-import-otk" role="tabpanel">
          <div class="row g-3">
            <div class="col-lg-7">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent py-3 d-flex align-items-center justify-content-between">
                  <div>
                    <h6 class="mb-0 fw-bold"><i class="bi bi-cloud-arrow-up text-primary me-1"></i> Unggah File OTK Terbaru (Excel / CSV)</h6>
                    <small class="text-muted">Otomatis menyinkronkan Unit Kerja, Jabatan Struktural, Role Hak Akses, dan profil Pegawai.</small>
                  </div>
                </div>
                <div class="card-body">
                  <form action="{{ route('hak-akses.otk.import') }}" method="POST" enctype="multipart/form-data" data-confirm="Jalankan sinkronisasi struktur OTK dari file Excel ini? Pastikan file sudah sesuai template." data-confirm-title="Konfirmasi Import OTK" data-confirm-btn="Ya, Proses Import" data-confirm-type="primary">
                    @csrf
                    <div class="mb-3">
                      <label for="otkExcelFile" class="form-label small fw-semibold mb-1">Pilih File Excel OTK <span class="text-danger">*</span></label>
                      <input type="file" name="file" id="otkExcelFile" class="form-control" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
                      <div class="form-text" style="font-size: 11.5px;">Mendukung semua format Excel: <code>.xlsx</code>, <code>.xls</code>, <code>.xlsm</code>, <code>.ods</code>, dan <code>.csv</code> (maks. 10 MB).</div>
                    </div>

                    <div class="mb-3">
                      <label class="form-label small fw-semibold mb-2">Mode Sinkronisasi OTK <span class="text-danger">*</span></label>
                      <div class="border rounded-3 p-3 mb-2 bg-light">
                        <div class="form-check mb-0">
                          <input class="form-check-input" type="radio" name="mode" id="otkModeMerge" value="merge" checked>
                          <label class="form-check-label" for="otkModeMerge">
                            <span class="fw-semibold">Update &amp; Tambah (Aman — Rekomendasi)</span>
                            <div class="text-muted small">Memperbarui unit kerja, jabatan struktural, dan role khusus pegawai yang ada di dalam file Excel tanpa menghapus plotting pegawai lainnya.</div>
                          </label>
                        </div>
                      </div>
                      <div class="border border-warning-subtle rounded-3 p-3 bg-warning-subtle bg-opacity-25">
                        <div class="form-check mb-0">
                          <input class="form-check-input" type="radio" name="mode" id="otkModeFull" value="full_sync">
                          <label class="form-check-label" for="otkModeFull">
                            <span class="fw-semibold text-warning-emphasis">Sinkronisasi Penuh OTK Baru (Full Sync)</span>
                            <div class="text-muted small">Mengganti seluruh plotting jabatan struktural lama agar 100% mengikuti OTK baru. Role <strong>Super Admin</strong>, <strong>Staff</strong>, <strong>Dosen</strong>, serta akun inti (<code>superadmin</code>, <code>admin</code>, <code>dimas</code>, <code>rusdi</code>) tetap diproteksi.</div>
                          </label>
                        </div>
                      </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                      <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-upload me-1"></i> Proses Import &amp; Sinkronkan OTK
                      </button>
                      <a href="{{ route('hak-akses.otk.template') }}" class="btn btn-outline-success btn-sm px-3">
                        <i class="bi bi-file-earmark-excel me-1"></i> Unduh Template OTK (.xlsx)
                      </a>
                    </div>
                  </form>
                </div>
              </div>
            </div>

            <div class="col-lg-5">
              <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent py-3">
                  <h6 class="mb-0 fw-bold"><i class="bi bi-journal-check text-success me-1"></i> Panduan Format Template OTK</h6>
                </div>
                <div class="card-body small">
                  <ul class="ps-3 mb-3 text-muted" style="line-height: 1.6;">
                    <li><strong>Username / NUP / Nama Pegawai</strong>: boleh diisi username, NUP, atau nama pegawai (otomatis dicocokkan tanpa gelar).</li>
                    <li><strong>Unit Kerja (OTK)</strong>: nama atau kode unit. Jika ada unit baru di OTK terbaru, sistem <strong>otomatis menambahkannya</strong>.</li>
                    <li><strong>Jabatan Struktural (OTK)</strong>: nama atau kode jabatan. Jabatan baru otomatis ditambahkan ke master.</li>
                    <li><strong>Role Hak Akses</strong>: bisa multi-role dipisah koma (mis. <code>Staff, Kepala Bidang</code>). Jika dikosongkan, otomatis dipetakan dari Jabatan Struktural.</li>
                    <li>Template memiliki sheet <strong>Referensi Kode</strong> berisi daftar lengkap Role, Unit Kerja, dan Jabatan Struktural aktif.</li>
                  </ul>

                  <div class="fw-semibold mb-1">Daftar Kode Role Aktif:</div>
                  <div class="d-flex flex-wrap gap-1">
                    @foreach ($roles as $r)
                      <span class="badge bg-light text-dark border" style="font-size: 10.5px;"><code>{{ $r->kode }}</code> — {{ $r->nama }}</span>
                    @endforeach
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Modal Plotting Role User -->
  <div class="modal fade" id="modalPlottingRole" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('hak-akses.plotting.store') }}" method="POST">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Plotting Role User (OTK)</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label">Pengguna <span class="text-danger">*</span></label>
                <select name="user_id" class="form-select select2" data-placeholder="Pilih pengguna..." required>
                  <option value="">Pilih pengguna...</option>
                  @foreach ($users as $u)
                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->username }})</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Modul <span class="text-danger">*</span></label>
                <select name="modul_id" class="form-select" required>
                  @foreach ($modules as $mod)
                    <option value="{{ $mod->id }}" {{ $mod->kode === 'simpeg' ? 'selected' : '' }}>
                      {{ $mod->nama }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-6">
                <label class="form-label">Role Hak Akses <span class="text-danger">*</span></label>
                <select name="role_ids[]" class="form-select select2" multiple data-placeholder="Pilih satu atau lebih role..." required>
                  @foreach ($roles as $r)
                    <option value="{{ $r->id }}">{{ $r->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Unit Kerja (OTK)</label>
                <select name="unit_kerja_id" class="form-select select2" data-placeholder="Pilih unit kerja...">
                  <option value="">Universitas Ibnu Sina (Default)</option>
                  @foreach ($unitKerjas as $unit)
                    <option value="{{ $unit->id }}">[{{ $unit->kode }}] {{ $unit->nama }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Jenis Jabatan Struktural (OTK)</label>
                <select name="jenis_jabatan_struktural_id" class="form-select select2" data-placeholder="-- Opsional --">
                  <option value="">-- Opsional --</option>
                  @foreach ($jabatans as $jab)
                    <option value="{{ $jab->id }}">[{{ $jab->kode }}] {{ $jab->nama }}</option>
                  @endforeach
                </select>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Plotting</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('style')
  <style>
    .hak-akses-table-wrap,
    .hak-akses-table-wrap .dt-container,
    #roles-table,
    #roles-table th,
    #roles-table td,
    #roles-table code,
    #roles-table .badge {
      font-size: 11px !important;
    }

    #roles-table th,
    #roles-table td {
      padding: 0.45rem 0.6rem;
      white-space: nowrap;
    }

    /* === OTK Matrix (SIM Kinerja Style) === */
    .otk-title-text {
      font-size: 15px;
      letter-spacing: 0.02em;
      color: #111827;
    }
    .otk-subtitle-text {
      font-size: 13.5px;
      letter-spacing: 0.02em;
      color: #1f2937;
    }
    .otk-edit-title-btn {
      position: absolute;
      top: 0;
      right: 0;
      width: 32px;
      height: 32px;
      padding: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .otk-table-scroll-wrap {
      cursor: grab;
      user-select: none;
    }
    .otk-table-scroll-wrap.is-panning {
      cursor: grabbing;
    }
    .otk-matrix-table {
      font-size: 11.5px;
      border-color: #d1d5db;
    }
    .otk-matrix-table thead th {
      background-color: #93c47d !important;
      color: #111827 !important;
      font-weight: 700;
      font-size: 11px;
      letter-spacing: 0.02em;
      padding: 0.55rem 0.5rem;
      border-color: #7eb266 !important;
      vertical-align: middle;
    }
    .otk-matrix-table td {
      padding: 0.36rem 0.5rem;
      border-color: #e5e7eb;
      vertical-align: middle;
      background-color: #ffffff;
    }
    .otk-merged-cell {
      background-color: #fafcfb !important;
      font-size: 10.5px;
      line-height: 1.35;
      color: #1f2937;
    }
    .otk-inline-jabatan {
      min-height: 20px;
      padding: 2px 4px;
      border-radius: 4px;
      cursor: text;
      user-select: text;
      transition: background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .otk-inline-jabatan:hover {
      background-color: #f3f4f6;
    }
    .otk-inline-jabatan:focus {
      outline: none;
      background-color: #eff6ff;
      box-shadow: inset 0 0 0 1.5px #3b82f6;
    }
    .otk-drag-handle {
      color: #9ca3af;
      cursor: grab;
      padding: 2px 3px;
      border-radius: 4px;
      display: inline-flex;
      align-items: center;
      font-size: 14px;
    }
    .otk-drag-handle:hover {
      color: #374151;
      background-color: #f3f4f6;
    }
    .otk-drag-handle:active {
      cursor: grabbing;
    }
    .otk-user-trigger {
      background: transparent;
      border: 0;
      padding: 2px 5px;
      border-radius: 4px;
      font-size: 11.5px;
      color: #111827;
      max-width: 100%;
      transition: background-color 0.15s ease;
    }
    .otk-user-trigger:hover {
      background-color: #ecfdf5;
      color: #065f46;
    }
    .otk-mini-btn {
      width: 22px;
      height: 22px;
      padding: 0;
      border: 1px solid #e5e7eb;
      border-radius: 4px;
      background-color: #ffffff;
      color: #6b7280;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      transition: all 0.15s ease;
    }
    .otk-mini-btn:hover {
      background-color: #f3f4f6;
      color: #111827;
      border-color: #cbd5e1;
    }
    .otk-mini-btn-danger:hover {
      background-color: #fef2f2;
      color: #dc2626;
      border-color: #fecaca;
    }
    .otk-row.is-dragging {
      opacity: 0.45;
      background-color: #dbeafe !important;
    }
    .otk-row.is-drop-before td.otk-jabatan-cell,
    .otk-row.is-drop-before td.otk-nama-cell {
      border-top: 2.5px solid #16a34a !important;
    }
    .otk-row.is-drop-after td.otk-jabatan-cell,
    .otk-row.is-drop-after td.otk-nama-cell {
      border-bottom: 2.5px solid #16a34a !important;
    }

    @media print {
      .sidebar, .topbar, .page-header, .nav-tabs, .no-print, .alert, footer {
        display: none !important;
      }
      .main, .main-content {
        margin: 0 !important;
        padding: 0 !important;
      }
      .otk-sheet-card {
        box-shadow: none !important;
        border: 0 !important;
      }
      .otk-matrix-table thead th {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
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
    (function () {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const tbody = document.getElementById('otkMatrixBody');
      const scrollWrap = document.getElementById('otkTableScrollWrap');
      const statusBadge = document.getElementById('otkAutoSaveBadge');
      if (!tbody) return;

      const routes = {
        store: @json(route('hak-akses.otk.rows.store')),
        reorder: @json(route('hak-akses.otk.reorder')),
        updateBase: @json(url('hak-akses/otk/rows')),
      };

      let saveTimer = null;
      function showStatus(text, isSaving = false) {
        if (!statusBadge) return;
        statusBadge.classList.remove('d-none', 'bg-success-subtle', 'text-success', 'border-success-subtle', 'bg-warning-subtle', 'text-warning-emphasis', 'border-warning-subtle', 'bg-danger-subtle', 'text-danger', 'border-danger-subtle');
        if (isSaving) {
          statusBadge.classList.add('bg-warning-subtle', 'text-warning-emphasis', 'border-warning-subtle');
          statusBadge.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i><span>' + text + '</span>';
        } else {
          statusBadge.classList.add('bg-success-subtle', 'text-success', 'border-success-subtle');
          statusBadge.innerHTML = '<i class="bi bi-check2-circle me-1"></i><span>' + text + '</span>';
          clearTimeout(saveTimer);
          saveTimer = setTimeout(() => statusBadge.classList.add('d-none'), 2600);
        }
      }

      function updateStats(stats) {
        if (!stats) return;
        const elAktif = document.getElementById('otkStatAktif');
        const elAtasan = document.getElementById('otkStatAtasan');
        const elBelum = document.getElementById('otkStatBelum');
        if (elAktif) elAktif.textContent = stats.aktif;
        if (elAtasan) elAtasan.textContent = stats.atasan;
        if (elBelum) elBelum.textContent = stats.belum;
      }

      async function apiFetch(url, method, payload) {
        showStatus('Menyimpan...', true);
        const res = await fetch(url, {
          method,
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
          },
          body: payload ? JSON.stringify(payload) : undefined,
        });
        if (!res.ok) {
          showStatus('Gagal menyimpan', false);
          throw new Error('HTTP ' + res.status);
        }
        const data = await res.json();
        if (data.stats) updateStats(data.stats);
        showStatus(data.message || 'Tersimpan otomatis', false);
        return data;
      }

      // 1. Live Search Filter
      const searchInput = document.getElementById('otkSearchInput');
      searchInput?.addEventListener('input', function () {
        const q = (this.value || '').trim().toLowerCase();
        const rows = tbody.querySelectorAll('tr.otk-row');
        const mergedCells = tbody.querySelectorAll('td.otk-merged-cell');

        if (!q) {
          rows.forEach((tr) => tr.classList.remove('d-none'));
          mergedCells.forEach((td) => td.classList.remove('d-none'));
          return;
        }

        // Saat pencarian aktif, sembunyikan sementara kolom merged agar baris hasil tetap rapi
        mergedCells.forEach((td) => td.classList.add('d-none'));
        rows.forEach((tr) => {
          const hay = tr.getAttribute('data-search') || '';
          tr.classList.toggle('d-none', !hay.includes(q));
        });
      });

      // 2. Tombol Upload SK OTK -> pindah ke tab Import OTK
      document.getElementById('btnOtkGoImport')?.addEventListener('click', function () {
        const tabBtn = document.getElementById('tab-import-otk');
        if (tabBtn && window.bootstrap?.Tab) {
          window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        } else {
          window.location.href = @json(route('hak-akses.index', ['tab' => 'import-otk']));
        }
      });

      // 3. Tombol Cetak
      document.getElementById('btnOtkPrint')?.addEventListener('click', function () {
        window.print();
      });

      // 4. Inline Edit Jabatan (Auto-Save saat blur / Enter)
      tbody.addEventListener('keydown', function (e) {
        const el = e.target.closest('.otk-inline-jabatan');
        if (!el) return;
        if (e.key === 'Enter') {
          e.preventDefault();
          el.blur();
        } else if (e.key === 'Escape') {
          el.textContent = el.getAttribute('data-original') || '';
          el.blur();
        }
      });

      tbody.addEventListener('focusout', async function (e) {
        const el = e.target.closest('.otk-inline-jabatan');
        if (!el) return;
        const id = el.getAttribute('data-id');
        const original = (el.getAttribute('data-original') || '').trim();
        const nextVal = (el.textContent || '').trim();
        if (!nextVal) {
          el.textContent = original;
          return;
        }
        if (nextVal === original) return;
        try {
          await apiFetch(`${routes.updateBase}/${id}`, 'PATCH', { jabatan_label: nextVal });
          el.setAttribute('data-original', nextVal);
        } catch (_) {
          el.textContent = original;
        }
      });

      // 5. Klik Nama Pegawai -> Modal pilih pegawai (Auto-Save)
      const assignModalEl = document.getElementById('modalAssignOtkUser');
      const assignRowIdInput = document.getElementById('assignOtkRowId');
      const assignJabatanEl = document.getElementById('assignOtkJabatanLabel');
      const assignSelect = document.getElementById('assignOtkUserSelect');

      tbody.addEventListener('click', function (e) {
        const trigger = e.target.closest('.otk-user-trigger');
        if (!trigger || !assignModalEl) return;
        assignRowIdInput.value = trigger.getAttribute('data-id') || '';
        assignJabatanEl.textContent = 'Jabatan: ' + (trigger.getAttribute('data-jabatan') || '-');
        const currentUid = trigger.getAttribute('data-user-id') || '';
        assignSelect.value = currentUid;
        if (window.jQuery && window.jQuery(assignSelect).data('select2')) {
          window.jQuery(assignSelect).val(currentUid).trigger('change');
        }
        window.bootstrap.Modal.getOrCreateInstance(assignModalEl).show();
      });

      document.getElementById('btnSaveAssignOtkUser')?.addEventListener('click', async function () {
        const id = assignRowIdInput.value;
        const uid = assignSelect.value || null;
        if (!id) return;
        try {
          await apiFetch(`${routes.updateBase}/${id}`, 'PATCH', { user_id: uid ? Number(uid) : null });
          const trigger = tbody.querySelector(`.otk-user-trigger[data-id="${id}"]`);
          if (trigger) {
            trigger.setAttribute('data-user-id', uid || '');
            const selectedText = assignSelect.options[assignSelect.selectedIndex]?.text || '';
            const nameSpan = trigger.querySelector('.otk-user-name');
            if (nameSpan) {
              if (uid) {
                nameSpan.textContent = selectedText;
                nameSpan.classList.remove('text-muted', 'fst-italic');
              } else {
                nameSpan.textContent = '— Belum diatur —';
                nameSpan.classList.add('text-muted', 'fst-italic');
              }
            }
          }
          window.bootstrap.Modal.getOrCreateInstance(assignModalEl).hide();
        } catch (_) {}
      });

      // 6. Tombol ↑ / ↓ / + / 🗑 (Auto-Save)
      tbody.addEventListener('click', async function (e) {
        const moveBtn = e.target.closest('.otk-btn-move');
        if (moveBtn) {
          const id = moveBtn.getAttribute('data-id');
          const dir = moveBtn.getAttribute('data-dir');
          try {
            const res = await apiFetch(`${routes.updateBase}/${id}/move`, 'POST', { direction: dir });
            if (res.ok) window.location.href = @json(route('hak-akses.index', ['tab' => 'plotting']));
          } catch (_) {}
          return;
        }

        const insertBtn = e.target.closest('.otk-btn-insert');
        if (insertBtn) {
          const afterId = insertBtn.getAttribute('data-id');
          try {
            await apiFetch(routes.store, 'POST', { after_id: Number(afterId), jabatan_label: 'Jabatan Baru' });
            window.location.href = @json(route('hak-akses.index', ['tab' => 'plotting']));
          } catch (_) {}
          return;
        }

        const delBtn = e.target.closest('.otk-btn-delete');
        if (delBtn) {
          const id = delBtn.getAttribute('data-id');
          const label = delBtn.getAttribute('data-label') || 'baris ini';
          if (!window.confirm(`Hapus posisi "${label}" dari daftar OTK?`)) return;
          try {
            await apiFetch(`${routes.updateBase}/${id}`, 'DELETE');
            window.location.href = @json(route('hak-akses.index', ['tab' => 'plotting']));
          } catch (_) {}
        }
      });

      // 7. Drag & Drop Baris + Auto-Scroll Halus + Auto-Save
      let draggedRow = null;
      let autoScrollRaf = null;
      let lastPointerY = 0;

      function startAutoScrollLoop() {
        if (autoScrollRaf) return;
        const step = () => {
          if (!draggedRow) {
            autoScrollRaf = null;
            return;
          }
          const edge = 95;
          const vh = window.innerHeight;
          if (lastPointerY < edge) {
            const intensity = Math.max(4, Math.round(((edge - lastPointerY) / edge) * 20));
            window.scrollBy(0, -intensity);
          } else if (lastPointerY > vh - edge) {
            const intensity = Math.max(4, Math.round(((lastPointerY - (vh - edge)) / edge) * 20));
            window.scrollBy(0, intensity);
          }
          autoScrollRaf = requestAnimationFrame(step);
        };
        autoScrollRaf = requestAnimationFrame(step);
      }

      tbody.addEventListener('mousedown', function (e) {
        const handle = e.target.closest('.otk-drag-handle');
        const tr = e.target.closest('tr.otk-row');
        if (tr) tr.setAttribute('draggable', handle ? 'true' : 'false');
      });

      tbody.addEventListener('dragstart', function (e) {
        const tr = e.target.closest('tr.otk-row');
        if (!tr || tr.getAttribute('draggable') !== 'true') {
          e.preventDefault();
          return;
        }
        draggedRow = tr;
        tr.classList.add('is-dragging');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', tr.getAttribute('data-id') || '');
        startAutoScrollLoop();
      });

      tbody.addEventListener('dragover', function (e) {
        if (!draggedRow) return;
        e.preventDefault();
        lastPointerY = e.clientY;
        const target = e.target.closest('tr.otk-row');
        tbody.querySelectorAll('tr.otk-row.is-drop-before, tr.otk-row.is-drop-after').forEach((r) => {
          r.classList.remove('is-drop-before', 'is-drop-after');
        });
        if (!target || target === draggedRow) return;
        const rect = target.getBoundingClientRect();
        const isAfter = e.clientY > rect.top + rect.height / 2;
        target.classList.add(isAfter ? 'is-drop-after' : 'is-drop-before');
      });

      tbody.addEventListener('drop', async function (e) {
        if (!draggedRow) return;
        e.preventDefault();
        const target = e.target.closest('tr.otk-row');
        if (!target || target === draggedRow) return;

        const rect = target.getBoundingClientRect();
        const isAfter = e.clientY > rect.top + rect.height / 2;
        if (isAfter) {
          target.after(draggedRow);
        } else {
          target.before(draggedRow);
        }

        // Ambil urutan ID terbaru & metadata section tujuan
        const orderedIds = Array.from(tbody.querySelectorAll('tr.otk-row'))
          .map((r) => Number(r.getAttribute('data-id')))
          .filter((n) => n > 0);

        const movedMeta = {
          id: Number(draggedRow.getAttribute('data-id')),
          group_no: Number(target.getAttribute('data-group-no')),
          unit_label: target.getAttribute('data-unit-label') || '',
          tanggung_jawab: target.getAttribute('data-tanggung-jawab') || '',
          koordinasi: target.getAttribute('data-koordinasi') || '',
          unsur_pelaksana: target.getAttribute('data-unsur-pelaksana') || '',
        };

        try {
          await apiFetch(routes.reorder, 'POST', { ordered_ids: orderedIds, moved: movedMeta });
          window.location.href = @json(route('hak-akses.index', ['tab' => 'plotting']));
        } catch (_) {}
      });

      tbody.addEventListener('dragend', function () {
        if (draggedRow) {
          draggedRow.classList.remove('is-dragging');
          draggedRow.setAttribute('draggable', 'false');
        }
        draggedRow = null;
        tbody.querySelectorAll('tr.otk-row.is-drop-before, tr.otk-row.is-drop-after').forEach((r) => {
          r.classList.remove('is-drop-before', 'is-drop-after');
        });
      });

      // 8. Drag-to-Scroll Horizontal pada Tabel (tanpa mengganggu klik / drag baris)
      if (scrollWrap) {
        let isPanning = false;
        let panStartX = 0;
        let panScrollLeft = 0;

        scrollWrap.addEventListener('mousedown', function (e) {
          if (e.target.closest('.otk-drag-handle, .otk-inline-jabatan, .otk-user-trigger, button, input, select, a')) {
            return;
          }
          if (scrollWrap.scrollWidth <= scrollWrap.clientWidth) return;
          isPanning = true;
          panStartX = e.pageX - scrollWrap.offsetLeft;
          panScrollLeft = scrollWrap.scrollLeft;
          scrollWrap.classList.add('is-panning');
        });

        window.addEventListener('mousemove', function (e) {
          if (!isPanning) return;
          e.preventDefault();
          const x = e.pageX - scrollWrap.offsetLeft;
          scrollWrap.scrollLeft = panScrollLeft - (x - panStartX);
        });

        window.addEventListener('mouseup', function () {
          if (!isPanning) return;
          isPanning = false;
          scrollWrap.classList.remove('is-panning');
        });
      }
    })();
  </script>
@endpush
