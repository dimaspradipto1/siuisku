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
                <input type="file" name="file" class="form-control form-control-sm {{ $errors->has('file') ? 'is-invalid' : '' }}" accept=".xlsx,.xls,.xlsm,.ods,.csv" required>
                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
    @php
      $basicModal = $p->resolvedBasicGaji();
      $isThisEditError = (string) old('_edit_profile_id') === (string) $p->id;
    @endphp
    <div class="modal fade" id="editProf{{ $p->id }}" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('payroll-profile.update', $p) }}" method="POST" novalidate>
            @csrf @method('PUT')
            <input type="hidden" name="_edit_profile_id" value="{{ $p->id }}">
            <div class="modal-header"><h5 class="modal-title">Edit Profil Gaji — {{ $p->pegawai?->nama }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="row g-2">
                <div class="col-md-4">
                  <label class="form-label">Jenjang Pendidikan (MKG)</label>
                  <select name="jenjang_pendidikan" class="form-select form-select-sm {{ $isThisEditError && $errors->has('jenjang_pendidikan') ? 'is-invalid' : '' }}" required>
                    @foreach ($jenjangList as $j)<option value="{{ $j }}" @selected(($isThisEditError ? old('jenjang_pendidikan') : $p->jenjang_pendidikan) === $j)>{{ $j }}</option>@endforeach
                  </select>
                  @if ($isThisEditError) @error('jenjang_pendidikan')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-4">
                  <label class="form-label">TMT Masuk Kerja</label>
                  <input type="date" name="tmt_kerja" class="form-control form-control-sm {{ $isThisEditError && $errors->has('tmt_kerja') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('tmt_kerja') : $p->tmt_kerja?->format('Y-m-d') }}">
                  @if ($isThisEditError) @error('tmt_kerja')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-4">
                  <label class="form-label">Status Pajak (PTKP)</label>
                  <select name="status_pajak_id" class="form-select form-select-sm {{ $isThisEditError && $errors->has('status_pajak_id') ? 'is-invalid' : '' }}">
                    @foreach ($statusPajaks as $sp)<option value="{{ $sp->id }}" @selected((string) ($isThisEditError ? old('status_pajak_id') : $p->status_pajak_id) === (string) $sp->id)>{{ $sp->kode }} (TER {{ $sp->kategori_ter }})</option>@endforeach
                  </select>
                  @if ($isThisEditError) @error('status_pajak_id')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-12">
                  <div class="p-2 px-3 rounded-3 border bg-light">
                    <div class="row align-items-center g-2">
                      <div class="col-md-6">
                        <label class="form-label fw-semibold mb-1">Basic Gaji Khusus / SK (Rp) <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="number" name="gaji_pokok_override" class="form-control form-control-sm {{ $isThisEditError && $errors->has('gaji_pokok_override') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('gaji_pokok_override') : $p->gaji_pokok_override }}" min="0" step="1000" placeholder="Kosongkan untuk otomatis ikut Skala MKG">
                        @if ($isThisEditError) @error('gaji_pokok_override')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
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
                  <select name="level_struktural_id" class="form-select form-select-sm {{ $isThisEditError && $errors->has('level_struktural_id') ? 'is-invalid' : '' }}">
                    @foreach ($levels as $lvl)<option value="{{ $lvl->id }}" @selected((string) ($isThisEditError ? old('level_struktural_id') : $p->level_struktural_id) === (string) $lvl->id)>Lv.{{ $lvl->level }} - {{ $lvl->nama }} (Rp {{ number_format($lvl->tunjangan_bulanan, 0, ',', '.') }})</option>@endforeach
                  </select>
                  @if ($isThisEditError) @error('level_struktural_id')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-6">
                  <label class="form-label">Jabatan Fungsional Dosen</label>
                  <select name="tunjangan_fungsional_dosen_id" class="form-select form-select-sm {{ $isThisEditError && $errors->has('tunjangan_fungsional_dosen_id') ? 'is-invalid' : '' }}">
                    <option value="">-- Non-Dosen / Tendik (2% GP) --</option>
                    @foreach ($fungsionals as $f)<option value="{{ $f->id }}" @selected((string) ($isThisEditError ? old('tunjangan_fungsional_dosen_id') : $p->tunjangan_fungsional_dosen_id) === (string) $f->id)>{{ $f->nama }} (Dasar Rp {{ number_format($f->tunjangan_dasar, 0, ',', '.') }})</option>@endforeach
                  </select>
                  @if ($isThisEditError) @error('tunjangan_fungsional_dosen_id')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-6">
                  <label class="form-label">Sumber Dana</label>
                  <select name="sumber_dana_id" class="form-select form-select-sm {{ $isThisEditError && $errors->has('sumber_dana_id') ? 'is-invalid' : '' }}">
                    @foreach ($sumberDanas as $sd)<option value="{{ $sd->id }}" @selected((string) ($isThisEditError ? old('sumber_dana_id') : $p->sumber_dana_id) === (string) $sd->id)>{{ $sd->kode }} - {{ $sd->nama }}</option>@endforeach
                  </select>
                  @if ($isThisEditError) @error('sumber_dana_id')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-3">
                  <label class="form-label">Jumlah Anak</label>
                  <input type="number" name="jumlah_anak" class="form-control form-control-sm {{ $isThisEditError && $errors->has('jumlah_anak') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('jumlah_anak') : $p->jumlah_anak }}" min="0" max="10" required>
                  @if ($isThisEditError) @error('jumlah_anak')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-3 d-flex align-items-end">
                  <div class="form-check mb-1"><input type="checkbox" name="status_kawin" value="1" class="form-check-input" id="kw{{ $p->id }}" @checked($isThisEditError ? (bool) old('status_kawin') : $p->status_kawin)><label class="form-check-label" for="kw{{ $p->id }}">Kawin (10% GP)</label></div>
                </div>
                <div class="col-md-4">
                  <label class="form-label">Tunj. Transport (Rp)</label>
                  <input type="number" name="tunjangan_transport" class="form-control form-control-sm {{ $isThisEditError && $errors->has('tunjangan_transport') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('tunjangan_transport') : $p->tunjangan_transport }}" min="0" required>
                  @if ($isThisEditError) @error('tunjangan_transport')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-4">
                  <label class="form-label">Tunj. Rumah (Rp)</label>
                  <input type="number" name="tunjangan_rumah" class="form-control form-control-sm {{ $isThisEditError && $errors->has('tunjangan_rumah') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('tunjangan_rumah') : $p->tunjangan_rumah }}" min="0" required>
                  @if ($isThisEditError) @error('tunjangan_rumah')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-4">
                  <label class="form-label">Potongan Infaq (Rp)</label>
                  <input type="number" name="potongan_infaq" class="form-control form-control-sm {{ $isThisEditError && $errors->has('potongan_infaq') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('potongan_infaq') : $p->potongan_infaq }}" min="0" required>
                  @if ($isThisEditError) @error('potongan_infaq')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-6">
                  <label class="form-label">Potongan Kegiatan Rutin (Rp)</label>
                  <input type="number" name="potongan_kegiatan" class="form-control form-control-sm {{ $isThisEditError && $errors->has('potongan_kegiatan') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('potongan_kegiatan') : ($p->potongan_kegiatan ?? 0) }}" min="0">
                  @if ($isThisEditError) @error('potongan_kegiatan')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-md-6">
                  <label class="form-label">Sumbangan Rutin (Rp)</label>
                  <input type="number" name="potongan_sumbangan" class="form-control form-control-sm {{ $isThisEditError && $errors->has('potongan_sumbangan') ? 'is-invalid' : '' }}" value="{{ $isThisEditError ? old('potongan_sumbangan') : ($p->potongan_sumbangan ?? 0) }}" min="0">
                  @if ($isThisEditError) @error('potongan_sumbangan')<div class="invalid-feedback">{{ $message }}</div>@enderror @endif
                </div>
                <div class="col-12 d-flex gap-4 mt-2">
                  <div class="form-check"><input type="hidden" name="ikut_bpjs" value="0"><input type="checkbox" name="ikut_bpjs" value="1" class="form-check-input" id="bpjs{{ $p->id }}" @checked($isThisEditError ? (bool) old('ikut_bpjs') : $p->ikut_bpjs)><label class="form-check-label" for="bpjs{{ $p->id }}">Ikut BPJS (JHT/JP/Kesehatan)</label></div>
                  <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="pAct{{ $p->id }}" @checked($isThisEditError ? (bool) old('is_active') : $p->is_active)><label class="form-check-label" for="pAct{{ $p->id }}">Aktif di Payroll</label></div>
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

@push('scripts')
  @if ($errors->any())
    <script>
      window.addEventListener('load', function () {
        @if (old('_edit_profile_id'))
          const editModal = document.getElementById('editProf{{ (int) old('_edit_profile_id') }}');
          if (editModal && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(editModal).show();
          }
        @elseif ($errors->has('file'))
          const importModal = document.getElementById('importBasicGajiModal');
          if (importModal && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(importModal).show();
          }
        @endif
      });
    </script>
  @endif
@endpush
