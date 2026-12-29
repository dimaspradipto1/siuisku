@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Monitoring Presensi</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Monitoring Presensi</span>
          </nav>
        </div>
        <div class="page-header-actions">
          <button type="button" id="btnRefreshMonitoringPresensi" class="btn btn-primary btn-sm" title="Muat ulang daftar">
            <i class="fa-solid fa-rotate"></i>
          </button>
        </div>
      </div>

      <div class="card border-top border-success mb-3">
        <div class="card-header bg-white">
          <h5 class="card-title mb-0">Daftar Monitoring Presensi</h5>
        </div>
        <div class="card-body">
          <form action="{{ route('monitoring-presensi.index') }}" method="GET" class="row align-items-end g-3">
            <div class="col-12 col-md-6 col-xl-3">
              <label for="filterMonitoringUnit" class="form-label fw-semibold text-primary">Unit Kerja</label>
              <select id="filterMonitoringUnit" name="unit_kerja_id" class="form-select form-select-sm select2">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjas as $unitKerja)
                  <option value="{{ $unitKerja->id }}" @selected((string) $unitKerjaId === (string) $unitKerja->id)>
                    {{ $unitKerja->kode ? $unitKerja->kode . ' - ' : '' }}{{ $unitKerja->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
              <label for="filterMonitoringMonth" class="form-label fw-semibold text-primary">Bulan</label>
              <select id="filterMonitoringMonth" name="month" class="form-select form-select-sm" required>
                @foreach ($months as $monthNumber => $monthName)
                  <option value="{{ $monthNumber }}" @selected($month === $monthNumber)>{{ $monthName }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
              <label for="filterMonitoringYear" class="form-label fw-semibold text-primary">Tahun</label>
              <select id="filterMonitoringYear" name="year" class="form-select form-select-sm" required>
                @foreach ($years as $yearOption)
                  <option value="{{ $yearOption }}" @selected($year === $yearOption)>{{ $yearOption }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6 col-xl-3">
              <label for="filterMonitoringStatus" class="form-label fw-semibold text-primary">Status Presensi</label>
              <select id="filterMonitoringStatus" name="status_id" class="form-select form-select-sm">
                <option value="">-- Semua Status Presensi --</option>
                @foreach ($jenisKehadirans as $jenisKehadiran)
                  <option value="{{ $jenisKehadiran->id }}" @selected((string) $statusId === (string) $jenisKehadiran->id)>
                    {{ $jenisKehadiran->nama }}
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6 col-xl-2">
              <label for="filterMonitoringLokasi" class="form-label fw-semibold text-primary">Lokasi</label>
              <select id="filterMonitoringLokasi" name="lokasi" class="form-select form-select-sm">
                <option value="">-- Semua Lokasi --</option>
                @foreach ($lokasis as $namaLokasi)
                  <option value="{{ $namaLokasi }}" @selected($lokasi === $namaLokasi)>{{ $namaLokasi }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-xl-2">
              <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i>Tampilkan
              </button>
            </div>
          </form>
        </div>
      </div>

      <div class="alert alert-light border py-2 small" role="note">
        Periode gaji: {{ $periodStart->locale('id')->translatedFormat('d F Y') }} – {{ $periodEnd->locale('id')->translatedFormat('d F Y') }}. Status harian tanpa catatan ditampilkan sebagai Alpha; pegawai tanpa catatan pada seluruh periode tidak ditampilkan.
      </div>

      <div class="card border-top border-success">
        <div class="card-header">
          <div>
            <h5 class="card-title mb-1">Rincian Kehadiran</h5>
            <p class="small text-muted mb-0">Status dan jam presensi pegawai per hari pada periode terpilih.</p>
          </div>
        </div>
        <div class="card-body">
          <div class="monitoring-presensi-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .monitoring-presensi-table-wrap {
      width: 100%;
      max-width: 100%;
      min-width: 0;
      overflow: hidden;
    }

    .monitoring-presensi-table-wrap .dt-container {
      width: 100%;
      max-width: 100%;
      min-width: 0;
      font-size: 12px !important;
    }

    .monitoring-presensi-table-wrap .dt-container > .row {
      margin-left: 0;
      margin-right: 0;
      max-width: 100%;
    }

    .monitoring-presensi-table-wrap .dt-layout-row.dt-layout-table,
    .monitoring-presensi-table-wrap .col-12:has(> #monitoring-presensi-table),
    .monitoring-presensi-table-wrap .monitoring-table-scroll-x {
      width: 100%;
      max-width: 100%;
      min-width: 0;
      padding-left: 0;
      padding-right: 0;
      overflow-x: auto !important;
      overflow-y: visible;
      -webkit-overflow-scrolling: touch;
      scrollbar-color: #94a3b8 #f1f5f9;
      scrollbar-width: thin;
      padding-bottom: 6px;
    }

    #monitoring-presensi-table,
    #monitoring-presensi-table th,
    #monitoring-presensi-table td {
      font-size: 12px !important;
    }

    #monitoring-presensi-table th,
    #monitoring-presensi-table td {
      padding: 0.6rem 0.65rem;
      white-space: nowrap;
    }

    #monitoring-presensi-table thead th {
      background-color: #0b4a81;
      color: #fff;
      font-weight: 600;
      letter-spacing: 0.02em;
      vertical-align: middle;
    }

    #monitoring-presensi-table th:first-child,
    #monitoring-presensi-table td:first-child {
      min-width: 220px;
      position: sticky;
      left: 0;
      z-index: 1;
      background-color: #fff;
      white-space: normal;
    }

    #monitoring-presensi-table thead th:first-child {
      z-index: 2;
      background-color: #0b4a81;
    }

    #monitoring-presensi-table th:not(:first-child),
    #monitoring-presensi-table td:not(:first-child) {
      min-width: 92px;
    }

    .monitoring-attendance-cell {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.2rem;
    }

    .monitoring-attendance-cell .badge {
      max-width: 78px;
      overflow: hidden;
      padding: 0.3rem 0.6rem;
      border-radius: 999px;
      text-overflow: ellipsis;
      font-size: 10px;
      font-weight: 600;
    }

    .monitoring-attendance-cell .text-muted {
      font-variant-numeric: tabular-nums;
      font-size: 11px;
    }

    [data-theme="dark"] .monitoring-presensi-table-wrap .monitoring-table-scroll-x,
    [data-theme="dark"] .monitoring-presensi-table-wrap .col-12:has(> #monitoring-presensi-table) {
      scrollbar-color: #475569 #111a2e;
    }

    [data-theme="dark"] #monitoring-presensi-table td:first-child {
      background-color: #111a2e;
    }

    [data-theme="dark"] #monitoring-presensi-table thead th:first-child {
      background-color: #0b4a81;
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
      const tableEl = document.getElementById('monitoring-presensi-table');
      const applyScrollContainer = function () {
        if (!tableEl) return;
        const colWrap = tableEl.closest('.col-12') || tableEl.parentElement;
        if (colWrap) {
          colWrap.classList.add('monitoring-table-scroll-x');
        }
      };

      applyScrollContainer();
      if (tableEl) {
        tableEl.addEventListener('init.dt', applyScrollContainer);
      }

      const table = window.LaravelDataTables && window.LaravelDataTables['monitoring-presensi-table'];
      const refreshButton = document.getElementById('btnRefreshMonitoringPresensi');

      if (refreshButton && table) {
        refreshButton.addEventListener('click', function () {
          table.ajax.reload(null, false);
        });
      }
    });
  </script>
@endpush
