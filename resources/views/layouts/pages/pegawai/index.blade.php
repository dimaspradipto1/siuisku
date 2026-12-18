@extends('layouts.dashboard.template')

@push('style')
  <style>
    .pegawai-table-wrap #pegawai-table {
      font-size: 11px;
    }

    .pegawai-table-wrap #pegawai-table th,
    .pegawai-table-wrap #pegawai-table td {
      font-size: 11px;
      padding: 0.35rem 0.45rem;
      vertical-align: middle;
    }

    .pegawai-table-wrap #pegawai-table .btn-sm {
      padding: 0.2rem 0.4rem;
      font-size: 11px;
    }

    .pegawai-status-legend {
      font-size: 11px;
      line-height: 1.4;
    }

    .pegawai-status-legend .pegawai-status-legend-title {
      font-size: 11px;
    }

    .pegawai-table-wrap .dt-info,
    .pegawai-table-wrap .dt-length,
    .pegawai-table-wrap .dt-paging {
      font-size: 11px;
    }

    .pegawai-table-wrap .dt-paging .pagination {
      margin-bottom: 0;
      gap: 2px;
      flex-wrap: nowrap;
    }

    .pegawai-table-wrap .dt-paging .page-link {
      font-size: 11px;
      padding: 0.25rem 0.5rem;
      line-height: 1.25;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 28px;
    }
  </style>
@endpush

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Data Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item active">Data Pegawai</span>
          </nav>
          <span class="small text-muted">Daftar Pegawai</span>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif
      @if ($errors->has('file'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data import belum dapat diproses:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->get('file') as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="row g-3">
        <div class="col-12">
          <div class="card border-top border-warning">
            <div id="pegawaiToolbar" class="card-body d-flex flex-wrap align-items-center gap-2 py-2">
              <button
                type="button"
                id="btnTogglePegawaiFilter"
                class="btn btn-warning btn-sm flex-shrink-0"
                aria-expanded="true"
                aria-controls="pegawaiFilterCol"
                aria-label="Buka atau tutup filter"
                title="Tampilkan / Sembunyikan Filter"
              >
                <i class="fa-solid fa-filter" aria-hidden="true"></i>
              </button>
              <label for="statusPegawaiToolbar" class="visually-hidden">Status Pegawai</label>
              <select id="statusPegawaiToolbar" name="status_aktif_id" form="pegawaiFilterForm" class="form-select form-select-sm flex-shrink-0" style="width: 170px;">
                <option value="">-- Semua --</option>
                @foreach ($statusAktifOptions as $id => $nama)
                  <option value="{{ $id }}" @selected((string) ($filters['status_aktif_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                @endforeach
              </select>
              <form id="pegawaiFilterForm" action="{{ route('pegawai.index') }}" method="GET" class="d-flex align-items-center gap-2 flex-grow-1" style="min-width: 240px;">
                <label for="pegawaiSearch" class="visually-hidden">Cari Pegawai</label>
                <input id="pegawaiSearch" type="search" name="pegawai_search" class="form-control form-control-sm flex-grow-1" style="min-width: 0;" value="{{ $filters['pegawai_search'] ?? '' }}" placeholder="Cari Pegawai">
                <button type="submit" class="btn btn-success btn-sm flex-shrink-0" aria-label="Cari" title="Cari">
                  <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>
                <a id="resetPegawaiFilter" href="{{ route('pegawai.index') }}" class="btn btn-primary btn-sm flex-shrink-0" aria-label="Reset filter" title="Reset">
                  <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                </a>
              </form>
              <div class="d-flex align-items-center gap-2 ms-xl-auto">
                @if ($canCreate)
                  <a href="{{ route('pegawai.create') }}" class="btn btn-success btn-sm text-nowrap" title="Tambah Pegawai">
                    <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Tambah
                  </a>
                  <button type="button" class="btn btn-info btn-sm text-white text-nowrap" data-bs-toggle="modal" data-bs-target="#importPegawaiModal">
                    <i class="fa-solid fa-cloud-arrow-up me-1" aria-hidden="true"></i>Import
                  </button>
                @endif
                @if ($canDelete)
                  <form id="pegawaiBulkDeleteForm" action="{{ route('pegawai.bulk-destroy') }}" method="POST" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <div id="pegawaiBulkSelection"></div>
                    <button type="submit" class="btn btn-danger btn-sm text-nowrap">
                      <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i>Hapus
                    </button>
                  </form>
                  <div class="dropdown">
                    <button class="btn btn-warning btn-sm dropdown-toggle text-nowrap" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                      Aksi
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                      <li><button type="button" id="selectAllPegawaiRows" class="dropdown-item">Pilih semua</button></li>
                      <li><button type="button" id="clearPegawaiSelection" class="dropdown-item">Batalkan pilihan</button></li>
                    </ul>
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div>

        <div class="col-12 col-xl-3" id="pegawaiFilterCol">
          <div class="card border-top border-warning">
            <div class="card-header">
              <h5 class="card-title mb-0"><i class="fa-solid fa-filter me-2"></i>Filter Pegawai</h5>
            </div>
            <div id="pegawaiFiltersBody" class="card-body collapse show">
              <div class="accordion accordion-flush mb-3" id="pegawaiFilterAccordion">
                <div class="accordion-item border-bottom border-warning">
                  <h2 class="accordion-header" id="unitKerjaFilterHeading">
                    <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#unitKerjaFilterPanel" aria-expanded="true" aria-controls="unitKerjaFilterPanel">
                      Unit Kerja
                    </button>
                  </h2>
                  <div id="unitKerjaFilterPanel" class="accordion-collapse collapse show" aria-labelledby="unitKerjaFilterHeading">
                    <div class="accordion-body px-2 py-2">
                      <label for="unitKerjaFilter" class="visually-hidden">Unit Kerja</label>
                      <select id="unitKerjaFilter" name="unit_kerja_id" form="pegawaiFilterForm" class="form-select form-select-sm select2" data-placeholder="Semua Unit Kerja">
                        <option value="">Semua Unit Kerja</option>
                        @foreach ($unitKerjaOptions as $id => $nama)
                          <option value="{{ $id }}" @selected((string) ($filters['unit_kerja_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>
                <div class="accordion-item border-bottom border-warning">
                  <h2 class="accordion-header" id="homebaseFilterHeading">
                    <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#homebaseFilterPanel" aria-expanded="true" aria-controls="homebaseFilterPanel">
                      Homebase
                    </button>
                  </h2>
                  <div id="homebaseFilterPanel" class="accordion-collapse collapse show" aria-labelledby="homebaseFilterHeading">
                    <div class="accordion-body px-2 py-2">
                      <label for="homebaseFilter" class="visually-hidden">Homebase</label>
                      <select id="homebaseFilter" name="homebase_unit_id" form="pegawaiFilterForm" class="form-select form-select-sm select2" data-placeholder="Semua Homebase">
                        <option value="">Semua Homebase</option>
                        @foreach ($homebaseOptions as $id => $nama)
                          <option value="{{ $id }}" @selected((string) ($filters['homebase_unit_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>
                <div class="accordion-item border-bottom border-warning">
                  <h2 class="accordion-header" id="hubunganKerjaFilterHeading">
                    <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#hubunganKerjaFilterPanel" aria-expanded="true" aria-controls="hubunganKerjaFilterPanel">
                      Hubungan Kerja
                    </button>
                  </h2>
                  <div id="hubunganKerjaFilterPanel" class="accordion-collapse collapse show" aria-labelledby="hubunganKerjaFilterHeading">
                    <div class="accordion-body px-2 py-2">
                      <label for="hubunganKerjaFilter" class="visually-hidden">Hubungan Kerja</label>
                      <select id="hubunganKerjaFilter" name="hubungan_kerja_id" form="pegawaiFilterForm" class="form-select form-select-sm select2" data-placeholder="Semua Hubungan Kerja">
                        <option value="">Semua Hubungan Kerja</option>
                        @foreach ($hubunganKerjaOptions as $id => $nama)
                          <option value="{{ $id }}" @selected((string) ($filters['hubungan_kerja_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>
                <div class="accordion-item border-bottom border-warning">
                  <h2 class="accordion-header" id="jabatanAkademikFilterHeading">
                    <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#jabatanAkademikFilterPanel" aria-expanded="true" aria-controls="jabatanAkademikFilterPanel">
                      Jabatan Akademik
                    </button>
                  </h2>
                  <div id="jabatanAkademikFilterPanel" class="accordion-collapse collapse show" aria-labelledby="jabatanAkademikFilterHeading">
                    <div class="accordion-body px-2 py-2">
                      <label for="jabatanAkademikFilter" class="visually-hidden">Jabatan Akademik</label>
                      <select id="jabatanAkademikFilter" name="klasifikasi_sdm_id" form="pegawaiFilterForm" class="form-select form-select-sm select2" data-placeholder="Semua Jabatan Akademik">
                        <option value="">Semua Jabatan Akademik</option>
                        @foreach ($klasifikasiSdmOptions as $id => $nama)
                          <option value="{{ $id }}" @selected((string) ($filters['klasifikasi_sdm_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>
              </div>
              <div class="d-flex gap-2">
                <button type="submit" form="pegawaiFilterForm" class="btn btn-primary btn-sm flex-grow-1">
                  <i class="fa-solid fa-magnifying-glass me-1"></i>Terapkan
                </button>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12 col-xl-9" id="pegawaiTableCol">
          <div class="card border-top border-success">
            <div class="card-header">
              <h5 class="card-title mb-0">Data Pegawai</h5>
            </div>
            <div class="card-body">
              <div class="table-responsive pegawai-table-wrap">
                {!! $dataTable->table() !!}
              </div>
              <div class="mt-2 border-start border-4 border-warning bg-warning-subtle text-body px-3 py-2 pegawai-status-legend" role="note" aria-labelledby="statusPegawaiLegendTitle">
                <div id="statusPegawaiLegendTitle" class="fw-bold mb-1 pegawai-status-legend-title">Status</div>
                <div class="row g-1">
                  <div class="col-6 col-sm-4 col-md-3">- : -- Pilih Status --</div>
                  @foreach ($statusAktifLegend as $status)
                    <div class="col-6 col-sm-4 col-md-3">{{ $status->kode }} : {{ $status->nama }}</div>
                  @endforeach
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($canCreate)
    <div class="modal fade" id="importPegawaiModal" tabindex="-1" aria-labelledby="importPegawaiModalTitle" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <form action="{{ route('pegawai.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title" id="importPegawaiModalTitle">Import Data Pegawai</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label for="pegawaiImportFile" class="form-label fw-semibold text-primary">File Excel</label>
                <input type="file" id="pegawaiImportFile" name="file" class="form-control" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
                <small class="text-muted">Format .xlsx, maksimal 10 MB. Kolom wajib hanya Nama Pegawai; kolom lain (NUP, NIDN, NUPTK, Jenis Kelamin, dll.) yang kosong otomatis ditampilkan tanda <code>-</code>.</small>
              </div>
              <p class="text-muted mb-2">
                Gunakan <strong>Nama</strong> (atau kode) relasi pada sheet Referensi (contoh: <code>Islam</code>, <code>Aktif</code>, <code>Tetap Yayasan</code>). Jenis kelamin diisi <code>L</code> atau <code>P</code>. Kolom tambahan profil pegawai (gelar, tempat lahir, kontak, KTP, NPWP, bank, dll.) bersifat opsional. Jika NUP, NIDN, atau NUPTK duplikat atau ada baris tidak valid, seluruh import dibatalkan.
              </p>
              <a href="{{ route('pegawai.import-template') }}" class="btn btn-info btn-sm text-white">
                <i class="fa-solid fa-download me-1" aria-hidden="true"></i>Download Template
              </a>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn btn-success btn-sm">
                <i class="fa-solid fa-cloud-arrow-up me-1" aria-hidden="true"></i>Import
              </button>
              <button type="button" class="btn btn-danger btn-sm" data-bs-dismiss="modal">
                <i class="fa-solid fa-xmark me-1" aria-hidden="true"></i>Batal
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  @if (app()->environment('production'))
    {!! str_replace('http:', 'https:', $dataTable->scripts()) !!}
  @else
    {!! $dataTable->scripts() !!}
  @endif

  @if ($errors->has('file') && $canCreate)
    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const importModal = document.getElementById('importPegawaiModal');
        if (importModal) {
          bootstrap.Modal.getOrCreateInstance(importModal).show();
        }
      });
    </script>
  @endif

  <script>
    const btnTogglePegawaiFilter = document.getElementById('btnTogglePegawaiFilter');
    const pegawaiFilterCol = document.getElementById('pegawaiFilterCol');
    const pegawaiTableCol = document.getElementById('pegawaiTableCol');

    btnTogglePegawaiFilter?.addEventListener('click', function () {
      if (!pegawaiFilterCol || !pegawaiTableCol) return;
      const isHidden = pegawaiFilterCol.classList.toggle('d-none');
      pegawaiTableCol.classList.toggle('col-xl-9', !isHidden);
      pegawaiTableCol.classList.toggle('col-xl-12', isHidden);
      this.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
      setTimeout(function () {
        if (window.LaravelDataTables?.['pegawai-table']) {
          window.LaravelDataTables['pegawai-table'].columns.adjust();
        }
      }, 60);
    });

    const pegawaiTable = $('#pegawai-table');
    const selectedPegawaiIds = new Set();
    const pegawaiRowCheckboxes = () => Array.from(document.querySelectorAll('#pegawai-table .pegawai-row-select'));
    const selectAllPegawai = document.getElementById('selectAllPegawai');
    const updatePegawaiSelectAll = () => {
      const checkboxes = pegawaiRowCheckboxes();
      const selectedCount = checkboxes.filter((checkbox) => selectedPegawaiIds.has(checkbox.value)).length;

      if (selectAllPegawai) {
        selectAllPegawai.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
        selectAllPegawai.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
      }
    };

    const syncPegawaiSelection = () => {
      pegawaiRowCheckboxes().forEach((checkbox) => {
        checkbox.checked = selectedPegawaiIds.has(checkbox.value);
      });
      updatePegawaiSelectAll();
    };

    pegawaiTable.on('change', '.pegawai-row-select', function () {
      if (this.checked) {
        selectedPegawaiIds.add(this.value);
      } else {
        selectedPegawaiIds.delete(this.value);
      }
      updatePegawaiSelectAll();
    });
    pegawaiTable.on('draw.dt', syncPegawaiSelection);

    document.addEventListener('change', function (event) {
      const target = event.target;
      if (!(target instanceof HTMLInputElement) || target.id !== 'selectAllPegawai') return;
      const isChecked = target.checked;
      pegawaiRowCheckboxes().forEach((checkbox) => {
        checkbox.checked = isChecked;
        if (isChecked) {
          selectedPegawaiIds.add(checkbox.value);
        } else {
          selectedPegawaiIds.delete(checkbox.value);
        }
      });
      document.querySelectorAll('#selectAllPegawai').forEach(master => {
        master.checked = isChecked;
        master.indeterminate = false;
      });
      updatePegawaiSelectAll();
    });

    document.getElementById('selectAllPegawaiRows')?.addEventListener('click', () => {
      pegawaiRowCheckboxes().forEach((checkbox) => {
        checkbox.checked = true;
        selectedPegawaiIds.add(checkbox.value);
      });
      updatePegawaiSelectAll();
    });

    document.getElementById('clearPegawaiSelection')?.addEventListener('click', () => {
      selectedPegawaiIds.clear();
      pegawaiRowCheckboxes().forEach((checkbox) => {
        checkbox.checked = false;
      });
      updatePegawaiSelectAll();
    });

    document.getElementById('pegawaiBulkDeleteForm')?.addEventListener('submit', (event) => {
      const selectionContainer = document.getElementById('pegawaiBulkSelection');
      selectionContainer.replaceChildren();
      selectedPegawaiIds.forEach((id) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'pegawai_ids[]';
        input.value = id;
        selectionContainer.appendChild(input);
      });
      const selectedCount = selectedPegawaiIds.size;

      if (selectedCount > 0 && this.dataset.confirmed !== 'true') {
        event.preventDefault();
        const formEl = this;
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            title: 'Hapus Data Pegawai?',
            text: `Yakin ingin menghapus ${selectedCount} data pegawai terpilih beserta seluruh data terkaitnya?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus',
            cancelButtonText: 'Batal',
            reverseButtons: true,
          }).then((result) => {
            if (result.isConfirmed) {
              formEl.dataset.confirmed = 'true';
              formEl.submit();
            }
          });
        } else if (window.confirm(`Yakin ingin menghapus ${selectedCount} data pegawai terpilih?`)) {
          formEl.dataset.confirmed = 'true';
          formEl.submit();
        }
      }
    });

    (() => {
      const filterForm = document.getElementById('pegawaiFilterForm');
      const searchInput = document.getElementById('pegawaiSearch');
      const resetButton = document.getElementById('resetPegawaiFilter');
      const baseIndexUrl = @json(route('pegawai.index', [], false));
      const filterSelectIds = [
        'statusPegawaiToolbar',
        'unitKerjaFilter',
        'homebaseFilter',
        'hubunganKerjaFilter',
        'jabatanAkademikFilter',
      ];

      let searchTimer = null;

      const buildFilteredUrl = () => {
        const params = new URLSearchParams();
        const keyword = searchInput ? searchInput.value.trim() : '';
        if (keyword !== '') {
          params.set('pegawai_search', keyword);
        }

        filterSelectIds.forEach((id) => {
          const el = document.getElementById(id);
          if (el && el.name && el.value !== '') {
            params.set(el.name, el.value);
          }
        });

        const query = params.toString();
        return query ? `${baseIndexUrl}?${query}` : baseIndexUrl;
      };

      const reloadPegawaiTable = () => {
        if (!$.fn.DataTable.isDataTable('#pegawai-table')) {
          return;
        }

        const nextUrl = buildFilteredUrl();
        window.history.replaceState(null, '', nextUrl);
        pegawaiTable.DataTable().ajax.url(nextUrl).load();
      };

      const scheduleSearch = () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(reloadPegawaiTable, 300);
      };

      searchInput?.addEventListener('input', scheduleSearch);
      searchInput?.addEventListener('search', () => {
        clearTimeout(searchTimer);
        reloadPegawaiTable();
      });

      filterForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(searchTimer);
        reloadPegawaiTable();
      });

      filterSelectIds.forEach((id) => {
        const selectEl = document.getElementById(id);
        if (selectEl) {
          $(selectEl).on('change', () => {
            clearTimeout(searchTimer);
            reloadPegawaiTable();
          });
        }
      });

      resetButton?.addEventListener('click', (event) => {
        event.preventDefault();
        clearTimeout(searchTimer);

        if (searchInput) {
          searchInput.value = '';
        }

        filterSelectIds.forEach((id) => {
          const selectEl = document.getElementById(id);
          if (selectEl) {
            $(selectEl).val('').trigger('change.select2');
          }
        });

        reloadPegawaiTable();
      });
    })();
  </script>
@endpush
