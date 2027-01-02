@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header mb-4">
        <div>
          <h1 class="page-title" style="color: #166534;">Backup Database &amp; Storage</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Home</a>
            <span class="breadcrumb-item">Pengaturan Sistem</span>
            <span class="breadcrumb-item active">Backup Database &amp; Storage</span>
          </nav>
        </div>
      </div>

      @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Gagal memproses berkas:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      @php
        $totalOverdueSla = ($overdueCutiCount ?? 0) + ($overdueIzinCount ?? 0) + ($overduePinjamanCount ?? 0);
      @endphp
      <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
          <div class="card border shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-start mb-1">
                <span class="text-muted small fw-semibold">Akun Password Default</span>
                <i class="bi bi-key {{ ($defaultPasswordUsersCount ?? 0) > 0 ? 'text-warning' : 'text-success' }}"></i>
              </div>
              <div class="fs-4 fw-bold {{ ($defaultPasswordUsersCount ?? 0) > 0 ? 'text-warning-emphasis' : 'text-success' }}">
                {{ $defaultPasswordUsersCount ?? 0 }}
              </div>
              <div class="small text-muted">Wajib ganti saat login berikutnya</div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6">
          <div class="card border shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-start mb-1">
                <span class="text-muted small fw-semibold">Status Storage Symlink</span>
                <i class="bi bi-hdd-network {{ ($storageSymlinkOk ?? false) ? 'text-success' : 'text-danger' }}"></i>
              </div>
              <div class="fs-5 fw-bold {{ ($storageSymlinkOk ?? false) ? 'text-success' : 'text-danger' }}">
                {{ ($storageSymlinkOk ?? false) ? 'Terhubung (OK)' : 'Belum Terhubung' }}
              </div>
              <div class="small text-muted">{{ $storageFileCount }} berkas ({{ $storageSizeFormatted }})</div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6">
          <div class="card border shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-start mb-1">
                <span class="text-muted small fw-semibold">Antrean SLA &gt; 3 Hari</span>
                <i class="bi bi-hourglass-split {{ $totalOverdueSla > 0 ? 'text-danger' : 'text-success' }}"></i>
              </div>
              <div class="fs-4 fw-bold {{ $totalOverdueSla > 0 ? 'text-danger' : 'text-success' }}">
                {{ $totalOverdueSla }}
              </div>
              <div class="small text-muted">
                Cuti: {{ $overdueCutiCount ?? 0 }} &middot; Izin: {{ $overdueIzinCount ?? 0 }} &middot; Pinjaman: {{ $overduePinjamanCount ?? 0 }}
              </div>
            </div>
          </div>
        </div>
        <div class="col-xl-3 col-sm-6">
          <div class="card border shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-start mb-1">
                <span class="text-muted small fw-semibold">Alert Keamanan (24 Jam)</span>
                <i class="bi bi-shield-exclamation {{ ($securityAlerts24h ?? 0) > 0 ? 'text-danger' : 'text-success' }}"></i>
              </div>
              <div class="fs-4 fw-bold {{ ($securityAlerts24h ?? 0) > 0 ? 'text-danger' : 'text-success' }}">
                {{ $securityAlerts24h ?? 0 }}
              </div>
              <div class="small">
                <a href="{{ route('activity.index', ['scope' => 'all', 'category' => 'security']) }}" class="text-decoration-none">Lihat Audit Keamanan &rarr;</a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4">
        <!-- Card 1: Ekspor & Impor Database -->
        <div class="col-xl-6">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 14px;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-start gap-3 mb-4">
                <div
                  class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                  style="width: 48px; height: 48px; background: #2d6a36; color: #ffffff; font-size: 20px;"
                >
                  <i class="bi bi-database"></i>
                </div>
                <div>
                  <h5 class="fw-bold mb-1">Ekspor &amp; Impor Database</h5>
                  <p class="text-muted mb-0 small">Unduh atau pulihkan struktur tabel dan data database aplikasi sebagai berkas SQL.</p>
                </div>
              </div>

              <div class="mb-4 small">
                <div class="row py-2 align-items-center">
                  <div class="col-4 text-muted">Koneksi</div>
                  <div class="col-8">
                    <span class="badge bg-light text-dark border fw-semibold">{{ strtoupper($driver) }}</span>
                  </div>
                </div>
                <div class="row py-2 align-items-center">
                  <div class="col-4 text-muted">Database</div>
                  <div class="col-8"><code>{{ basename($databaseName) }}</code></div>
                </div>
                <div class="row py-2 align-items-center">
                  <div class="col-4 text-muted">Isi backup</div>
                  <div class="col-8">Struktur dan data semua tabel {{ strtoupper($driver) }} ({{ $tableCount }} tabel)</div>
                </div>
              </div>

              <div class="rounded-3 p-3 mb-4 small" style="background: #e0f2fe; color: #0369a1;">
                <i class="bi bi-shield-check me-1"></i>
                Hanya administrator yang dapat mengunduh dan memulihkan database. Simpan berkas SQL di lokasi aman karena berisi seluruh data aplikasi.
              </div>

              <div class="mt-auto d-flex flex-wrap gap-2">
                <a
                  href="{{ route('pengaturan.backup.database.export') }}"
                  class="btn btn-sm px-3 py-2 text-white"
                  style="background: #2d6a36; border-color: #2d6a36;"
                >
                  <i class="bi bi-download me-1"></i> Unduh Backup SQL
                </a>
                <button
                  type="button"
                  class="btn btn-sm px-3 py-2"
                  style="color: #2d6a36; border: 1px solid #2d6a36; background: #ffffff;"
                  data-bs-toggle="modal"
                  data-bs-target="#modalImportDatabase"
                >
                  <i class="bi bi-upload me-1"></i> Import / Pulihkan Database
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Card 2: Backup & Impor Storage Public -->
        <div class="col-xl-6">
          <div class="card h-100 border-0 shadow-sm" style="border-radius: 14px;">
            <div class="card-body p-4 d-flex flex-column">
              <div class="d-flex align-items-start gap-3 mb-4">
                <div
                  class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0"
                  style="width: 48px; height: 48px; background: #eef6ef; color: #2d6a36; font-size: 20px;"
                >
                  <i class="bi bi-folder-symlink"></i>
                </div>
                <div>
                  <h5 class="fw-bold mb-1">Backup &amp; Impor Storage Public</h5>
                  <p class="text-muted mb-0 small">Arsipkan atau pulihkan semua file pada folder <code>storage/app/public</code> ke dalam berkas ZIP.</p>
                </div>
              </div>

              <div class="mb-4 small">
                <div class="row py-2 align-items-center">
                  <div class="col-4 text-muted">Direktori</div>
                  <div class="col-8"><code>storage/app/public</code></div>
                </div>
                <div class="row py-2 align-items-center">
                  <div class="col-4 text-muted">Total Berkas</div>
                  <div class="col-8">{{ $storageFileCount }} berkas ({{ $storageSizeFormatted }})</div>
                </div>
                <div class="row py-2 align-items-center">
                  <div class="col-4 text-muted">Format Arsip</div>
                  <div class="col-8">ZIP Archive (<code>.zip</code>)</div>
                </div>
              </div>

              <div class="rounded-3 p-3 mb-4 small" style="background: #fef3c7; color: #92400e;">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                Backup storage memuat seluruh berkas lampiran, gambar, foto profil, berita, dan dokumen publik aplikasi.
              </div>

              <div class="mt-auto d-flex flex-wrap gap-2">
                <a
                  href="{{ route('pengaturan.backup.storage.export') }}"
                  class="btn btn-sm px-3 py-2 text-white"
                  style="background: #2d6a36; border-color: #2d6a36;"
                >
                  <i class="bi bi-download me-1"></i> Unduh Backup Storage ZIP
                </a>
                <button
                  type="button"
                  class="btn btn-sm px-3 py-2"
                  style="color: #2d6a36; border: 1px solid #2d6a36; background: #ffffff;"
                  data-bs-toggle="modal"
                  data-bs-target="#modalImportStorage"
                >
                  <i class="bi bi-upload me-1"></i> Import / Pulihkan Storage
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- Baris Bawah: Otomasi Auto-Backup Cron & Monitoring Usia Pensiun SDM --}}
      <div class="row g-4 mt-1">
        <div class="col-xl-7">
          <div class="card border shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
              <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-success me-1"></i> Otomasi Backup Terjadwal (Cron Job cPanel)</h6>
                <div class="small text-muted">Menyimpan backup SQL terkompresi (.sql.gz) dengan retensi otomatis agar disk server aman.</div>
              </div>
              <span class="badge bg-success-subtle text-success">{{ ($autoBackups ?? collect())->count() }} arsip</span>
            </div>
            <div class="card-body p-3">
              <div class="small text-muted mb-1 fw-semibold">Perintah Cron Job (contoh harian jam 02:00 WIB, simpan 7 hari terakhir):</div>
              <pre class="bg-light border rounded p-2 small mb-3" style="white-space: pre-wrap; word-break: break-all;">0 2 * * * /usr/local/bin/php {{ base_path('artisan') }} siuisku:backup-auto --keep=7 &gt;/dev/null 2&gt;&amp;1</pre>
              @if (($autoBackups ?? collect())->isNotEmpty())
                <div class="table-responsive">
                  <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead class="table-light">
                      <tr>
                        <th>Nama Berkas</th>
                        <th>Ukuran</th>
                        <th>Waktu</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach ($autoBackups as $b)
                        <tr>
                          <td><code>{{ $b['name'] }}</code></td>
                          <td>{{ $b['size'] }}</td>
                          <td class="text-muted">{{ $b['modified'] }}</td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              @else
                <div class="small text-muted">Belum ada arsip backup otomatis. Jalankan <code>php artisan siuisku:backup-auto</code> atau pasang pada Cron Job cPanel.</div>
              @endif
            </div>
          </div>
        </div>

        <div class="col-xl-5">
          <div class="card border shadow-sm h-100" style="border-radius: 12px;">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
              <div>
                <h6 class="fw-bold mb-0"><i class="bi bi-person-exclamation text-warning me-1"></i> Monitoring Usia Pensiun (&ge; 57 Thn)</h6>
                <div class="small text-muted">Peringatan dini SDM untuk persiapan SK Pensiun / regenerasi unit.</div>
              </div>
              <span class="badge bg-warning-subtle text-warning-emphasis">{{ ($nearRetirementPegawais ?? collect())->count() }} pegawai</span>
            </div>
            <div class="card-body p-3">
              @if (($nearRetirementPegawais ?? collect())->isNotEmpty())
                <div class="list-group list-group-flush small">
                  @foreach ($nearRetirementPegawais as $p)
                    @php $usia = $p->tanggal_lahir ? (int) \Carbon\Carbon::parse($p->tanggal_lahir)->age : 0; @endphp
                    <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                      <div>
                        <div class="fw-semibold">{{ $p->nama }}</div>
                        <div class="text-muted">{{ $p->unitKerja?->nama ?: 'Unit belum diatur' }} &middot; NUP: {{ $p->nip ?: '-' }}</div>
                      </div>
                      <span class="badge {{ $usia >= 60 ? 'text-bg-danger' : 'text-bg-warning' }}">{{ $usia }} thn</span>
                    </div>
                  @endforeach
                </div>
              @else
                <div class="small text-muted">Tidak ada pegawai aktif berusia &ge; 57 tahun yang tercatat saat ini.</div>
              @endif
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Modal Import Database -->
  <div class="modal fade" id="modalImportDatabase" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('pengaturan.backup.database.import') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Import / Pulihkan Database</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-warning small">
              <i class="bi bi-exclamation-triangle me-1"></i>
              <strong>Perhatian:</strong> Proses impor akan menimpa struktur dan data tabel yang ada di database saat ini. Pastikan Anda sudah mengunduh backup terlebih dahulu.
            </div>
            <div class="mb-0">
              <label for="sql_file" class="form-label">Pilih Berkas SQL (<code>.sql</code>)</label>
              <input type="file" class="form-control" id="sql_file" name="sql_file" accept=".sql,.txt" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success">Pulihkan Database</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Import Storage -->
  <div class="modal fade" id="modalImportStorage" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form action="{{ route('pengaturan.backup.storage.import') }}" method="POST" enctype="multipart/form-data">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title">Import / Pulihkan Storage Public</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="alert alert-warning small">
              <i class="bi bi-exclamation-triangle me-1"></i>
              Berkas di dalam arsip ZIP akan diekstrak ke <code>storage/app/public</code> dan menimpa berkas dengan nama yang sama.
            </div>
            <div class="mb-0">
              <label for="storage_file" class="form-label">Pilih Berkas Arsip (<code>.zip</code>)</label>
              <input type="file" class="form-control" id="storage_file" name="storage_file" accept=".zip" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-success">Pulihkan Storage</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection
