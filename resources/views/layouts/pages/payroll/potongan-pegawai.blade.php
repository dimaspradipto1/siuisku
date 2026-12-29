@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Potongan &amp; Sumbangan Staff</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Potongan &amp; Sumbangan</span>
          </nav>
          <span class="small text-muted">Kelola Potongan Kegiatan, Sumbangan, &amp; Potongan Lain per staff (otomatis masuk Slip Gaji)</span>
        </div>
        @if (Auth::user()?->hasPermission('payroll.process'))
          <button type="button" class="btn btn-success btn-sm" id="btnTambahPotonganPegawai">
            <i class="bi bi-plus-lg me-1"></i>Tambah Potongan / Sumbangan
          </button>
        @endif
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0 ps-3">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
      @endif

      <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
          <div class="card card-body py-2 border-0 shadow-sm">
            <div class="small text-muted">Potongan Kegiatan Aktif</div>
            <div class="fs-6 fw-bold text-primary">Rp {{ number_format($summary['kegiatan_total'], 0, ',', '.') }}</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card card-body py-2 border-0 shadow-sm">
            <div class="small text-muted">Sumbangan Staff Aktif</div>
            <div class="fs-6 fw-bold text-success">Rp {{ number_format($summary['sumbangan_total'], 0, ',', '.') }}</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card card-body py-2 border-0 shadow-sm">
            <div class="small text-muted">Potongan Lainnya Aktif</div>
            <div class="fs-6 fw-bold text-warning">Rp {{ number_format($summary['lain_total'], 0, ',', '.') }}</div>
          </div>
        </div>
        <div class="col-6 col-md-3">
          <div class="card card-body py-2 border-0 shadow-sm">
            <div class="small text-muted">Total Item Aktif</div>
            <div class="fs-6 fw-bold text-dark">{{ number_format($summary['aktif_count']) }} item</div>
          </div>
        </div>
      </div>

      <div class="card border-top border-success shadow-sm">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <form method="GET" action="{{ route('potongan-pegawai.index') }}" class="d-flex flex-wrap gap-2">
            <select name="kategori" class="form-select form-select-sm" style="width: 190px;" onchange="this.form.submit()">
              <option value="">-- Semua Kategori --</option>
              @foreach (\App\Models\PotonganPegawai::KATEGORI_OPTIONS as $k => $lbl)
                <option value="{{ $k }}" @selected($kategori === $k)>{{ $lbl }}</option>
              @endforeach
            </select>
            <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
              <option value="">-- Semua Status --</option>
              <option value="aktif" @selected($status === 'aktif')>Aktif</option>
              <option value="nonaktif" @selected($status === 'nonaktif')>Non-Aktif</option>
            </select>
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari Nama Staff / Potongan..." style="width: 220px;">
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
            @if ($kategori !== '' || $status !== '' || $search !== '')
              <a href="{{ route('potongan-pegawai.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            @endif
          </form>
          <span class="small text-muted">{{ $items->total() }} data</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th style="width: 44px;">No</th>
                  <th>Nama Staff</th>
                  <th>Kategori</th>
                  <th>Nama Potongan / Sumbangan</th>
                  <th class="text-end">Nominal</th>
                  <th class="text-center">Sifat</th>
                  <th class="text-center">Status</th>
                  <th class="text-center" style="width: 100px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $idx => $item)
                  <tr>
                    <td>{{ $items->firstItem() + $idx }}</td>
                    <td>
                      <div class="fw-semibold">{{ $item->pegawai?->nama ?: '-' }}</div>
                      <small class="text-muted">{{ $item->pegawai?->unitKerja?->nama ?: '-' }}</small>
                    </td>
                    <td><span class="badge {{ $item->kategoriBadgeClass() }}">{{ $item->kategoriLabel() }}</span></td>
                    <td>
                      <div class="fw-semibold">{{ $item->nama_potongan }}</div>
                      @if ($item->keterangan)
                        <small class="text-muted">{{ $item->keterangan }}</small>
                      @endif
                    </td>
                    <td class="text-end fw-semibold text-danger">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                    <td class="text-center">
                      @if ($item->bersifat_rutin)
                        <span class="badge bg-info-subtle text-info">Rutin Bulanan</span>
                      @else
                        <span class="badge bg-secondary-subtle text-secondary">Sekali ({{ $item->periode_kode }})</span>
                      @endif
                    </td>
                    <td class="text-center">
                      <span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                        {{ $item->is_active ? 'Aktif' : 'Non-Aktif' }}
                      </span>
                    </td>
                    <td class="text-center text-nowrap">
                      @if (Auth::user()?->hasPermission('payroll.process'))
                        <button type="button"
                                class="btn btn-outline-primary btn-sm btn-edit-potongan"
                                title="Ubah"
                                data-action="{{ route('potongan-pegawai.update', $item) }}"
                                data-pegawai-id="{{ $item->pegawai_id }}"
                                data-kategori="{{ $item->kategori }}"
                                data-nama="{{ $item->nama_potongan }}"
                                data-nominal="{{ $item->nominal }}"
                                data-rutin="{{ $item->bersifat_rutin ? '1' : '0' }}"
                                data-periode="{{ $item->periode_kode }}"
                                data-aktif="{{ $item->is_active ? '1' : '0' }}"
                                data-keterangan="{{ $item->keterangan }}">
                          <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('potongan-pegawai.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus data {{ $item->nama_potongan }}?" data-confirm-title="Hapus Potongan?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                      Belum ada data potongan kegiatan atau sumbangan staff. Klik <strong>Tambah Potongan / Sumbangan</strong> untuk menambahkan.
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="mt-2">{{ $items->links() }}</div>
        </div>
      </div>
    </div>
  </main>

  @if (Auth::user()?->hasPermission('payroll.process'))
    <div class="modal fade" id="potonganPegawaiModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form id="potonganPegawaiForm" action="{{ route('potongan-pegawai.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_method" id="potonganFormMethod" value="POST">
            <div class="modal-header">
              <h5 class="modal-title" id="potonganModalTitle">Tambah Potongan / Sumbangan Staff</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12 col-lg-6 d-flex flex-column gap-2">
                  <div>
                    <label class="form-label small fw-semibold">Staff / Pegawai <span class="text-danger">*</span></label>
                    <select id="potonganPegawaiId" name="pegawai_id" class="form-select form-select-sm" required>
                      <option value="">-- Pilih Staff --</option>
                      @foreach ($pegawais as $pg)
                        <option value="{{ $pg->id }}">{{ $pg->nama }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="row g-2">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                      <select id="potonganKategori" name="kategori" class="form-select form-select-sm" required>
                        @foreach (\App\Models\PotonganPegawai::KATEGORI_OPTIONS as $k => $lbl)
                          <option value="{{ $k }}">{{ $lbl }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Nominal (Rp) <span class="text-danger">*</span></label>
                      <input type="number" id="potonganNominal" name="nominal" class="form-control form-control-sm" min="1000" step="1000" placeholder="Contoh: 50000" required>
                    </div>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Nama Potongan / Sumbangan <span class="text-danger">*</span></label>
                    <input type="text" id="potonganNama" name="nama_potongan" class="form-control form-control-sm" maxlength="150" placeholder="Contoh: Potongan Kegiatan Milad / Sumbangan Sosial" required>
                  </div>
                </div>
                <div class="col-12 col-lg-6 d-flex flex-column gap-2">
                  <div class="row g-2">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Sifat Pemotongan</label>
                      <select id="potonganRutin" name="bersifat_rutin" class="form-select form-select-sm">
                        <option value="1">Rutin Setiap Bulan</option>
                        <option value="0">Sekali Potong</option>
                      </select>
                    </div>
                    <div class="col-6" id="potonganPeriodeWrap">
                      <label class="form-label small fw-semibold">Periode (YYYY-MM)</label>
                      <input type="month" id="potonganPeriode" name="periode_kode" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->format('Y-m') }}">
                    </div>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea id="potonganKeterangan" name="keterangan" class="form-control form-control-sm" rows="2" maxlength="500"></textarea>
                  </div>
                  <div class="mt-1">
                    <div class="form-check">
                      <input type="hidden" name="is_active" value="0">
                      <input type="checkbox" id="potonganAktif" name="is_active" value="1" class="form-check-input" checked>
                      <label class="form-check-label small" for="potonganAktif">Aktif (otomatis dipotong pada Slip Gaji)</label>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-lg me-1"></i>Simpan</button>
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
      const modalEl = document.getElementById('potonganPegawaiModal');
      const formEl = document.getElementById('potonganPegawaiForm');
      const methodEl = document.getElementById('potonganFormMethod');
      const titleEl = document.getElementById('potonganModalTitle');
      const pegawaiEl = document.getElementById('potonganPegawaiId');
      const kategoriEl = document.getElementById('potonganKategori');
      const namaEl = document.getElementById('potonganNama');
      const nominalEl = document.getElementById('potonganNominal');
      const rutinEl = document.getElementById('potonganRutin');
      const periodeWrap = document.getElementById('potonganPeriodeWrap');
      const periodeEl = document.getElementById('potonganPeriode');
      const ketEl = document.getElementById('potonganKeterangan');
      const aktifEl = document.getElementById('potonganAktif');
      const storeUrl = @json(route('potongan-pegawai.store'));

      function syncPeriodeVisibility() {
        if (!periodeWrap || !rutinEl) return;
        periodeWrap.classList.toggle('d-none', rutinEl.value === '1');
      }

      rutinEl?.addEventListener('change', syncPeriodeVisibility);

      document.getElementById('btnTambahPotonganPegawai')?.addEventListener('click', function () {
        formEl.action = storeUrl;
        methodEl.value = 'POST';
        titleEl.textContent = 'Tambah Potongan / Sumbangan Staff';
        pegawaiEl.value = '';
        kategoriEl.value = 'kegiatan';
        namaEl.value = '';
        nominalEl.value = '';
        rutinEl.value = '1';
        periodeEl.value = @json(now('Asia/Jakarta')->format('Y-m'));
        ketEl.value = '';
        aktifEl.checked = true;
        syncPeriodeVisibility();
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      });

      document.querySelectorAll('.btn-edit-potongan').forEach(function (btn) {
        btn.addEventListener('click', function () {
          formEl.action = btn.dataset.action;
          methodEl.value = 'PUT';
          titleEl.textContent = 'Ubah Potongan / Sumbangan Staff';
          pegawaiEl.value = btn.dataset.pegawaiId || '';
          kategoriEl.value = btn.dataset.kategori || 'kegiatan';
          namaEl.value = btn.dataset.nama || '';
          nominalEl.value = btn.dataset.nominal || '';
          rutinEl.value = btn.dataset.rutin || '1';
          periodeEl.value = btn.dataset.periode || @json(now('Asia/Jakarta')->format('Y-m'));
          ketEl.value = btn.dataset.keterangan || '';
          aktifEl.checked = btn.dataset.aktif === '1';
          syncPeriodeVisibility();
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
      });

      syncPeriodeVisibility();
    })();
  </script>
@endpush
