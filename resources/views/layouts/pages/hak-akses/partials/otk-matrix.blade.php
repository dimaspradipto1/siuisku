<div class="otk-sheet-card card border-0 shadow-sm" id="otkMatrixWrapper">
  <div class="card-body p-3 p-md-4">
    <!-- Judul OTK -->
    <div class="otk-header-bar position-relative text-center mb-3">
      <h5 class="fw-bold text-uppercase mb-1 otk-title-text" id="otkJudulDisplay">{{ $otkSetting->judul }}</h5>
      <div class="fw-bold text-uppercase text-dark otk-subtitle-text" id="otkSubjudulDisplay">{{ $otkSetting->subjudul }}</div>
      <button type="button"
        class="btn btn-sm btn-light border otk-edit-title-btn no-print"
        data-bs-toggle="modal"
        data-bs-target="#modalEditOtkTitle"
        title="Ubah Judul & Periode OTK">
        <i class="bi bi-pencil-square"></i>
      </button>
    </div>

    <!-- Pencarian & Status Auto-save -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 no-print">
      <div class="position-relative flex-grow-1" style="max-width: 460px;">
        <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" style="font-size: 13px;"></i>
        <input type="text"
          id="otkSearchInput"
          class="form-control form-control-sm ps-5"
          placeholder="Cari unit, jabatan, nama, atau atasan..."
          autocomplete="off">
      </div>
      <div class="d-flex align-items-center gap-2">
        <span id="otkAutoSaveBadge" class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-2 d-none" style="font-size: 11px;">
          <i class="bi bi-check2-circle me-1"></i><span>Tersimpan otomatis</span>
        </span>
      </div>
    </div>

    <!-- Toolbar 5 Tombol (Gaya SIM Kinerja) -->
    <div class="row g-2 mb-3 no-print otk-toolbar">
      <div class="col-12 col-sm-6 col-lg">
        <button type="button" class="btn btn-outline-primary btn-sm w-100 fw-semibold py-2" data-bs-toggle="modal" data-bs-target="#modalTambahOtkRow">
          <i class="bi bi-person-plus me-1"></i> Tambahkan Pengguna OTK
        </button>
      </div>
      <div class="col-12 col-sm-6 col-lg">
        <button type="button" class="btn btn-sm w-100 fw-semibold py-2 text-white" style="background-color: #0b5d3b; border-color: #0b5d3b;" id="btnOtkGoImport">
          <i class="bi bi-file-earmark-arrow-up me-1"></i> Upload SK OTK &amp; Sinkronkan
        </button>
      </div>
      <div class="col-12 col-sm-6 col-lg">
        <form action="{{ route('hak-akses.otk.sync-relations') }}" method="POST" class="m-0">
          @csrf
          <button type="submit" class="btn btn-sm w-100 fw-semibold py-2 text-white" style="background-color: #0f766e; border-color: #0f766e;">
            <i class="bi bi-arrow-repeat me-1"></i> Sinkronkan Relasi Standar
          </button>
        </form>
      </div>
      <div class="col-6 col-lg-auto">
        <form action="{{ route('hak-akses.otk.reset') }}" method="POST" class="m-0" data-confirm="Reset struktur OTK kembali ke susunan standar dari plotting saat ini?" data-confirm-title="Konfirmasi Reset OTK" data-confirm-btn="Ya, Reset OTK" data-confirm-type="danger">
          @csrf
          <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-semibold py-2 px-3">
            <i class="bi bi-trash3 me-1"></i> Reset OTK
          </button>
        </form>
      </div>
      <div class="col-6 col-lg-auto">
        <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold py-2 px-3" id="btnOtkPrint">
          <i class="bi bi-printer me-1"></i> Cetak
        </button>
      </div>
    </div>

    <!-- Tabel Matriks OTK -->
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
            <th class="text-center" style="min-width: 270px;">NAMA</th>
          </tr>
        </thead>
        <tbody id="otkMatrixBody">
          @forelse ($otkMatrix['rows'] as $entry)
            @php
              /** @var \App\Models\OtkPenempatan $row */
              $row = $entry['model'];
              $searchHaystack = mb_strtolower(implode(' ', array_filter([
                  $row->unit_label,
                  $row->tanggung_jawab,
                  $row->koordinasi,
                  $row->unsur_pelaksana,
                  $row->jabatan_label,
                  $row->user?->name,
                  $row->user?->username,
                  $row->atasan?->name,
              ])));
            @endphp
            <tr class="otk-row"
              data-id="{{ $row->id }}"
              data-group-no="{{ $row->group_no }}"
              data-unit-label="{{ $row->unit_label }}"
              data-tanggung-jawab="{{ $row->tanggung_jawab ?? '' }}"
              data-koordinasi="{{ $row->koordinasi ?? '' }}"
              data-unsur-pelaksana="{{ $row->unsur_pelaksana ?? '' }}"
              data-search="{{ $searchHaystack }}"
              draggable="false">

              @if ($entry['no_span'] > 0)
                <td class="otk-merged-cell text-center fw-bold" rowspan="{{ $entry['no_span'] }}" data-merge-col="no">
                  {{ $row->group_no }}
                </td>
              @endif

              @if ($entry['unit_span'] > 0)
                <td class="otk-merged-cell fw-bold text-uppercase" rowspan="{{ $entry['unit_span'] }}" data-merge-col="unit">
                  {{ $row->unit_label }}
                </td>
              @endif

              @if ($entry['tj_span'] > 0)
                <td class="otk-merged-cell text-center fw-bold text-uppercase" rowspan="{{ $entry['tj_span'] }}" data-merge-col="tj">
                  {{ $row->tanggung_jawab ?? '' }}
                </td>
              @endif

              @if ($entry['koord_span'] > 0)
                <td class="otk-merged-cell text-center fw-bold text-uppercase" rowspan="{{ $entry['koord_span'] }}" data-merge-col="koord">
                  {{ $row->koordinasi ?? '' }}
                </td>
              @endif

              @if ($entry['unsur_span'] > 0)
                <td class="otk-merged-cell text-center fw-bold text-uppercase" rowspan="{{ $entry['unsur_span'] }}" data-merge-col="unsur">
                  {{ $row->unsur_pelaksana ?? '' }}
                </td>
              @endif

              <!-- Kolom Jabatan UIS (Inline Edit + Auto-Save) -->
              <td class="otk-jabatan-cell">
                <div class="otk-inline-jabatan"
                  contenteditable="true"
                  spellcheck="false"
                  data-id="{{ $row->id }}"
                  data-original="{{ $row->jabatan_label }}"
                  title="Klik untuk mengubah nama jabatan (tersimpan otomatis)">{{ $row->jabatan_label }}</div>
              </td>

              <!-- Kolom Nama + Drag Handle + Aksi Baris -->
              <td class="otk-nama-cell">
                <div class="d-flex align-items-center justify-content-between gap-2">
                  <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <span class="otk-drag-handle no-print" title="Tarik untuk memindahkan posisi (otomatis scroll &amp; simpan)">
                      <i class="bi bi-grip-vertical"></i>
                    </span>
                    <button type="button"
                      class="otk-user-trigger text-start text-truncate"
                      data-id="{{ $row->id }}"
                      data-user-id="{{ $row->user_id ?? '' }}"
                      data-jabatan="{{ $row->jabatan_label }}"
                      title="{{ $row->atasan ? 'Atasan langsung: ' . $row->atasan->name . ' — Klik untuk ganti pegawai' : 'Klik untuk pilih / ganti pegawai' }}">
                      @if ($row->user)
                        <span class="otk-user-name">{{ $row->user->name }}</span>
                      @else
                        <span class="otk-user-name text-muted fst-italic">— Belum diatur —</span>
                      @endif
                    </button>
                  </div>

                  <div class="otk-row-actions d-inline-flex align-items-center gap-1 flex-shrink-0 no-print">
                    <button type="button" class="otk-mini-btn otk-btn-move" data-id="{{ $row->id }}" data-dir="up" title="Pindah ke atas">
                      <i class="bi bi-arrow-up"></i>
                    </button>
                    <button type="button" class="otk-mini-btn otk-btn-move" data-id="{{ $row->id }}" data-dir="down" title="Pindah ke bawah">
                      <i class="bi bi-arrow-down"></i>
                    </button>
                    <button type="button" class="otk-mini-btn otk-btn-insert" data-id="{{ $row->id }}" title="Tambah baris jabatan di bawahnya">
                      <i class="bi bi-plus-lg"></i>
                    </button>
                    <button type="button" class="otk-mini-btn otk-mini-btn-danger otk-btn-delete" data-id="{{ $row->id }}" data-label="{{ $row->jabatan_label }}" title="Hapus baris">
                      <i class="bi bi-trash3"></i>
                    </button>
                  </div>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4 text-muted">
                Belum ada data penempatan OTK. Klik <strong>Reset OTK</strong> atau <strong>Tambahkan Pengguna OTK</strong> untuk memulai.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- Footer Statistik -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-2 border-top small text-muted otk-footer-stats">
      <div class="d-flex flex-wrap align-items-center gap-3">
        <span><i class="bi bi-people me-1 text-primary"></i><strong id="otkStatAktif">{{ $otkMatrix['stats']['aktif'] }}</strong> akun aktif</span>
        <span><i class="bi bi-diagram-3 me-1 text-success"></i><strong id="otkStatAtasan">{{ $otkMatrix['stats']['atasan'] }}</strong> memiliki atasan langsung</span>
        <span><i class="bi bi-exclamation-circle me-1 text-warning"></i><strong id="otkStatBelum">{{ $otkMatrix['stats']['belum'] }}</strong> belum diatur</span>
      </div>
      <div class="no-print" style="font-size: 11px;">
        <i class="bi bi-info-circle me-1"></i>Tarik ikon <i class="bi bi-grip-vertical"></i> untuk drag &amp; drop (auto-scroll), klik jabatan/nama untuk edit &amp; simpan otomatis.
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah Pengguna OTK -->
<div class="modal fade" id="modalTambahOtkRow" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form action="{{ route('hak-akses.otk.rows.store') }}" method="POST" id="formTambahOtkRow">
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

<!-- Modal Edit Judul & Periode OTK -->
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
