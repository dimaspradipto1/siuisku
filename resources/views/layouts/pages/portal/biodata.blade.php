@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Biodata Pegawai</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item active">Biodata</span>
          </nav>
        </div>
      </div>

      @if (! $pegawai)
        <div class="alert alert-warning">
          Akun Anda (<strong>{{ auth()->user()->email }}</strong>) belum tertaut ke data pegawai. Hubungi Bagian Kepegawaian / LPTI untuk menautkan akun.
        </div>
      @else
        <div class="card border-top border-success">
          <div class="card-body">
            <div class="row g-3" style="font-size: 12px;">
              <div class="col-md-2 text-center">
                <div class="rounded overflow-hidden border mx-auto" style="width: 150px; height: 185px;">
                  @if ($pegawai->foto_path)
                    <img src="{{ route('pegawai.photo', $pegawai) }}" alt="Foto" class="w-100 h-100" style="object-fit: cover;">
                  @else
                    <div class="w-100 h-100 bg-light d-flex align-items-center justify-content-center">
                      <span class="display-5 text-secondary">{{ mb_strtoupper(mb_substr($pegawai->nama ?: '-', 0, 1)) }}</span>
                    </div>
                  @endif
                </div>
              </div>
              <div class="col-md-5">
                <table class="table table-sm mb-0">
                  <tr><th class="text-primary" style="width: 42%;">NIP / NUP</th><td>{{ $pegawai->nip ?: '-' }}</td></tr>
                  <tr><th class="text-primary">NIDN</th><td>{{ $pegawai->nidn ?: '-' }}</td></tr>
                  <tr><th class="text-primary">NUPTK</th><td>{{ $pegawai->nuptk ?: '-' }}</td></tr>
                  <tr><th class="text-primary">Nama Lengkap</th><td>{{ trim(($pegawai->gelar_depan ? $pegawai->gelar_depan.' ' : '').$pegawai->nama.($pegawai->gelar_belakang ? ', '.$pegawai->gelar_belakang : '')) }}</td></tr>
                  <tr><th class="text-primary">Jenis Kelamin</th><td>{{ $pegawai->jenis_kelamin === 'L' ? 'Laki-Laki' : ($pegawai->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</td></tr>
                  <tr><th class="text-primary">Agama</th><td>{{ $pegawai->agama?->nama ?: '-' }}</td></tr>
                </table>
              </div>
              <div class="col-md-5">
                <table class="table table-sm mb-0">
                  <tr><th class="text-primary" style="width: 42%;">Unit Kerja</th><td>{{ $pegawai->unitKerja?->nama ?: '-' }}</td></tr>
                  <tr><th class="text-primary">Homebase</th><td>{{ $pegawai->currentHomebase?->homebaseUnit?->nama ?: '-' }}</td></tr>
                  <tr><th class="text-primary">Status Aktif</th><td>{{ $pegawai->statusAktif?->nama ?: '-' }}</td></tr>
                  <tr><th class="text-primary">Hubungan Kerja</th><td>{{ $pegawai->hubunganKerja?->nama ?: '-' }}</td></tr>
                  <tr><th class="text-primary">Email PT</th><td>{{ $pegawai->email_perguruan_tinggi ?: auth()->user()->email }}</td></tr>
                  <tr><th class="text-primary">Bank / Rekening</th><td>{{ $pegawai->bank?->nama ?: '-' }} {{ $pegawai->no_rekening ?: '' }}</td></tr>
                </table>
              </div>
            </div>
          </div>
        </div>
      @endif
    </div>
  </main>
@endsection
