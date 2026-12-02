@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">{{ $mode === 'kegiatan' ? 'Kegiatan Harian' : 'Riwayat Kehadiran' }}</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">{{ $mode === 'kegiatan' ? 'Kegiatan Harian' : 'Riwayat Kehadiran' }}</span>
          </nav>
        </div>
      </div>

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <form method="GET" action="{{ route('portal.kehadiran') }}" class="d-flex gap-2">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <select name="bulan" class="form-select form-select-sm" style="width: 150px;">
              @for ($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" @selected($m === $bulan)>{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
              @endfor
            </select>
            <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm" style="width: 95px;">
            <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
          </form>
          <span class="small text-muted">Total {{ $presensis->count() }} catatan</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr><th>Tanggal</th><th>Status Kehadiran</th><th>Jam Datang</th><th>Jam Pulang</th><th>Keterangan / Kegiatan</th></tr>
              </thead>
              <tbody>
                @forelse ($presensis as $row)
                  <tr>
                    <td>{{ $row->tanggal?->format('d/m/Y') ?: '-' }}</td>
                    <td><span class="badge bg-info-subtle text-info">{{ $row->jenisKehadiran?->nama ?: 'Hadir' }}</span></td>
                    <td>{{ $row->jam_datang ?: '-' }}</td>
                    <td>{{ $row->jam_pulang ?: '-' }}</td>
                    <td>{{ $row->keterangan ?: '-' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data kehadiran pada periode ini.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
