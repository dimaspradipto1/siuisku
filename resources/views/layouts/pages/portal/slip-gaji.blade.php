@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Slip Gaji Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll Saya</span>
            <span class="breadcrumb-item active">Slip Gaji Saya</span>
          </nav>
        </div>
      </div>

      @if (! $pegawai)
        <div class="alert alert-warning">Akun Anda belum tertaut ke data pegawai.</div>
      @else
        <div class="card border-top border-success">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0">Riwayat Slip Gaji</h5>
            <span class="small text-muted">{{ $items->count() }} periode</span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-striped table-hover table-sm align-middle" style="font-size: 12px;">
                <thead class="table-light">
                  <tr>
                    <th>Periode</th>
                    <th>Cut-off</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Gaji Pokok</th>
                    <th class="text-end">Penghasilan Bruto</th>
                    <th class="text-end">BPJS</th>
                    <th class="text-end">PPh 21</th>
                    <th class="text-end">Total Potongan</th>
                    <th class="text-end">Take Home Pay</th>
                    <th class="text-center">Slip</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($items as $it)
                    @php
                      $bpjs = $it->iuran_jht + $it->iuran_jp + $it->iuran_bpjs_kes;
                      $isFinal = (bool) $it->periode?->isLocked();
                    @endphp
                    <tr>
                      <td class="fw-semibold">{{ $it->periode?->nama ?: '-' }}</td>
                      <td>{{ $it->periode?->tanggal_mulai?->format('d/m/Y') }} – {{ $it->periode?->tanggal_selesai?->format('d/m/Y') }}</td>
                      <td class="text-center">
                        @if ($isFinal)
                          <span class="badge bg-success-subtle text-success">Final</span>
                        @else
                          <span class="badge bg-warning-subtle text-warning">Simulasi (Belum Final)</span>
                        @endif
                      </td>
                      <td class="text-end">Rp {{ number_format($it->gaji_pokok, 0, ',', '.') }}</td>
                      <td class="text-end">Rp {{ number_format($it->penghasilan_bruto, 0, ',', '.') }}</td>
                      <td class="text-end text-danger">Rp {{ number_format($bpjs, 0, ',', '.') }}</td>
                      <td class="text-end text-danger">Rp {{ number_format($it->pph21, 0, ',', '.') }}</td>
                      <td class="text-end text-danger">Rp {{ number_format($it->total_potongan, 0, ',', '.') }}</td>
                      <td class="text-end fw-bold text-success">Rp {{ number_format($it->take_home_pay, 0, ',', '.') }}</td>
                      <td class="text-center">
                        @if ($isFinal)
                          <a href="{{ route('portal.slip-gaji.show', $it) }}" target="_blank" class="btn btn-info btn-sm text-white">
                            <i class="bi bi-printer me-1"></i>Lihat / Cetak
                          </a>
                        @else
                          <button type="button" class="btn btn-outline-secondary btn-sm" disabled title="Slip dapat dicetak setelah periode difinalisasi oleh Bagian Keuangan">
                            <i class="bi bi-lock me-1"></i>Menunggu Finalisasi
                          </button>
                        @endif
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada slip gaji yang diterbitkan.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection
