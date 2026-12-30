@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Sisa Cuti Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Cuti</span>
            <span class="breadcrumb-item active">Monitoring Sisa Cuti</span>
          </nav>
        </div>
        <div class="page-header-actions">
          <button type="button" id="btnRefreshSisaCuti" class="btn btn-primary btn-sm" title="Muat ulang daftar">
            <i class="fa-solid fa-rotate"></i>
          </button>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Permintaan belum dapat diproses:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="card border-top border-success mb-3">
        <div class="card-body">
          <form action="{{ route('monitoring-sisa-cuti.index') }}" method="GET" class="row align-items-end g-3">
            <div class="col-12 col-md-6">
              <label for="filterSisaCutiUnit" class="form-label fw-semibold text-primary">Unit Kerja</label>
              <select id="filterSisaCutiUnit" name="unit_kerja_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjas as $unitKerja)
                  <option value="{{ $unitKerja->id }}" @selected((string) $selectedUnitId === (string) $unitKerja->id)>
                    {{ $unitKerja->kode ? $unitKerja->kode . ' - ' : '' }}{{ $unitKerja->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterSisaCutiPeriode" class="form-label fw-semibold text-primary">Periode Cuti</label>
              <select id="filterSisaCutiPeriode" name="periode_cuti_id" class="form-select form-select-sm">
                <option value="">-- Semua Periode --</option>
                @foreach ($periodeCutis as $periodeCuti)
                  <option value="{{ $periodeCuti->id }}" @selected((string) $selectedPeriodId === (string) $periodeCuti->id)>
                    {{ $periodeCuti->kode }} - {{ $periodeCuti->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterSisaCutiJenis" class="form-label fw-semibold text-primary">Jenis Cuti</label>
              <select id="filterSisaCutiJenis" name="jenis_cuti_id" class="form-select form-select-sm">
                <option value="">-- Semua Jenis Cuti --</option>
                @foreach ($jenisCutis as $jenisCuti)
                  <option value="{{ $jenisCuti->id }}" @selected((string) $selectedTypeId === (string) $jenisCuti->id)>
                    {{ $jenisCuti->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-3">
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i>Tampilkan
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="alert alert-light border py-2 small" role="note">
        <strong>Cuti Dipakai</strong> mencakup cuti yang Disetujui dan izin yang Disetujui dengan aturan potong cuti.
        Pengajuan yang menunggu validasi belum dihitung sebagai pemakaian, tetapi tetap memesan jatah.
      </div>

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div class="d-flex align-items-center gap-2">
            <h5 class="card-title mb-0">Daftar Sisa Cuti Pegawai</h5>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-info btn-sm text-white" data-bs-toggle="modal" data-bs-target="#sisaCutiImportModal" @disabled($selectedTypeId === null)>
              <i class="fa-solid fa-cloud-arrow-up me-1"></i>Import
            </button>
            <form action="{{ route('monitoring-sisa-cuti.generate') }}" method="POST">
              @csrf
              <input type="hidden" name="periode_cuti_id" value="{{ $selectedPeriodId }}">
              <input type="hidden" name="unit_kerja_id" value="{{ $selectedUnitId }}">
              <button type="submit" class="btn btn-warning btn-sm text-white" @disabled($selectedPeriodId === null || $annualTypeId === null)>
                <i class="fa-solid fa-check me-1"></i>Generate Jatah Cuti Tahunan
              </button>
            </form>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive monitoring-sisa-cuti-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>

  <div class="modal fade" id="sisaCutiImportModal" tabindex="-1" aria-labelledby="sisaCutiImportTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('monitoring-sisa-cuti.import') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <input type="hidden" name="unit_kerja_id" value="{{ $selectedUnitId }}">
          <input type="hidden" name="periode_cuti_id" value="{{ $selectedPeriodId }}">
          <input type="hidden" name="jenis_cuti_id" value="{{ $selectedTypeId }}">
          <div class="modal-header">
            <h5 class="modal-title" id="sisaCutiImportTitle">Import Sisa Cuti Pegawai</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <label for="sisaCutiImportFile" class="form-label fw-semibold text-primary">File Upload</label>
            <input id="sisaCutiImportFile" type="file" name="file" class="form-control" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
            <div class="form-text">xlsx, xls (maksimal 10 MB)</div>
            <hr>
            <p class="small text-muted mb-2">
              Pastikan susunan kolom sesuai template. Periode pada setiap baris harus sudah tersedia di menu Periode Cuti.
            </p>
            <a href="{{ route('monitoring-sisa-cuti.template') }}" class="btn btn-info btn-sm text-white">
              <i class="fa-solid fa-download me-1"></i>Download Template
            </a>
            <p class="small text-muted mt-2 mb-0">
              Jenis cuti yang dipakai saat impor mengikuti filter Jenis Cuti pada halaman ini.
            </p>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success btn-sm text-white">
              <i class="fa-solid fa-cloud-arrow-up me-1"></i>Import
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="sisaCutiDetailModal" tabindex="-1" aria-labelledby="sisaCutiDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="sisaCutiDetailTitle">Rincian Sisa Cuti Pegawai</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">NUP</dt>
            <dd class="col-sm-8" data-detail="nip">-</dd>
            <dt class="col-sm-4">Nama Pegawai</dt>
            <dd class="col-sm-8" data-detail="nama">-</dd>
            <dt class="col-sm-4">Unit Kerja</dt>
            <dd class="col-sm-8" data-detail="unit">-</dd>
            <dt class="col-sm-4">Periode Cuti</dt>
            <dd class="col-sm-8" data-detail="periode">-</dd>
            <dt class="col-sm-4">Jenis Cuti</dt>
            <dd class="col-sm-8" data-detail="jenis">-</dd>
            <dt class="col-sm-4">Jumlah Cuti</dt>
            <dd class="col-sm-8" data-detail="jumlah">-</dd>
            <dt class="col-sm-4">Cuti Dipakai</dt>
            <dd class="col-sm-8 fw-semibold text-danger" data-detail="dipakai">-</dd>
            <dt class="col-sm-4">Sisa Cuti</dt>
            <dd class="col-sm-8 fw-semibold text-success" data-detail="sisa">-</dd>
          </dl>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="sisaCutiEditModal" tabindex="-1" aria-labelledby="sisaCutiEditTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="sisaCutiEditForm" method="POST">
          @csrf
          @method('PUT')
          <div class="modal-header">
            <h5 class="modal-title" id="sisaCutiEditTitle">Ubah Jumlah Cuti</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <label for="sisaCutiEditJumlah" class="form-label">Jumlah Cuti</label>
            <input id="sisaCutiEditJumlah" type="number" name="jumlah_cuti" class="form-control" min="0" max="99999.99" step="0.01" required>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('style')
  <style>
    .monitoring-sisa-cuti-table-wrap,
    .monitoring-sisa-cuti-table-wrap .dt-container,
    #monitoring-sisa-cuti-table,
    #monitoring-sisa-cuti-table th,
    #monitoring-sisa-cuti-table td {
      font-size: 11px !important;
    }

    #monitoring-sisa-cuti-table th,
    #monitoring-sisa-cuti-table td {
      padding: 0.45rem 0.55rem;
      white-space: nowrap;
    }

    #monitoring-sisa-cuti-table thead th {
      background-color: #0b4a81;
      color: #fff;
      vertical-align: middle;
    }

    #monitoring-sisa-cuti-table th:nth-child(2),
    #monitoring-sisa-cuti-table td:nth-child(2) {
      min-width: 180px;
      white-space: normal;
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
    document.getElementById('btnRefreshSisaCuti')?.addEventListener('click', function () {
      window.LaravelDataTables?.['monitoring-sisa-cuti-table']?.ajax.reload(null, false);
    });

    document.getElementById('sisaCutiDetailModal')?.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      if (!(button instanceof HTMLElement)) {
        return;
      }

      this.querySelectorAll('[data-detail]').forEach(function (field) {
        const key = field.getAttribute('data-detail');
        field.textContent = button.getAttribute('data-' + key) || '-';
      });
    });

    document.getElementById('sisaCutiEditModal')?.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      if (!(button instanceof HTMLElement)) {
        return;
      }

      const form = document.getElementById('sisaCutiEditForm');
      form.action = button.getAttribute('data-action');
      form.querySelector('[name="jumlah_cuti"]').value = button.getAttribute('data-jumlah');
    });
  </script>
@endpush
