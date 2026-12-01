@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Dokumen Internal</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Dokumen Internal</span>
          </nav>
          <span class="small text-muted">Daftar Dokumen Internal</span>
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
          <div class="row g-3 align-items-end">
            <div class="col-12 col-md-6">
              <label for="filterJenisDokumen" class="form-label fw-semibold text-primary">Jenis Dokumen</label>
              <select id="filterJenisDokumen" class="form-select form-select-sm">
                <option value="">-- Semua Jenis Dokumen --</option>
                @foreach ($jenisDokumenOptions as $jenisDokumen)
                  <option value="{{ $jenisDokumen }}" @selected($selectedJenisDokumen === $jenisDokumen)>{{ $jenisDokumen }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterMenuReferensi" class="form-label fw-semibold text-primary">Menu Referensi</label>
              <select id="filterMenuReferensi" class="form-select form-select-sm">
                <option value="">-- Semua Menu Referensi --</option>
                @foreach ($menuReferensiOptions as $menuReferensi)
                  <option value="{{ $menuReferensi }}" @selected($selectedMenuReferensi === $menuReferensi)>{{ $menuReferensi }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <label for="filterStatusDokumen" class="form-label fw-semibold text-primary">Status Dokumen</label>
              <select id="filterStatusDokumen" class="form-select form-select-sm">
                <option value="">-- Semua Status Dokumen --</option>
                @foreach ($statusDokumenOptions as $statusDokumen)
                  <option value="{{ $statusDokumen }}" @selected($selectedStatusDokumen === $statusDokumen)>{{ $statusDokumen }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12 col-md-6">
              <button type="button" id="resetDokumenFilters" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-rotate me-1"></i>Reset Filter
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
          <h5 class="card-title mb-0">Daftar Dokumen Internal</h5>
          <div class="d-flex gap-2">
            @if ($canCreate)
              <a href="{{ route('dokumen-internal.create') }}" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus me-1"></i>Tambah
              </a>
            @endif
            @if (auth()->user()->hasPermission('pegawai.delete'))
              <form id="bulkDeleteDokumenForm" action="{{ route('dokumen-internal.bulk-destroy') }}" method="POST">
                @csrf
                @method('DELETE')
                <div id="bulkDeleteDokumenIds"></div>
                <button type="button" id="bulkDeleteDokumenButton" class="btn btn-danger btn-sm">
                  <i class="fa-solid fa-trash-can me-1"></i>Hapus
                </button>
              </form>
            @endif
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive dokumen-internal-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .dokumen-internal-table-wrap,
    .dokumen-internal-table-wrap .dt-container,
    #dokumen-internal-table,
    #dokumen-internal-table th,
    #dokumen-internal-table td {
      font-size: 11px !important;
    }

    #dokumen-internal-table th,
    #dokumen-internal-table td {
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
      const table = $('#dokumen-internal-table').DataTable();
      const initialSearch = @js(request('search', ''));
      if (initialSearch) {
        table.search(initialSearch).draw();
      }

      ['#filterJenisDokumen', '#filterMenuReferensi', '#filterStatusDokumen'].forEach(function (selector) {
        $(selector).on('change', function () {
          table.draw();
        });
      });

      $('#resetDokumenFilters').on('click', function () {
        $('#filterJenisDokumen, #filterMenuReferensi, #filterStatusDokumen').val('');
        table.draw();
      });

      $('#bulkDeleteDokumenButton').on('click', function () {
        const selectedIds = $('.dokumen-internal-checkbox:checked').map(function () {
          return $(this).val();
        }).get();

        if (selectedIds.length === 0) {
          window.alert('Pilih minimal satu dokumen untuk dihapus.');
          return;
        }

        if (!window.confirm('Yakin ingin menghapus dokumen yang dipilih?')) {
          return;
        }

        const container = document.getElementById('bulkDeleteDokumenIds');
        container.replaceChildren();
        selectedIds.forEach(function (id) {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = 'dokumen_ids[]';
          input.value = id;
          container.appendChild(input);
        });
        document.getElementById('bulkDeleteDokumenForm').submit();
      });

      $('#dokumen-internal-table').on('change', '#selectAllDokumenInternal', function () {
        $('.dokumen-internal-checkbox').prop('checked', this.checked);
      });

      $('#dokumen-internal-table').on('change', '.dokumen-internal-checkbox', function () {
        const checkboxes = $('.dokumen-internal-checkbox');
        const selectedCount = checkboxes.filter(':checked').length;
        $('#selectAllDokumenInternal').prop('checked', checkboxes.length > 0 && selectedCount === checkboxes.length);
      });
    });
  </script>
@endpush
