@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Komponen Gaji</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Komponen Gaji</span>
          </nav>
        </div>
        @if ($canCreate)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addKomponenModal">
            <i class="fa-solid fa-plus me-1"></i>Tambah Komponen
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-sm" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Kode</th><th>Nama Komponen</th><th>Jenis</th><th>Sifat</th><th>Metode Hitung</th><th class="text-end">Nilai Default</th><th class="text-center">PPh 21</th><th class="text-center">Basis BPJS</th><th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td><code>{{ $item->kode }}</code></td>
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td><span class="badge {{ $item->jenis === 'pendapatan' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ ucfirst($item->jenis) }}</span></td>
                    <td>{{ ucfirst($item->sifat) }}</td>
                    <td>{{ \App\Models\KomponenGaji::METODE_LABELS[$item->metode_hitung] ?? $item->metode_hitung }}</td>
                    <td class="text-end">
                      @if ($item->metode_hitung === 'persentase' || ($item->metode_hitung === 'rumus_sistem' && $item->nilai_default > 0 && $item->nilai_default <= 100))
                        {{ rtrim(rtrim(number_format($item->nilai_default, 2, ',', '.'), '0'), ',') }}%
                      @elseif ($item->nilai_default > 0)
                        Rp {{ number_format($item->nilai_default, 0, ',', '.') }}
                      @else
                        -
                      @endif
                    </td>
                    <td class="text-center">{!! $item->kena_pajak ? '<i class="bi bi-check-circle-fill text-success"></i>' : '-' !!}</td>
                    <td class="text-center">{!! $item->masuk_bpjs ? '<i class="bi bi-check-circle-fill text-primary"></i>' : '-' !!}</td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)<button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editKG{{ $item->id }}"><i class="fa-solid fa-pen"></i></button>@endif
                      @if ($canDelete)
                        <form action="{{ route('komponen-gaji.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus komponen {{ $item->nama }}?" data-confirm-title="Hapus Data?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="9" class="text-center text-muted py-3">Belum ada komponen gaji.</td></tr>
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
      <div class="modal fade" id="editKG{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('komponen-gaji.update', $item) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit Komponen Gaji</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="row g-2 mb-2">
                  <div class="col-4"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" value="{{ $item->kode }}" required></div>
                  <div class="col-8"><label class="form-label">Nama</label><input name="nama" class="form-control form-control-sm" value="{{ $item->nama }}" required></div>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-6"><label class="form-label">Jenis</label><select name="jenis" class="form-select form-select-sm"><option value="pendapatan" @selected($item->jenis==='pendapatan')>Pendapatan</option><option value="potongan" @selected($item->jenis==='potongan')>Potongan</option></select></div>
                  <div class="col-6"><label class="form-label">Sifat</label><select name="sifat" class="form-select form-select-sm"><option value="tetap" @selected($item->sifat==='tetap')>Tetap</option><option value="variabel" @selected($item->sifat==='variabel')>Variabel</option></select></div>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-6">
                    <label class="form-label">Metode Hitung</label>
                    <select name="metode_hitung" class="form-select form-select-sm">
                      @foreach (\App\Models\KomponenGaji::METODE_LABELS as $k => $v)<option value="{{ $k }}" @selected($item->metode_hitung===$k)>{{ $v }}</option>@endforeach
                    </select>
                  </div>
                  <div class="col-6"><label class="form-label">Nilai Default</label><input type="number" step="0.01" name="nilai_default" class="form-control form-control-sm" value="{{ $item->nilai_default }}"></div>
                </div>
                <div class="d-flex gap-3 mt-2">
                  <div class="form-check"><input type="checkbox" name="kena_pajak" value="1" class="form-check-input" id="kp{{ $item->id }}" @checked($item->kena_pajak)><label class="form-check-label" for="kp{{ $item->id }}">Kena PPh 21</label></div>
                  <div class="form-check"><input type="checkbox" name="masuk_bpjs" value="1" class="form-check-input" id="bp{{ $item->id }}" @checked($item->masuk_bpjs)><label class="form-check-label" for="bp{{ $item->id }}">Basis BPJS</label></div>
                  <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="ka{{ $item->id }}" @checked($item->is_active)><label class="form-check-label" for="ka{{ $item->id }}">Aktif</label></div>
                </div>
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
    <div class="modal fade" id="addKomponenModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('komponen-gaji.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Komponen Gaji</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="row g-2 mb-2">
                <div class="col-4"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" required></div>
                <div class="col-8"><label class="form-label">Nama Komponen</label><input name="nama" class="form-control form-control-sm" required></div>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Jenis</label><select name="jenis" class="form-select form-select-sm"><option value="pendapatan">Pendapatan</option><option value="potongan">Potongan</option></select></div>
                <div class="col-6"><label class="form-label">Sifat</label><select name="sifat" class="form-select form-select-sm"><option value="tetap">Tetap</option><option value="variabel">Variabel</option></select></div>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6">
                  <label class="form-label">Metode Hitung</label>
                  <select name="metode_hitung" class="form-select form-select-sm">
                    @foreach (\App\Models\KomponenGaji::METODE_LABELS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                  </select>
                </div>
                <div class="col-6"><label class="form-label">Nilai Default</label><input type="number" step="0.01" name="nilai_default" class="form-control form-control-sm" value="0"></div>
              </div>
              <div class="d-flex gap-3 mt-2">
                <div class="form-check"><input type="checkbox" name="kena_pajak" value="1" class="form-check-input" id="addKp" checked><label class="form-check-label" for="addKp">Kena PPh 21</label></div>
                <div class="form-check"><input type="checkbox" name="masuk_bpjs" value="1" class="form-check-input" id="addBp"><label class="form-check-label" for="addBp">Basis BPJS</label></div>
              </div>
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
