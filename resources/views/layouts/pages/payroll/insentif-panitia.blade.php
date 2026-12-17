@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h1 class="page-title">Insentif Panitia</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Insentif Panitia</span>
          </nav>
        </div>
        @if ($canManage)
          <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#kelolaTahunInsentifModal">
              <i class="bi bi-calendar-check me-1"></i>Tahun Aktif
            </button>
            <a href="{{ route('insentif-panitia.template') }}" class="btn btn-outline-success btn-sm">
              <i class="bi bi-file-earmark-excel me-1"></i>Template Excel
            </a>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importInsentifModal">
              <i class="bi bi-upload me-1"></i>Import Excel
            </button>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addInsentifModal">
              <i class="bi bi-plus-circle me-1"></i>Input Insentif Panitia
            </button>
          </div>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
      @endif

      {{-- KPI Summary Cards --}}
      <div class="row g-3 mb-3">
        <div class="col-xl-3 col-sm-6">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: .4px;">Total Transaksi</div>
                <div class="fs-4 fw-bold mt-1">{{ number_format($summary['count'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Data insentif tercatat</div>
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
                <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($summary['total_bruto'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Akumulasi sebelum potongan</div>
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
                <div class="fs-5 fw-bold text-warning mt-1">Rp {{ number_format($summary['total_potongan'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Otomatis ≤ 50% insentif</div>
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
                <div class="fs-5 fw-bold text-success mt-1">Rp {{ number_format($summary['total_bersih'], 0, ',', '.') }}</div>
                <div class="text-muted" style="font-size: 11px;">Total dicairkan ke pegawai</div>
              </div>
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 44px; height: 44px; font-size: 20px;">
                <i class="bi bi-check2-circle"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- Main Data Card --}}
      <div class="card border-0 shadow-sm">
        <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
          <div>
            <h6 class="mb-0 fw-bold">Daftar Insentif Panitia Pegawai</h6>
            <small class="text-muted">Pencairan otomatis memotong hingga <strong>50%</strong> bila pegawai memiliki pinjaman aktif beropsi <em>Potong Insentif</em>.</small>
          </div>
          <form method="GET" action="{{ route('insentif-panitia.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <select name="tahun" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
              <option value="all" @selected($tahun === 'all' || $tahun === '')>Semua Tahun</option>
              @foreach ($tahunList as $th)
                <option value="{{ $th->tahun }}" @selected((string) $tahun === (string) $th->tahun)>
                  Tahun {{ $th->tahun }} ({{ $th->is_active ? 'Aktif' : 'Nonaktif' }})
                </option>
              @endforeach
            </select>
            <select name="periode" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
              <option value="">Semua Periode</option>
              @foreach ($availablePeriodes as $p)
                <option value="{{ $p }}" @selected($periode === $p)>{{ $p }}</option>
              @endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
              <option value="">Semua Status</option>
              <option value="dicairkan" @selected($status === 'dicairkan')>Dicairkan</option>
              <option value="draft" @selected($status === 'draft')>Draft</option>
            </select>
            <div class="input-group input-group-sm" style="width: 210px;">
              <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari pegawai / kegiatan...">
              <button type="submit" class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
            </div>
          </form>
        </div>

        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th class="ps-3">Tanggal / Periode</th>
                  <th>Pegawai</th>
                  <th>Kegiatan &amp; Jabatan Panitia</th>
                  <th class="text-end">Insentif Bruto</th>
                  <th class="text-end">Potongan Pinjaman</th>
                  <th class="text-end">Bersih Diterima</th>
                  <th class="text-center">Status</th>
                  @if ($canManage)<th class="text-end pe-3">Aksi</th>@endif
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td class="ps-3">
                      <div class="fw-semibold">{{ $item->tanggal_cair?->format('d M Y') }}</div>
                      <div class="text-muted" style="font-size: 11px;">{{ $item->periode_kode }}</div>
                    </td>
                    <td>
                      @php
                        $unitNama = $item->pegawai?->displayUnitName();
                        $subParts = array_filter([
                            filled($item->pegawai?->nip) ? $item->pegawai->nip : null,
                            $unitNama && $unitNama !== '-' ? $unitNama : null,
                        ]);
                      @endphp
                      <div class="fw-semibold">{{ $item->pegawai?->nama_lengkap ?? $item->pegawai?->nama ?? '-' }}</div>
                      @if (! empty($subParts))
                        <div class="text-muted" style="font-size: 11px;">{{ implode(' • ', $subParts) }}</div>
                      @endif
                    </td>
                    <td>
                      <div class="fw-semibold">{{ $item->nama_kegiatan }}</div>
                      @if ($item->jabatan_panitia)
                        <div class="text-muted" style="font-size: 11px;"><i class="bi bi-person-badge me-1"></i>{{ $item->jabatan_panitia }}</div>
                      @endif
                      @if ($item->catatan)
                        <div class="text-muted fst-italic" style="font-size: 10.5px;">{{ $item->catatan }}</div>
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
                    <td class="text-center">
                      @if ($item->status === 'dicairkan')
                        <span class="badge rounded-pill bg-success-subtle text-success px-2 py-1"><i class="bi bi-check-circle me-1"></i>Dicairkan</span>
                      @else
                        <span class="badge rounded-pill bg-secondary-subtle text-secondary px-2 py-1"><i class="bi bi-clock me-1"></i>Draft</span>
                      @endif
                    </td>
                    @if ($canManage)
                      <td class="text-end text-nowrap pe-3">
                        @if ($item->status === 'draft')
                          <form method="POST" action="{{ route('insentif-panitia.cairkan', $item) }}" class="d-inline" data-confirm="Cairkan insentif panitia ini? Jika pegawai memiliki pinjaman aktif (Potong Insentif), sistem otomatis memotong hingga 50%." data-confirm-title="Cairkan Insentif" data-confirm-btn="Ya, Cairkan" data-confirm-type="primary">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-success" title="Cairkan & Potong Pinjaman Otomatis">
                              <i class="bi bi-check2-circle"></i>
                            </button>
                          </form>
                        @endif
                        <button
                          type="button"
                          class="btn btn-sm btn-outline-primary btn-edit-insentif"
                          title="Edit Insentif"
                          data-action="{{ route('insentif-panitia.update', $item) }}"
                          data-pegawai-id="{{ $item->pegawai_id }}"
                          data-nama-kegiatan="{{ $item->nama_kegiatan }}"
                          data-jabatan-panitia="{{ $item->jabatan_panitia ?? '' }}"
                          data-tanggal-cair="{{ $item->tanggal_cair?->format('Y-m-d') }}"
                          data-nominal-bruto="{{ $item->nominal_bruto }}"
                          data-status="{{ $item->status }}"
                          data-catatan="{{ $item->catatan ?? '' }}"
                          data-has-deduction="{{ $item->potongan_pinjaman > 0 ? '1' : '0' }}"
                          data-bs-toggle="modal"
                          data-bs-target="#editInsentifModal">
                          <i class="bi bi-pencil-square"></i>
                        </button>
                        @if (! ($item->status === 'dicairkan' && $item->potongan_pinjaman > 0))
                          <form method="POST" action="{{ route('insentif-panitia.destroy', $item) }}" class="d-inline" data-confirm="Hapus data insentif panitia ini?" data-confirm-title="Hapus Insentif" data-confirm-btn="Ya, Hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        @endif
                      </td>
                    @endif
                  </tr>
                @empty
                  <tr>
                    <td colspan="{{ $canManage ? 8 : 7 }}" class="text-center py-5">
                      <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light text-muted mb-2" style="width: 52px; height: 52px; font-size: 22px;">
                        <i class="bi bi-award"></i>
                      </div>
                      <div class="fw-semibold text-body">Belum ada data insentif panitia</div>
                      <div class="text-muted small">Klik <strong>Input Insentif Panitia</strong> untuk mencatat penerimaan insentif kegiatan pegawai.</div>
                    </td>
                  </tr>
                @endforelse
              </tbody>
              @if ($summary['count'] > 0)
                <tfoot class="table-light border-top">
                  <tr class="fw-bold">
                    <td colspan="3" class="ps-3">
                      TOTAL {{ ($tahun !== '' && $tahun !== 'all') ? "TAHUN {$tahun}" : 'SEMUA TAHUN' }}
                      <span class="text-muted fw-normal ms-1">({{ number_format($summary['count'], 0, ',', '.') }} transaksi)</span>
                    </td>
                    <td class="text-end text-primary">Rp {{ number_format($summary['total_bruto'], 0, ',', '.') }}</td>
                    <td class="text-end text-warning">Rp {{ number_format($summary['total_potongan'], 0, ',', '.') }}</td>
                    <td class="text-end text-success">Rp {{ number_format($summary['total_bersih'], 0, ',', '.') }}</td>
                    <td colspan="{{ $canManage ? 2 : 1 }}"></td>
                  </tr>
                </tfoot>
              @endif
            </table>
          </div>
        </div>

        @if ($items->hasPages())
          <div class="card-footer bg-transparent py-2">{{ $items->links() }}</div>
        @endif
      </div>
    </div>
  </main>

  @if ($canManage)
    <div class="modal fade" id="addInsentifModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" style="max-width: 620px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-bottom px-4 py-3">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 38px; height: 38px; font-size: 18px;">
                <i class="bi bi-award"></i>
              </div>
              <div>
                <h5 class="modal-title fs-6 fw-bold mb-0">Input Insentif Panitia</h5>
                <div class="text-muted" style="font-size: 11.5px;">Pencairan otomatis memotong pinjaman aktif (maks. 50%) bila ada.</div>
              </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>

          <form method="POST" action="{{ route('insentif-panitia.store') }}">
            @csrf
            <div class="modal-body px-4 py-3">
              <div class="mb-3">
                <label class="form-label small fw-semibold mb-1">Pegawai <span class="text-danger">*</span></label>
                <select name="pegawai_id" id="insentifPegawaiSelect" class="form-select" required>
                  <option value="">-- Cari &amp; Pilih Pegawai --</option>
                  @foreach ($pegawais as $p)
                    <option value="{{ $p->id }}">{{ $p->nama_lengkap ?? $p->nama }}</option>
                  @endforeach
                </select>
              </div>

              <div id="insentifLoanAlert" class="alert alert-warning border-0 bg-warning-subtle text-warning-emphasis py-2 px-3 small d-none mb-3 rounded-3">
                <div class="fw-semibold"><i class="bi bi-exclamation-circle-fill me-1"></i>Pegawai memiliki Pinjaman Aktif (Potong Insentif):</div>
                <div id="insentifLoanDetail" class="mt-1"></div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold mb-1">Nama Kegiatan / Panitia <span class="text-danger">*</span></label>
                  <input type="text" name="nama_kegiatan" class="form-control" placeholder="Contoh: Panitia Wisuda 2027" required>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold mb-1">Jabatan Panitia</label>
                  <input type="text" name="jabatan_panitia" class="form-control" placeholder="Sekretaris / Anggota">
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold mb-1">Tanggal Pencairan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal_cair" class="form-control" value="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold mb-1">Status Pencairan <span class="text-danger">*</span></label>
                  <select name="status" id="insentifStatusSelect" class="form-select" required>
                    <option value="dicairkan" selected>Langsung Dicairkan</option>
                    <option value="draft">Draft (Belum Cair)</option>
                  </select>
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold mb-1">Nominal Insentif Bruto <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <span class="input-group-text bg-light fw-semibold text-muted">Rp</span>
                    <input type="number" name="nominal_bruto" id="insentifBrutoInput" class="form-control" min="1000" step="1000" placeholder="1000000" required>
                  </div>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold mb-1">Potong Pinjaman</label>
                  <div class="input-group">
                    <input type="number" name="persen_potongan_pinjaman" id="insentifPersenInput" class="form-control" min="0" max="50" step="1" value="50">
                    <span class="input-group-text bg-light fw-semibold text-muted">%</span>
                  </div>
                  <div class="form-text mt-1" style="font-size: 11px;">Maks. 50% (bila ada pinjaman aktif).</div>
                </div>
              </div>

              {{-- Ringkasan Simulasi --}}
              <div class="row g-2 mb-3">
                <div class="col-6">
                  <div class="p-2.5 px-3 py-2 rounded-3 border bg-light h-100">
                    <div class="text-muted" style="font-size: 11px;">Estimasi Potongan Pinjaman</div>
                    <div class="fw-bold text-warning fs-6 mt-1" id="insentifSimPotongan">Rp 0</div>
                  </div>
                </div>
                <div class="col-6">
                  <div class="p-2.5 px-3 py-2 rounded-3 border border-success-subtle bg-success-subtle bg-opacity-25 h-100">
                    <div class="text-muted" style="font-size: 11px;">Insentif Bersih Diterima</div>
                    <div class="fw-bold text-success fs-6 mt-1" id="insentifSimBersih">Rp 0</div>
                  </div>
                </div>
              </div>

              <div class="mb-0">
                <label class="form-label small fw-semibold mb-1">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                <textarea name="catatan" rows="2" class="form-control" placeholder="Nomor SK panitia atau keterangan tambahan..."></textarea>
              </div>
            </div>

            <div class="modal-footer border-top bg-light bg-opacity-50 px-4 py-3">
              <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-check2-circle me-1"></i>Simpan Insentif</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- Modal Edit Insentif Panitia --}}
    <div class="modal fade" id="editInsentifModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" style="max-width: 620px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-bottom px-4 py-3">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 38px; height: 38px; font-size: 18px;">
                <i class="bi bi-pencil-square"></i>
              </div>
              <div>
                <h5 class="modal-title fs-6 fw-bold mb-0">Edit Insentif Panitia</h5>
                <div class="text-muted" style="font-size: 11.5px;">Perbarui rincian kegiatan, jabatan panitia, atau nominal insentif.</div>
              </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>

          <form method="POST" id="editInsentifForm" action="">
            @csrf
            @method('PUT')
            <div class="modal-body px-4 py-3">
              <div id="editInsentifLockedNote" class="alert alert-info border-0 bg-info-subtle text-info-emphasis py-2 px-3 small d-none mb-3 rounded-3">
                <i class="bi bi-lock-fill me-1"></i>Insentif ini sudah memotong pinjaman pegawai. Pegawai &amp; nominal bruto dikunci demi integritas riwayat pembayaran; Anda tetap dapat mengubah kegiatan, jabatan, tanggal, dan catatan.
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold mb-1">Pegawai <span class="text-danger">*</span></label>
                <select name="pegawai_id" id="editInsentifPegawai" class="form-select" required>
                  <option value="">-- Cari &amp; Pilih Pegawai --</option>
                  @foreach ($pegawais as $p)
                    <option value="{{ $p->id }}">{{ $p->nama_lengkap ?? $p->nama }}</option>
                  @endforeach
                </select>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold mb-1">Nama Kegiatan / Panitia <span class="text-danger">*</span></label>
                  <input type="text" name="nama_kegiatan" id="editInsentifKegiatan" class="form-control" required>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold mb-1">Jabatan Panitia</label>
                  <input type="text" name="jabatan_panitia" id="editInsentifJabatan" class="form-control" placeholder="Sekretaris / Anggota">
                </div>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold mb-1">Tanggal Pencairan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal_cair" id="editInsentifTanggal" class="form-control" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold mb-1">Status Pencairan <span class="text-danger">*</span></label>
                  <select name="status" id="editInsentifStatus" class="form-select" required>
                    <option value="dicairkan">Langsung Dicairkan</option>
                    <option value="draft">Draft (Belum Cair)</option>
                  </select>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label small fw-semibold mb-1">Nominal Insentif Bruto <span class="text-danger">*</span></label>
                <div class="input-group">
                  <span class="input-group-text bg-light fw-semibold text-muted">Rp</span>
                  <input type="number" name="nominal_bruto" id="editInsentifBruto" class="form-control" min="1000" step="1000" required>
                </div>
              </div>

              <div class="mb-0">
                <label class="form-label small fw-semibold mb-1">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                <textarea name="catatan" id="editInsentifCatatan" rows="2" class="form-control" placeholder="Nomor SK panitia atau keterangan tambahan..."></textarea>
              </div>
            </div>

            <div class="modal-footer border-top bg-light bg-opacity-50 px-4 py-3">
              <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm px-3"><i class="bi bi-check2-circle me-1"></i>Simpan Perubahan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- Modal Import Excel Insentif Panitia --}}
    <div class="modal fade" id="importInsentifModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" style="max-width: 560px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-bottom px-4 py-3">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 38px; height: 38px; font-size: 18px;">
                <i class="bi bi-file-earmark-spreadsheet"></i>
              </div>
              <div>
                <h5 class="modal-title fs-6 fw-bold mb-0">Import Excel Insentif Panitia</h5>
                <div class="text-muted" style="font-size: 11.5px;">Mendukung semua format Excel: .xlsx, .xls, .xlsm, .ods, &amp; .csv (maks. 10 MB).</div>
              </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>

          <form method="POST" action="{{ route('insentif-panitia.import') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-body px-4 py-3">
              <div class="p-3 rounded-3 border bg-light mb-3 small">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                  <span class="fw-semibold"><i class="bi bi-info-circle text-primary me-1"></i>Panduan Format Kolom</span>
                  <a href="{{ route('insentif-panitia.template') }}" class="btn btn-success btn-sm py-1 px-2" style="font-size: 11.5px;">
                    <i class="bi bi-download me-1"></i>Unduh Template (.xlsx)
                  </a>
                </div>
                <ul class="mb-0 ps-3 text-muted" style="font-size: 11.5px; line-height: 1.55;">
                  <li><strong>Nama Pegawai / NUP</strong>: bisa diisi Nama Pegawai atau NUP (otomatis dicocokkan).</li>
                  <li><strong>Tanggal Pencairan</strong>: format <code>YYYY-MM-DD</code> atau format tanggal Excel.</li>
                  <li><strong>Status</strong>: isi <code>dicairkan</code> (otomatis potong pinjaman aktif ≤ 50%) atau <code>draft</code>.</li>
                </ul>
              </div>

              <div class="mb-0">
                <label class="form-label small fw-semibold mb-1">Pilih File Excel / CSV <span class="text-danger">*</span></label>
                <input type="file" name="file" class="form-control" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
              </div>
            </div>

            <div class="modal-footer border-top bg-light bg-opacity-50 px-4 py-3">
              <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm px-3"><i class="bi bi-upload me-1"></i>Proses Import</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- Modal Kelola Tahun Aktif Insentif --}}
    <div class="modal fade" id="kelolaTahunInsentifModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" style="max-width: 560px;">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
          <div class="modal-header border-bottom px-4 py-3">
            <div class="d-flex align-items-center gap-2">
              <div class="rounded-3 d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 38px; height: 38px; font-size: 18px;">
                <i class="bi bi-calendar-check"></i>
              </div>
              <div>
                <h5 class="modal-title fs-6 fw-bold mb-0">Pengaturan Tahun Aktif Insentif</h5>
                <div class="text-muted" style="font-size: 11.5px;">Tahun berstatus <strong>Aktif</strong> tampil di Portal Staff; tahun <strong>Nonaktif</strong> diarsipkan.</div>
              </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>

          <div class="modal-body px-4 py-3">
            <form method="POST" action="{{ route('insentif-panitia.tahun.store') }}" class="row g-2 align-items-end mb-3 pb-3 border-bottom">
              @csrf
              <div class="col-4">
                <label class="form-label small fw-semibold mb-1">Tambah Tahun</label>
                <input type="number" name="tahun" class="form-control form-control-sm" min="2020" max="2100" value="{{ now('Asia/Jakarta')->format('Y') }}" required>
              </div>
              <div class="col-5">
                <label class="form-label small fw-semibold mb-1">Keterangan</label>
                <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Opsional (TA 2026/2027)">
              </div>
              <div class="col-3">
                <input type="hidden" name="is_active" value="1">
                <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-plus-lg me-1"></i>Simpan</button>
              </div>
            </form>

            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th>Tahun</th>
                    <th>Keterangan</th>
                    <th class="text-center">Status Portal Staff</th>
                    <th class="text-end">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($tahunList as $th)
                    <tr>
                      <td class="fw-bold">{{ $th->tahun }}</td>
                      <td class="text-muted">{{ $th->keterangan ?: '-' }}</td>
                      <td class="text-center">
                        @if ($th->is_active)
                          <span class="badge rounded-pill bg-success-subtle text-success px-2 py-1">Aktif (Tampil)</span>
                        @else
                          <span class="badge rounded-pill bg-secondary-subtle text-secondary px-2 py-1">Nonaktif (Arsip)</span>
                        @endif
                      </td>
                      <td class="text-end">
                        <form method="POST" action="{{ route('insentif-panitia.tahun.toggle', $th) }}" class="d-inline">
                          @csrf
                          @method('PATCH')
                          <button type="submit" class="btn btn-sm {{ $th->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                            {{ $th->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                          </button>
                        </form>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="4" class="text-center text-muted py-3">Belum ada pengaturan tahun insentif.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

          <div class="modal-footer border-top bg-light bg-opacity-50 px-4 py-2">
            <button type="button" class="btn btn-light border btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const activeLoans = @json($activeLoans);
  const pegEl = document.getElementById('insentifPegawaiSelect');
  const brutoEl = document.getElementById('insentifBrutoInput');
  const persenEl = document.getElementById('insentifPersenInput');
  const statusEl = document.getElementById('insentifStatusSelect');
  const alertBox = document.getElementById('insentifLoanAlert');
  const detailEl = document.getElementById('insentifLoanDetail');
  const simPot = document.getElementById('insentifSimPotongan');
  const simBersih = document.getElementById('insentifSimBersih');

  function updatePreview() {
    if (!pegEl || !brutoEl) return;
    const pegId = pegEl.value;
    const loan = activeLoans[pegId] || null;
    const bruto = Math.max(0, parseInt(brutoEl.value || '0', 10));
    const persen = Math.min(50, Math.max(0, parseFloat(persenEl?.value || '0')));
    const isDicairkan = !statusEl || statusEl.value === 'dicairkan';

    if (loan) {
      alertBox?.classList.remove('d-none');
      if (detailEl) {
        detailEl.innerHTML = `${loan.jenis} • Sisa: <strong>Rp ${loan.sisa.toLocaleString('id-ID')}</strong>` +
          (loan.denda > 0 ? ` + Denda: <strong class="text-danger">Rp ${loan.denda.toLocaleString('id-ID')}</strong>` : '');
      }
    } else {
      alertBox?.classList.add('d-none');
    }

    let potongan = 0;
    if (loan && isDicairkan && bruto > 0 && persen > 0) {
      potongan = Math.min(Math.round(bruto * (persen / 100)), loan.total_tagihan);
    }
    const bersih = Math.max(0, bruto - potongan);
    if (simPot) simPot.textContent = 'Rp ' + potongan.toLocaleString('id-ID');
    if (simBersih) simBersih.textContent = 'Rp ' + bersih.toLocaleString('id-ID');
  }

  if (window.jQuery && jQuery.fn.select2 && pegEl) {
    const $peg = jQuery(pegEl);
    $peg.select2({
      dropdownParent: jQuery('#addInsentifModal'),
      placeholder: '-- Cari & Pilih Pegawai --',
      allowClear: true,
      width: '100%',
    }).on('change', updatePreview);
  }

  [pegEl, brutoEl, persenEl, statusEl].forEach(el => {
    if (!el) return;
    el.addEventListener('input', updatePreview);
    el.addEventListener('change', updatePreview);
  });
  updatePreview();

  // Edit modal initialization + Select2
  const editForm = document.getElementById('editInsentifForm');
  const editPegEl = document.getElementById('editInsentifPegawai');
  const editKegiatanEl = document.getElementById('editInsentifKegiatan');
  const editJabatanEl = document.getElementById('editInsentifJabatan');
  const editTanggalEl = document.getElementById('editInsentifTanggal');
  const editStatusEl = document.getElementById('editInsentifStatus');
  const editBrutoEl = document.getElementById('editInsentifBruto');
  const editCatatanEl = document.getElementById('editInsentifCatatan');
  const editLockedNote = document.getElementById('editInsentifLockedNote');

  if (window.jQuery && jQuery.fn.select2 && editPegEl) {
    jQuery(editPegEl).select2({
      dropdownParent: jQuery('#editInsentifModal'),
      placeholder: '-- Cari & Pilih Pegawai --',
      width: '100%',
    });
  }

  document.querySelectorAll('.btn-edit-insentif').forEach(btn => {
    btn.addEventListener('click', function () {
      if (!editForm) return;
      editForm.action = this.dataset.action || '';
      const locked = this.dataset.hasDeduction === '1';

      if (editPegEl) {
        editPegEl.value = this.dataset.pegawaiId || '';
        editPegEl.disabled = locked;
        if (window.jQuery && jQuery.fn.select2) {
          jQuery(editPegEl).val(this.dataset.pegawaiId || '').trigger('change');
        }
      }
      if (editKegiatanEl) editKegiatanEl.value = this.dataset.namaKegiatan || '';
      if (editJabatanEl) editJabatanEl.value = this.dataset.jabatanPanitia || '';
      if (editTanggalEl) editTanggalEl.value = this.dataset.tanggalCair || '';
      if (editStatusEl) {
        editStatusEl.value = this.dataset.status || 'dicairkan';
        editStatusEl.disabled = locked;
      }
      if (editBrutoEl) {
        editBrutoEl.value = this.dataset.nominalBruto || '';
        editBrutoEl.disabled = locked;
      }
      if (editCatatanEl) editCatatanEl.value = this.dataset.catatan || '';
      if (editLockedNote) editLockedNote.classList.toggle('d-none', !locked);
    });
  });
});
</script>
@endpush
