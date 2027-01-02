@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header portal-cuti-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="portal-cuti-header-text">
          <h1 class="page-title mb-1">Pengajuan {{ ucfirst($tipe) }} Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item active">Pengajuan {{ ucfirst($tipe) }}</span>
          </nav>
        </div>
        @if ($pegawai)
          @php($cutiExhausted = $tipe === 'cuti' && ! empty($cutiSummary['is_exhausted']))
          <div class="portal-cuti-header-cta">
            <button type="button" class="btn btn-success btn-sm portal-cta-btn" @if ($cutiExhausted) disabled title="Kuota cuti tahun {{ $cutiSummary['tahun'] }} sudah habis (12/12 hari)" @else data-bs-toggle="modal" data-bs-target="#addPengajuanModal" @endif>
              <i class="fa-solid fa-plus me-1"></i>Ajukan {{ ucfirst($tipe) }}
            </button>
          </div>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      @if ($tipe === 'cuti' && ! empty($cutiSummary))
        {{-- Editorial Compact Quota Strip (1 baris rapi di mobile & desktop, anti-AI) --}}
        <div class="portal-quota-strip mb-3">
          <div class="portal-quota-item">
            <div class="portal-quota-label">Kuota {{ $cutiSummary['tahun'] }}</div>
            <div class="portal-quota-value text-primary">{{ $cutiSummary['maksimal'] }} <span>Hari</span></div>
            <div class="portal-quota-sub">Batas maks / tahun</div>
          </div>
          <div class="portal-quota-item">
            <div class="portal-quota-label">Terpakai</div>
            <div class="portal-quota-value text-warning">{{ $cutiSummary['terpakai'] }} <span>Hari</span></div>
            <div class="portal-quota-sub">{{ $cutiSummary['jumlah_pengajuan'] }} pengajuan</div>
          </div>
          <div class="portal-quota-item">
            <div class="portal-quota-label">Sisa Kuota</div>
            <div class="portal-quota-value {{ $cutiSummary['is_exhausted'] ? 'text-danger' : 'text-success' }}">{{ $cutiSummary['sisa'] }} <span>Hari</span></div>
            <div class="portal-quota-sub">{{ $cutiSummary['is_exhausted'] ? 'Kuota habis' : 'Tersedia' }}</div>
          </div>
        </div>

        @if ($cutiSummary['is_exhausted'])
          <div class="alert alert-warning border-0 shadow-sm small mb-3">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            Akumulasi cuti Anda pada tahun <strong>{{ $cutiSummary['tahun'] }}</strong> sudah mencapai batas maksimal <strong>{{ $cutiSummary['maksimal'] }} hari</strong>. Anda tidak dapat mengajukan cuti lagi dan harus menunggu tahun <strong>{{ $cutiSummary['tahun'] + 1 }}</strong>.
          </div>
        @endif
      @endif

      @php($workflowService = app(\App\Services\ApprovalWorkflowService::class))

      {{-- Tampilan Desktop: Tabel Rapi --}}
      <div class="card border-top border-success d-none d-md-block">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-sm align-middle mb-0" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Jenis {{ ucfirst($tipe) }}</th>
                  <th>Tanggal</th>
                  @if ($tipe === 'cuti')<th class="text-center">Durasi</th>@endif
                  <th>Alasan / Keperluan</th>
                  <th>Status</th>
                  <th class="text-center" style="width: 120px;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  @php(
                      $itemMilestones = $workflowService->buildMilestoneTimeline(
                          $item,
                          $tipe === 'cuti' ? \App\Services\ApprovalWorkflowService::KODE_CUTI : \App\Services\ApprovalWorkflowService::KODE_IZIN,
                          $pegawai?->nama,
                      )
                  )
                  <tr>
                    <td class="fw-semibold">{{ $tipe === 'cuti' ? ($item->jenisCuti?->nama ?: '-') : ($item->jenisIzin?->nama ?: '-') }}</td>
                    <td class="text-nowrap">{{ $item->tanggal_mulai?->format('d/m/Y') }} – {{ $item->tanggal_selesai?->format('d/m/Y') }}</td>
                    @if ($tipe === 'cuti')<td class="text-center"><span class="badge bg-light text-dark border">{{ (int) ($item->lama_cuti ?? 0) }} hari</span></td>@endif
                    <td>{{ $tipe === 'cuti' ? ($item->keperluan ?: '-') : ($item->keterangan ?: '-') }}</td>
                    <td><span class="badge {{ $item->statusBadgeClass() }}">{{ $item->statusLabel() }}</span></td>
                    <td class="text-center text-nowrap">
                      <div class="d-inline-flex align-items-center gap-1">
                        <a href="{{ $tipe === 'cuti' ? route('surat.cuti.show', $item) : route('surat.izin.show', $item) }}"
                           target="_blank"
                           class="btn btn-outline-success btn-sm btn-action-icon"
                           title="Lihat / Cetak Surat Resmi A4">
                          <i class="bi bi-printer"></i>
                        </a>
                        <button type="button"
                                class="btn btn-outline-primary btn-sm btn-portal-milestone"
                                data-jenis="{{ $tipe === 'cuti' ? ($item->jenisCuti?->nama ?: '-') : ($item->jenisIzin?->nama ?: '-') }}"
                                data-tanggal="{{ $item->tanggal_mulai?->locale('id')->translatedFormat('d F Y') }} s.d. {{ $item->tanggal_selesai?->locale('id')->translatedFormat('d F Y') }}"
                                data-durasi="{{ $tipe === 'cuti' ? ((int) ($item->lama_cuti ?? 0).' Hari Kerja') : ((int) ($item->lama_izin ?? 0).' Hari Kalender') }}"
                                data-alasan="{{ $tipe === 'cuti' ? ($item->keperluan ?: '-') : ($item->keterangan ?: '-') }}"
                                data-status="{{ $item->statusLabel() }}"
                                data-milestones='@json($itemMilestones)'>
                          <i class="bi bi-eye me-1"></i>Detail
                        </button>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="{{ $tipe === 'cuti' ? 6 : 5 }}" class="text-center text-muted py-4">Belum ada pengajuan {{ $tipe }}.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>

      {{-- Tampilan Mobile: Card List Profesional (Tanpa Horizontal Scroll Terpotong) --}}
      <div class="d-md-none portal-mobile-list">
        @forelse ($items as $item)
          @php(
              $itemMilestones = $workflowService->buildMilestoneTimeline(
                  $item,
                  $tipe === 'cuti' ? \App\Services\ApprovalWorkflowService::KODE_CUTI : \App\Services\ApprovalWorkflowService::KODE_IZIN,
                  $pegawai?->nama,
              )
          )
          @php($durasiMob = $tipe === 'cuti' ? ((int) ($item->lama_cuti ?? 0).' Hari Kerja') : ((int) ($item->lama_izin ?? 0).' Hari'))
          @php($alasanMob = $tipe === 'cuti' ? ($item->keperluan ?: '-') : ($item->keterangan ?: '-'))
          <div class="portal-mobile-card">
            <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
              <div>
                <div class="fw-bold text-dark" style="font-size: 13.5px;">{{ $tipe === 'cuti' ? ($item->jenisCuti?->nama ?: '-') : ($item->jenisIzin?->nama ?: '-') }}</div>
                <div class="text-muted" style="font-size: 11.5px;">
                  <i class="bi bi-calendar3 me-1"></i>{{ $item->tanggal_mulai?->format('d/m/Y') }} – {{ $item->tanggal_selesai?->format('d/m/Y') }}
                  <span class="ms-1 fw-semibold text-dark">({{ $durasiMob }})</span>
                </div>
              </div>
              <span class="badge {{ $item->statusBadgeClass() }} flex-shrink-0" style="font-size: 10.5px;">{{ $item->statusLabel() }}</span>
            </div>
            <div class="portal-mobile-reason mb-2">{{ $alasanMob }}</div>
            <div class="d-flex gap-2 pt-2 border-top">
              <a href="{{ $tipe === 'cuti' ? route('surat.cuti.show', $item) : route('surat.izin.show', $item) }}"
                 target="_blank"
                 class="btn btn-outline-success btn-sm flex-fill">
                <i class="bi bi-printer me-1"></i>Cetak Surat
              </a>
              <button type="button"
                      class="btn btn-outline-primary btn-sm flex-fill btn-portal-milestone"
                      data-jenis="{{ $tipe === 'cuti' ? ($item->jenisCuti?->nama ?: '-') : ($item->jenisIzin?->nama ?: '-') }}"
                      data-tanggal="{{ $item->tanggal_mulai?->locale('id')->translatedFormat('d F Y') }} s.d. {{ $item->tanggal_selesai?->locale('id')->translatedFormat('d F Y') }}"
                      data-durasi="{{ $tipe === 'cuti' ? ((int) ($item->lama_cuti ?? 0).' Hari Kerja') : ((int) ($item->lama_izin ?? 0).' Hari Kalender') }}"
                      data-alasan="{{ $alasanMob }}"
                      data-status="{{ $item->statusLabel() }}"
                      data-milestones='@json($itemMilestones)'>
                <i class="bi bi-eye me-1"></i>Detail &amp; Alur
              </button>
            </div>
          </div>
        @empty
          <div class="portal-mobile-card text-center py-4 text-muted">
            <i class="bi bi-inbox fs-3 d-block mb-1 opacity-50"></i>
            <div class="small">Belum ada pengajuan {{ $tipe }}.</div>
          </div>
        @endforelse
      </div>
    </div>
  </main>

  @if ($pegawai)
    <div class="modal fade" id="addPengajuanModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-xl modal-fullscreen-sm-down" id="addPengajuanModalDialog">
        <div class="modal-content">
          <form id="portalDigitalPengajuanForm" action="{{ $tipe === 'cuti' ? route('portal.cuti.store') : route('portal.izin.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header py-3">
              <div>
                <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #14532d;">Formulir Digital Resmi</div>
                <h5 class="modal-title mb-0 fw-bold">Ajukan {{ ucfirst($tipe) }} — {{ $pegawai->nama }}</h5>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="row g-3">
                {{-- Sisi Kiri: Data Otomatis, Tanggal, Pengganti & Lampiran --}}
                <div class="col-12 col-lg-6">
                  <div class="border rounded-3 p-3 bg-light mb-3 small">
                    <div class="fw-bold text-uppercase text-muted mb-2" style="font-size: 10.5px; letter-spacing: 0.04em;">Data Pemohon (Terisi Otomatis)</div>
                    <div class="row g-1">
                      <div class="col-4 text-muted">Nama</div>
                      <div class="col-8 fw-semibold">{{ $pegawai->nama }}</div>
                      <div class="col-4 text-muted">Jabatan</div>
                      <div class="col-8 fw-semibold">{{ $pemohonJabatan ?? 'Staff' }}</div>
                      <div class="col-4 text-muted">Alamat</div>
                      <div class="col-8">
                        @if (! empty($pemohonAlamat))
                          {{ $pemohonAlamat }}
                        @else
                          <span class="text-muted fst-italic">Belum diisi</span>
                          <a href="{{ route('portal.biodata') }}" class="ms-1 small text-decoration-none">(Lengkapi di Biodata)</a>
                        @endif
                      </div>
                    </div>
                  </div>

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">Jenis {{ ucfirst($tipe) }} <span class="text-danger">*</span></label>
                    <select id="portalJenisPengajuanSelect" name="{{ $tipe === 'cuti' ? 'jenis_cuti_id' : 'jenis_izin_id' }}" class="form-select form-select-sm" required>
                      <option value="" selected disabled>-- Pilih Jenis {{ ucfirst($tipe) }} --</option>
                      @foreach ($jenisOptions as $opt)
                        <option value="{{ $opt->id }}" @if ($tipe === 'izin') data-maks-hari="{{ $opt->maksimal_hari ?? '' }}" @endif>
                          {{ $opt->nama }}@if ($tipe === 'izin' && $opt->maksimal_hari) (Maks. {{ $opt->maksimal_hari }} hari)@endif
                        </option>
                      @endforeach
                    </select>
                  </div>

                  <div class="row g-2 mb-2">
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Mulai Tanggal <span class="text-danger">*</span></label>
                      <input type="date" id="cutiTanggalMulai" name="tanggal_mulai" class="form-control form-control-sm" value="{{ old('tanggal_mulai') }}" required>
                    </div>
                    <div class="col-6">
                      <label class="form-label small fw-semibold">Sampai Tanggal <span class="text-danger">*</span></label>
                      <input type="date" id="cutiTanggalSelesai" name="tanggal_selesai" class="form-control form-control-sm" value="{{ old('tanggal_selesai') }}" required>
                    </div>
                  </div>

                  @if ($tipe === 'cuti' && ! empty($cutiSummary))
                    <div id="cutiLiveQuotaBox" class="p-2 px-3 rounded-3 border bg-light mb-2 d-none" style="font-size: 12px;">
                      <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Selama (Otomatis Hari Kerja):</span>
                        <strong class="text-primary" id="cutiLiveDurasi">0 hari</strong>
                      </div>
                      <div class="d-flex justify-content-between align-items-center mt-1">
                        <span class="text-muted">Sisa Cuti Setelah Pengajuan:</span>
                        <strong id="cutiLiveSisa">{{ $cutiSummary['sisa'] }} hari</strong>
                      </div>
                      <div id="cutiLiveWarning" class="text-danger fw-semibold mt-1 d-none" style="font-size: 11.5px;"></div>
                    </div>
                  @elseif ($tipe === 'izin')
                    <div id="izinLiveQuotaBox" class="p-2 px-3 rounded-3 border bg-light mb-2 d-none" style="font-size: 12px;">
                      <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted">Selama (Otomatis):</span>
                        <strong class="text-primary" id="izinLiveDurasi">0 hari</strong>
                      </div>
                      <div class="d-flex justify-content-between align-items-center mt-1">
                        <span class="text-muted">Batas Maksimal Jenis Izin:</span>
                        <strong id="izinLiveBatas">Tanpa batas</strong>
                      </div>
                      <div id="izinLiveWarning" class="text-danger fw-semibold mt-1 d-none" style="font-size: 11.5px;"></div>
                    </div>
                  @endif

                  <div class="mb-2">
                    <label class="form-label small fw-semibold">No. HP Selama {{ ucfirst($tipe) }} <span class="text-danger">*</span></label>
                    <input type="text" name="no_hp_selama" class="form-control form-control-sm" value="{{ old('no_hp_selama', $pemohonNoHp ?? '') }}" placeholder="Contoh: 082283736481" required>
                    @if (empty($pemohonNoHp))
                      <div class="form-text" style="font-size: 11px;">Nomor HP ini akan otomatis tersimpan ke Biodata Anda.</div>
                    @endif
                  </div>

                  <div class="border rounded-3 p-3 bg-white mb-2">
                    <div class="fw-bold text-uppercase text-muted mb-2" style="font-size: 10.5px; letter-spacing: 0.04em;">Selama {{ ucfirst($tipe) }} Tugas Diserahkan Kepada</div>
                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Nama Staff Pengganti</label>
                      <select id="portalPenggantiSelect" name="pengganti_pegawai_id" class="form-select form-select-sm select2" data-placeholder="-- Cari &amp; pilih staff pengganti --">
                        <option value="">-- Pilih Staff Pengganti --</option>
                        @foreach (($penggantiOptions ?? collect()) as $opt)
                          <option value="{{ $opt['id'] }}" data-jabatan="{{ $opt['jabatan'] }}" @selected((string) old('pengganti_pegawai_id') === (string) $opt['id'])>
                            {{ $opt['nama'] }} ({{ $opt['nip'] }})
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="mb-0">
                      <label class="form-label small fw-semibold">Jabatan Pengganti <small class="text-muted fw-normal">(terisi otomatis)</small></label>
                      <input type="text" id="portalPenggantiJabatan" name="pengganti_jabatan" class="form-control form-control-sm bg-light" value="{{ old('pengganti_jabatan') }}" placeholder="Otomatis terisi saat staff dipilih" readonly>
                    </div>
                  </div>

                  <div class="border rounded-3 p-3 bg-white mb-2">
                    <div class="fw-bold text-uppercase text-muted mb-2" style="font-size: 10.5px; letter-spacing: 0.04em;">Atasan / Pejabat Menyetujui (Kotak Tengah Surat)</div>
                    <div class="mb-2">
                      <label class="form-label small fw-semibold">Pejabat Penandatangan <small class="text-muted fw-normal">(otomatis dari OTK, bisa diubah)</small></label>
                      <select id="portalAtasanSelect" name="atasan_user_id" class="form-select form-select-sm select2" data-placeholder="-- Pilih pejabat atasan --">
                        <option value="">-- Otomatis sesuai OTK --</option>
                        @foreach (($pejabatOptions ?? collect()) as $pj)
                          <option value="{{ $pj['id'] }}" data-jabatan="{{ $pj['jabatan'] }}" @selected((string) old('atasan_user_id', $defaultAtasanUserId ?? '') === (string) $pj['id'])>
                            {{ $pj['nama'] }} — {{ $pj['jabatan'] }}
                          </option>
                        @endforeach
                      </select>
                    </div>
                    <div class="mb-0">
                      <label class="form-label small fw-semibold">Judul Jabatan di Kotak Surat <small class="text-muted fw-normal">(bisa custom, mis. Plt. Kepala ...)</small></label>
                      <input type="text" id="portalAtasanJabatan" name="atasan_jabatan_label" class="form-control form-control-sm" value="{{ old('atasan_jabatan_label', $defaultAtasanJabatan ?? '') }}" placeholder="Contoh: Kepala LPTI / Wakil Rektor II / Dekan FST">
                    </div>
                  </div>

                  <div class="mb-0 d-none">
                    <label class="form-label small fw-semibold">Dokumen Pendukung (PDF) <small class="text-muted fw-normal">(opsional, maks. 10 MB)</small></label>
                    <input type="file" id="dokumenPdfInput" name="dokumen" accept=".pdf,application/pdf" class="form-control form-control-sm">
                    <div id="dokumenPdfError" class="text-danger small mt-1 d-none"></div>
                  </div>
                  <div id="dokumenPdfPreviewWrap" class="border rounded bg-light p-2 mt-2 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                      <div class="small text-truncate">
                        <i class="bi bi-file-earmark-pdf-fill text-danger me-1"></i>
                        <strong id="dokumenPdfFileName"></strong>
                        <span id="dokumenPdfFileSize" class="text-muted ms-1"></span>
                      </div>
                      <div class="d-inline-flex gap-1 flex-shrink-0">
                        <a id="dokumenPdfOpenTab" href="#" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11px;">
                          <i class="bi bi-box-arrow-up-right me-1"></i>Tab Baru
                        </a>
                        <button type="button" id="dokumenPdfClearBtn" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 11px;">
                          <i class="bi bi-x-lg me-1"></i>Hapus
                        </button>
                      </div>
                    </div>
                    <iframe id="dokumenPdfPreviewFrame" title="Preview Dokumen PDF" class="w-100 border rounded bg-white" style="height: 220px;"></iframe>
                  </div>
                </div>

                {{-- Sisi Kanan: Keperluan (TinyMCE), Alamat Tujuan (TinyMCE), TTD Digital Canvas --}}
                <div class="col-12 col-lg-6">
                  <div class="mb-3">
                    <label class="form-label small fw-semibold">Keperluan {{ ucfirst($tipe) }} <span class="text-danger">*</span></label>
                    <textarea id="portalKeperluanTiny" name="alasan" class="form-control form-control-sm js-portal-cuti-tiny" rows="3" placeholder="Tuliskan keperluan {{ $tipe }}...">{{ old('alasan') }}</textarea>
                  </div>

                  <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Tujuan Selama {{ ucfirst($tipe) }} <span class="text-danger">*</span></label>
                    <textarea id="portalAlamatTujuanTiny" name="alamat_tujuan" class="form-control form-control-sm js-portal-cuti-tiny" rows="3" placeholder="Tuliskan alamat tujuan lengkap...">{{ old('alamat_tujuan') }}</textarea>
                  </div>

                  <x-signature-pad
                    id="portalPemohonSig"
                    name="ttd_pemohon"
                    label="Tanda Tangan Digital Pemohon"
                    :required="true"
                    :saved-signature="$savedSignature ?? null"
                    :height="135"
                  />
                </div>
              </div>
            </div>
            <div class="modal-footer py-2">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" id="cutiSubmitBtn" class="btn btn-success btn-sm px-3">
                <i class="bi bi-send me-1"></i>Kirim Pengajuan Digital
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif

  <div class="modal fade" id="portalMilestoneModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <div class="modal-header">
          <div>
            <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #1e3a8a;">Detail &amp; Milestone Pengajuan {{ ucfirst($tipe) }}</div>
            <h5 class="modal-title mb-0" id="portalMsTitle">Rincian Pengajuan {{ ucfirst($tipe) }}</h5>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-12 col-lg-6">
              <div class="border rounded-3 p-3 h-100" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                <h6 class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing: 0.04em;">Informasi Pengajuan</h6>
                <dl class="row mb-0 small">
                  <dt class="col-sm-4 text-muted">Jenis {{ ucfirst($tipe) }}</dt>
                  <dd class="col-sm-8 fw-semibold" id="portalMsJenis">-</dd>
                  <dt class="col-sm-4 text-muted">Rentang Tanggal</dt>
                  <dd class="col-sm-8" id="portalMsTanggal">-</dd>
                  <dt class="col-sm-4 text-muted">Durasi</dt>
                  <dd class="col-sm-8 fw-semibold" id="portalMsDurasi">-</dd>
                  <dt class="col-sm-4 text-muted">Status Saat Ini</dt>
                  <dd class="col-sm-8 fw-semibold" id="portalMsStatus">-</dd>
                  <dt class="col-sm-4 text-muted">Alasan / Keperluan</dt>
                  <dd class="col-sm-8 text-break mb-0" id="portalMsAlasan">-</dd>
                </dl>
              </div>
            </div>
            <div class="col-12 col-lg-6">
              <div class="border rounded-3 p-3 h-100 bg-white" style="border-color: #e2e8f0 !important;">
                <h6 class="small fw-bold text-uppercase text-muted mb-3" style="letter-spacing: 0.04em;">
                  <i class="bi bi-signpost-split me-1 text-primary"></i>Milestone Persetujuan
                </h6>
                <div id="portalMsTimeline"></div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="previewPdfModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
      <div class="modal-content">
        <div class="modal-header py-2">
          <h6 class="modal-title mb-0" id="previewPdfModalTitle">Preview Dokumen PDF</h6>
          <div class="d-inline-flex align-items-center gap-2">
            <a id="previewPdfModalOpenTab" href="#" target="_blank" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 12px;">
              <i class="bi bi-box-arrow-up-right me-1"></i>Buka di Tab Baru
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
        </div>
        <div class="modal-body p-2 bg-light">
          <iframe id="previewPdfModalFrame" title="Preview Dokumen PDF" class="w-100 border rounded bg-white" style="height: 78vh;"></iframe>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('style')
  <style>
    .portal-quota-strip {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .portal-quota-item {
      padding: 14px 18px;
      border-right: 1px solid #e2e8f0;
    }
    .portal-quota-item:last-child {
      border-right: 0;
    }
    .portal-quota-label {
      font-size: 10.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #64748b;
    }
    .portal-quota-value {
      font-size: 20px;
      font-weight: 700;
      line-height: 1.2;
      margin-top: 4px;
      font-variant-numeric: tabular-nums;
    }
    .portal-quota-value span {
      font-size: 12px;
      font-weight: 600;
    }
    .portal-quota-sub {
      font-size: 11px;
      color: #64748b;
      margin-top: 2px;
    }
    .portal-mobile-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .portal-mobile-card {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 14px;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }
    .portal-mobile-reason {
      font-size: 12.5px;
      color: #334155;
      line-height: 1.45;
      background: #f8fafc;
      border-radius: 8px;
      padding: 8px 10px;
    }
    @media (max-width: 767.98px) {
      .portal-cuti-header {
        flex-direction: column !important;
        align-items: stretch !important;
        text-align: left !important;
        gap: 10px !important;
      }
      .portal-cuti-header-text {
        text-align: left !important;
      }
      .portal-cuti-header-text .breadcrumb {
        justify-content: flex-start !important;
      }
      .portal-cuti-header-cta,
      .portal-cta-btn {
        width: 100% !important;
        padding-top: 9px;
        padding-bottom: 9px;
        font-weight: 600;
        border-radius: 10px;
      }
      .portal-quota-item {
        padding: 10px 8px;
        text-align: center;
      }
      .portal-quota-label {
        font-size: 9.5px;
      }
      .portal-quota-value {
        font-size: 17px;
      }
      .portal-quota-value span {
        font-size: 10.5px;
      }
      .portal-quota-sub {
        font-size: 10px;
      }
    }
  </style>
@endpush

@push('scripts')
  <script>
    (function () {
      const input = document.getElementById('dokumenPdfInput');
      const wrap = document.getElementById('dokumenPdfPreviewWrap');
      const frame = document.getElementById('dokumenPdfPreviewFrame');
      const fileNameEl = document.getElementById('dokumenPdfFileName');
      const fileSizeEl = document.getElementById('dokumenPdfFileSize');
      const openTabEl = document.getElementById('dokumenPdfOpenTab');
      const clearBtn = document.getElementById('dokumenPdfClearBtn');
      const errorEl = document.getElementById('dokumenPdfError');
      const dialogEl = document.getElementById('addPengajuanModalDialog');
      const addModalEl = document.getElementById('addPengajuanModal');
      const MAX_BYTES = 10 * 1024 * 1024;
      let currentBlobUrl = null;

      // Live hitung durasi hari kerja & sisa cuti saat tanggal mulai/selesai dipilih
      const tglMulaiEl = document.getElementById('cutiTanggalMulai');
      const tglSelesaiEl = document.getElementById('cutiTanggalSelesai');
      const quotaBox = document.getElementById('cutiLiveQuotaBox');
      const durasiEl = document.getElementById('cutiLiveDurasi');
      const sisaEl = document.getElementById('cutiLiveSisa');
      const warnEl = document.getElementById('cutiLiveWarning');
      const submitBtn = document.getElementById('cutiSubmitBtn');
      const currentSisa = {{ $tipe === 'cuti' && ! empty($cutiSummary) ? (int) $cutiSummary['sisa'] : 12 }};
      const currentYear = {{ $tipe === 'cuti' && ! empty($cutiSummary) ? (int) $cutiSummary['tahun'] : (int) now('Asia/Jakarta')->year }};
      const maxCuti = {{ $tipe === 'cuti' && ! empty($cutiSummary) ? (int) $cutiSummary['maksimal'] : 12 }};

      function countWorkingDays(startStr, endStr) {
        const start = new Date(startStr + 'T00:00:00');
        const end = new Date(endStr + 'T00:00:00');
        if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return 0;
        let days = 0;
        const cur = new Date(start);
        while (cur <= end) {
          const dow = cur.getDay();
          if (dow !== 0 && dow !== 6) days++;
          cur.setDate(cur.getDate() + 1);
        }
        return days;
      }

      function updateLiveQuota() {
        if (!quotaBox || !tglMulaiEl || !tglSelesaiEl) return;
        const startVal = tglMulaiEl.value;
        const endVal = tglSelesaiEl.value;
        if (!startVal || !endVal) {
          quotaBox.classList.add('d-none');
          if (submitBtn) submitBtn.disabled = false;
          return;
        }

        quotaBox.classList.remove('d-none');
        const startYear = parseInt(startVal.slice(0, 4), 10);
        const endYear = parseInt(endVal.slice(0, 4), 10);
        const durasi = countWorkingDays(startVal, endVal);
        const baseSisa = startYear === currentYear ? currentSisa : maxCuti;
        const sisaBaru = baseSisa - durasi;

        if (durasiEl) durasiEl.textContent = durasi + ' hari kerja';

        let warnMsg = '';
        if (endVal < startVal) {
          warnMsg = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
        } else if (startYear !== endYear) {
          warnMsg = 'Pengajuan cuti tidak dapat lintas tahun.';
        } else if (durasi < 1) {
          warnMsg = 'Rentang tanggal tidak mencakup hari kerja (Senin–Jumat).';
        } else if (sisaBaru < 0) {
          warnMsg = `Durasi (${durasi} hari) melebihi sisa cuti tahun ${startYear} (${baseSisa} hari).`;
        }

        if (sisaEl) {
          sisaEl.textContent = (sisaBaru >= 0 ? sisaBaru : 0) + ' hari (dari ' + baseSisa + ' hari)';
          sisaEl.className = sisaBaru < 0 ? 'text-danger' : 'text-success';
        }
        if (warnEl) {
          warnEl.textContent = warnMsg;
          warnEl.classList.toggle('d-none', warnMsg === '');
        }
        if (submitBtn) {
          submitBtn.disabled = warnMsg !== '';
        }
      }

      // Live hitung durasi & batas maksimal hari untuk Pengajuan Izin
      const jenisSelectEl = document.getElementById('portalJenisPengajuanSelect');
      const izinBox = document.getElementById('izinLiveQuotaBox');
      const izinDurasiEl = document.getElementById('izinLiveDurasi');
      const izinBatasEl = document.getElementById('izinLiveBatas');
      const izinWarnEl = document.getElementById('izinLiveWarning');

      function formatYmd(dateObj) {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
      }

      function applyAutoIzinEndDate() {
        if (!izinBox || !tglMulaiEl || !tglSelesaiEl || !jenisSelectEl) return;
        const startVal = tglMulaiEl.value;
        if (!startVal) return;

        const opt = jenisSelectEl.options[jenisSelectEl.selectedIndex];
        const maxHariRaw = opt ? opt.getAttribute('data-maks-hari') : '';
        const maxHari = maxHariRaw ? parseInt(maxHariRaw, 10) : null;

        tglSelesaiEl.min = startVal;
        if (maxHari && maxHari >= 1) {
          const endDate = new Date(startVal + 'T00:00:00');
          if (!isNaN(endDate.getTime())) {
            endDate.setDate(endDate.getDate() + (maxHari - 1));
            const maxEndStr = formatYmd(endDate);
            tglSelesaiEl.max = maxEndStr;
            tglSelesaiEl.value = maxEndStr;
          }
        } else {
          tglSelesaiEl.removeAttribute('max');
          if (!tglSelesaiEl.value || tglSelesaiEl.value < startVal) {
            tglSelesaiEl.value = startVal;
          }
        }
      }

      if (tglMulaiEl && tglSelesaiEl) {
        tglMulaiEl.addEventListener('change', function () {
          if (izinBox) {
            applyAutoIzinEndDate();
          } else if (!tglSelesaiEl.value || tglSelesaiEl.value < this.value) {
            tglSelesaiEl.value = this.value;
          }
          updateLiveQuota();
          updateIzinLiveQuota();
        });
        tglSelesaiEl.addEventListener('change', function () {
          updateLiveQuota();
          updateIzinLiveQuota();
        });
      }

      function updateIzinLiveQuota() {
        if (!izinBox || !tglMulaiEl || !tglSelesaiEl || !jenisSelectEl) return;
        const startVal = tglMulaiEl.value;
        const endVal = tglSelesaiEl.value;
        if (!startVal || !endVal) {
          izinBox.classList.add('d-none');
          if (submitBtn) submitBtn.disabled = false;
          return;
        }

        izinBox.classList.remove('d-none');
        const s = new Date(startVal + 'T00:00:00');
        const e = new Date(endVal + 'T00:00:00');
        const durasi = (!isNaN(s.getTime()) && !isNaN(e.getTime()) && e >= s)
          ? Math.round((e - s) / 86400000) + 1
          : 0;
        const opt = jenisSelectEl.options[jenisSelectEl.selectedIndex];
        const maxHariRaw = opt ? opt.getAttribute('data-maks-hari') : '';
        const maxHari = maxHariRaw ? parseInt(maxHariRaw, 10) : null;

        if (izinDurasiEl) izinDurasiEl.textContent = durasi + ' hari';
        if (izinBatasEl) {
          izinBatasEl.textContent = maxHari ? ('Maks. ' + maxHari + ' hari') : 'Tanpa batas';
          izinBatasEl.className = (maxHari && durasi > maxHari) ? 'text-danger' : 'text-success';
        }

        let warnMsg = '';
        if (endVal < startVal) {
          warnMsg = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
        } else if (maxHari && durasi > maxHari) {
          warnMsg = `Durasi izin (${durasi} hari) melebihi batas maksimal ${maxHari} hari untuk jenis izin ini.`;
        }
        if (izinWarnEl) {
          izinWarnEl.textContent = warnMsg;
          izinWarnEl.classList.toggle('d-none', warnMsg === '');
        }
        if (submitBtn) submitBtn.disabled = warnMsg !== '';
      }

      if (jenisSelectEl && izinBox) {
        jenisSelectEl.addEventListener('change', function () {
          applyAutoIzinEndDate();
          updateIzinLiveQuota();
        });
      }

      function clearPreview(resetInput) {
        if (currentBlobUrl) {
          URL.revokeObjectURL(currentBlobUrl);
          currentBlobUrl = null;
        }
        if (frame) frame.src = 'about:blank';
        if (openTabEl) openTabEl.href = '#';
        if (wrap) wrap.classList.add('d-none');
        if (dialogEl) dialogEl.classList.remove('modal-lg');
        if (resetInput && input) input.value = '';
      }

      function showError(msg) {
        if (!errorEl) return;
        errorEl.textContent = msg;
        errorEl.classList.remove('d-none');
      }

      function hideError() {
        if (!errorEl) return;
        errorEl.textContent = '';
        errorEl.classList.add('d-none');
      }

      if (input) {
        input.addEventListener('change', function () {
          hideError();
          const file = this.files && this.files[0];
          if (!file) {
            clearPreview(false);
            return;
          }

          const isPdf = file.type === 'application/pdf' || file.name.toLowerCase().endsWith('.pdf');
          if (!isPdf) {
            clearPreview(true);
            showError('Dokumen pendukung harus berupa file PDF.');
            return;
          }

          if (file.size > MAX_BYTES) {
            clearPreview(true);
            showError('Ukuran dokumen PDF maksimal 10 MB.');
            return;
          }

          clearPreview(false);
          currentBlobUrl = URL.createObjectURL(file);
          fileNameEl.textContent = file.name;
          fileSizeEl.textContent = '(' + (file.size / (1024 * 1024)).toFixed(2) + ' MB)';
          frame.src = currentBlobUrl;
          openTabEl.href = currentBlobUrl;
          wrap.classList.remove('d-none');
          if (dialogEl) dialogEl.classList.add('modal-lg');
        });
      }

      if (clearBtn) {
        clearBtn.addEventListener('click', function () {
          hideError();
          clearPreview(true);
        });
      }

      if (addModalEl) {
        addModalEl.addEventListener('hidden.bs.modal', function () {
          hideError();
          clearPreview(true);
        });
      }

      // Preview modal for uploaded PDFs in table
      const previewModalEl = document.getElementById('previewPdfModal');
      const previewModalFrame = document.getElementById('previewPdfModalFrame');
      const previewModalTitle = document.getElementById('previewPdfModalTitle');
      const previewModalOpenTab = document.getElementById('previewPdfModalOpenTab');

      document.querySelectorAll('.btn-preview-pdf').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const url = this.getAttribute('data-pdf-url');
          const title = this.getAttribute('data-pdf-title') || 'Preview Dokumen PDF';
          if (!url || !previewModalEl) return;
          previewModalTitle.textContent = title;
          previewModalFrame.src = url;
          previewModalOpenTab.href = url;
          bootstrap.Modal.getOrCreateInstance(previewModalEl).show();
        });
      });

      if (previewModalEl) {
        previewModalEl.addEventListener('hidden.bs.modal', function () {
          if (previewModalFrame) previewModalFrame.src = 'about:blank';
        });
      }

      const portalMsModalEl = document.getElementById('portalMilestoneModal');
      document.querySelectorAll('.btn-portal-milestone').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!portalMsModalEl) return;
          document.getElementById('portalMsJenis').textContent = this.dataset.jenis || '-';
          document.getElementById('portalMsTanggal').textContent = this.dataset.tanggal || '-';
          document.getElementById('portalMsDurasi').textContent = this.dataset.durasi || '-';
          document.getElementById('portalMsStatus').textContent = this.dataset.status || '-';
          document.getElementById('portalMsAlasan').textContent = this.dataset.alasan || '-';
          if (typeof window.renderApprovalMilestones === 'function') {
            window.renderApprovalMilestones(
              document.getElementById('portalMsTimeline'),
              this.getAttribute('data-milestones') || '[]'
            );
          }
          bootstrap.Modal.getOrCreateInstance(portalMsModalEl).show();
        });
      });

      // Auto-isi Jabatan Staff Pengganti saat nama pengganti dipilih
      const penggantiSel = document.getElementById('portalPenggantiSelect');
      const penggantiJabInput = document.getElementById('portalPenggantiJabatan');
      function syncPenggantiJabatan() {
        if (!penggantiSel || !penggantiJabInput) return;
        const opt = penggantiSel.options[penggantiSel.selectedIndex];
        penggantiJabInput.value = opt ? (opt.getAttribute('data-jabatan') || '') : '';
      }
      penggantiSel?.addEventListener('change', syncPenggantiJabatan);
      if (window.jQuery && penggantiSel) {
        window.jQuery(penggantiSel).on('change select2:select', syncPenggantiJabatan);
      }
      syncPenggantiJabatan();

      // Auto-isi Judul Jabatan Atasan saat pejabat diganti (tetap bisa diedit manual)
      const atasanSel = document.getElementById('portalAtasanSelect');
      const atasanJabInput = document.getElementById('portalAtasanJabatan');
      function syncAtasanJabatan(forceOverwrite = false) {
        if (!atasanSel || !atasanJabInput) return;
        const opt = atasanSel.options[atasanSel.selectedIndex];
        const jab = opt ? (opt.getAttribute('data-jabatan') || '') : '';
        if (forceOverwrite || !atasanJabInput.value.trim()) {
          atasanJabInput.value = jab;
        }
      }
      atasanSel?.addEventListener('change', () => syncAtasanJabatan(true));
      if (window.jQuery && atasanSel) {
        window.jQuery(atasanSel).on('change select2:select', () => syncAtasanJabatan(true));
      }
      syncAtasanJabatan(false);

      // TinyMCE untuk Keperluan & Alamat Tujuan + validasi Signature Pad saat submit
      if (addModalEl) {
        addModalEl.addEventListener('shown.bs.modal', function () {
          if (typeof window.initSignaturePads === 'function') {
            window.initSignaturePads(addModalEl);
          }
          if (typeof window.tinymce !== 'undefined') {
            addModalEl.querySelectorAll('textarea.js-portal-cuti-tiny').forEach((ta) => {
              if (!ta.id || window.tinymce.get(ta.id)) return;
              window.tinymce.init({
                selector: '#' + ta.id,
                license_key: 'gpl',
                height: 115,
                menubar: false,
                statusbar: false,
                branding: false,
                plugins: 'lists',
                toolbar: 'undo redo | bold italic underline | bullist numlist | removeformat',
                content_style: 'body { font-family: inherit; font-size: 13px; margin: 8px; }',
              });
            });
          }
        });
      }

      document.getElementById('portalDigitalPengajuanForm')?.addEventListener('submit', function (e) {
        if (typeof window.tinymce !== 'undefined') {
          this.querySelectorAll('textarea.js-portal-cuti-tiny').forEach((ta) => {
            const ed = ta.id ? window.tinymce.get(ta.id) : null;
            if (ed) {
              ta.value = ed.getContent({ format: 'text' }).trim();
            }
          });
        }
        const sigRoot = this.querySelector('[data-sigpad-root="portalPemohonSig"]');
        if (sigRoot && typeof sigRoot._sigpadValidate === 'function' && !sigRoot._sigpadValidate()) {
          e.preventDefault();
          return;
        }
      });
    })();
  </script>
@endpush
