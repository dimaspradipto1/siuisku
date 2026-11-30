@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Monitoring Kegiatan</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Monitoring Kegiatan</span>
          </nav>
        </div>
        <div class="page-header-actions">
          <button type="button" id="btnRefreshMonitoringKegiatan" class="btn btn-primary btn-sm" title="Muat ulang daftar">
            <i class="fa-solid fa-rotate"></i>
          </button>
        </div>
      </div>

      <div class="card border-top border-success mb-3">
        <div class="card-body">
          <form action="{{ route('monitoring-kegiatan.index') }}" method="GET" class="row align-items-end g-3">
            <div class="col-12 col-md-6">
              <label for="filterMonitoringKegiatanUnit" class="form-label fw-semibold text-primary">Unit Kerja</label>
              <select id="filterMonitoringKegiatanUnit" name="unit_kerja_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjas as $unitKerja)
                  <option value="{{ $unitKerja->id }}" @selected((string) $unitKerjaId === (string) $unitKerja->id)>
                    {{ $unitKerja->kode ? $unitKerja->kode . ' - ' : '' }}{{ $unitKerja->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-4">
              <label for="filterMonitoringKegiatanTanggal" class="form-label fw-semibold text-primary">Tanggal</label>
              <input type="date" id="filterMonitoringKegiatanTanggal" name="tanggal" class="form-control form-control-sm" value="{{ $tanggal }}" required>
            </div>
            <div class="col-12 col-md-2">
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i>Tampilkan
              </button>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
              <label for="filterMonitoringKegiatanStatus" class="form-label fw-semibold text-primary">Status</label>
              <select id="filterMonitoringKegiatanStatus" name="status_id" class="form-select form-select-sm">
                <option value="">-- Semua --</option>
                @foreach ($jenisKehadirans as $jenisKehadiran)
                  <option value="{{ $jenisKehadiran->id }}" @selected((string) $statusId === (string) $jenisKehadiran->id)>
                    {{ $jenisKehadiran->nama }}
                  </option>
                @endforeach
              </select>
            </div>
          </form>
        </div>
      </div>

      <div class="alert alert-light border py-2 small" role="note">
        Daftar hanya memuat pegawai yang memiliki presensi manual atau log Finger pada tanggal terpilih. Rencana/realisasi pekerjaan, file, dan foto belum tersedia pada sumber data saat ini, sehingga ditampilkan sebagai “-”. Kolom Verifikasi menampilkan nilai asli dari data presensi.
      </div>

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive monitoring-kegiatan-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>

  <div class="modal fade" id="monitoringKegiatanDetailModal" tabindex="-1" aria-labelledby="monitoringKegiatanDetailTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="monitoringKegiatanDetailTitle">Rincian Presensi</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">NIP</dt>
            <dd class="col-sm-8" data-detail="nip">-</dd>
            <dt class="col-sm-4">Nama</dt>
            <dd class="col-sm-8" data-detail="nama">-</dd>
            <dt class="col-sm-4">Jam Masuk</dt>
            <dd class="col-sm-8" data-detail="jam-masuk">-</dd>
            <dt class="col-sm-4">Jam Keluar</dt>
            <dd class="col-sm-8" data-detail="jam-keluar">-</dd>
            <dt class="col-sm-4">Status</dt>
            <dd class="col-sm-8" data-detail="status">-</dd>
            <dt class="col-sm-4">Verifikasi</dt>
            <dd class="col-sm-8" data-detail="verifikasi">-</dd>
            <dt class="col-sm-4">Tipe Absensi</dt>
            <dd class="col-sm-8" data-detail="tipe-absensi">-</dd>
            <dt class="col-sm-4">Keterangan</dt>
            <dd class="col-sm-8" data-detail="keterangan">-</dd>
            <dt class="col-sm-4">Kantor</dt>
            <dd class="col-sm-8" data-detail="kantor">-</dd>
          </dl>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('style')
  <style>
    .monitoring-kegiatan-table-wrap,
    .monitoring-kegiatan-table-wrap .dt-container,
    #monitoring-kegiatan-table,
    #monitoring-kegiatan-table th,
    #monitoring-kegiatan-table td {
      font-size: 11px !important;
    }

    #monitoring-kegiatan-table th,
    #monitoring-kegiatan-table td {
      padding: 0.45rem 0.55rem;
      white-space: nowrap;
    }

    #monitoring-kegiatan-table thead th {
      background-color: #0b4a81;
      color: #fff;
      vertical-align: middle;
    }

    #monitoring-kegiatan-table th:nth-child(2),
    #monitoring-kegiatan-table td:nth-child(2) {
      min-width: 150px;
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
    document.getElementById('btnRefreshMonitoringKegiatan')?.addEventListener('click', function () {
      window.LaravelDataTables['monitoring-kegiatan-table']?.ajax.reload(null, false);
    });

    document.getElementById('monitoringKegiatanDetailModal')?.addEventListener('show.bs.modal', function (event) {
      const button = event.relatedTarget;
      if (!(button instanceof HTMLElement)) {
        return;
      }

      this.querySelectorAll('[data-detail]').forEach(function (field) {
        const key = field.getAttribute('data-detail');
        field.textContent = button.getAttribute('data-' + key) || '-';
      });
    });
  </script>
@endpush
