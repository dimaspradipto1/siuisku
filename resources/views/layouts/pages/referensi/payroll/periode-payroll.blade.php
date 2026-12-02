@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Periode Payroll (Cut-off {{ $cutoffTanggal }} ke {{ $cutoffTanggal }})</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Periode Payroll</span>
          </nav>
        </div>
        @if ($canCreate)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPeriodeModal">
            <i class="fa-solid fa-plus me-1"></i>Buat Periode Baru
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if (session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-sm">
              <thead class="table-light">
                <tr>
                  <th>Kode</th>
                  <th>Nama Periode</th>
                  <th>Cut-off Presensi</th>
                  <th>Tgl. Bayar</th>
                  <th>Sumber Dana</th>
                  <th>Status</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td><span class="badge bg-dark-subtle text-dark">{{ $item->kode }}</span></td>
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td>{{ $item->tanggal_mulai->format('d/m/Y') }} – {{ $item->tanggal_selesai->format('d/m/Y') }}</td>
                    <td>{{ $item->tanggal_bayar?->format('d/m/Y') ?: '-' }}</td>
                    <td>{{ $item->sumberDana?->nama ?: '-' }}</td>
                    <td>
                      <span class="badge {{ \App\Models\PeriodePayroll::STATUS_BADGES[$item->status] ?? 'bg-secondary' }}">
                        {{ \App\Models\PeriodePayroll::STATUS_LABELS[$item->status] ?? $item->status }}
                      </span>
                    </td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)
                        <button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editPeriode{{ $item->id }}"><i class="fa-solid fa-pen"></i></button>
                      @endif
                      @if ($canDelete && ! $item->isLocked())
                        <form action="{{ route('periode-payroll.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus periode {{ $item->nama }}?')">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>

                  @if ($canUpdate)
                    <div class="modal fade" id="editPeriode{{ $item->id }}" tabindex="-1">
                      <div class="modal-dialog">
                        <form class="modal-content" action="{{ route('periode-payroll.update', $item) }}" method="POST">
                          @csrf @method('PUT')
                          <div class="modal-header"><h5 class="modal-title">Edit Periode {{ $item->kode }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                          <div class="modal-body">
                            <div class="mb-2"><label class="form-label">Nama Periode</label><input name="nama" class="form-control form-control-sm" value="{{ $item->nama }}" required></div>
                            <div class="row g-2 mb-2">
                              <div class="col-6"><label class="form-label">Cut-off Mulai</label><input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="{{ $item->tanggal_mulai->format('Y-m-d') }}" required></div>
                              <div class="col-6"><label class="form-label">Cut-off Selesai</label><input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="{{ $item->tanggal_selesai->format('Y-m-d') }}" required></div>
                            </div>
                            <div class="mb-2"><label class="form-label">Tanggal Bayar</label><input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="{{ $item->tanggal_bayar?->format('Y-m-d') }}"></div>
                            <div class="mb-2">
                              <label class="form-label">Sumber Dana</label>
                              <select name="sumber_dana_id" class="form-select form-select-sm">
                                <option value="">-- Pilih Sumber Dana --</option>
                                @foreach ($sumberDanas as $sd)<option value="{{ $sd->id }}" @selected($item->sumber_dana_id === $sd->id)>{{ $sd->kode }} - {{ $sd->nama }}</option>@endforeach
                              </select>
                            </div>
                            <div class="mb-2">
                              <label class="form-label">Status Siklus</label>
                              <select name="status" class="form-select form-select-sm" required>
                                @foreach (\App\Models\PeriodePayroll::STATUS_LABELS as $val => $lbl)<option value="{{ $val }}" @selected($item->status === $val)>{{ $lbl }}</option>@endforeach
                              </select>
                            </div>
                            <div class="mb-2"><label class="form-label">Catatan</label><textarea name="catatan" class="form-control form-control-sm" rows="2">{{ $item->catatan }}</textarea></div>
                          </div>
                          <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan</button></div>
                        </form>
                      </div>
                    </div>
                  @endif
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-3">Belum ada periode payroll.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($canCreate)
    <div class="modal fade" id="addPeriodeModal" tabindex="-1">
      <div class="modal-dialog">
        <form class="modal-content" action="{{ route('periode-payroll.store') }}" method="POST">
          @csrf
          <div class="modal-header"><h5 class="modal-title">Buat Periode Payroll (Otomatis 25 ke 25)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <div class="row g-2 mb-2">
              <div class="col-6">
                <label class="form-label">Bulan</label>
                <select name="bulan" class="form-select form-select-sm" required>
                  @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" @selected($m === (int) now()->month)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                  @endfor
                </select>
              </div>
              <div class="col-6"><label class="form-label">Tahun</label><input type="number" name="tahun" class="form-control form-control-sm" value="{{ now()->year }}" min="2020" max="2100" required></div>
            </div>
            <div class="mb-2"><label class="form-label">Nama Periode (opsional, otomatis terisi)</label><input name="nama" class="form-control form-control-sm" placeholder="Contoh: Payroll Januari 2027"></div>
            <div class="mb-2">
              <label class="form-label">Sumber Dana Default</label>
              <select name="sumber_dana_id" class="form-select form-select-sm">
                <option value="">-- Pilih Sumber Dana --</option>
                @foreach ($sumberDanas as $sd)<option value="{{ $sd->id }}">{{ $sd->kode }} - {{ $sd->nama }}</option>@endforeach
              </select>
            </div>
            <div class="mb-2"><label class="form-label">Catatan</label><textarea name="catatan" class="form-control form-control-sm" rows="2"></textarea></div>
            <small class="text-muted">Tanggal cut-off otomatis diset dari tanggal {{ $cutoffTanggal }} bulan sebelumnya s.d. tanggal {{ $cutoffTanggal }} bulan berjalan.</small>
          </div>
          <div class="modal-footer"><button type="submit" class="btn btn-success btn-sm">Buat Periode</button></div>
        </form>
      </div>
    </div>
  @endif
@endsection
