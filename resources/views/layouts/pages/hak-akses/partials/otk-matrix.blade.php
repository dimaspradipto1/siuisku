<div class="otk-sheet-card" id="otkMatrixWrapper">
  <!-- Header Judul Resmi -->
  <div class="otk-sheet-header">
    <div class="otk-header-center">
      <h5 class="otk-title-text mb-1" id="otkJudulDisplay">{{ $otkSetting->judul }}</h5>
      <div class="otk-subtitle-text" id="otkSubjudulDisplay">{{ $otkSetting->subjudul }}</div>
    </div>
    <div class="otk-header-right no-print">
      <span id="otkAutoSaveBadge" class="otk-save-indicator d-none" aria-live="polite">
        <i class="bi bi-check2-circle"></i>
        <span>Tersimpan otomatis</span>
      </span>
      <button type="button"
        class="otk-icon-btn"
        data-bs-toggle="modal"
        data-bs-target="#modalEditOtkTitle"
        title="Ubah Judul &amp; Periode OTK">
        <i class="bi bi-pencil-square"></i>
      </button>
    </div>
  </div>

  <!-- Toolbar 2 Kolom (Kiri: Pencarian & Tambah/Import | Kanan: Sinkronisasi, Reset & Cetak) -->
  <div class="otk-toolbar-split no-print">
    <div class="otk-toolbar-left">
      <div class="otk-search-box">
        <i class="bi bi-search otk-search-icon"></i>
        <input type="text"
          id="otkSearchInput"
          class="otk-search-input"
          placeholder="Cari unit, jabatan, nama, atau atasan..."
          autocomplete="off">
      </div>
      <button type="button" class="otk-btn otk-btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahOtkRow">
        <i class="bi bi-person-plus"></i>
        <span>Tambah Pengguna OTK</span>
      </button>
      <button type="button" class="otk-btn otk-btn-emerald" id="btnOtkGoImport">
        <i class="bi bi-file-earmark-arrow-up"></i>
        <span>Upload SK OTK</span>
      </button>
    </div>

    <div class="otk-toolbar-right">
      <button type="button" class="otk-btn otk-btn-outline-teal" id="btnOtkSyncRelations">
        <i class="bi bi-arrow-repeat"></i>
        <span>Sinkronkan Relasi</span>
      </button>
      <button type="button" class="otk-btn otk-btn-outline-danger" id="btnOtkReset">
        <i class="bi bi-arrow-counterclockwise"></i>
        <span>Reset OTK</span>
      </button>
      <button type="button" class="otk-btn otk-btn-outline-slate" id="btnOtkPrint">
        <i class="bi bi-printer"></i>
        <span>Cetak</span>
      </button>
    </div>
  </div>

  <!-- Bar Seleksi Multi-Drag (tampil saat >= 1 baris dicentang) -->
  <div id="otkMultiSelectBar" class="otk-multiselect-bar d-none no-print">
    <div class="d-flex align-items-center gap-2">
      <i class="bi bi-layers text-primary"></i>
      <span><strong id="otkSelectedCount">0</strong> posisi dipilih — tarik ikon <i class="bi bi-grip-vertical"></i> pada salah satu baris terpilih untuk memindahkan sekaligus.</span>
    </div>
    <button type="button" class="otk-btn-link" id="btnOtkClearSelection">Batal pilihan</button>
  </div>

  <!-- Tabel Matriks OTK (7 Kolom dengan Rowspan Dinamis & Zero-Refresh) -->
  <div class="table-responsive otk-table-scroll-wrap" id="otkTableScrollWrap">
    <table class="table table-bordered align-middle mb-0 otk-matrix-table" id="otkMatrixTable">
      <thead>
        <tr>
          <th class="text-center" style="width: 44px;">NO.</th>
          <th class="text-center" style="width: 155px;">UNIT</th>
          <th class="text-center" style="width: 120px;">TANGGUNG JAWAB REKTOR</th>
          <th class="text-center" style="width: 145px;">KOORDINASI MELALUI WAKIL REKTOR</th>
          <th class="text-center" style="width: 175px;">UNSUR PELAKSANA</th>
          <th class="text-center" style="width: 245px;">JABATAN UIS</th>
          <th class="text-center" style="min-width: 295px;">NAMA</th>
        </tr>
      </thead>
      <tbody id="otkMatrixBody"></tbody>
    </table>
  </div>

  <!-- Footer Statistik -->
  <div class="otk-footer-bar">
    <div class="otk-footer-metrics">
      <span><i class="bi bi-people text-primary me-1"></i><strong id="otkStatAktif">{{ $otkMatrix['stats']['aktif'] }}</strong> akun aktif</span>
      <span class="otk-metric-sep">•</span>
      <span><i class="bi bi-diagram-3 text-success me-1"></i><strong id="otkStatAtasan">{{ $otkMatrix['stats']['atasan'] }}</strong> memiliki atasan langsung</span>
      <span class="otk-metric-sep">•</span>
      <span><i class="bi bi-exclamation-circle text-warning me-1"></i><strong id="otkStatBelum">{{ $otkMatrix['stats']['belum'] }}</strong> belum diatur</span>
    </div>
    <div class="otk-footer-hint no-print">
      Centang beberapa baris untuk drag sekaligus • Perubahan tersimpan otomatis tanpa reload
    </div>
  </div>
</div>

<!-- Modal Tambah Pengguna OTK (AJAX Zero-Refresh) -->
<div class="modal fade" id="modalTambahOtkRow" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formTambahOtkRow" action="{{ route('hak-akses.otk.rows.store') }}" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Tambahkan Pengguna OTK</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label fw-semibold small">Bagian / Unit OTK <span class="text-danger">*</span></label>
              <select name="section_key" class="form-select form-select-sm" required>
                @foreach ($otkPresets as $preset)
                  <option value="{{ $preset['key'] }}">{{ $preset['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Jabatan UIS <span class="text-danger">*</span></label>
              <input type="text" name="jabatan_label" class="form-control form-control-sm" placeholder="Contoh: Staf Pengembangan Sistem Informasi" required>
            </div>
            <div class="col-12">
              <label class="form-label fw-semibold small">Nama Pegawai</label>
              <select name="user_id" class="form-select form-select-sm select2" data-placeholder="-- Opsional / Belum diatur --">
                <option value="">-- Belum diatur --</option>
                @foreach ($users as $u)
                  <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->username }})</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Simpan ke OTK</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Pilih / Ganti Pegawai pada Baris OTK (Auto-Save) -->
<div class="modal fade" id="modalAssignOtkUser" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <div class="modal-header py-2">
        <h6 class="modal-title fw-bold mb-0">Pilih Pegawai OTK</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="small text-muted mb-2" id="assignOtkJabatanLabel">-</div>
        <input type="hidden" id="assignOtkRowId">
        <select id="assignOtkUserSelect" class="form-select form-select-sm select2" data-placeholder="Cari &amp; pilih pegawai...">
          <option value="">— Kosongkan / Belum diatur —</option>
          @foreach ($users as $u)
            <option value="{{ $u->id }}">{{ $u->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-primary btn-sm" id="btnSaveAssignOtkUser">Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Edit Judul & Periode OTK (AJAX Zero-Refresh) -->
<div class="modal fade" id="modalEditOtkTitle" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="formEditOtkTitle" action="{{ route('hak-akses.otk.title.update') }}" method="POST">
        @csrf
        @method('PATCH')
        <div class="modal-header">
          <h5 class="modal-title fw-bold">Ubah Judul &amp; Periode OTK</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label fw-semibold small">Judul Utama <span class="text-danger">*</span></label>
            <input type="text" name="judul" id="inputOtkJudul" class="form-control form-control-sm" value="{{ $otkSetting->judul }}" required>
          </div>
          <div class="mb-0">
            <label class="form-label fw-semibold small">Subjudul / Periode <span class="text-danger">*</span></label>
            <input type="text" name="subjudul" id="inputOtkSubjudul" class="form-control form-control-sm" value="{{ $otkSetting->subjudul }}" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">Simpan Judul</button>
        </div>
      </form>
    </div>
  </div>
</div>
