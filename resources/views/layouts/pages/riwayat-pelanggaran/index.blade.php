@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Riwayat Pelanggaran</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kompensasi</span>
            <span class="breadcrumb-item active">Pelanggaran</span>
          </nav>
          <span class="small text-muted">Daftar Pelanggaran Pegawai</span>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="card border-top border-success mb-3">
        <div class="card-body">
          <form action="{{ route('riwayat-pelanggaran.index') }}" method="GET" class="row align-items-end g-3">
            <div class="col-12 col-md-6">
              <label for="filterPelanggaranUnit" class="form-label fw-semibold text-primary">Unit Kerja</label>
              <select id="filterPelanggaranUnit" name="unit_kerja_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjas as $unitKerja)
                  <option value="{{ $unitKerja->id }}" @selected((string) $selectedUnitId === (string) $unitKerja->id)>
                    {{ $unitKerja->kode }} - {{ $unitKerja->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterPelanggaranKlasifikasi" class="form-label fw-semibold text-primary">Jabatan Akademik</label>
              <select id="filterPelanggaranKlasifikasi" name="klasifikasi_sdm_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Jabatan Akademik --</option>
                @foreach ($klasifikasiSdms as $klasifikasiSdm)
                  <option value="{{ $klasifikasiSdm->id }}" @selected((string) $selectedKlasifikasiId === (string) $klasifikasiSdm->id)>
                    {{ $klasifikasiSdm->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterPelanggaranJenis" class="form-label fw-semibold text-primary">Jenis Pelanggaran</label>
              <select id="filterPelanggaranJenis" name="jenis_pelanggaran_id" class="form-select form-select-sm">
                <option value="">-- Semua Jenis Pelanggaran --</option>
                @foreach ($jenisPelanggarans as $jenisPelanggaran)
                  <option value="{{ $jenisPelanggaran->id }}" @selected((string) $selectedJenisId === (string) $jenisPelanggaran->id)>
                    {{ $jenisPelanggaran->nama }}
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

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
          <h5 class="card-title mb-0">Daftar Pelanggaran</h5>
          @if ($canCreate)
            <a href="{{ route('riwayat-pelanggaran.create') }}" class="btn btn-success btn-sm">
              <i class="fa-solid fa-plus me-1"></i>Tambah
            </a>
          @endif
        </div>
        <div class="card-body">
          <div class="table-responsive riwayat-pelanggaran-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .riwayat-pelanggaran-table-wrap,
    .riwayat-pelanggaran-table-wrap .dt-container,
    #riwayat-pelanggaran-table,
    #riwayat-pelanggaran-table th,
    #riwayat-pelanggaran-table td {
      font-size: 11px !important;
    }

    #riwayat-pelanggaran-table th,
    #riwayat-pelanggaran-table td {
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
@endpush
