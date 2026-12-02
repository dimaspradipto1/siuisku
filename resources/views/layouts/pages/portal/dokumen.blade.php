@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Dokumen Internal</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Dokumen Internal</span>
          </nav>
        </div>
      </div>

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr><th>No. Dokumen</th><th>Nama / Perihal</th><th>Tanggal</th></tr>
              </thead>
              <tbody>
                @forelse ($items as $doc)
                  <tr>
                    <td>{{ $doc->no_dokumen ?? '-' }}</td>
                    <td class="fw-semibold">{{ $doc->nama_dokumen ?? $doc->judul ?? '-' }}</td>
                    <td>{{ $doc->created_at?->format('d/m/Y') ?: '-' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="3" class="text-center text-muted py-4">Belum ada dokumen internal.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
