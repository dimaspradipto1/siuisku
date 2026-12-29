@extends('layouts.dashboard.template')

@section('content')
  @php
    $isKeluarga = ($section ?? '') === 'keluarga';
    $isKlasifikasi = ($section ?? '') === 'kepegawaian' && ($sub ?? '') === 'klasifikasi';
    $isHubunganKerja = ($section ?? '') === 'kepegawaian' && ($sub ?? '') === 'hubungan-kerja';
    $isKompensasi = ($section ?? '') === 'kompensasi';
    $isPengembangan = ($section ?? '') === 'pengembangan';
    $activeHubungan = in_array($sub ?? '', ['pasangan', 'anak', 'orang_tua'], true) ? $sub : '';
    $hubunganLabels = \App\Models\KeluargaPegawai::HUBUNGAN_OPTIONS;
    $addButtonLabel = $activeHubungan !== '' ? 'Tambah '.($hubunganLabels[$activeHubungan] ?? 'Keluarga') : 'Tambah Data Keluarga';
  @endphp
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">{{ $title }}</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Data Riwayat</span>
            <span class="breadcrumb-item active">{{ $title }}</span>
          </nav>
        </div>
        @if ($isKeluarga && $pegawai)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" id="btnOpenTambahKeluarga">
              <i class="bi bi-plus-lg me-1"></i>{{ $addButtonLabel }}
            </button>
          </div>
        @elseif ($isKlasifikasi && $pegawai)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#uploadSertifikasiModal">
              <i class="bi bi-upload me-1"></i>Upload Sertifikat (BNSP / Lokal)
            </button>
          </div>
        @elseif ($isKompensasi && $pegawai)
          <div class="page-header-actions">
            <button type="button" class="btn btn-success btn-sm" id="btnOpenTambahPenghargaan">
              <i class="bi bi-plus-lg me-1"></i>Tambah Prestasi / Penghargaan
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

      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Data belum dapat disimpan:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
      @endif

      @if ((! $isKlasifikasi && ! $isHubunganKerja) || ! $pegawai)
      <div class="card border-top border-success">
        <div class="card-body">
          @if (! $pegawai)
            <div class="alert alert-warning mb-0">Akun Anda belum tertaut ke data pegawai.</div>
          @elseif ($isKeluarga)
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">No</th>
                    <th>Nama Lengkap</th>
                    <th>Hubungan</th>
                    <th class="text-center">L/P</th>
                    <th>Tempat, Tanggal Lahir</th>
                    <th>Pekerjaan</th>
                    @if ($activeHubungan === '' || $activeHubungan === 'pasangan')
                      <th>No. Kartu Nikah</th>
                    @endif
                    <th class="text-center" style="width: 110px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($rows as $idx => $row)
                    @php
                      $ttlParts = array_filter([
                          $row->tempat_lahir,
                          $row->tanggal_lahir?->locale('id')->translatedFormat('d F Y'),
                      ]);
                    @endphp
                    <tr>
                      <td>{{ $idx + 1 }}</td>
                      <td>
                        <div class="fw-semibold">{{ $row->nama }}</div>
                        @if ($row->status_hubungan)
                          <small class="text-muted">{{ $row->status_hubungan }}</small>
                        @endif
                      </td>
                      <td><span class="badge bg-light text-dark border">{{ $row->hubunganLabel() }}</span></td>
                      <td class="text-center">{{ $row->jenis_kelamin === 'L' ? 'Laki-laki' : ($row->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</td>
                      <td>{{ $ttlParts !== [] ? implode(', ', $ttlParts) : '-' }}</td>
                      <td>{{ $row->pekerjaan ?: '-' }}</td>
                      @if ($activeHubungan === '' || $activeHubungan === 'pasangan')
                        <td>{{ $row->kartu_nikah ?: '-' }}</td>
                      @endif
                      <td class="text-center text-nowrap">
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-edit-keluarga"
                                title="Ubah data"
                                data-id="{{ $row->id }}"
                                data-action="{{ route('portal.keluarga.update', $row) }}"
                                data-hubungan="{{ $row->hubungan }}"
                                data-nama="{{ $row->nama }}"
                                data-jenis-kelamin="{{ $row->jenis_kelamin }}"
                                data-tempat-lahir="{{ $row->tempat_lahir }}"
                                data-tanggal-lahir="{{ $row->tanggal_lahir?->format('Y-m-d') }}"
                                data-status-hubungan="{{ $row->status_hubungan }}"
                                data-kartu-nikah="{{ $row->kartu_nikah }}"
                                data-pekerjaan="{{ $row->pekerjaan }}">
                          <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('portal.keluarga.destroy', $row) }}" method="POST" class="d-inline form-delete-keluarga" data-nama="{{ $row->nama }}">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus data">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="{{ ($activeHubungan === '' || $activeHubungan === 'pasangan') ? 8 : 7 }}" class="text-center text-muted py-4">
                        Belum ada catatan pada bagian <strong>{{ $title }}</strong>. Klik <strong>{{ $addButtonLabel }}</strong> atau unggah PDF <strong>Kartu Keluarga (KK)</strong> di menu <a href="{{ route('portal.dokumen') }}">Dokumen Internal</a> untuk pengisian otomatis.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @elseif ($isKompensasi)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <div>
                <h5 class="mb-0 fw-semibold"><i class="bi bi-trophy text-warning me-1"></i>Daftar Prestasi &amp; Penghargaan Saya</h5>
                <small class="text-muted">Anda dapat menambah, mengubah, atau menghapus prestasi pribadi secara mandiri. Data otomatis tersinkron ke SDM.</small>
              </div>
              <span class="badge bg-success-subtle text-success">{{ ($penghargaans ?? collect())->count() }} data</span>
            </div>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">No</th>
                    <th>Tanggal</th>
                    <th>Jenis Penghargaan</th>
                    <th>Nama Prestasi / Penghargaan</th>
                    <th>No. SK / Bukti</th>
                    <th class="text-center" style="width: 120px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($penghargaans ?? [] as $pIdx => $item)
                    <tr>
                      <td>{{ $pIdx + 1 }}</td>
                      <td class="text-nowrap">{{ $item->tanggal_penghargaan?->locale('id')->translatedFormat('d M Y') ?: '-' }}</td>
                      <td><span class="badge bg-primary-subtle text-primary">{{ $item->jenisPenghargaan?->nama ?: '-' }}</span></td>
                      <td>
                        <div class="fw-semibold">{{ $item->nama_penghargaan }}</div>
                        @if ($item->keterangan)
                          <small class="text-muted">{{ $item->keterangan }}</small>
                        @endif
                      </td>
                      <td>
                        <div>{{ $item->no_sk ?: '-' }}</div>
                        @if ($item->tanggal_sk)
                          <small class="text-muted">Tgl SK: {{ $item->tanggal_sk->locale('id')->translatedFormat('d M Y') }}</small>
                        @endif
                      </td>
                      <td class="text-center text-nowrap">
                        @if ($item->file_penghargaan)
                          <a href="{{ route('portal.penghargaan.file', $item) }}" target="_blank" class="btn btn-sm btn-outline-info" title="Lihat Bukti / Sertifikat">
                            <i class="bi bi-file-earmark-text"></i>
                          </a>
                        @endif
                        <button type="button"
                                class="btn btn-sm btn-outline-primary btn-edit-penghargaan"
                                title="Ubah Prestasi"
                                data-action="{{ route('portal.penghargaan.update', $item) }}"
                                data-jenis="{{ $item->jenis_penghargaan_id }}"
                                data-nama="{{ $item->nama_penghargaan }}"
                                data-tanggal="{{ $item->tanggal_penghargaan?->format('Y-m-d') }}"
                                data-no-sk="{{ $item->no_sk }}"
                                data-tanggal-sk="{{ $item->tanggal_sk?->format('Y-m-d') }}"
                                data-keterangan="{{ $item->keterangan }}">
                          <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('portal.penghargaan.destroy', $item) }}" method="POST" class="d-inline form-delete-penghargaan" data-nama="{{ $item->nama_penghargaan }}">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Prestasi">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center text-muted py-4">
                        Belum ada data prestasi / penghargaan. Klik <strong>Tambah Prestasi / Penghargaan</strong> untuk mencatat prestasi Anda.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @else
            <div class="table-responsive">
              <table class="table table-striped table-sm align-middle" style="font-size: 12px;">
                <thead class="table-light">
                  <tr><th>No</th><th>Uraian / Keterangan</th><th>Status Validasi</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                  @forelse ($rows as $idx => $row)
                    <tr>
                      <td>{{ $idx + 1 }}</td>
                      <td>
                        {{ $row->nama ?? $row->nama_instansi ?? $row->nama_diklat ?? $row->jenisRiwayat?->nama ?? $row->no_sk ?? 'Data Riwayat #'.$row->id }}
                      </td>
                      <td><span class="badge bg-info-subtle text-info">{{ ucfirst((string) ($row->status ?? 'tercatat')) }}</span></td>
                      <td>{{ $row->created_at?->locale('id')->translatedFormat('d F Y') ?: '-' }}</td>
                    </tr>
                  @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">Belum ada catatan pada bagian <strong>{{ $title }}</strong>.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
      @endif
      @if ($isKompensasi && $pegawai)
        <div class="card border-top border-danger shadow-sm mt-3">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="card-title mb-0"><i class="bi bi-exclamation-octagon text-danger me-1"></i>Riwayat Pelanggaran</h5>
              <small class="text-muted">Catatan kedisiplinan / pelanggaran yang diinput oleh bagian SDM (hanya baca).</small>
            </div>
            <span class="badge {{ ($pelanggarans ?? collect())->isEmpty() ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
              {{ ($pelanggarans ?? collect())->count() }} catatan
            </span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">No</th>
                    <th>Tanggal</th>
                    <th>Jenis Pelanggaran</th>
                    <th>No. SK / Tgl SK</th>
                    <th>Keterangan</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($pelanggarans ?? [] as $plIdx => $pl)
                    <tr>
                      <td>{{ $plIdx + 1 }}</td>
                      <td class="text-nowrap">{{ $pl->tanggal_pelanggaran?->locale('id')->translatedFormat('d M Y') ?: '-' }}</td>
                      <td><span class="badge bg-danger-subtle text-danger">{{ $pl->jenisPelanggaran?->nama ?: '-' }}</span></td>
                      <td>
                        <div>{{ $pl->no_sk ?: '-' }}</div>
                        @if ($pl->tanggal_sk)
                          <small class="text-muted">{{ $pl->tanggal_sk->locale('id')->translatedFormat('d M Y') }}</small>
                        @endif
                      </td>
                      <td>{{ $pl->keterangan ?: '-' }}</td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">
                        <i class="bi bi-check-circle text-success me-1"></i>Tidak ada catatan pelanggaran.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>

        {{-- Modal Tambah / Edit Prestasi & Penghargaan --}}
        <div class="modal fade" id="penghargaanModal" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: min(980px, 95vw);">
            <div class="modal-content" style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;">
              <form id="penghargaanForm" method="POST" action="{{ route('portal.penghargaan.store') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="penghargaanMethod" value="POST">
                <div class="modal-header py-2 px-3 bg-white border-bottom" style="border-top: 3px solid #1e3a8a;">
                  <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem; color: #0f172a;" id="penghargaanModalTitle">Tambah Prestasi / Penghargaan</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body py-3 px-3">
                  <div class="row g-2 mb-2">
                    <div class="col-12 col-md-6 col-lg-6">
                      <label class="form-label small fw-semibold mb-1">Jenis Penghargaan <span class="text-danger">*</span></label>
                      <select name="jenis_penghargaan_id" id="phJenis" class="form-select form-select-sm select2" data-placeholder="Cari &amp; pilih jenis penghargaan..." required>
                        <option value=""></option>
                        @foreach ($jenisPenghargaans ?? [] as $jp)
                          <option value="{{ $jp->id }}">{{ $jp->nama }}</option>
                        @endforeach
                      </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-3">
                      <label class="form-label small fw-semibold mb-1">Tanggal Penghargaan <span class="text-danger">*</span></label>
                      <input type="date" name="tanggal_penghargaan" id="phTanggal" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6 col-md-3 col-lg-3">
                      <label class="form-label small fw-semibold mb-1">Tanggal SK / Sertifikat</label>
                      <input type="date" name="tanggal_sk" id="phTanggalSk" class="form-control form-control-sm">
                    </div>
                  </div>
                  <div class="row g-3">
                    <div class="col-12 col-lg-6">
                      <label class="form-label small fw-semibold mb-1">Nama Prestasi / Penghargaan <span class="text-danger">*</span></label>
                      <textarea name="nama_penghargaan" id="phNama" rows="3" class="form-control form-control-sm" placeholder="Contoh: Pegawai Berprestasi Tingkat Universitas"></textarea>
                    </div>
                    <div class="col-12 col-lg-6 d-flex flex-column gap-2">
                      <div>
                        <label class="form-label small fw-semibold mb-1">No. SK / Nomor Sertifikat</label>
                        <input type="text" name="no_sk" id="phNoSk" class="form-control form-control-sm" placeholder="Opsional">
                      </div>
                      <div>
                        <label class="form-label small fw-semibold mb-1">File Bukti / Piagam (PDF / JPG / PNG, maks 5 MB)</label>
                        <input type="file" name="file_penghargaan" id="phFile" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                        <small class="text-muted" id="phFileHint" style="font-size: 11px;">Opsional. Kosongkan jika tidak mengubah file.</small>
                      </div>
                      <div>
                        <label class="form-label small fw-semibold mb-1">Keterangan</label>
                        <textarea name="keterangan" id="phKeterangan" rows="2" class="form-control form-control-sm" placeholder="Deskripsi singkat prestasi / penyelenggara"></textarea>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="modal-footer py-2 px-3 bg-light border-top">
                  <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                  <button type="submit" class="btn btn-success btn-sm px-3"><i class="bi bi-check-lg me-1"></i>Simpan</button>
                </div>
              </form>
            </div>
          </div>
        </div>
      @endif

      @if (($isKlasifikasi || $isPengembangan) && $pegawai)
        <div class="card border-top border-primary shadow-sm {{ $isKlasifikasi ? '' : 'mt-3' }}">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="card-title mb-0"><i class="bi bi-patch-check text-primary me-1"></i>Sertifikasi Mandiri (BNSP &amp; Sertifikasi Lokal)</h5>
              <small class="text-muted">Unggah sertifikat kompetensi BNSP maupun sertifikasi lokal Anda secara mandiri.</small>
            </div>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">No</th>
                    <th>Kategori</th>
                    <th>Nama Sertifikasi</th>
                    <th>Lembaga &amp; No. Sertifikat</th>
                    <th>Masa Berlaku</th>
                    <th class="text-center" style="width: 110px;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($sertifikasis ?? [] as $sIdx => $sert)
                    <tr>
                      <td>{{ $sIdx + 1 }}</td>
                      <td><span class="badge {{ $sert->kategoriBadgeClass() }}">{{ $sert->kategoriLabel() }}</span></td>
                      <td>
                        <div class="fw-semibold">{{ $sert->nama_sertifikasi }}</div>
                        @if ($sert->keterangan)<small class="text-muted">{{ $sert->keterangan }}</small>@endif
                      </td>
                      <td>
                        <div>{{ $sert->lembaga_penerbit ?: '-' }}</div>
                        @if ($sert->nomor_sertifikat)<small class="text-muted">No: {{ $sert->nomor_sertifikat }}</small>@endif
                      </td>
                      <td class="text-nowrap">
                        {{ $sert->tanggal_terbit?->locale('id')->translatedFormat('d M Y') ?: '-' }}
                        @if ($sert->tanggal_berlaku_sampai)
                          <br><small class="text-muted">s.d. {{ $sert->tanggal_berlaku_sampai->locale('id')->translatedFormat('d M Y') }}</small>
                        @endif
                      </td>
                      <td class="text-center text-nowrap">
                        <a href="{{ route('portal.sertifikasi.file', $sert) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Lihat / Unduh Sertifikat">
                          <i class="bi bi-eye"></i>
                        </a>
                        <form action="{{ route('portal.sertifikasi.destroy', $sert) }}" method="POST" class="d-inline" data-confirm="Hapus sertifikat {{ $sert->nama_sertifikasi }}?" data-confirm-title="Hapus Sertifikat?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center text-muted py-4">
                        Belum ada sertifikat yang diunggah. Klik <strong>Upload Sertifikat</strong> untuk menambahkan sertifikasi BNSP atau Lokal.
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      @endif

      @if ($isHubunganKerja && $pegawai)
        <div class="card border-top border-warning shadow-sm">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h5 class="card-title mb-0"><i class="bi bi-scissors text-warning me-1"></i>Data Potongan &amp; Sumbangan Saya</h5>
              <small class="text-muted">Rincian potongan kegiatan, sumbangan, dan potongan lainnya yang tercatat pada akun Anda.</small>
            </div>
            <span class="small text-muted">{{ ($potongans ?? collect())->count() }} data</span>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">No</th>
                    <th>Kategori</th>
                    <th>Nama Potongan / Sumbangan</th>
                    <th class="text-end">Nominal</th>
                    <th class="text-center">Sifat</th>
                    <th class="text-center">Status</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($potongans ?? [] as $pIdx => $pot)
                    <tr>
                      <td>{{ $pIdx + 1 }}</td>
                      <td><span class="badge {{ $pot->kategoriBadgeClass() }}">{{ $pot->kategoriLabel() }}</span></td>
                      <td>
                        <div class="fw-semibold">{{ $pot->nama_potongan }}</div>
                        @if ($pot->keterangan)<small class="text-muted">{{ $pot->keterangan }}</small>@endif
                      </td>
                      <td class="text-end fw-semibold text-danger">Rp {{ number_format($pot->nominal, 0, ',', '.') }}</td>
                      <td class="text-center">
                        @if ($pot->bersifat_rutin)
                          <span class="badge bg-info-subtle text-info">Rutin Bulanan</span>
                        @else
                          <span class="badge bg-secondary-subtle text-secondary">Sekali ({{ $pot->periode_kode }})</span>
                        @endif
                      </td>
                      <td class="text-center">
                        <span class="badge {{ $pot->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                          {{ $pot->is_active ? 'Aktif' : 'Non-Aktif' }}
                        </span>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="6" class="text-center text-muted py-4">Belum ada catatan potongan kegiatan atau sumbangan pada akun Anda.</td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>

  @if ($isKlasifikasi && $pegawai)
    <div class="modal fade" id="uploadSertifikasiModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('portal.sertifikasi.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header">
              <h5 class="modal-title"><i class="bi bi-patch-check text-primary me-1"></i>Upload Sertifikasi Staff</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                <div class="col-12 col-lg-6 d-flex flex-column gap-2">
                  <div>
                    <label class="form-label small fw-semibold">Jenis Sertifikasi <span class="text-danger">*</span></label>
                    <select name="kategori" class="form-select form-select-sm" required>
                      <option value="" selected disabled>-- Pilih Jenis Sertifikasi --</option>
                      <option value="bnsp">Sertifikasi BNSP</option>
                      <option value="lokal">Sertifikasi Lokal</option>
                    </select>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Nama Sertifikasi <span class="text-danger">*</span></label>
                    <input type="text" name="nama_sertifikasi" class="form-control form-control-sm" maxlength="200" placeholder="Contoh: Junior Web Developer / Sertifikasi Manajemen SDM" required>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Lembaga Penerbit</label>
                    <input type="text" name="lembaga_penerbit" class="form-control form-control-sm" maxlength="150" placeholder="Contoh: BNSP / LSP / UIS">
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Nomor Sertifikat</label>
                    <input type="text" name="nomor_sertifikat" class="form-control form-control-sm" maxlength="100" placeholder="Opsional">
                  </div>
                </div>
                <div class="col-12 col-lg-6 d-flex flex-column gap-2">
                  <div class="row g-2">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Tanggal Terbit</label>
                      <input type="date" name="tanggal_terbit" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Berlaku Sampai</label>
                      <input type="date" name="tanggal_berlaku_sampai" class="form-control form-control-sm">
                    </div>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Upload File Sertifikat <span class="text-danger">*</span></label>
                    <input type="file" name="file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                    <div class="form-text">Format: PDF, JPG, PNG (maks. 10 MB).</div>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" class="form-control form-control-sm" rows="3" maxlength="500"></textarea>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-upload me-1"></i>Simpan Sertifikat</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  @if ($isKeluarga && $pegawai)
    <div class="modal fade" id="keluargaFormModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form id="keluargaForm" action="{{ route('portal.keluarga.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_method" id="keluargaFormMethod" value="POST">
            <div class="modal-header">
              <h5 class="modal-title" id="keluargaModalTitle">{{ $addButtonLabel }}</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
              <div class="row g-2">
                <div class="col-12 col-sm-6">
                  <label for="keluargaHubungan" class="form-label">Hubungan Keluarga <span class="text-danger">*</span></label>
                  <select id="keluargaHubungan" name="hubungan" class="form-select form-select-sm" required>
                    <option value="" disabled @selected($activeHubungan === '')>-- Pilih Hubungan --</option>
                    @foreach ($hubunganLabels as $kodeHub => $labelHub)
                      <option value="{{ $kodeHub }}" @selected($activeHubungan === $kodeHub)>{{ $labelHub }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaStatusHubungan" class="form-label">Status Hubungan</label>
                  <select id="keluargaStatusHubungan" name="status_hubungan" class="form-select form-select-sm">
                    <option value="">-- Pilih Status --</option>
                  </select>
                </div>
                <div class="col-12">
                  <label for="keluargaNama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                  <input type="text" id="keluargaNama" name="nama" class="form-control form-control-sm" maxlength="150" placeholder="Nama lengkap anggota keluarga" required>
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaJk" class="form-label">Jenis Kelamin <span class="text-danger">*</span></label>
                  <select id="keluargaJk" name="jenis_kelamin" class="form-select form-select-sm" required>
                    <option value="" selected disabled>-- Pilih Jenis Kelamin --</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                  </select>
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaPekerjaan" class="form-label">Pekerjaan</label>
                  <input type="text" id="keluargaPekerjaan" name="pekerjaan" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: Ibu Rumah Tangga / Pelajar / Karyawan">
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaTempatLahir" class="form-label">Tempat Lahir</label>
                  <input type="text" id="keluargaTempatLahir" name="tempat_lahir" class="form-control form-control-sm" maxlength="100" placeholder="Contoh: Batam">
                </div>
                <div class="col-12 col-sm-6">
                  <label for="keluargaTanggalLahir" class="form-label">Tanggal Lahir</label>
                  <input type="date" id="keluargaTanggalLahir" name="tanggal_lahir" class="form-control form-control-sm">
                </div>
                <div class="col-12" id="keluargaKartuNikahWrap">
                  <label for="keluargaKartuNikah" class="form-label">No. Kartu Nikah / Buku Nikah</label>
                  <input type="text" id="keluargaKartuNikah" name="kartu_nikah" class="form-control form-control-sm" maxlength="80" placeholder="Opsional — khusus untuk Pasangan">
                </div>
              </div>
              <div class="form-text mt-2">
                Tip: Anda juga dapat mengunggah PDF <strong>Kartu Keluarga (KK)</strong> di menu <a href="{{ route('portal.dokumen') }}">Dokumen Internal</a> agar data Pasangan, Anak, dan Orang Tua terisi otomatis.
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm" id="keluargaSubmitBtn">
                <i class="bi bi-check-lg me-1"></i>Simpan Data
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@if ($isKeluarga && $pegawai)
  @push('scripts')
    <script>
      (function () {
        const modalEl = document.getElementById('keluargaFormModal');
        const formEl = document.getElementById('keluargaForm');
        const methodEl = document.getElementById('keluargaFormMethod');
        const titleEl = document.getElementById('keluargaModalTitle');
        const hubunganEl = document.getElementById('keluargaHubungan');
        const statusHubEl = document.getElementById('keluargaStatusHubungan');
        const namaEl = document.getElementById('keluargaNama');
        const jkEl = document.getElementById('keluargaJk');
        const pekerjaanEl = document.getElementById('keluargaPekerjaan');
        const tempatLahirEl = document.getElementById('keluargaTempatLahir');
        const tanggalLahirEl = document.getElementById('keluargaTanggalLahir');
        const kartuNikahWrap = document.getElementById('keluargaKartuNikahWrap');
        const kartuNikahEl = document.getElementById('keluargaKartuNikah');

        const storeUrl = @json(route('portal.keluarga.store'));
        const defaultHubungan = @json($activeHubungan);
        const defaultTitle = @json($addButtonLabel);

        const statusOptionsByHubungan = {
          pasangan: ['Suami', 'Istri'],
          anak: ['Anak Kandung', 'Anak Angkat', 'Anak Tiri'],
          orang_tua: ['Ayah Kandung', 'Ibu Kandung', 'Ayah Mertua', 'Ibu Mertua'],
        };

        function syncHubunganFields(selectedStatus) {
          const hub = hubunganEl.value;
          const opts = statusOptionsByHubungan[hub] || [];
          statusHubEl.innerHTML = '<option value="">-- Pilih Status --</option>';
          opts.forEach(function (label) {
            const o = document.createElement('option');
            o.value = label;
            o.textContent = label;
            statusHubEl.appendChild(o);
          });
          if (selectedStatus) {
            if (!opts.includes(selectedStatus)) {
              const extra = document.createElement('option');
              extra.value = selectedStatus;
              extra.textContent = selectedStatus;
              statusHubEl.appendChild(extra);
            }
            statusHubEl.value = selectedStatus;
          }

          if (kartuNikahWrap) {
            const showNikah = hub === 'pasangan';
            kartuNikahWrap.classList.toggle('d-none', !showNikah);
            if (!showNikah && kartuNikahEl) {
              kartuNikahEl.value = '';
            }
          }
        }

        hubunganEl?.addEventListener('change', function () {
          syncHubunganFields('');
        });

        document.getElementById('btnOpenTambahKeluarga')?.addEventListener('click', function () {
          formEl.action = storeUrl;
          methodEl.value = 'POST';
          titleEl.textContent = defaultTitle;
          hubunganEl.value = defaultHubungan || '';
          namaEl.value = '';
          jkEl.value = '';
          pekerjaanEl.value = '';
          tempatLahirEl.value = '';
          tanggalLahirEl.value = '';
          kartuNikahEl.value = '';
          syncHubunganFields('');
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });

        document.querySelectorAll('.btn-edit-keluarga').forEach(function (btn) {
          btn.addEventListener('click', function () {
            formEl.action = btn.dataset.action;
            methodEl.value = 'PUT';
            titleEl.textContent = 'Ubah Data Keluarga';
            hubunganEl.value = btn.dataset.hubungan || '';
            namaEl.value = btn.dataset.nama || '';
            jkEl.value = btn.dataset.jenisKelamin || '';
            pekerjaanEl.value = btn.dataset.pekerjaan || '';
            tempatLahirEl.value = btn.dataset.tempatLahir || '';
            tanggalLahirEl.value = btn.dataset.tanggalLahir || '';
            kartuNikahEl.value = btn.dataset.kartuNikah || '';
            syncHubunganFields(btn.dataset.statusHubungan || '');
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
          });
        });

        document.querySelectorAll('.form-delete-keluarga').forEach(function (delForm) {
          delForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const nama = delForm.dataset.nama || 'data keluarga ini';
            if (typeof Swal !== 'undefined') {
              Swal.fire({
                icon: 'warning',
                title: 'Hapus Data Keluarga?',
                text: `Yakin ingin menghapus ${nama}?`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
              }).then(function (res) {
                if (res.isConfirmed) delForm.submit();
              });
            } else if (confirm(`Yakin ingin menghapus ${nama}?`)) {
              delForm.submit();
            }
          });
        });

        syncHubunganFields('');
      })();
    </script>
  @endpush
@endif

@if ($isKompensasi && $pegawai)
  @push('scripts')
    <script src="{{ asset('assets/vendor/tinymce/tinymce.min.js') }}"></script>
    <script>
      (function () {
        const modalEl = document.getElementById('penghargaanModal');
        const formEl = document.getElementById('penghargaanForm');
        const methodEl = document.getElementById('penghargaanMethod');
        const titleEl = document.getElementById('penghargaanModalTitle');
        const jenisEl = document.getElementById('phJenis');
        const namaEl = document.getElementById('phNama');
        const tanggalEl = document.getElementById('phTanggal');
        const noSkEl = document.getElementById('phNoSk');
        const tanggalSkEl = document.getElementById('phTanggalSk');
        const ketEl = document.getElementById('phKeterangan');
        const fileEl = document.getElementById('phFile');
        const storeUrl = @json(route('portal.penghargaan.store'));

        function ensureTinyMce(initialValue) {
          const val = initialValue || '';
          if (typeof window.tinymce === 'undefined') {
            if (namaEl) namaEl.value = val;
            return;
          }
          const existing = window.tinymce.get('phNama');
          if (existing) {
            existing.setContent(val);
            return;
          }
          window.tinymce.init({
            selector: '#phNama',
            license_key: 'gpl',
            height: 185,
            menubar: false,
            statusbar: false,
            promotion: false,
            branding: false,
            plugins: 'lists',
            toolbar: 'undo redo | bold italic underline | bullist numlist | removeformat',
            setup: function (editor) {
              editor.on('init', function () {
                editor.setContent(val);
              });
            }
          });
        }

        function setJenisValue(val) {
          jenisEl.value = val || '';
          if (typeof window.$ !== 'undefined' && window.$.fn && window.$.fn.select2) {
            if (!window.$(jenisEl).hasClass('select2-hidden-accessible') && typeof window.initSelect2 === 'function') {
              window.initSelect2(modalEl);
            }
            window.$(jenisEl).val(val || '').trigger('change');
          }
        }

        formEl?.addEventListener('submit', function (e) {
          if (typeof window.tinymce !== 'undefined') {
            const ed = window.tinymce.get('phNama');
            if (ed) {
              const plain = (ed.getContent({ format: 'text' }) || '').replace(/\s+/g, ' ').trim();
              if (!plain) {
                e.preventDefault();
                alert('Nama prestasi / penghargaan wajib diisi.');
                ed.focus();
                return;
              }
              namaEl.value = plain;
            }
          }
        });

        document.getElementById('btnOpenTambahPenghargaan')?.addEventListener('click', function () {
          formEl.action = storeUrl;
          methodEl.value = 'POST';
          titleEl.textContent = 'Tambah Prestasi / Penghargaan';
          setJenisValue('');
          namaEl.value = '';
          tanggalEl.value = '';
          noSkEl.value = '';
          tanggalSkEl.value = '';
          ketEl.value = '';
          if (fileEl) fileEl.value = '';
          bootstrap.Modal.getOrCreateInstance(modalEl).show();
          setTimeout(function () { ensureTinyMce(''); }, 120);
        });

        document.querySelectorAll('.btn-edit-penghargaan').forEach(function (btn) {
          btn.addEventListener('click', function () {
            formEl.action = btn.dataset.action;
            methodEl.value = 'PUT';
            titleEl.textContent = 'Ubah Prestasi / Penghargaan';
            setJenisValue(btn.dataset.jenis || '');
            namaEl.value = btn.dataset.nama || '';
            tanggalEl.value = btn.dataset.tanggal || '';
            noSkEl.value = btn.dataset.noSk || '';
            tanggalSkEl.value = btn.dataset.tanggalSk || '';
            ketEl.value = btn.dataset.keterangan || '';
            if (fileEl) fileEl.value = '';
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
            setTimeout(function () { ensureTinyMce(btn.dataset.nama || ''); }, 120);
          });
        });

        document.querySelectorAll('.form-delete-penghargaan').forEach(function (delForm) {
          delForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const nama = delForm.dataset.nama || 'prestasi ini';
            if (typeof Swal !== 'undefined') {
              Swal.fire({
                icon: 'warning',
                title: 'Hapus Prestasi / Penghargaan?',
                text: `Yakin ingin menghapus "${nama}"?`,
                showCancelButton: true,
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
              }).then(function (res) {
                if (res.isConfirmed) delForm.submit();
              });
            } else if (confirm(`Yakin ingin menghapus "${nama}"?`)) {
              delForm.submit();
            }
          });
        });
      })();
    </script>
  @endpush
@endif
