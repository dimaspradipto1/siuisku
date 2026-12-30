@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Pinjaman Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Pinjaman Pegawai</span>
          </nav>
          <span class="small text-muted">Daftar Pinjaman Aktif, Potong Insentif Panitia, &amp; Pelunasan</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
          @if (Route::has('pengajuan-pinjaman.index'))
            <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'diajukan']) }}" class="btn btn-primary btn-sm">
              <i class="bi bi-check2-circle me-1"></i>Verifikasi Pengajuan
            </a>
          @endif
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPinjamanPegawaiModal">
            <i class="fa-solid fa-plus me-1"></i>Catat Pinjaman
          </button>
        </div>
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show py-2 small">{{ session('success') }}<button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button></div>@endif
      @if ($errors->any())<div class="alert alert-danger py-2 small"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <form method="GET" action="{{ route('pinjaman-pegawai.index') }}" class="d-flex flex-wrap gap-2 mb-3">
            <select name="sumber" class="form-select form-select-sm" style="width: 210px;" onchange="this.form.submit()">
              <option value="">- Semua Sumber Pemotongan -</option>
              @foreach (\App\Models\PinjamanPegawai::SUMBER_FILTERS as $sk => $slbl)
                <option value="{{ $sk }}" {{ ($sumberFilter ?? '') === $sk ? 'selected' : '' }}>{{ $slbl }}</option>
              @endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
              <option value="">- Semua Status -</option>
              @foreach (\App\Models\PinjamanPegawai::STATUSES as $k => $lbl)
                <option value="{{ $k }}" {{ ($statusFilter ?? '') === $k ? 'selected' : '' }}>{{ $lbl }}</option>
              @endforeach
            </select>
            @if (($sumberFilter ?? '') !== '' || ($statusFilter ?? '') !== '')
              <a href="{{ route('pinjaman-pegawai.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
          </form>

          <div class="table-responsive">
            <table class="table table-striped table-hover table-sm align-middle" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Pegawai</th>
                  <th>Jenis &amp; Sumber Potong</th>
                  <th>Komitmen Mulai</th>
                  <th class="text-end">Pokok</th>
                  <th class="text-end">Cicilan / Bln</th>
                  <th class="text-end">Sisa &amp; Denda</th>
                  <th>Status</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  @php($dendaBerjalan = $item->runningLateFee())
                  <tr>
                    <td class="fw-semibold">{{ $item->pegawai?->nama ?: '-' }}<div class="small text-muted">{{ $item->pegawai?->nip ?: '-' }}</div></td>
                    <td>
                      <div class="fw-medium">{{ $item->jenisPinjaman?->nama ?: '-' }}</div>
                      <span class="badge bg-info-subtle text-info" style="font-size: 10px;">{{ $item->sumberPotongLabel() }}</span>
                    </td>
                    <td class="text-nowrap">
                      <div>{{ $item->mulaiPotongPeriodeLabel('Langsung') }}</div>
                      <div class="small text-muted">Tgl: {{ $item->tanggal_pinjam?->format('d/m/Y') ?: '-' }}</div>
                    </td>
                    <td class="text-end text-nowrap">Rp {{ number_format($item->pokok_pinjaman, 0, ',', '.') }}</td>
                    <td class="text-end text-nowrap">Rp {{ number_format($item->cicilan_per_bulan, 0, ',', '.') }} <small class="text-muted">({{ $item->tenor_bulan }}x)</small></td>
                    <td class="text-end text-nowrap">
                      <div class="fw-semibold text-danger">Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</div>
                      @if ($dendaBerjalan > 0)
                        <span class="badge bg-danger-subtle text-danger" style="font-size: 10px;">Denda: Rp {{ number_format($dendaBerjalan, 0, ',', '.') }}</span>
                      @endif
                    </td>
                    <td><span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                    <td class="text-center text-nowrap">
                      <div class="d-inline-flex align-items-center justify-content-center gap-1">
                        @if ($item->status === \App\Models\PinjamanPegawai::STATUS_DIAJUKAN && Route::has('pengajuan-pinjaman.index'))
                          <a href="{{ route('pengajuan-pinjaman.index', ['status' => 'diajukan', 'tahap' => $item->current_step ?: 1]) }}" class="btn btn-success btn-sm text-white btn-action-icon" title="Buka Halaman Verifikasi / ACC">
                            <i class="bi bi-check2-circle"></i>
                          </a>
                        @endif
                        @if ($item->status === \App\Models\PinjamanPegawai::STATUS_AKTIF && $item->sisa_pinjaman > 0)
                          <button type="button" class="btn btn-info btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#payrollPotongInsentif{{ $item->id }}" title="Catat Potongan Insentif Panitia (≤50%)">
                            <i class="bi bi-coin"></i>
                          </button>
                          <button type="button" class="btn btn-primary btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#payrollLunas{{ $item->id }}" title="Checklist Pelunasan (Tandai Lunas)">
                            <i class="bi bi-check-all"></i>
                          </button>
                        @endif
                        <form action="{{ route('pinjaman-pegawai.destroy', $item) }}" method="POST" data-confirm="Hapus data pinjaman pegawai ini?" data-confirm-title="Hapus Pinjaman?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon" title="Hapus"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="8" class="text-center text-muted py-4">Belum ada pinjaman pegawai yang tercatat.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  {{-- Modals Potong Insentif & Pelunasan --}}
  @foreach ($items as $item)
    @if ($item->status === \App\Models\PinjamanPegawai::STATUS_AKTIF && $item->sisa_pinjaman > 0)
      @php($dendaBerjalan = $item->runningLateFee())
      <div class="modal fade" id="payrollPotongInsentif{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pinjaman-pegawai.potong-insentif', $item) }}" method="POST">
              @csrf
              <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-coin me-1 text-info"></i>Catat Potongan Insentif Panitia</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body small">
                <div class="mb-2"><strong>Pegawai:</strong> {{ $item->pegawai?->nama }} | <strong>Sisa:</strong> Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}@if($dendaBerjalan > 0) <span class="text-danger">(+ Denda Rp {{ number_format($dendaBerjalan, 0, ',', '.') }})</span>@endif</div>
                <div class="mb-2">
                  <label class="form-label fw-semibold">Sumber / Kegiatan Insentif <span class="text-danger">*</span></label>
                  <input type="text" name="sumber_keterangan" class="form-control form-control-sm" placeholder="Contoh: Panitia Wisuda 2026" required>
                </div>
                <div class="row g-2 mb-2">
                  <div class="col-md-5"><label class="form-label fw-semibold">Tanggal Cair</label><input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}" required></div>
                  <div class="col-md-4"><label class="form-label fw-semibold">Insentif Bruto (Rp)</label><input type="number" name="nominal_insentif_bruto" class="form-control form-control-sm" min="1000" step="10000" required></div>
                  <div class="col-md-3"><label class="form-label fw-semibold">Potong (%)</label><input type="number" name="persen_potongan" class="form-control form-control-sm" min="1" max="50" value="50" required></div>
                </div>
                <div class="mb-0"><label class="form-label fw-semibold">Catatan</label><input type="text" name="catatan" class="form-control form-control-sm" placeholder="Opsional"></div>
              </div>
              <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info text-white btn-sm">Simpan Potongan</button>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="modal fade" id="payrollLunas{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('pinjaman-pegawai.lunas', $item) }}" method="POST">
              @csrf
              <div class="modal-header py-2">
                <h6 class="modal-title fw-bold"><i class="bi bi-check-all me-1 text-primary"></i>Checklist Pelunasan Pinjaman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body small">
                <div class="mb-2"><strong>Pegawai:</strong> {{ $item->pegawai?->nama }}</div>
                <div class="p-2 rounded bg-light border mb-2">
                  <div class="d-flex justify-content-between"><span>Sisa Pokok:</span><strong>Rp {{ number_format($item->sisa_pinjaman, 0, ',', '.') }}</strong></div>
                  <div class="d-flex justify-content-between text-danger"><span>Denda Berjalan:</span><strong>Rp {{ number_format($dendaBerjalan, 0, ',', '.') }}</strong></div>
                  <hr class="my-1">
                  <div class="d-flex justify-content-between"><span>Total Pelunasan:</span><strong class="text-primary">Rp {{ number_format($item->sisa_pinjaman + $dendaBerjalan, 0, ',', '.') }}</strong></div>
                </div>
                <div class="mb-2"><label class="form-label fw-semibold">Tanggal Pelunasan</label><input type="date" name="tanggal_bayar" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}"></div>
                @if ($dendaBerjalan > 0)
                  <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="bebaskan_denda" value="1" id="payrollBebasDenda{{ $item->id }}">
                    <label class="form-check-label" for="payrollBebasDenda{{ $item->id }}">Bebaskan denda keterlambatan</label>
                  </div>
                @endif
                <div class="mb-0"><label class="form-label fw-semibold">Catatan Pelunasan</label><input type="text" name="catatan" class="form-control form-control-sm" placeholder="Opsional"></div>
              </div>
              <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Konfirmasi &amp; Tandai Lunas</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endif
  @endforeach

  <div class="modal fade" id="addPinjamanPegawaiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('pinjaman-pegawai.store') }}" method="POST">
          @csrf
          <div class="modal-header"><h5 class="modal-title">Catat Pinjaman Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
          <div class="modal-body">
            <div class="mb-2">
              <label class="form-label small fw-semibold">Pegawai</label>
              <select name="pegawai_id" class="form-select form-select-sm select2" required>
                <option value="">-- Pilih Pegawai --</option>
                @foreach ($pegawais as $p)
                  <option value="{{ $p->id }}">{{ $p->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">Jenis Pinjaman</label>
              <select name="jenis_pinjaman_id" class="form-select form-select-sm" required>
                @foreach ($jenisPinjamans as $j)
                  <option value="{{ $j->id }}">{{ $j->nama }}</option>
                @endforeach
              </select>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="form-label small fw-semibold">Tgl. Pinjam</label><input type="date" name="tanggal_pinjam" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required></div>
              <div class="col-6"><label class="form-label small fw-semibold">Komitmen Mulai Potong</label><input type="month" name="mulai_potong_periode" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->addMonth()->format('Y-m') }}" required></div>
            </div>
            <div class="border rounded p-2 mb-2 bg-light-subtle small">
              <div class="fw-semibold mb-1">Sumber Pemotongan</div>
              <div class="d-flex gap-3">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="potong_gaji" value="1" id="addChkGaji" checked><label class="form-check-label" for="addChkGaji">Potong Gaji (≤40%)</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="potong_insentif" value="1" id="addChkInsentif"><label class="form-check-label" for="addChkInsentif">Potong Insentif (≤50%)</label></div>
              </div>
            </div>
            <div class="row g-2 mb-2">
              <div class="col-6"><label class="form-label small fw-semibold">Pokok Pinjaman (Rp)</label><input type="number" name="pokok_pinjaman" class="form-control form-control-sm" min="1000" required></div>
              <div class="col-6"><label class="form-label small fw-semibold">Tenor (Bulan)</label><input type="number" name="tenor_bulan" class="form-control form-control-sm" value="12" min="1" required></div>
            </div>
            <div class="mb-2"><label class="form-label small fw-semibold">Cicilan / Bulan <small class="text-muted">(opsional, otomatis Pokok/Tenor)</small></label><input type="number" name="cicilan_per_bulan" class="form-control form-control-sm"></div>
            <div class="mb-2"><label class="form-label small fw-semibold">Komitmen Pembayaran</label><input type="text" name="komitmen_pembayaran" class="form-control form-control-sm" placeholder="Opsional"></div>
            <div class="mb-0"><label class="form-label small fw-semibold">Catatan</label><input type="text" name="catatan" class="form-control form-control-sm" placeholder="Opsional"></div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success btn-sm">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
