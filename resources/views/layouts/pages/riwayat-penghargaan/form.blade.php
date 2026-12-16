@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Penghargaan</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kompensasi</span>
            <a href="{{ route('riwayat-penghargaan.index') }}" class="breadcrumb-item">Penghargaan</a>
            <span class="breadcrumb-item active">Detail Penghargaan</span>
          </nav>
          <span class="small text-muted">Detail Penghargaan</span>
        </div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data penghargaan belum dapat disimpan:</strong>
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
          <a href="{{ route('riwayat-penghargaan.index') }}" class="btn btn-info btn-sm text-white">
            <i class="fa-solid fa-chevron-left me-1"></i>Kembali ke Daftar
          </a>
          <button type="submit" form="riwayatPenghargaanForm" class="btn btn-success btn-sm text-white">
            <i class="fa-solid fa-floppy-disk me-1"></i>Simpan
          </button>
        </div>
        <div class="card-body">
          <form
            id="riwayatPenghargaanForm"
            action="{{ $isEditing ? route('riwayat-penghargaan.update', $riwayatPenghargaan) : route('riwayat-penghargaan.store') }}"
            method="POST"
            enctype="multipart/form-data"
          >
            @csrf
            @if ($isEditing)
              @method('PUT')
            @endif

            <div class="row g-3">
              <div class="col-12 col-lg-6">
                <label for="penghargaanPegawai" class="form-label fw-semibold text-primary">Pegawai <span class="text-danger">*</span></label>
                <select
                  id="penghargaanPegawai"
                  name="pegawai_id"
                  class="form-select select2 @error('pegawai_id') is-invalid @enderror"
                  data-placeholder="Cari Pegawai"
                  required
                >
                  <option value="">Cari Pegawai</option>
                  @foreach ($pegawaiOptions as $pegawai)
                    <option
                      value="{{ $pegawai->id }}"
                      @selected((string) old('pegawai_id', $riwayatPenghargaan->pegawai_id) === (string) $pegawai->id)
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
                <label for="penghargaanJenis" class="form-label fw-semibold text-primary">Jenis Penghargaan</label>
                <select id="penghargaanJenis" name="jenis_penghargaan_id" class="form-select @error('jenis_penghargaan_id') is-invalid @enderror">
                  <option value="">-- Pilih Jenis Penghargaan --</option>
                  @foreach ($jenisPenghargaans as $jenisPenghargaan)
                    <option
                      value="{{ $jenisPenghargaan->id }}"
                      @selected((string) old('jenis_penghargaan_id', $riwayatPenghargaan->jenis_penghargaan_id) === (string) $jenisPenghargaan->id)
                    >
                      {{ $jenisPenghargaan->nama }}
                    </option>
                  @endforeach
                </select>
                @error('jenis_penghargaan_id')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="penghargaanTanggal" class="form-label fw-semibold text-primary">Tanggal Penghargaan <span class="text-danger">*</span></label>
                <input
                  id="penghargaanTanggal"
                  type="date"
                  name="tanggal_penghargaan"
                  class="form-control @error('tanggal_penghargaan') is-invalid @enderror"
                  value="{{ old('tanggal_penghargaan', $riwayatPenghargaan->tanggal_penghargaan?->format('Y-m-d')) }}"
                  required
                >
                @error('tanggal_penghargaan')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="penghargaanNama" class="form-label fw-semibold text-primary">Nama Penghargaan <span class="text-danger">*</span></label>
                <input
                  id="penghargaanNama"
                  type="text"
                  name="nama_penghargaan"
                  class="form-control @error('nama_penghargaan') is-invalid @enderror"
                  value="{{ old('nama_penghargaan', $riwayatPenghargaan->nama_penghargaan) }}"
                  maxlength="255"
                  required
                >
                @error('nama_penghargaan')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="penghargaanNomorSk" class="form-label fw-semibold text-primary">No. SK</label>
                <input
                  id="penghargaanNomorSk"
                  type="text"
                  name="no_sk"
                  class="form-control @error('no_sk') is-invalid @enderror"
                  value="{{ old('no_sk', $riwayatPenghargaan->no_sk) }}"
                  maxlength="100"
                >
                @error('no_sk')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="penghargaanTanggalSk" class="form-label fw-semibold text-primary">Tanggal SK</label>
                <input
                  id="penghargaanTanggalSk"
                  type="date"
                  name="tanggal_sk"
                  class="form-control @error('tanggal_sk') is-invalid @enderror"
                  value="{{ old('tanggal_sk', $riwayatPenghargaan->tanggal_sk?->format('Y-m-d')) }}"
                >
                @error('tanggal_sk')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="penghargaanKeterangan" class="form-label fw-semibold text-primary">Keterangan</label>
                <textarea
                  id="penghargaanKeterangan"
                  name="keterangan"
                  class="form-control @error('keterangan') is-invalid @enderror"
                  rows="3"
                  maxlength="5000"
                >{{ old('keterangan', $riwayatPenghargaan->keterangan) }}</textarea>
                @error('keterangan')
                  <div class="invalid-feedback">{{ $message }}</div>
                @enderror
              </div>

              <div class="col-12 col-lg-6">
                <label for="penghargaanFile" class="form-label fw-semibold text-primary">File Penghargaan</label>
                <input
                  id="penghargaanFile"
                  type="file"
                  name="file_penghargaan"
                  class="form-control @error('file_penghargaan') is-invalid @enderror"
                  accept=".jpg,.jpeg,.pdf"
                >
                <div class="form-text">JPG, JPEG, atau PDF (maksimal 10 MB).</div>
                @if ($isEditing && $riwayatPenghargaan->file_penghargaan)
                  <a
                    class="d-inline-block mt-1"
                    href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($riwayatPenghargaan->file_penghargaan) }}"
                    target="_blank"
                    rel="noopener"
                  >
                    Lihat file saat ini
                  </a>
                @endif
                @error('file_penghargaan')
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
