@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Rekapitulasi Presensi</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Rekap Kehadiran</span>
          </nav>
        </div>
        <div class="page-header-actions">
          <button type="button" id="btnRefreshRekapKehadiran" class="btn btn-primary btn-sm" title="Muat ulang rekap">
            <i class="fa-solid fa-rotate"></i>
          </button>
        </div>
      </div>

      <div class="card border-top border-success mb-3">
        <div class="card-header bg-white">
          <h5 class="card-title mb-0">Rekapitulasi Presensi Pegawai</h5>
        </div>
        <div class="card-body">
          <form action="{{ route('rekap-kehadiran.index') }}" method="GET" class="row align-items-end g-3">
            <div class="col-12 col-md-6 col-xl-3">
              <label for="filterRekapTanggalAwal" class="form-label fw-semibold text-primary">Tanggal Awal</label>
              <input type="date" id="filterRekapTanggalAwal" name="tanggal_awal" class="form-control form-control-sm" value="{{ $tanggalAwal }}" required>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
              <label for="filterRekapTanggalAkhir" class="form-label fw-semibold text-primary">Tanggal Akhir</label>
              <input type="date" id="filterRekapTanggalAkhir" name="tanggal_akhir" class="form-control form-control-sm" value="{{ $tanggalAkhir }}" required>
            </div>
            <div class="col-12 col-md-8 col-xl-4">
              <label for="filterRekapUnit" class="form-label fw-semibold text-primary">Unit Kerja</label>
              <select id="filterRekapUnit" name="unit_kerja_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjas as $unitKerja)
                  <option value="{{ $unitKerja->id }}" @selected((string) $unitKerjaId === (string) $unitKerja->id)>
                    {{ $unitKerja->kode ? $unitKerja->kode . ' - ' : '' }}{{ $unitKerja->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-4 col-xl-2">
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i>Tampilkan
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="alert alert-light border py-2 small" role="note">
        Rekap menggabungkan input presensi harian dan log Finger. Jika keduanya ada pada tanggal yang sama, input harian menjadi acuan. Hari Kerja menghitung tanggal unik yang memiliki catatan presensi; pegawai tanpa catatan pada rentang ini tidak ditampilkan.
      </div>

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive rekap-kehadiran-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .rekap-kehadiran-table-wrap,
    .rekap-kehadiran-table-wrap .dt-container,
    #rekap-kehadiran-table,
    #rekap-kehadiran-table th,
    #rekap-kehadiran-table td {
      font-size: 11px !important;
    }

    #rekap-kehadiran-table th,
    #rekap-kehadiran-table td {
      padding: 0.45rem 0.55rem;
      white-space: nowrap;
    }

    #rekap-kehadiran-table thead th {
      background-color: #0b4a81;
      color: #fff;
      vertical-align: middle;
    }

    #rekap-kehadiran-table th:nth-child(2),
    #rekap-kehadiran-table td:nth-child(2) {
      min-width: 190px;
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
    document.getElementById('btnRefreshRekapKehadiran')?.addEventListener('click', function () {
      window.LaravelDataTables['rekap-kehadiran-table']?.ajax.reload(null, false);
    });
  </script>
@endpush
