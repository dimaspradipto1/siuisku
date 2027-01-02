@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Data Presensi Finger</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Home</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Data Presensi Finger</span>
          </nav>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data belum dapat diproses:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <div class="row g-3">
        <div class="col-12 col-xl-7">
          <div class="card h-100">
            <div class="card-header">
              <h5 class="card-title mb-0">Impor Log dari Mesin Finger</h5>
            </div>
            <div class="card-body">
              <p class="text-muted">
                Unggah file Excel <strong>.xlsx</strong> hasil mesin finger. Kolom ID, Nama, Tanggal Absensi, dan Jam Absensi wajib tersedia.
                Cloud ID, Verifikasi, Tipe Absensi, Jabatan, dan Kantor boleh dikosongkan.
              </p>
              @if (auth()->user()->hasPermission('kehadiran.update'))
                <form action="{{ route('presensi-mesin.import') }}" method="POST" enctype="multipart/form-data">
                  @csrf
                  <div class="mb-3">
                    <label for="file" class="form-label">File Excel</label>
                    <input type="file" id="file" name="file" class="form-control" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
                    <small class="text-muted">Maksimal 10 MB dan 10.000 baris data. Data yang tidak valid membatalkan seluruh impor.</small>
                  </div>
                  <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-file-import me-1"></i> Impor Data
                  </button>
                </form>
              @else
                <div class="alert alert-info mb-0">
                  Impor data hanya tersedia untuk administrator kehadiran.
                </div>
              @endif
              <div class="alert alert-light border mt-3 mb-0">
                <small>Log yang tidak cocok ke ID pegawai tetap disimpan tanpa relasi. Impor ulang tidak menggandakan catatan yang sama.</small>
              </div>
            </div>
          </div>
        </div>

        <div class="col-12 col-xl-5">
          <div class="card h-100">
            <div class="card-header">
              <h5 class="card-title mb-0">Ekspor Log Presensi</h5>
            </div>
            <div class="card-body">
              <p class="text-muted">Unduh log dalam Excel berdasarkan tanggal absensi.</p>
              <form action="{{ route('presensi-mesin.export') }}" method="GET">
                <div class="mb-3">
                  <label for="tanggal_mulai" class="form-label">Tanggal Mulai</label>
                  <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai', now()->startOfMonth()->format('Y-m-d')) }}" required>
                </div>
                <div class="mb-3">
                  <label for="tanggal_selesai" class="form-label">Tanggal Selesai</label>
                  <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="{{ old('tanggal_selesai', now()->format('Y-m-d')) }}" required>
                </div>
                <button type="submit" class="btn btn-success">
                  <i class="fa-solid fa-file-excel me-1"></i> Ekspor Excel
                </button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-12">
          <div class="card">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                <div class="text-muted small">Total log tersimpan</div>
                <div class="fs-4 fw-bold">{{ number_format($totalRecords) }}</div>
              </div>
              <div class="text-muted">
                Rentang data:
                <strong>
                  @if ($dateRange['start'])
                    {{ \Illuminate\Support\Carbon::parse($dateRange['start'])->format('d M Y') }}
                    &ndash;
                    {{ \Illuminate\Support\Carbon::parse($dateRange['end'])->format('d M Y') }}
                  @else
                    Belum ada data
                  @endif
                </strong>
              </div>
            </div>
          </div>
        </div>

        @if (auth()->user()?->isSuperAdmin())
          <div class="col-12">
            <div class="card border-danger-subtle">
              <div class="card-header bg-danger-subtle text-danger-emphasis">
                <h6 class="card-title mb-0 fw-bold"><i class="bi bi-trash me-1"></i> Hapus Log Presensi Finger (Super Admin)</h6>
              </div>
              <div class="card-body">
                <form action="{{ route('presensi-mesin.destroy') }}" method="POST" class="row g-2 align-items-end" onsubmit="return confirm('Hapus permanen log presensi finger sesuai pilihan ini?')">
                  @csrf
                  @method('DELETE')
                  <div class="col-md-3">
                    <label class="form-label small">Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="{{ now()->startOfMonth()->format('Y-m-d') }}">
                  </div>
                  <div class="col-md-3">
                    <label class="form-label small">Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                  </div>
                  <div class="col-md-3">
                    <div class="form-check mb-1">
                      <input class="form-check-input" type="checkbox" id="deleteAllFinger" name="delete_all" value="1">
                      <label class="form-check-label small text-danger fw-semibold" for="deleteAllFinger">Hapus Semua Log</label>
                    </div>
                  </div>
                  <div class="col-md-3 text-md-end">
                    <button type="submit" class="btn btn-danger btn-sm w-100">
                      <i class="bi bi-trash me-1"></i> Hapus Log Presensi
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        @endif
      </div>
    </div>
  </main>
@endsection
