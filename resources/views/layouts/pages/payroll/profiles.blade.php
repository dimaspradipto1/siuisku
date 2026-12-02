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
        <div class="d-flex gap-2">
          <form action="{{ route('payroll-profile.sync') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">
              <i class="bi bi-arrow-repeat me-1"></i>Auto-Sync Pegawai ({{ $totalProfiles }}/{{ $totalPegawai }})
            </button>
          </form>
        </div>
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

      <div class="card border-top border-success">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <form method="GET" action="{{ route('payroll-profile.index') }}" class="d-flex gap-2">
            <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Cari NIP atau Nama Pegawai..." style="min-width: 260px;">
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
                  <th>NIP</th>
                  <th>Nama Pegawai</th>
                  <th>Pendidikan</th>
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
                  <tr>
                    <td>{{ $p->pegawai?->nip ?: '-' }}</td>
                    <td class="fw-semibold">{{ $p->pegawai?->nama ?: '-' }}</td>
                    <td><span class="badge bg-info-subtle text-info">{{ $p->jenjang_pendidikan }}</span></td>
                    <td>{{ $p->tmt_kerja?->format('d/m/Y') ?: '-' }}</td>
                    <td><span class="badge bg-primary-subtle text-primary">{{ $p->statusPajak?->kode ?: 'TK/0' }}</span></td>
                    <td>{{ $p->levelStruktural ? 'Lv.'.$p->levelStruktural->level.' '.$p->levelStruktural->nama : 'Lv.9 Staf' }}</td>
                    <td>{{ $p->tunjanganFungsionalDosen?->nama ?: 'Tendik (2% GP)' }}</td>
                    <td>{{ $p->sumberDana?->nama ?: '-' }}</td>
                    <td class="text-center">
                      <button type="button" class="btn btn-warning btn-sm text-white py-0 px-2" data-bs-toggle="modal" data-bs-target="#editProf{{ $p->id }}"><i class="fa-solid fa-pen"></i></button>
                    </td>
                  </tr>

                  <div class="modal fade" id="editProf{{ $p->id }}" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                      <form class="modal-content" action="{{ route('payroll-profile.update', $p) }}" method="POST">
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
                        <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Simpan Profil</button></div>
                      </form>
                    </div>
                  </div>
                @empty
                  <tr><td colspan="9" class="text-center text-muted py-4">Belum ada profil gaji. Klik <strong>Auto-Sync Pegawai</strong> untuk membuat otomatis.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          <div class="mt-2">{{ $profiles->links() }}</div>
        </div>
      </div>
    </div>
  </main>
@endsection
