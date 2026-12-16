@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Pelanggaran</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kompensasi</span>
            <a href="{{ route('riwayat-pelanggaran.index') }}" class="breadcrumb-item">Pelanggaran</a>
            <span class="breadcrumb-item active">Detail Riwayat Pelanggaran</span>
          </nav>
          <span class="small text-muted">Detail Riwayat Pelanggaran</span>
        </div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data pelanggaran belum dapat disimpan:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-header d-flex justify-content-end gap-2">
          <a href="{{ route('riwayat-pelanggaran.index') }}" class="btn btn-info btn-sm text-white">
            <i class="fa-solid fa-chevron-left me-1"></i>Kembali ke Daftar
          </a>
          <button type="submit" form="riwayatPelanggaranForm" class="btn btn-success btn-sm text-white">
            <i class="fa-solid fa-floppy-disk me-1"></i>Simpan
          </button>
        </div>
        <div class="card-body">
          <form
            id="riwayatPelanggaranForm"
            action="{{ $isEditing ? route('riwayat-pelanggaran.update', $riwayatPelanggaran) : route('riwayat-pelanggaran.store') }}"
            method="POST"
            enctype="multipart/form-data"
          >
            @csrf
            @if ($isEditing)
              @method('PUT')
            @endif

            <div class="row g-3">
              <div class="col-12 col-lg-6">
                <label for="pelanggaranPegawai" class="form-label fw-semibold text-primary">Pegawai <span class="text-danger">*</span></label>
                <select
                  id="pelanggaranPegawai"
                  name="pegawai_id"
                  class="form-select select2 @error('pegawai_id') is-invalid @enderror"
                  data-placeholder="Cari Pegawai"
                  required
                >
                  <option value="">Cari Pegawai</option>
                  @foreach ($pegawaiOptions as $pegawai)
                    <option
                      value="{{ $pegawai->id }}"
                      @selected((string) old('pegawai_id', $riwayatPelanggaran->pegawai_id) === (string) $pegawai->id)
                    >
                      {{ $pegawai->nip }} - {{ $pegawai->nama }}
                    </option>
                  @endforeach
                </select>
                @error('pegawai_id')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="pelanggaranTanggal" class="form-label fw-semibold text-primary">Tanggal Pelanggaran <span class="text-danger">*</span></label>
                <input
                  id="pelanggaranTanggal"
                  type="date"
                  name="tanggal_pelanggaran"
                  class="form-control @error('tanggal_pelanggaran') is-invalid @enderror"
                  value="{{ old('tanggal_pelanggaran', $riwayatPelanggaran->tanggal_pelanggaran?->format('Y-m-d')) }}"
                  required
                >
                @error('tanggal_pelanggaran')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="pelanggaranJenis" class="form-label fw-semibold text-primary">Jenis Pelanggaran <span class="text-danger">*</span></label>
                <select
                  id="pelanggaranJenis"
                  name="jenis_pelanggaran_id"
                  class="form-select @error('jenis_pelanggaran_id') is-invalid @enderror"
                  required
                >
                  <option value="">-- Pilih Jenis Pelanggaran --</option>
                  @foreach ($jenisPelanggarans as $jenisPelanggaran)
                    <option
                      value="{{ $jenisPelanggaran->id }}"
                      @selected((string) old('jenis_pelanggaran_id', $riwayatPelanggaran->jenis_pelanggaran_id) === (string) $jenisPelanggaran->id)
                    >
                      {{ $jenisPelanggaran->nama }}
                    </option>
                  @endforeach
                </select>
                @error('jenis_pelanggaran_id')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="pelanggaranNomorSk" class="form-label fw-semibold text-primary">No. SK</label>
                <input
                  id="pelanggaranNomorSk"
                  type="text"
                  name="no_sk"
                  class="form-control @error('no_sk') is-invalid @enderror"
                  value="{{ old('no_sk', $riwayatPelanggaran->no_sk) }}"
                  maxlength="100"
                >
                @error('no_sk')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="pelanggaranTanggalSk" class="form-label fw-semibold text-primary">Tanggal SK</label>
                <input
                  id="pelanggaranTanggalSk"
                  type="date"
                  name="tanggal_sk"
                  class="form-control @error('tanggal_sk') is-invalid @enderror"
                  value="{{ old('tanggal_sk', $riwayatPelanggaran->tanggal_sk?->format('Y-m-d')) }}"
                >
                @error('tanggal_sk')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="pelanggaranKeterangan" class="form-label fw-semibold text-primary">Keterangan</label>
                <textarea
                  id="pelanggaranKeterangan"
                  name="keterangan"
                  class="form-control @error('keterangan') is-invalid @enderror"
                  rows="3"
                  maxlength="5000"
                >{{ old('keterangan', $riwayatPelanggaran->keterangan) }}</textarea>
                @error('keterangan')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="pelanggaranFile" class="form-label fw-semibold text-primary">File Pelanggaran</label>
                <input
                  id="pelanggaranFile"
                  type="file"
                  name="file_pelanggaran"
                  class="form-control @error('file_pelanggaran') is-invalid @enderror"
                  accept=".jpg,.jpeg,.pdf"
                >
                <div class="form-text">JPG, JPEG, atau PDF (maksimal 10 MB).</div>
                @if ($isEditing && $riwayatPelanggaran->file_pelanggaran)
                  <a
                    class="d-inline-block mt-1"
                    href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($riwayatPelanggaran->file_pelanggaran) }}"
                    target="_blank"
                    rel="noopener"
                  >
                    Lihat file saat ini
                  </a>
                @endif
                @error('file_pelanggaran')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
@endsection
