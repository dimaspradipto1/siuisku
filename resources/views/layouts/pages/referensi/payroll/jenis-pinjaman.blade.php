@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Jenis Pinjaman</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Jenis Pinjaman</span>
          </nav>
        </div>
        @if ($canCreate)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPinjamanModal">
            <i class="fa-solid fa-plus me-1"></i>Tambah Jenis Pinjaman
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-sm">
              <thead class="table-light">
                <tr><th>Kode</th><th>Nama Jenis Pinjaman</th><th>Sumber Pinjaman</th><th class="text-center">Maks. Tenor</th><th class="text-end">Denda Keterlambatan</th><th>Status</th><th class="text-center">Aksi</th></tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td><code>{{ $item->kode }}</code></td>
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td>{{ $item->sumber_pinjaman ?: '-' }}</td>
                    <td class="text-center">{{ $item->maks_tenor_bulan ? $item->maks_tenor_bulan.' bln' : '-' }}</td>
                    <td class="text-end">
                      <div class="fw-semibold text-danger">Rp {{ number_format((int) ($item->denda_per_bulan ?? 100000), 0, ',', '.') }} / bln</div>
                      <div class="text-muted" style="font-size: 10.5px;">Jika lewat tanggal komitmen pembayaran</div>
                    </td>
                    <td><span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)<button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editJP{{ $item->id }}"><i class="fa-solid fa-pen"></i></button>@endif
                      @if ($canDelete)
                        <form action="{{ route('jenis-pinjaman.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus jenis pinjaman {{ $item->nama }}?" data-confirm-title="Hapus Data?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-3">Belum ada data jenis pinjaman.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($canUpdate)
    @foreach ($items as $item)
      <div class="modal fade" id="editJP{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('jenis-pinjaman.update', $item) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit Jenis Pinjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="row g-2 mb-2">
                  <div class="col-4"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" value="{{ $item->kode }}" required></div>
                  <div class="col-8"><label class="form-label">Nama</label><input name="nama" class="form-control form-control-sm" value="{{ $item->nama }}" required></div>
                </div>
                <div class="mb-2"><label class="form-label">Sumber Pinjaman</label><input name="sumber_pinjaman" class="form-control form-control-sm" value="{{ $item->sumber_pinjaman }}"></div>
                <div class="row g-2 mb-2">
                  <div class="col-6"><label class="form-label">Maks. Tenor (Bulan)</label><input type="number" name="maks_tenor_bulan" class="form-control form-control-sm" value="{{ $item->maks_tenor_bulan }}" min="1"></div>
                  <div class="col-6">
                    <label class="form-label">Denda / Bulan (Rp)</label>
                    <input type="number" name="denda_per_bulan" class="form-control form-control-sm" value="{{ (int) ($item->denda_per_bulan ?? 100000) }}" min="0" step="10000">
                    <div class="form-text" style="font-size: 10.5px;">Jika melewati tanggal komitmen pembayaran.</div>
                  </div>
                </div>
                <div class="mb-2"><label class="form-label">Keterangan</label><input name="keterangan" class="form-control form-control-sm" value="{{ $item->keterangan }}"></div>
                <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="jpAct{{ $item->id }}" @checked($item->is_active)><label class="form-check-label" for="jpAct{{ $item->id }}">Aktif</label></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endforeach
  @endif

  @if ($canCreate)
    <div class="modal fade" id="addPinjamanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('jenis-pinjaman.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Jenis Pinjaman</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="row g-2 mb-2">
                <div class="col-4"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" required></div>
                <div class="col-8"><label class="form-label">Nama Jenis Pinjaman</label><input name="nama" class="form-control form-control-sm" required></div>
              </div>
              <div class="mb-2"><label class="form-label">Sumber Pinjaman</label><input name="sumber_pinjaman" class="form-control form-control-sm" placeholder="Yayasan / Bank / Koperasi"></div>
              <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Maks. Tenor (Bulan)</label><input type="number" name="maks_tenor_bulan" class="form-control form-control-sm" min="1"></div>
                <div class="col-6">
                  <label class="form-label">Denda / Bulan (Rp)</label>
                  <input type="number" name="denda_per_bulan" class="form-control form-control-sm" value="100000" min="0" step="10000">
                  <div class="form-text" style="font-size: 10.5px;">Jika melewati tanggal komitmen pembayaran.</div>
                </div>
              </div>
              <div class="mb-2"><label class="form-label">Keterangan</label><input name="keterangan" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection
