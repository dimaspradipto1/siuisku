@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Hasil Pencarian</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item active">Pencarian</span>
          </nav>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-body">
          <form action="{{ route('global-search.index') }}" method="GET" class="d-flex gap-2">
            <input
              type="search"
              name="q"
              value="{{ $query }}"
              class="form-control"
              placeholder="Cari menu, pegawai (NIP/NIDN/Nama), unit kerja, atau pengguna..."
              autofocus
            >
            <button type="submit" class="btn btn-primary text-nowrap">
              <i class="bi bi-search me-1"></i>Cari
            </button>
          </form>
          @if ($query !== '')
            <div class="small text-muted mt-2">
              Ditemukan <strong>{{ $totalResults }}</strong> hasil untuk kata kunci <strong>"{{ $query }}"</strong>.
            </div>
          @endif
        </div>
      </div>

      @if ($query === '')
        <div class="card">
          <div class="card-body text-center text-muted py-5">
            <i class="bi bi-search fs-2 d-block mb-2"></i>
            Ketik kata kunci untuk mencari menu, data pegawai, unit kerja, atau pengguna.
          </div>
        </div>
      @elseif ($totalResults === 0)
        <div class="card">
          <div class="card-body text-center text-muted py-5">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
            Tidak ada hasil yang cocok untuk <strong>"{{ $query }}"</strong>.
          </div>
        </div>
      @else
        <div class="row g-3">
          @if ($menus->isNotEmpty())
            <div class="col-12 col-lg-6">
              <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h5 class="card-title mb-0"><i class="bi bi-compass me-2"></i>Menu & Halaman</h5>
                  <span class="badge bg-primary-subtle text-primary">{{ $menus->count() }}</span>
                </div>
                <div class="list-group list-group-flush">
                  @foreach ($menus as $menu)
                    <a href="{{ $menu['url'] }}" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                      <i class="bi {{ $menu['icon'] }} text-primary"></i>
                      <div>
                        <div class="fw-semibold">{{ $menu['title'] }}</div>
                        <div class="small text-muted">{{ $menu['category'] }}</div>
                      </div>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          @endif

          @if ($pegawais->isNotEmpty())
            <div class="col-12 col-lg-6">
              <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h5 class="card-title mb-0"><i class="bi bi-people me-2"></i>Data Pegawai</h5>
                  <span class="badge bg-success-subtle text-success">{{ $pegawais->count() }}</span>
                </div>
                <div class="list-group list-group-flush">
                  @foreach ($pegawais as $pegawai)
                    @php
                      $fullName = trim(($pegawai->gelar_depan ? $pegawai->gelar_depan.' ' : '').$pegawai->nama.($pegawai->gelar_belakang ? ', '.$pegawai->gelar_belakang : ''));
                    @endphp
                    <a href="{{ route('pegawai.show', $pegawai) }}" class="list-group-item list-group-item-action">
                      <div class="fw-semibold">{{ $fullName }}</div>
                      <div class="small text-muted">
                        NIP: {{ $pegawai->nip ?: '-' }}
                        @if ($pegawai->unitKerja?->nama)
                          • {{ $pegawai->unitKerja->nama }}
                        @endif
                        @if ($pegawai->statusAktif?->nama)
                          • {{ $pegawai->statusAktif->nama }}
                        @endif
                      </div>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          @endif

          @if ($unitKerjas->isNotEmpty())
            <div class="col-12 col-lg-6">
              <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h5 class="card-title mb-0"><i class="bi bi-building me-2"></i>Unit Kerja</h5>
                  <span class="badge bg-info-subtle text-info">{{ $unitKerjas->count() }}</span>
                </div>
                <div class="list-group list-group-flush">
                  @foreach ($unitKerjas as $unit)
                    <a href="{{ route('pegawai.index', ['unit_kerja_id' => $unit->id]) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                      <span>{{ $unit->nama }}</span>
                      <span class="badge bg-light text-dark border">{{ $unit->kode }}</span>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          @endif

          @if ($users->isNotEmpty())
            <div class="col-12 col-lg-6">
              <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                  <h5 class="card-title mb-0"><i class="bi bi-person-gear me-2"></i>Pengguna</h5>
                  <span class="badge bg-warning-subtle text-warning">{{ $users->count() }}</span>
                </div>
                <div class="list-group list-group-flush">
                  @foreach ($users as $usr)
                    <a href="{{ route('users.index') }}" class="list-group-item list-group-item-action">
                      <div class="fw-semibold">{{ $usr->name }}</div>
                      <div class="small text-muted">{{ $usr->username }} • {{ $usr->email }}</div>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          @endif
        </div>
      @endif
    </div>
  </main>
@endsection
