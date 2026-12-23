@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Profil Gaji Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Profil Gaji Pegawai</span>
          </nav>
        </div>
        <div class="d-flex flex-wrap gap-2">
          @if (Auth::user()?->hasPermission('payroll.process'))
            <a href="{{ route('payroll-profile.template') }}" class="btn btn-outline-success btn-sm">
              <i class="bi bi-file-earmark-excel me-1"></i>Template Basic Gaji
            </a>
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#importBasicGajiModal">
              <i class="bi bi-upload me-1"></i>Import Basic Gaji
            </button>
          @endif
          <form action="{{ route('payroll-profile.sync') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">
              <i class="bi bi-arrow-repeat me-1"></i>Auto-Sync Pegawai ({{ $totalProfiles }}/{{ $totalPegawai }})
            </button>
          </form>
        </div>
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if (session('error'))<div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
          <ul class="mb-0 ps-3">@foreach ($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
      @endif

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <form method="GET" action="{{ route('payroll-profile.index') }}" class="d-flex gap-2">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari NUP atau Nama Pegawai..." style="min-width: 260px;">
            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-search"></i></button>
            @if ($search !== '')<a href="{{ route('payroll-profile.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>@endif
          </form>
          <span class="small text-muted">Menampilkan {{ $profiles->total() }} profil gaji pegawai</span>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover table-sm align-middle" style="font-size: 11px;">
              <thead class="table-light">
                <tr>
                  <th>NUP</th>
                  <th>Nama Pegawai</th>
                  <th>Pendidikan</th>
                  <th>Basic Gaji</th>
                  <th>TMT Masuk</th>
                  <th>PTKP</th>
                  <th>Level Struktural</th>
                  <th>Fungsional Dosen</th>
                  <th>Sumber Dana</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($profiles as $p)
                  @php $basic = $p->resolvedBasicGaji(); @endphp
                  <tr>
                    <td>{{ $p->pegawai?->nip ?: '-' }}</td>
                    <td class="fw-semibold">{{ $p->pegawai?->nama ?: '-' }}</td>
                    <td><span class="badge bg-info-subtle text-info">{{ $p->jenjang_pendidikan }}</span></td>
                    <td class="text-nowrap">
                      <div class="fw-semibold">Rp {{ number_format($basic['nominal'], 0, ',', '.') }}</div>
                      @if ($basic['sumber'] === 'khusus')
                        <span class="badge bg-primary-subtle text-primary" style="font-size: 9.5px;">SK / Khusus</span>
                      @else
                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 9.5px;">Skala MKG ({{ $basic['masa_kerja'] }} th)</span>
                      @endif
                    </td>
                    <td>{{ $p->tmt_kerja?->format('d/m/Y') ?: '-' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $p->statusPajak?->kode ?: 'TK/0' }}</span></td>
                    <td>{{ $p->levelStruktural ? 'Lv.'.$p->levelStruktural->level.' '.$p->levelStruktural->nama : 'Lv.9 Staf' }}</td>
                    <td>{{ $p->tunjanganFungsionalDosen?->nama ?: 'Tendik (2% GP)' }}</td>
                    <td>{{ $p->sumberDana?->nama ?: '-' }}</td>
                    <td class="text-center">
                      <button type="button" class="btn btn-warning btn-sm text-white btn-action-icon" data-bs-toggle="modal" data-bs-target="#editProf{{ $p->id }}" title="Edit Profil Gaji"><i class="fa-solid fa-pen"></i></button>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="10" class="text-center text-muted py-4">Belum ada profil gaji. Klik <strong>Auto-Sync Pegawai</strong> untuk membuat otomatis.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="mt-2">{{ $profiles->links() }}</div>
        </div>
      </div>
    </div>
  </main>

  @if (Auth::user()?->hasPermission('payroll.process'))
    <div class="modal fade" id="importBasicGajiModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('payroll-profile.import-basic-gaji') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-file-earmark-excel text-success me-1"></i>Import Basic Gaji Pegawai</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="alert alert-light border small mb-3">
                <div class="fw-semibold mb-1">Cara Import Massal:</div>
                <ol class="mb-0 ps-3">
                  <li>Klik <strong>Template Basic Gaji</strong> untuk mengunduh daftar pegawai beserta acuan MKG saat ini.</li>
                  <li>Isi kolom <strong>Basic Gaji Khusus (Rp)</strong> untuk staf yang memiliki basic gaji berbeda dari Skala MKG.</li>
                  <li>Kosongkan baris jika tidak ingin diubah, atau isi <code>0</code> / <code>MKG</code> untuk mengembalikan ke Skala MKG otomatis.</li>
                </ol>
              </div>
              <div class="mb-2">
                <label class="form-label small fw-semibold">File Excel (.xlsx, .xls, .xlsm, .ods, .csv)</label>
                <input type="file" name="file" class="form-control form-control-sm" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
                <div class="form-text">Ukuran file maksimal 10 MB.</div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-upload me-1"></i>Import Sekarang</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @foreach ($profiles as $p)
    @php $basicModal = $p->resolvedBasicGaji(); @endphp
    <div class="modal fade" id="editProf{{ $p->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('payroll-profile.update', $p) }}" method="POST">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">Edit Profil Gaji — {{ $p->pegawai?->nama }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="row g-2">
                <div class="col-md-4">
                  <label class="form-label">Jenjang Pendidikan (MKG)</label>
                  <select name="jenjang_pendidikan" class="form-select form-select-sm" required>
                    @foreach ($jenjangList as $j)<option value="{{ $j }}" @selected($p->jenjang_pendidikan === $j)>{{ $j }}</option>@endforeach
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="form-label">TMT Masuk Kerja</label>
                  <input type="date" name="tmt_kerja" class="form-control form-control-sm" value="{{ $p->tmt_kerja?->format('Y-m-d') }}">
                </div>
                <div class="col-md-4">
                  <label class="form-label">Status Pajak (PTKP)</label>
                  <select name="status_pajak_id" class="form-select form-select-sm">
                    @foreach ($statusPajaks as $sp)<option value="{{ $sp->id }}" @selected($p->status_pajak_id === $sp->id)>{{ $sp->kode }} (TER {{ $sp->kategori_ter }})</option>@endforeach
                  </select>
                </div>
                <div class="col-12">
                  <div class="p-2 px-3 rounded-3 border bg-light">
                    <div class="row align-items-center g-2">
                      <div class="col-md-6">
                        <label class="form-label fw-semibold mb-1">Basic Gaji Khusus / SK (Rp) <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="number" name="gaji_pokok_override" class="form-control form-control-sm" value="{{ $p->gaji_pokok_override }}" min="0" step="1000" placeholder="Kosongkan untuk otomatis ikut Skala MKG">
                      </div>
                      <div class="col-md-6 small text-muted">
                        <div>Acuan Skala MKG saat ini: <strong class="text-dark">Rp {{ number_format($basicModal['mkg_nominal'], 0, ',', '.') }}</strong> ({{ $p->jenjang_pendidikan }}, {{ $basicModal['masa_kerja'] }} th)</div>
                        <div>Jika diisi (&gt; 0), nominal ini dipakai sebagai Gaji Pokok pegawai (dasar hitung tunjangan &amp; BPJS). Kosongkan atau isi <code>0</code> untuk kembali ke Skala MKG.</div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Level Jabatan Struktural</label>
                  <select name="level_struktural_id" class="form-select form-select-sm">
                    @foreach ($levels as $lvl)<option value="{{ $lvl->id }}" @selected($p->level_struktural_id === $lvl->id)>Lv.{{ $lvl->level }} - {{ $lvl->nama }} (Rp {{ number_format($lvl->tunjangan_bulanan, 0, ',', '.') }})</option>@endforeach
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Jabatan Fungsional Dosen</label>
                  <select name="tunjangan_fungsional_dosen_id" class="form-select form-select-sm">
                    <option value="">-- Non-Dosen / Tendik (2% GP) --</option>
                    @foreach ($fungsionals as $f)<option value="{{ $f->id }}" @selected($p->tunjangan_fungsional_dosen_id === $f->id)>{{ $f->nama }} (Dasar Rp {{ number_format($f->tunjangan_dasar, 0, ',', '.') }})</option>@endforeach
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Sumber Dana</label>
                  <select name="sumber_dana_id" class="form-select form-select-sm">
                    @foreach ($sumberDanas as $sd)<option value="{{ $sd->id }}" @selected($p->sumber_dana_id === $sd->id)>{{ $sd->kode }} - {{ $sd->nama }}</option>@endforeach
                  </select>
                </div>
                <div class="col-md-3">
                  <label class="form-label">Jumlah Anak</label>
                  <input type="number" name="jumlah_anak" class="form-control form-control-sm" value="{{ $p->jumlah_anak }}" min="0" max="10" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                  <div class="form-check mb-1"><input type="checkbox" name="status_kawin" value="1" class="form-check-input" id="kw{{ $p->id }}" @checked($p->status_kawin)><label class="form-check-label" for="kw{{ $p->id }}">Kawin (10% GP)</label></div>
                </div>
                <div class="col-md-4"><label class="form-label">Tunj. Transport (Rp)</label><input type="number" name="tunjangan_transport" class="form-control form-control-sm" value="{{ $p->tunjangan_transport }}" min="0" required></div>
                <div class="col-md-4"><label class="form-label">Tunj. Rumah (Rp)</label><input type="number" name="tunjangan_rumah" class="form-control form-control-sm" value="{{ $p->tunjangan_rumah }}" min="0" required></div>
                <div class="col-md-4"><label class="form-label">Potongan Infaq (Rp)</label><input type="number" name="potongan_infaq" class="form-control form-control-sm" value="{{ $p->potongan_infaq }}" min="0" required></div>
                <div class="col-12 d-flex gap-4 mt-2">
                  <div class="form-check"><input type="hidden" name="ikut_bpjs" value="0"><input type="checkbox" name="ikut_bpjs" value="1" class="form-check-input" id="bpjs{{ $p->id }}" @checked($p->ikut_bpjs)><label class="form-check-label" for="bpjs{{ $p->id }}">Ikut BPJS (JHT/JP/Kesehatan)</label></div>
                  <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="pAct{{ $p->id }}" @checked($p->is_active)><label class="form-check-label" for="pAct{{ $p->id }}">Aktif di Payroll</label></div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm">Simpan Profil</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endforeach
@endsection
