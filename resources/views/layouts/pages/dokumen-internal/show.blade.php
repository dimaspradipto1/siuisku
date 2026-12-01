@extends('layouts.dashboard.template')

@section('content')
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

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap justify-content-between gap-2">
          <form action="{{ route('dokumen-internal.index') }}" method="GET" class="d-flex gap-1">
            <input type="search" name="search" class="form-control form-control-sm" placeholder="Cari Nama Dokumen Internal" value="{{ $dokumenInternal->nama_dokumen }}">
            <button type="submit" class="btn btn-primary btn-sm" aria-label="Cari"><i class="fa-solid fa-magnifying-glass"></i></button>
          </form>
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('dokumen-internal.index') }}" class="btn btn-info btn-sm text-white">
              <i class="fa-solid fa-chevron-left me-1"></i>Kembali ke Daftar
            </a>
            @if ($canCreate)
              <a href="{{ route('dokumen-internal.create') }}" class="btn btn-success btn-sm">
                <i class="fa-solid fa-plus me-1"></i>Tambah Baru
              </a>
            @endif
            @if ($canUpdate)
              <a href="{{ route('dokumen-internal.edit', $dokumenInternal) }}" class="btn btn-warning btn-sm text-white">
                <i class="fa-solid fa-pen me-1"></i>Edit
              </a>
            @endif
            @if ($canDelete)
              <form action="{{ route('dokumen-internal.destroy', $dokumenInternal) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus dokumen ini?')">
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
          <h4 class="text-success border-bottom border-success pb-2 mb-3">Data Dokumen</h4>
          <div class="row">
            <div class="col-12 col-lg-6">
              <dl class="row">
                <dt class="col-sm-5 text-primary">No. Dokumen</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->no_dokumen }}</dd>
                <dt class="col-sm-5 text-primary">Nama Dokumen</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->nama_dokumen }}</dd>
                <dt class="col-sm-5 text-primary">Uraian Singkat</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->uraian_singkat ?: '-' }}</dd>
                <dt class="col-sm-5 text-primary">URL Dokumen</dt>
                <dd class="col-sm-7">
                  @if ($dokumenInternal->url_dokumen)
                    <a href="{{ $dokumenInternal->url_dokumen }}" target="_blank" rel="noopener">{{ $dokumenInternal->url_dokumen }}</a>
                  @else
                    -
                  @endif
                </dd>
                <dt class="col-sm-5 text-primary">Tanggal Dokumen</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->tanggal_dokumen->translatedFormat('d F Y') }}</dd>
                <dt class="col-sm-5 text-primary">Jenis Dokumen</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->jenis_dokumen }}</dd>
              </dl>
            </div>
            <div class="col-12 col-lg-6">
              <dl class="row">
                <dt class="col-sm-5 text-primary">Diunggah Oleh</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->user?->pegawai?->label ?? $dokumenInternal->user?->name ?? '-' }}</dd>
                <dt class="col-sm-5 text-primary">Menu Referensi</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->menu_referensi }}</dd>
                <dt class="col-sm-5 text-primary">File</dt>
                <dd class="col-sm-7">
                  @if ($dokumenInternal->file_path)
                    <a href="{{ route('dokumen-internal.file', $dokumenInternal) }}">{{ $dokumenInternal->file_name }}</a>
                  @else
                    -
                  @endif
                </dd>
                <dt class="col-sm-5 text-primary">Status Dokumen</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->status_dokumen }}</dd>
                <dt class="col-sm-5 text-primary">Tingkat</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->tingkat }}</dd>
                <dt class="col-sm-5 text-primary">Nama Pejabat Penetap</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->pejabatPenetap?->label ?? '-' }}</dd>
                <dt class="col-sm-5 text-primary">Nama Validator</dt>
                <dd class="col-sm-7">{{ $dokumenInternal->validator?->label ?? '-' }}</dd>
              </dl>
            </div>
          </div>

          @foreach ($dokumenInternal->kegiatans as $index => $kegiatan)
            <h4 class="text-success border-bottom border-success pb-2 mt-4 mb-3">
              {{ $dokumenInternal->menu_referensi }} ke-{{ $index + 1 }}
            </h4>
            <dl class="row">
              <dt class="col-sm-4 col-lg-3 text-primary">Nama Kegiatan</dt>
              <dd class="col-sm-8 col-lg-9">{{ $kegiatan->nama_kegiatan }}</dd>
              <dt class="col-sm-4 col-lg-3 text-primary">Jenis Kegiatan</dt>
              <dd class="col-sm-8 col-lg-9">{{ $kegiatan->jenis_kegiatan }}</dd>
              <dt class="col-sm-4 col-lg-3 text-primary">Instansi</dt>
              <dd class="col-sm-8 col-lg-9">{{ $kegiatan->instansi }}</dd>
              <dt class="col-sm-4 col-lg-3 text-primary">Tingkat</dt>
              <dd class="col-sm-8 col-lg-9">{{ $kegiatan->tingkat }}</dd>
              <dt class="col-sm-4 col-lg-3 text-primary">Tanggal Mulai</dt>
              <dd class="col-sm-8 col-lg-9">{{ $kegiatan->tanggal_mulai->translatedFormat('d F Y') }}</dd>
              <dt class="col-sm-4 col-lg-3 text-primary">Kategori Kegiatan</dt>
              <dd class="col-sm-8 col-lg-9">{{ $kegiatan->kategori_kegiatan }}</dd>
            </dl>
          @endforeach

          <h4 class="text-success border-bottom border-success pb-2 mt-4 mb-3">Penerima</h4>
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle">
              <thead class="table-primary">
                <tr>
                  <th>Nama Pegawai</th>
                  <th>Peran</th>
                  <th>KUM</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($dokumenInternal->penerimas as $pegawai)
                  <tr>
                    <td>{{ $pegawai->label }}</td>
                    <td>{{ $pegawai->pivot->peran ?: '-' }}</td>
                    <td>{{ number_format((float) $pegawai->pivot->kum, 2, ',', '.') }}</td>
                  </tr>
                @empty
                  <tr><td colspan="3" class="text-center text-muted">Belum ada pegawai penerima.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
