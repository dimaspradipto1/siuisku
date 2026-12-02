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

      @if (! $pegawai)
        <div class="alert alert-warning">
          Akun Anda (<strong>{{ auth()->user()->email }}</strong>) belum tertaut ke data pegawai. Hubungi Bagian Kepegawaian / LPTI untuk menautkan akun.
        </div>
      @else
        <div class="card border-top border-success">
          <div class="card-body py-3 portal-biodata-wrap">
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

                <div class="list-group list-group-flush border rounded portal-side-nav">
                  <a href="{{ route('portal.biodata') }}" class="list-group-item list-group-item-action active"><span>Biodata</span></a>
                  <a href="{{ route('portal.riwayat', 'keluarga') }}" class="list-group-item list-group-item-action"><span>Keluarga</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'kepegawaian') }}" class="list-group-item list-group-item-action"><span>Kepegawaian</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.kehadiran') }}" class="list-group-item list-group-item-action"><span>Presensi</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'kualifikasi') }}" class="list-group-item list-group-item-action"><span>Kualifikasi</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'kompetensi') }}" class="list-group-item list-group-item-action"><span>Kompetensi</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'pendidikan') }}" class="list-group-item list-group-item-action"><span>Pelaksanaan Pendidikan</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'penelitian') }}" class="list-group-item list-group-item-action"><span>Pelaksanaan Penelitian</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'pengabdian') }}" class="list-group-item list-group-item-action"><span>Pelaksanaan Pengabdian</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'penunjang') }}" class="list-group-item list-group-item-action"><span>Penunjang</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.riwayat', 'pengembangan') }}" class="list-group-item list-group-item-action"><span>Pengembangan</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.slip-gaji') }}" class="list-group-item list-group-item-action"><span>Slip Gaji Saya</span><i class="bi bi-chevron-right small"></i></a>
                  <a href="{{ route('portal.cuti') }}" class="list-group-item list-group-item-action"><span>Permohonan</span><i class="bi bi-chevron-right small"></i></a>
                </div>
              </div>

              {{-- KOLOM KANAN: BIODATA 2 KOLOM + 7 TAB --}}
              <div class="col-12 col-lg-10">
                <div class="row g-3">
                  <div class="col-12 col-md-6">
                    <dl class="row portal-biodata-dl">
                      <dt class="col-sm-5 text-primary">NIP</dt><dd class="col-sm-7">{{ $pegawai->nip ?: '-' }}</dd>
                      <dt class="col-sm-5 text-primary">NIDN</dt><dd class="col-sm-7">{{ $pegawai->nidn ?: '-' }}</dd>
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

                <ul class="nav nav-tabs portal-biodata-tabs mt-3" id="portalBiodataTabs" role="tablist">
                  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pb-kepegawaian" type="button">Kepegawaian</button></li>
                  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pb-dosen" type="button">Dosen</button></li>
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
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection
