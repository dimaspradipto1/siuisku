@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Proses Payroll &amp; Slip Gaji</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Proses Payroll</span>
          </nav>
        </div>
        @if ($selectedPeriode)
          <div class="d-flex flex-wrap gap-2">
            @if (! $selectedPeriode->isLocked())
              <form action="{{ route('proses-payroll.generate', $selectedPeriode) }}" method="POST" data-confirm="Hitung gaji untuk seluruh pegawai aktif pada {{ $selectedPeriode->nama }}?" data-confirm-title="Hitung Gaji?" data-confirm-btn="Ya, Hitung Sekarang" data-confirm-type="primary">
                @csrf
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-calculator me-1"></i>Hitung Gaji</button>
              </form>
              @if ($summary['count'] > 0 && Auth::user()?->hasPermission('payroll.approve'))
                <form action="{{ route('proses-payroll.finalize', $selectedPeriode) }}" method="POST" data-confirm="Kunci (Final) {{ $selectedPeriode->nama }}? Cicilan pinjaman aktif akan langsung dipotong dan angka tidak bisa diubah lagi." data-confirm-title="Finalisasi & Kunci Periode?" data-confirm-btn="Ya, Kunci Final" data-confirm-type="danger">
                  @csrf
                  <button type="submit" class="btn btn-warning btn-sm text-white"><i class="bi bi-lock-fill me-1"></i>Finalisasi &amp; Kunci</button>
                </form>
              @endif
            @elseif (Auth::user()?->hasPermission('payroll.approve'))
              <form action="{{ route('proses-payroll.unlock', $selectedPeriode) }}" method="POST" data-confirm="Buka kunci {{ $selectedPeriode->nama }}? Status periode akan kembali ke Simulasi dan potongan cicilan pinjaman dari finalisasi periode ini akan dikembalikan agar dapat dihitung ulang." data-confirm-title="Buka Kunci Periode?" data-confirm-btn="Ya, Buka Kunci" data-confirm-type="danger">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-unlock-fill me-1"></i>Buka Kunci</button>
              </form>
            @endif
            @if ($summary['count'] > 0)
              <a href="{{ route('proses-payroll.export', $selectedPeriode) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel me-1"></i>Export Rekap Excel</a>
            @endif
          </div>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if (session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card mb-3">
        <div class="card-body py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
          <form method="GET" action="{{ route('proses-payroll.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <label class="small fw-semibold mb-0">Periode:</label>
            <select name="periode_id" class="form-select form-select-sm" style="width: 230px;" onchange="this.form.submit()">
              @foreach ($periodes as $per)
                <option value="{{ $per->id }}" @selected($selectedPeriode && $selectedPeriode->id === $per->id)>
                  {{ $per->nama }} ({{ $per->items_count }} peg)
                </option>
              @endforeach
            </select>
            @if (Auth::user()?->hasPermission('payroll.process'))
              <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPeriodePayrollModal" title="Buat Periode Payroll Baru (25–25)">
                <i class="bi bi-plus-lg me-1"></i>Periode Baru
              </button>
            @endif
            @if (! empty($unitKerjaOptions) && $unitKerjaOptions->isNotEmpty())
              <select name="unit_kerja" class="form-select form-select-sm" style="width: 190px;" onchange="this.form.submit()">
                <option value="">-- Semua Unit Kerja --</option>
                @foreach ($unitKerjaOptions as $unitNama)
                  <option value="{{ $unitNama }}" @selected(($selectedUnit ?? '') === $unitNama)>{{ $unitNama }}</option>
                @endforeach
              </select>
            @endif
            @if (! empty($sumberDanas) && $sumberDanas->isNotEmpty())
              <select name="sumber_dana_id" class="form-select form-select-sm" style="width: 185px;" onchange="this.form.submit()">
                <option value="">-- Semua Sumber Dana --</option>
                @foreach ($sumberDanas as $sd)
                  <option value="{{ $sd->id }}" @selected((int) ($selectedSumberDanaId ?? 0) === (int) $sd->id)>{{ $sd->nama }}</option>
                @endforeach
              </select>
            @endif
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari NUP / Nama..." style="width: 180px;">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
            @if ($search !== '' || ($selectedUnit ?? '') !== '' || (int) ($selectedSumberDanaId ?? 0) > 0)
              <a href="{{ route('proses-payroll.index', ['periode_id' => $selectedPeriode?->id]) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
          </form>
          @if ($selectedPeriode)
            <div class="small text-muted">
              Cut-off: <strong>{{ $selectedPeriode->tanggal_mulai->format('d/m/Y') }} – {{ $selectedPeriode->tanggal_selesai->format('d/m/Y') }}</strong>
              • Status: <span class="badge {{ \App\Models\PeriodePayroll::STATUS_BADGES[$selectedPeriode->status] ?? 'bg-secondary' }}">{{ \App\Models\PeriodePayroll::STATUS_LABELS[$selectedPeriode->status] ?? $selectedPeriode->status }}</span>
            </div>
          @endif
        </div>
      </div>

      @if ($selectedPeriode)
        <div class="row g-2 mb-3">
          <div class="col-6 col-md-3"><div class="card card-body py-2"><div class="small text-muted">Total Pegawai</div><div class="fs-5 fw-bold">{{ number_format($summary['count']) }}</div></div></div>
          <div class="col-6 col-md-3"><div class="card card-body py-2"><div class="small text-muted">Total Penghasilan Bruto</div><div class="fs-6 fw-bold text-primary">Rp {{ number_format($summary['bruto'], 0, ',', '.') }}</div></div></div>
          <div class="col-6 col-md-3"><div class="card card-body py-2"><div class="small text-muted">Total Potongan (incl. PPh 21)</div><div class="fs-6 fw-bold text-danger">Rp {{ number_format($summary['potongan'], 0, ',', '.') }}</div></div></div>
          <div class="col-6 col-md-3"><div class="card card-body py-2 border-start border-4 border-success"><div class="small text-muted">Total Take Home Pay (THP)</div><div class="fs-6 fw-bold text-success">Rp {{ number_format($summary['thp'], 0, ',', '.') }}</div></div></div>
        </div>

        <div class="card border-top border-success">
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-striped table-hover table-sm align-middle" style="font-size: 11px;">
                <thead class="table-light">
                  <tr>
                    <th>NUP</th>
                    <th>Nama Pegawai</th>
                    <th>Pend / MK</th>
                    <th class="text-end">Gaji Pokok</th>
                    <th class="text-end">Tunjangan</th>
                    <th class="text-end">Bruto</th>
                    <th class="text-end">BPJS</th>
                    <th class="text-end">PPh 21</th>
                    <th class="text-end">Pot. Lain</th>
                    <th class="text-end">THP (Bersih)</th>
                    <th class="text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($items as $it)
                    @php
                      $tunjangan = $it->tunjangan_struktural + $it->tunjangan_fungsional + $it->tunjangan_keluarga + $it->tunjangan_transport + $it->tunjangan_rumah + $it->insentif;
                      $bpjs = $it->iuran_jht + $it->iuran_jp + $it->iuran_bpjs_kes;
                      $potLain = $it->potongan_pengajian + ($it->potongan_kegiatan ?? 0) + ($it->potongan_sumbangan ?? 0) + $it->potongan_infaq + $it->potongan_kehadiran + $it->potongan_pinjaman_bank + $it->potongan_pinjaman_yayasan + $it->potongan_lainnya;
                    @endphp
                    <tr>
                      <td>{{ $it->nip ?: '-' }}</td>
                      <td>
                        <div class="fw-semibold">{{ $it->nama_pegawai }}</div>
                        <div class="text-muted" style="font-size: 10px;">{{ $it->unit_kerja_nama ?: '-' }} • {{ $it->status_pajak_kode }} (TER {{ $it->kategori_ter }})</div>
                      </td>
                      <td>{{ $it->jenjang_pendidikan }} / {{ $it->masa_kerja_tahun }} th</td>
                      <td class="text-end">{{ number_format($it->gaji_pokok, 0, ',', '.') }}</td>
                      <td class="text-end">{{ number_format($tunjangan, 0, ',', '.') }}</td>
                      <td class="text-end fw-semibold">{{ number_format($it->penghasilan_bruto, 0, ',', '.') }}</td>
                      <td class="text-end text-danger">{{ number_format($bpjs, 0, ',', '.') }}</td>
                      <td class="text-end text-danger">{{ number_format($it->pph21, 0, ',', '.') }}</td>
                      <td class="text-end text-danger">{{ number_format($potLain, 0, ',', '.') }}</td>
                      <td class="text-end fw-bold text-success">{{ number_format($it->take_home_pay, 0, ',', '.') }}</td>
                      <td class="text-center text-nowrap">
                        <div class="d-inline-flex align-items-center justify-content-center gap-1">
                          <a href="{{ route('proses-payroll.slip', $it) }}" target="_blank" class="btn btn-info btn-sm text-white btn-action-icon" title="Cetak Slip Gaji"><i class="bi bi-printer"></i></a>
                          @if (! $selectedPeriode->isLocked())
                            <button type="button" class="btn btn-warning btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#adjItem{{ $it->id }}" title="Koreksi Insentif/Potongan"><i class="fa-solid fa-pen"></i></button>
                          @endif
                          @if (Auth::user()?->isSuperAdmin())
                            <form action="{{ route('proses-payroll.item.destroy', $it) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus permanen slip gaji {{ e($it->nama_pegawai) }}?')">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-danger btn-sm btn-action-icon" title="Hapus Permanen (Super Admin)"><i class="bi bi-trash"></i></button>
                            </form>
                          @endif
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="11" class="text-center text-muted py-4">Belum ada data payroll untuk periode ini. Klik <strong>Hitung Gaji</strong>.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            @if ($items instanceof \Illuminate\Pagination\LengthAwarePaginator)
              <div class="mt-2">{{ $items->links() }}</div>
            @endif
          </div>
        </div>
      @endif
    </div>
  </main>

  @if (Auth::user()?->hasPermission('payroll.process'))
    <div class="modal fade" id="addPeriodePayrollModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('proses-payroll.periode.store') }}" method="POST">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-calendar-plus text-primary me-1"></i>Buat Periode Payroll Baru</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="row g-2">
                <div class="col-7">
                  <label class="form-label small fw-semibold">Bulan</label>
                  <select name="bulan" class="form-select form-select-sm" required>
                    @foreach (range(1, 12) as $m)
                      <option value="{{ $m }}" @selected((int) now('Asia/Jakarta')->month === $m)>
                        {{ \Carbon\Carbon::create(2026, $m, 1)->locale('id')->translatedFormat('F') }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="col-5">
                  <label class="form-label small fw-semibold">Tahun</label>
                  <input type="number" name="tahun" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->year }}" min="2020" max="2100" required>
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Sumber Dana Default</label>
                  <select name="sumber_dana_id" class="form-select form-select-sm">
                    <option value="">-- Sesuai Profil Gaji Masing-Masing --</option>
                    @foreach ($sumberDanas ?? [] as $sd)
                      <option value="{{ $sd->id }}">{{ $sd->kode }} - {{ $sd->nama }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="form-text mt-2">Rentang cut-off otomatis diatur tanggal <strong>25 bulan sebelumnya s.d. 25 bulan berjalan</strong>.</div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>Buat Periode</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @if ($selectedPeriode && ! $selectedPeriode->isLocked())
    @foreach ($items as $it)
      <div class="modal fade" id="adjItem{{ $it->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('proses-payroll.item.update', $it) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Koreksi — {{ $it->nama_pegawai }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="mb-2"><label class="form-label">Insentif / Honor Tambahan (Rp)</label><input type="number" name="insentif" class="form-control form-control-sm" value="{{ $it->insentif }}" min="0" required></div>
                <div class="mb-2"><label class="form-label">Potongan Lainnya (Rp)</label><input type="number" name="potongan_lainnya" class="form-control form-control-sm" value="{{ $it->potongan_lainnya }}" min="0" required></div>
                <div class="mb-2"><label class="form-label">Catatan Slip</label><input name="catatan" class="form-control form-control-sm" value="{{ $it->catatan }}"></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan &amp; Hitung Ulang</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endforeach
  @endif
@endsection
