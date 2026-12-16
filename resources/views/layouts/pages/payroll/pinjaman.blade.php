@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Pinjaman Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Pinjaman Pegawai</span>
          </nav>
        </div>
        <div class="d-flex flex-wrap gap-2">
          @if (Route::has('pengajuan-pinjaman.index'))
            <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'diajukan']) }}" class="btn btn-primary btn-sm">
              <i class="bi bi-check2-circle me-1"></i>Verifikasi Pengajuan
            </a>
          @endif
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPinjamanPegawaiModal">
            <i class="fa-solid fa-plus me-1"></i>Catat Pinjaman
          </button>
        </div>
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Pegawai</th><th>Jenis Pinjaman</th><th>Tgl. Pinjam</th><th>Mulai Potong</th>
                  <th class="text-end">Pokok</th><th class="text-end">Cicilan / Bln</th><th class="text-end">Sisa</th><th>Status</th><th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td class="fw-semibold">{{ $item->pegawai?->nama ?: '-' }}<div class="small text-muted">{{ $item->pegawai?->nip ?: '-' }}</div></td>
                    <td>{{ $item->jenisPinjaman?->nama ?: '-' }}</td>
                    <td>{{ $item->tanggal_pinjam->format('d/m/Y') }}</td>
                    <td>{{ $item->mulai_potong_periode ?: 'Langsung' }}</td>
                    <td class="text-end">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end">Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }} <small class="text-muted">({{ $item->tenor_bulan }}x)</small></td>
                    <td class="text-end fw-semibold text-danger">Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                    <td class="text-center text-nowrap">
                      <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        @if ($item->status === \App\Models\PinjamanPegawai::STATUS_DIAJUKAN && Route::has('pengajuan-pinjaman.index'))
                          <a
                            href="{{ route('pengajuan-pinjaman.index', ['status' => 'diajukan', 'tahap' => $item->current_step ?: 1]) }}"
                            class="btn btn-success btn-sm text-white btn-action-icon"
                            title="Buka Halaman Verifikasi / ACC"
                          >
                            <i class="bi bi-check2-circle"></i>
                          </a>
                        @endif
                        <form action="{{ route('pinjaman-pegawai.destroy', $item) }}" method="POST" data-confirm="Hapus data pinjaman pegawai ini?" data-confirm-title="Hapus Pinjaman?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon" title="Hapus"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="text-center text-muted py-4">Belum ada pinjaman pegawai yang tercatat.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  <div class="modal fade" id="addPinjamanPegawaiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('pinjaman-pegawai.store') }}" method="POST">
          @csrf
          <div class="modal-header"><h5 class="modal-title">Catat Pinjaman Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <div class="mb-2">
              <label class="form-label">Pegawai</label>
              <select name="pegawai_id" class="form-select form-select-sm select2" required>
                <option value="">-- Pilih Pegawai --</option>
                @foreach ($pegawais as $pg)<option value="{{ $pg->id }}">{{ $pg->nip ? $pg->nip.' - ' : '' }}{{ $pg->nama }}</option>@endforeach
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label">Jenis Pinjaman</label>
              <select name="jenis_pinjaman_id" class="form-select form-select-sm" required>
                @foreach ($jenisPinjamans as $jp)<option value="{{ $jp->id }}">{{ $jp->kode }} - {{ $jp->nama }}</option>@endforeach
              </select>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="form-label">Tanggal Pinjam</label><input type="date" name="tanggal_pinjam" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}" required></div>
              <div class="col-6"><label class="form-label">Mulai Potong (YYYY-MM)</label><input name="mulai_potong_periode" class="form-control form-control-sm" placeholder="2026-10" value="{{ now()->format('Y-m') }}"></div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="form-label">Pokok Pinjaman (Rp)</label><input type="number" name="pokok_pinjaman" class="form-control form-control-sm" min="1000" required></div>
              <div class="col-6"><label class="form-label">Tenor (Bulan)</label><input type="number" name="tenor_bulan" class="form-control form-control-sm" value="12" min="1" required></div>
            </div>
            <div class="mb-2"><label class="form-label">Cicilan per Bulan (opsional, otomatis Pokok Ã· Tenor)</label><input type="number" name="cicilan_per_bulan" class="form-control form-control-sm" min="1000"></div>
            <div class="mb-2"><label class="form-label">Catatan</label><input name="catatan" class="form-control form-control-sm"></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success btn-sm">Simpan Pinjaman</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
