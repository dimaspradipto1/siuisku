@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Profil Gaji Saya</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Payroll Saya</span>
            <span class="breadcrumb-item active">Profil Gaji Saya</span>
          </nav>
        </div>
        <div class="page-header-actions">
          <a href="{{ route('portal.slip-gaji') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-receipt me-1"></i>Lihat Slip Gaji Saya
          </a>
        </div>
      </div>

      @if (! $pegawai)
        <div class="alert alert-warning">Akun Anda belum tertaut ke data pegawai. Silakan hubungi SDM / Keuangan.</div>
      @elseif (! $profile)
        <div class="alert alert-info">
          <i class="bi bi-info-circle me-1"></i>Profil gaji Anda belum diatur oleh Bagian Keuangan. Silakan hubungi Bagian Keuangan / BAUK.
        </div>
      @else
        @php
          $gp = (int) ($basicGaji['nominal'] ?? 0);
          $tunjStruktural = (int) ($profile->levelStruktural?->tunjangan_bulanan ?? 0);
          $koef = (float) ($profile->levelStruktural?->koefisien_fungsional ?? 0.65);
          $tunjFungsional = $profile->tunjanganFungsionalDosen
              ? (int) round($profile->tunjanganFungsionalDosen->tunjangan_dasar * $koef)
              : (int) round($gp * (((float) ($param?->tunj_fungsional_tendik_persen ?? 2)) / 100));
          $tunjPasangan = $profile->status_kawin
              ? (int) round($gp * (((float) ($param?->tunj_pasangan_persen ?? 10)) / 100))
              : 0;
          $maxAnak = (int) ($param?->maks_jumlah_anak ?? 2);
          $tunjAnak = (int) round($gp * ((min((int) $profile->jumlah_anak, $maxAnak) * ((float) ($param?->tunj_anak_persen ?? 2))) / 100));
          $tunjKeluarga = $tunjPasangan + $tunjAnak;
          $tunjTransport = (int) $profile->tunjangan_transport;
          $tunjRumah = (int) $profile->tunjangan_rumah;
          $estimasiBruto = $gp + $tunjStruktural + $tunjFungsional + $tunjKeluarga + $tunjTransport + $tunjRumah;
        @endphp

        <div class="row g-3 mb-3">
          <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <div class="text-uppercase small fw-semibold text-muted">Basic Gaji Aktif</div>
                    <div class="fs-4 fw-bold text-primary mt-1">Rp {{ number_format($gp, 0, ',', '.') }}</div>
                    <div class="mt-1">
                      @if (($basicGaji['sumber'] ?? 'mkg') === 'khusus')
                        <span class="badge bg-primary-subtle text-primary">SK / Khusus</span>
                      @else
                        <span class="badge bg-secondary-subtle text-secondary">Skala MKG ({{ $basicGaji['masa_kerja'] ?? 0 }} th)</span>
                      @endif
                    </div>
                  </div>
                  <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; font-size: 18px;">
                    <i class="bi bi-wallet2"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <div class="text-uppercase small fw-semibold text-muted">Total Tunjangan Tetap &amp; Operasional</div>
                    <div class="fs-4 fw-bold text-success mt-1">Rp {{ number_format($tunjStruktural + $tunjFungsional + $tunjKeluarga + $tunjTransport + $tunjRumah, 0, ',', '.') }}</div>
                    <div class="small text-muted mt-1">Struktural, Fungsional, Keluarga, Transport &amp; Rumah</div>
                  </div>
                  <div class="rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; font-size: 18px;">
                    <i class="bi bi-graph-up-arrow"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                  <div>
                    <div class="text-uppercase small fw-semibold text-muted">Estimasi Bruto Bulanan</div>
                    <div class="fs-4 fw-bold text-dark mt-1">Rp {{ number_format($estimasiBruto, 0, ',', '.') }}</div>
                    <div class="small text-muted mt-1">Sebelum insentif, potongan BPJS, PPh 21, &amp; pinjaman</div>
                  </div>
                  <div class="rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; font-size: 18px;">
                    <i class="bi bi-cash-stack"></i>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="card border-top border-success shadow-sm">
          <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="card-title mb-0">Rincian Profil Gaji</h5>
            <span class="badge {{ $profile->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
              {{ $profile->is_active ? 'Aktif di Payroll' : 'Non-Aktif' }}
            </span>
          </div>
          <div class="card-body">
            <div class="row g-3" style="font-size: 13px;">
              <div class="col-12 col-md-6">
                <table class="table table-sm table-borderless mb-0">
                  <tr><th class="text-muted" style="width: 46%;">NUP</th><td>{{ $pegawai->nip ?: '-' }}</td></tr>
                  <tr><th class="text-muted">Pendidikan (Acuan MKG)</th><td><span class="badge bg-info-subtle text-info">{{ $profile->jenjang_pendidikan }}</span></td></tr>
                  <tr><th class="text-muted">TMT Masuk Kerja</th><td>{{ $profile->tmt_kerja?->locale('id')->translatedFormat('d F Y') ?: '-' }}</td></tr>
                  <tr><th class="text-muted">Masa Kerja</th><td>{{ $basicGaji['masa_kerja'] ?? 0 }} Tahun</td></tr>
                  <tr><th class="text-muted">Status Pajak (PTKP)</th><td><span class="badge bg-primary-subtle text-primary">{{ $profile->statusPajak?->kode ?: 'TK/0' }}</span> {{ $profile->statusPajak ? '(TER '.$profile->statusPajak->kategori_ter.')' : '' }}</td></tr>
                  <tr><th class="text-muted">Status Keluarga</th><td>{{ $profile->status_kawin ? 'Kawin' : 'Belum Kawin' }} • {{ (int) $profile->jumlah_anak }} Anak</td></tr>
                  <tr><th class="text-muted">Sumber Dana</th><td>{{ $profile->sumberDana?->nama ?: '-' }}</td></tr>
                </table>
              </div>
              <div class="col-12 col-md-6">
                <table class="table table-sm table-borderless mb-0">
                  <tr><th class="text-muted" style="width: 52%;">Basic Gaji</th><td class="fw-semibold">Rp {{ number_format($gp, 0, ',', '.') }}</td></tr>
                  <tr><th class="text-muted">Tunjangan Struktural</th><td>Rp {{ number_format($tunjStruktural, 0, ',', '.') }} <small class="text-muted">({{ $profile->levelStruktural ? 'Lv.'.$profile->levelStruktural->level.' '.$profile->levelStruktural->nama : 'Lv.9 Staf' }})</small></td></tr>
                  <tr><th class="text-muted">Tunjangan Fungsional</th><td>Rp {{ number_format($tunjFungsional, 0, ',', '.') }} <small class="text-muted">({{ $profile->tunjanganFungsionalDosen?->nama ?: 'Tendik' }})</small></td></tr>
                  <tr><th class="text-muted">Tunjangan Keluarga</th><td>Rp {{ number_format($tunjKeluarga, 0, ',', '.') }}</td></tr>
                  <tr><th class="text-muted">Tunjangan Transport</th><td>Rp {{ number_format($tunjTransport, 0, ',', '.') }}</td></tr>
                  <tr><th class="text-muted">Tunjangan Rumah</th><td>Rp {{ number_format($tunjRumah, 0, ',', '.') }}</td></tr>
                  <tr><th class="text-muted">Potongan Kegiatan / Sumbangan</th><td>Kegiatan Rp {{ number_format((int) ($profile->potongan_kegiatan ?? 0), 0, ',', '.') }} • Sumbangan Rp {{ number_format((int) ($profile->potongan_sumbangan ?? 0), 0, ',', '.') }}</td></tr>
                  <tr><th class="text-muted">Potongan Infaq / BPJS</th><td>Infaq Rp {{ number_format((int) $profile->potongan_infaq, 0, ',', '.') }} • BPJS: <strong>{{ $profile->ikut_bpjs ? 'Aktif' : 'Tidak' }}</strong></td></tr>
                </table>
              </div>
            </div>
            <div class="small text-muted border-top pt-2 mt-3">
              <i class="bi bi-clock-history me-1"></i>Terakhir diperbarui: {{ $profile->updated_at?->locale('id')->translatedFormat('d F Y H:i') ?: '-' }} WIB.
              Jika terdapat ketidaksesuaian data, silakan konfirmasi ke Bagian Keuangan / BAUK.
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection
