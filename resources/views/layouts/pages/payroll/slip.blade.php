<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Slip Gaji - {{ $item->nama_pegawai }} ({{ $item->periode->nama }})</title>
  <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <style>
    body { font-size: 12px; background: #f8f9fa; }
    .slip-box { max-width: 780px; margin: 20px auto; background: #fff; border: 1px solid #dee2e6; padding: 24px 28px; }
    @media print {
      body { background: #fff; }
      .no-print { display: none !important; }
      .slip-box { border: 0; margin: 0; padding: 0; max-width: 100%; }
    }
  </style>
</head>
<body>
  <div class="slip-box">
    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
      <div class="d-flex align-items-center gap-3">
        <img src="{{ asset('assets/img/logouis.png') }}" alt="UIS" style="height: 52px;">
        <div>
          <div class="fw-bold fs-6">UNIVERSITAS IBNU SINA (UIS)</div>
          <div class="small text-muted">Jl. Teuku Umar, Lubuk Baja, Kota Batam — Slip Gaji Pegawai</div>
        </div>
      </div>
      <div class="text-end">
        <div class="fw-bold">{{ $item->periode->nama }}</div>
        <div class="small text-muted">Cut-off: {{ $item->periode->tanggal_mulai->format('d/m/Y') }} – {{ $item->periode->tanggal_selesai->format('d/m/Y') }}</div>
        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm mt-1 no-print">Cetak / Simpan PDF</button>
      </div>
    </div>

    <div class="row g-2 mb-3 small">
      <div class="col-6">
        <div><strong>Nama:</strong> {{ $item->nama_pegawai }}</div>
        <div><strong>NIP / NUP:</strong> {{ $item->nip ?: '-' }}</div>
        <div><strong>Unit Kerja:</strong> {{ $item->unit_kerja_nama ?: '-' }}</div>
      </div>
      <div class="col-6">
        <div><strong>Pendidikan / Masa Kerja:</strong> {{ $item->jenjang_pendidikan }} / {{ $item->masa_kerja_tahun }} tahun</div>
        <div><strong>Status Pajak:</strong> {{ $item->status_pajak_kode }} (TER {{ $item->kategori_ter }} — {{ number_format($item->tarif_ter_persen, 2) }}%)</div>
        <div><strong>Rekening:</strong> {{ $item->pegawai?->bank?->nama ?: '-' }} {{ $item->pegawai?->no_rekening ?: '' }}</div>
      </div>
    </div>

    <div class="row g-3">
      <div class="col-md-6">
        <h6 class="fw-bold text-success border-bottom pb-1">A. PENDAPATAN</h6>
        <table class="table table-sm table-borderless mb-0">
          <tr><td>Gaji Pokok</td><td class="text-end">Rp {{ number_format($item->gaji_pokok, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Struktural (Lv.{{ $item->level_struktural }})</td><td class="text-end">Rp {{ number_format($item->tunjangan_struktural, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Fungsional</td><td class="text-end">Rp {{ number_format($item->tunjangan_fungsional, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Keluarga</td><td class="text-end">Rp {{ number_format($item->tunjangan_keluarga, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Transportasi</td><td class="text-end">Rp {{ number_format($item->tunjangan_transport, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Rumah</td><td class="text-end">Rp {{ number_format($item->tunjangan_rumah, 0, ',', '.') }}</td></tr>
          @if ($item->insentif > 0)
            <tr><td>Insentif / Honor Tambahan</td><td class="text-end">Rp {{ number_format($item->insentif, 0, ',', '.') }}</td></tr>
          @endif
          <tr class="border-top fw-bold"><td>Total Penghasilan Bruto</td><td class="text-end">Rp {{ number_format($item->penghasilan_bruto, 0, ',', '.') }}</td></tr>
        </table>
      </div>
      <div class="col-md-6">
        <h6 class="fw-bold text-danger border-bottom pb-1">B. POTONGAN</h6>
        <table class="table table-sm table-borderless mb-0">
          <tr><td>Iuran JHT Pegawai (2%)</td><td class="text-end">Rp {{ number_format($item->iuran_jht, 0, ',', '.') }}</td></tr>
          <tr><td>Iuran Pensiun / JP Pegawai (1%)</td><td class="text-end">Rp {{ number_format($item->iuran_jp, 0, ',', '.') }}</td></tr>
          <tr><td>Iuran BPJS Kesehatan</td><td class="text-end">Rp {{ number_format($item->iuran_bpjs_kes, 0, ',', '.') }}</td></tr>
          <tr><td>PPh 21 (TER {{ number_format($item->tarif_ter_persen, 2) }}%)</td><td class="text-end">Rp {{ number_format($item->pph21, 0, ',', '.') }}</td></tr>
          <tr><td>Potongan Pengajian</td><td class="text-end">Rp {{ number_format($item->potongan_pengajian, 0, ',', '.') }}</td></tr>
          @if ($item->potongan_infaq > 0)<tr><td>Potongan Infaq</td><td class="text-end">Rp {{ number_format($item->potongan_infaq, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_kehadiran > 0)<tr><td>Potongan Kehadiran ({{ $item->hari_alpa }} alpa, {{ $item->kali_terlambat }} telat)</td><td class="text-end">Rp {{ number_format($item->potongan_kehadiran, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_pinjaman_bank > 0)<tr><td>Cicilan Pinjaman Bank</td><td class="text-end">Rp {{ number_format($item->potongan_pinjaman_bank, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_pinjaman_yayasan > 0)<tr><td>Cicilan Pinjaman Yayasan</td><td class="text-end">Rp {{ number_format($item->potongan_pinjaman_yayasan, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_lainnya > 0)<tr><td>Potongan Lainnya</td><td class="text-end">Rp {{ number_format($item->potongan_lainnya, 0, ',', '.') }}</td></tr>@endif
          <tr class="border-top fw-bold"><td>Total Potongan</td><td class="text-end">Rp {{ number_format($item->total_potongan, 0, ',', '.') }}</td></tr>
        </table>
      </div>
    </div>

    <div class="alert alert-success d-flex justify-content-between align-items-center mt-3 mb-2 py-2">
      <span class="fw-bold">GAJI BERSIH / TAKE HOME PAY (A − B)</span>
      <span class="fs-5 fw-bold">Rp {{ number_format($item->take_home_pay, 0, ',', '.') }}</span>
    </div>

    @if ($item->catatan)
      <div class="small text-muted mb-3">Catatan: {{ $item->catatan }}</div>
    @endif

    <div class="row mt-4 pt-2 small text-center">
      <div class="col-6">Diterima oleh,<br><br><br><strong>{{ $item->nama_pegawai }}</strong></div>
      <div class="col-6">Batam, {{ ($item->periode->tanggal_bayar ?? now())->translatedFormat('d F Y') }}<br>Bagian Keuangan / BAUK UIS<br><br><br><strong>_______________________</strong></div>
    </div>
  </div>
</body>
</html>
