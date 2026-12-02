@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Sumber Dana (Pilihan Pembayaran)</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Sumber Dana</span>
          </nav>
        </div>
        @if ($canCreate)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addSumberDanaModal">
            <i class="fa-solid fa-plus me-1"></i>Tambah Sumber Dana
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-sm">
              <thead class="table-light">
                <tr><th>Kode</th><th>Nama Sumber Dana</th><th>Metode</th><th>Bank / Rekening</th><th>Atas Nama</th><th>Status</th><th class="text-center">Aksi</th></tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $item->kode }}</span></td>
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td>{{ \App\Models\SumberDana::METODE_LABELS[$item->metode_pembayaran] ?? $item->metode_pembayaran }}</td>
                    <td>{{ $item->nama_bank ?: '-' }}{{ $item->no_rekening ? ' ('.$item->no_rekening.')' : '' }}</td>
                    <td>{{ $item->atas_nama ?: '-' }}</td>
                    <td><span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)<button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editSD{{ $item->id }}"><i class="fa-solid fa-pen"></i></button>@endif
                      @if ($canDelete)
                        <form action="{{ route('sumber-dana.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus sumber dana {{ $item->nama }}?" data-confirm-title="Hapus Sumber Dana?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-3">Belum ada data sumber dana.</td></tr>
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
      <div class="modal fade" id="editSD{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('sumber-dana.update', $item) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit Sumber Dana</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="mb-2"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" value="{{ $item->kode }}" required></div>
                <div class="mb-2"><label class="form-label">Nama</label><input name="nama" class="form-control form-control-sm" value="{{ $item->nama }}" required></div>
                <div class="mb-2">
                  <label class="form-label">Metode Pembayaran</label>
                  <select name="metode_pembayaran" class="form-select form-select-sm" required>
                    @foreach (\App\Models\SumberDana::METODE_LABELS as $k => $v)<option value="{{ $k }}" @selected($item->metode_pembayaran === $k)>{{ $v }}</option>@endforeach
                  </select>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-6"><label class="form-label">Nama Bank</label><input name="nama_bank" class="form-control form-control-sm" value="{{ $item->nama_bank }}"></div>
                  <div class="col-6"><label class="form-label">No. Rekening</label><input name="no_rekening" class="form-control form-control-sm" value="{{ $item->no_rekening }}"></div>
                </div>
                <div class="mb-2"><label class="form-label">Atas Nama</label><input name="atas_nama" class="form-control form-control-sm" value="{{ $item->atas_nama }}"></div>
                <div class="mb-2"><label class="form-label">Keterangan</label><input name="keterangan" class="form-control form-control-sm" value="{{ $item->keterangan }}"></div>
                <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="sdAct{{ $item->id }}" @checked($item->is_active)><label class="form-check-label" for="sdAct{{ $item->id }}">Aktif</label></div>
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
    <div class="modal fade" id="addSumberDanaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('sumber-dana.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Sumber Dana</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="mb-2"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" required></div>
              <div class="mb-2"><label class="form-label">Nama Sumber Dana</label><input name="nama" class="form-control form-control-sm" required></div>
              <div class="mb-2">
                <label class="form-label">Metode Pembayaran</label>
                <select name="metode_pembayaran" class="form-select form-select-sm" required>
                  @foreach (\App\Models\SumberDana::METODE_LABELS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Nama Bank</label><input name="nama_bank" class="form-control form-control-sm"></div>
                <div class="col-6"><label class="form-label">No. Rekening</label><input name="no_rekening" class="form-control form-control-sm"></div>
              </div>
              <div class="mb-2"><label class="form-label">Atas Nama</label><input name="atas_nama" class="form-control form-control-sm"></div>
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
