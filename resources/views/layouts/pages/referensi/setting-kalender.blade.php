@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Setting Kalender (Libur Nasional &amp; Akademik)</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item active">Setting Kalender</span>
          </nav>
          <span class="small text-muted">Otomatis tersinkron ke Kalender Kehadiran seluruh staff &amp; perhitungan hari kerja Cuti</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
          @if (Auth::user()?->hasPermission('referensi.create'))
            <form action="{{ route('setting-kalender.sync-nasional') }}" method="POST">
              @csrf
              <input type="hidden" name="tahun" value="{{ $tahun }}">
              <button type="submit" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-arrow-repeat me-1"></i>Sync Libur Nasional {{ $tahun }}
              </button>
            </form>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#importKalenderModal">
              <i class="bi bi-file-earmark-arrow-up me-1"></i>Import SK (PDF / Excel)
            </button>
            <button type="button" class="btn btn-success btn-sm" id="btnTambahKalender">
              <i class="bi bi-plus-lg me-1"></i>Tambah Libur / Agenda
            </button>
          @endif
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
          <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
          <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show py-2 small">
          <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
          <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
      @endif
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0 ps-3">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
        </div>
      @endif

      <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <form method="GET" action="{{ route('setting-kalender.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <label class="small fw-semibold mb-0">Tahun:</label>
            <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm fw-semibold" style="width: 92px;" min="2020" max="2100">
            <select name="kategori" class="form-select form-select-sm" style="width: 180px;" onchange="this.form.submit()">
              <option value="">-- Semua Kategori --</option>
              @foreach (\App\Models\HariLibur::KATEGORI_OPTIONS as $k => $lbl)
                <option value="{{ $k }}" @selected($kategori === $k)>{{ $lbl }}</option>
              @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
          </form>
          <div class="d-flex flex-wrap gap-3 small">
            <span><span class="badge bg-danger me-1">&nbsp;</span>Libur Nasional: <strong>{{ $nasionalCount }}</strong></span>
            <span><span class="badge bg-warning text-dark me-1">&nbsp;</span>Libur Akademik: <strong>{{ $akademikCount }}</strong></span>
          </div>
        </div>
      </div>

      <div class="card border-top border-success shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">Daftar Libur Nasional &amp; Libur Akademik Tahun {{ $tahun }}</h5>
          <span class="small text-muted">{{ $events->count() }} agenda</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
              <thead class="table-light">
                <tr>
                  <th style="width: 44px;">No</th>
                  <th>Kategori</th>
                  <th>Tanggal</th>
                  <th>Nama Libur / Agenda</th>
                  <th>Keterangan</th>
                  <th class="text-center" style="width: 105px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($events as $idx => $ev)
                  @php
                    $isNasional = ($ev->kategori ?? 'nasional') === 'nasional';
                    $tglLabel = $ev->tanggal_mulai?->locale('id')->translatedFormat('d F Y');
                    if ($ev->tanggal_selesai && $ev->tanggal_selesai->ne($ev->tanggal_mulai)) {
                        $tglLabel .= ' s.d. '.$ev->tanggal_selesai->locale('id')->translatedFormat('d F Y');
                    }
                  @endphp
                  <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                      @if ($isNasional)
                        <span class="badge bg-danger">Libur Nasional</span>
                      @else
                        <span class="badge bg-warning text-dark">Libur Akademik</span>
                      @endif
                    </td>
                    <td class="text-nowrap fw-semibold">{{ $tglLabel }}</td>
                    <td class="fw-semibold">{{ $ev->nama }}</td>
                    <td class="text-muted">{{ $ev->keterangan ?: '-' }}</td>
                    <td class="text-center text-nowrap">
                      @if (Auth::user()?->hasPermission('referensi.update'))
                        <button type="button"
                                class="btn btn-outline-primary btn-sm btn-edit-kalender"
                                title="Ubah"
                                data-action="{{ route('setting-kalender.update', $ev) }}"
                                data-nama="{{ $ev->nama }}"
                                data-kategori="{{ $ev->kategori ?? 'nasional' }}"
                                data-mulai="{{ $ev->tanggal_mulai?->format('Y-m-d') }}"
                                data-selesai="{{ $ev->tanggal_selesai?->format('Y-m-d') }}"
                                data-keterangan="{{ $ev->keterangan }}">
                          <i class="bi bi-pencil"></i>
                        </button>
                      @endif
                      @if (Auth::user()?->hasPermission('referensi.delete'))
                        <form action="{{ route('setting-kalender.destroy', $ev) }}" method="POST" class="d-inline" data-confirm="Hapus agenda {{ $ev->nama }}?" data-confirm-title="Hapus Agenda Kalender?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                      Belum ada agenda kalender pada tahun {{ $tahun }}. Klik <strong>Sync Libur Nasional {{ $tahun }}</strong> atau <strong>Tambah Libur / Agenda</strong>.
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

  <div class="modal fade" id="importKalenderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('setting-kalender.import') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-file-earmark-pdf text-danger me-1"></i>Import Kalender Akademik (PDF / Excel)</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-light border small mb-3">
              <strong>Otomatis Baca SK PDF &amp; Excel:</strong>
              <ul class="mb-0 ps-3 mt-1">
                <li><strong>PDF SK Kalender Akademik</strong>: Sistem otomatis membaca seluruh halaman SK, mengekstrak agenda <strong>Semester Gasal &amp; Genap</strong>, dan langsung menyinkronkannya ke kalender.</li>
                <li><strong>Excel (.xlsx, .xls, .csv)</strong>: Gunakan template di bawah untuk impor massal.</li>
              </ul>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Mode Pembacaan PDF SK</label>
              <select name="mode_pdf" class="form-select form-select-sm">
                <option value="semua" selected>Semua Agenda Kalender Akademik (Gasal &amp; Genap)</option>
                <option value="libur">Hanya Hari Libur Akademik (Libur Natal, Puasa, Hari Raya, dll.)</option>
              </select>
            </div>
            <div class="mb-2">
              <label class="form-label small fw-semibold">Upload File PDF SK / Excel <span class="text-danger">*</span></label>
              <input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.xlsx,.xls,.xlsm,.ods,.csv" required>
              <div class="form-text">Format: PDF, XLSX, XLS, XLSM, ODS, CSV (maks. 10 MB).</div>
            </div>
            <div class="mt-2">
              <a href="{{ route('setting-kalender.template') }}" class="btn btn-outline-success btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i>Download Template Excel
              </a>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-upload me-1"></i>Import &amp; Sinkronkan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="kalenderFormModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="kalenderForm" action="{{ route('setting-kalender.store') }}" method="POST">
          @csrf
          <input type="hidden" name="_method" id="kalenderFormMethod" value="POST">
          <div class="modal-header">
            <h5 class="modal-title" id="kalenderModalTitle">Tambah Libur / Agenda Kalender</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-12 col-lg-6 d-flex flex-column gap-2">
                <div>
                  <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
                  <select id="kalKategori" name="kategori" class="form-select form-select-sm" required>
                    <option value="nasional">Libur Nasional (Tanggal Merah)</option>
                    <option value="akademik">Libur Akademik (Warna Kuning)</option>
                  </select>
                </div>
                <div>
                  <label class="form-label small fw-semibold">Nama Libur / Agenda <span class="text-danger">*</span></label>
                  <input type="text" id="kalNama" name="nama" class="form-control form-control-sm" maxlength="150" placeholder="Contoh: Libur Semester Genap / Hari Raya Idul Fitri" required>
                </div>
              </div>
              <div class="col-12 col-lg-6 d-flex flex-column gap-2">
                <div class="row g-2">
                  <div class="col-6">
                    <label class="form-label small fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                    <input type="date" id="kalMulai" name="tanggal_mulai" class="form-control form-control-sm" required>
                  </div>
                  <div class="col-6">
                    <label class="form-label small fw-semibold">Tanggal Selesai <span class="text-muted fw-normal">(Opsional)</span></label>
                    <input type="date" id="kalSelesai" name="tanggal_selesai" class="form-control form-control-sm">
                  </div>
                </div>
                <div>
                  <label class="form-label small fw-semibold">Keterangan</label>
                  <textarea id="kalKeterangan" name="keterangan" class="form-control form-control-sm" rows="2" maxlength="500"></textarea>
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
@endsection

@push('scripts')
  <script>
    (function () {
      const modalEl = document.getElementById('kalenderFormModal');
      const formEl = document.getElementById('kalenderForm');
      const methodEl = document.getElementById('kalenderFormMethod');
      const titleEl = document.getElementById('kalenderModalTitle');
      const katEl = document.getElementById('kalKategori');
      const namaEl = document.getElementById('kalNama');
      const mulaiEl = document.getElementById('kalMulai');
      const selesaiEl = document.getElementById('kalSelesai');
      const ketEl = document.getElementById('kalKeterangan');
      const storeUrl = @json(route('setting-kalender.store'));

      document.getElementById('btnTambahKalender')?.addEventListener('click', function () {
        formEl.action = storeUrl;
        methodEl.value = 'POST';
        titleEl.textContent = 'Tambah Libur / Agenda Kalender';
        katEl.value = 'nasional';
        namaEl.value = '';
        mulaiEl.value = '';
        selesaiEl.value = '';
        ketEl.value = '';
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      });

      document.querySelectorAll('.btn-edit-kalender').forEach(function (btn) {
        btn.addEventListener('click', function () {
          formEl.action = btn.dataset.action;
          methodEl.value = 'PUT';
          titleEl.textContent = 'Ubah Libur / Agenda Kalender';
          katEl.value = btn.dataset.kategori || 'nasional';
          namaEl.value = btn.dataset.nama || '';
          mulaiEl.value = btn.dataset.mulai || '';
          selesaiEl.value = btn.dataset.selesai || '';
          ketEl.value = btn.dataset.keterangan || '';
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
      });
    })();
  </script>
@endpush
