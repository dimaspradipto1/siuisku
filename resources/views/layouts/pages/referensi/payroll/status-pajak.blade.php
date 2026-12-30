@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Status Pajak (PTKP &amp; TER)</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Status Pajak</span>
          </nav>
        </div>
        @if ($canCreate)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addStatusPajakModal">
            <i class="fa-solid fa-plus me-1"></i>Tambah Status Pajak
          </button>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
      @endif

      <div class="card border-top border-success mb-3">
        <div class="card-header"><h5 class="card-title mb-0">Daftar Status PTKP &amp; Kategori TER (PP 58/2023)</h5></div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-sm">
              <thead class="table-light">
                <tr>
                  <th>Kode</th>
                  <th>Nama Status</th>
                  <th class="text-center">Kategori TER</th>
                  <th class="text-end">PTKP Tahunan</th>
                  <th>Status</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $item->kode }}</span></td>
                    <td>{{ $item->nama }}</td>
                    <td class="text-center"><span class="badge bg-info-subtle text-info">Kategori {{ $item->kategori_ter }}</span></td>
                    <td class="text-end">Rp {{ number_format($item->ptkp_tahunan, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)
                        <button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editStatusPajak{{ $item->id }}"><i class="fa-solid fa-pen"></i></button>
                      @endif
                      @if ($canDelete)
                        <form action="{{ route('status-pajak.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus status pajak {{ $item->kode }}?" data-confirm-title="Hapus Status Pajak?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="6" class="text-center text-muted py-3">Belum ada data status pajak.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">Referensi Tarif Efektif Rata-rata (TER) Bulanan PP 58/2023</h5>
          <span class="small text-muted">Januari s/d November (Desember memakai Pasal 17 UU PPh)</span>
        </div>
        <div class="card-body">
          <ul class="nav nav-tabs mb-3" role="tablist">
            @foreach (['A' => 'TER A (TK/0, TK/1, K/0)', 'B' => 'TER B (TK/2, TK/3, K/1, K/2)', 'C' => 'TER C (K/3)'] as $kat => $label)
              <li class="nav-item"><button class="nav-link {{ $kat === 'A' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#terTab{{ $kat }}" type="button">{{ $label }}</button></li>
            @endforeach
          </ul>
          <div class="tab-content">
            @foreach (['A', 'B', 'C'] as $kat)
              <div class="tab-pane fade {{ $kat === 'A' ? 'show active' : '' }}" id="terTab{{ $kat }}">
                <div class="table-responsive" style="max-height: 320px;">
                  <table class="table table-sm table-bordered mb-0" style="font-size: 12px;">
                    <thead class="table-light sticky-top"><tr><th>Bruto Bulanan Mulai Dari</th><th>Sampai Dengan</th><th class="text-end">Tarif (%)</th></tr></thead>
                    <tbody>
                      @foreach ($terByKategori->get($kat, collect()) as $row)
                        <tr>
                          <td>Rp {{ number_format($row->batas_bawah, 0, ',', '.') }}</td>
                          <td>{{ $row->batas_atas ? 'Rp '.number_format($row->batas_atas, 0, ',', '.') : 'Ke atas' }}</td>
                          <td class="text-end fw-semibold">{{ number_format($row->tarif_persen, 2) }}%</td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($canUpdate)
    @foreach ($items as $item)
      <div class="modal fade" id="editStatusPajak{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('status-pajak.update', $item) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit Status Pajak</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="mb-2"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" value="{{ $item->kode }}" required></div>
                <div class="mb-2"><label class="form-label">Nama</label><input name="nama" class="form-control form-control-sm" value="{{ $item->nama }}" required></div>
                <div class="mb-2">
                  <label class="form-label">Kategori TER</label>
                  <select name="kategori_ter" class="form-select form-select-sm" required>
                    @foreach (['A', 'B', 'C'] as $k)<option value="{{ $k }}" @selected($item->kategori_ter === $k)>Kategori {{ $k }}</option>@endforeach
                  </select>
                </div>
                <div class="mb-2"><label class="form-label">PTKP Tahunan (Rp)</label><input type="number" name="ptkp_tahunan" class="form-control form-control-sm" value="{{ $item->ptkp_tahunan }}" min="0" required></div>
                <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="act{{ $item->id }}" @checked($item->is_active)><label class="form-check-label" for="act{{ $item->id }}">Aktif</label></div>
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
    <div class="modal fade" id="addStatusPajakModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('status-pajak.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Status Pajak</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="mb-2"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" placeholder="Contoh: K/3" required></div>
              <div class="mb-2"><label class="form-label">Nama</label><input name="nama" class="form-control form-control-sm" placeholder="Kawin, 3 Tanggungan" required></div>
              <div class="mb-2">
                <label class="form-label">Kategori TER</label>
                <select name="kategori_ter" class="form-select form-select-sm" required>
                  <option value="A">Kategori A</option><option value="B">Kategori B</option><option value="C">Kategori C</option>
                </select>
              </div>
              <div class="mb-2"><label class="form-label">PTKP Tahunan (Rp)</label><input type="number" name="ptkp_tahunan" class="form-control form-control-sm" value="54000000" min="0" required></div>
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
