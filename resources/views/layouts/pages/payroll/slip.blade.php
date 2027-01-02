@php
  $param = \App\Models\ParameterPayroll::current();
  $signer = \App\Models\PenandatanganPayroll::activeDefault();
  $penandatangan = $signer?->nama ?: ($param->penandatangan_slip ?: 'Maya Novitasari, S.KOM., MM');
  $jabatanPenandatangan = $signer?->jabatan;
  $ttdUrl = $signer?->ttd_path ? route('penandatangan-slip.ttd', $signer) : null;
  $rupiah = static fn (int|float $v): string => 'Rp '.number_format((float) $v, 2, ',', '.');
  $tunjPasangan = $item->tunjangan_pasangan ?: $item->tunjangan_keluarga;
  $tunjAnak = $item->tunjangan_anak ?? 0;
  $totalPinjaman = (int) $item->potongan_pinjaman_bank + (int) $item->potongan_pinjaman_yayasan;
  $bulanLabel = $item->periode?->bulan
      ? mb_strtoupper(\Carbon\Carbon::create($item->periode->tahun, $item->periode->bulan, 1)->locale('id')->translatedFormat('F Y'))
      : mb_strtoupper($item->periode?->nama ?: '-');
  $tanggalSlip = ($item->periode?->tanggal_selesai ?? $item->periode?->tanggal_bayar ?? now())->locale('id')->translatedFormat('d F Y');
  $jabatanDisplay = $item->jabatan_nama
      ?: $item->pegawai?->jabatanStruktural?->nama
      ?: $item->pegawai?->klasifikasiSdm?->nama
      ?: $item->unit_kerja_nama
      ?: $item->pegawai?->unitKerja?->nama
      ?: ($item->pegawai?->user?->roles && ! in_array(strtolower($item->pegawai->user->roles), ['staff', 'admin', 'super admin'], true) ? ucwords($item->pegawai->user->roles) : null)
      ?: ($item->level_struktural ? \App\Models\LevelTunjanganStruktural::where('level', $item->level_struktural)->value('nama') : null)
      ?: '-';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Slip Gaji - {{ $item->nama_pegawai }} ({{ $item->periode->nama }})</title>
  <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
  <style>
    @page {
      size: 210mm 297mm;
      margin: 15mm 18mm;
    }

    * {
      box-sizing: border-box;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }

    body {
      font-family: Arial, Helvetica, sans-serif;
      font-size: 12px;
      background: #e9ecef;
      color: #111;
    }

    .slip-sheet {
      width: 210mm;
      min-height: 297mm;
      margin: 18px auto;
      background: #fff;
      padding: 15mm 18mm;
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.12);
    }

    .kop-wrap {
      display: flex;
      align-items: center;
      gap: 16px;
      padding-bottom: 10px;
    }

    .kop-logo {
      width: 78px;
      height: 78px;
      object-fit: contain;
      flex-shrink: 0;
    }

    .kop-text {
      flex: 1;
      text-align: center;
      color: #157347;
      line-height: 1.3;
    }

    .kop-title {
      font-size: 18px;
      font-weight: 800;
      letter-spacing: 0.3px;
    }

    .kop-subtitle {
      font-size: 15px;
      font-weight: 700;
      margin-bottom: 4px;
    }

    .kop-addr {
      font-size: 10.5px;
      font-weight: 600;
    }

    .kop-divider {
      border-top: 3px solid #157347;
      border-bottom: 1px solid #157347;
      height: 5px;
      margin-bottom: 16px;
    }

    .slip-heading {
      text-align: center;
      font-size: 16px;
      font-weight: 700;
      letter-spacing: 0.5px;
      margin-bottom: 14px;
    }

    .meta-table {
      width: 100%;
      margin-bottom: 10px;
      font-size: 12px;
    }

    .meta-table td {
      padding: 2px 4px;
      vertical-align: top;
    }

    .slip-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12px;
    }

    .slip-table th,
    .slip-table td {
      border: 1px solid #dee2e6;
      padding: 4px 8px;
    }

    .slip-table th {
      background-color: #f8f9fa;
      font-weight: 700;
    }

    .slip-table tr.section-row td {
      font-weight: 700;
      background-color: #fcfcfc;
    }

    .slip-table tr.total-row td {
      font-weight: 700;
      background-color: #f8f9fa;
    }

    .sign-block {
      margin-top: 28px;
      display: flex;
      justify-content: flex-end;
    }

    .sign-inner {
      width: 240px;
      text-align: center;
      font-size: 12px;
    }

    .sign-space {
      height: 64px;
    }

    @media print {
      body {
        background: #fff !important;
        margin: 0;
      }

      .no-print {
        display: none !important;
      }

      .slip-sheet {
        box-shadow: none;
        margin: 0;
        padding: 0;
        width: 100%;
        min-height: auto;
      }
    }
  </style>
</head>
<body>
  <div class="text-center pt-3 no-print">
    <button type="button" onclick="window.print()" class="btn btn-success btn-sm">
      Cetak / Simpan PDF
    </button>
    <button type="button" onclick="window.close()" class="btn btn-outline-secondary btn-sm ms-1">
      Tutup
    </button>
  </div>

  <div class="slip-sheet">
    {{-- KOP RESMI YAYASAN PENDIDIKAN IBNU SINA BATAM --}}
    <div class="kop-wrap">
      <img src="{{ asset('assets/img/logoyapista.png') }}" alt="Logo Yayasan" class="kop-logo">
      <div class="kop-text">
        <div class="kop-title">YAYASAN PENDIDIKAN IBNU SINA BATAM</div>
        <div class="kop-subtitle">AVICENNA EDUCATIONAL FOUNDATION</div>
        <div class="kop-addr">
          Jalan Teuku Umar, Kec. Lubuk Baja, Lubuk Baja Kota Telp. (0778) 48881714.<br>
          Email : yapista.ibnusina@gmail.com, Sekretariat Email : yapista@ibnusinabatam.com<br>
          KOTA BATAM – INDONESIA
        </div>
      </div>
    </div>
    <div class="kop-divider"></div>

    <div class="slip-heading">SLIP GAJI</div>

    {{-- IDENTITAS PEGAWAI --}}
    <table class="meta-table">
      <tr>
        <td style="width: 10%;">Nama</td>
        <td style="width: 2%;">:</td>
        <td style="width: 44%;">{{ mb_strtoupper($item->nama_pegawai) }}</td>
        <td style="width: 18%;">Jabfung Golongan</td>
        <td style="width: 2%;">:</td>
        <td style="width: 24%;">{{ $item->jabfung_golongan ?: '-' }}</td>
      </tr>
      <tr>
        <td>Jabatan</td>
        <td>:</td>
        <td>{{ $jabatanDisplay }}</td>
        <td>MKG</td>
        <td>:</td>
        <td>{{ $item->masa_kerja_tahun }}</td>
      </tr>
      <tr>
        <td></td>
        <td></td>
        <td></td>
        <td>Bulan</td>
        <td>:</td>
        <td>{{ $bulanLabel }}</td>
      </tr>
    </table>

    {{-- TABEL RINCIAN 1–17 SESUAI SLIP RESMI YAYASAN --}}
    <table class="slip-table">
      <thead>
        <tr>
          <th style="width: 6%;" class="text-center">No</th>
          <th style="width: 60%;">Keterangan</th>
          <th style="width: 34%;">Nominal</th>
        </tr>
      </thead>
      <tbody>
        <tr><td class="text-center">1</td><td>Gaji Pokok</td><td>{{ $rupiah($item->gaji_pokok) }}</td></tr>
        <tr><td class="text-center">2</td><td>Tunjangan Jabatan Struktural</td><td>{{ $rupiah($item->tunjangan_struktural) }}</td></tr>
        <tr><td class="text-center">3</td><td>Tunjangan Fungsional</td><td>{{ $rupiah($item->tunjangan_fungsional) }}</td></tr>
        <tr><td class="text-center">4</td><td>Tunjangan Transportasi</td><td>{{ $rupiah($item->tunjangan_transport) }}</td></tr>
        <tr><td class="text-center">5</td><td>Tunjangan Rumah</td><td>{{ $rupiah($item->tunjangan_rumah) }}</td></tr>

        <tr class="section-row"><td></td><td>Tunjangan Keluarga</td><td></td></tr>
        <tr><td class="text-center">6</td><td>Suami/Istri (10%)</td><td>{{ $rupiah($tunjPasangan) }}</td></tr>
        <tr><td class="text-center">7</td><td>Anak (2%)</td><td>{{ $rupiah($tunjAnak) }}</td></tr>

        <tr class="section-row"><td></td><td>Pendapatan Lain Lain</td><td></td></tr>
        <tr><td class="text-center">8</td><td>Insentif</td><td>{{ $rupiah($item->insentif) }}</td></tr>

        <tr class="section-row"><td></td><td>Potongan :</td><td></td></tr>
        <tr><td class="text-center">9</td><td>Iuran JHT</td><td>{{ $rupiah($item->iuran_jht) }}</td></tr>
        <tr><td class="text-center">10</td><td>Iuran Pensiun</td><td>{{ $rupiah($item->iuran_jp) }}</td></tr>
        <tr><td class="text-center">11</td><td>Iuran Kesehatan (1%)</td><td>{{ $rupiah($item->iuran_bpjs_kes) }}</td></tr>
        <tr><td class="text-center">12</td><td>Potongan Pengajian</td><td>{{ $rupiah($item->potongan_pengajian) }}</td></tr>
        <tr><td class="text-center">13</td><td>Potongan Kegiatan</td><td>{{ $rupiah($item->potongan_kegiatan ?? 0) }}</td></tr>
        <tr><td class="text-center">14</td><td>Pajak PPH 21</td><td>{{ $rupiah($item->pph21) }}</td></tr>

        <tr class="section-row"><td></td><td>Potongan Lain Lain :</td><td></td></tr>
        <tr><td class="text-center">15</td><td>Potongan Pinjaman</td><td>{{ $rupiah($totalPinjaman) }}</td></tr>
        <tr><td class="text-center">16</td><td>Zakat / Infaq</td><td>{{ $rupiah($item->potongan_infaq) }}</td></tr>
        <tr><td class="text-center">17</td><td>Sumbangan</td><td>{{ $rupiah($item->potongan_sumbangan ?? 0) }}</td></tr>
        <tr><td class="text-center">18</td><td>Potongan Lainnya</td><td>{{ $rupiah($item->potongan_lainnya) }}</td></tr>
        <tr><td class="text-center">19</td><td>Potongan Kehadiran</td><td>{{ $rupiah($item->potongan_kehadiran) }}</td></tr>

        <tr class="total-row">
          <td></td>
          <td>Total Gaji Setelah Pajak</td>
          <td>{{ $rupiah($item->take_home_pay) }}</td>
        </tr>
      </tbody>
    </table>

    {{-- TANDA TANGAN YAYASAN & QR VERIFIKASI --}}
    @php
      $slipToken = $item->ensureVerificationToken();
      $slipVerifyUrl = route('dokumen.verify', ['type' => 'slip', 'token' => $slipToken]);
      $slipVerifyCode = 'SLIP-'.strtoupper(substr($slipToken, 0, 10));
    @endphp
    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 20px; gap: 16px;">
      <div style="display: flex; align-items: center; gap: 8px; border: 0.5pt solid #cbd5e1; border-radius: 4px; padding: 6px 8px; max-width: 245px;">
        <div id="slipQrBox" data-qr-url="{{ $slipVerifyUrl }}" style="width: 58px; height: 58px; flex-shrink: 0;"></div>
        <div style="font-size: 7.5pt; line-height: 1.3; color: #334155;">
          <div style="font-weight: 700; color: #0f172a;">Verifikasi Dokumen</div>
          <div>Pindai QR untuk cek keaslian slip resmi SIUISKU.</div>
          <div style="font-family: monospace; font-weight: 700; margin-top: 2px;">{{ $slipVerifyCode }}</div>
        </div>
      </div>

      <div class="sign-block" style="margin-top: 0;">
        <div class="sign-inner">
          <div>Batam, {{ $tanggalSlip }}</div>
          @if ($jabatanPenandatangan)
            <div>{{ $jabatanPenandatangan }}</div>
          @endif
          <div class="sign-space d-flex align-items-center justify-content-center">
            @if ($ttdUrl)
              <img src="{{ $ttdUrl }}" alt="TTD {{ $penandatangan }}" style="max-height: 60px; max-width: 180px; object-fit: contain;">
            @endif
          </div>
          <div class="fw-bold">{{ $penandatangan }}</div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
  <script>
    (function () {
      var box = document.getElementById('slipQrBox');
      if (!box || typeof qrcode === 'undefined') return;
      var url = box.getAttribute('data-qr-url');
      if (!url) return;
      var qr = qrcode(0, 'M');
      qr.addData(url);
      qr.make();
      box.innerHTML = qr.createSvgTag({ cellSize: 2, margin: 0, scalable: true });
      var svg = box.querySelector('svg');
      if (svg) {
        svg.style.width = '58px';
        svg.style.height = '58px';
        svg.style.display = 'block';
      }
    })();
  </script>
</body>
</html>
