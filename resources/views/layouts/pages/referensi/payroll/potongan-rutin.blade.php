@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Potongan Rutin</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Potongan Rutin</span>
          </nav>
        </div>
        @if ($canCreate)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPotonganModal">
            <i class="fa-solid fa-plus me-1"></i>Tambah Potongan Rutin
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-sm">
              <thead class="table-light">
                <tr><th>Kode</th><th>Nama Potongan</th><th>Cakupan</th><th class="text-end">Nilai</th><th>Keterangan</th><th>Status</th><th class="text-center">Aksi</th></tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td><code>{{ $item->kode }}</code></td>
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td><span class="badge {{ $item->cakupan === 'semua_pegawai' ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-warning' }}">{{ $item->cakupan === 'semua_pegawai' ? 'Semua Pegawai' : 'Pegawai Tertentu' }}</span></td>
                    <td class="text-end">{{ $item->tipe_nilai === 'persentase' ? number_format($item->nilai, 2).'%' : 'Rp '.number_format($item->nilai, 0, ',', '.') }}</td>
                    <td>{{ $item->keterangan ?: '-' }}</td>
                    <td><span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)<button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editPR{{ $item->id }}"><i class="fa-solid fa-pen"></i></button>@endif
                      @if ($canDelete)
                        <form action="{{ route('potongan-rutin.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus potongan {{ $item->nama }}?" data-confirm-title="Hapus Data?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-3">Belum ada potongan rutin.</td></tr>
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
      <div class="modal fade" id="editPR{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('potongan-rutin.update', $item) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit Potongan Rutin</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="row g-2 mb-2">
                  <div class="col-4"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" value="{{ $item->kode }}" required></div>
                  <div class="col-8"><label class="form-label">Nama</label><input name="nama" class="form-control form-control-sm" value="{{ $item->nama }}" required></div>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-6"><label class="form-label">Cakupan</label><select name="cakupan" class="form-select form-select-sm"><option value="semua_pegawai" @selected($item->cakupan==='semua_pegawai')>Semua Pegawai</option><option value="tertentu" @selected($item->cakupan==='tertentu')>Pegawai Tertentu</option></select></div>
                  <div class="col-6"><label class="form-label">Tipe Nilai</label><select name="tipe_nilai" class="form-select form-select-sm"><option value="nominal" @selected($item->tipe_nilai==='nominal')>Nominal (Rp)</option><option value="persentase" @selected($item->tipe_nilai==='persentase')>Persentase (%)</option></select></div>
                </div>
                <div class="mb-2"><label class="form-label">Nilai</label><input type="number" step="0.01" name="nilai" class="form-control form-control-sm" value="{{ $item->nilai }}" min="0" required></div>
                <div class="mb-2"><label class="form-label">Keterangan</label><input name="keterangan" class="form-control form-control-sm" value="{{ $item->keterangan }}"></div>
                <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="prAct{{ $item->id }}" @checked($item->is_active)><label class="form-check-label" for="prAct{{ $item->id }}">Aktif</label></div>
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
    <div class="modal fade" id="addPotonganModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('potongan-rutin.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Potongan Rutin</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="row g-2 mb-2">
                <div class="col-4"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" required></div>
                <div class="col-8"><label class="form-label">Nama Potongan</label><input name="nama" class="form-control form-control-sm" required></div>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Cakupan</label><select name="cakupan" class="form-select form-select-sm"><option value="semua_pegawai">Semua Pegawai</option><option value="tertentu">Pegawai Tertentu</option></select></div>
                <div class="col-6"><label class="form-label">Tipe Nilai</label><select name="tipe_nilai" class="form-select form-select-sm"><option value="nominal">Nominal (Rp)</option><option value="persentase">Persentase (%)</option></select></div>
              </div>
              <div class="mb-2"><label class="form-label">Nilai</label><input type="number" step="0.01" name="nilai" class="form-control form-control-sm" value="0" min="0" required></div>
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
