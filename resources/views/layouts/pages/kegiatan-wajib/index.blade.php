@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Kegiatan Wajib &amp; Potongan Ketidakhadiran</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Kegiatan Wajib</span>
          </nav>
        </div>
        @if ($canCreate)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createKegiatanModal">
              <i class="bi bi-plus-lg me-1"></i>Tambah Kegiatan Wajib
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

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Gagal menyimpan data:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Kegiatan Wajib ({{ $tahun }})</div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ $summary['total_kegiatan'] }} <span class="fs-6 fw-normal text-muted">kegiatan</span></div>
              </div>
              <span class="badge bg-primary-subtle text-primary p-2 rounded-3"><i class="bi bi-calendar-event fs-5"></i></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Staff Tidak Hadir (Kena Potong)</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $summary['total_tidak_hadir'] }} <span class="fs-6 fw-normal text-muted">catatan</span></div>
              </div>
              <span class="badge bg-danger-subtle text-danger p-2 rounded-3"><i class="bi bi-person-x fs-5"></i></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Total Potongan Tersinkron</div>
                <div class="fs-4 fw-bold text-success mt-1">Rp {{ number_format($summary['total_nominal'], 0, ',', '.') }}</div>
              </div>
              <span class="badge bg-success-subtle text-success p-2 rounded-3"><i class="bi bi-cash-coin fs-5"></i></span>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-top border-success shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0">Daftar Kegiatan Wajib</h5>
            <small class="text-muted">HRD cukup mengatur nominal potongan 1 kali per kegiatan; staff yang dicatat tidak hadir otomatis terpotong di Slip Gaji.</small>
          </div>
          <form method="GET" action="{{ route('kegiatan-wajib.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="number" name="tahun" class="form-control form-control-sm" style="width: 96px;" min="2020" max="2040" value="{{ $tahun }}">
            <input type="text" name="q" class="form-control form-control-sm" style="width: 220px;" placeholder="Cari nama kegiatan / tempat..." value="{{ $search }}">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Filter</button>
          </form>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th style="width: 44px;" class="text-center">#</th>
                  <th>Tanggal</th>
                  <th>Nama Kegiatan &amp; Tempat</th>
                  <th class="text-center">Periode Potong Gaji</th>
                  <th class="text-end">Nominal Potongan / Staff</th>
                  <th class="text-center">Ketidakhadiran</th>
                  <th class="text-end">Total Potongan</th>
                  <th class="text-center" style="width: 170px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $idx => $item)
                  <tr>
                    <td class="text-center">{{ $items->firstItem() + $idx }}</td>
                    <td class="text-nowrap fw-semibold">
                      {{ $item->tanggal?->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td>
                      <a href="{{ route('kegiatan-wajib.show', $item) }}" class="fw-semibold text-decoration-none text-dark">
                        {{ $item->nama }}
                      </a>
                      @if ($item->tempat)
                        <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $item->tempat }}</div>
                      @endif
                    </td>
                    <td class="text-center">
                      <span class="badge bg-primary-subtle text-primary">{{ $item->periode_kode }}</span>
                    </td>
                    <td class="text-end fw-semibold text-nowrap">
                      Rp {{ number_format($item->nominal_potongan, 0, ',', '.') }}
                    </td>
                    <td class="text-center text-nowrap">
                      <span class="badge bg-danger-subtle text-danger">{{ $item->kena_potong_count }} Kena Potong</span>
                      @if ($item->izin_count > 0)
                        <span class="badge bg-info-subtle text-info">{{ $item->izin_count }} Izin</span>
                      @endif
                    </td>
                    <td class="text-end fw-bold text-danger text-nowrap">
                      Rp {{ number_format((int) ($item->total_potongan ?? 0), 0, ',', '.') }}
                    </td>
                    <td class="text-center text-nowrap">
                      <a href="{{ route('kegiatan-wajib.show', $item) }}" class="btn btn-sm btn-primary" title="Kelola Staff Tidak Hadir">
                        <i class="bi bi-people me-1"></i>Absensi
                      </a>
                      @if ($item->file_undangan)
                        <a href="{{ route('kegiatan-wajib.undangan', $item) }}" target="_blank" class="btn btn-sm btn-outline-info" title="Lihat Surat Undangan">
                          <i class="bi bi-file-earmark-pdf"></i>
                        </a>
                      @endif
                      @if ($canDelete)
                        <form action="{{ route('kegiatan-wajib.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus kegiatan '{{ $item->nama }}'? Seluruh potongan kegiatan terkait pada Slip Gaji juga akan ikut terhapus." data-confirm-title="Hapus Kegiatan Wajib?" data-confirm-btn="Ya, Hapus">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Kegiatan">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                      Belum ada Kegiatan Wajib pada tahun {{ $tahun }}. Klik <strong>Tambah Kegiatan Wajib</strong> untuk membuat kegiatan baru (mis. Pengajian Bulanan, Upacara, Rapat Akbar).
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
        @if ($items->hasPages())
          <div class="card-footer bg-white">
            {{ $items->links() }}
          </div>
        @endif
      </div>
    </div>
  </main>

  @if ($canCreate)
    <div class="modal fade" id="createKegiatanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('kegiatan-wajib.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-calendar-plus text-success me-1"></i>Tambah Kegiatan Wajib</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label small fw-semibold">Nama Kegiatan Wajib <span class="text-danger">*</span></label>
                  <input type="text" name="nama" class="form-control form-control-sm" placeholder="Contoh: Pengajian Bulanan Isra Mi'raj" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tanggal Kegiatan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal" id="kwTanggal" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Periode Potong Gaji (YYYY-MM)</label>
                  <input type="month" name="periode_kode" id="kwPeriode" class="form-control form-control-sm" value="{{ \App\Models\KegiatanWajib::defaultPeriodeKodeForDate(now('Asia/Jakarta')) }}">
                  <small class="text-muted" style="font-size: 10.5px;">Otomatis ikut cut-off 25–25, bisa diubah manual.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Nominal Potongan Tidak Hadir (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="nominal_potongan" class="form-control form-control-sm" min="0" step="1000" placeholder="Contoh: 50000" required>
                  <small class="text-muted" style="font-size: 10.5px;">Diset 1 kali, otomatis berlaku untuk semua staff tidak hadir.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tempat</label>
                  <input type="text" name="tempat" class="form-control form-control-sm" placeholder="Contoh: Aula Ibnu Sina">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Lampiran Surat Undangan (PDF / JPG / PNG, maks 5 MB)</label>
                  <input type="file" name="file_undangan" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Keterangan</label>
                  <textarea name="keterangan" rows="2" class="form-control form-control-sm" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Simpan &amp; Catat Absensi</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('scripts')
  <script>
    (function () {
      const tglInput = document.getElementById('kwTanggal');
      const periodeInput = document.getElementById('kwPeriode');
      if (!tglInput || !periodeInput) return;

      tglInput.addEventListener('change', function () {
        if (!this.value) return;
        const parts = this.value.split('-').map(Number);
        if (parts.length !== 3) return;
        let [y, m, d] = parts;
        if (d > 25) {
          m += 1;
          if (m > 12) { m = 1; y += 1; }
        }
        periodeInput.value = `${y}-${String(m).padStart(2, '0')}`;
      });
    })();
  </script>
@endpush
