@extends('layouts.dashboard.template')

@section('content')
  <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h1 class="page-title">Insentif Panitia Saya</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
          <li class="breadcrumb-item">Operasional</li>
          <li class="breadcrumb-item">Payroll Saya</li>
          <li class="breadcrumb-item active">Insentif Saya</li>
        </ol>
      </nav>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-primary">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Jumlah Kegiatan</div>
          <div class="fs-5 fw-bold text-primary">{{ number_format($summary['count'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-info">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Total Insentif Bruto</div>
          <div class="fs-6 fw-bold text-info">Rp {{ number_format($summary['bruto'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-warning">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Potongan Pinjaman (≤ 50%)</div>
          <div class="fs-6 fw-bold text-warning">Rp {{ number_format($summary['potongan'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-success">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Total Bersih Diterima</div>
          <div class="fs-6 fw-bold text-success">Rp {{ number_format($summary['bersih'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
          <thead class="table-light">
            <tr>
              <th>Tanggal / Periode</th>
              <th>Kegiatan &amp; Jabatan Panitia</th>
              <th class="text-end">Insentif Bruto</th>
              <th class="text-end">Potongan Pinjaman</th>
              <th class="text-end">Bersih Diterima</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($items as $item)
              <tr>
                <td>
                  <div class="fw-semibold">{{ $item->tanggal_cair?->format('d/m/Y') }}</div>
                  <div class="text-muted" style="font-size:11px;">{{ $item->periode_kode }}</div>
                </td>
                <td>
                  <div class="fw-semibold">{{ $item->nama_kegiatan }}</div>
                  @if ($item->jabatan_panitia)
                    <div class="text-muted" style="font-size:11px;">{{ $item->jabatan_panitia }}</div>
                  @endif
                </td>
                <td class="text-end">Rp {{ number_format($item->nominal_bruto, 0, ',', '.') }}</td>
                <td class="text-end">
                  @if ($item->potongan_pinjaman > 0)
                    <div class="fw-semibold text-warning">- Rp {{ number_format($item->potongan_pinjaman, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size:10.5px;">
                      {{ number_format($item->persen_potongan_pinjaman, 0) }}% • {{ $item->pinjamanPegawai?->jenisPinjaman?->nama ?? 'Pinjaman' }}
                    </div>
                  @else
                    <span class="text-muted">Rp 0</span>
                  @endif
                </td>
                <td class="text-end fw-bold text-success">Rp {{ number_format($item->nominal_bersih, 0, ',', '.') }}</td>
                <td>
                  @if ($item->status === 'dicairkan')
                    <span class="badge bg-success-subtle text-success">Dicairkan</span>
                  @else
                    <span class="badge bg-secondary-subtle text-secondary">Draft</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center text-muted py-4">Belum ada catatan insentif panitia yang diterima.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection
