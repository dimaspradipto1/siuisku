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

    /* === OTK Matrix — Editorial Architectural Style (Anti-AI) === */
    .otk-sheet-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 20px 22px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .otk-sheet-header {
      display: grid;
      grid-template-columns: 1fr auto 1fr;
      align-items: center;
      gap: 12px;
      padding-bottom: 14px;
      margin-bottom: 14px;
      border-bottom: 1px solid #e2e8f0;
    }

    .otk-header-center {
      grid-column: 2;
      text-align: center;
    }

    .otk-header-right {
      grid-column: 3;
      justify-self: end;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .otk-title-text {
      font-size: 14.5px;
      font-weight: 700;
      letter-spacing: 0.03em;
      color: #0f172a;
      text-transform: uppercase;
    }

    .otk-subtitle-text {
      font-size: 12.5px;
      font-weight: 600;
      letter-spacing: 0.03em;
      color: #475569;
      text-transform: uppercase;
    }

    .otk-save-indicator {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 6px;
      font-size: 11px;
      font-weight: 600;
      background: #ecfdf5;
      color: #047857;
      border: 1px solid #a7f3d0;
      white-space: nowrap;
    }

    .otk-save-indicator.is-saving {
      background: #fffbeb;
      color: #b45309;
      border-color: #fde68a;
    }

    .otk-save-indicator.is-error {
      background: #fef2f2;
      color: #b91c1c;
      border-color: #fecaca;
    }

    .otk-icon-btn {
      width: 32px;
      height: 32px;
      border-radius: 8px;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #334155;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background-color 0.15s ease, border-color 0.15s ease;
    }

    .otk-icon-btn:hover {
      background: #f8fafc;
      border-color: #94a3b8;
      color: #0f172a;
    }

    /* 2-Column Split Toolbar (Left & Right) */
    .otk-toolbar-split {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px 16px;
      margin-bottom: 14px;
    }

    .otk-toolbar-left,
    .otk-toolbar-right {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
    }

    .otk-search-box {
      position: relative;
      width: 270px;
      max-width: 100%;
    }

    .otk-search-icon {
      position: absolute;
      left: 11px;
      top: 50%;
      transform: translateY(-50%);
      color: #64748b;
      font-size: 12.5px;
      pointer-events: none;
    }

    .otk-search-input {
      width: 100%;
      height: 34px;
      padding: 0 12px 0 32px;
      font-size: 12px;
      color: #0f172a;
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .otk-search-input:focus {
      outline: none;
      background: #ffffff;
      border-color: #1e3a8a;
      box-shadow: 0 0 0 2px rgba(30, 58, 138, 0.12);
    }

    .otk-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      height: 34px;
      padding: 0 12px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 600;
      line-height: 1;
      white-space: nowrap;
      cursor: pointer;
      border: 1px solid transparent;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .otk-btn-primary {
      background: #1e3a8a;
      color: #ffffff;
      border-color: #1e3a8a;
    }
    .otk-btn-primary:hover {
      background: #172554;
      border-color: #172554;
    }

    .otk-btn-emerald {
      background: #0f5132;
      color: #ffffff;
      border-color: #0f5132;
    }
    .otk-btn-emerald:hover {
      background: #0a3622;
      border-color: #0a3622;
    }

    .otk-btn-outline-teal {
      background: #ffffff;
      color: #0f766e;
      border-color: #99f6e4;
    }
    .otk-btn-outline-teal:hover {
      background: #f0fdfa;
      border-color: #0f766e;
    }

    .otk-btn-outline-danger {
      background: #ffffff;
      color: #b91c1c;
      border-color: #fecaca;
    }
    .otk-btn-outline-danger:hover {
      background: #fef2f2;
      border-color: #dc2626;
    }

    .otk-btn-outline-slate {
      background: #ffffff;
      color: #334155;
      border-color: #cbd5e1;
    }
    .otk-btn-outline-slate:hover {
      background: #f8fafc;
      border-color: #64748b;
      color: #0f172a;
    }

    .otk-multiselect-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding: 8px 12px;
      margin-bottom: 10px;
      border-radius: 8px;
      background: #eff6ff;
      border: 1px solid #bfdbfe;
      color: #1e3a8a;
      font-size: 12px;
    }

    .otk-btn-link {
      background: transparent;
      border: 0;
      padding: 0;
      font-size: 12px;
      font-weight: 600;
      color: #1d4ed8;
      text-decoration: underline;
      cursor: pointer;
    }

    /* Table */
    .otk-table-scroll-wrap {
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      cursor: grab;
      user-select: none;
    }
    .otk-table-scroll-wrap.is-panning {
      cursor: grabbing;
    }

    .otk-matrix-table {
      font-size: 11.5px;
      border-collapse: collapse;
      margin-bottom: 0;
    }

    .otk-matrix-table thead th {
      background-color: #93c47d !important;
      color: #0f172a !important;
      font-weight: 700;
      font-size: 11px;
      letter-spacing: 0.02em;
      padding: 0.6rem 0.55rem;
      border-color: #7eb266 !important;
      vertical-align: middle;
    }

    .otk-matrix-table td {
      padding: 0.36rem 0.5rem;
      border-color: #e2e8f0;
      vertical-align: middle;
      background-color: #ffffff;
    }

    .otk-merged-cell {
      background-color: #f8fafc !important;
      font-size: 10.5px;
      line-height: 1.38;
      color: #1e293b;
    }

    .otk-row.is-selected td.otk-jabatan-cell,
    .otk-row.is-selected td.otk-nama-cell {
      background-color: #eff6ff !important;
    }

    .otk-row.is-selected td.otk-jabatan-cell {
      box-shadow: inset 3px 0 0 #1d4ed8;
    }

    .otk-inline-jabatan {
      min-height: 20px;
      padding: 2px 5px;
      border-radius: 4px;
      cursor: text;
      user-select: text;
      color: #0f172a;
      transition: background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .otk-inline-jabatan:hover {
      background-color: #f1f5f9;
    }
    .otk-inline-jabatan:focus {
      outline: none;
      background-color: #ffffff;
      box-shadow: inset 0 0 0 1.5px #1e3a8a;
    }

    .otk-row-check {
      width: 14px;
      height: 14px;
      margin: 0;
      cursor: pointer;
      accent-color: #1e3a8a;
      flex-shrink: 0;
    }

    .otk-drag-handle {
      color: #94a3b8;
      cursor: grab;
      padding: 2px 2px;
      border-radius: 4px;
      display: inline-flex;
      align-items: center;
      font-size: 14px;
      flex-shrink: 0;
    }
    .otk-drag-handle:hover {
      color: #1e293b;
      background-color: #e2e8f0;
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
      color: #0f172a;
      max-width: 100%;
      cursor: pointer;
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
      border: 1px solid #e2e8f0;
      border-radius: 4px;
      background-color: #ffffff;
      color: #64748b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 11px;
      cursor: pointer;
      transition: all 0.15s ease;
    }
    .otk-mini-btn:hover {
      background-color: #f1f5f9;
      color: #0f172a;
      border-color: #cbd5e1;
    }
    .otk-mini-btn-danger:hover {
      background-color: #fef2f2;
      color: #dc2626;
      border-color: #fecaca;
    }

    .otk-row.is-dragging td.otk-jabatan-cell,
    .otk-row.is-dragging td.otk-nama-cell {
      opacity: 0.45;
      background-color: #dbeafe !important;
    }
    .otk-row.is-drop-before td.otk-jabatan-cell,
    .otk-row.is-drop-before td.otk-nama-cell {
      border-top: 2.5px solid #15803d !important;
    }
    .otk-row.is-drop-after td.otk-jabatan-cell,
    .otk-row.is-drop-after td.otk-nama-cell {
      border-bottom: 2.5px solid #15803d !important;
    }

    .otk-footer-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-top: 12px;
      padding-top: 10px;
      border-top: 1px solid #e2e8f0;
      font-size: 11.5px;
      color: #475569;
    }

    .otk-footer-metrics {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }

    .otk-metric-sep {
      color: #cbd5e1;
    }

    .otk-footer-hint {
      font-size: 11px;
      color: #64748b;
    }

    @media (max-width: 767.98px) {
      .otk-sheet-header {
        grid-template-columns: 1fr auto;
      }
      .otk-header-center {
        grid-column: 1;
        text-align: left;
      }
      .otk-header-right {
        grid-column: 2;
      }
      .otk-search-box,
      .otk-toolbar-left,
      .otk-toolbar-right,
      .otk-toolbar-split .otk-btn {
        width: 100%;
      }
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
        padding: 0 !important;
      }
      .otk-table-scroll-wrap {
        border: 0 !important;
        overflow: visible !important;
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
      const multiBar = document.getElementById('otkMultiSelectBar');
      const selectedCountEl = document.getElementById('otkSelectedCount');
      const tabBadge = document.querySelector('#tab-plotting .badge');
      if (!tbody) return;

      const routes = {
        store: @json(route('hak-akses.otk.rows.store')),
        reorder: @json(route('hak-akses.otk.reorder')),
        syncRelations: @json(route('hak-akses.otk.sync-relations')),
        reset: @json(route('hak-akses.otk.reset')),
        titleUpdate: @json(route('hak-akses.otk.title.update')),
        updateBase: @json(url('hak-akses/otk/rows')),
      };

      let otkRows = @json($otkMatrix['rows']);
      let searchQuery = '';
      const selectedIds = new Set();
      let lastCheckedIndex = null;
      let saveTimer = null;

      function esc(str) {
        return String(str ?? '')
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#39;');
      }

      function showStatus(text, state = 'saved') {
        if (!statusBadge) return;
        statusBadge.classList.remove('d-none', 'is-saving', 'is-error');
        if (state === 'saving') {
          statusBadge.classList.add('is-saving');
          statusBadge.innerHTML = '<i class="bi bi-arrow-repeat"></i><span>' + esc(text) + '</span>';
        } else if (state === 'error') {
          statusBadge.classList.add('is-error');
          statusBadge.innerHTML = '<i class="bi bi-exclamation-triangle"></i><span>' + esc(text) + '</span>';
        } else {
          statusBadge.innerHTML = '<i class="bi bi-check2-circle"></i><span>' + esc(text) + '</span>';
          clearTimeout(saveTimer);
          saveTimer = setTimeout(() => statusBadge.classList.add('d-none'), 2800);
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
        if (tabBadge) tabBadge.textContent = otkRows.length;
      }

      function updateMultiSelectBar() {
        const count = selectedIds.size;
        if (!multiBar || !selectedCountEl) return;
        selectedCountEl.textContent = count;
        multiBar.classList.toggle('d-none', count === 0);
      }

      function computeSpans(rows, keyFn) {
        const spans = new Array(rows.length).fill(0);
        let i = 0;
        while (i < rows.length) {
          const key = keyFn(rows[i]);
          let j = i + 1;
          while (j < rows.length && keyFn(rows[j]) === key) j++;
          spans[i] = j - i;
          i = j;
        }
        return spans;
      }

      function renderMatrix(focusRowId = null) {
        const q = searchQuery.trim().toLowerCase();
        const visibleRows = q
          ? otkRows.filter((r) => {
              const hay = [
                r.unit_label,
                r.tanggung_jawab,
                r.koordinasi,
                r.unsur_pelaksana,
                r.jabatan_label,
                r.user_name,
                r.user_username,
                r.atasan_name,
              ].join(' ').toLowerCase();
              return hay.includes(q);
            })
          : otkRows;

        if (visibleRows.length === 0) {
          tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data penempatan OTK yang cocok.</td></tr>';
          updateMultiSelectBar();
          return;
        }

        const noSpans = computeSpans(visibleRows, (r) => String(r.group_no));
        const unitSpans = computeSpans(visibleRows, (r) => `${r.group_no}|${r.unit_label}`);
        const koordSpans = computeSpans(visibleRows, (r) => `${r.group_no}|${r.unit_label}|${r.koordinasi}`);
        const unsurSpans = computeSpans(visibleRows, (r) => `${r.group_no}|${r.unit_label}|${r.koordinasi}|${r.unsur_pelaksana}`);

        const html = visibleRows.map((row, idx) => {
          const isSelected = selectedIds.has(row.id);
          const isFullUnitSpan = !row.koordinasi && !row.unsur_pelaksana;
          const titleTip = row.atasan_name
            ? `Atasan langsung: ${row.atasan_name} — Klik untuk ganti pegawai`
            : 'Klik untuk pilih / ganti pegawai';
          const userDisplay = row.user_name
            ? `<span class="otk-user-name">${esc(row.user_name)}</span>`
            : '<span class="otk-user-name text-muted fst-italic">— Belum diatur —</span>';

          let unitCells = '';
          if (isFullUnitSpan) {
            if (unitSpans[idx] > 0) {
              unitCells = `<td class="otk-merged-cell fw-bold text-uppercase" colspan="3" rowspan="${unitSpans[idx]}">${esc(row.unit_label)}</td>`;
            }
          } else {
            if (unitSpans[idx] > 0) {
              unitCells += `<td class="otk-merged-cell text-center fw-bold text-uppercase" style="width: 150px;" rowspan="${unitSpans[idx]}">${esc(row.unit_label)}</td>`;
            }
            if (koordSpans[idx] > 0) {
              unitCells += `<td class="otk-merged-cell text-center fw-bold text-uppercase" style="width: 145px;" rowspan="${koordSpans[idx]}">${esc(row.koordinasi)}</td>`;
            }
            if (unsurSpans[idx] > 0) {
              unitCells += `<td class="otk-merged-cell text-center fw-bold text-uppercase" style="width: 165px;" rowspan="${unsurSpans[idx]}">${esc(row.unsur_pelaksana)}</td>`;
            }
          }

          return `
            <tr class="otk-row ${isSelected ? 'is-selected' : ''}" data-id="${row.id}" data-idx="${idx}" draggable="false">
              ${noSpans[idx] > 0 ? `<td class="otk-merged-cell text-center fw-bold" rowspan="${noSpans[idx]}">${esc(row.group_no)}</td>` : ''}
              ${unitCells}
              <td class="otk-jabatan-cell">
                <div class="otk-inline-jabatan" contenteditable="true" spellcheck="false" data-id="${row.id}" data-original="${esc(row.jabatan_label)}" title="Klik untuk ubah jabatan (tersimpan otomatis)">${esc(row.jabatan_label)}</div>
              </td>
              <td class="otk-nama-cell">
                <div class="d-flex align-items-center justify-content-between gap-2">
                  <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <input type="checkbox" class="otk-row-check no-print" data-id="${row.id}" data-idx="${idx}" ${isSelected ? 'checked' : ''} title="Pilih untuk drag sekaligus">
                    <span class="otk-drag-handle no-print" title="Tarik untuk memindahkan (mendukung multi-baris &amp; auto-scroll)">
                      <i class="bi bi-grip-vertical"></i>
                    </span>
                    <button type="button" class="otk-user-trigger text-start text-truncate" data-id="${row.id}" data-user-id="${row.user_id ?? ''}" data-jabatan="${esc(row.jabatan_label)}" title="${esc(titleTip)}">
                      ${userDisplay}
                    </button>
                  </div>
                  <div class="otk-row-actions d-inline-flex align-items-center gap-1 flex-shrink-0 no-print">
                    <button type="button" class="otk-mini-btn otk-btn-move" data-id="${row.id}" data-dir="up" title="Pindah ke atas"><i class="bi bi-arrow-up"></i></button>
                    <button type="button" class="otk-mini-btn otk-btn-move" data-id="${row.id}" data-dir="down" title="Pindah ke bawah"><i class="bi bi-arrow-down"></i></button>
                    <button type="button" class="otk-mini-btn otk-btn-insert" data-id="${row.id}" title="Tambah baris di bawah"><i class="bi bi-plus-lg"></i></button>
                    <button type="button" class="otk-mini-btn otk-mini-btn-danger otk-btn-delete" data-id="${row.id}" data-label="${esc(row.jabatan_label)}" title="Hapus baris"><i class="bi bi-trash3"></i></button>
                  </div>
                </div>
              </td>
            </tr>
          `;
        }).join('');

        tbody.innerHTML = html;
        updateMultiSelectBar();

        if (focusRowId) {
          const el = tbody.querySelector(`.otk-inline-jabatan[data-id="${focusRowId}"]`);
          if (el) {
            el.focus();
            const range = document.createRange();
            range.selectNodeContents(el);
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
          }
        }
      }

      async function apiFetch(url, method, payload) {
        showStatus('Menyimpan...', 'saving');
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
          showStatus('Gagal menyimpan', 'error');
          throw new Error('HTTP ' + res.status);
        }
        const data = await res.json();
        if (Array.isArray(data.rows)) {
          otkRows = data.rows;
          renderMatrix();
        }
        if (data.stats) updateStats(data.stats);
        showStatus(data.message || 'Tersimpan otomatis', 'saved');
        return data;
      }

      // Initial render
      renderMatrix();

      // 1. Live Search
      document.getElementById('otkSearchInput')?.addEventListener('input', function () {
        searchQuery = this.value || '';
        renderMatrix();
      });

      // 2. Multi-Select Checkbox + Shift+Click Range
      tbody.addEventListener('click', function (e) {
        const cb = e.target.closest('.otk-row-check');
        if (!cb) return;
        const id = Number(cb.getAttribute('data-id'));
        const idx = Number(cb.getAttribute('data-idx'));

        if (e.shiftKey && lastCheckedIndex !== null) {
          const checkboxes = Array.from(tbody.querySelectorAll('.otk-row-check'));
          const start = Math.min(lastCheckedIndex, idx);
          const end = Math.max(lastCheckedIndex, idx);
          for (let i = start; i <= end; i++) {
            const rowId = Number(checkboxes[i].getAttribute('data-id'));
            if (cb.checked) selectedIds.add(rowId);
            else selectedIds.delete(rowId);
          }
          renderMatrix();
        } else {
          if (cb.checked) selectedIds.add(id);
          else selectedIds.delete(id);
          cb.closest('tr.otk-row')?.classList.toggle('is-selected', cb.checked);
          updateMultiSelectBar();
        }
        lastCheckedIndex = idx;
      });

      document.getElementById('btnOtkClearSelection')?.addEventListener('click', function () {
        selectedIds.clear();
        lastCheckedIndex = null;
        renderMatrix();
      });

      // 3. Toolbar Actions (Zero-Refresh)
      document.getElementById('btnOtkGoImport')?.addEventListener('click', function () {
        const tabBtn = document.getElementById('tab-import-otk');
        if (tabBtn && window.bootstrap?.Tab) {
          window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        } else {
          window.location.href = @json(route('hak-akses.index', ['tab' => 'import-otk']));
        }
      });

      document.getElementById('btnOtkPrint')?.addEventListener('click', () => window.print());

      document.getElementById('btnOtkSyncRelations')?.addEventListener('click', async function () {
        try {
          await apiFetch(routes.syncRelations, 'POST', {});
        } catch (_) {}
      });

      document.getElementById('btnOtkReset')?.addEventListener('click', async function () {
        if (!window.confirm('Reset struktur OTK kembali ke susunan standar dari plotting saat ini?')) return;
        try {
          selectedIds.clear();
          await apiFetch(routes.reset, 'POST', {});
        } catch (_) {}
      });

      // Modal Tambah Pengguna OTK via AJAX
      document.getElementById('formTambahOtkRow')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        try {
          await apiFetch(routes.store, 'POST', {
            section_key: fd.get('section_key'),
            jabatan_label: fd.get('jabatan_label'),
            user_id: fd.get('user_id') ? Number(fd.get('user_id')) : null,
          });
          this.reset();
          const modalEl = document.getElementById('modalTambahOtkRow');
          if (modalEl) window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        } catch (_) {}
      });

      // Modal Edit Judul via AJAX
      document.getElementById('formEditOtkTitle')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        try {
          const data = await apiFetch(routes.titleUpdate, 'PATCH', {
            judul: fd.get('judul'),
            subjudul: fd.get('subjudul'),
          });
          document.getElementById('otkJudulDisplay').textContent = data.judul;
          document.getElementById('otkSubjudulDisplay').textContent = data.subjudul;
          const modalEl = document.getElementById('modalEditOtkTitle');
          if (modalEl) window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        } catch (_) {}
      });

      // 4. Inline Edit Jabatan (Auto-Save Zero-Refresh)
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
        const id = Number(el.getAttribute('data-id'));
        const original = (el.getAttribute('data-original') || '').trim();
        const nextVal = (el.textContent || '').trim();
        if (!nextVal) {
          el.textContent = original;
          return;
        }
        if (nextVal === original) return;
        try {
          await apiFetch(`${routes.updateBase}/${id}`, 'PATCH', { jabatan_label: nextVal });
        } catch (_) {
          el.textContent = original;
        }
      });

      // 5. Klik Nama Pegawai -> Modal pilih pegawai (Auto-Save Zero-Refresh)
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
        const id = Number(assignRowIdInput.value);
        const uid = assignSelect.value ? Number(assignSelect.value) : null;
        if (!id) return;
        try {
          await apiFetch(`${routes.updateBase}/${id}`, 'PATCH', { user_id: uid });
          window.bootstrap.Modal.getOrCreateInstance(assignModalEl).hide();
        } catch (_) {}
      });

      // 6. Tombol ↑ / ↓ / + / 🗑 (Auto-Save Zero-Refresh)
      tbody.addEventListener('click', async function (e) {
        const moveBtn = e.target.closest('.otk-btn-move');
        if (moveBtn) {
          const id = Number(moveBtn.getAttribute('data-id'));
          const dir = moveBtn.getAttribute('data-dir');
          try {
            await apiFetch(`${routes.updateBase}/${id}/move`, 'POST', { direction: dir });
          } catch (_) {}
          return;
        }

        const insertBtn = e.target.closest('.otk-btn-insert');
        if (insertBtn) {
          const afterId = Number(insertBtn.getAttribute('data-id'));
          try {
            const data = await apiFetch(routes.store, 'POST', { after_id: afterId, jabatan_label: 'Jabatan Baru' });
            if (data.id) renderMatrix(data.id);
          } catch (_) {}
          return;
        }

        const delBtn = e.target.closest('.otk-btn-delete');
        if (delBtn) {
          const id = Number(delBtn.getAttribute('data-id'));
          const label = delBtn.getAttribute('data-label') || 'baris ini';
          if (!window.confirm(`Hapus posisi "${label}" dari daftar OTK?`)) return;
          selectedIds.delete(id);
          try {
            await apiFetch(`${routes.updateBase}/${id}`, 'DELETE');
          } catch (_) {}
        }
      });

      // 7. Single & Multi-Row Drag & Drop + Smooth Auto-Scroll + Zero-Refresh Auto-Save
      let draggedIds = [];
      let autoScrollRaf = null;
      let lastPointerY = 0;

      function startAutoScrollLoop() {
        if (autoScrollRaf) return;
        const step = () => {
          if (draggedIds.length === 0) {
            autoScrollRaf = null;
            return;
          }
          const edge = 95;
          const vh = window.innerHeight;
          if (lastPointerY < edge) {
            const intensity = Math.max(4, Math.round(((edge - lastPointerY) / edge) * 22));
            window.scrollBy(0, -intensity);
          } else if (lastPointerY > vh - edge) {
            const intensity = Math.max(4, Math.round(((lastPointerY - (vh - edge)) / edge) * 22));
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
        const startId = Number(tr.getAttribute('data-id'));
        if (selectedIds.has(startId) && selectedIds.size > 1) {
          // Pertahankan urutan sesuai tampilan tabel
          draggedIds = otkRows.filter((r) => selectedIds.has(r.id)).map((r) => r.id);
        } else {
          draggedIds = [startId];
        }

        draggedIds.forEach((id) => {
          tbody.querySelector(`tr.otk-row[data-id="${id}"]`)?.classList.add('is-dragging');
        });

        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', draggedIds.join(','));

        if (draggedIds.length > 1) {
          const ghost = document.createElement('div');
          ghost.textContent = `Memindahkan ${draggedIds.length} posisi OTK`;
          ghost.style.cssText = 'position:fixed;top:-9999px;padding:6px 12px;background:#1e3a8a;color:#fff;font-size:12px;font-weight:600;border-radius:6px;';
          document.body.appendChild(ghost);
          e.dataTransfer.setDragImage(ghost, 12, 12);
          setTimeout(() => ghost.remove(), 0);
        }

        startAutoScrollLoop();
      });

      tbody.addEventListener('dragover', function (e) {
        if (draggedIds.length === 0) return;
        e.preventDefault();
        lastPointerY = e.clientY;
        const target = e.target.closest('tr.otk-row');
        tbody.querySelectorAll('tr.otk-row.is-drop-before, tr.otk-row.is-drop-after').forEach((r) => {
          r.classList.remove('is-drop-before', 'is-drop-after');
        });
        if (!target) return;
        const targetId = Number(target.getAttribute('data-id'));
        if (draggedIds.includes(targetId)) return;
        const rect = target.getBoundingClientRect();
        const isAfter = e.clientY > rect.top + rect.height / 2;
        target.classList.add(isAfter ? 'is-drop-after' : 'is-drop-before');
      });

      tbody.addEventListener('drop', async function (e) {
        if (draggedIds.length === 0) return;
        e.preventDefault();
        const target = e.target.closest('tr.otk-row');
        if (!target) return;

        const targetId = Number(target.getAttribute('data-id'));
        if (draggedIds.includes(targetId)) return;

        const rect = target.getBoundingClientRect();
        const isAfter = e.clientY > rect.top + rect.height / 2;

        const targetRow = otkRows.find((r) => r.id === targetId);
        if (!targetRow) return;

        const draggedSet = new Set(draggedIds);
        const movingRows = otkRows.filter((r) => draggedSet.has(r.id)).map((r) => ({
          ...r,
          group_no: targetRow.group_no,
          unit_label: targetRow.unit_label,
          tanggung_jawab: targetRow.tanggung_jawab,
          koordinasi: targetRow.koordinasi,
          unsur_pelaksana: targetRow.unsur_pelaksana,
        }));
        const remainingRows = otkRows.filter((r) => !draggedSet.has(r.id));
        const insertIdx = remainingRows.findIndex((r) => r.id === targetId) + (isAfter ? 1 : 0);
        remainingRows.splice(insertIdx, 0, ...movingRows);

        // Optimistic zero-refresh re-render dengan rowspan bersih
        otkRows = remainingRows;
        const movedIdsCopy = [...draggedIds];
        draggedIds = [];
        renderMatrix();

        const orderedIds = otkRows.map((r) => r.id);
        const movedMeta = {
          id: movedIdsCopy[0],
          group_no: targetRow.group_no,
          unit_label: targetRow.unit_label,
          tanggung_jawab: targetRow.tanggung_jawab,
          koordinasi: targetRow.koordinasi,
          unsur_pelaksana: targetRow.unsur_pelaksana,
        };

        try {
          await apiFetch(routes.reorder, 'POST', {
            ordered_ids: orderedIds,
            moved_ids: movedIdsCopy,
            moved: movedMeta,
          });
        } catch (_) {}
      });

      tbody.addEventListener('dragend', function () {
        draggedIds = [];
        tbody.querySelectorAll('tr.otk-row').forEach((r) => {
          r.classList.remove('is-dragging', 'is-drop-before', 'is-drop-after');
          r.setAttribute('draggable', 'false');
        });
      });

      // 8. Drag-to-Scroll Horizontal pada Tabel
      if (scrollWrap) {
        let isPanning = false;
        let panStartX = 0;
        let panScrollLeft = 0;

        scrollWrap.addEventListener('mousedown', function (e) {
          if (e.target.closest('.otk-drag-handle, .otk-row-check, .otk-inline-jabatan, .otk-user-trigger, button, input, select, a')) {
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
