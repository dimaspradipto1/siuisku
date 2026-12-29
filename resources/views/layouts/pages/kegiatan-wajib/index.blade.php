@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Kegiatan Wajib &amp; Potongan Ketidakhadiran</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Kegiatan Wajib</span>
          </nav>
        </div>
        @if ($canCreate)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#createKegiatanModal">
              <i class="bi bi-plus-lg me-1"></i>Tambah Kegiatan Wajib
            </button>
          </div>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Gagal menyimpan data:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">
                  Total Kegiatan Wajib {{ $tahun > 0 ? "({$tahun})" : '(Semua Tahun)' }}
                </div>
                <div class="fs-4 fw-bold text-primary mt-1">{{ $summary['total_kegiatan'] }} <span class="fs-6 fw-normal text-muted">kegiatan</span></div>
              </div>
              <span class="badge bg-primary-subtle text-primary p-2 rounded-3"><i class="bi bi-calendar-event fs-5"></i></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Staff Tidak Hadir (Kena Potong)</div>
                <div class="fs-4 fw-bold text-danger mt-1">{{ $summary['total_tidak_hadir'] }} <span class="fs-6 fw-normal text-muted">catatan</span></div>
              </div>
              <span class="badge bg-danger-subtle text-danger p-2 rounded-3"><i class="bi bi-person-x fs-5"></i></span>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3 d-flex justify-content-between align-items-center">
              <div>
                <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Total Potongan Tersinkron</div>
                <div class="fs-4 fw-bold text-success mt-1">Rp {{ number_format($summary['total_nominal'], 0, ',', '.') }}</div>
              </div>
              <span class="badge bg-success-subtle text-success p-2 rounded-3"><i class="bi bi-cash-coin fs-5"></i></span>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-top border-success shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0">Daftar Kegiatan Wajib</h5>
            <small class="text-muted">Klik tombol <i class="bi bi-person-plus text-success"></i> untuk menambah staff tidak hadir, atau <i class="bi bi-eye text-info"></i> untuk melihat detail kegiatan &amp; daftar staff tidak hadir.</small>
          </div>
          <form method="GET" action="{{ route('kegiatan-wajib.index') }}" class="d-flex align-items-center gap-2">
            <select name="tahun" class="form-select form-select-sm" style="width: 145px;" onchange="this.form.submit()">
              <option value="0" @selected($tahun === 0)>Semua Tahun</option>
              @foreach ($availableYears as $yr)
                <option value="{{ $yr }}" @selected($tahun === $yr)>Tahun {{ $yr }}</option>
              @endforeach
            </select>
          </form>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table id="kegiatanWajibTable" class="table table-hover align-middle w-100" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th style="width: 40px;" class="text-center">#</th>
                  <th>Tanggal</th>
                  <th>Nama Kegiatan &amp; Tempat</th>
                  <th class="text-center">Periode Gaji</th>
                  <th class="text-end">Potongan / Staff</th>
                  <th class="text-center">Tidak Hadir</th>
                  <th class="text-end">Total Potongan</th>
                  <th class="text-center" style="width: 185px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($items as $idx => $item)
                  @php
                    $pesertaPayload = $item->pesertas->map(fn ($p) => [
                        'id' => $p->id,
                        'pegawai_id' => $p->pegawai_id,
                        'nip' => $p->pegawai?->nip ?: '-',
                        'nama' => $p->pegawai?->nama ?: '-',
                        'unit' => $p->pegawai?->unitKerja?->nama ?: '-',
                        'status' => $p->status,
                        'status_label' => $p->statusLabel(),
                        'status_badge' => $p->statusBadgeClass(),
                        'nominal' => (int) $p->nominal_potongan,
                        'periode' => $p->potonganPegawai?->periode_kode,
                        'keterangan' => $p->keterangan ?: '-',
                        'update_url' => route('kegiatan-wajib.peserta.update', [$item, $p]),
                        'delete_url' => route('kegiatan-wajib.peserta.destroy', [$item, $p]),
                    ])->values();
                  @endphp
                  <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-nowrap fw-semibold" data-order="{{ $item->tanggal?->format('Y-m-d') }}">
                      {{ $item->tanggal?->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td>
                      <div class="fw-semibold">{{ $item->nama }}</div>
                      @if ($item->tempat)
                        <div class="small text-muted"><i class="bi bi-geo-alt me-1"></i>{{ $item->tempat }}</div>
                      @endif
                    </td>
                    <td class="text-center">
                      <span class="badge bg-primary-subtle text-primary">{{ $item->periode_kode }}</span>
                    </td>
                    <td class="text-end fw-semibold text-nowrap" data-order="{{ $item->nominal_potongan }}">
                      Rp {{ number_format($item->nominal_potongan, 0, ',', '.') }}
                    </td>
                    <td class="text-center text-nowrap" data-order="{{ $item->kena_potong_count }}">
                      <span class="badge bg-danger-subtle text-danger">{{ $item->kena_potong_count }} Kena Potong</span>
                      @if ($item->izin_count > 0)
                        <span class="badge bg-info-subtle text-info">{{ $item->izin_count }} Izin</span>
                      @endif
                    </td>
                    <td class="text-end fw-bold text-danger text-nowrap" data-order="{{ (int) ($item->total_potongan ?? 0) }}">
                      Rp {{ number_format((int) ($item->total_potongan ?? 0), 0, ',', '.') }}
                    </td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)
                        <button type="button"
                                class="btn btn-sm btn-success btn-add-peserta-row"
                                title="Tambah Staff Tidak Hadir"
                                data-store-url="{{ route('kegiatan-wajib.peserta.store', $item) }}"
                                data-nama="{{ $item->nama }}"
                                data-nominal="{{ $item->nominal_potongan }}"
                                data-periode="{{ $item->periode_kode }}"
                                data-recorded='@json($item->pesertas->pluck("pegawai_id")->values())'>
                          <i class="bi bi-person-plus"></i>
                        </button>
                      @endif
                      <button type="button"
                              class="btn btn-sm btn-info text-white btn-view-kegiatan-row"
                              title="View Kegiatan &amp; Daftar Tidak Hadir"
                              data-nama="{{ $item->nama }}"
                              data-tanggal="{{ $item->tanggal?->locale('id')->translatedFormat('l, d F Y') }}"
                              data-tempat="{{ $item->tempat ?: '-' }}"
                              data-periode="{{ $item->periode_kode }}"
                              data-nominal="{{ $item->nominal_potongan }}"
                              data-keterangan="{{ $item->keterangan ?: '-' }}"
                              data-undangan-url="{{ $item->file_undangan ? route('kegiatan-wajib.undangan', $item) : '' }}"
                              data-pesertas='@json($pesertaPayload)'>
                        <i class="bi bi-eye"></i>
                      </button>
                      @if ($canUpdate)
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-edit-kegiatan-row"
                                title="Ubah Kegiatan / Nominal"
                                data-action="{{ route('kegiatan-wajib.update', $item) }}"
                                data-nama="{{ $item->nama }}"
                                data-tanggal="{{ $item->tanggal?->format('Y-m-d') }}"
                                data-periode="{{ $item->periode_kode }}"
                                data-nominal="{{ $item->nominal_potongan }}"
                                data-tempat="{{ $item->tempat }}"
                                data-keterangan="{{ $item->keterangan }}">
                          <i class="bi bi-pencil"></i>
                        </button>
                      @endif
                      @if ($canDelete)
                        <form action="{{ route('kegiatan-wajib.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus kegiatan '{{ $item->nama }}'? Seluruh potongan kegiatan terkait pada Slip Gaji juga akan ikut terhapus." data-confirm-title="Hapus Kegiatan Wajib?" data-confirm-btn="Ya, Hapus">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Kegiatan">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  {{-- Modal Tambah Kegiatan Wajib --}}
  @if ($canCreate)
    <div class="modal fade" id="createKegiatanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('kegiatan-wajib.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-calendar-plus text-success me-1"></i>Tambah Kegiatan Wajib</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label small fw-semibold">Nama Kegiatan Wajib <span class="text-danger">*</span></label>
                  <input type="text" name="nama" class="form-control form-control-sm" placeholder="Contoh: Pengajian Bulanan Isra Mi'raj" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tanggal Kegiatan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal" id="kwTanggal" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Periode Potong Gaji (YYYY-MM)</label>
                  <input type="month" name="periode_kode" id="kwPeriode" class="form-control form-control-sm" value="{{ \App\Models\KegiatanWajib::defaultPeriodeKodeForDate(now('Asia/Jakarta')) }}">
                  <small class="text-muted" style="font-size: 10.5px;">Otomatis ikut cut-off 25–25, bisa diubah manual.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Nominal Potongan Tidak Hadir (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="nominal_potongan" class="form-control form-control-sm" min="0" step="1000" placeholder="Contoh: 100000" required>
                  <small class="text-muted" style="font-size: 10.5px;">Diset 1 kali, otomatis berlaku untuk semua staff tidak hadir.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tempat</label>
                  <input type="text" name="tempat" class="form-control form-control-sm" placeholder="Contoh: Aula Ibnu Sina">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Lampiran Surat Undangan (PDF / JPG / PNG, maks 5 MB)</label>
                  <input type="file" name="file_undangan" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Keterangan</label>
                  <textarea name="keterangan" rows="2" class="form-control form-control-sm" placeholder="Catatan tambahan (opsional)"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Simpan Kegiatan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  {{-- Modal Edit Kegiatan Wajib --}}
  @if ($canUpdate)
    <div class="modal fade" id="editKegiatanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form id="editKegiatanForm" method="POST" action="" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="from" value="index">
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-pencil-square text-primary me-1"></i>Ubah Kegiatan Wajib</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="alert alert-info py-2 small mb-3">
                <i class="bi bi-info-circle me-1"></i>Jika nominal potongan atau periode diubah, seluruh potongan staff pada kegiatan ini otomatis diperbarui di Slip Gaji.
              </div>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label small fw-semibold">Nama Kegiatan Wajib <span class="text-danger">*</span></label>
                  <input type="text" name="nama" id="editKwNama" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tanggal Kegiatan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal" id="editKwTanggal" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Periode Potong Gaji (YYYY-MM)</label>
                  <input type="month" name="periode_kode" id="editKwPeriode" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Nominal Potongan (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="nominal_potongan" id="editKwNominal" class="form-control form-control-sm" min="0" step="1000" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tempat</label>
                  <input type="text" name="tempat" id="editKwTempat" class="form-control form-control-sm">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Ganti Lampiran Surat Undangan (Opsional)</label>
                  <input type="file" name="file_undangan" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Keterangan</label>
                  <textarea name="keterangan" id="editKwKeterangan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check-lg me-1"></i>Simpan Perubahan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- Modal Tambah Staff Tidak Hadir (dari Button User di DataTable) --}}
    <div class="modal fade" id="addPesertaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <form id="addPesertaForm" method="POST" action="">
            @csrf
            <input type="hidden" name="from" value="index">
            <div class="modal-header">
              <div>
                <h5 class="modal-title mb-0"><i class="bi bi-person-plus text-success me-1"></i>Tambah Staff Tidak Hadir</h5>
                <small class="text-muted" id="addPesertaSubtitle"></small>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-2 mb-3">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Status Ketidakhadiran <span class="text-danger">*</span></label>
                  <select name="status" id="addPesertaStatus" class="form-select form-select-sm" required>
                    <option value="{{ \App\Models\KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN }}" id="optKenaPotong">
                      Tidak Hadir — Kena Potong
                    </option>
                    <option value="{{ \App\Models\KegiatanWajibPeserta::STATUS_IZIN }}">
                      Izin / Sakit — Bebas Potong (Rp 0)
                    </option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Keterangan (Opsional)</label>
                  <input type="text" name="keterangan" id="addPesertaKet" class="form-control form-control-sm" placeholder="Contoh: Tidak hadir tanpa konfirmasi">
                </div>
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-6">
                  <input type="text" id="pesertaSearchInput" class="form-control form-control-sm" placeholder="Cari nama atau NUP staff...">
                </div>
                <div class="col-md-6">
                  <select id="pesertaUnitFilter" class="form-select form-select-sm">
                    <option value="">-- Semua Unit Kerja --</option>
                    @foreach ($unitKerjas as $uk)
                      <option value="{{ $uk->id }}">{{ $uk->nama }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div class="d-flex justify-content-between align-items-center bg-light border rounded-top px-3 py-2">
                <div class="form-check mb-0">
                  <input class="form-check-input" type="checkbox" id="checkAllVisiblePeserta">
                  <label class="form-check-label small fw-semibold" for="checkAllVisiblePeserta">Pilih Semua yang Tampil</label>
                </div>
                <span class="badge bg-primary" id="selectedPesertaCount">0 staff dipilih</span>
              </div>

              <div class="border border-top-0 rounded-bottom" style="max-height: 300px; overflow-y: auto;">
                @foreach ($allPegawais as $pg)
                  <label class="d-flex align-items-center gap-2 px-3 py-2 border-bottom peserta-pick-row mb-0"
                         style="cursor: pointer; font-size: 12.5px;"
                         data-id="{{ $pg->id }}"
                         data-name="{{ mb_strtolower($pg->nama.' '.$pg->nip) }}"
                         data-unit="{{ $pg->unit_kerja_id }}">
                    <input type="checkbox" name="pegawai_ids[]" value="{{ $pg->id }}" class="form-check-input peserta-checkbox mt-0">
                    <div class="flex-grow-1">
                      <div class="fw-semibold">{{ $pg->nama }}</div>
                      <small class="text-muted">{{ $pg->nip ?: '-' }} • {{ $pg->unitKerja?->nama ?: '-' }}</small>
                    </div>
                  </label>
                @endforeach
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Simpan &amp; Sync ke Slip Gaji</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  {{-- Modal View Detail Kegiatan & Daftar Staff Tidak Hadir --}}
  <div class="modal fade" id="viewKegiatanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <div>
            <h5 class="modal-title mb-0 text-white" id="viewKwTitle">Detail Kegiatan Wajib</h5>
            <small class="text-white-50" id="viewKwMeta"></small>
          </div>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 mb-3">
            <div class="col-md-3">
              <div class="p-2 border rounded bg-light">
                <div class="text-muted" style="font-size: 11px;">Periode Potong Gaji</div>
                <div class="fw-bold text-primary" id="viewKwPeriode">-</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="p-2 border rounded bg-light">
                <div class="text-muted" style="font-size: 11px;">Nominal Potongan / Staff</div>
                <div class="fw-bold text-danger" id="viewKwNominal">Rp 0</div>
              </div>
            </div>
            <div class="col-md-3">
              <div class="p-2 border rounded bg-light">
                <div class="text-muted" style="font-size: 11px;">Jumlah Tidak Hadir</div>
                <div class="fw-bold" id="viewKwCount">0 staff</div>
              </div>
            </div>
            <div class="col-md-3 d-flex align-items-center justify-content-end">
              <a href="#" id="viewKwUndanganBtn" target="_blank" class="btn btn-sm btn-outline-info d-none">
                <i class="bi bi-file-earmark-pdf me-1"></i>Lihat Surat Undangan
              </a>
            </div>
          </div>

          <div class="small text-muted mb-2" id="viewKwKeterangan"></div>

          <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th style="width: 40px;" class="text-center">#</th>
                  <th>NUP</th>
                  <th>Nama Pegawai &amp; Unit</th>
                  <th>Nama Kegiatan</th>
                  <th class="text-center">Status</th>
                  <th class="text-end">Potongan</th>
                  <th>Keterangan</th>
                  @if ($canUpdate || $canDelete)
                    <th class="text-center" style="width: 110px;">Aksi</th>
                  @endif
                </tr>
              </thead>
              <tbody id="viewKwPesertaBody"></tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    (function () {
      const csrfToken = @json(csrf_token());
      const canUpdate = @json($canUpdate);
      const canDelete = @json($canDelete);
      const statusTanpaKet = @json(\App\Models\KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN);
      const statusIzin = @json(\App\Models\KegiatanWajibPeserta::STATUS_IZIN);

      function formatRp(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
      }

      function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function (m) {
          return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
      }

      // Initialize DataTable
      document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.DataTable !== 'undefined' && document.getElementById('kegiatanWajibTable')) {
          new window.DataTable('#kegiatanWajibTable', {
            pageLength: 10,
            order: [[1, 'desc']],
            columnDefs: [{ orderable: false, targets: [0, 7] }],
            language: {
              search: 'Cari Kegiatan:',
              lengthMenu: 'Tampilkan _MENU_ data',
              info: 'Menampilkan _START_ sampai _END_ dari _TOTAL_ kegiatan',
              infoEmpty: 'Belum ada data kegiatan wajib',
              zeroRecords: 'Tidak ada kegiatan yang cocok',
              emptyTable: 'Belum ada Kegiatan Wajib. Klik Tambah Kegiatan Wajib untuk memulai.',
              paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            }
          });
        }
      });

      // Auto-compute periode_kode (cut-off 25-25) on create modal
      const tglInput = document.getElementById('kwTanggal');
      const periodeInput = document.getElementById('kwPeriode');
      tglInput?.addEventListener('change', function () {
        if (!this.value || !periodeInput) return;
        const parts = this.value.split('-').map(Number);
        if (parts.length !== 3) return;
        let [y, m, d] = parts;
        if (d > 25) {
          m += 1;
          if (m > 12) { m = 1; y += 1; }
        }
        periodeInput.value = `${y}-${String(m).padStart(2, '0')}`;
      });

      // Modal Edit Kegiatan
      const editModalEl = document.getElementById('editKegiatanModal');
      const editFormEl = document.getElementById('editKegiatanForm');
      document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-edit-kegiatan-row');
        if (!btn || !editModalEl || !editFormEl) return;
        editFormEl.action = btn.dataset.action;
        document.getElementById('editKwNama').value = btn.dataset.nama || '';
        document.getElementById('editKwTanggal').value = btn.dataset.tanggal || '';
        document.getElementById('editKwPeriode').value = btn.dataset.periode || '';
        document.getElementById('editKwNominal').value = btn.dataset.nominal || '0';
        document.getElementById('editKwTempat').value = btn.dataset.tempat || '';
        document.getElementById('editKwKeterangan').value = btn.dataset.keterangan || '';
        bootstrap.Modal.getOrCreateInstance(editModalEl).show();
      });

      // Modal Tambah Staff Tidak Hadir (Button User)
      const addModalEl = document.getElementById('addPesertaModal');
      const addFormEl = document.getElementById('addPesertaForm');
      const searchEl = document.getElementById('pesertaSearchInput');
      const unitEl = document.getElementById('pesertaUnitFilter');
      const checkAllEl = document.getElementById('checkAllVisiblePeserta');
      const countEl = document.getElementById('selectedPesertaCount');
      const pickRows = Array.from(document.querySelectorAll('.peserta-pick-row'));
      let currentRecordedIds = new Set();

      function updateSelectedCount() {
        const checked = document.querySelectorAll('.peserta-checkbox:checked').length;
        if (countEl) countEl.textContent = `${checked} staff dipilih`;
      }

      function filterPickRows() {
        const q = (searchEl?.value || '').trim().toLowerCase();
        const u = unitEl?.value || '';
        pickRows.forEach(function (row) {
          const isRecorded = currentRecordedIds.has(Number(row.dataset.id));
          const matchText = !q || (row.dataset.name || '').includes(q);
          const matchUnit = !u || String(row.dataset.unit || '') === String(u);
          row.classList.toggle('d-none', isRecorded || !(matchText && matchUnit));
        });
        if (checkAllEl) checkAllEl.checked = false;
      }

      searchEl?.addEventListener('input', filterPickRows);
      unitEl?.addEventListener('change', filterPickRows);
      checkAllEl?.addEventListener('change', function () {
        const checked = this.checked;
        pickRows.forEach(function (row) {
          if (!row.classList.contains('d-none')) {
            const cb = row.querySelector('.peserta-checkbox');
            if (cb) cb.checked = checked;
          }
        });
        updateSelectedCount();
      });
      document.querySelectorAll('.peserta-checkbox').forEach(function (cb) {
        cb.addEventListener('change', updateSelectedCount);
      });

      document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-add-peserta-row');
        if (!btn || !addModalEl || !addFormEl) return;

        addFormEl.action = btn.dataset.storeUrl;
        const nominal = Number(btn.dataset.nominal || 0);
        const periode = btn.dataset.periode || '-';
        document.getElementById('addPesertaSubtitle').innerHTML =
          `Kegiatan: <strong>${escapeHtml(btn.dataset.nama)}</strong> • Potongan: <strong>${formatRp(nominal)}</strong> (Periode ${escapeHtml(periode)})`;
        document.getElementById('optKenaPotong').textContent = `Tidak Hadir — Kena Potong (${formatRp(nominal)})`;
        document.getElementById('addPesertaStatus').value = statusTanpaKet;
        document.getElementById('addPesertaKet').value = '';
        if (searchEl) searchEl.value = '';
        if (unitEl) unitEl.value = '';

        let recorded = [];
        try { recorded = JSON.parse(btn.dataset.recorded || '[]'); } catch (_) {}
        currentRecordedIds = new Set(recorded.map(Number));

        document.querySelectorAll('.peserta-checkbox').forEach(function (cb) { cb.checked = false; });
        filterPickRows();
        updateSelectedCount();
        bootstrap.Modal.getOrCreateInstance(addModalEl).show();
      });

      // Modal View Detail Kegiatan & Daftar Staff Tidak Hadir (Button View)
      const viewModalEl = document.getElementById('viewKegiatanModal');
      document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-view-kegiatan-row');
        if (!btn || !viewModalEl) return;

        document.getElementById('viewKwTitle').textContent = btn.dataset.nama || 'Detail Kegiatan';
        document.getElementById('viewKwMeta').textContent = `${btn.dataset.tanggal || '-'} • ${btn.dataset.tempat || '-'}`;
        document.getElementById('viewKwPeriode').textContent = btn.dataset.periode || '-';
        document.getElementById('viewKwNominal').textContent = formatRp(btn.dataset.nominal || 0);
        const ket = btn.dataset.keterangan && btn.dataset.keterangan !== '-' ? `Keterangan: ${btn.dataset.keterangan}` : '';
        document.getElementById('viewKwKeterangan').textContent = ket;

        const undanganBtn = document.getElementById('viewKwUndanganBtn');
        if (btn.dataset.undanganUrl) {
          undanganBtn.href = btn.dataset.undanganUrl;
          undanganBtn.classList.remove('d-none');
        } else {
          undanganBtn.classList.add('d-none');
        }

        let pesertas = [];
        try { pesertas = JSON.parse(btn.dataset.pesertas || '[]'); } catch (_) {}
        document.getElementById('viewKwCount').textContent = `${pesertas.length} staff`;

        const tbody = document.getElementById('viewKwPesertaBody');
        const colSpan = (canUpdate || canDelete) ? 8 : 7;
        const namaKegiatan = btn.dataset.nama || '-';
        const tglKegiatan = btn.dataset.tanggal || '-';
        if (!pesertas.length) {
          tbody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-muted py-4">Belum ada staff yang dicatat tidak hadir pada kegiatan <strong>${escapeHtml(namaKegiatan)}</strong>.</td></tr>`;
        } else {
          tbody.innerHTML = pesertas.map(function (p, i) {
            const nextStatus = p.status === statusTanpaKet ? statusIzin : statusTanpaKet;
            const toggleTitle = nextStatus === statusIzin ? 'Ubah ke Izin (Bebas Potong)' : 'Ubah ke Kena Potong';
            let aksiHtml = '';
            if (canUpdate || canDelete) {
              aksiHtml = '<td class="text-center text-nowrap">';
              if (canUpdate) {
                aksiHtml += `
                  <form method="POST" action="${escapeHtml(p.update_url)}" class="d-inline">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="from" value="index">
                    <input type="hidden" name="status" value="${nextStatus}">
                    <input type="hidden" name="keterangan" value="${escapeHtml(p.keterangan === '-' ? '' : p.keterangan)}">
                    <button type="submit" class="btn btn-sm btn-outline-primary" title="${toggleTitle}">
                      <i class="bi bi-arrow-left-right"></i>
                    </button>
                  </form>`;
              }
              if (canDelete) {
                aksiHtml += `
                  <form method="POST" action="${escapeHtml(p.delete_url)}" class="d-inline" onsubmit="return confirm('Hapus ${escapeHtml(p.nama)} dari daftar tidak hadir? Potongan di Slip Gaji akan ikut terhapus.')">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="DELETE">
                    <input type="hidden" name="from" value="index">
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>`;
              }
              aksiHtml += '</td>';
            }
            return `
              <tr>
                <td class="text-center">${i + 1}</td>
                <td class="text-nowrap">${escapeHtml(p.nip)}</td>
                <td>
                  <div class="fw-semibold">${escapeHtml(p.nama)}</div>
                  <small class="text-muted">${escapeHtml(p.unit)}</small>
                </td>
                <td>
                  <div class="fw-semibold">${escapeHtml(namaKegiatan)}</div>
                  <small class="text-muted">${escapeHtml(tglKegiatan)}</small>
                </td>
                <td class="text-center"><span class="badge ${escapeHtml(p.status_badge)}">${escapeHtml(p.status_label)}</span></td>
                <td class="text-end fw-semibold text-nowrap ${p.nominal > 0 ? 'text-danger' : 'text-muted'}">${formatRp(p.nominal)}</td>
                <td>${escapeHtml(p.keterangan)}</td>
                ${aksiHtml}
              </tr>`;
          }).join('');
        }

        bootstrap.Modal.getOrCreateInstance(viewModalEl).show();
      });
    })();
  </script>
@endpush
