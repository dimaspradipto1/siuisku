@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item active">Pegawai</span>
          </nav>
          <span class="small text-muted">Daftar Pegawai</span>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif
      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      <div class="row g-3">
        <div class="col-12 col-xl-3">
          <div class="card border-top border-warning">
            <div class="card-header d-flex align-items-center justify-content-between gap-2">
              <h5 class="card-title mb-0"><i class="fa-solid fa-filter me-2"></i>Filter Pegawai</h5>
              <button
                type="button"
                class="btn btn-warning btn-sm"
                data-bs-toggle="collapse"
                data-bs-target="#pegawaiFiltersBody"
                aria-expanded="true"
                aria-controls="pegawaiFiltersBody"
                aria-label="Buka atau tutup filter"
              >
                <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
              </button>
            </div>
            <div id="pegawaiFiltersBody" class="card-body collapse show">
              <form action="{{ route('pegawai.index') }}" method="GET">
                <div class="accordion accordion-flush mb-3" id="pegawaiFilterAccordion">
                  <div class="accordion-item border-bottom border-warning">
                    <h2 class="accordion-header" id="pegawaiSearchHeading">
                      <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#pegawaiSearchPanel" aria-expanded="true" aria-controls="pegawaiSearchPanel">
                        Cari Pegawai
                      </button>
                    </h2>
                    <div id="pegawaiSearchPanel" class="accordion-collapse collapse show" aria-labelledby="pegawaiSearchHeading">
                      <div class="accordion-body px-2 py-2">
                        <label for="pegawaiSearch" class="visually-hidden">Cari Pegawai</label>
                        <input id="pegawaiSearch" type="search" name="search" class="form-control form-control-sm" value="{{ $filters['search'] ?? '' }}" placeholder="NIP, NIDN, NUPTK, nama">
                      </div>
                    </div>
                  </div>
                  <div class="accordion-item border-bottom border-warning">
                    <h2 class="accordion-header" id="unitKerjaFilterHeading">
                      <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#unitKerjaFilterPanel" aria-expanded="true" aria-controls="unitKerjaFilterPanel">
                        Unit Kerja
                      </button>
                    </h2>
                    <div id="unitKerjaFilterPanel" class="accordion-collapse collapse show" aria-labelledby="unitKerjaFilterHeading">
                      <div class="accordion-body px-2 py-2">
                        <label for="unitKerjaFilter" class="visually-hidden">Unit Kerja</label>
                        <select id="unitKerjaFilter" name="unit_kerja_id" class="form-select form-select-sm select2" data-placeholder="Semua Unit Kerja">
                          <option value="">Semua Unit Kerja</option>
                          @foreach ($unitKerjaOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) ($filters['unit_kerja_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>
                  <div class="accordion-item border-bottom border-warning">
                    <h2 class="accordion-header" id="homebaseFilterHeading">
                      <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#homebaseFilterPanel" aria-expanded="true" aria-controls="homebaseFilterPanel">
                        Homebase
                      </button>
                    </h2>
                    <div id="homebaseFilterPanel" class="accordion-collapse collapse show" aria-labelledby="homebaseFilterHeading">
                      <div class="accordion-body px-2 py-2">
                        <label for="homebaseFilter" class="visually-hidden">Homebase</label>
                        <select id="homebaseFilter" name="homebase_unit_id" class="form-select form-select-sm select2" data-placeholder="Semua Homebase">
                          <option value="">Semua Homebase</option>
                          @foreach ($homebaseOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) ($filters['homebase_unit_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>
                  <div class="accordion-item border-bottom border-warning">
                    <h2 class="accordion-header" id="hubunganKerjaFilterHeading">
                      <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#hubunganKerjaFilterPanel" aria-expanded="true" aria-controls="hubunganKerjaFilterPanel">
                        Hubungan Kerja
                      </button>
                    </h2>
                    <div id="hubunganKerjaFilterPanel" class="accordion-collapse collapse show" aria-labelledby="hubunganKerjaFilterHeading">
                      <div class="accordion-body px-2 py-2">
                        <label for="hubunganKerjaFilter" class="visually-hidden">Hubungan Kerja</label>
                        <select id="hubunganKerjaFilter" name="hubungan_kerja_id" class="form-select form-select-sm select2" data-placeholder="Semua Hubungan Kerja">
                          <option value="">Semua Hubungan Kerja</option>
                          @foreach ($hubunganKerjaOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) ($filters['hubungan_kerja_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>
                  <div class="accordion-item border-bottom border-warning">
                    <h2 class="accordion-header" id="statusPegawaiFilterHeading">
                      <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#statusPegawaiFilterPanel" aria-expanded="true" aria-controls="statusPegawaiFilterPanel">
                        Status Pegawai
                      </button>
                    </h2>
                    <div id="statusPegawaiFilterPanel" class="accordion-collapse collapse show" aria-labelledby="statusPegawaiFilterHeading">
                      <div class="accordion-body px-2 py-2">
                        <label for="statusPegawaiFilter" class="visually-hidden">Status Pegawai</label>
                        <select id="statusPegawaiFilter" name="status_aktif_id" class="form-select form-select-sm select2" data-placeholder="Semua Status Pegawai">
                          <option value="">Semua Status Pegawai</option>
                          @foreach ($statusAktifOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) ($filters['status_aktif_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>
                  <div class="accordion-item border-bottom border-warning">
                    <h2 class="accordion-header" id="jabatanAkademikFilterHeading">
                      <button class="accordion-button py-2 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#jabatanAkademikFilterPanel" aria-expanded="true" aria-controls="jabatanAkademikFilterPanel">
                        Jabatan Akademik
                      </button>
                    </h2>
                    <div id="jabatanAkademikFilterPanel" class="accordion-collapse collapse show" aria-labelledby="jabatanAkademikFilterHeading">
                      <div class="accordion-body px-2 py-2">
                        <label for="jabatanAkademikFilter" class="visually-hidden">Jabatan Akademik</label>
                        <select id="jabatanAkademikFilter" name="klasifikasi_sdm_id" class="form-select form-select-sm select2" data-placeholder="Semua Jabatan Akademik">
                          <option value="">Semua Jabatan Akademik</option>
                          @foreach ($klasifikasiSdmOptions as $id => $nama)
                            <option value="{{ $id }}" @selected((string) ($filters['klasifikasi_sdm_id'] ?? '') === (string) $id)>{{ $nama }}</option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="d-flex gap-2">
                  <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>Terapkan
                  </button>
                  <a href="{{ route('pegawai.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-12 col-xl-9">
          <div class="card border-top border-success">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
              <h5 class="card-title mb-0">Data Pegawai</h5>
              @if ($canCreate)
                <a href="{{ route('pegawai.create') }}" class="btn btn-success btn-sm">
                  <i class="fa-solid fa-plus me-1"></i>Tambah Pegawai
                </a>
              @endif
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                  <thead class="table-primary">
                    <tr>
                      <th>NIP</th>
                      <th>NIDN</th>
                      <th>NUPTK</th>
                      <th>Nama Pegawai</th>
                      <th>Unit Kerja</th>
                      <th>Status</th>
                      <th class="text-center">Terhubung SISTER</th>
                      <th class="text-center">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($pegawais as $pegawai)
                      <tr>
                        <td class="text-nowrap">{{ $pegawai->nip }}</td>
                        <td>{{ $pegawai->nidn ?: '-' }}</td>
                        <td>{{ $pegawai->nuptk ?: '-' }}</td>
                        <td>{{ trim(($pegawai->gelar_depan ? $pegawai->gelar_depan.' ' : '').$pegawai->nama.($pegawai->gelar_belakang ? ', '.$pegawai->gelar_belakang : '')) }}</td>
                        <td>{{ $pegawai->unitKerja?->nama ?: '-' }}</td>
                        <td>{{ $pegawai->statusAktif?->kode ?: '-' }}</td>
                        <td class="text-center">
                          @if ($pegawai->terhubung_sister)
                            <span class="text-success" aria-label="Terhubung SISTER"><i class="fa-solid fa-check"></i></span>
                          @else
                            <span class="text-danger" aria-label="Belum terhubung SISTER"><i class="fa-solid fa-xmark"></i></span>
                          @endif
                        </td>
                        <td class="text-center text-nowrap">
                          <a href="{{ route('pegawai.show', $pegawai) }}" class="btn btn-info btn-sm text-white" title="Lihat pegawai" aria-label="Lihat pegawai">
                            <i class="fa-solid fa-eye"></i>
                          </a>
                          @if ($canUpdate)
                            <a href="{{ route('pegawai.edit', $pegawai) }}" class="btn btn-warning btn-sm text-white" title="Edit pegawai" aria-label="Edit pegawai">
                              <i class="fa-solid fa-pen"></i>
                            </a>
                          @endif
                          @if ($canDelete)
                            <form action="{{ route('pegawai.destroy', $pegawai) }}" method="POST" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data pegawai ini?')">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-danger btn-sm" title="Hapus pegawai" aria-label="Hapus pegawai">
                                <i class="fa-solid fa-trash-can"></i>
                              </button>
                            </form>
                          @endif
                        </td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="8" class="py-4 text-center text-muted">
                          Belum ada data pegawai.
                          @if ($canCreate)
                            <a href="{{ route('pegawai.create') }}">Tambah pegawai pertama</a>.
                          @endif
                        </td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
              {{ $pegawais->links() }}
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
