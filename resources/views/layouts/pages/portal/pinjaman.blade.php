@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Pinjaman Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll Saya</span>
            <span class="breadcrumb-item active">Pinjaman Saya</span>
          </nav>
        </div>
      </div>

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Jenis Pinjaman</th><th>Tgl. Pinjam</th><th class="text-end">Pokok</th><th class="text-end">Cicilan / Bln</th><th class="text-end">Terbayar</th><th class="text-end">Sisa Pinjaman</th><th>Status</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td class="fw-semibold">{{ $item->jenisPinjaman?->nama ?: '-' }}</td>
                    <td>{{ $item->tanggal_pinjam?->format('d/m/Y') }}</td>
                    <td class="text-end">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end">Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }}</td>
                    <td class="text-end text-success">Rp {{ number_format($item->total_terbayar, 0, ',', '.') }}</td>
                    <td class="text-end fw-bold text-danger">Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $item->status === 'lunas' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' }}">{{ ucfirst($item->status) }}</span></td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-4">Anda tidak memiliki catatan pinjaman aktif.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
