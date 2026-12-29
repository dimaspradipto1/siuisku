@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Input Presensi</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Input Presensi</span>
          </nav>
        </div>
        <div class="page-header-actions d-flex flex-wrap gap-2">
          <button type="button" id="btnRefreshInputPresensi" class="btn btn-primary btn-sm" title="Muat ulang daftar">
            <i class="fa-solid fa-rotate"></i>
          </button>
          @if (auth()->user()->hasPermission('kehadiran.create'))
            <button type="button" id="btnTambahInputPresensi" class="btn btn-success btn-sm">
              <i class="fa-solid fa-plus me-1"></i> Tambah
            </button>
          @endif
          @if (auth()->user()->hasPermission('kehadiran.update'))
            <button type="button" class="btn btn-info btn-sm text-white" data-bs-toggle="modal" data-bs-target="#importPresensiModal">
              <i class="fa-solid fa-cloud-arrow-up me-1"></i> Import Excel
            </button>
          @endif
          <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#exportPresensiModal">
            <i class="fa-solid fa-file-excel me-1"></i> Ekspor Log
          </button>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data belum dapat diproses:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <div class="card mb-3">
        <div class="card-body py-3">
          <form action="{{ route('input-presensi.index') }}" method="GET" class="row align-items-end g-2">
            <div class="col-12 col-lg-4">
              <label for="filterUnitKerja" class="form-label fw-semibold text-primary">Unit Kerja</label>
              <select id="filterUnitKerja" name="unit_kerja_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjas as $unitKerja)
                  <option value="{{ $unitKerja->id }}" @selected((string) $unitKerjaId === (string) $unitKerja->id)>
                    {{ $unitKerja->kode ? $unitKerja->kode . ' - ' : '' }}{{ $unitKerja->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-4 col-lg-3">
              <label for="filterTanggal" class="form-label fw-semibold text-primary">Tanggal</label>
              <input type="date" id="filterTanggal" name="tanggal" class="form-control form-control-sm" value="{{ $tanggal }}" required>
            </div>
            <div class="col-12 col-md-5 col-lg-3">
              <label for="filterStatus" class="form-label fw-semibold text-primary">Status Presensi</label>
              <select id="filterStatus" name="status_id" class="form-select form-select-sm">
                <option value="">-- Semua Status Presensi --</option>
                @foreach ($jenisKehadirans as $jenisKehadiran)
                  <option value="{{ $jenisKehadiran->id }}" @selected((string) $statusId === (string) $jenisKehadiran->id)>
                    {{ $jenisKehadiran->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-lg-2">
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i> Tampilkan
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-body">
          <div class="table-responsive input-presensi-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>

  @if (auth()->user()->hasPermission('kehadiran.create') || auth()->user()->hasPermission('kehadiran.update'))
    <div class="modal fade" id="inputPresensiModal" tabindex="-1" aria-labelledby="inputPresensiModalTitle" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <form id="inputPresensiForm" action="{{ route('input-presensi.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_method" id="inputPresensiMethod" value="PUT" disabled>
            <input type="hidden" name="unit_kerja_id" value="{{ $unitKerjaId }}">
            <div class="modal-header">
              <h5 class="modal-title" id="inputPresensiModalTitle">Tambah Input Presensi</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-md-6">
                  <label for="presensiPegawaiId" class="form-label">Pegawai<span class="text-danger">*</span></label>
                  <select id="presensiPegawaiId" name="pegawai_id" class="form-select select2" required>
                    <option value="">-- Pilih Pegawai --</option>
                    @foreach ($pegawais as $pegawai)
                      @php
                        $firstRole = $pegawai->user?->userRoles?->first();
                        $autoJabatan = $pegawai->jabatanStruktural?->nama
                            ?? $firstRole?->jenisJabatanStruktural?->nama
                            ?? $pegawai->jabatanFungsional?->nama
                            ?? $pegawai->klasifikasiSdm?->nama
                            ?? '';
                        $autoUnit = $pegawai->unitKerja?->nama
                            ?? $firstRole?->unitKerja?->nama
                            ?? '';
                      @endphp
                      <option
                        value="{{ $pegawai->id }}"
                        data-jabatan="{{ $autoJabatan }}"
                        data-unit="{{ $autoUnit }}"
                        @selected((string) old('pegawai_id') === (string) $pegawai->id)
                      >
                        {{ $pegawai->nama }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-6">
                  <label for="presensiTanggal" class="form-label">Tanggal<span class="text-danger">*</span></label>
                  <input type="date" id="presensiTanggal" name="tanggal" class="form-control" value="{{ old('tanggal', $tanggal) }}" required>
                </div>
                <div class="col-md-6">
                  <label for="presensiStatus" class="form-label">Status Presensi<span class="text-danger">*</span></label>
                  <select id="presensiStatus" name="jenis_kehadiran_id" class="form-select" required>
                    <option value="">-- Pilih Status --</option>
                    @foreach ($jenisKehadirans as $jenisKehadiran)
                      <option value="{{ $jenisKehadiran->id }}" @selected((string) old('jenis_kehadiran_id', $defaultStatusId) === (string) $jenisKehadiran->id)>
                        {{ $jenisKehadiran->nama }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-3">
                  <label for="presensiJamDatang" class="form-label">Jam Datang</label>
                  <input type="text" id="presensiJamDatang" name="jam_datang" class="form-control timepicker-24h" value="{{ old('jam_datang') }}" placeholder="08:00" autocomplete="off" maxlength="5">
                </div>
                <div class="col-md-3">
                  <label for="presensiJamPulang" class="form-label">Jam Pulang</label>
                  <input type="text" id="presensiJamPulang" name="jam_pulang" class="form-control timepicker-24h" value="{{ old('jam_pulang') }}" placeholder="17:00" autocomplete="off" maxlength="5">
                </div>
                <div class="col-md-6">
                  <label for="presensiVerifikasi" class="form-label">Verifikasi</label>
                  <input type="text" id="presensiVerifikasi" name="verifikasi" class="form-control" maxlength="50" value="{{ old('verifikasi') }}" placeholder="Card, Sidik Jari, Wajah">
                </div>
                <div class="col-md-6">
                  <label for="presensiJabatan" class="form-label">Jabatan</label>
                  <input type="text" id="presensiJabatan" name="jabatan" class="form-control" maxlength="150" value="{{ old('jabatan') }}" placeholder="Terisi otomatis sesuai pegawai">
                </div>
                <div class="col-md-6">
                  <label for="presensiKantor" class="form-label">Unit</label>
                  <input type="text" id="presensiKantor" name="kantor" class="form-control" maxlength="150" value="{{ old('kantor') }}" placeholder="Terisi otomatis sesuai unit pegawai">
                </div>
                <div class="col-12">
                  <label for="presensiKeterangan" class="form-label">Keterangan</label>
                  <textarea id="presensiKeterangan" name="keterangan" class="form-control" rows="2" maxlength="1000">{{ old('keterangan') }}</textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm">
                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @if (auth()->user()->hasPermission('kehadiran.update'))
    <div class="modal fade" id="importPresensiModal" tabindex="-1" aria-labelledby="importPresensiModalTitle" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form action="{{ route('presensi-mesin.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="return_to" value="input-presensi.index">
            <div class="modal-header">
              <h5 class="modal-title" id="importPresensiModalTitle">Import Input Presensi</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label for="presensiFile" class="form-label fw-semibold text-primary">File Excel Mesin Finger</label>
                <input type="file" id="presensiFile" name="file" class="form-control" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
                <small class="text-muted">Mendukung .xlsx, .xls, .xlsm, .ods, &amp; .csv (maks. 10 MB). Kolom Nama, Tanggal Absensi, dan Jam Absensi wajib tersedia.</small>
              </div>
              <hr>
              <p class="text-muted mb-2">
                Sistem hanya mengambil data <strong>Nama</strong> (disesuaikan otomatis dengan pegawai di sistem), <strong>Jam Masuk</strong>, <strong>Jam Pulang</strong>, dan <strong>Verifikasi</strong>. Kolom lain (Cloud ID, Tipe Absensi, Jabatan, Kantor) diabaikan.
              </p>
              <a id="input-presensi-template" href="{{ route('input-presensi.template') }}" class="btn btn-info btn-sm text-white">
                <i class="fa-solid fa-download me-1"></i> Download Template
              </a>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success btn-sm">
                <i class="fa-solid fa-cloud-arrow-up me-1"></i> Import
              </button>
              <button type="button" class="btn btn-danger btn-sm" data-bs-dismiss="modal">
                <i class="fa-solid fa-xmark me-1"></i> Batal
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <div class="modal fade" id="exportPresensiModal" tabindex="-1" aria-labelledby="exportPresensiModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('presensi-mesin.export') }}" method="GET">
          <div class="modal-header">
            <h5 class="modal-title" id="exportPresensiModalTitle"><i class="fa-solid fa-file-excel text-success me-1"></i> Ekspor Log Presensi Finger</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="{{ \Carbon\Carbon::parse($tanggal)->startOfMonth()->toDateString() }}" required>
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="{{ $tanggal }}" required>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-download me-1"></i> Unduh Excel</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('style')
  <style>
    .input-presensi-table-wrap,
    .input-presensi-table-wrap .dt-container,
    #input-presensi-table,
    #input-presensi-table th,
    #input-presensi-table td {
      font-size: 11px !important;
    }

    #input-presensi-table th,
    #input-presensi-table td {
      padding: 0.45rem 0.55rem;
      white-space: nowrap;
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
    document.addEventListener('DOMContentLoaded', function () {
      const table = window.LaravelDataTables && window.LaravelDataTables['input-presensi-table'];
      const refreshButton = document.getElementById('btnRefreshInputPresensi');
      const form = document.getElementById('inputPresensiForm');
      const methodInput = document.getElementById('inputPresensiMethod');
      const modalElement = document.getElementById('inputPresensiModal');
      const modalTitle = document.getElementById('inputPresensiModalTitle');
      const storeUrl = @json(route('input-presensi.store'));
      const defaultDate = @json($tanggal);
      const defaultStatusId = @json($defaultStatusId);
      const oldPegawaiId = @json(old('pegawai_id'));

      if (refreshButton && table) {
        refreshButton.addEventListener('click', function () {
          table.ajax.reload(null, false);
        });
      }

      if (!form || !modalElement) {
        return;
      }

      const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
      const pegawaiSelect = document.getElementById('presensiPegawaiId');
      const jabatanInput = document.getElementById('presensiJabatan');
      const unitInput = document.getElementById('presensiKantor');
      let isPopulatingEdit = false;

      function syncPegawaiMeta() {
        if (isPopulatingEdit || !pegawaiSelect) return;
        const selectedOption = pegawaiSelect.options[pegawaiSelect.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
          if (jabatanInput) jabatanInput.value = '';
          if (unitInput) unitInput.value = '';
          return;
        }
        if (jabatanInput) jabatanInput.value = selectedOption.dataset.jabatan || '';
        if (unitInput) unitInput.value = selectedOption.dataset.unit || '';
      }

      if (pegawaiSelect) {
        pegawaiSelect.addEventListener('change', syncPegawaiMeta);
        if (window.jQuery) {
          window.jQuery(pegawaiSelect).on('select2:select select2:clear', syncPegawaiMeta);
        }
      }

      function setValue(name, value) {
        const field = form.elements.namedItem(name);
        if (field) {
          field.value = value || '';
          if (field._flatpickr) {
            if (value) {
              field._flatpickr.setDate(value, false, 'H:i');
            } else {
              field._flatpickr.clear(false);
            }
          }
          field.dispatchEvent(new Event('change', { bubbles: true }));
          if (window.jQuery && field.classList.contains('select2')) {
            window.jQuery(field).trigger('change.select2');
          }
        }
      }

      document.getElementById('btnTambahInputPresensi')?.addEventListener('click', function () {
        form.reset();
        form.action = storeUrl;
        methodInput.disabled = true;
        modalTitle.textContent = 'Tambah Input Presensi';
        setValue('pegawai_id', '');
        setValue('tanggal', defaultDate);
        setValue('jenis_kehadiran_id', defaultStatusId);
        setValue('jam_datang', '');
        setValue('jam_pulang', '');
        setValue('unit_kerja_id', @json($unitKerjaId));
        modal.show();
      });

      document.addEventListener('click', function (event) {
        const button = event.target.closest('.btn-input-presensi-edit');
        if (!button) {
          return;
        }

        isPopulatingEdit = true;
        form.reset();
        form.action = button.dataset.url;
        methodInput.value = button.dataset.method;
        methodInput.disabled = button.dataset.method !== 'PUT';
        modalTitle.textContent = 'Ubah Input Presensi';

        [
          'pegawai_id',
          'tanggal',
          'jenis_kehadiran_id',
          'jam_datang',
          'jam_pulang',
          'keterangan',
          'verifikasi',
          'tipe_absensi',
          'jabatan',
          'kantor',
          'unit_kerja_id'
        ].forEach(function (field) {
          const dataKey = field.replace(/_([a-z])/g, function (_, letter) {
            return letter.toUpperCase();
          });
          setValue(field, button.dataset[dataKey]);
        });
        isPopulatingEdit = false;

        // Auto-fill if empty on existing record
        if (jabatanInput && !jabatanInput.value) {
          const opt = pegawaiSelect?.options[pegawaiSelect.selectedIndex];
          if (opt?.dataset.jabatan) jabatanInput.value = opt.dataset.jabatan;
        }
        if (unitInput && !unitInput.value) {
          const opt = pegawaiSelect?.options[pegawaiSelect.selectedIndex];
          if (opt?.dataset.unit) unitInput.value = opt.dataset.unit;
        }

        modal.show();
      });

      if (oldPegawaiId) {
        modal.show();
      }
    });
  </script>
@endpush
