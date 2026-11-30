@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Shift Kerja <small class="fs-6 text-muted">Daftar Shift Kerja</small></h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Shift Kerja</span>
          </nav>
        </div>
        @if (auth()->user()->hasPermission('kehadiran.update'))
          <div class="page-header-actions">
            <a href="{{ route('shift-kerja.create') }}" class="btn btn-success btn-sm">
              <i class="bi bi-plus-lg me-1"></i> Tambah Shift Kerja
            </a>
          </div>
        @endif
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

      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between border-top border-2 border-success">
          <h5 class="card-title mb-0">Daftar Shift Kerja</h5>
          <span class="badge bg-primary-subtle text-primary">{{ number_format($total) }} Data</span>
        </div>
        <div class="card-body">
          <div class="table-responsive shift-kerja-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .shift-kerja-table-wrap,
    .shift-kerja-table-wrap .dt-container,
    #shift-kerja-table,
    #shift-kerja-table th,
    #shift-kerja-table td {
      font-size: 11px !important;
    }

    #shift-kerja-table th,
    #shift-kerja-table td {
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
