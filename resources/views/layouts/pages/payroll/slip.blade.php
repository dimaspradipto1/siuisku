<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Slip Gaji - {{ $item->nama_pegawai }} ({{ $item->periode->nama }})</title>
  <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <style>
    @page {
      size: A4 portrait;
      margin: 12mm;
    }

    * {
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }

    body {
      font-size: 12px;
      background: #f8f9fa;
      color: #212529;
    }

    .slip-box {
      max-width: 780px;
      margin: 20px auto;
      background: #fff;
      border: 1px solid #dee2e6;
      border-radius: 6px;
      padding: 24px 28px;
    }

    .slip-table td {
      padding: 0.22rem 0.25rem;
      vertical-align: top;
    }

    .slip-thp-box {
      background-color: #d1e7dd !important;
      border: 1px solid #a3cfbb !important;
      color: #0a3622 !important;
      border-radius: 6px;
      padding: 10px 14px;
    }

    .slip-sign-space {
      height: 58px;
    }

    @media print {
      body {
        background: #fff !important;
        margin: 0;
        font-size: 11.5px;
      }

      .no-print {
        display: none !important;
      }

      .slip-box {
        border: 1px solid #dee2e6;
        border-radius: 0;
        margin: 0;
        padding: 16px 20px;
        max-width: 100%;
        width: 100%;
      }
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

    <div class="row g-4">
      <div class="col-6">
        <h6 class="fw-bold text-success border-bottom pb-1 mb-2">A. PENDAPATAN</h6>
        <table class="table table-sm table-borderless slip-table mb-0">
          <tr><td>Gaji Pokok</td><td class="text-end text-nowrap">Rp {{ number_format($item->gaji_pokok, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Struktural (Lv.{{ $item->level_struktural }})</td><td class="text-end text-nowrap">Rp {{ number_format($item->tunjangan_struktural, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Fungsional</td><td class="text-end text-nowrap">Rp {{ number_format($item->tunjangan_fungsional, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Keluarga</td><td class="text-end text-nowrap">Rp {{ number_format($item->tunjangan_keluarga, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Transportasi</td><td class="text-end text-nowrap">Rp {{ number_format($item->tunjangan_transport, 0, ',', '.') }}</td></tr>
          <tr><td>Tunjangan Rumah</td><td class="text-end text-nowrap">Rp {{ number_format($item->tunjangan_rumah, 0, ',', '.') }}</td></tr>
          @if ($item->insentif > 0)
            <tr><td>Insentif / Honor Tambahan</td><td class="text-end text-nowrap">Rp {{ number_format($item->insentif, 0, ',', '.') }}</td></tr>
          @endif
          <tr class="border-top fw-bold"><td>Total Penghasilan Bruto</td><td class="text-end text-nowrap">Rp {{ number_format($item->penghasilan_bruto, 0, ',', '.') }}</td></tr>
        </table>
      </div>
      <div class="col-6">
        <h6 class="fw-bold text-danger border-bottom pb-1 mb-2">B. POTONGAN</h6>
        <table class="table table-sm table-borderless slip-table mb-0">
          <tr><td>Iuran JHT Pegawai (2%)</td><td class="text-end text-nowrap">Rp {{ number_format($item->iuran_jht, 0, ',', '.') }}</td></tr>
          <tr><td>Iuran Pensiun / JP Pegawai (1%)</td><td class="text-end text-nowrap">Rp {{ number_format($item->iuran_jp, 0, ',', '.') }}</td></tr>
          <tr><td>Iuran BPJS Kesehatan</td><td class="text-end text-nowrap">Rp {{ number_format($item->iuran_bpjs_kes, 0, ',', '.') }}</td></tr>
          <tr><td>PPh 21 (TER {{ number_format($item->tarif_ter_persen, 2) }}%)</td><td class="text-end text-nowrap">Rp {{ number_format($item->pph21, 0, ',', '.') }}</td></tr>
          <tr><td>Potongan Pengajian</td><td class="text-end text-nowrap">Rp {{ number_format($item->potongan_pengajian, 0, ',', '.') }}</td></tr>
          @if ($item->potongan_infaq > 0)<tr><td>Potongan Infaq</td><td class="text-end text-nowrap">Rp {{ number_format($item->potongan_infaq, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_kehadiran > 0)<tr><td>Potongan Kehadiran ({{ $item->hari_alpa }} alpa, {{ $item->kali_terlambat }} telat)</td><td class="text-end text-nowrap">Rp {{ number_format($item->potongan_kehadiran, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_pinjaman_bank > 0)<tr><td>Cicilan Pinjaman Bank</td><td class="text-end text-nowrap">Rp {{ number_format($item->potongan_pinjaman_bank, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_pinjaman_yayasan > 0)<tr><td>Cicilan Pinjaman Yayasan</td><td class="text-end text-nowrap">Rp {{ number_format($item->potongan_pinjaman_yayasan, 0, ',', '.') }}</td></tr>@endif
          @if ($item->potongan_lainnya > 0)<tr><td>Potongan Lainnya</td><td class="text-end text-nowrap">Rp {{ number_format($item->potongan_lainnya, 0, ',', '.') }}</td></tr>@endif
          <tr class="border-top fw-bold"><td>Total Potongan</td><td class="text-end text-nowrap">Rp {{ number_format($item->total_potongan, 0, ',', '.') }}</td></tr>
        </table>
      </div>
    </div>

    <div class="slip-thp-box d-flex justify-content-between align-items-center mt-3 mb-2">
      <span class="fw-bold">GAJI BERSIH / TAKE HOME PAY (A − B)</span>
      <span class="fs-5 fw-bold">Rp {{ number_format($item->take_home_pay, 0, ',', '.') }}</span>
    </div>

    @if ($item->catatan)
      <div class="small text-muted mb-3">Catatan: {{ $item->catatan }}</div>
    @endif

    <div class="row mt-4 pt-2 small text-center">
      <div class="col-6">
        <div>Diterima oleh,</div>
        <div>Pegawai</div>
        <div class="slip-sign-space"></div>
        <div class="fw-bold">{{ $item->nama_pegawai }}</div>
      </div>
      <div class="col-6">
        <div>Batam, {{ ($item->periode->tanggal_bayar ?? now())->translatedFormat('d F Y') }}</div>
        <div>Bagian Keuangan / BAUK UIS</div>
        <div class="slip-sign-space"></div>
        <div class="fw-bold">___________________________</div>
      </div>
    </div>
  </div>
</body>
</html>
