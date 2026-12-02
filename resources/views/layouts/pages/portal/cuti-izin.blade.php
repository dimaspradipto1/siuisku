@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Pengajuan {{ ucfirst($tipe) }} Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Pengajuan {{ ucfirst($tipe) }}</span>
          </nav>
        </div>
        @if ($pegawai)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPengajuanModal">
            <i class="fa-solid fa-plus me-1"></i>Ajukan {{ ucfirst($tipe) }}
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr><th>Jenis {{ ucfirst($tipe) }}</th><th>Tanggal</th><th>Alasan</th><th>Status</th></tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td class="fw-semibold">{{ $tipe === 'cuti' ? ($item->jenisCuti?->nama ?: '-') : ($item->jenisIzin?->nama ?: '-') }}</td>
                    <td>{{ $item->tanggal_mulai?->format('d/m/Y') }} – {{ $item->tanggal_selesai?->format('d/m/Y') }}</td>
                    <td>{{ $item->alasan ?: '-' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ ucfirst($item->status) }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="text-center text-muted py-4">Belum ada pengajuan {{ $tipe }}.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($pegawai)
    <div class="modal fade" id="addPengajuanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ $tipe === 'cuti' ? route('portal.cuti.store') : route('portal.izin.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Ajukan {{ ucfirst($tipe) }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="mb-2">
                <label class="form-label">Jenis {{ ucfirst($tipe) }}</label>
                <select name="{{ $tipe === 'cuti' ? 'jenis_cuti_id' : 'jenis_izin_id' }}" class="form-select form-select-sm" required>
                  @foreach ($jenisOptions as $opt)<option value="{{ $opt->id }}">{{ $opt->nama }}</option>@endforeach
                </select>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Tanggal Mulai</label><input type="date" name="tanggal_mulai" class="form-control form-control-sm" required></div>
                <div class="col-6"><label class="form-label">Tanggal Selesai</label><input type="date" name="tanggal_selesai" class="form-control form-control-sm" required></div>
              </div>
              <div class="mb-2"><label class="form-label">Alasan</label><textarea name="alasan" class="form-control form-control-sm" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm">Kirim Pengajuan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection
