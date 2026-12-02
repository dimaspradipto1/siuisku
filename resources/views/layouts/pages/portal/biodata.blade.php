@extends('layouts.dashboard.template')

@push('style')
  <style>
    .portal-biodata-wrap {
      font-size: 12px;
    }

    .portal-biodata-dl {
      --bs-gutter-y: 0;
      margin-top: 0 !important;
      margin-bottom: 0 !important;
    }

    .portal-biodata-dl > dt,
    .portal-biodata-dl > dd {
      font-size: 12px;
      line-height: 1.25;
      padding-top: 0.22rem !important;
      padding-bottom: 0.22rem !important;
      margin-top: 0 !important;
      margin-bottom: 0 !important;
      border-bottom: 1px solid rgba(0, 0, 0, 0.06);
    }

    .portal-biodata-dl > dt {
      font-weight: 600;
    }

    .portal-biodata-tabs {
      gap: 4px;
      border-bottom: 1px solid #dee2e6;
    }

    .portal-biodata-tabs .nav-link {
      font-size: 12px;
      font-weight: 600;
      padding: 0.4rem 0.75rem;
      background-color: #e9ecef;
      color: #495057;
      border: 1px solid #dee2e6;
      border-bottom: 0;
      border-radius: 4px 4px 0 0;
    }

    .portal-biodata-tabs .nav-link.active {
      background-color: #0f766e;
      color: #fff;
      border-color: #0f766e;
    }

    .portal-biodata-tab-content {
      border: 1px solid #dee2e6;
      border-top: 0;
      padding: 0.65rem 0.85rem;
      background-color: #fff;
    }

    .portal-side-nav .list-group-item {
      font-size: 12px;
      padding: 0.42rem 0.7rem;
      border-color: rgba(0, 0, 0, 0.06);
      display: flex;
      justify-content: space-between;
      align-items: center;
      color: #495057;
    }

    .portal-side-nav .list-group-item.active {
      background-color: #e6f4f1;
      color: #0f766e;
      font-weight: 600;
      border-left: 3px solid #0f766e;
    }
  </style>
@endpush

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Data Pegawai <span class="fs-6 fw-normal text-muted">Biodata Pegawai</span></h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item active">Biodata</span>
          </nav>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif
      @if ($errors->has('foto'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          {{ $errors->first('foto') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if (! $pegawai && ! $isEditing)
        <div class="card border-top border-success">
          <div class="card-header d-flex justify-content-end gap-2 py-2">
            <a href="{{ route('portal.biodata', ['create' => 1]) }}" class="btn btn-success btn-sm">
              <i class="fa-solid fa-plus me-1"></i>Tambah Baru
            </a>
          </div>
          <div class="card-body">
            <div class="alert alert-warning mb-0">
              Akun Anda (<strong>{{ auth()->user()->email }}</strong>) belum memiliki data biodata pegawai. Klik <strong>Tambah Baru</strong> untuk melengkapi biodata Anda.
            </div>
          </div>
        </div>
      @else
        <div class="card border-top border-success">
          <div class="card-header d-flex flex-wrap justify-content-end gap-2 py-2">
            @if ($isEditing)
              <button type="submit" form="portalBiodataForm" class="btn btn-success btn-sm">
                <i class="fa-solid fa-floppy-disk me-1"></i>Simpan
              </button>
              <a href="{{ route('portal.biodata') }}" class="btn btn-danger btn-sm">
                <i class="fa-solid fa-xmark me-1"></i>Batal
              </a>
            @else
              @if ($activeMenu === 'permohonan')
                <a href="{{ route('portal.cuti') }}" class="btn btn-success btn-sm">
                  <i class="fa-solid fa-plus me-1"></i>Tambah Baru
                </a>
              @elseif (! $pegawai)
                <a href="{{ route('portal.biodata', ['create' => 1]) }}" class="btn btn-success btn-sm">
                  <i class="fa-solid fa-plus me-1"></i>Tambah Baru
                </a>
              @else
                <a href="{{ route('portal.biodata', ['menu' => 'biodata', 'edit' => 1]) }}" class="btn btn-warning btn-sm text-white">
                  <i class="fa-solid fa-pen me-1"></i>Edit
                </a>
              @endif
            @endif
          </div>
          <div class="card-body py-3 portal-biodata-wrap">
            @if ($isEditing)
              <form id="portalBiodataForm" action="{{ $pegawai ? route('portal.biodata.update') : route('portal.biodata.store') }}" method="POST">
                @csrf
                @if ($pegawai)
                  @method('PUT')
                @endif
                <div class="row g-2">
                  <div class="col-12"><strong class="text-primary border-bottom d-block pb-1 mb-1">Biodata Utama</strong></div>
                  <div class="col-md-4"><label class="form-label mb-0">Nama Lengkap <span class="text-danger">*</span></label><input name="nama" class="form-control form-control-sm" value="{{ old('nama', $pegawai?->nama ?? auth()->user()->name) }}" required></div>
                  <div class="col-md-4"><label class="form-label mb-0">Gelar Depan</label><input name="gelar_depan" class="form-control form-control-sm" value="{{ old('gelar_depan', $pegawai?->gelar_depan) }}"></div>
                  <div class="col-md-4"><label class="form-label mb-0">Gelar Belakang</label><input name="gelar_belakang" class="form-control form-control-sm" value="{{ old('gelar_belakang', $pegawai?->gelar_belakang) }}"></div>
                  <div class="col-md-3">
                    <label class="form-label mb-0">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="form-select form-select-sm">
                      <option value="">-- Pilih --</option>
                      <option value="L" @selected(old('jenis_kelamin', $pegawai?->jenis_kelamin) === 'L')>Laki-Laki</option>
                      <option value="P" @selected(old('jenis_kelamin', $pegawai?->jenis_kelamin) === 'P')>Perempuan</option>
                    </select>
                  </div>
                  <div class="col-md-3">
                    <label class="form-label mb-0">Agama</label>
                    <select name="agama_id" class="form-select form-select-sm">
                      <option value="">-- Pilih --</option>
                      @foreach ($agamaOptions as $id => $nm)<option value="{{ $id }}" @selected((string) old('agama_id', $pegawai?->agama_id) === (string) $id)>{{ $nm }}</option>@endforeach
                    </select>
                  </div>
                  <div class="col-md-3"><label class="form-label mb-0">Tempat Lahir</label><input name="tempat_lahir" class="form-control form-control-sm" value="{{ old('tempat_lahir', $pegawai?->tempat_lahir) }}"></div>
                  <div class="col-md-3"><label class="form-label mb-0">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control form-control-sm" value="{{ old('tanggal_lahir', $pegawai?->tanggal_lahir?->format('Y-m-d')) }}"></div>
                  <div class="col-md-4">
                    <label class="form-label mb-0">Status Pernikahan</label>
                    <select name="status_pernikahan_id" class="form-select form-select-sm">
                      <option value="">-- Pilih --</option>
                      @foreach ($statusNikahOptions as $id => $nm)<option value="{{ $id }}" @selected((string) old('status_pernikahan_id', $pegawai?->status_pernikahan_id) === (string) $id)>{{ $nm }}</option>@endforeach
                    </select>
                  </div>
                  <div class="col-md-4"><label class="form-label mb-0">Email Pribadi</label><input type="email" name="email_pribadi" class="form-control form-control-sm" value="{{ old('email_pribadi', $pegawai?->email_pribadi) }}"></div>
                  <div class="col-md-4"><label class="form-label mb-0">No. HP Utama</label><input name="no_hp_utama" class="form-control form-control-sm" value="{{ old('no_hp_utama', $pegawai?->no_hp_utama) }}"></div>

                  <div class="col-12 mt-2"><strong class="text-primary border-bottom d-block pb-1 mb-1">Alamat &amp; Kependudukan</strong></div>
                  <div class="col-md-8"><label class="form-label mb-0">Alamat / Jalan</label><input name="alamat_jalan" class="form-control form-control-sm" value="{{ old('alamat_jalan', $pegawai?->alamat_jalan) }}"></div>
                  <div class="col-md-4"><label class="form-label mb-0">Kode Pos</label><input name="kode_pos" class="form-control form-control-sm" value="{{ old('kode_pos', $pegawai?->kode_pos) }}"></div>
                  <div class="col-md-4"><label class="form-label mb-0">No. KTP</label><input name="no_ktp" class="form-control form-control-sm" value="{{ old('no_ktp', $pegawai?->no_ktp) }}"></div>
                  <div class="col-md-4"><label class="form-label mb-0">No. KK</label><input name="no_kk" class="form-control form-control-sm" value="{{ old('no_kk', $pegawai?->no_kk) }}"></div>
                  <div class="col-md-4">
                    <label class="form-label mb-0">Suku</label>
                    <select name="suku_id" class="form-select form-select-sm">
                      <option value="">-- Pilih --</option>
                      @foreach ($sukuOptions as $id => $nm)<option value="{{ $id }}" @selected((string) old('suku_id', $pegawai?->suku_id) === (string) $id)>{{ $nm }}</option>@endforeach
                    </select>
                  </div>

                  <div class="col-12 mt-2"><strong class="text-primary border-bottom d-block pb-1 mb-1">Rekening Bank, Dokumen &amp; Lain-Lain</strong></div>
                  <div class="col-md-3">
                    <label class="form-label mb-0">Bank</label>
                    <select name="bank_id" class="form-select form-select-sm">
                      <option value="">-- Pilih --</option>
                      @foreach ($bankOptions as $id => $nm)<option value="{{ $id }}" @selected((string) old('bank_id', $pegawai?->bank_id) === (string) $id)>{{ $nm }}</option>@endforeach
                    </select>
                  </div>
                  <div class="col-md-3"><label class="form-label mb-0">No. Rekening</label><input name="no_rekening" class="form-control form-control-sm" value="{{ old('no_rekening', $pegawai?->no_rekening) }}"></div>
                  <div class="col-md-3"><label class="form-label mb-0">Atas Nama</label><input name="atas_nama_rekening" class="form-control form-control-sm" value="{{ old('atas_nama_rekening', $pegawai?->atas_nama_rekening) }}"></div>
                  <div class="col-md-3"><label class="form-label mb-0">NPWP</label><input name="npwp" class="form-control form-control-sm" value="{{ old('npwp', $pegawai?->npwp) }}"></div>
                  <div class="col-md-3"><label class="form-label mb-0">No. BPJS Kesehatan</label><input name="no_bpjs" class="form-control form-control-sm" value="{{ old('no_bpjs', $pegawai?->no_bpjs) }}"></div>
                  <div class="col-md-3"><label class="form-label mb-0">No. BPJS Ketenagakerjaan</label><input name="no_bpjs_ketenagakerjaan" class="form-control form-control-sm" value="{{ old('no_bpjs_ketenagakerjaan', $pegawai?->no_bpjs_ketenagakerjaan) }}"></div>
                  <div class="col-md-2">
                    <label class="form-label mb-0">Gol. Darah</label>
                    <select name="golongan_darah_id" class="form-select form-select-sm">
                      <option value="">--</option>
                      @foreach ($golDarahOptions as $id => $nm)<option value="{{ $id }}" @selected((string) old('golongan_darah_id', $pegawai?->golongan_darah_id) === (string) $id)>{{ $nm }}</option>@endforeach
                    </select>
                  </div>
                  <div class="col-md-2"><label class="form-label mb-0">Tinggi (cm)</label><input type="number" name="tinggi_badan_cm" class="form-control form-control-sm" value="{{ old('tinggi_badan_cm', $pegawai?->tinggi_badan_cm) }}"></div>
                  <div class="col-md-2"><label class="form-label mb-0">Berat (kg)</label><input type="number" step="0.1" name="berat_badan_kg" class="form-control form-control-sm" value="{{ old('berat_badan_kg', $pegawai?->berat_badan_kg) }}"></div>
                </div>
              </form>
            @else
            <div class="row g-3">
              {{-- KOLOM KIRI: FOTO + MENU RINGKAS --}}
              <div class="col-12 col-lg-2">
                <div class="text-center mb-2">
                  <div class="position-relative d-inline-block rounded overflow-hidden border w-100" style="max-width: 180px; height: 215px;">
                    @if ($pegawai->foto_path)
                      <img src="{{ route('portal.biodata.photo') }}" alt="Foto {{ $pegawai->nama }}" class="w-100 h-100" style="object-fit: cover;">
                    @else
                      <div class="w-100 h-100 bg-light d-flex align-items-center justify-content-center">
                        <span class="display-5 text-secondary">{{ mb_strtoupper(mb_substr($pegawai->nama ?: '-', 0, 1)) }}</span>
                      </div>
                    @endif

                    <form id="portalPhotoForm" action="{{ route('portal.biodata.photo.update') }}" method="POST" enctype="multipart/form-data">
                      @csrf
                      <input
                        id="portalPhotoInput"
                        type="file"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp,image/*"
                        class="d-none"
                        onchange="if (this.files && this.files.length) { this.form.submit(); }"
                      >
                      <label
                        for="portalPhotoInput"
                        class="position-absolute top-0 end-0 px-2 py-1 small fw-semibold text-dark"
                        style="cursor: pointer; background: rgba(255, 255, 255, 0.8); border-bottom-left-radius: 6px;"
                        title="Ganti foto profil"
                      >
                        Edit
                      </label>
                    </form>
                  </div>
                </div>

                @php
                  $sideMenus = [
                    'biodata' => 'Biodata',
                    'keluarga' => 'Keluarga',
                    'kepegawaian' => 'Kepegawaian',
                    'presensi' => 'Presensi',
                    'kualifikasi' => 'Kualifikasi',
                    'kompetensi' => 'Kompetensi',
                  ];
                  if ($isDosen) {
                    $sideMenus['pendidikan'] = 'Pelaksanaan Pendidikan';
                    $sideMenus['penelitian'] = 'Pelaksanaan Penelitian';
                    $sideMenus['pengabdian'] = 'Pelaksanaan Pengabdian';
                  }
                  $sideMenus['penunjang'] = 'Penunjang';
                  $sideMenus['pengembangan'] = 'Pengembangan';
                  $sideMenus['slip-gaji'] = 'Slip Gaji Saya';
                  $sideMenus['permohonan'] = 'Permohonan';
                @endphp

                <div class="list-group list-group-flush border rounded portal-side-nav">
                  @foreach ($sideMenus as $key => $label)
                    <a
                      href="{{ route('portal.biodata', ['menu' => $key]) }}"
                      class="list-group-item list-group-item-action {{ $activeMenu === $key ? 'active' : '' }}"
                    >
                      <span>{{ $label }}</span>
                      @if ($key !== 'biodata')
                        <i class="bi bi-chevron-right small"></i>
                      @endif
                    </a>
                  @endforeach
                </div>
              </div>

              {{-- KOLOM KANAN: BIODATA 2 KOLOM + PANEL BAWAH DINAMIS --}}
              <div class="col-12 col-lg-10">
                <div class="row g-3">
                  <div class="col-12 col-md-6">
                    <dl class="row portal-biodata-dl">
                      <dt class="col-sm-5 text-primary">NIP</dt><dd class="col-sm-7">{{ $pegawai->nip ?: '-' }}</dd>
                      @if ($isDosen)
                        <dt class="col-sm-5 text-primary">NIDN</dt><dd class="col-sm-7">{{ $pegawai->nidn ?: '-' }}</dd>
                      @endif
                      <dt class="col-sm-5 text-primary">NUPTK</dt><dd class="col-sm-7">{{ $pegawai->nuptk ?: '-' }}</dd>
                      <dt class="col-sm-5 text-primary">Nama Lengkap</dt><dd class="col-sm-7">{{ $pegawai->nama ?: '-' }}</dd>
                      <dt class="col-sm-5 text-primary">Gelar Depan</dt><dd class="col-sm-7">{{ $pegawai->gelar_depan ?: '-' }}</dd>
                      <dt class="col-sm-5 text-primary">Gelar Belakang</dt><dd class="col-sm-7">{{ $pegawai->gelar_belakang ?: '-' }}</dd>
                    </dl>
                  </div>
                  <div class="col-12 col-md-6">
                    <dl class="row portal-biodata-dl">
                      <dt class="col-sm-5 text-primary">Jenis Kelamin</dt><dd class="col-sm-7">{{ $pegawai->jenis_kelamin === 'L' ? 'Laki-Laki' : ($pegawai->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</dd>
                      <dt class="col-sm-5 text-primary">Agama</dt><dd class="col-sm-7">{{ $pegawai->agama?->nama ?: '-' }}</dd>
                      <dt class="col-sm-5 text-primary">Tempat Lahir</dt><dd class="col-sm-7">{{ $pegawai->tempat_lahir ?: '-' }}</dd>
                      <dt class="col-sm-5 text-primary">Tgl. Lahir</dt><dd class="col-sm-7">{{ $pegawai->tanggal_lahir?->translatedFormat('d F Y') ?: '-' }}</dd>
                      <dt class="col-sm-5 text-primary">Status Nikah</dt><dd class="col-sm-7">{{ $pegawai->statusPernikahan?->nama ?: '-' }}</dd>
                    </dl>
                  </div>
                </div>

                @if ($activeMenu === 'biodata')
                  <ul class="nav nav-tabs portal-biodata-tabs mt-3" id="portalBiodataTabs" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pb-kepegawaian" type="button">Kepegawaian</button></li>
                    @if ($isDosen)
                      <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pb-dosen" type="button">Dosen</button></li>
                    @endif
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pb-alamat" type="button">Alamat Domisili &amp; Kontak</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pb-kependudukan" type="button">Kependudukan</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pb-rekening" type="button">Rekening Bank</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pb-dokumen" type="button">Dokumen</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pb-lain" type="button">Lain-Lain</button></li>
                  </ul>

                  <div class="tab-content portal-biodata-tab-content">
                    <div class="tab-pane fade show active" id="pb-kepegawaian">
                      <div class="row g-3">
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Unit Kerja</dt><dd class="col-sm-7">{{ $pegawai->unitKerja?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Status Aktif</dt><dd class="col-sm-7">{{ $pegawai->statusAktif?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Hubungan Kerja</dt><dd class="col-sm-7">{{ $pegawai->hubunganKerja?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Email Perguruan Tinggi</dt><dd class="col-sm-7">{{ $pegawai->email_perguruan_tinggi ?: auth()->user()->email }}</dd>
                          </dl>
                        </div>
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">No. Akun Finger</dt><dd class="col-sm-7">{{ $pegawai->no_akun_finger ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Jabatan Akademik</dt><dd class="col-sm-7">{{ $pegawai->klasifikasiSdm?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Jabatan Fungsional</dt><dd class="col-sm-7">{{ $pegawai->jabatanFungsional?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Jabatan Struktural</dt><dd class="col-sm-7">{{ $pegawai->jabatanStruktural?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Atasan Pegawai</dt><dd class="col-sm-7">{{ $pegawai->atasanPegawai?->label ?: '-' }}</dd>
                          </dl>
                        </div>
                      </div>
                    </div>

                    @if ($isDosen)
                      <div class="tab-pane fade" id="pb-dosen">
                        <div class="row g-3">
                          <div class="col-12 col-md-6">
                            <dl class="row portal-biodata-dl">
                              <dt class="col-sm-5 text-primary">Homebase</dt><dd class="col-sm-7">{{ $pegawai->currentHomebase?->homebaseUnit?->nama ?: '-' }}</dd>
                              <dt class="col-sm-5 text-primary">No. Sertifikasi</dt><dd class="col-sm-7">{{ $pegawai->no_sertifikasi ?: '-' }}</dd>
                            </dl>
                          </div>
                          <div class="col-12 col-md-6">
                            <dl class="row portal-biodata-dl">
                              <dt class="col-sm-5 text-primary">Tentang Dosen</dt><dd class="col-sm-7">{{ $pegawai->tentang_dosen ?: '-' }}</dd>
                            </dl>
                          </div>
                        </div>
                      </div>
                    @endif

                    <div class="tab-pane fade" id="pb-alamat">
                      <div class="row g-3">
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Provinsi</dt><dd class="col-sm-7">{{ $pegawai->alamatProvinsi?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Kota</dt><dd class="col-sm-7">{{ $pegawai->alamatKabupatenKota?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Kecamatan</dt><dd class="col-sm-7">{{ $pegawai->alamatKecamatan?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Alamat / Jalan</dt><dd class="col-sm-7">{{ $pegawai->alamat_jalan ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Kode Pos</dt><dd class="col-sm-7">{{ $pegawai->kode_pos ?: '-' }}</dd>
                          </dl>
                        </div>
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Jarak Rumah</dt><dd class="col-sm-7">{{ $pegawai->jarak_rumah_km !== null ? $pegawai->jarak_rumah_km.' KM' : '-' }}</dd>
                            <dt class="col-sm-5 text-primary">No. Telepon</dt><dd class="col-sm-7">{{ $pegawai->no_telepon ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">No. Telepon Kantor</dt><dd class="col-sm-7">{{ $pegawai->no_telepon_kantor ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">No. HP Utama</dt><dd class="col-sm-7">{{ $pegawai->no_hp_utama ?: '-' }}</dd>
                          </dl>
                        </div>
                      </div>
                    </div>

                    <div class="tab-pane fade" id="pb-kependudukan">
                      <div class="row g-3">
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Email Pribadi</dt><dd class="col-sm-7">{{ $pegawai->email_pribadi ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">No. KTP</dt><dd class="col-sm-7">{{ $pegawai->no_ktp ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">No. KK</dt><dd class="col-sm-7">{{ $pegawai->no_kk ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Warga Negara</dt><dd class="col-sm-7">{{ $pegawai->negara?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Suku</dt><dd class="col-sm-7">{{ $pegawai->suku?->nama ?: '-' }}</dd>
                          </dl>
                        </div>
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Provinsi KTP</dt><dd class="col-sm-7">{{ $pegawai->ktpProvinsi?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Kota KTP</dt><dd class="col-sm-7">{{ $pegawai->ktpKabupatenKota?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Kecamatan KTP</dt><dd class="col-sm-7">{{ $pegawai->ktpKecamatan?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Alamat KTP</dt><dd class="col-sm-7">{{ $pegawai->alamat_ktp ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Kode Pos KTP</dt><dd class="col-sm-7">{{ $pegawai->kode_pos_ktp ?: '-' }}</dd>
                          </dl>
                        </div>
                      </div>
                    </div>

                    <div class="tab-pane fade" id="pb-rekening">
                      <div class="row g-3">
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Nama Bank</dt><dd class="col-sm-7">{{ $pegawai->bank?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">No. Rekening</dt><dd class="col-sm-7">{{ $pegawai->no_rekening ?: '-' }}</dd>
                          </dl>
                        </div>
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Atas Nama</dt><dd class="col-sm-7">{{ $pegawai->atas_nama_rekening ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Cabang Bank</dt><dd class="col-sm-7">{{ $pegawai->cabang_bank ?: '-' }}</dd>
                          </dl>
                        </div>
                      </div>
                    </div>

                    <div class="tab-pane fade" id="pb-dokumen">
                      <div class="row g-3">
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">KARPEG</dt><dd class="col-sm-7">{{ $pegawai->karpeg ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">NPWP</dt><dd class="col-sm-7">{{ $pegawai->npwp ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">No. BPJS</dt><dd class="col-sm-7">{{ $pegawai->no_bpjs ?: '-' }}</dd>
                          </dl>
                        </div>
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">BPJS Ketenagakerjaan</dt><dd class="col-sm-7">{{ $pegawai->no_bpjs_ketenagakerjaan ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">BPJS Pensiun</dt><dd class="col-sm-7">{{ $pegawai->no_bpjs_pensiun ?: '-' }}</dd>
                          </dl>
                        </div>
                      </div>
                    </div>

                    <div class="tab-pane fade" id="pb-lain">
                      <div class="row g-3">
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Golongan Darah</dt><dd class="col-sm-7">{{ $pegawai->golonganDarah?->nama ?: '-' }}</dd>
                            <dt class="col-sm-5 text-primary">Tinggi Badan</dt><dd class="col-sm-7">{{ $pegawai->tinggi_badan_cm ? $pegawai->tinggi_badan_cm.' cm' : '-' }}</dd>
                          </dl>
                        </div>
                        <div class="col-12 col-md-6">
                          <dl class="row portal-biodata-dl">
                            <dt class="col-sm-5 text-primary">Berat Badan</dt><dd class="col-sm-7">{{ $pegawai->berat_badan_kg ? $pegawai->berat_badan_kg.' kg' : '-' }}</dd>
                          </dl>
                        </div>
                      </div>
                    </div>
                  </div>
                @else
                  {{-- PANEL TABEL DINAMIS MENGGANTIKAN TAB BIODATA --}}
                  <div class="mt-3 border rounded bg-white">
                    <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                      <strong class="text-primary">{{ $panelTitle }}</strong>
                      <a href="{{ route('portal.biodata') }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11px;">Kembali ke Tab Biodata</a>
                    </div>
                    <div class="p-2 table-responsive">
                      @if ($activeMenu === 'slip-gaji')
                        <table class="table table-striped table-sm align-middle mb-0" style="font-size: 11px;">
                          <thead class="table-light">
                            <tr><th>Periode</th><th class="text-end">Gaji Pokok</th><th class="text-end">Bruto</th><th class="text-end">Potongan</th><th class="text-end">Take Home Pay</th><th class="text-center">Aksi</th></tr>
                          </thead>
                          <tbody>
                            @forelse ($panelRows as $it)
                              <tr>
                                <td class="fw-semibold">{{ $it->periode?->nama ?: '-' }}</td>
                                <td class="text-end">Rp {{ number_format($it->gaji_pokok, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($it->penghasilan_bruto, 0, ',', '.') }}</td>
                                <td class="text-end text-danger">Rp {{ number_format($it->total_potongan, 0, ',', '.') }}</td>
                                <td class="text-end fw-bold text-success">Rp {{ number_format($it->take_home_pay, 0, ',', '.') }}</td>
                                <td class="text-center"><a href="{{ route('portal.slip-gaji.show', $it) }}" target="_blank" class="btn btn-info btn-sm text-white py-0 px-2"><i class="bi bi-printer me-1"></i>Slip</a></td>
                              </tr>
                            @empty
                              <tr><td colspan="6" class="text-center text-muted py-3">Belum ada slip gaji.</td></tr>
                            @endforelse
                          </tbody>
                        </table>
                      @elseif ($activeMenu === 'presensi')
                        <table class="table table-striped table-sm align-middle mb-0" style="font-size: 11px;">
                          <thead class="table-light"><tr><th>Tanggal</th><th>Status</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan</th></tr></thead>
                          <tbody>
                            @forelse ($panelRows as $pr)
                              <tr>
                                <td>{{ $pr->tanggal?->format('d/m/Y') ?: '-' }}</td>
                                <td><span class="badge bg-info-subtle text-info">{{ $pr->jenisKehadiran?->nama ?: 'Hadir' }}</span></td>
                                <td>{{ $pr->jam_datang ?: '-' }}</td>
                                <td>{{ $pr->jam_pulang ?: '-' }}</td>
                                <td>{{ $pr->keterangan ?: '-' }}</td>
                              </tr>
                            @empty
                              <tr><td colspan="5" class="text-center text-muted py-3">Belum ada riwayat presensi.</td></tr>
                            @endforelse
                          </tbody>
                        </table>
                      @elseif ($activeMenu === 'permohonan')
                        <table class="table table-striped table-sm align-middle mb-0" style="font-size: 11px;">
                          <thead class="table-light"><tr><th>Jenis Cuti</th><th>Tanggal</th><th>Alasan</th><th>Dokumen PDF</th><th>Status</th></tr></thead>
                          <tbody>
                            @forelse ($panelRows as $ct)
                              <tr>
                                <td class="fw-semibold">{{ $ct->jenisCuti?->nama ?: '-' }}</td>
                                <td>{{ $ct->tanggal_mulai?->format('d/m/Y') }} – {{ $ct->tanggal_selesai?->format('d/m/Y') }}</td>
                                <td>{{ $ct->keperluan ?: '-' }}</td>
                                <td>
                                  @if ($ct->dokumen_path)
                                    <a href="{{ route('portal.cuti.dokumen', $ct) }}" target="_blank" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 11px;">
                                      <i class="bi bi-file-earmark-pdf me-1"></i>Lihat PDF
                                    </a>
                                  @else
                                    <span class="text-muted">-</span>
                                  @endif
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst($ct->status) }}</span></td>
                              </tr>
                            @empty
                              <tr><td colspan="5" class="text-center text-muted py-3">Belum ada permohonan cuti.</td></tr>
                            @endforelse
                          </tbody>
                        </table>
                      @else
                        <table class="table table-striped table-sm align-middle mb-0" style="font-size: 11px;">
                          <thead class="table-light"><tr><th>#</th><th>Uraian / Keterangan</th><th>Status</th><th>Tanggal</th></tr></thead>
                          <tbody>
                            @forelse ($panelRows as $idx => $row)
                              <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $row->nama ?? $row->homebaseUnit?->nama ?? $row->nama_perguruan_tinggi ?? $row->nama_instansi ?? 'Data #'.$row->id }}</td>
                                <td><span class="badge bg-info-subtle text-info">{{ ucfirst((string) ($row->status ?? 'tercatat')) }}</span></td>
                                <td>{{ $row->created_at?->format('d/m/Y') ?: '-' }}</td>
                              </tr>
                            @empty
                              <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data pada bagian <strong>{{ $panelTitle }}</strong>.</td></tr>
                            @endforelse
                          </tbody>
                        </table>
                      @endif
                    </div>
                  </div>
                @endif
              </div>
            </div>
            @endif
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection
