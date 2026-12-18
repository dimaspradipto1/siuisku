@extends('layouts.dashboard.template')

@section('content')
  @php
    $isKeluarga = ($section ?? '') === 'keluarga';
    $activeHubungan = in_array($sub ?? '', ['pasangan', 'anak', 'orang_tua'], true) ? $sub : '';
    $hubunganLabels = \App\Models\KeluargaPegawai::HUBUNGAN_OPTIONS;
    $addButtonLabel = $activeHubungan !== '' ? 'Tambah '.($hubunganLabels[$activeHubungan] ?? 'Keluarga') : 'Tambah Data Keluarga';
  @endphp
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">{{ $title }}</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Data Riwayat</span>
            <span class="breadcrumb-item active">{{ $title }}</span>
          </nav>
        </div>
        @if ($isKeluarga && $pegawai)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" id="btnOpenTambahKeluarga">
              <i class="bi bi-plus-lg me-1"></i>{{ $addButtonLabel }}
            </button>
          </div>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data belum dapat disimpan:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ($isKeluarga && $pegawai)
        <div class="d-flex flex-wrap gap-2 mb-3">
          <a href="{{ route('portal.riwayat', ['section' => 'keluarga']) }}"
             class="btn btn-sm {{ $activeHubungan === '' ? 'btn-primary' : 'btn-outline-secondary' }}">
            Semua
          </a>
          @foreach ($hubunganLabels as $kodeHub => $labelHub)
            <a href="{{ route('portal.riwayat', ['section' => 'keluarga', 'sub' => $kodeHub]) }}"
               class="btn btn-sm {{ $activeHubungan === $kodeHub ? 'btn-primary' : 'btn-outline-secondary' }}">
              {{ $labelHub }}
            </a>
          @endforeach
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-body">
          @if (! $pegawai)
            <div class="alert alert-warning mb-0">Akun Anda belum tertaut ke data pegawai.</div>
          @elseif ($isKeluarga)
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">#</th>
                    <th>Nama Lengkap</th>
                    <th>Hubungan</th>
                    <th class="text-center">L/P</th>
                    <th>Tempat, Tanggal Lahir</th>
                    <th>Pekerjaan</th>
                    @if ($activeHubungan === '' || $activeHubungan === 'pasangan')
                      <th>No. Kartu Nikah</th>
                    @endif
                    <th>Status Validasi</th>
                    <th class="text-center" style="width: 110px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($rows as $idx => $row)
                    @php
                      $isApproved = $row->status === \App\Models\KeluargaPegawai::STATUS_DISETUJUI;
                      $ttlParts = array_filter([
                          $row->tempat_lahir,
                          $row->tanggal_lahir?->locale('id')->translatedFormat('d F Y'),
                      ]);
                    @endphp
                    <tr>
                      <td>{{ $idx + 1 }}</td>
                      <td>
                        <div class="fw-semibold">{{ $row->nama }}</div>
                        @if ($row->status_hubungan)
                          <small class="text-muted">{{ $row->status_hubungan }}</small>
                        @endif
                      </td>
                      <td><span class="badge bg-light text-dark border">{{ $row->hubunganLabel() }}</span></td>
                      <td class="text-center">{{ $row->jenis_kelamin === 'L' ? 'Laki-laki' : ($row->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</td>
                      <td>{{ $ttlParts !== [] ? implode(', ', $ttlParts) : '-' }}</td>
                      <td>{{ $row->pekerjaan ?: '-' }}</td>
                      @if ($activeHubungan === '' || $activeHubungan === 'pasangan')
                        <td>{{ $row->kartu_nikah ?: '-' }}</td>
                      @endif
                      <td>
                        <span class="badge {{ $row->statusBadgeClass() }}">{{ $row->statusLabel() }}</span>
                        @if ($row->catatan_validasi)
                          <div class="small text-muted mt-1">{{ $row->catatan_validasi }}</div>
                        @endif
                      </td>
                      <td class="text-center text-nowrap">
                        @if (! $isApproved)
                          <button type="button"
                                  class="btn btn-sm btn-outline-primary btn-edit-keluarga"
                                  title="Ubah data"
                                  data-id="{{ $row->id }}"
                                  data-action="{{ route('portal.keluarga.update', $row) }}"
                                  data-hubungan="{{ $row->hubungan }}"
                                  data-nama="{{ $row->nama }}"
                                  data-jenis-kelamin="{{ $row->jenis_kelamin }}"
                                  data-tempat-lahir="{{ $row->tempat_lahir }}"
                                  data-tanggal-lahir="{{ $row->tanggal_lahir?->format('Y-m-d') }}"
                                  data-status-hubungan="{{ $row->status_hubungan }}"
                                  data-kartu-nikah="{{ $row->kartu_nikah }}"
                                  data-pekerjaan="{{ $row->pekerjaan }}">
                            <i class="bi bi-pencil"></i>
                          </button>
                          <form action="{{ route('portal.keluarga.destroy', $row) }}" method="POST" class="d-inline form-delete-keluarga" data-nama="{{ $row->nama }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus data">
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        @else
                          <span class="text-muted small" title="Data sudah disetujui"><i class="bi bi-lock-fill"></i></span>
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="{{ ($activeHubungan === '' || $activeHubungan === 'pasangan') ? 9 : 8 }}" class="text-center text-muted py-4">
                        Belum ada catatan pada bagian <strong>{{ $title }}</strong>. Klik <strong>{{ $addButtonLabel }}</strong> untuk menambahkan.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @else
            <div class="table-responsive">
              <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
                <thead class="table-light">
                  <tr><th>#</th><th>Uraian / Keterangan</th><th>Status Validasi</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                  @forelse ($rows as $idx => $row)
                    <tr>
                      <td>{{ $idx + 1 }}</td>
                      <td>
                        {{ $row->nama ?? $row->nama_instansi ?? $row->nama_diklat ?? $row->jenisRiwayat?->nama ?? $row->no_sk ?? 'Data Riwayat #'.$row->id }}
                      </td>
                      <td><span class="badge bg-info-subtle text-info">{{ ucfirst((string) ($row->status ?? 'tercatat')) }}</span></td>
                      <td>{{ $row->created_at?->locale('id')->translatedFormat('d F Y') ?: '-' }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada catatan pada bagian <strong>{{ $title }}</strong>.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    </div>
  </main>

  @if ($isKeluarga && $pegawai)
    <div class="modal fade" id="keluargaFormModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form id="keluargaForm" action="{{ route('portal.keluarga.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_method" id="keluargaFormMethod" value="POST">
            <div class="modal-header">
              <h5 class="modal-title" id="keluargaModalTitle">{{ $addButtonLabel }}</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-2">
                <div class="col-12 col-sm-6">
                  <label for="keluargaHubungan" class="form-label">Hubungan Keluarga <span class="text-danger">*</span></label>
                  <select id="keluargaHubungan" name="hubungan" class="form-select form-select-sm" required>
                    <option value="" disabled @selected($activeHubungan === '')>-- Pilih Hubungan --</option>
                    @foreach ($hubunganLabels as $kodeHub => $labelHub)
                      <option value="{{ $kodeHub }}" @selected($activeHubungan === $kodeHub)>{{ $labelHub }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaStatusHubungan" class="form-label">Status Hubungan</label>
                  <select id="keluargaStatusHubungan" name="status_hubungan" class="form-select form-select-sm">
                    <option value="">-- Pilih Status --</option>
                  </select>
                </div>
                <div class="col-12">
                  <label for="keluargaNama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                  <input type="text" id="keluargaNama" name="nama" class="form-control form-control-sm" maxlength="150" placeholder="Nama lengkap anggota keluarga" required>
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaJk" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                  <select id="keluargaJk" name="jenis_kelamin" class="form-select form-select-sm" required>
                    <option value="" selected disabled>-- Pilih Jenis Kelamin --</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                  </select>
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaPekerjaan" class="form-label">Pekerjaan</label>
                  <input type="text" id="keluargaPekerjaan" name="pekerjaan" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: Ibu Rumah Tangga / Pelajar / Karyawan">
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaTempatLahir" class="form-label">Tempat Lahir</label>
                  <input type="text" id="keluargaTempatLahir" name="tempat_lahir" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: Batam">
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaTanggalLahir" class="form-label">Tanggal Lahir</label>
                  <input type="date" id="keluargaTanggalLahir" name="tanggal_lahir" class="form-control form-control-sm">
                </div>
                <div class="col-12" id="keluargaKartuNikahWrap">
                  <label for="keluargaKartuNikah" class="form-label">No. Kartu Nikah / Buku Nikah</label>
                  <input type="text" id="keluargaKartuNikah" name="kartu_nikah" class="form-control form-control-sm" maxlength="80" placeholder="Opsional — khusus untuk Pasangan">
                </div>
              </div>
              <div class="form-text mt-2">
                Data keluarga yang ditambahkan akan berstatus <strong>Diajukan</strong> dan diteruskan ke SDM untuk divalidasi.
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm" id="keluargaSubmitBtn">
                <i class="bi bi-check-lg me-1"></i>Simpan Data
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@if ($isKeluarga && $pegawai)
  @push('scripts')
    <script>
      (function () {
        const modalEl = document.getElementById('keluargaFormModal');
        const formEl = document.getElementById('keluargaForm');
        const methodEl = document.getElementById('keluargaFormMethod');
        const titleEl = document.getElementById('keluargaModalTitle');
        const hubunganEl = document.getElementById('keluargaHubungan');
        const statusHubEl = document.getElementById('keluargaStatusHubungan');
        const namaEl = document.getElementById('keluargaNama');
        const jkEl = document.getElementById('keluargaJk');
        const pekerjaanEl = document.getElementById('keluargaPekerjaan');
        const tempatLahirEl = document.getElementById('keluargaTempatLahir');
        const tanggalLahirEl = document.getElementById('keluargaTanggalLahir');
        const kartuNikahWrap = document.getElementById('keluargaKartuNikahWrap');
        const kartuNikahEl = document.getElementById('keluargaKartuNikah');

        const storeUrl = @json(route('portal.keluarga.store'));
        const defaultHubungan = @json($activeHubungan);
        const defaultTitle = @json($addButtonLabel);

        const statusOptionsByHubungan = {
          pasangan: ['Suami', 'Istri'],
          anak: ['Anak Kandung', 'Anak Angkat', 'Anak Tiri'],
          orang_tua: ['Ayah Kandung', 'Ibu Kandung', 'Ayah Mertua', 'Ibu Mertua'],
        };

        function syncHubunganFields(selectedStatus) {
          const hub = hubunganEl.value;
          const opts = statusOptionsByHubungan[hub] || [];
          statusHubEl.innerHTML = '<option value="">-- Pilih Status --</option>';
          opts.forEach(function (label) {
            const o = document.createElement('option');
            o.value = label;
            o.textContent = label;
            statusHubEl.appendChild(o);
          });
          if (selectedStatus) {
            if (!opts.includes(selectedStatus)) {
              const extra = document.createElement('option');
              extra.value = selectedStatus;
              extra.textContent = selectedStatus;
              statusHubEl.appendChild(extra);
            }
            statusHubEl.value = selectedStatus;
          }

          if (kartuNikahWrap) {
            const showNikah = hub === 'pasangan';
            kartuNikahWrap.classList.toggle('d-none', !showNikah);
            if (!showNikah && kartuNikahEl) {
              kartuNikahEl.value = '';
            }
          }
        }

        hubunganEl?.addEventListener('change', function () {
          syncHubunganFields('');
        });

        document.getElementById('btnOpenTambahKeluarga')?.addEventListener('click', function () {
          formEl.action = storeUrl;
          methodEl.value = 'POST';
          titleEl.textContent = defaultTitle;
          hubunganEl.value = defaultHubungan || '';
          namaEl.value = '';
          jkEl.value = '';
          pekerjaanEl.value = '';
          tempatLahirEl.value = '';
          tanggalLahirEl.value = '';
          kartuNikahEl.value = '';
          syncHubunganFields('');
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        document.querySelectorAll('.btn-edit-keluarga').forEach(function (btn) {
          btn.addEventListener('click', function () {
            formEl.action = btn.dataset.action;
            methodEl.value = 'PUT';
            titleEl.textContent = 'Ubah Data Keluarga';
            hubunganEl.value = btn.dataset.hubungan || '';
            namaEl.value = btn.dataset.nama || '';
            jkEl.value = btn.dataset.jenisKelamin || '';
            pekerjaanEl.value = btn.dataset.pekerjaan || '';
            tempatLahirEl.value = btn.dataset.tempatLahir || '';
            tanggalLahirEl.value = btn.dataset.tanggalLahir || '';
            kartuNikahEl.value = btn.dataset.kartuNikah || '';
            syncHubunganFields(btn.dataset.statusHubungan || '');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
          });
        });

        document.querySelectorAll('.form-delete-keluarga').forEach(function (delForm) {
          delForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const nama = delForm.dataset.nama || 'data keluarga ini';
            if (typeof Swal !== 'undefined') {
              Swal.fire({
                icon: 'warning',
                title: 'Hapus Data Keluarga?',
                text: `Yakin ingin menghapus ${nama}?`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
              }).then(function (res) {
                if (res.isConfirmed) delForm.submit();
              });
            } else if (confirm(`Yakin ingin menghapus ${nama}?`)) {
              delForm.submit();
            }
          });
        });

        syncHubunganFields('');
      })();
    </script>
  @endpush
@endif
