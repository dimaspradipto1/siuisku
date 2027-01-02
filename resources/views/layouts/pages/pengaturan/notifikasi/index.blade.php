@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header mb-4">
        <div>
          <h1 class="page-title">Pengaturan Notifikasi Eksternal</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Home</a>
            <span class="breadcrumb-item">Pengaturan</span>
            <span class="breadcrumb-item active">Notifikasi WhatsApp &amp; Email</span>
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
          <ul class="mb-0">
            @foreach ($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <div class="row g-4">
        {{-- Kolom Kiri: Konfigurasi Kanal & Pemicu --}}
        <div class="col-xl-7">
          <div class="card border shadow-sm" style="border-radius: 12px;">
            <div class="card-header bg-white py-3">
              <h5 class="card-title mb-0 fw-bold">Konfigurasi Gateway WhatsApp &amp; Email</h5>
              <p class="text-muted small mb-0 mt-1">
                Notifikasi eksternal berjalan secara <em>fail-safe</em> (tidak pernah menghambat proses pengajuan apabila gateway sedang gangguan).
              </p>
            </div>
            <div class="card-body p-4">
              <form action="{{ route('pengaturan.notifikasi.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="border rounded-3 p-3 mb-3">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                      <div class="fw-bold"><i class="bi bi-whatsapp text-success me-1"></i> WhatsApp Gateway</div>
                      <div class="small text-muted">Kirim pesan otomatis ke nomor HP pegawai / atasan saat ada pengajuan atau keputusan.</div>
                    </div>
                    <div class="form-check form-switch m-0">
                      <input class="form-check-input" type="checkbox" role="switch" id="waEnabled" name="wa_enabled" value="1" @checked($setting->wa_enabled)>
                    </div>
                  </div>

                  <div class="row g-3">
                    <div class="col-md-5">
                      <label for="waProvider" class="form-label small fw-semibold">Provider Gateway</label>
                      <select id="waProvider" name="wa_provider" class="form-select form-select-sm">
                        <option value="fonnte" @selected($setting->wa_provider === 'fonnte')>Fonnte (Recommended)</option>
                        <option value="wablas" @selected($setting->wa_provider === 'wablas')>Wablas</option>
                        <option value="custom" @selected($setting->wa_provider === 'custom')>Custom Webhook (Bearer JSON)</option>
                      </select>
                    </div>
                    <div class="col-md-7">
                      <label for="waEndpoint" class="form-label small fw-semibold">Endpoint URL</label>
                      <input
                        type="url"
                        id="waEndpoint"
                        name="wa_endpoint"
                        class="form-control form-control-sm"
                        value="{{ old('wa_endpoint', $setting->wa_endpoint) }}"
                        placeholder="https://api.fonnte.com/send"
                      >
                    </div>
                    <div class="col-12">
                      <label for="waToken" class="form-label small fw-semibold">
                        API Token / Secret Key
                        @if (filled($setting->wa_api_token))
                          <span class="badge bg-success-subtle text-success ms-1">Tersimpan</span>
                        @else
                          <span class="badge bg-secondary-subtle text-secondary ms-1">Belum Diatur</span>
                        @endif
                      </label>
                      <input
                        type="password"
                        id="waToken"
                        name="wa_api_token"
                        class="form-control form-control-sm"
                        autocomplete="new-password"
                        placeholder="{{ filled($setting->wa_api_token) ? 'Biarkan kosong jika tidak ingin mengganti token' : 'Masukkan API Token dari dashboard Fonnte / Wablas' }}"
                      >
                      @if (filled($setting->wa_api_token))
                        <div class="form-check mt-2">
                          <input class="form-check-input" type="checkbox" id="clearWaToken" name="clear_wa_token" value="1">
                          <label class="form-check-label small text-danger" for="clearWaToken">Hapus token tersimpan</label>
                        </div>
                      @endif
                    </div>
                  </div>
                </div>

                <div class="border rounded-3 p-3 mb-3">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <div class="fw-bold"><i class="bi bi-envelope-at text-primary me-1"></i> Notifikasi Email (SMTP)</div>
                      <div class="small text-muted">Menggunakan konfigurasi <code>MAIL_*</code> pada server cPanel untuk mengirim salinan notifikasi ke email pegawai.</div>
                    </div>
                    <div class="form-check form-switch m-0">
                      <input class="form-check-input" type="checkbox" role="switch" id="emailEnabled" name="email_enabled" value="1" @checked($setting->email_enabled)>
                    </div>
                  </div>
                </div>

                <div class="border rounded-3 p-3 mb-4 bg-light">
                  <div class="fw-bold small text-uppercase text-muted mb-2" style="letter-spacing: 0.4px;">Event Pemicu Otomatis</div>
                  <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="notifySubmit" name="notify_on_submit" value="1" @checked($setting->notify_on_submit)>
                    <label class="form-check-label small" for="notifySubmit">
                      <strong>Saat Pengajuan Masuk</strong> — Kirim notifikasi ke Atasan Langsung ketika staf mengajukan Cuti / Izin.
                    </label>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="notifyReview" name="notify_on_review" value="1" @checked($setting->notify_on_review)>
                    <label class="form-check-label small" for="notifyReview">
                      <strong>Saat Keputusan Validasi</strong> — Kirim notifikasi ke Staf pemohon ketika Cuti / Izin / Pinjaman disetujui atau ditolak.
                    </label>
                  </div>
                </div>

                <div class="d-flex justify-content-end">
                  <button type="submit" class="btn btn-primary btn-sm px-4">
                    <i class="bi bi-save me-1"></i> Simpan Pengaturan
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>

        {{-- Kolom Kanan: Uji Koneksi Langsung --}}
        <div class="col-xl-5">
          <div class="card border shadow-sm mb-3" style="border-radius: 12px;">
            <div class="card-header bg-white py-3">
              <h5 class="card-title mb-0 fw-bold">Uji Koneksi Pengiriman</h5>
              <p class="text-muted small mb-0 mt-1">Pastikan token WhatsApp atau SMTP server sudah aktif sebelum menyalakan untuk seluruh pegawai.</p>
            </div>
            <div class="card-body p-4">
              <form action="{{ route('pengaturan.notifikasi.test') }}" method="POST">
                @csrf
                <div class="mb-3">
                  <label for="testChannel" class="form-label small fw-semibold">Pilih Kanal Uji Coba</label>
                  <select id="testChannel" name="channel" class="form-select form-select-sm">
                    <option value="wa">WhatsApp Gateway</option>
                    <option value="email">Email (SMTP)</option>
                  </select>
                </div>
                <div class="mb-3">
                  <label for="testTarget" class="form-label small fw-semibold">Tujuan (No. HP atau Alamat Email)</label>
                  <input type="text" id="testTarget" name="target" class="form-control form-control-sm" required placeholder="Contoh: 0812xxxxxxxx atau nama@uis.ac.id">
                </div>
                <button type="submit" class="btn btn-outline-primary btn-sm w-100">
                  <i class="bi bi-send-check me-1"></i> Kirim Pesan Uji Coba
                </button>
              </form>
            </div>
          </div>

          <div class="card border shadow-sm" style="border-radius: 12px;">
            <div class="card-body p-3 small text-muted">
              <div class="fw-bold text-dark mb-1"><i class="bi bi-info-circle me-1 text-primary"></i> Catatan Nomor HP Pegawai</div>
              Nomor WhatsApp diambil otomatis dari kolom <strong>No. HP Utama</strong> pada Data Pegawai dan otomatis dinormalisasi dari format <code>08...</code> ke <code>628...</code>.
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
@endsection
