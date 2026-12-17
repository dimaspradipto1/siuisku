@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h1 class="page-title">Insentif Panitia Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll Saya</span>
            <span class="breadcrumb-item active">Insentif Saya</span>
          </nav>
        </div>
        <a href="{{ route('portal.pinjaman') }}" class="btn btn-outline-primary btn-sm">
          <i class="bi bi-cash-coin me-1"></i>Lihat Pinjaman Saya
        </a>
      </div>

      {{-- KPI Summary Cards --}}
      <div class="row g-3 mb-3">
        <div class="col-xl-3 col-sm-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: .4px;">Jumlah Kegiatan</div>
                <div class="fs-4 fw-bold mt-1">{{ number_format($summary['count'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Total kepanitiaan tercatat</div>
              </div>
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="bi bi-award"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: .4px;">Total Insentif Bruto</div>
                <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($summary['bruto'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Sebelum potongan pinjaman</div>
              </div>
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-info-subtle text-info" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="bi bi-wallet2"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: .4px;">Potongan Pinjaman</div>
                <div class="fs-5 fw-bold text-warning mt-1">Rp {{ number_format($summary['potongan'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Maks. 50% dari insentif</div>
              </div>
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-warning-subtle text-warning" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="bi bi-percent"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: .4px;">Total Bersih Diterima</div>
                <div class="fs-5 fw-bold text-success mt-1">Rp {{ number_format($summary['bersih'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Nilai bersih masuk rekening</div>
              </div>
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="bi bi-check2-circle"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- Data Table Card --}}
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <h6 class="mb-0 fw-bold">Riwayat Penerimaan Insentif Panitia</h6>
            <small class="text-muted">Rincian insentif kegiatan kepanitiaan beserta potongan otomatis pinjaman (maks. 50%) bila ada.</small>
          </div>
          @if (! empty($activeYears))
            <form method="GET" action="{{ route('portal.insentif') }}" class="d-flex align-items-center gap-2">
              <label for="staffInsentifTahun" class="small text-muted mb-0 text-nowrap">Filter Tahun:</label>
              <select name="tahun" id="staffInsentifTahun" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                @if (count($activeYears) > 1)
                  <option value="all" @selected($selectedTahun === 'all')>Semua Tahun Aktif</option>
                @endif
                @foreach ($activeYears as $yr)
                  <option value="{{ $yr }}" @selected((string) $selectedTahun === (string) $yr)>Tahun {{ $yr }}</option>
                @endforeach
              </select>
            </form>
          @endif
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th class="ps-3">Tanggal / Periode</th>
                  <th>Kegiatan &amp; Jabatan Panitia</th>
                  <th class="text-end">Insentif Bruto</th>
                  <th class="text-end">Potongan Pinjaman</th>
                  <th class="text-end">Bersih Diterima</th>
                  <th class="text-center pe-3">Status</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td class="ps-3">
                      <div class="fw-semibold">{{ $item->tanggal_cair?->format('d M Y') }}</div>
                      <div class="text-muted" style="font-size: 11px;">Periode {{ $item->periode_kode }}</div>
                    </td>
                    <td>
                      <div class="fw-semibold">{{ $item->nama_kegiatan }}</div>
                      @if ($item->jabatan_panitia)
                        <div class="text-muted" style="font-size: 11px;"><i class="bi bi-person-badge me-1"></i>{{ $item->jabatan_panitia }}</div>
                      @endif
                      @if ($item->catatan)
                        <div class="text-muted fst-italic" style="font-size: 11px;">{{ $item->catatan }}</div>
                      @endif
                    </td>
                    <td class="text-end fw-medium">Rp {{ number_format($item->nominal_bruto, 0, ',', '.') }}</td>
                    <td class="text-end">
                      @if ($item->potongan_pinjaman > 0)
                        <div class="fw-semibold text-warning">- Rp {{ number_format($item->potongan_pinjaman, 0, ',', '.') }}</div>
                        <div class="text-muted" style="font-size: 10.5px;">
                          {{ number_format($item->persen_potongan_pinjaman, 0) }}% • {{ $item->pinjamanPegawai?->jenisPinjaman?->nama ?? 'Pinjaman' }}
                        </div>
                      @else
                        <span class="text-muted">Rp 0</span>
                      @endif
                    </td>
                    <td class="text-end fw-bold text-success">Rp {{ number_format($item->nominal_bersih, 0, ',', '.') }}</td>
                    <td class="text-center pe-3">
                      @if ($item->status === 'dicairkan')
                        <span class="badge rounded-pill bg-success-subtle text-success px-2 py-1"><i class="bi bi-check-circle me-1"></i>Dicairkan</span>
                      @else
                        <span class="badge rounded-pill bg-secondary-subtle text-secondary px-2 py-1"><i class="bi bi-clock me-1"></i>Draft</span>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center py-5">
                      <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-muted mb-2" style="width: 52px; height: 52px; font-size: 22px;">
                        <i class="bi bi-award"></i>
                      </div>
                      <div class="fw-semibold text-body">Belum ada catatan insentif panitia</div>
                      <div class="text-muted small">Riwayat insentif panitia yang dicairkan oleh bagian Keuangan akan muncul otomatis di sini.</div>
                    </td>
                  </tr>
                @endforelse
              </tbody>
              @if ($summary['count'] > 0)
                <tfoot class="table-light border-top">
                  <tr class="fw-bold">
                    <td colspan="2" class="ps-3">
                      TOTAL {{ ($selectedTahun !== 'all' && $selectedTahun !== '') ? "TAHUN {$selectedTahun}" : 'SEMUA TAHUN AKTIF' }}
                      <span class="text-muted fw-normal ms-1">({{ number_format($summary['count'], 0, ',', '.') }} kegiatan)</span>
                    </td>
                    <td class="text-end text-primary">Rp {{ number_format($summary['bruto'], 0, ',', '.') }}</td>
                    <td class="text-end text-warning">Rp {{ number_format($summary['potongan'], 0, ',', '.') }}</td>
                    <td class="text-end text-success">Rp {{ number_format($summary['bersih'], 0, ',', '.') }}</td>
                    <td></td>
                  </tr>
                </tfoot>
              @endif
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
