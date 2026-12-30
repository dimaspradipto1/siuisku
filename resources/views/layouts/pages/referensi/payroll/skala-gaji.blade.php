@extends('layouts.dashboard.template')

@section('content')
  @php
    $activeTab = request('tab', 'skala');
  @endphp
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">MKG / Skala Gaji Pokok &amp; Parameter Payroll</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">MKG / Skala Gaji Pokok</span>
          </nav>
        </div>
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link {{ $activeTab === 'skala' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabSkala" type="button">Matriks Skala GP (MKG)</button></li>
        <li class="nav-item"><button class="nav-link {{ $activeTab === 'struktural' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabStruktural" type="button">Tunjangan Struktural (9 Level)</button></li>
        <li class="nav-item"><button class="nav-link {{ $activeTab === 'fungsional' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabFungsional" type="button">Tunjangan Fungsional Dosen</button></li>
        <li class="nav-item"><button class="nav-link {{ $activeTab === 'parameter' ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tabParameter" type="button">Parameter BPJS, UMK &amp; PPh 21</button></li>
      </ul>

      <div class="tab-content">
        {{-- TAB 1: SKALA GAJI POKOK --}}
        <div class="tab-pane fade {{ $activeTab === 'skala' ? 'show active' : '' }}" id="tabSkala">
          <div class="card border-top border-success">
            <form action="{{ route('skala-gaji.update') }}" method="POST">
              @csrf @method('PUT')
              <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                  <h5 class="card-title mb-0">Skala Gaji Pokok menurut Pendidikan &times; Masa Kerja (Tahun)</h5>
                  <small class="text-muted">Kenaikan berkala {{ number_format($parameter->kenaikan_berkala_persen, 1) }}% tiap 2 tahun (maks. {{ $parameter->maks_masa_kerja_tahun }} tahun).</small>
                </div>
                @if ($canUpdate)
                  <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Skala GP</button>
                @endif
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 11px;">
                    <thead class="table-light">
                      <tr>
                        <th style="min-width: 90px;">Pendidikan</th>
                        @foreach ($years as $y)
                          <th class="text-center" style="min-width: 95px;">{{ $y }} th</th>
                        @endforeach
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($jenjangList as $jenjang)
                        <tr>
                          <td class="fw-bold">{{ $jenjang }}</td>
                          @foreach ($years as $y)
                            @php $val = $matrix[$jenjang][$y]->gaji_pokok ?? 0; @endphp
                            <td>
                              @if ($canUpdate)
                                <input type="number" name="skala[{{ $jenjang }}][{{ $y }}]" value="{{ $val }}" min="0" class="form-control form-control-sm text-end px-1" style="font-size: 11px;">
                              @else
                                <div class="text-end">{{ number_format($val, 0, ',', '.') }}</div>
                              @endif
                            </td>
                          @endforeach
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </form>
          </div>
        </div>

        {{-- TAB 2: TUNJANGAN STRUKTURAL --}}
        <div class="tab-pane fade {{ $activeTab === 'struktural' ? 'show active' : '' }}" id="tabStruktural">
          <div class="card border-top border-success">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
              <h5 class="card-title mb-0">Level Jabatan Struktural &amp; Koefisien Fungsional</h5>
              @if ($canCreate)
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addLevelStrukturalModal">
                  <i class="fa-solid fa-plus me-1"></i>Tambah Level
                </button>
              @endif
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
                  <thead class="table-light">
                    <tr><th>Level</th><th>Nama Level</th><th class="text-end">Tunjangan / Bulan</th><th class="text-center">Koefisien Fungsional</th><th>Cakupan Jabatan</th><th class="text-center">Aksi</th></tr>
                  </thead>
                  <tbody>
                    @foreach ($levels as $lvl)
                      <tr>
                        <td><span class="badge bg-primary-subtle text-primary">Level {{ $lvl->level }}</span></td>
                        <td class="fw-semibold">{{ $lvl->nama }}</td>
                        <td class="text-end">Rp {{ number_format($lvl->tunjangan_bulanan, 0, ',', '.') }}</td>
                        <td class="text-center fw-semibold">{{ number_format($lvl->koefisien_fungsional, 2) }}x</td>
                        <td>{{ $lvl->cakupan_jabatan ?: '-' }}</td>
                        <td class="text-center text-nowrap">
                          @if ($canUpdate)
                            <button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editLvl{{ $lvl->id }}" title="Edit"><i class="fa-solid fa-pen"></i></button>
                          @endif
                          @if ($canDelete)
                            <form action="{{ route('skala-gaji.level-struktural.destroy', $lvl) }}" method="POST" class="d-inline" data-confirm="Hapus Level {{ $lvl->level }} ({{ $lvl->nama }})?" data-confirm-title="Hapus Level?" data-confirm-btn="Ya, Hapus">
                              @csrf @method('DELETE')
                              <button type="submit" class="btn btn-danger btn-sm btn-action-icon" title="Hapus"><i class="fa-solid fa-trash-can"></i></button>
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

        {{-- TAB 3: TUNJANGAN FUNGSIONAL DOSEN --}}
        <div class="tab-pane fade {{ $activeTab === 'fungsional' ? 'show active' : '' }}" id="tabFungsional">
          <div class="card border-top border-success mb-3">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
              <h5 class="card-title mb-0">Tunjangan Dasar Jabatan Fungsional Dosen</h5>
              @if ($canCreate)
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addFungsionalModal">
                  <i class="fa-solid fa-plus me-1"></i>Tambah Jabatan
                </button>
              @endif
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
                  <thead class="table-light"><tr><th>Kode</th><th>Jabatan Akademik</th><th class="text-end">Tunjangan Dasar / Bulan</th><th class="text-center">Aksi</th></tr></thead>
                  <tbody>
                    @foreach ($fungsionals as $f)
                      <tr>
                        <td><code>{{ $f->kode }}</code></td>
                        <td class="fw-semibold">{{ $f->nama }}</td>
                        <td class="text-end">Rp {{ number_format($f->tunjangan_dasar, 0, ',', '.') }}</td>
                        <td class="text-center text-nowrap">
                          @if ($canUpdate)
                            <button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editFung{{ $f->id }}" title="Edit"><i class="fa-solid fa-pen"></i></button>
                          @endif
                          @if ($canDelete)
                            <form action="{{ route('skala-gaji.tunjangan-fungsional.destroy', $f) }}" method="POST" class="d-inline" data-confirm="Hapus jabatan {{ $f->nama }}?" data-confirm-title="Hapus Jabatan?" data-confirm-btn="Ya, Hapus">
                              @csrf @method('DELETE')
                              <button type="submit" class="btn btn-danger btn-sm btn-action-icon" title="Hapus"><i class="fa-solid fa-trash-can"></i></button>
                            </form>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              <small class="text-muted">Catatan: Untuk Tenaga Kependidikan tanpa jabatan akademik, tunjangan fungsional = {{ number_format($parameter->tunj_fungsional_tendik_persen, 1) }}% &times; Gaji Pokok.</small>
            </div>
          </div>

          <div class="card">
            <div class="card-header"><h5 class="card-title mb-0">Matriks Otomatis: Tunjangan Fungsional &times; Koefisien Level Struktural</h5></div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0" style="font-size: 11px;">
                  <thead class="table-light">
                    <tr>
                      <th>Level Struktural</th>
                      <th class="text-center">Koef.</th>
                      @foreach ($fungsionals as $f)<th class="text-end">{{ $f->nama }}</th>@endforeach
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($levels as $lvl)
                      <tr>
                        <td class="fw-semibold">{{ $lvl->level }}. {{ $lvl->nama }}</td>
                        <td class="text-center">{{ number_format($lvl->koefisien_fungsional, 2) }}</td>
                        @foreach ($fungsionals as $f)
                          <td class="text-end">Rp {{ number_format((int) round($f->tunjangan_dasar * $lvl->koefisien_fungsional), 0, ',', '.') }}</td>
                        @endforeach
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        {{-- TAB 4: PARAMETER BPJS, UMK, PPH 21 --}}
        <div class="tab-pane fade {{ $activeTab === 'parameter' ? 'show active' : '' }}" id="tabParameter">
          <div class="card border-top border-success">
            <form action="{{ route('skala-gaji.parameter.update') }}" method="POST">
              @csrf @method('PUT')
              <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">Parameter Global Payroll, BPJS &amp; PPh 21</h5>
                @if ($canUpdate)
                  <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-floppy-disk me-1"></i>Simpan Parameter</button>
                @endif
              </div>
              <div class="card-body">
                <div class="row g-3" style="font-size: 13px;">
                  <div class="col-md-4"><label class="form-label fw-semibold">UMK Minimum (Rp)</label><input type="number" name="umk_minimum" class="form-control form-control-sm" value="{{ $parameter->umk_minimum }}" required></div>
                  <div class="col-md-4"><label class="form-label fw-semibold">Batas Bruto Maksimal (Rp)</label><input type="number" name="batas_bruto_maks" class="form-control form-control-sm" value="{{ $parameter->batas_bruto_maks }}" required></div>
                  <div class="col-md-4"><label class="form-label fw-semibold">Tanggal Cut-off Payroll</label><input type="number" name="cutoff_tanggal" class="form-control form-control-sm" value="{{ $parameter->cutoff_tanggal }}" min="1" max="28" required></div>

                  <div class="col-md-3"><label class="form-label fw-semibold">Kenaikan Berkala (%)</label><input type="number" step="0.01" name="kenaikan_berkala_persen" class="form-control form-control-sm" value="{{ $parameter->kenaikan_berkala_persen }}" required></div>
                  <div class="col-md-3"><label class="form-label fw-semibold">Maks. Masa Kerja (Th)</label><input type="number" name="maks_masa_kerja_tahun" class="form-control form-control-sm" value="{{ $parameter->maks_masa_kerja_tahun }}" required></div>
                  <div class="col-md-3"><label class="form-label fw-semibold">Tunj. Pasangan (% GP)</label><input type="number" step="0.01" name="tunj_pasangan_persen" class="form-control form-control-sm" value="{{ $parameter->tunj_pasangan_persen }}" required></div>
                  <div class="col-md-3"><label class="form-label fw-semibold">Tunj. Anak (% GP / maks anak)</label>
                    <div class="input-group input-group-sm">
                      <input type="number" step="0.01" name="tunj_anak_persen" class="form-control" value="{{ $parameter->tunj_anak_persen }}" required>
                      <input type="number" name="maks_jumlah_anak" class="form-control" value="{{ $parameter->maks_jumlah_anak }}" required title="Maks jumlah anak">
                    </div>
                  </div>

                  <div class="col-md-4"><label class="form-label fw-semibold">Tunj. Fungsional Tendik (% GP)</label><input type="number" step="0.01" name="tunj_fungsional_tendik_persen" class="form-control form-control-sm" value="{{ $parameter->tunj_fungsional_tendik_persen }}" required></div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold">Dasar Upah BPJS</label>
                    <select name="basis_bpjs" class="form-select form-select-sm">
                      <option value="gp_tunjangan_tetap" @selected($parameter->basis_bpjs === 'gp_tunjangan_tetap')>Gaji Pokok + Tunjangan Tetap (Best Practice)</option>
                      <option value="bruto" @selected($parameter->basis_bpjs === 'bruto')>Penghasilan Bruto</option>
                    </select>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label fw-semibold">Metode PPh 21</label>
                    <select name="metode_pph21" class="form-select form-select-sm">
                      <option value="gross" @selected($parameter->metode_pph21 === 'gross')>Gross (Ditanggung Pegawai)</option>
                      <option value="gross_up" @selected($parameter->metode_pph21 === 'gross_up')>Gross-Up (Tunjangan Pajak)</option>
                      <option value="ditanggung_yayasan" @selected($parameter->metode_pph21 === 'ditanggung_yayasan')>Ditanggung Yayasan</option>
                    </select>
                  </div>

                  <div class="col-12"><hr class="my-1"><strong class="text-primary">Iuran BPJS Pegawai &amp; Pemberi Kerja</strong></div>
                  <div class="col-md-3"><label class="form-label">JHT Pegawai (%)</label><input type="number" step="0.01" name="jht_pegawai_persen" class="form-control form-control-sm" value="{{ $parameter->jht_pegawai_persen }}" required></div>
                  <div class="col-md-3"><label class="form-label">JP Pegawai (%)</label><input type="number" step="0.01" name="jp_pegawai_persen" class="form-control form-control-sm" value="{{ $parameter->jp_pegawai_persen }}" required></div>
                  <div class="col-md-3"><label class="form-label">Batas Upah JP (Rp)</label><input type="number" name="batas_upah_jp" class="form-control form-control-sm" value="{{ $parameter->batas_upah_jp }}" required></div>
                  <div class="col-md-3"><label class="form-label">BPJS Kes Pegawai (%)</label><input type="number" step="0.01" name="bpjs_kes_pegawai_persen" class="form-control form-control-sm" value="{{ $parameter->bpjs_kes_pegawai_persen }}" required></div>

                  <div class="col-md-3"><label class="form-label">Batas Upah BPJS Kes (Rp)</label><input type="number" name="batas_upah_bpjs_kes" class="form-control form-control-sm" value="{{ $parameter->batas_upah_bpjs_kes }}" required></div>
                  <div class="col-md-3"><label class="form-label">BPJS Kes Staf Level 9 (Rp)</label><input type="number" name="bpjs_kes_staf_tetap" class="form-control form-control-sm" value="{{ $parameter->bpjs_kes_staf_tetap }}" required></div>
                  <div class="col-md-2"><label class="form-label">JKK Pemberi Kerja (%)</label><input type="number" step="0.01" name="jkk_pemberi_kerja_persen" class="form-control form-control-sm" value="{{ $parameter->jkk_pemberi_kerja_persen }}" required></div>
                  <div class="col-md-2"><label class="form-label">JKM Pemberi Kerja (%)</label><input type="number" step="0.01" name="jkm_pemberi_kerja_persen" class="form-control form-control-sm" value="{{ $parameter->jkm_pemberi_kerja_persen }}" required></div>
                  <div class="col-md-2"><label class="form-label">Kes Pemberi Kerja (%)</label><input type="number" step="0.01" name="bpjs_kes_pemberi_kerja_persen" class="form-control form-control-sm" value="{{ $parameter->bpjs_kes_pemberi_kerja_persen }}" required></div>

                  <div class="col-12"><hr class="my-1"><strong class="text-primary">Potongan Kehadiran &amp; Penandatangan Slip Gaji</strong></div>
                  <div class="col-md-4"><label class="form-label">Potongan Alpa per Hari (Rp)</label><input type="number" name="potongan_alpa_per_hari" class="form-control form-control-sm" value="{{ $parameter->potongan_alpa_per_hari }}" required></div>
                  <div class="col-md-4"><label class="form-label">Potongan Terlambat per Kejadian (Rp)</label><input type="number" name="potongan_terlambat_per_kejadian" class="form-control form-control-sm" value="{{ $parameter->potongan_terlambat_per_kejadian }}" required></div>
                  <div class="col-md-4"><label class="form-label">Penandatangan Slip Gaji (Yayasan)</label><input name="penandatangan_slip" class="form-control form-control-sm" value="{{ $parameter->penandatangan_slip ?? 'Maya Novitasari, S.KOM., MM' }}"></div>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($canUpdate)
    @foreach ($levels as $lvl)
      <div class="modal fade" id="editLvl{{ $lvl->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('skala-gaji.level-struktural.update', $lvl) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit Level {{ $lvl->level }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="mb-2"><label class="form-label">Nama Level</label><input name="nama" class="form-control form-control-sm" value="{{ $lvl->nama }}" required></div>
                <div class="row g-2 mb-2">
                  <div class="col-6"><label class="form-label">Tunjangan / Bulan (Rp)</label><input type="number" name="tunjangan_bulanan" class="form-control form-control-sm" value="{{ $lvl->tunjangan_bulanan }}" min="0" required></div>
                  <div class="col-6"><label class="form-label">Koefisien Fungsional</label><input type="number" step="0.01" name="koefisien_fungsional" class="form-control form-control-sm" value="{{ $lvl->koefisien_fungsional }}" min="0" required></div>
                </div>
                <div class="mb-2"><label class="form-label">Cakupan Jabatan</label><input name="cakupan_jabatan" class="form-control form-control-sm" value="{{ $lvl->cakupan_jabatan }}"></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endforeach

    @foreach ($fungsionals as $f)
      <div class="modal fade" id="editFung{{ $f->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('skala-gaji.tunjangan-fungsional.update', $f) }}" method="POST">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit {{ $f->nama }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="mb-2"><label class="form-label">Jabatan Akademik</label><input name="nama" class="form-control form-control-sm" value="{{ $f->nama }}" required></div>
                <div class="mb-2"><label class="form-label">Tunjangan Dasar (Rp)</label><input type="number" name="tunjangan_dasar" class="form-control form-control-sm" value="{{ $f->tunjangan_dasar }}" min="0" required></div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endforeach
  @endif

  @if ($canCreate)
    <div class="modal fade" id="addLevelStrukturalModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('skala-gaji.level-struktural.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Level Tunjangan Struktural</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="row g-2 mb-2">
                <div class="col-4"><label class="form-label">Level</label><input type="number" name="level" class="form-control form-control-sm" value="{{ ($levels->max('level') ?? 0) + 1 }}" min="1" required></div>
                <div class="col-8"><label class="form-label">Nama Level</label><input name="nama" class="form-control form-control-sm" placeholder="Contoh: Kepala Unit" required></div>
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label">Tunjangan / Bulan (Rp)</label><input type="number" name="tunjangan_bulanan" class="form-control form-control-sm" value="0" min="0" required></div>
                <div class="col-6"><label class="form-label">Koefisien Fungsional</label><input type="number" step="0.01" name="koefisien_fungsional" class="form-control form-control-sm" value="0.65" min="0" required></div>
              </div>
              <div class="mb-2"><label class="form-label">Cakupan Jabatan</label><input name="cakupan_jabatan" class="form-control form-control-sm" placeholder="Daftar jabatan yang termasuk"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="modal fade" id="addFungsionalModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('skala-gaji.tunjangan-fungsional.store') }}" method="POST">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Tunjangan Fungsional Dosen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="row g-2 mb-2">
                <div class="col-4"><label class="form-label">Kode</label><input name="kode" class="form-control form-control-sm" placeholder="Contoh: L2" required></div>
                <div class="col-8"><label class="form-label">Jabatan Akademik</label><input name="nama" class="form-control form-control-sm" required></div>
              </div>
              <div class="mb-2"><label class="form-label">Tunjangan Dasar / Bulan (Rp)</label><input type="number" name="tunjangan_dasar" class="form-control form-control-sm" value="0" min="0" required></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection
