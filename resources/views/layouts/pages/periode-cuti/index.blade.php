@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Periode Cuti</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Home</a>
            <span class="breadcrumb-item">Cuti</span>
            <span class="breadcrumb-item active">Periode Cuti</span>
          </nav>
        </div>
        <div class="page-header-actions d-flex gap-2">
          <button type="button" id="btnTambahInlinePeriodeCuti" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-lg me-1"></i> Tambah Periode
          </button>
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

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Terjadi kesalahan input:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <form id="inlineCreatePeriodeCutiForm" action="{{ route('periode-cuti.store') }}" method="POST" class="d-none">
        @csrf
      </form>
      <form id="inlineEditPeriodeCutiForm" method="POST" class="d-none">
        @csrf
        @method('PUT')
        <input type="hidden" name="periode_cuti_id">
      </form>

      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h5 class="card-title mb-0">Daftar Periode Cuti</h5>
          <span class="badge bg-primary-subtle text-primary">{{ $total }} Data</span>
        </div>
        <div class="card-body">
          <div class="table-responsive periode-cuti-table-wrap">
            {!! $dataTable->table() !!}
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .periode-cuti-table-wrap,
    .periode-cuti-table-wrap .dt-container,
    #periode-cuti-table,
    #periode-cuti-table th,
    #periode-cuti-table td {
      font-size: 11px !important;
    }

    #periode-cuti-table th,
    #periode-cuti-table td {
      padding: 0.45rem 0.6rem;
    }

    #periode-cuti-table tr.inline-form-row {
      background-color: #f8fafc;
    }

    #periode-cuti-table tr.inline-form-row input.form-control {
      font-size: 12px;
      height: 34px;
    }
  </style>
@endpush

@push('scripts')
  @php
    $oldPeriodeCutiValues = [
      'kode' => old('kode', ''),
      'nama' => old('nama', ''),
      'tanggal_mulai' => old('tanggal_mulai', ''),
      'tanggal_selesai' => old('tanggal_selesai', ''),
    ];
    $oldPeriodeCutiEditId = old('periode_cuti_id', '');
    $openPeriodeCutiCreateOnLoad = request()->boolean('create') || ($errors->any() && !$oldPeriodeCutiEditId);
  @endphp

  @if (app()->environment('production'))
    {!! str_replace('http:', 'https:', $dataTable->scripts()) !!}
  @else
    {!! $dataTable->scripts() !!}
  @endif

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const createFormId = 'inlineCreatePeriodeCutiForm';
      const editForm = document.getElementById('inlineEditPeriodeCutiForm');
      const hasErrors = @json($errors->any());
      const oldValues = @json($oldPeriodeCutiValues);
      const oldEditId = @json($oldPeriodeCutiEditId);
      const openCreateOnLoad = @json($openPeriodeCutiCreateOnLoad);

      let activeEditRow = null;
      let activeEditOriginalHtml = '';

      function cancelActiveEdit() {
        if (activeEditRow && activeEditOriginalHtml) {
          activeEditRow.innerHTML = activeEditOriginalHtml;
          activeEditRow.classList.remove('inline-form-row');
          activeEditRow = null;
          activeEditOriginalHtml = '';
        }

        const editIdInput = editForm?.querySelector('[name="periode_cuti_id"]');
        if (editIdInput) {
          editIdInput.value = '';
        }
      }

      function removeCreateRow() {
        document.getElementById('inlineCreatePeriodeCutiRow')?.remove();
      }

      function openCreateRow(values = {}) {
        cancelActiveEdit();
        const existing = document.getElementById('inlineCreatePeriodeCutiRow');
        if (existing) {
          existing.querySelector('input[name="kode"]')?.focus();
          return;
        }

        const tbody = document.querySelector('#periode-cuti-table tbody');
        if (!tbody) {
          return;
        }

        const row = document.createElement('tr');
        row.id = 'inlineCreatePeriodeCutiRow';
        row.className = 'inline-form-row';
        row.innerHTML = `
          <td><input type="text" name="kode" form="${createFormId}" class="form-control form-control-sm text-uppercase" placeholder="Contoh: CT26" maxlength="20" required></td>
          <td><input type="text" name="nama" form="${createFormId}" class="form-control form-control-sm" placeholder="Contoh: Cuti Tahunan 2026" maxlength="150" required></td>
          <td><input type="date" name="tanggal_mulai" form="${createFormId}" class="form-control form-control-sm" required></td>
          <td><input type="date" name="tanggal_selesai" form="${createFormId}" class="form-control form-control-sm" required></td>
          <td class="text-center text-nowrap">
            <div class="d-inline-flex align-items-center justify-content-center gap-1">
              <button type="submit" form="${createFormId}" class="btn btn-sm btn-success text-white d-inline-flex align-items-center justify-content-center p-0" style="width: 32px; height: 32px;" title="Simpan">
                <i class="fa-solid fa-floppy-disk"></i>
              </button>
              <button type="button" class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0 btn-cancel-inline-create-periode" style="width: 32px; height: 32px;" title="Batal">
                <i class="fa-solid fa-rotate-left"></i>
              </button>
            </div>
          </td>
        `;

        tbody.prepend(row);
        row.querySelector('input[name="kode"]').value = values.kode || '';
        row.querySelector('input[name="nama"]').value = values.nama || '';
        row.querySelector('input[name="tanggal_mulai"]').value = values.tanggal_mulai || '';
        row.querySelector('input[name="tanggal_selesai"]').value = values.tanggal_selesai || '';
        row.querySelector('input[name="kode"]').focus();
        row.querySelector('.btn-cancel-inline-create-periode').addEventListener('click', removeCreateRow);
      }

      function openEditRow(editButton, values = null) {
        removeCreateRow();
        cancelActiveEdit();

        const row = editButton.closest('tr');
        if (!row || !editForm) {
          return;
        }

        activeEditRow = row;
        activeEditOriginalHtml = row.innerHTML;
        editForm.action = editButton.dataset.action;
        editForm.querySelector('[name="periode_cuti_id"]').value = editButton.dataset.id;

        const record = values || {
          kode: editButton.dataset.kode,
          nama: editButton.dataset.nama,
          tanggal_mulai: editButton.dataset.tanggalMulai,
          tanggal_selesai: editButton.dataset.tanggalSelesai,
        };

        row.classList.add('inline-form-row');
        row.innerHTML = `
          <td><input type="text" name="kode" form="inlineEditPeriodeCutiForm" class="form-control form-control-sm text-uppercase" maxlength="20" required></td>
          <td><input type="text" name="nama" form="inlineEditPeriodeCutiForm" class="form-control form-control-sm" maxlength="150" required></td>
          <td><input type="date" name="tanggal_mulai" form="inlineEditPeriodeCutiForm" class="form-control form-control-sm" required></td>
          <td><input type="date" name="tanggal_selesai" form="inlineEditPeriodeCutiForm" class="form-control form-control-sm" required></td>
          <td class="text-center text-nowrap">
            <div class="d-inline-flex align-items-center justify-content-center gap-1">
              <button type="submit" form="inlineEditPeriodeCutiForm" class="btn btn-sm btn-success text-white d-inline-flex align-items-center justify-content-center p-0" style="width: 32px; height: 32px;" title="Simpan Perubahan">
                <i class="fa-solid fa-floppy-disk"></i>
              </button>
              <button type="button" class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0 btn-cancel-inline-edit-periode" style="width: 32px; height: 32px;" title="Batal">
                <i class="fa-solid fa-rotate-left"></i>
              </button>
            </div>
          </td>
        `;

        row.querySelector('input[name="kode"]').value = record.kode || '';
        row.querySelector('input[name="nama"]').value = record.nama || '';
        row.querySelector('input[name="tanggal_mulai"]').value = record.tanggal_mulai || '';
        row.querySelector('input[name="tanggal_selesai"]').value = record.tanggal_selesai || '';
        row.querySelector('input[name="kode"]').focus();
        row.querySelector('.btn-cancel-inline-edit-periode').addEventListener('click', cancelActiveEdit);
      }

      document.getElementById('btnTambahInlinePeriodeCuti')?.addEventListener('click', function () {
        openCreateRow();
      });

      document.addEventListener('click', function (event) {
        const target = event.target instanceof Element ? event.target : null;
        const editButton = target?.closest('.btn-inline-edit-periode');
        if (editButton) {
          openEditRow(editButton);
        }
      });

      if ((openCreateOnLoad || (hasErrors && oldEditId)) && typeof $ !== 'undefined') {
        $('#periode-cuti-table').one('draw.dt', function () {
          if (hasErrors && oldEditId) {
            const editButton = Array.from(document.querySelectorAll('.btn-inline-edit-periode'))
              .find((button) => button.dataset.id === String(oldEditId));
            if (editButton) {
              openEditRow(editButton, oldValues);
            }
            return;
          }

          if (openCreateOnLoad) {
            openCreateRow(hasErrors ? oldValues : {});
          }
        });
      }
    });
  </script>
@endpush
