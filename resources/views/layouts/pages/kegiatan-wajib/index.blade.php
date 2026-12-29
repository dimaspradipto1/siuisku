@extends('layouts.dashboard.template')

@push('style')
  <style>
    .kw-shell {
      --kw-ink: #0f172a;
      --kw-muted: #64748b;
      --kw-border: #e2e8f0;
      --kw-surface: #ffffff;
      --kw-subtle: #f8fafc;
      --kw-brand: #1e3a8a;
      --kw-danger: #b91c1c;
      --kw-success: #047857;
    }

    .kw-num {
      font-variant-numeric: tabular-nums;
    }

    /* Unified Architectural Metric Strip (No pastel icon-box clichés) */
    .kw-metric-strip {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      background: var(--kw-surface);
      border: 1px solid var(--kw-border);
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .kw-metric-cell {
      padding: 1rem 1.25rem;
      position: relative;
      transition: background-color 0.15s ease;
    }

    .kw-metric-cell + .kw-metric-cell {
      border-left: 1px solid var(--kw-border);
    }

    .kw-metric-label {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.05em;
      text-transform: uppercase;
      color: var(--kw-muted);
      margin-bottom: 0.35rem;
    }

    .kw-metric-value {
      font-size: 1.45rem;
      font-weight: 700;
      color: var(--kw-ink);
      line-height: 1.2;
    }

    .kw-metric-sub {
      font-size: 12px;
      color: var(--kw-muted);
      margin-top: 0.25rem;
    }

    /* Main Card & Table */
    .kw-card {
      background: var(--kw-surface);
      border: 1px solid var(--kw-border);
      border-radius: 12px;
      box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
      overflow: hidden;
    }

    .kw-card-header {
      padding: 1rem 1.25rem;
      border-bottom: 1px solid var(--kw-border);
      background: var(--kw-surface);
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 0.75rem;
    }

    .kw-table {
      font-size: 12.5px;
      margin-bottom: 0;
    }

    .kw-table thead th {
      background: var(--kw-subtle);
      color: #475569;
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      border-bottom: 1px solid var(--kw-border);
      padding: 0.7rem 0.75rem;
      white-space: nowrap;
    }

    .kw-table tbody td {
      padding: 0.75rem;
      border-bottom: 1px solid #f1f5f9;
      vertical-align: middle;
      color: var(--kw-ink);
    }

    .kw-table tbody tr:hover {
      background-color: #f8fafc;
    }

    /* Understated Editorial Tags */
    .kw-tag {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      padding: 0.2rem 0.55rem;
      font-size: 11.5px;
      font-weight: 600;
      border-radius: 6px;
      border: 1px solid transparent;
      line-height: 1.3;
    }

    .kw-tag-neutral {
      background: #f1f5f9;
      color: #334155;
      border-color: #e2e8f0;
    }

    .kw-tag-danger {
      background: #fef2f2;
      color: #b91c1c;
      border-color: #fecaca;
    }

    .kw-tag-info {
      background: #eff6ff;
      color: #1d4ed8;
      border-color: #bfdbfe;
    }

    .kw-tag-success {
      background: #ecfdf5;
      color: #047857;
      border-color: #a7f3d0;
    }

    /* Compact Action Buttons */
    .kw-action-group {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
    }

    .kw-icon-btn {
      width: 30px;
      height: 30px;
      padding: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 7px;
      border: 1px solid var(--kw-border);
      background: #fff;
      color: #334155;
      transition: all 0.15s ease;
    }

    .kw-icon-btn:hover {
      border-color: #cbd5e1;
      background: #f8fafc;
      color: #0f172a;
      transform: translateY(-1px);
    }

    .kw-icon-btn-add {
      background: #0f172a;
      border-color: #0f172a;
      color: #fff;
    }

    .kw-icon-btn-add:hover {
      background: #1e293b;
      border-color: #1e293b;
      color: #fff;
    }

    .kw-icon-btn-view:hover {
      border-color: #93c5fd;
      background: #eff6ff;
      color: #1d4ed8;
    }

    .kw-icon-btn-delete:hover {
      border-color: #fecaca;
      background: #fef2f2;
      color: #b91c1c;
    }

    /* Editorial Modals */
    .kw-modal .modal-content {
      border: 1px solid var(--kw-border);
      border-radius: 14px;
      box-shadow: 0 20px 45px rgba(15, 23, 42, 0.14);
      overflow: hidden;
    }

    .kw-modal .modal-header {
      background: var(--kw-surface);
      border-bottom: 1px solid var(--kw-border);
      padding: 1.15rem 1.4rem;
      position: relative;
    }

    .kw-modal .modal-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      height: 3px;
      background: var(--kw-brand);
    }

    .kw-modal .modal-body {
      padding: 1.25rem 1.4rem;
    }

    .kw-modal .modal-footer {
      background: var(--kw-subtle);
      border-top: 1px solid var(--kw-border);
      padding: 0.85rem 1.4rem;
    }

    .kw-modal-eyebrow {
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: var(--kw-brand);
      margin-bottom: 0.2rem;
    }

    .kw-modal-title {
      font-size: 1.125rem;
      font-weight: 700;
      color: var(--kw-ink);
      margin: 0;
      line-height: 1.3;
    }

    .kw-modal-meta {
      font-size: 12.5px;
      color: var(--kw-muted);
      margin-top: 0.25rem;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 0.5rem;
    }

    .kw-detail-strip {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      border: 1px solid var(--kw-border);
      border-radius: 10px;
      background: var(--kw-subtle);
      overflow: hidden;
      margin-bottom: 1rem;
    }

    .kw-detail-cell {
      padding: 0.75rem 1rem;
    }

    .kw-detail-cell + .kw-detail-cell {
      border-left: 1px solid var(--kw-border);
    }

    .kw-detail-label {
      font-size: 10.5px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--kw-muted);
      margin-bottom: 0.2rem;
    }

    .kw-detail-val {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--kw-ink);
    }

    .kw-pick-row {
      cursor: pointer;
      font-size: 12.5px;
      transition: background-color 0.12s ease;
    }

    .kw-pick-row:hover {
      background-color: #f8fafc;
    }

    .kw-pick-row:has(.peserta-checkbox:checked) {
      background-color: #eff6ff;
    }

    @media (max-width: 767.98px) {
      .kw-metric-strip,
      .kw-detail-strip {
        grid-template-columns: 1fr;
      }

      .kw-metric-cell + .kw-metric-cell,
      .kw-detail-cell + .kw-detail-cell {
        border-left: 0;
        border-top: 1px solid var(--kw-border);
      }
    }
  </style>
@endpush

@section('content')
  <main class="main kw-shell">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Kegiatan Wajib</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <span class="breadcrumb-item active">Kegiatan Wajib</span>
          </nav>
        </div>
        @if ($canCreate)
          <div class="page-header-actions">
            <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createKegiatanModal">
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

      <section class="kw-metric-strip mb-3" aria-label="Ringkasan Kegiatan Wajib">
        <div class="kw-metric-cell">
          <div class="kw-metric-label">Total Kegiatan Wajib</div>
          <div class="kw-metric-value kw-num">{{ $summary['total_kegiatan'] }}</div>
          <div class="kw-metric-sub">{{ $tahun > 0 ? "Periode Tahun {$tahun}" : 'Seluruh tahun tercatat' }}</div>
        </div>
        <div class="kw-metric-cell">
          <div class="kw-metric-label">Staff Tidak Hadir (Kena Potong)</div>
          <div class="kw-metric-value kw-num text-danger">{{ $summary['total_tidak_hadir'] }}</div>
          <div class="kw-metric-sub">Otomatis masuk komponen Potongan Kegiatan</div>
        </div>
        <div class="kw-metric-cell">
          <div class="kw-metric-label">Total Potongan Tersinkron</div>
          <div class="kw-metric-value kw-num" style="color: #047857;">Rp {{ number_format($summary['total_nominal'], 0, ',', '.') }}</div>
          <div class="kw-metric-sub">Terhubung langsung ke Slip Gaji periode terkait</div>
        </div>
      </section>

      <section class="kw-card">
        <div class="kw-card-header">
          <div>
            <h5 class="mb-0 fw-bold" style="font-size: 0.95rem; color: #0f172a;">Daftar Kegiatan Wajib</h5>
            <div class="small text-muted">Atur nominal potongan 1 kali per kegiatan, lalu tambahkan staff yang tidak hadir langsung dari kolom Aksi.</div>
          </div>
          <form method="GET" action="{{ route('kegiatan-wajib.index') }}" class="d-flex align-items-center gap-2">
            <label for="filterTahunKw" class="small text-muted mb-0">Tahun:</label>
            <select id="filterTahunKw" name="tahun" class="form-select form-select-sm" style="width: 145px;" onchange="this.form.submit()">
              <option value="0" @selected($tahun === 0)>Semua Tahun</option>
              @foreach ($availableYears as $yr)
                <option value="{{ $yr }}" @selected($tahun === $yr)>{{ $yr }}</option>
              @endforeach
            </select>
          </form>
        </div>
        <div class="p-3">
          <div class="table-responsive">
            <table id="kegiatanWajibTable" class="table kw-table w-100">
              <thead>
                <tr>
                  <th style="width: 40px;" class="text-center">#</th>
                  <th>Tanggal</th>
                  <th>Nama Kegiatan &amp; Lokasi</th>
                  <th class="text-center">Periode Gaji</th>
                  <th class="text-end">Tarif Potongan</th>
                  <th class="text-center">Tidak Hadir</th>
                  <th class="text-end">Total Potongan</th>
                  <th class="text-center" style="width: 155px;">Aksi</th>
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
                        'nominal' => (int) $p->nominal_potongan,
                        'periode' => $p->potonganPegawai?->periode_kode,
                        'keterangan' => $p->keterangan ?: '-',
                        'update_url' => route('kegiatan-wajib.peserta.update', [$item, $p]),
                        'delete_url' => route('kegiatan-wajib.peserta.destroy', [$item, $p]),
                    ])->values();
                  @endphp
                  <tr>
                    <td class="text-center kw-num text-muted">{{ $idx + 1 }}</td>
                    <td class="text-nowrap fw-semibold kw-num" data-order="{{ $item->tanggal?->format('Y-m-d') }}">
                      {{ $item->tanggal?->locale('id')->translatedFormat('d M Y') }}
                    </td>
                    <td>
                      <div class="fw-semibold" style="color: #0f172a;">{{ $item->nama }}</div>
                      @if ($item->tempat)
                        <div class="small text-muted">{{ $item->tempat }}</div>
                      @endif
                    </td>
                    <td class="text-center">
                      <span class="kw-tag kw-tag-neutral kw-num">{{ $item->periode_kode }}</span>
                    </td>
                    <td class="text-end fw-semibold text-nowrap kw-num" data-order="{{ $item->nominal_potongan }}">
                      Rp {{ number_format($item->nominal_potongan, 0, ',', '.') }}
                    </td>
                    <td class="text-center text-nowrap" data-order="{{ $item->kena_potong_count }}">
                      <span class="kw-tag {{ $item->kena_potong_count > 0 ? 'kw-tag-danger' : 'kw-tag-neutral' }} kw-num">
                        {{ $item->kena_potong_count }} Kena Potong
                      </span>
                      @if ($item->izin_count > 0)
                        <span class="kw-tag kw-tag-info kw-num">{{ $item->izin_count }} Izin</span>
                      @endif
                    </td>
                    <td class="text-end fw-bold text-nowrap kw-num" style="color: {{ (int) ($item->total_potongan ?? 0) > 0 ? '#b91c1c' : '#64748b' }};" data-order="{{ (int) ($item->total_potongan ?? 0) }}">
                      Rp {{ number_format((int) ($item->total_potongan ?? 0), 0, ',', '.') }}
                    </td>
                    <td class="text-center text-nowrap">
                      <div class="kw-action-group">
                        @if ($canUpdate)
                          <button type="button"
                                  class="kw-icon-btn kw-icon-btn-add btn-add-peserta-row"
                                  title="Tambah Staff Tidak Hadir"
                                  aria-label="Tambah Staff Tidak Hadir"
                                  data-store-url="{{ route('kegiatan-wajib.peserta.store', $item) }}"
                                  data-nama="{{ $item->nama }}"
                                  data-nominal="{{ $item->nominal_potongan }}"
                                  data-periode="{{ $item->periode_kode }}"
                                  data-recorded='@json($item->pesertas->pluck("pegawai_id")->values())'>
                            <i class="bi bi-person-plus"></i>
                          </button>
                        @endif
                        <button type="button"
                                class="kw-icon-btn kw-icon-btn-view btn-view-kegiatan-row"
                                title="Lihat Detail &amp; Daftar Staff Tidak Hadir"
                                aria-label="Lihat Detail Kegiatan"
                                data-nama="{{ $item->nama }}"
                                data-tanggal="{{ $item->tanggal?->locale('id')->translatedFormat('l, d F Y') }}"
                                data-tempat="{{ $item->tempat ?: '-' }}"
                                data-periode="{{ $item->periode_kode }}"
                                data-nominal="{{ $item->nominal_potongan }}"
                                data-kena-potong="{{ $item->kena_potong_count }}"
                                data-izin="{{ $item->izin_count }}"
                                data-total-potongan="{{ (int) ($item->total_potongan ?? 0) }}"
                                data-keterangan="{{ $item->keterangan ?: '' }}"
                                data-undangan-url="{{ $item->file_undangan ? route('kegiatan-wajib.undangan', $item) : '' }}"
                                data-pesertas='@json($pesertaPayload)'>
                          <i class="bi bi-eye"></i>
                        </button>
                        @if ($canUpdate)
                          <button type="button"
                                  class="kw-icon-btn btn-edit-kegiatan-row"
                                  title="Ubah Kegiatan / Nominal"
                                  aria-label="Ubah Kegiatan"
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
                            <button type="submit" class="kw-icon-btn kw-icon-btn-delete" title="Hapus Kegiatan" aria-label="Hapus Kegiatan">
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </div>
  </main>

  {{-- Modal Tambah Kegiatan Wajib --}}
  @if ($canCreate)
    <div class="modal fade kw-modal" id="createKegiatanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('kegiatan-wajib.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
              <div>
                <div class="kw-modal-eyebrow">Kehadiran · Kegiatan Wajib</div>
                <h5 class="kw-modal-title">Tambah Kegiatan Wajib</h5>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label small fw-semibold">Nama Kegiatan Wajib <span class="text-danger">*</span></label>
                  <input type="text" name="nama" class="form-control form-control-sm" placeholder="Contoh: Undangan Pengajian Bulanan" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tanggal Kegiatan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal" id="kwTanggal" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Periode Potong Gaji (YYYY-MM)</label>
                  <input type="month" name="periode_kode" id="kwPeriode" class="form-control form-control-sm" value="{{ \App\Models\KegiatanWajib::defaultPeriodeKodeForDate(now('Asia/Jakarta')) }}">
                  <small class="text-muted" style="font-size: 11px;">Otomatis ikut cut-off 25–25, dapat disesuaikan.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Nominal Potongan Tidak Hadir (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="nominal_potongan" class="form-control form-control-sm kw-num" min="0" step="1000" placeholder="Contoh: 100000" required>
                  <small class="text-muted" style="font-size: 11px;">Diset 1 kali untuk seluruh staff tidak hadir.</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tempat / Lokasi</label>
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
              <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm px-3">Simpan Kegiatan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  {{-- Modal Edit Kegiatan Wajib --}}
  @if ($canUpdate)
    <div class="modal fade kw-modal" id="editKegiatanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form id="editKegiatanForm" method="POST" action="" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="from" value="index">
            <div class="modal-header">
              <div>
                <div class="kw-modal-eyebrow">Perbarui Data</div>
                <h5 class="kw-modal-title">Ubah Kegiatan Wajib</h5>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="p-2 px-3 rounded border mb-3 small" style="background: #f8fafc; border-color: #e2e8f0 !important; color: #334155;">
                Perubahan nominal potongan atau periode gaji akan otomatis disinkronkan ke seluruh staff tidak hadir pada kegiatan ini.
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
                  <input type="number" name="nominal_potongan" id="editKwNominal" class="form-control form-control-sm kw-num" min="0" step="1000" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tempat / Lokasi</label>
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
              <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm px-3">Simpan Perubahan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    {{-- Modal Tambah Staff Tidak Hadir (Button User) --}}
    <div class="modal fade kw-modal" id="addPesertaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <form id="addPesertaForm" method="POST" action="">
            @csrf
            <input type="hidden" name="from" value="index">
            <div class="modal-header">
              <div>
                <div class="kw-modal-eyebrow">Pencatatan Ketidakhadiran</div>
                <h5 class="kw-modal-title">Tambah Staff Tidak Hadir</h5>
                <div class="kw-modal-meta" id="addPesertaSubtitle"></div>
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
                    <option value="">Semua Unit Kerja</option>
                    @foreach ($unitKerjas as $uk)
                      <option value="{{ $uk->id }}">{{ $uk->nama }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div class="d-flex justify-content-between align-items-center border rounded-top px-3 py-2" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                <div class="form-check mb-0">
                  <input class="form-check-input" type="checkbox" id="checkAllVisiblePeserta">
                  <label class="form-check-label small fw-semibold" for="checkAllVisiblePeserta">Pilih Semua yang Tampil</label>
                </div>
                <span class="kw-tag kw-tag-info kw-num" id="selectedPesertaCount">0 staff dipilih</span>
              </div>

              <div class="border border-top-0 rounded-bottom" style="max-height: 290px; overflow-y: auto; border-color: #e2e8f0 !important;">
                @foreach ($allPegawais as $pg)
                  <label class="d-flex align-items-center gap-2 px-3 py-2 border-bottom peserta-pick-row kw-pick-row mb-0"
                         data-id="{{ $pg->id }}"
                         data-name="{{ mb_strtolower($pg->nama.' '.$pg->nip) }}"
                         data-unit="{{ $pg->unit_kerja_id }}">
                    <input type="checkbox" name="pegawai_ids[]" value="{{ $pg->id }}" class="form-check-input peserta-checkbox mt-0">
                    <div class="flex-grow-1">
                      <div class="fw-semibold" style="color: #0f172a;">{{ $pg->nama }}</div>
                      <div class="small text-muted kw-num">{{ $pg->nip ?: '-' }} · {{ $pg->unitKerja?->nama ?: '-' }}</div>
                    </div>
                  </label>
                @endforeach
              </div>
            </div>
            <div class="modal-footer d-flex justify-content-between align-items-center">
              <span class="small text-muted">Otomatis tersinkron ke Slip Gaji periode terkait.</span>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">Simpan &amp; Sync Slip Gaji</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  {{-- Modal View Detail Kegiatan & Daftar Staff Tidak Hadir (Editorial Executive Layout) --}}
  <div class="modal fade kw-modal" id="viewKegiatanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header align-items-start">
          <div>
            <div class="kw-modal-eyebrow" id="viewKwEyebrow">Detail Kegiatan Wajib</div>
            <h5 class="kw-modal-title" id="viewKwTitle">Detail Kegiatan Wajib</h5>
            <div class="kw-modal-meta">
              <span><i class="bi bi-calendar3 me-1"></i><span id="viewKwTanggal">-</span></span>
              <span>·</span>
              <span><i class="bi bi-geo-alt me-1"></i><span id="viewKwTempat">-</span></span>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="#" id="viewKwUndanganBtn" target="_blank" class="btn btn-outline-secondary btn-sm d-none">
              <i class="bi bi-file-earmark-pdf me-1"></i>Surat Undangan
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
        </div>
        <div class="modal-body">
          <div class="kw-detail-strip">
            <div class="kw-detail-cell">
              <div class="kw-detail-label">Periode Potong Gaji</div>
              <div class="kw-detail-val kw-num" style="color: #1e3a8a;" id="viewKwPeriode">-</div>
            </div>
            <div class="kw-detail-cell">
              <div class="kw-detail-label">Tarif Potongan / Staff</div>
              <div class="kw-detail-val kw-num" style="color: #b91c1c;" id="viewKwNominal">Rp 0</div>
            </div>
            <div class="kw-detail-cell">
              <div class="kw-detail-label">Staff Tidak Hadir</div>
              <div class="kw-detail-val kw-num" id="viewKwCount">0 staff</div>
            </div>
            <div class="kw-detail-cell">
              <div class="kw-detail-label">Total Potongan Tersinkron</div>
              <div class="kw-detail-val kw-num" style="color: #047857;" id="viewKwTotalPotongan">Rp 0</div>
            </div>
          </div>

          <div class="small text-muted mb-3 d-none" id="viewKwKeteranganWrap">
            <strong class="text-dark">Catatan:</strong> <span id="viewKwKeterangan"></span>
          </div>

          <div class="border rounded-3 overflow-hidden" style="border-color: #e2e8f0 !important;">
            <div class="table-responsive">
              <table class="table kw-table mb-0">
                <thead>
                  <tr>
                    <th style="width: 42px;" class="text-center">#</th>
                    <th>NUP</th>
                    <th>Nama Pegawai &amp; Unit</th>
                    <th>Nama Kegiatan</th>
                    <th class="text-center">Status</th>
                    <th class="text-end">Potongan</th>
                    <th>Keterangan</th>
                    @if ($canUpdate || $canDelete)
                      <th class="text-center" style="width: 96px;">Aksi</th>
                    @endif
                  </tr>
                </thead>
                <tbody id="viewKwPesertaBody"></tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="modal-footer d-flex justify-content-between align-items-center">
          <span class="small text-muted">Perubahan status atau penghapusan langsung memperbarui Slip Gaji periode terkait.</span>
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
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

      document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.DataTable !== 'undefined' && document.getElementById('kegiatanWajibTable')) {
          new window.DataTable('#kegiatanWajibTable', {
            pageLength: 10,
            order: [[1, 'desc']],
            columnDefs: [{ orderable: false, targets: [0, 7] }],
            language: {
              search: 'Cari Kegiatan:',
              lengthMenu: 'Tampilkan _MENU_ data',
              info: 'Menampilkan _START_–_END_ dari _TOTAL_ kegiatan',
              infoEmpty: 'Belum ada data kegiatan wajib',
              zeroRecords: 'Tidak ada kegiatan yang cocok',
              emptyTable: 'Belum ada Kegiatan Wajib. Klik Tambah Kegiatan Wajib untuk memulai.',
              paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' }
            }
          });
        }
      });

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
          `<span><strong>${escapeHtml(btn.dataset.nama)}</strong></span><span>·</span><span class="kw-num">Tarif ${formatRp(nominal)}</span><span>·</span><span class="kw-num">Periode ${escapeHtml(periode)}</span>`;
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

      const viewModalEl = document.getElementById('viewKegiatanModal');
      document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-view-kegiatan-row');
        if (!btn || !viewModalEl) return;

        const namaKegiatan = btn.dataset.nama || '-';
        const tglKegiatan = btn.dataset.tanggal || '-';
        const periode = btn.dataset.periode || '-';
        const kenaPotong = Number(btn.dataset.kenaPotong || 0);
        const izin = Number(btn.dataset.izin || 0);

        document.getElementById('viewKwEyebrow').textContent = `Kegiatan Wajib · Periode ${periode}`;
        document.getElementById('viewKwTitle').textContent = namaKegiatan;
        document.getElementById('viewKwTanggal').textContent = tglKegiatan;
        document.getElementById('viewKwTempat').textContent = btn.dataset.tempat || '-';
        document.getElementById('viewKwPeriode').textContent = periode;
        document.getElementById('viewKwNominal').textContent = formatRp(btn.dataset.nominal || 0);
        document.getElementById('viewKwCount').textContent = izin > 0
          ? `${kenaPotong} Kena Potong · ${izin} Izin`
          : `${kenaPotong} staff`;
        document.getElementById('viewKwTotalPotongan').textContent = formatRp(btn.dataset.totalPotongan || 0);

        const ketWrap = document.getElementById('viewKwKeteranganWrap');
        const ketText = (btn.dataset.keterangan || '').trim();
        if (ketText) {
          document.getElementById('viewKwKeterangan').textContent = ketText;
          ketWrap.classList.remove('d-none');
        } else {
          ketWrap.classList.add('d-none');
        }

        const undanganBtn = document.getElementById('viewKwUndanganBtn');
        if (btn.dataset.undanganUrl) {
          undanganBtn.href = btn.dataset.undanganUrl;
          undanganBtn.classList.remove('d-none');
        } else {
          undanganBtn.classList.add('d-none');
        }

        let pesertas = [];
        try { pesertas = JSON.parse(btn.dataset.pesertas || '[]'); } catch (_) {}

        const tbody = document.getElementById('viewKwPesertaBody');
        const colSpan = (canUpdate || canDelete) ? 8 : 7;
        if (!pesertas.length) {
          tbody.innerHTML = `<tr><td colspan="${colSpan}" class="text-center text-muted py-4">Belum ada staff yang dicatat tidak hadir pada kegiatan <strong>${escapeHtml(namaKegiatan)}</strong>.</td></tr>`;
        } else {
          tbody.innerHTML = pesertas.map(function (p, i) {
            const isKenaPotong = p.status === statusTanpaKet;
            const nextStatus = isKenaPotong ? statusIzin : statusTanpaKet;
            const toggleTitle = nextStatus === statusIzin ? 'Ubah ke Izin (Bebas Potong)' : 'Ubah ke Kena Potong';
            const tagClass = isKenaPotong ? 'kw-tag-danger' : 'kw-tag-info';

            let aksiHtml = '';
            if (canUpdate || canDelete) {
              aksiHtml = '<td class="text-center text-nowrap"><div class="kw-action-group">';
              if (canUpdate) {
                aksiHtml += `
                  <form method="POST" action="${escapeHtml(p.update_url)}" class="d-inline">
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="PUT">
                    <input type="hidden" name="from" value="index">
                    <input type="hidden" name="status" value="${nextStatus}">
                    <input type="hidden" name="keterangan" value="${escapeHtml(p.keterangan === '-' ? '' : p.keterangan)}">
                    <button type="submit" class="kw-icon-btn kw-icon-btn-view" title="${toggleTitle}" aria-label="${toggleTitle}">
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
                    <button type="submit" class="kw-icon-btn kw-icon-btn-delete" title="Hapus" aria-label="Hapus">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>`;
              }
              aksiHtml += '</div></td>';
            }

            return `
              <tr>
                <td class="text-center kw-num text-muted">${i + 1}</td>
                <td class="text-nowrap kw-num">${escapeHtml(p.nip)}</td>
                <td>
                  <div class="fw-semibold" style="color: #0f172a;">${escapeHtml(p.nama)}</div>
                  <div class="small text-muted">${escapeHtml(p.unit)}</div>
                </td>
                <td>
                  <div class="fw-semibold" style="color: #0f172a;">${escapeHtml(namaKegiatan)}</div>
                  <div class="small text-muted">${escapeHtml(tglKegiatan)}</div>
                </td>
                <td class="text-center"><span class="kw-tag ${tagClass}">${escapeHtml(p.status_label)}</span></td>
                <td class="text-end fw-semibold text-nowrap kw-num" style="color: ${p.nominal > 0 ? '#b91c1c' : '#64748b'};">${formatRp(p.nominal)}</td>
                <td class="text-muted">${escapeHtml(p.keterangan)}</td>
                ${aksiHtml}
              </tr>`;
          }).join('');
        }

        bootstrap.Modal.getOrCreateInstance(viewModalEl).show();
      });
    })();
  </script>
@endpush
