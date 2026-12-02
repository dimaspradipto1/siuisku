@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">{{ $title }}</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Data Riwayat</span>
            <span class="breadcrumb-item active">{{ $title }}</span>
          </nav>
        </div>
      </div>

      <div class="card border-top border-success">
        <div class="card-body">
          @if (! $pegawai)
            <div class="alert alert-warning mb-0">Akun Anda belum tertaut ke data pegawai.</div>
          @else
            <div class="table-responsive">
              <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
                <thead class="table-light">
                  <tr><th>#</th><th>Uraian / Keterangan</th><th>Status Validasi</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                  @forelse ($rows as $idx => $row)
                    <tr>
                      <td>{{ $idx + 1 }}</td>
                      <td>
                        {{ $row->nama ?? $row->nama_instansi ?? $row->nama_diklat ?? $row->jenisRiwayat?->nama ?? $row->no_sk ?? 'Data Riwayat #'.$row->id }}
                      </td>
                      <td><span class="badge bg-info-subtle text-info">{{ ucfirst((string) ($row->status ?? 'tercatat')) }}</span></td>
                      <td>{{ $row->created_at?->format('d/m/Y') ?: '-' }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada catatan pada bagian <strong>{{ $title }}</strong>.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    </div>
  </main>
@endsection
