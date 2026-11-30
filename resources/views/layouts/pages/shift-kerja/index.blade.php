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
        <div class="page-header-actions d-flex gap-2">
          <button type="button" id="btnRefreshShiftKerja" class="btn btn-primary btn-sm" title="Muat ulang daftar">
            <i class="fa-solid fa-rotate"></i>
          </button>
          @if (auth()->user()->hasPermission('kehadiran.delete'))
            <button type="button" id="btnBulkDeleteShiftKerja" class="btn btn-danger btn-sm" disabled>
              <i class="fa-solid fa-trash-can me-1"></i> Hapus
            </button>
          @endif
          @if (auth()->user()->hasPermission('kehadiran.update'))
            <a href="{{ route('shift-kerja.create') }}" class="btn btn-success btn-sm">
              <i class="bi bi-plus-lg me-1"></i> Tambah Shift Kerja
            </a>
          @endif
        </div>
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
          @if (auth()->user()->hasPermission('kehadiran.delete'))
            <form id="bulkDeleteShiftKerjaForm" action="{{ route('shift-kerja.bulk-destroy') }}" method="POST" class="d-none">
              @csrf
              <div id="selectedShiftKerjaIds"></div>
            </form>
          @endif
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

    #shift-kerja-table .shift-kerja-select-column {
      width: 40px;
      text-align: center;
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
      const canDelete = @json(auth()->user()->hasPermission('kehadiran.delete'));
      const table = window.LaravelDataTables && window.LaravelDataTables['shift-kerja-table'];
      const refreshButton = document.getElementById('btnRefreshShiftKerja');
      const deleteButton = document.getElementById('btnBulkDeleteShiftKerja');
      const deleteForm = document.getElementById('bulkDeleteShiftKerjaForm');
      const selectedIdsContainer = document.getElementById('selectedShiftKerjaIds');
      const selectHeader = document.querySelector('#shift-kerja-table thead th.shift-kerja-select-column');

      if (canDelete && selectHeader) {
        selectHeader.innerHTML = '<input type="checkbox" class="form-check-input" id="shift-kerja-select-all" aria-label="Pilih semua shift kerja">';
      }

      function selectedCheckboxes() {
        return Array.from(document.querySelectorAll('#shift-kerja-table .shift-kerja-select:checked'));
      }

      function updateSelection() {
        const checkboxes = Array.from(document.querySelectorAll('#shift-kerja-table .shift-kerja-select'));
        const selectedCount = checkboxes.filter(function (checkbox) {
          return checkbox.checked;
        }).length;
        const selectAll = document.getElementById('shift-kerja-select-all');

        if (deleteButton) {
          deleteButton.disabled = selectedCount === 0;
        }

        if (selectAll) {
          selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
          selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
        }
      }

      if (refreshButton) {
        refreshButton.addEventListener('click', function () {
          if (table) {
            table.ajax.reload(null, false);
          }
        });
      }

      document.addEventListener('change', function (event) {
        if (event.target.matches('#shift-kerja-select-all')) {
          document.querySelectorAll('#shift-kerja-table .shift-kerja-select').forEach(function (checkbox) {
            checkbox.checked = event.target.checked;
          });
        }

        if (event.target.matches('#shift-kerja-select-all, #shift-kerja-table .shift-kerja-select')) {
          updateSelection();
        }
      });

      if (table) {
        table.on('draw', updateSelection);
      }

      if (deleteButton && deleteForm && selectedIdsContainer) {
        deleteButton.addEventListener('click', function () {
          const selected = selectedCheckboxes();

          if (selected.length === 0 || !window.confirm('Yakin ingin menghapus shift kerja yang dipilih?')) {
            return;
          }

          selectedIdsContainer.textContent = '';
          selected.forEach(function (checkbox) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = checkbox.value;
            selectedIdsContainer.appendChild(input);
          });

          deleteForm.submit();
        });
      }
    });
  </script>
@endpush
