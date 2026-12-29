@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">{{ $kegiatan->nama }}</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <a href="{{ route('kegiatan-wajib.index') }}" class="breadcrumb-item">Kegiatan Wajib</a>
            <span class="breadcrumb-item active">Catat Staff Tidak Hadir</span>
          </nav>
        </div>
        <div class="page-header-actions d-flex flex-wrap gap-2">
          <a href="{{ route('kegiatan-wajib.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
          </a>
          @if ($kegiatan->file_undangan)
            <a href="{{ route('kegiatan-wajib.undangan', $kegiatan) }}" target="_blank" class="btn btn-outline-info btn-sm">
              <i class="bi bi-file-earmark-pdf me-1"></i>Surat Undangan
            </a>
          @endif
          @if ($canUpdate)
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editKegiatanModal">
              <i class="bi bi-pencil me-1"></i>Ubah Kegiatan / Nominal
            </button>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPesertaModal">
              <i class="bi bi-person-plus me-1"></i>Catat Staff Tidak Hadir
            </button>
          @endif
        </div>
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
        <div class="col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
              <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Tanggal &amp; Tempat</div>
              <div class="fw-bold mt-1">{{ $kegiatan->tanggal?->locale('id')->translatedFormat('l, d F Y') }}</div>
              <div class="small text-muted">{{ $kegiatan->tempat ?: 'Lokasi tidak diisi' }}</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
              <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Tarif Potongan (Diset 1x)</div>
              <div class="fs-5 fw-bold text-danger mt-1">Rp {{ number_format($kegiatan->nominal_potongan, 0, ',', '.') }}</div>
              <div class="small text-muted">Periode Slip Gaji: <span class="badge bg-primary-subtle text-primary">{{ $kegiatan->periode_kode }}</span></div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
              <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Staff Tidak Hadir</div>
              <div class="fs-5 fw-bold text-dark mt-1">{{ $stats['kena_potong'] }} <span class="fs-6 fw-normal text-danger">Kena Potong</span></div>
              <div class="small text-muted">{{ $stats['izin'] }} Izin / Sakit (Bebas Potong)</div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card border-0 shadow-sm h-100">
            <div class="card-body py-3">
              <div class="text-muted small fw-semibold text-uppercase" style="font-size: 11px;">Total Potongan Tersinkron</div>
              <div class="fs-5 fw-bold text-success mt-1">Rp {{ number_format($stats['total_nominal'], 0, ',', '.') }}</div>
              <div class="small text-muted"><i class="bi bi-arrow-repeat me-1"></i>Otomatis masuk Slip Gaji</div>
            </div>
          </div>
        </div>
      </div>

      <div class="card border-top border-success shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <h5 class="card-title mb-0">Daftar Staff Tidak Hadir — <span class="text-primary">{{ $kegiatan->nama }}</span></h5>
            <small class="text-muted">Setiap perubahan status atau penghapusan langsung memperbarui komponen <strong>Potongan Kegiatan</strong> di Slip Gaji.</small>
          </div>
          <form method="GET" action="{{ route('kegiatan-wajib.show', $kegiatan) }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="status" class="form-select form-select-sm" style="width: 190px;">
              <option value="">-- Semua Status --</option>
              @foreach (\App\Models\KegiatanWajibPeserta::STATUS_OPTIONS as $key => $label)
                <option value="{{ $key }}" @selected($statusFilter === $key)>{{ $label }}</option>
              @endforeach
            </select>
            <input type="text" name="q" class="form-control form-control-sm" style="width: 200px;" placeholder="Cari nama / NUP..." value="{{ $search }}">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
          </form>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th style="width: 44px;" class="text-center">No</th>
                  <th>NUP</th>
                  <th>Nama Pegawai &amp; Unit</th>
                  <th>Nama Kegiatan</th>
                  <th class="text-center">Status</th>
                  <th class="text-end">Nominal Potongan</th>
                  <th class="text-center">Sync Slip Gaji</th>
                  <th>Keterangan</th>
                  <th class="text-center" style="width: 140px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($pesertas as $idx => $p)
                  <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-nowrap">{{ $p->pegawai?->nip ?: '-' }}</td>
                    <td>
                      <div class="fw-semibold">{{ $p->pegawai?->nama ?: '-' }}</div>
                      <small class="text-muted">{{ $p->pegawai?->unitKerja?->nama ?: '-' }}</small>
                    </td>
                    <td>
                      <div class="fw-semibold">{{ $kegiatan->nama }}</div>
                      <small class="text-muted">{{ $kegiatan->tanggal?->locale('id')->translatedFormat('d M Y') }}</small>
                    </td>
                    <td class="text-center">
                      <span class="badge {{ $p->statusBadgeClass() }}">{{ $p->statusLabel() }}</span>
                    </td>
                    <td class="text-end fw-semibold text-nowrap {{ $p->nominal_potongan > 0 ? 'text-danger' : 'text-muted' }}">
                      Rp {{ number_format($p->nominal_potongan, 0, ',', '.') }}
                    </td>
                    <td class="text-center">
                      @if ($p->potongan_pegawai_id && $p->potonganPegawai)
                        <span class="badge bg-success-subtle text-success">
                          <i class="bi bi-check-circle me-1"></i>Periode {{ $p->potonganPegawai->periode_kode }}
                        </span>
                      @else
                        <span class="badge bg-light text-muted border">Tidak Dipotong</span>
                      @endif
                    </td>
                    <td>{{ $p->keterangan ?: '-' }}</td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)
                        @php
                          $nextStatus = $p->status === \App\Models\KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN
                              ? \App\Models\KegiatanWajibPeserta::STATUS_IZIN
                              : \App\Models\KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN;
                          $toggleTitle = $nextStatus === \App\Models\KegiatanWajibPeserta::STATUS_IZIN
                              ? 'Ubah ke Izin (Bebas Potong)'
                              : 'Ubah ke Tanpa Keterangan (Kena Potong)';
                        @endphp
                        <form action="{{ route('kegiatan-wajib.peserta.update', [$kegiatan, $p]) }}" method="POST" class="d-inline">
                          @csrf
                          @method('PUT')
                          <input type="hidden" name="status" value="{{ $nextStatus }}">
                          <input type="hidden" name="keterangan" value="{{ $p->keterangan }}">
                          <button type="submit" class="btn btn-sm btn-outline-primary" title="{{ $toggleTitle }}">
                            <i class="bi bi-arrow-left-right"></i>
                          </button>
                        </form>
                      @endif
                      @if ($canDelete)
                        <form action="{{ route('kegiatan-wajib.peserta.destroy', [$kegiatan, $p]) }}" method="POST" class="d-inline" data-confirm="Hapus {{ $p->pegawai?->nama }} dari daftar tidak hadir? Potongan terkait di Slip Gaji akan otomatis dihapus." data-confirm-title="Hapus Data Ketidakhadiran?" data-confirm-btn="Ya, Hapus">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted py-5">
                      Belum ada staff yang dicatat tidak hadir pada kegiatan <strong>{{ $kegiatan->nama }}</strong>. Klik <strong>Catat Staff Tidak Hadir</strong> untuk memilih satu atau beberapa staff sekaligus.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($canUpdate)
    {{-- Modal Catat Staff Tidak Hadir (Massal / Checklist) --}}
    <div class="modal fade" id="addPesertaModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
          <form method="POST" action="{{ route('kegiatan-wajib.peserta.store', $kegiatan) }}">
            @csrf
            <div class="modal-header">
              <div>
                <h5 class="modal-title mb-0"><i class="bi bi-person-x text-danger me-1"></i>Catat Staff Tidak Hadir</h5>
                <small class="text-muted">Centang satu atau banyak staff sekaligus. Nominal potongan otomatis: <strong>Rp {{ number_format($kegiatan->nominal_potongan, 0, ',', '.') }}</strong> (Periode {{ $kegiatan->periode_kode }}).</small>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-2 mb-3">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Status Ketidakhadiran <span class="text-danger">*</span></label>
                  <select name="status" class="form-select form-select-sm" required>
                    <option value="{{ \App\Models\KegiatanWajibPeserta::STATUS_TANPA_KETERANGAN }}">
                      Tidak Hadir — Kena Potong (Rp {{ number_format($kegiatan->nominal_potongan, 0, ',', '.') }})
                    </option>
                    <option value="{{ \App\Models\KegiatanWajibPeserta::STATUS_IZIN }}">
                      Izin / Sakit — Bebas Potong (Rp 0)
                    </option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Keterangan (Opsional)</label>
                  <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Contoh: Tidak hadir tanpa konfirmasi">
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
                @forelse ($availablePegawais as $pg)
                  <label class="d-flex align-items-center gap-2 px-3 py-2 border-bottom peserta-pick-row mb-0"
                         style="cursor: pointer; font-size: 12.5px;"
                         data-name="{{ mb_strtolower($pg->nama.' '.$pg->nip) }}"
                         data-unit="{{ $pg->unit_kerja_id }}">
                    <input type="checkbox" name="pegawai_ids[]" value="{{ $pg->id }}" class="form-check-input peserta-checkbox mt-0">
                    <div class="flex-grow-1">
                      <div class="fw-semibold">{{ $pg->nama }}</div>
                      <small class="text-muted">{{ $pg->nip ?: '-' }} • {{ $pg->unitKerja?->nama ?: '-' }}</small>
                    </div>
                  </label>
                @empty
                  <div class="text-center text-muted py-4 small">Seluruh pegawai sudah tercatat pada kegiatan ini.</div>
                @endforelse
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

    {{-- Modal Edit Kegiatan Wajib --}}
    <div class="modal fade" id="editKegiatanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form method="POST" action="{{ route('kegiatan-wajib.update', $kegiatan) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-pencil-square text-primary me-1"></i>Ubah Kegiatan Wajib</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="alert alert-info py-2 small mb-3">
                <i class="bi bi-info-circle me-1"></i>Jika nominal potongan atau periode diubah, seluruh catatan potongan staff pada kegiatan ini akan otomatis diperbarui di Slip Gaji.
              </div>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label small fw-semibold">Nama Kegiatan Wajib <span class="text-danger">*</span></label>
                  <input type="text" name="nama" class="form-control form-control-sm" value="{{ $kegiatan->nama }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tanggal Kegiatan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal" class="form-control form-control-sm" value="{{ $kegiatan->tanggal?->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Periode Potong Gaji (YYYY-MM)</label>
                  <input type="month" name="periode_kode" class="form-control form-control-sm" value="{{ $kegiatan->periode_kode }}">
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Nominal Potongan Tidak Hadir (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="nominal_potongan" class="form-control form-control-sm" min="0" step="1000" value="{{ $kegiatan->nominal_potongan }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tempat</label>
                  <input type="text" name="tempat" class="form-control form-control-sm" value="{{ $kegiatan->tempat }}">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Ganti Lampiran Surat Undangan (Opsional)</label>
                  <input type="file" name="file_undangan" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                </div>
                <div class="col-12">
                  <label class="form-label small fw-semibold">Keterangan</label>
                  <textarea name="keterangan" rows="2" class="form-control form-control-sm">{{ $kegiatan->keterangan }}</textarea>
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
  @endif
@endsection

@push('scripts')
  <script>
    (function () {
      const searchEl = document.getElementById('pesertaSearchInput');
      const unitEl = document.getElementById('pesertaUnitFilter');
      const checkAllEl = document.getElementById('checkAllVisiblePeserta');
      const countEl = document.getElementById('selectedPesertaCount');
      const rows = Array.from(document.querySelectorAll('.peserta-pick-row'));

      function updateCount() {
        const checked = document.querySelectorAll('.peserta-checkbox:checked').length;
        if (countEl) countEl.textContent = `${checked} staff dipilih`;
      }

      function filterRows() {
        const q = (searchEl?.value || '').trim().toLowerCase();
        const u = unitEl?.value || '';
        rows.forEach(function (row) {
          const matchText = !q || (row.dataset.name || '').includes(q);
          const matchUnit = !u || String(row.dataset.unit || '') === String(u);
          row.classList.toggle('d-none', !(matchText && matchUnit));
        });
        if (checkAllEl) checkAllEl.checked = false;
      }

      searchEl?.addEventListener('input', filterRows);
      unitEl?.addEventListener('change', filterRows);

      checkAllEl?.addEventListener('change', function () {
        const checked = this.checked;
        rows.forEach(function (row) {
          if (!row.classList.contains('d-none')) {
            const cb = row.querySelector('.peserta-checkbox');
            if (cb) cb.checked = checked;
          }
        });
        updateCount();
      });

      document.querySelectorAll('.peserta-checkbox').forEach(function (cb) {
        cb.addEventListener('change', updateCount);
      });
    })();
  </script>
@endpush
