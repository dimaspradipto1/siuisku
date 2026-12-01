@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Data Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <a href="{{ route('pegawai.index') }}" class="breadcrumb-item">Pegawai</a>
            <span class="breadcrumb-item active">{{ $isEditing ? 'Edit Pegawai' : 'Tambah Pegawai' }}</span>
          </nav>
          <span class="small text-muted">Biodata Pegawai</span>
        </div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger" role="alert">
          <strong>Data pegawai belum dapat disimpan:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap justify-content-end gap-2">
          <a href="{{ route('pegawai.index') }}" class="btn btn-info btn-sm text-white">
            <i class="fa-solid fa-chevron-left me-1"></i>Kembali ke Daftar
          </a>
          <button type="submit" form="pegawaiForm" class="btn btn-success btn-sm">
            <i class="fa-solid fa-floppy-disk me-1"></i>Simpan
          </button>
        </div>
        <div class="card-body">
          <form
            id="pegawaiForm"
            action="{{ $isEditing ? route('pegawai.update', $pegawai) : route('pegawai.store') }}"
            method="POST"
            enctype="multipart/form-data"
          >
            @csrf
            @if ($isEditing)
              @method('PUT')
            @endif

            <h4 class="text-success border-bottom border-success pb-2 mb-3">Biodata</h4>
            <div class="row g-3">
              <div class="col-12 col-lg-6">
                <label for="pegawaiNip" class="form-label fw-semibold text-primary">NIP <span class="text-danger">*</span></label>
                <input id="pegawaiNip" name="nip" class="form-control @error('nip') is-invalid @enderror" value="{{ old('nip', $pegawai->nip) }}" maxlength="30" required>
                @error('nip')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="pegawaiNidn" class="form-label fw-semibold text-primary">NIDN</label>
                <input id="pegawaiNidn" name="nidn" class="form-control @error('nidn') is-invalid @enderror" value="{{ old('nidn', $pegawai->nidn) }}" maxlength="30">
                @error('nidn')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="pegawaiNuptk" class="form-label fw-semibold text-primary">NUPTK</label>
                <input id="pegawaiNuptk" name="nuptk" class="form-control @error('nuptk') is-invalid @enderror" value="{{ old('nuptk', $pegawai->nuptk) }}" maxlength="30">
                @error('nuptk')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="pegawaiNama" class="form-label fw-semibold text-primary">Nama Lengkap <span class="text-danger">*</span></label>
                <input id="pegawaiNama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $pegawai->nama) }}" maxlength="150" required>
                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="gelarDepan" class="form-label fw-semibold text-primary">Gelar Depan</label>
                <input id="gelarDepan" name="gelar_depan" class="form-control @error('gelar_depan') is-invalid @enderror" value="{{ old('gelar_depan', $pegawai->gelar_depan) }}" maxlength="80">
                @error('gelar_depan')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="gelarBelakang" class="form-label fw-semibold text-primary">Gelar Belakang</label>
                <input id="gelarBelakang" name="gelar_belakang" class="form-control @error('gelar_belakang') is-invalid @enderror" value="{{ old('gelar_belakang', $pegawai->gelar_belakang) }}" maxlength="150">
                @error('gelar_belakang')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="jenisKelamin" class="form-label fw-semibold text-primary">Jenis Kelamin <span class="text-danger">*</span></label>
                <select id="jenisKelamin" name="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror" required>
                  <option value="">-- Pilih Jenis Kelamin --</option>
                  <option value="L" @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === 'L')>Laki-Laki</option>
                  <option value="P" @selected(old('jenis_kelamin', $pegawai->jenis_kelamin) === 'P')>Perempuan</option>
                </select>
                @error('jenis_kelamin')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="agamaId" class="form-label fw-semibold text-primary">Agama <span class="text-danger">*</span></label>
                <select id="agamaId" name="agama_id" class="form-select select2 @error('agama_id') is-invalid @enderror" data-placeholder="Pilih Agama" required>
                  <option value="">-- Pilih Agama --</option>
                  @foreach ($agamaOptions as $id => $nama)
                    <option value="{{ $id }}" @selected((string) old('agama_id', $pegawai->agama_id) === (string) $id)>{{ $nama }}</option>
                  @endforeach
                </select>
                @error('agama_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="tempatLahir" class="form-label fw-semibold text-primary">Tempat Lahir</label>
                <input id="tempatLahir" name="tempat_lahir" class="form-control @error('tempat_lahir') is-invalid @enderror" value="{{ old('tempat_lahir', $pegawai->tempat_lahir) }}" maxlength="100">
                @error('tempat_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="tanggalLahir" class="form-label fw-semibold text-primary">Tanggal Lahir <span class="text-danger">*</span></label>
                <input id="tanggalLahir" type="date" name="tanggal_lahir" class="form-control @error('tanggal_lahir') is-invalid @enderror" value="{{ old('tanggal_lahir', $pegawai->tanggal_lahir?->format('Y-m-d')) }}" required>
                @error('tanggal_lahir')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="statusPernikahanId" class="form-label fw-semibold text-primary">Status Nikah</label>
                <select id="statusPernikahanId" name="status_pernikahan_id" class="form-select select2 @error('status_pernikahan_id') is-invalid @enderror" data-placeholder="Pilih Status Nikah">
                  <option value="">-- Pilih Status Nikah --</option>
                  @foreach ($statusPernikahanOptions as $id => $nama)
                    <option value="{{ $id }}" @selected((string) old('status_pernikahan_id', $pegawai->status_pernikahan_id) === (string) $id)>{{ $nama }}</option>
                  @endforeach
                </select>
                @error('status_pernikahan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12 col-lg-6">
                <label for="pegawaiFoto" class="form-label fw-semibold text-primary">Foto Pegawai</label>
                <input id="pegawaiFoto" type="file" name="foto" class="form-control @error('foto') is-invalid @enderror" accept=".jpg,.jpeg,.png">
                <div class="form-text">JPG atau PNG, maksimal 2 MB.</div>
                @if ($isEditing && $pegawai->foto_path)
                  <a class="d-inline-block mt-1" href="{{ route('pegawai.photo', $pegawai) }}" target="_blank" rel="noopener">Lihat foto saat ini</a>
                @endif
                @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
              <div class="col-12">
                <label for="tentangDosen" class="form-label fw-semibold text-primary">Tentang Dosen</label>
                <textarea id="tentangDosen" name="tentang_dosen" rows="3" maxlength="5000" class="form-control @error('tentang_dosen') is-invalid @enderror">{{ old('tentang_dosen', $pegawai->tentang_dosen) }}</textarea>
                @error('tentang_dosen')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>
            </div>

            <ul class="nav nav-tabs mt-4" id="pegawaiTabs" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active" id="kepegawaian-tab" data-bs-toggle="tab" data-bs-target="#kepegawaian" type="button" role="tab">Kepegawaian</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="dosen-tab" data-bs-toggle="tab" data-bs-target="#dosen" type="button" role="tab">Dosen</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="alamat-tab" data-bs-toggle="tab" data-bs-target="#alamat" type="button" role="tab">Alamat Domisili &amp; Kontak</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="kependudukan-tab" data-bs-toggle="tab" data-bs-target="#kependudukan" type="button" role="tab">Kependudukan</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="rekening-tab" data-bs-toggle="tab" data-bs-target="#rekening" type="button" role="tab">Rekening Bank</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="dokumen-tab" data-bs-toggle="tab" data-bs-target="#dokumen" type="button" role="tab">Dokumen</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link" id="lain-tab" data-bs-toggle="tab" data-bs-target="#lain" type="button" role="tab">Lain-Lain</button>
              </li>
            </ul>

            <div class="tab-content border border-top-0 p-3" id="pegawaiTabContent">
              <div class="tab-pane fade show active" id="kepegawaian" role="tabpanel" aria-labelledby="kepegawaian-tab">
                <div class="row g-3">
                  <div class="col-12 col-lg-6">
                    <label class="form-label fw-semibold text-primary d-block">Terhubung dengan SISTER</label>
                    <div class="form-check form-switch">
                      <input type="hidden" name="terhubung_sister" value="0">
                      <input id="terhubungSister" type="checkbox" name="terhubung_sister" value="1" class="form-check-input" @checked((bool) old('terhubung_sister', $pegawai->terhubung_sister))>
                      <label for="terhubungSister" class="form-check-label">Ya, pegawai terhubung dengan SISTER</label>
                    </div>
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noAkunFinger" class="form-label fw-semibold text-primary">No. Akun Finger</label>
                    <input id="noAkunFinger" name="no_akun_finger" class="form-control @error('no_akun_finger') is-invalid @enderror" value="{{ old('no_akun_finger', $pegawai->no_akun_finger) }}" maxlength="50">
                    @error('no_akun_finger')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="unitKerjaId" class="form-label fw-semibold text-primary">Unit Kerja <span class="text-danger">*</span></label>
                    <select id="unitKerjaId" name="unit_kerja_id" class="form-select select2 @error('unit_kerja_id') is-invalid @enderror" data-placeholder="Pilih Unit Kerja" required>
                      <option value="">-- Pilih Unit Kerja --</option>
                      @foreach ($unitKerjaOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('unit_kerja_id', $pegawai->unit_kerja_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('unit_kerja_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="jabatanAkademikId" class="form-label fw-semibold text-primary">Jabatan Akademik <span class="text-danger">*</span></label>
                    <select id="jabatanAkademikId" name="klasifikasi_sdm_id" class="form-select select2 @error('klasifikasi_sdm_id') is-invalid @enderror" data-placeholder="Pilih Jabatan Akademik" required>
                      <option value="">-- Pilih Jabatan Akademik --</option>
                      @foreach ($klasifikasiSdmOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('klasifikasi_sdm_id', $pegawai->klasifikasi_sdm_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('klasifikasi_sdm_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="statusAktifId" class="form-label fw-semibold text-primary">Status Aktif <span class="text-danger">*</span></label>
                    <select id="statusAktifId" name="status_aktif_id" class="form-select select2 @error('status_aktif_id') is-invalid @enderror" data-placeholder="Pilih Status Aktif" required>
                      <option value="">-- Pilih Status Aktif --</option>
                      @foreach ($statusAktifOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('status_aktif_id', $pegawai->status_aktif_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('status_aktif_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="jabatanFungsionalId" class="form-label fw-semibold text-primary">Jabatan Fungsional</label>
                    <select id="jabatanFungsionalId" name="jabatan_fungsional_id" class="form-select select2 @error('jabatan_fungsional_id') is-invalid @enderror" data-placeholder="Pilih Jabatan Fungsional">
                      <option value="">-- Pilih Jabatan Fungsional --</option>
                      @foreach ($jabatanFungsionalOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('jabatan_fungsional_id', $pegawai->jabatan_fungsional_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('jabatan_fungsional_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="hubunganKerjaId" class="form-label fw-semibold text-primary">Hubungan Kerja <span class="text-danger">*</span></label>
                    <select id="hubunganKerjaId" name="hubungan_kerja_id" class="form-select select2 @error('hubungan_kerja_id') is-invalid @enderror" data-placeholder="Pilih Hubungan Kerja" required>
                      <option value="">-- Pilih Hubungan Kerja --</option>
                      @foreach ($hubunganKerjaOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('hubungan_kerja_id', $pegawai->hubungan_kerja_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('hubungan_kerja_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="jabatanStrukturalId" class="form-label fw-semibold text-primary">Jabatan Struktural</label>
                    <select id="jabatanStrukturalId" name="jabatan_struktural_id" class="form-select select2 @error('jabatan_struktural_id') is-invalid @enderror" data-placeholder="Pilih Jabatan Struktural">
                      <option value="">-- Pilih Jabatan Struktural --</option>
                      @foreach ($jabatanStrukturalOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('jabatan_struktural_id', $pegawai->jabatan_struktural_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('jabatan_struktural_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="emailPerguruanTinggi" class="form-label fw-semibold text-primary">Email Perguruan Tinggi</label>
                    <input id="emailPerguruanTinggi" type="email" name="email_perguruan_tinggi" class="form-control @error('email_perguruan_tinggi') is-invalid @enderror" value="{{ old('email_perguruan_tinggi', $pegawai->email_perguruan_tinggi) }}" maxlength="150">
                    @error('email_perguruan_tinggi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="atasanPegawaiId" class="form-label fw-semibold text-primary">Jabatan Atasan Pegawai</label>
                    <select id="atasanPegawaiId" name="atasan_pegawai_id" class="form-select select2 @error('atasan_pegawai_id') is-invalid @enderror" data-placeholder="Cari Atasan Pegawai">
                      <option value="">-- Pilih Atasan Pegawai --</option>
                      @foreach ($atasanOptions as $atasan)
                        <option value="{{ $atasan->id }}" @selected((string) old('atasan_pegawai_id', $pegawai->atasan_pegawai_id) === (string) $atasan->id)>{{ $atasan->nip }} - {{ $atasan->nama }}</option>
                      @endforeach
                    </select>
                    @error('atasan_pegawai_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              </div>

              <div class="tab-pane fade" id="dosen" role="tabpanel" aria-labelledby="dosen-tab">
                <div class="row g-3">
                  <div class="col-12 col-lg-6">
                    <label class="form-label fw-semibold text-primary">Homebase</label>
                    <input class="form-control" value="{{ $pegawai->currentHomebase?->homebaseUnit?->nama ?: 'Belum ditetapkan' }}" disabled>
                    <div class="form-text">Homebase dikelola melalui riwayat homebase yang telah disetujui.</div>
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noSertifikasi" class="form-label fw-semibold text-primary">No. Sertifikasi</label>
                    <input id="noSertifikasi" name="no_sertifikasi" class="form-control @error('no_sertifikasi') is-invalid @enderror" value="{{ old('no_sertifikasi', $pegawai->no_sertifikasi) }}" maxlength="100">
                    @error('no_sertifikasi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="fileSertifikasiDosen" class="form-label fw-semibold text-primary">File Sertifikasi Dosen</label>
                    <input id="fileSertifikasiDosen" type="file" name="file_sertifikasi_dosen" class="form-control @error('file_sertifikasi_dosen') is-invalid @enderror" accept=".jpg,.jpeg,.pdf">
                    <div class="form-text">PDF, JPG, atau JPEG, maksimal 2 MB.</div>
                    @if ($isEditing && $pegawai->file_sertifikasi_dosen)
                      <a class="d-inline-block mt-1" href="{{ route('pegawai.file', [$pegawai, 'file_sertifikasi_dosen']) }}">Unduh file saat ini</a>
                    @endif
                    @error('file_sertifikasi_dosen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              </div>

              <div class="tab-pane fade" id="alamat" role="tabpanel" aria-labelledby="alamat-tab">
                <div class="row g-3">
                  <div class="col-12 col-lg-6">
                    <label for="alamatProvinsiId" class="form-label fw-semibold text-primary">Provinsi</label>
                    <select id="alamatProvinsiId" name="alamat_provinsi_id" class="form-select select2 @error('alamat_provinsi_id') is-invalid @enderror" data-placeholder="Pilih Provinsi">
                      <option value="">-- Pilih Provinsi --</option>
                      @foreach ($provinsiOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('alamat_provinsi_id', $pegawai->alamat_provinsi_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('alamat_provinsi_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="alamatKabupatenKotaId" class="form-label fw-semibold text-primary">Kota</label>
                    <select id="alamatKabupatenKotaId" name="alamat_kabupaten_kota_id" class="form-select select2 @error('alamat_kabupaten_kota_id') is-invalid @enderror" data-placeholder="Pilih Kota">
                      <option value="">-- Pilih Kota --</option>
                      @foreach ($alamatKotaOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('alamat_kabupaten_kota_id', $pegawai->alamat_kabupaten_kota_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    <div class="small text-danger d-none" data-location-error="alamatKabupatenKotaId"></div>
                    @error('alamat_kabupaten_kota_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="alamatKecamatanId" class="form-label fw-semibold text-primary">Kecamatan</label>
                    <select id="alamatKecamatanId" name="alamat_kecamatan_id" class="form-select select2 @error('alamat_kecamatan_id') is-invalid @enderror" data-placeholder="Pilih Kecamatan">
                      <option value="">-- Pilih Kecamatan --</option>
                      @foreach ($alamatKecamatanOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('alamat_kecamatan_id', $pegawai->alamat_kecamatan_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    <div class="small text-danger d-none" data-location-error="alamatKecamatanId"></div>
                    @error('alamat_kecamatan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="alamatJalan" class="form-label fw-semibold text-primary">Alamat / Jalan</label>
                    <textarea id="alamatJalan" name="alamat_jalan" rows="2" class="form-control @error('alamat_jalan') is-invalid @enderror">{{ old('alamat_jalan', $pegawai->alamat_jalan) }}</textarea>
                    @error('alamat_jalan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="alamatKodePos" class="form-label fw-semibold text-primary">Kode Pos</label>
                    <input id="alamatKodePos" name="kode_pos" class="form-control @error('kode_pos') is-invalid @enderror" value="{{ old('kode_pos', $pegawai->kode_pos) }}" maxlength="15">
                    @error('kode_pos')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="jarakRumahKm" class="form-label fw-semibold text-primary">Jarak Rumah (KM)</label>
                    <input id="jarakRumahKm" type="number" name="jarak_rumah_km" class="form-control @error('jarak_rumah_km') is-invalid @enderror" value="{{ old('jarak_rumah_km', $pegawai->jarak_rumah_km) }}" min="0" max="999999.99" step="0.01" placeholder="Tuliskan jarak dalam KM">
                    @error('jarak_rumah_km')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noTelepon" class="form-label fw-semibold text-primary">No. Telepon</label>
                    <input id="noTelepon" name="no_telepon" class="form-control @error('no_telepon') is-invalid @enderror" value="{{ old('no_telepon', $pegawai->no_telepon) }}" maxlength="30">
                    @error('no_telepon')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noTeleponKantor" class="form-label fw-semibold text-primary">No. Telepon Kantor</label>
                    <input id="noTeleponKantor" name="no_telepon_kantor" class="form-control @error('no_telepon_kantor') is-invalid @enderror" value="{{ old('no_telepon_kantor', $pegawai->no_telepon_kantor) }}" maxlength="30">
                    @error('no_telepon_kantor')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noHpUtama" class="form-label fw-semibold text-primary">No. HP Utama</label>
                    <input id="noHpUtama" name="no_hp_utama" class="form-control @error('no_hp_utama') is-invalid @enderror" value="{{ old('no_hp_utama', $pegawai->no_hp_utama) }}" maxlength="30">
                    @error('no_hp_utama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              </div>

              <div class="tab-pane fade" id="kependudukan" role="tabpanel" aria-labelledby="kependudukan-tab">
                <div class="row g-3">
                  <div class="col-12 col-lg-6">
                    <label for="kepemilikanHp" class="form-label fw-semibold text-primary">Kepemilikan No. HP Utama</label>
                    <input id="kepemilikanHp" name="kepemilikan_no_hp_utama" class="form-control @error('kepemilikan_no_hp_utama') is-invalid @enderror" value="{{ old('kepemilikan_no_hp_utama', $pegawai->kepemilikan_no_hp_utama) }}" maxlength="50">
                    @error('kepemilikan_no_hp_utama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="emailPribadi" class="form-label fw-semibold text-primary">Email Pribadi</label>
                    <input id="emailPribadi" type="email" name="email_pribadi" class="form-control @error('email_pribadi') is-invalid @enderror" value="{{ old('email_pribadi', $pegawai->email_pribadi) }}" maxlength="150">
                    @error('email_pribadi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noKtp" class="form-label fw-semibold text-primary">No. KTP</label>
                    <input id="noKtp" name="no_ktp" class="form-control @error('no_ktp') is-invalid @enderror" value="{{ old('no_ktp', $pegawai->no_ktp) }}" maxlength="30">
                    @error('no_ktp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noKk" class="form-label fw-semibold text-primary">No. KK</label>
                    <input id="noKk" name="no_kk" class="form-control @error('no_kk') is-invalid @enderror" value="{{ old('no_kk', $pegawai->no_kk) }}" maxlength="30">
                    @error('no_kk')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="negaraId" class="form-label fw-semibold text-primary">Warga Negara</label>
                    <select id="negaraId" name="negara_id" class="form-select select2 @error('negara_id') is-invalid @enderror" data-placeholder="Pilih Warga Negara">
                      <option value="">-- Pilih Warga Negara --</option>
                      @foreach ($negaraOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('negara_id', $pegawai->negara_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('negara_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="ktpProvinsiId" class="form-label fw-semibold text-primary">Provinsi KTP</label>
                    <select id="ktpProvinsiId" name="ktp_provinsi_id" class="form-select select2 @error('ktp_provinsi_id') is-invalid @enderror" data-placeholder="Pilih Provinsi">
                      <option value="">-- Pilih Provinsi --</option>
                      @foreach ($provinsiOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('ktp_provinsi_id', $pegawai->ktp_provinsi_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('ktp_provinsi_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="ktpKabupatenKotaId" class="form-label fw-semibold text-primary">Kota KTP</label>
                    <select id="ktpKabupatenKotaId" name="ktp_kabupaten_kota_id" class="form-select select2 @error('ktp_kabupaten_kota_id') is-invalid @enderror" data-placeholder="Pilih Kota">
                      <option value="">-- Pilih Kota --</option>
                      @foreach ($ktpKotaOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('ktp_kabupaten_kota_id', $pegawai->ktp_kabupaten_kota_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    <div class="small text-danger d-none" data-location-error="ktpKabupatenKotaId"></div>
                    @error('ktp_kabupaten_kota_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="ktpKecamatanId" class="form-label fw-semibold text-primary">Kecamatan KTP</label>
                    <select id="ktpKecamatanId" name="ktp_kecamatan_id" class="form-select select2 @error('ktp_kecamatan_id') is-invalid @enderror" data-placeholder="Pilih Kecamatan">
                      <option value="">-- Pilih Kecamatan --</option>
                      @foreach ($ktpKecamatanOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('ktp_kecamatan_id', $pegawai->ktp_kecamatan_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    <div class="small text-danger d-none" data-location-error="ktpKecamatanId"></div>
                    @error('ktp_kecamatan_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="alamatKtp" class="form-label fw-semibold text-primary">Alamat KTP</label>
                    <textarea id="alamatKtp" name="alamat_ktp" rows="2" class="form-control @error('alamat_ktp') is-invalid @enderror">{{ old('alamat_ktp', $pegawai->alamat_ktp) }}</textarea>
                    @error('alamat_ktp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="kodePosKtp" class="form-label fw-semibold text-primary">Kode Pos</label>
                    <input id="kodePosKtp" name="kode_pos_ktp" class="form-control @error('kode_pos_ktp') is-invalid @enderror" value="{{ old('kode_pos_ktp', $pegawai->kode_pos_ktp) }}" maxlength="15">
                    @error('kode_pos_ktp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="sukuId" class="form-label fw-semibold text-primary">Suku</label>
                    <select id="sukuId" name="suku_id" class="form-select select2 @error('suku_id') is-invalid @enderror" data-placeholder="Pilih Suku">
                      <option value="">-- Pilih Suku --</option>
                      @foreach ($sukuOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('suku_id', $pegawai->suku_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('suku_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="fileKtp" class="form-label fw-semibold text-primary">File KTP</label>
                    <input id="fileKtp" type="file" name="file_ktp" class="form-control @error('file_ktp') is-invalid @enderror" accept=".jpg,.jpeg,.pdf">
                    <div class="form-text">PDF, JPG, atau JPEG, maksimal 2 MB.</div>
                    @if ($isEditing && $pegawai->file_ktp)
                      <a class="d-inline-block mt-1" href="{{ route('pegawai.file', [$pegawai, 'file_ktp']) }}">Unduh file saat ini</a>
                    @endif
                    @error('file_ktp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="fileKk" class="form-label fw-semibold text-primary">File KK</label>
                    <input id="fileKk" type="file" name="file_kk" class="form-control @error('file_kk') is-invalid @enderror" accept=".jpg,.jpeg,.pdf">
                    <div class="form-text">PDF, JPG, atau JPEG, maksimal 2 MB.</div>
                    @if ($isEditing && $pegawai->file_kk)
                      <a class="d-inline-block mt-1" href="{{ route('pegawai.file', [$pegawai, 'file_kk']) }}">Unduh file saat ini</a>
                    @endif
                    @error('file_kk')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              </div>

              <div class="tab-pane fade" id="rekening" role="tabpanel" aria-labelledby="rekening-tab">
                <div class="row g-3">
                  <div class="col-12 col-lg-6">
                    <label for="bankId" class="form-label fw-semibold text-primary">Nama Bank</label>
                    <select id="bankId" name="bank_id" class="form-select select2 @error('bank_id') is-invalid @enderror" data-placeholder="Pilih Nama Bank">
                      <option value="">-- Pilih Nama Bank --</option>
                      @foreach ($bankOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('bank_id', $pegawai->bank_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('bank_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="noRekening" class="form-label fw-semibold text-primary">No. Rekening</label>
                    <input id="noRekening" name="no_rekening" class="form-control @error('no_rekening') is-invalid @enderror" value="{{ old('no_rekening', $pegawai->no_rekening) }}" maxlength="60">
                    @error('no_rekening')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="atasNamaRekening" class="form-label fw-semibold text-primary">Atas Nama Rekening</label>
                    <input id="atasNamaRekening" name="atas_nama_rekening" class="form-control @error('atas_nama_rekening') is-invalid @enderror" value="{{ old('atas_nama_rekening', $pegawai->atas_nama_rekening) }}" maxlength="150">
                    @error('atas_nama_rekening')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="cabangBank" class="form-label fw-semibold text-primary">Cabang Bank</label>
                    <input id="cabangBank" name="cabang_bank" class="form-control @error('cabang_bank') is-invalid @enderror" value="{{ old('cabang_bank', $pegawai->cabang_bank) }}" maxlength="150">
                    @error('cabang_bank')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="fileRekening" class="form-label fw-semibold text-primary">File Rekening</label>
                    <input id="fileRekening" type="file" name="file_rekening" class="form-control @error('file_rekening') is-invalid @enderror" accept=".jpg,.jpeg,.pdf">
                    <div class="form-text">PDF, JPG, atau JPEG, maksimal 2 MB.</div>
                    @if ($isEditing && $pegawai->file_rekening)
                      <a class="d-inline-block mt-1" href="{{ route('pegawai.file', [$pegawai, 'file_rekening']) }}">Unduh file saat ini</a>
                    @endif
                    @error('file_rekening')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              </div>

              <div class="tab-pane fade" id="dokumen" role="tabpanel" aria-labelledby="dokumen-tab">
                <div class="row g-3">
                  @foreach ([
                    'karpeg' => 'KARPEG',
                    'npwp' => 'NPWP',
                    'no_bpjs' => 'No. BPJS',
                    'no_bpjs_ketenagakerjaan' => 'No. BPJS Ketenagakerjaan',
                    'no_bpjs_pensiun' => 'No. BPJS Pensiun',
                  ] as $field => $label)
                    <div class="col-12 col-lg-6">
                      <label for="{{ $field }}" class="form-label fw-semibold text-primary">{{ $label }}</label>
                      <input id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $pegawai->{$field}) }}" maxlength="100">
                      @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                  @endforeach

                  @foreach ([
                    'file_karpeg' => 'File KARPEG',
                    'file_npwp' => 'File NPWP',
                    'file_bpjs' => 'File BPJS',
                    'file_bpjs_ketenagakerjaan' => 'File BPJS Ketenagakerjaan',
                    'file_bpjs_pensiun' => 'File BPJS Pensiun',
                  ] as $field => $label)
                    <div class="col-12 col-lg-6">
                      <label for="{{ $field }}" class="form-label fw-semibold text-primary">{{ $label }}</label>
                      <input id="{{ $field }}" type="file" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" accept=".jpg,.jpeg,.pdf">
                      <div class="form-text">PDF, JPG, atau JPEG, maksimal 2 MB.</div>
                      @if ($isEditing && $pegawai->{$field})
                        <a class="d-inline-block mt-1" href="{{ route('pegawai.file', [$pegawai, $field]) }}">Unduh file saat ini</a>
                      @endif
                      @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                  @endforeach
                </div>
              </div>

              <div class="tab-pane fade" id="lain" role="tabpanel" aria-labelledby="lain-tab">
                <div class="row g-3">
                  <div class="col-12 col-lg-6">
                    <label for="golonganDarahId" class="form-label fw-semibold text-primary">Golongan Darah</label>
                    <select id="golonganDarahId" name="golongan_darah_id" class="form-select select2 @error('golongan_darah_id') is-invalid @enderror" data-placeholder="Pilih Golongan Darah">
                      <option value="">-- Pilih Golongan Darah --</option>
                      @foreach ($golonganDarahOptions as $id => $nama)
                        <option value="{{ $id }}" @selected((string) old('golongan_darah_id', $pegawai->golongan_darah_id) === (string) $id)>{{ $nama }}</option>
                      @endforeach
                    </select>
                    @error('golongan_darah_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="tinggiBadan" class="form-label fw-semibold text-primary">Tinggi Badan (cm)</label>
                    <input id="tinggiBadan" type="number" name="tinggi_badan_cm" class="form-control @error('tinggi_badan_cm') is-invalid @enderror" value="{{ old('tinggi_badan_cm', $pegawai->tinggi_badan_cm) }}" min="1" max="300">
                    @error('tinggi_badan_cm')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="beratBadan" class="form-label fw-semibold text-primary">Berat Badan (kg)</label>
                    <input id="beratBadan" type="number" name="berat_badan_kg" class="form-control @error('berat_badan_kg') is-invalid @enderror" value="{{ old('berat_badan_kg', $pegawai->berat_badan_kg) }}" min="1" max="500" step="0.01">
                    @error('berat_badan_kg')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 col-lg-6">
                    <label for="fileTandaTangan" class="form-label fw-semibold text-primary">File Tanda Tangan</label>
                    <input id="fileTandaTangan" type="file" name="file_tanda_tangan" class="form-control @error('file_tanda_tangan') is-invalid @enderror" accept=".jpg,.jpeg,.png">
                    <div class="form-text">JPG atau PNG, maksimal 2 MB.</div>
                    @if ($isEditing && $pegawai->file_tanda_tangan)
                      <a class="d-inline-block mt-1" href="{{ route('pegawai.file', [$pegawai, 'file_tanda_tangan']) }}">Unduh file saat ini</a>
                    @endif
                    @error('file_tanda_tangan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      async function loadLocationOptions(select, endpoint, parameter, value, placeholder) {
        const errorMessage = document.querySelector('[data-location-error="' + select.id + '"]');
        select.replaceChildren(new Option(placeholder, ''));
        if (errorMessage) {
          errorMessage.classList.add('d-none');
          errorMessage.textContent = '';
        }

        if (!value) {
          window.initSelect2(select.parentElement);
          return;
        }

        select.disabled = true;

        try {
          const url = new URL(endpoint, window.location.origin);
          url.searchParams.set(parameter, value);
          const response = await fetch(url, { headers: { Accept: 'application/json' } });

          if (!response.ok) {
            throw new Error('Lokasi gagal dimuat.');
          }

          const options = await response.json();
          options.forEach(function (option) {
            select.add(new Option(option.nama, option.id));
          });
        } catch (error) {
          if (errorMessage) {
            errorMessage.textContent = 'Pilihan lokasi gagal dimuat. Silakan coba lagi.';
            errorMessage.classList.remove('d-none');
          }
        } finally {
          select.disabled = false;
          window.initSelect2(select.parentElement);
        }
      }

      function bindLocation(provinsiId, kotaId, kecamatanId) {
        const provinsi = document.getElementById(provinsiId);
        const kota = document.getElementById(kotaId);
        const kecamatan = document.getElementById(kecamatanId);
        const kotaEndpoint = @js(route('pegawai.kabupaten-kota-options'));
        const kecamatanEndpoint = @js(route('pegawai.kecamatan-options'));

        $(provinsi).on('change', function () {
          loadLocationOptions(kota, kotaEndpoint, 'provinsi_id', provinsi.value, '-- Pilih Kota --');
          loadLocationOptions(kecamatan, kecamatanEndpoint, 'kabupaten_kota_id', '', '-- Pilih Kecamatan --');
        });

        $(kota).on('change', function () {
          loadLocationOptions(kecamatan, kecamatanEndpoint, 'kabupaten_kota_id', kota.value, '-- Pilih Kecamatan --');
        });
      }

      bindLocation('alamatProvinsiId', 'alamatKabupatenKotaId', 'alamatKecamatanId');
      bindLocation('ktpProvinsiId', 'ktpKabupatenKotaId', 'ktpKecamatanId');

      const firstInvalidField = document.querySelector('.tab-pane .is-invalid');
      if (firstInvalidField) {
        const tabPane = firstInvalidField.closest('.tab-pane');
        const tabButton = document.querySelector('[data-bs-target="#' + tabPane.id + '"]');
        if (tabButton) {
          bootstrap.Tab.getOrCreateInstance(tabButton).show();
        }
      }
    });
  </script>
@endpush
