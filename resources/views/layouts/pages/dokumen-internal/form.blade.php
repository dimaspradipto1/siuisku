@extends('layouts.dashboard.template')

@section('content')
  @php
    $penerimaRows = old(
        'penerima',
        $isEditing
            ? $dokumenInternal->penerimas->map(fn ($pegawai) => [
                'pegawai_id' => $pegawai->id,
                'peran' => $pegawai->pivot->peran,
                'kum' => $pegawai->pivot->kum,
            ])->all()
            : [],
    );
    if ($penerimaRows === []) {
        $penerimaRows = [['pegawai_id' => '', 'peran' => '', 'kum' => '']];
    }

    $kegiatanRows = old(
        'kegiatan',
        $isEditing ? $dokumenInternal->kegiatans->map(fn ($kegiatan) => $kegiatan->toArray())->all() : [],
    );
  @endphp

  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Dokumen Internal</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <a href="{{ route('dokumen-internal.index') }}" class="breadcrumb-item">Dokumen Internal</a>
            <span class="breadcrumb-item active">Detail Dokumen Internal</span>
          </nav>
          <span class="small text-muted">Detail Dokumen Internal</span>
        </div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data dokumen belum dapat disimpan:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-header d-flex justify-content-end gap-2">
          <a href="{{ route('dokumen-internal.index') }}" class="btn btn-info btn-sm text-white">
            <i class="fa-solid fa-chevron-left me-1"></i>Kembali ke Daftar
          </a>
          <button type="submit" form="dokumenInternalForm" class="btn btn-success btn-sm text-white">
            <i class="fa-solid fa-floppy-disk me-1"></i>Simpan
          </button>
        </div>
        <div class="card-body">
          <form
            id="dokumenInternalForm"
            action="{{ $isEditing ? route('dokumen-internal.update', $dokumenInternal) : route('dokumen-internal.store') }}"
            method="POST"
            enctype="multipart/form-data"
          >
            @csrf
            @if ($isEditing)
              @method('PUT')
            @endif

            <h4 class="text-success border-bottom border-success pb-2 mb-3">Data Dokumen</h4>
            <div class="row g-3">
              <div class="col-12 col-lg-6">
                <label for="dokumenNo" class="form-label fw-semibold text-primary">No. Dokumen <span class="text-danger">*</span></label>
                <input id="dokumenNo" name="no_dokumen" class="form-control @error('no_dokumen') is-invalid @enderror" value="{{ old('no_dokumen', $dokumenInternal->no_dokumen) }}" maxlength="100" required>
                @error('no_dokumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="dokumenMenu" class="form-label fw-semibold text-primary">Menu Referensi <span class="text-danger">*</span></label>
                <select id="dokumenMenu" name="menu_referensi" class="form-select @error('menu_referensi') is-invalid @enderror" required>
                  <option value="">-- Pilih Menu Referensi --</option>
                  @foreach ($menuReferensiOptions as $menuReferensi)
                    <option value="{{ $menuReferensi }}" @selected(old('menu_referensi', $dokumenInternal->menu_referensi) === $menuReferensi)>{{ $menuReferensi }}</option>
                  @endforeach
                </select>
                @error('menu_referensi')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="dokumenNama" class="form-label fw-semibold text-primary">Nama Dokumen <span class="text-danger">*</span></label>
                <input id="dokumenNama" name="nama_dokumen" class="form-control @error('nama_dokumen') is-invalid @enderror" value="{{ old('nama_dokumen', $dokumenInternal->nama_dokumen) }}" maxlength="255" required>
                @error('nama_dokumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="dokumenFile" class="form-label fw-semibold text-primary">File</label>
                <input id="dokumenFile" type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".pdf,.jpg,.jpeg">
                <div class="form-text">PDF, JPG, atau JPEG (maksimal 10 MB).</div>
                @if ($isEditing && $dokumenInternal->file_path)
                  <a class="d-inline-block mt-1" href="{{ route('dokumen-internal.file', $dokumenInternal) }}">{{ $dokumenInternal->file_name }}</a>
                @endif
                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="dokumenUraian" class="form-label fw-semibold text-primary">Uraian Singkat</label>
                <textarea id="dokumenUraian" name="uraian_singkat" class="form-control @error('uraian_singkat') is-invalid @enderror" rows="2" maxlength="5000">{{ old('uraian_singkat', $dokumenInternal->uraian_singkat) }}</textarea>
                @error('uraian_singkat')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="dokumenStatus" class="form-label fw-semibold text-primary">Status Dokumen <span class="text-danger">*</span></label>
                <select id="dokumenStatus" name="status_dokumen" class="form-select @error('status_dokumen') is-invalid @enderror" required>
                  @foreach ($statusDokumenOptions as $statusDokumen)
                    <option value="{{ $statusDokumen }}" @selected(old('status_dokumen', $dokumenInternal->status_dokumen ?: 'Baru') === $statusDokumen)>{{ $statusDokumen }}</option>
                  @endforeach
                </select>
                @error('status_dokumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="dokumenUrl" class="form-label fw-semibold text-primary">URL Dokumen</label>
                <input id="dokumenUrl" type="url" name="url_dokumen" class="form-control @error('url_dokumen') is-invalid @enderror" value="{{ old('url_dokumen', $dokumenInternal->url_dokumen) }}" maxlength="2048">
                @error('url_dokumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="dokumenTingkat" class="form-label fw-semibold text-primary">Tingkat <span class="text-danger">*</span></label>
                <select id="dokumenTingkat" name="tingkat" class="form-select @error('tingkat') is-invalid @enderror" required>
                  <option value="">-- Pilih Tingkat --</option>
                  @foreach ($tingkatOptions as $tingkat)
                    <option value="{{ $tingkat }}" @selected(old('tingkat', $dokumenInternal->tingkat) === $tingkat)>{{ $tingkat }}</option>
                  @endforeach
                </select>
                @error('tingkat')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="dokumenTanggal" class="form-label fw-semibold text-primary">Tanggal Dokumen <span class="text-danger">*</span></label>
                <input id="dokumenTanggal" type="date" name="tanggal_dokumen" class="form-control @error('tanggal_dokumen') is-invalid @enderror" value="{{ old('tanggal_dokumen', $dokumenInternal->tanggal_dokumen?->format('Y-m-d')) }}" required>
                @error('tanggal_dokumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="dokumenJenis" class="form-label fw-semibold text-primary">Jenis Dokumen <span class="text-danger">*</span></label>
                <select id="dokumenJenis" name="jenis_dokumen" class="form-select @error('jenis_dokumen') is-invalid @enderror" required>
                  <option value="">-- Pilih Jenis Dokumen --</option>
                  @foreach ($jenisDokumenOptions as $jenisDokumen)
                    <option value="{{ $jenisDokumen }}" @selected(old('jenis_dokumen', $dokumenInternal->jenis_dokumen) === $jenisDokumen)>{{ $jenisDokumen }}</option>
                  @endforeach
                </select>
                @error('jenis_dokumen')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="dokumenPejabat" class="form-label fw-semibold text-primary">Nama Pejabat Penetap</label>
                <select id="dokumenPejabat" name="pejabat_penetap_id" class="form-select select2 @error('pejabat_penetap_id') is-invalid @enderror" data-placeholder="Cari Nama Pejabat Penetap">
                  <option value="">Cari Nama Pejabat Penetap</option>
                  @foreach ($pegawaiOptions as $pegawai)
                    <option value="{{ $pegawai->id }}" @selected((string) old('pejabat_penetap_id', $dokumenInternal->pejabat_penetap_id) === (string) $pegawai->id)>{{ $pegawai->nip }} - {{ $pegawai->nama }}</option>
                  @endforeach
                </select>
                @error('pejabat_penetap_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="dokumenValidator" class="form-label fw-semibold text-primary">Nama Validator</label>
                <select id="dokumenValidator" name="validator_id" class="form-select select2 @error('validator_id') is-invalid @enderror" data-placeholder="Cari Nama Validator">
                  <option value="">Cari Nama Validator</option>
                  @foreach ($pegawaiOptions as $pegawai)
                    <option value="{{ $pegawai->id }}" @selected((string) old('validator_id', $dokumenInternal->validator_id) === (string) $pegawai->id)>{{ $pegawai->nip }} - {{ $pegawai->nama }}</option>
                  @endforeach
                </select>
                @error('validator_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between border-bottom border-success mt-4 mb-3 pb-2">
              <h4 class="text-success mb-0">Detail Kegiatan</h4>
              <button type="button" id="addDokumenKegiatan" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus me-1"></i>Tambah Kegiatan
              </button>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered align-middle" id="dokumenKegiatanTable">
                <thead class="table-primary">
                  <tr>
                    <th>Nama Kegiatan</th>
                    <th>Jenis Kegiatan</th>
                    <th>Instansi</th>
                    <th>Tingkat</th>
                    <th>Tanggal Mulai</th>
                    <th>Kategori Kegiatan</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($kegiatanRows as $index => $kegiatan)
                    <tr>
                      <td><input name="kegiatan[{{ $index }}][nama_kegiatan]" value="{{ $kegiatan['nama_kegiatan'] ?? '' }}" class="form-control" maxlength="255" required></td>
                      <td><input name="kegiatan[{{ $index }}][jenis_kegiatan]" value="{{ $kegiatan['jenis_kegiatan'] ?? '' }}" class="form-control" maxlength="150" required></td>
                      <td><input name="kegiatan[{{ $index }}][instansi]" value="{{ $kegiatan['instansi'] ?? '' }}" class="form-control" maxlength="255" required></td>
                      <td>
                        <select name="kegiatan[{{ $index }}][tingkat]" class="form-select" required>
                          <option value="">-- Pilih --</option>
                          @foreach ($tingkatOptions as $tingkat)
                            <option value="{{ $tingkat }}" @selected(($kegiatan['tingkat'] ?? '') === $tingkat)>{{ $tingkat }}</option>
                          @endforeach
                        </select>
                      </td>
                      <td><input type="date" name="kegiatan[{{ $index }}][tanggal_mulai]" value="{{ substr((string) ($kegiatan['tanggal_mulai'] ?? ''), 0, 10) }}" class="form-control" required></td>
                      <td><input name="kegiatan[{{ $index }}][kategori_kegiatan]" value="{{ $kegiatan['kategori_kegiatan'] ?? '' }}" class="form-control" maxlength="255" required></td>
                      <td><button type="button" class="btn btn-danger btn-sm remove-dokumen-kegiatan" aria-label="Hapus kegiatan"><i class="fa-solid fa-trash-can"></i></button></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

            <div class="d-flex align-items-center justify-content-between border-bottom border-success mt-4 mb-3 pb-2">
              <h4 class="text-success mb-0">Penerima</h4>
              <button type="button" id="addDokumenPenerima" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus me-1"></i>Tambah Pegawai
              </button>
            </div>
            @error('penerima')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
            <div class="table-responsive">
              <table class="table table-bordered align-middle" id="dokumenPenerimaTable">
                <thead class="table-primary">
                  <tr>
                    <th>Pegawai <span class="text-danger">*</span></th>
                    <th>Peran</th>
                    <th>KUM</th>
                    <th>Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($penerimaRows as $index => $penerima)
                    <tr>
                      <td>
                        <select name="penerima[{{ $index }}][pegawai_id]" class="form-select select2 @error("penerima.$index.pegawai_id") is-invalid @enderror" data-placeholder="Cari Pegawai" required>
                          <option value="">Cari Pegawai</option>
                          @foreach ($pegawaiOptions as $pegawai)
                            <option value="{{ $pegawai->id }}" @selected((string) ($penerima['pegawai_id'] ?? '') === (string) $pegawai->id)>{{ $pegawai->nip }} - {{ $pegawai->nama }}</option>
                          @endforeach
                        </select>
                        @error("penerima.$index.pegawai_id")<div class="text-danger small">{{ $message }}</div>@enderror
                      </td>
                      <td><input name="penerima[{{ $index }}][peran]" value="{{ $penerima['peran'] ?? '' }}" class="form-control" maxlength="100"></td>
                      <td><input type="number" name="penerima[{{ $index }}][kum]" value="{{ $penerima['kum'] ?? '0.00' }}" class="form-control" min="0" max="999999.99" step="0.01"></td>
                      <td><button type="button" class="btn btn-danger btn-sm remove-dokumen-penerima" aria-label="Hapus pegawai"><i class="fa-solid fa-trash-can"></i></button></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </form>

          <template id="dokumenPenerimaTemplate">
            <tr>
              <td>
                <select name="penerima[__INDEX__][pegawai_id]" class="form-select select2" data-placeholder="Cari Pegawai" required>
                  <option value="">Cari Pegawai</option>
                  @foreach ($pegawaiOptions as $pegawai)
                    <option value="{{ $pegawai->id }}">{{ $pegawai->nip }} - {{ $pegawai->nama }}</option>
                  @endforeach
                </select>
              </td>
              <td><input name="penerima[__INDEX__][peran]" class="form-control" maxlength="100"></td>
              <td><input type="number" name="penerima[__INDEX__][kum]" value="0.00" class="form-control" min="0" max="999999.99" step="0.01"></td>
              <td><button type="button" class="btn btn-danger btn-sm remove-dokumen-penerima" aria-label="Hapus pegawai"><i class="fa-solid fa-trash-can"></i></button></td>
            </tr>
          </template>

          <template id="dokumenKegiatanTemplate">
            <tr>
              <td><input name="kegiatan[__INDEX__][nama_kegiatan]" class="form-control" maxlength="255" required></td>
              <td><input name="kegiatan[__INDEX__][jenis_kegiatan]" class="form-control" maxlength="150" required></td>
              <td><input name="kegiatan[__INDEX__][instansi]" class="form-control" maxlength="255" required></td>
              <td>
                <select name="kegiatan[__INDEX__][tingkat]" class="form-select" required>
                  <option value="">-- Pilih --</option>
                  @foreach ($tingkatOptions as $tingkat)
                    <option value="{{ $tingkat }}">{{ $tingkat }}</option>
                  @endforeach
                </select>
              </td>
              <td><input type="date" name="kegiatan[__INDEX__][tanggal_mulai]" class="form-control" required></td>
              <td><input name="kegiatan[__INDEX__][kategori_kegiatan]" class="form-control" maxlength="255" required></td>
              <td><button type="button" class="btn btn-danger btn-sm remove-dokumen-kegiatan" aria-label="Hapus kegiatan"><i class="fa-solid fa-trash-can"></i></button></td>
            </tr>
          </template>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      let penerimaIndex = {{ count($penerimaRows) }};
      let kegiatanIndex = {{ count($kegiatanRows) }};

      document.getElementById('addDokumenPenerima').addEventListener('click', function () {
        const row = document.getElementById('dokumenPenerimaTemplate').innerHTML
          .replace(/__INDEX__/g, penerimaIndex++);
        const tableBody = document.querySelector('#dokumenPenerimaTable tbody');
        tableBody.insertAdjacentHTML('beforeend', row);
        window.initSelect2(tableBody.lastElementChild);
      });

      document.getElementById('addDokumenKegiatan').addEventListener('click', function () {
        const row = document.getElementById('dokumenKegiatanTemplate').innerHTML
          .replace(/__INDEX__/g, kegiatanIndex++);
        document.querySelector('#dokumenKegiatanTable tbody').insertAdjacentHTML('beforeend', row);
      });

      document.addEventListener('click', function (event) {
        const removePenerima = event.target.closest('.remove-dokumen-penerima');
        const removeKegiatan = event.target.closest('.remove-dokumen-kegiatan');

        if (removePenerima) {
          removePenerima.closest('tr').remove();
        }

        if (removeKegiatan) {
          removeKegiatan.closest('tr').remove();
        }
      });
    });
  </script>
@endpush
