@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Setting Kehadiran</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Home</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Setting Kehadiran</span>
          </nav>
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

      <div class="card">
        <form id="settingKehadiranForm" action="{{ route('setting-kehadiran.update') }}" method="POST">
          @csrf
          @method('PUT')

          <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="card-title mb-0">Pengaturan Umum Kehadiran</h5>
            <div class="d-flex align-items-center gap-2">
              <button type="submit" class="btn btn-sm btn-success">
                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
              </button>
              <a href="{{ route('setting-kehadiran.index') }}" class="btn btn-sm btn-warning text-white">
                <i class="fa-solid fa-rotate-left me-1"></i> Batal
              </a>
            </div>
          </div>

          <div class="card-body">
            <div class="row g-3" style="font-size: 12px;">
              <!-- Kolom Kiri -->
              <div class="col-md-6">
                <div class="row align-items-center py-2 border-bottom">
                  <label for="berlaku_keterlambatan" class="col-sm-6 col-form-label fw-semibold text-primary">Berlaku Keterlambatan</label>
                  <div class="col-sm-6">
                    <input type="checkbox" id="berlaku_keterlambatan" name="berlaku_keterlambatan" value="1" class="form-check-input" @checked(old('berlaku_keterlambatan', $setting->berlaku_keterlambatan))>
                  </div>
                </div>

                <div class="row align-items-center py-2 border-bottom">
                  <label for="toleransi_terlambat" class="col-sm-6 col-form-label fw-semibold text-primary">Toleransi Terlambat (menit)</label>
                  <div class="col-sm-6">
                    <input type="number" id="toleransi_terlambat" name="toleransi_terlambat" class="form-control form-control-sm text-end" min="0" max="999" value="{{ old('toleransi_terlambat', $setting->toleransi_terlambat) }}" title="Isian maksimal 3 karakter, harus angka" required>
                    <small class="text-muted" style="font-size: 10px;">Maksimal 3 digit angka (0–999 menit)</small>
                  </div>
                </div>

                <div class="row align-items-center py-2 border-bottom">
                  <label for="berlaku_pulang_cepat" class="col-sm-6 col-form-label fw-semibold text-primary">Berlaku Pulang Cepat</label>
                  <div class="col-sm-6">
                    <input type="checkbox" id="berlaku_pulang_cepat" name="berlaku_pulang_cepat" value="1" class="form-check-input" @checked(old('berlaku_pulang_cepat', $setting->berlaku_pulang_cepat))>
                  </div>
                </div>

                <div class="row align-items-center py-2 border-bottom">
                  <label for="toleransi_pulang_cepat" class="col-sm-6 col-form-label fw-semibold text-primary">Toleransi Pulang Cepat (menit)</label>
                  <div class="col-sm-6">
                    <input type="number" id="toleransi_pulang_cepat" name="toleransi_pulang_cepat" class="form-control form-control-sm text-end" min="0" max="999" value="{{ old('toleransi_pulang_cepat', $setting->toleransi_pulang_cepat) }}" title="Isian maksimal 3 karakter, harus angka" required>
                    <small class="text-muted" style="font-size: 10px;">Maksimal 3 digit angka (0–999 menit)</small>
                  </div>
                </div>
              </div>

              <!-- Kolom Kanan -->
              <div class="col-md-6">
                <div class="row align-items-center py-2 border-bottom">
                  <label for="wajib_foto" class="col-sm-7 col-form-label fw-semibold text-primary">Wajib Foto</label>
                  <div class="col-sm-5">
                    <input type="checkbox" id="wajib_foto" name="wajib_foto" value="1" class="form-check-input" @checked(old('wajib_foto', $setting->wajib_foto))>
                  </div>
                </div>

                <div class="row align-items-center py-2 border-bottom">
                  <label for="wajib_rencana_kegiatan" class="col-sm-7 col-form-label fw-semibold text-primary">Wajib Isi Rencana Kegiatan</label>
                  <div class="col-sm-5">
                    <input type="checkbox" id="wajib_rencana_kegiatan" name="wajib_rencana_kegiatan" value="1" class="form-check-input" @checked(old('wajib_rencana_kegiatan', $setting->wajib_rencana_kegiatan))>
                  </div>
                </div>

                <div class="row align-items-center py-2 border-bottom">
                  <label for="wajib_realisasi_kegiatan" class="col-sm-7 col-form-label fw-semibold text-primary">Wajib Isi Realisasi Kegiatan</label>
                  <div class="col-sm-5">
                    <input type="checkbox" id="wajib_realisasi_kegiatan" name="wajib_realisasi_kegiatan" value="1" class="form-check-input" @checked(old('wajib_realisasi_kegiatan', $setting->wajib_realisasi_kegiatan))>
                  </div>
                </div>

                <div class="row align-items-center py-2 border-bottom">
                  <label for="wajib_presensi_lokasi" class="col-sm-7 col-form-label fw-semibold text-primary">Wajib Presensi di Lokasi</label>
                  <div class="col-sm-5">
                    <input type="checkbox" id="wajib_presensi_lokasi" name="wajib_presensi_lokasi" value="1" class="form-check-input" @checked(old('wajib_presensi_lokasi', $setting->wajib_presensi_lokasi))>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </form>

        <!-- Hidden forms for inline Create & Edit Gedung -->
        <form id="inlineCreateGedungForm" action="{{ route('setting-kehadiran.gedung.store') }}" method="POST" class="d-none">
          @csrf
        </form>
        <form id="inlineEditGedungForm" method="POST" class="d-none">
          @csrf
          @method('PUT')
        </form>

        <!-- Section Gedung -->
        <div class="card-body border-top pt-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom border-success border-2">
            <h6 class="fw-bold text-success mb-0">Gedung</h6>
            <button type="button" id="btnTambahInlineGedung" class="btn btn-primary btn-sm">
              <i class="bi bi-plus-lg me-1"></i> Tambah Gedung
            </button>
          </div>

          <div class="table-responsive gedung-table-wrap">
            <table id="gedung-presensi-table" class="table table-hover table-bordered align-middle w-100 mb-0">
              <thead class="table-light">
                <tr>
                  <th>Nama Gedung</th>
                  <th style="width: 220px;">Latitude</th>
                  <th style="width: 220px;">Longitude</th>
                  <th class="text-end" style="width: 180px;">Radius Presensi (meter)</th>
                  <th class="text-center text-nowrap" style="width: 95px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($gedungs as $gedung)
                  <tr>
                    <td class="fw-semibold">{{ $gedung->nama_gedung }}</td>
                    <td>{{ $gedung->latitude }}</td>
                    <td>{{ $gedung->longitude }}</td>
                    <td class="text-end">{{ number_format((float) $gedung->radius_presensi, 2, '.', '') }}</td>
                    <td class="text-center text-nowrap">
                      <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        <button type="button"
                          class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0 btn-inline-edit-gedung"
                          style="width: 30px; height: 30px;"
                          title="Edit"
                          data-nama="{{ $gedung->nama_gedung }}"
                          data-latitude="{{ $gedung->latitude }}"
                          data-longitude="{{ $gedung->longitude }}"
                          data-radius="{{ number_format((float) $gedung->radius_presensi, 2, '.', '') }}"
                          data-action="{{ route('setting-kehadiran.gedung.update', $gedung) }}">
                          <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        <form action="{{ route('setting-kehadiran.gedung.destroy', $gedung) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Yakin ingin menghapus gedung presensi ini?')">
                          @csrf
                          @method('DELETE')
                          <button type="submit"
                            class="btn btn-sm btn-danger d-inline-flex align-items-center justify-content-center p-0"
                            style="width: 30px; height: 30px;"
                            title="Hapus">
                            <i class="fa-solid fa-trash-can"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr id="emptyGedungRow">
                    <td colspan="5" class="text-center text-muted py-3">Belum ada data gedung presensi.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('style')
  <style>
    .gedung-table-wrap,
    #gedung-presensi-table,
    #gedung-presensi-table th,
    #gedung-presensi-table td {
      font-size: 11px !important;
    }

    #gedung-presensi-table th,
    #gedung-presensi-table td {
      padding: 0.45rem 0.65rem;
    }

    #gedung-presensi-table tr.inline-form-row {
      background-color: #f8fafc;
    }

    #gedung-presensi-table tr.inline-form-row input.form-control {
      font-size: 12px;
      height: 32px;
    }
  </style>
@endpush

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const btnTambah = document.getElementById('btnTambahInlineGedung');
      const editForm = document.getElementById('inlineEditGedungForm');

      let activeEditRow = null;
      let activeEditOriginalHtml = '';

      function cancelActiveEdit() {
        if (activeEditRow && activeEditOriginalHtml) {
          activeEditRow.innerHTML = activeEditOriginalHtml;
          activeEditRow.classList.remove('inline-form-row');
          activeEditRow = null;
          activeEditOriginalHtml = '';
        }
      }

      function removeCreateRow() {
        const existing = document.getElementById('inlineCreateGedungRow');
        if (existing) existing.remove();
      }

      function openCreateRow() {
        cancelActiveEdit();
        const existing = document.getElementById('inlineCreateGedungRow');
        if (existing) {
          existing.querySelector('input[name="nama_gedung"]')?.focus();
          return;
        }

        const tbody = document.querySelector('#gedung-presensi-table tbody');
        if (!tbody) return;

        const tr = document.createElement('tr');
        tr.id = 'inlineCreateGedungRow';
        tr.className = 'inline-form-row';
        tr.innerHTML = `
          <td>
            <input type="text" name="nama_gedung" form="inlineCreateGedungForm" class="form-control form-control-sm" placeholder="Contoh: Gedung Rektorat UIS" maxlength="150" required>
          </td>
          <td>
            <input type="text" name="latitude" form="inlineCreateGedungForm" class="form-control form-control-sm" placeholder="1.1454969725440380" required>
          </td>
          <td>
            <input type="text" name="longitude" form="inlineCreateGedungForm" class="form-control form-control-sm" placeholder="104.0157906903628800" required>
          </td>
          <td>
            <input type="number" step="0.01" min="1" name="radius_presensi" form="inlineCreateGedungForm" class="form-control form-control-sm text-end" value="200.00" required>
          </td>
          <td class="text-center text-nowrap">
            <div class="d-inline-flex align-items-center justify-content-center gap-1">
              <button type="submit" form="inlineCreateGedungForm" class="btn btn-sm btn-success text-white d-inline-flex align-items-center justify-content-center p-0" style="width: 30px; height: 30px;" title="Simpan">
                <i class="fa-solid fa-floppy-disk"></i>
              </button>
              <button type="button" id="btnCancelInlineCreateGedung" class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0" style="width: 30px; height: 30px;" title="Batal">
                <i class="fa-solid fa-rotate-left"></i>
              </button>
            </div>
          </td>
        `;

        tbody.prepend(tr);
        tr.querySelector('input[name="nama_gedung"]')?.focus();
        tr.querySelector('#btnCancelInlineCreateGedung')?.addEventListener('click', removeCreateRow);
      }

      btnTambah?.addEventListener('click', openCreateRow);

      document.addEventListener('click', function (event) {
        const editBtn = event.target.closest('.btn-inline-edit-gedung');
        if (!editBtn) return;

        removeCreateRow();
        cancelActiveEdit();

        const tr = editBtn.closest('tr');
        if (!tr || !editForm) return;

        activeEditRow = tr;
        activeEditOriginalHtml = tr.innerHTML;
        editForm.setAttribute('action', editBtn.dataset.action || '');

        tr.classList.add('inline-form-row');
        tr.innerHTML = `
          <td>
            <input type="text" name="nama_gedung" form="inlineEditGedungForm" class="form-control form-control-sm" maxlength="150" required>
          </td>
          <td>
            <input type="text" name="latitude" form="inlineEditGedungForm" class="form-control form-control-sm" required>
          </td>
          <td>
            <input type="text" name="longitude" form="inlineEditGedungForm" class="form-control form-control-sm" required>
          </td>
          <td>
            <input type="number" step="0.01" min="1" name="radius_presensi" form="inlineEditGedungForm" class="form-control form-control-sm text-end" required>
          </td>
          <td class="text-center text-nowrap">
            <div class="d-inline-flex align-items-center justify-content-center gap-1">
              <button type="submit" form="inlineEditGedungForm" class="btn btn-sm btn-success text-white d-inline-flex align-items-center justify-content-center p-0" style="width: 30px; height: 30px;" title="Simpan Perubahan">
                <i class="fa-solid fa-floppy-disk"></i>
              </button>
              <button type="button" class="btn btn-sm btn-warning text-white d-inline-flex align-items-center justify-content-center p-0 btn-cancel-inline-edit-gedung" style="width: 30px; height: 30px;" title="Batal">
                <i class="fa-solid fa-rotate-left"></i>
              </button>
            </div>
          </td>
        `;

        tr.querySelector('input[name="nama_gedung"]').value = editBtn.dataset.nama || '';
        tr.querySelector('input[name="latitude"]').value = editBtn.dataset.latitude || '';
        tr.querySelector('input[name="longitude"]').value = editBtn.dataset.longitude || '';
        tr.querySelector('input[name="radius_presensi"]').value = editBtn.dataset.radius || '200.00';
        tr.querySelector('input[name="nama_gedung"]')?.focus();

        tr.querySelector('.btn-cancel-inline-edit-gedung')?.addEventListener('click', cancelActiveEdit);
      });
    });
  </script>
@endpush
