@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
          <h1 class="page-title">Pusat Notifikasi</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item active">Notifikasi</span>
          </nav>
        </div>
        @if ($unreadCount > 0)
          <form action="{{ route('notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm">
              <i class="bi bi-check2-all me-1"></i>Tandai semua dibaca
            </button>
          </form>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="card">
        <div class="card-header d-flex align-items-center justify-content-between">
          <h5 class="card-title mb-0">Daftar Notifikasi</h5>
          <span class="badge bg-primary-subtle text-primary">{{ $unreadCount }} belum dibaca</span>
        </div>
        <div class="list-group list-group-flush">
          @forelse ($notifications as $item)
            <a href="{{ $item['url'] }}" class="list-group-item list-group-item-action d-flex align-items-start gap-3 py-3 {{ $item['unread'] ? 'bg-light' : '' }}">
              <div class="notification-icon {{ $item['type'] }} flex-shrink-0">
                <i class="bi {{ $item['icon'] }}"></i>
              </div>
              <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-center gap-2">
                  <strong class="text-body">{{ $item['title'] }}</strong>
                  <small class="text-muted text-nowrap">{{ $item['time'] }}</small>
                </div>
                <div class="small text-muted mt-1">{{ $item['text'] }}</div>
              </div>
              @if ($item['unread'])
                <span class="badge rounded-pill bg-primary align-self-center">Baru</span>
              @endif
            </a>
          @empty
            <div class="text-center text-muted py-5">
              <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
              Belum ada notifikasi terbaru.
            </div>
          @endforelse
        </div>
      </div>
    </div>
  </main>
@endsection
