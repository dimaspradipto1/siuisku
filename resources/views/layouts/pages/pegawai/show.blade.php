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
            <span class="breadcrumb-item active">Detail Pegawai</span>
          </nav>
          <span class="small text-muted">Biodata Pegawai</span>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ($errors->has('foto'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          {{ $errors->first('foto') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
          <form action="{{ route('pegawai.index') }}" method="GET" class="d-flex gap-1">
            <input type="search" name="search" class="form-control form-control-sm" placeholder="Cari Data Pegawai" value="{{ $pegawai->nama }}">
            <button type="submit" class="btn btn-primary btn-sm" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button>
          </form>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('pegawai.index') }}" class="btn btn-info btn-sm text-white">
              <i class="fa-solid fa-chevron-left me-1"></i>Kembali ke Daftar
            </a>
            @if ($canCreate)
              <a href="{{ route('pegawai.create') }}" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus me-1"></i>Tambah Baru
              </a>
            @endif
            @if ($canUpdate)
              <a href="{{ route('pegawai.edit', $pegawai) }}" class="btn btn-warning btn-sm text-white">
                <i class="fa-solid fa-pen me-1"></i>Edit
              </a>
            @endif
            @if ($canDelete)
              <form action="{{ route('pegawai.destroy', $pegawai) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus data pegawai ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">
                  <i class="fa-solid fa-trash-can me-1"></i>Hapus
                </button>
              </form>
            @endif
          </div>
        </div>
        <div class="card-body">
          <div class="row g-4">
            <div class="col-12 col-lg-2 text-center">
              <div class="position-relative d-inline-block rounded overflow-hidden border mb-3" style="width: 180px; height: 220px;">
                @if ($pegawai->foto_path)
                  <img src="{{ route('pegawai.photo', $pegawai) }}" alt="Foto {{ $pegawai->nama }}" class="w-100 h-100" style="object-fit: cover;">
                @else
                  <div class="w-100 h-100 bg-light d-flex align-items-center justify-content-center">
                    <span class="display-5 text-secondary">{{ mb_strtoupper(mb_substr($pegawai->nama ?: '-', 0, 1)) }}</span>
                  </div>
                @endif

                @if ($canUpdate)
                  <form id="pegawaiPhotoForm" action="{{ route('pegawai.photo.update', $pegawai) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input
                      id="pegawaiPhotoInput"
                      type="file"
                      name="foto"
                      accept=".jpg,.jpeg,.png,.webp,image/*"
                      class="d-none"
                      onchange="if (this.files && this.files.length) { this.form.submit(); }"
                    >
                    <label
                      for="pegawaiPhotoInput"
                      class="position-absolute top-0 end-0 px-2 py-1 small fw-semibold text-dark"
                      style="cursor: pointer; background: rgba(255, 255, 255, 0.78); border-bottom-left-radius: 6px; transition: background 0.15s;"
                      onmouseover="this.style.background='rgba(255,255,255,0.95)'"
                      onmouseout="this.style.background='rgba(255,255,255,0.78)'"
                      title="Ganti foto pegawai"
                    >
                      Edit
                    </label>
                  </form>
                @endif
              </div>
            </div>
            <div class="col-12 col-lg-10">
              <div class="row g-3">
                <div class="col-12 col-md-6">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">NIP</dt><dd class="col-sm-8">{{ $pegawai->nip ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">NIDN</dt><dd class="col-sm-8">{{ $pegawai->nidn ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">NUPTK</dt><dd class="col-sm-8">{{ $pegawai->nuptk ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Nama Lengkap</dt><dd class="col-sm-8">{{ $pegawai->nama }}</dd>
                    <dt class="col-sm-4 text-primary">Gelar Depan</dt><dd class="col-sm-8">{{ $pegawai->gelar_depan ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Gelar Belakang</dt><dd class="col-sm-8">{{ $pegawai->gelar_belakang ?: '-' }}</dd>
                  </dl>
                </div>
                <div class="col-12 col-md-6">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">Jenis Kelamin</dt><dd class="col-sm-8">{{ $pegawai->jenis_kelamin === 'L' ? 'Laki-Laki' : ($pegawai->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</dd>
                    <dt class="col-sm-4 text-primary">Agama</dt><dd class="col-sm-8">{{ $pegawai->agama?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Tempat Lahir</dt><dd class="col-sm-8">{{ $pegawai->tempat_lahir ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Tanggal Lahir</dt><dd class="col-sm-8">{{ $pegawai->tanggal_lahir?->translatedFormat('d F Y') ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Status Nikah</dt><dd class="col-sm-8">{{ $pegawai->statusPernikahan?->nama ?: '-' }}</dd>
                  </dl>
                </div>
              </div>

              <ul class="nav nav-tabs mt-3" id="pegawaiDetailTabs" role="tablist">
                <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="detail-kepegawaian-tab" data-bs-toggle="tab" data-bs-target="#detail-kepegawaian" type="button" role="tab">Kepegawaian</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="detail-dosen-tab" data-bs-toggle="tab" data-bs-target="#detail-dosen" type="button" role="tab">Dosen</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="detail-alamat-tab" data-bs-toggle="tab" data-bs-target="#detail-alamat" type="button" role="tab">Alamat Domisili &amp; Kontak</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="detail-kependudukan-tab" data-bs-toggle="tab" data-bs-target="#detail-kependudukan" type="button" role="tab">Kependudukan</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="detail-rekening-tab" data-bs-toggle="tab" data-bs-target="#detail-rekening" type="button" role="tab">Rekening Bank</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="detail-dokumen-tab" data-bs-toggle="tab" data-bs-target="#detail-dokumen" type="button" role="tab">Dokumen</button>
                </li>
                <li class="nav-item" role="presentation">
                  <button class="nav-link" id="detail-lain-tab" data-bs-toggle="tab" data-bs-target="#detail-lain" type="button" role="tab">Lain-Lain</button>
                </li>
              </ul>

              <div class="tab-content border border-top-0 p-3" id="pegawaiDetailTabContent">
                <div class="tab-pane fade show active" id="detail-kepegawaian" role="tabpanel" aria-labelledby="detail-kepegawaian-tab">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">Unit Kerja</dt><dd class="col-sm-8">{{ $pegawai->unitKerja?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Status Aktif</dt><dd class="col-sm-8">{{ $pegawai->statusAktif?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Hubungan Kerja</dt><dd class="col-sm-8">{{ $pegawai->hubunganKerja?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Email Perguruan Tinggi</dt><dd class="col-sm-8">{{ $pegawai->email_perguruan_tinggi ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. Akun Finger</dt><dd class="col-sm-8">{{ $pegawai->no_akun_finger ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Jabatan Akademik</dt><dd class="col-sm-8">{{ $pegawai->klasifikasiSdm?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Jabatan Fungsional</dt><dd class="col-sm-8">{{ $pegawai->jabatanFungsional?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Jabatan Struktural</dt><dd class="col-sm-8">{{ $pegawai->jabatanStruktural?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Atasan Pegawai</dt><dd class="col-sm-8">{{ $pegawai->atasanPegawai?->label ?: '-' }}</dd>
                  </dl>
                </div>
                <div class="tab-pane fade" id="detail-dosen" role="tabpanel" aria-labelledby="detail-dosen-tab">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">Homebase</dt><dd class="col-sm-8">{{ $pegawai->currentHomebase?->homebaseUnit?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. Sertifikasi</dt><dd class="col-sm-8">{{ $pegawai->no_sertifikasi ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Tentang Dosen</dt><dd class="col-sm-8">{{ $pegawai->tentang_dosen ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">File Sertifikasi Dosen</dt>
                    <dd class="col-sm-8">
                      @if ($pegawai->file_sertifikasi_dosen)
                        <a href="{{ route('pegawai.file', [$pegawai, 'file_sertifikasi_dosen']) }}">Unduh file</a>
                      @else
                        -
                      @endif
                    </dd>
                  </dl>
                </div>
                <div class="tab-pane fade" id="detail-alamat" role="tabpanel" aria-labelledby="detail-alamat-tab">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">Provinsi</dt><dd class="col-sm-8">{{ $pegawai->alamatProvinsi?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Kota</dt><dd class="col-sm-8">{{ $pegawai->alamatKabupatenKota?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Kecamatan</dt><dd class="col-sm-8">{{ $pegawai->alamatKecamatan?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Alamat / Jalan</dt><dd class="col-sm-8">{{ $pegawai->alamat_jalan ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Kode Pos</dt><dd class="col-sm-8">{{ $pegawai->kode_pos ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Jarak Rumah</dt><dd class="col-sm-8">{{ $pegawai->jarak_rumah_km !== null ? $pegawai->jarak_rumah_km.' KM' : '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. Telepon</dt><dd class="col-sm-8">{{ $pegawai->no_telepon ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. Telepon Kantor</dt><dd class="col-sm-8">{{ $pegawai->no_telepon_kantor ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. HP Utama</dt><dd class="col-sm-8">{{ $pegawai->no_hp_utama ?: '-' }}</dd>
                  </dl>
                </div>
                <div class="tab-pane fade" id="detail-kependudukan" role="tabpanel" aria-labelledby="detail-kependudukan-tab">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">Kepemilikan No. HP Utama</dt><dd class="col-sm-8">{{ $pegawai->kepemilikan_no_hp_utama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Email Pribadi</dt><dd class="col-sm-8">{{ $pegawai->email_pribadi ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. KTP</dt><dd class="col-sm-8">{{ $pegawai->no_ktp ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. KK</dt><dd class="col-sm-8">{{ $pegawai->no_kk ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Warga Negara</dt><dd class="col-sm-8">{{ $pegawai->negara?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Provinsi KTP</dt><dd class="col-sm-8">{{ $pegawai->ktpProvinsi?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Kota KTP</dt><dd class="col-sm-8">{{ $pegawai->ktpKabupatenKota?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Kecamatan KTP</dt><dd class="col-sm-8">{{ $pegawai->ktpKecamatan?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Alamat KTP</dt><dd class="col-sm-8">{{ $pegawai->alamat_ktp ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Kode Pos</dt><dd class="col-sm-8">{{ $pegawai->kode_pos_ktp ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Suku</dt><dd class="col-sm-8">{{ $pegawai->suku?->nama ?: '-' }}</dd>
                    @foreach (['file_ktp' => 'File KTP', 'file_kk' => 'File KK'] as $field => $label)
                      <dt class="col-sm-4 text-primary">{{ $label }}</dt>
                      <dd class="col-sm-8">
                        @if ($pegawai->{$field})
                          <a href="{{ route('pegawai.file', [$pegawai, $field]) }}">Unduh file</a>
                        @else
                          -
                        @endif
                      </dd>
                    @endforeach
                  </dl>
                </div>
                <div class="tab-pane fade" id="detail-rekening" role="tabpanel" aria-labelledby="detail-rekening-tab">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">Nama Bank</dt><dd class="col-sm-8">{{ $pegawai->bank?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">No. Rekening</dt><dd class="col-sm-8">{{ $pegawai->no_rekening ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Atas Nama Rekening</dt><dd class="col-sm-8">{{ $pegawai->atas_nama_rekening ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Cabang Bank</dt><dd class="col-sm-8">{{ $pegawai->cabang_bank ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">File Rekening</dt>
                    <dd class="col-sm-8">
                      @if ($pegawai->file_rekening)
                        <a href="{{ route('pegawai.file', [$pegawai, 'file_rekening']) }}">Unduh file</a>
                      @else
                        -
                      @endif
                    </dd>
                  </dl>
                </div>
                <div class="tab-pane fade" id="detail-dokumen" role="tabpanel" aria-labelledby="detail-dokumen-tab">
                  <dl class="row mb-0">
                    @foreach ([
                      'karpeg' => 'KARPEG',
                      'npwp' => 'NPWP',
                      'no_bpjs' => 'No. BPJS',
                      'no_bpjs_ketenagakerjaan' => 'No. BPJS Ketenagakerjaan',
                      'no_bpjs_pensiun' => 'No. BPJS Pensiun',
                    ] as $field => $label)
                      <dt class="col-sm-4 text-primary">{{ $label }}</dt><dd class="col-sm-8">{{ $pegawai->{$field} ?: '-' }}</dd>
                    @endforeach
                    @foreach ([
                      'file_karpeg' => 'File KARPEG',
                      'file_npwp' => 'File NPWP',
                      'file_bpjs' => 'File BPJS',
                      'file_bpjs_ketenagakerjaan' => 'File BPJS Ketenagakerjaan',
                      'file_bpjs_pensiun' => 'File BPJS Pensiun',
                    ] as $field => $label)
                      <dt class="col-sm-4 text-primary">{{ $label }}</dt>
                      <dd class="col-sm-8">
                        @if ($pegawai->{$field})
                          <a href="{{ route('pegawai.file', [$pegawai, $field]) }}">Unduh file</a>
                        @else
                          -
                        @endif
                      </dd>
                    @endforeach
                  </dl>
                </div>
                <div class="tab-pane fade" id="detail-lain" role="tabpanel" aria-labelledby="detail-lain-tab">
                  <dl class="row mb-0">
                    <dt class="col-sm-4 text-primary">Golongan Darah</dt><dd class="col-sm-8">{{ $pegawai->golonganDarah?->nama ?: '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Tinggi Badan</dt><dd class="col-sm-8">{{ $pegawai->tinggi_badan_cm ? $pegawai->tinggi_badan_cm.' cm' : '-' }}</dd>
                    <dt class="col-sm-4 text-primary">Berat Badan</dt><dd class="col-sm-8">{{ $pegawai->berat_badan_kg ? $pegawai->berat_badan_kg.' kg' : '-' }}</dd>
                    <dt class="col-sm-4 text-primary">File Tanda Tangan</dt>
                    <dd class="col-sm-8">
                      @if ($pegawai->file_tanda_tangan)
                        <a href="{{ route('pegawai.file', [$pegawai, 'file_tanda_tangan']) }}">Unduh file</a>
                      @else
                        -
                      @endif
                    </dd>
                  </dl>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
