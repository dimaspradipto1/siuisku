<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $judulFormulir }} — {{ $pemohonNama }}</title>
  <style>
    @page {
      size: A4 portrait;
      margin: 15mm 15mm 15mm 15mm;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      padding: 24px 16px 48px;
      background: #e2e8f0;
      font-family: Arial, Helvetica, sans-serif;
      color: #000000;
      font-size: 10.5pt;
      line-height: 1.48;
    }

    .print-toolbar {
      max-width: 210mm;
      margin: 0 auto 14px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      padding: 10px 14px;
      font-family: system-ui, -apple-system, sans-serif;
      font-size: 13px;
    }

    .print-toolbar .btn {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border-radius: 7px;
      font-size: 12.5px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      border: 1px solid transparent;
    }

    .btn-primary-print {
      background: #1e3a8a;
      color: #ffffff;
    }

    .btn-secondary-print {
      background: #f8fafc;
      color: #334155;
      border-color: #cbd5e1 !important;
    }

    .a4-sheet {
      width: 210mm;
      min-height: 297mm;
      margin: 0 auto;
      background: #ffffff;
      padding: 15mm 15mm 15mm 15mm;
      box-shadow: 0 8px 28px rgba(15, 23, 42, 0.14);
      position: relative;
    }

    /* Kop Surat Resmi Yayasan Pendidikan Ibnu Sina Batam */
    .kop-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 5px;
    }

    .kop-logo-cell {
      width: 96px;
      vertical-align: middle;
      text-align: left;
      padding-right: 10px;
    }

    .kop-logo {
      width: 90px;
      height: 90px;
      object-fit: contain;
    }

    .kop-text-cell {
      text-align: center;
      vertical-align: middle;
      color: #14532d;
      line-height: 1.25;
    }

    .kop-yayasan {
      font-size: 17.5pt;
      font-weight: 700;
      letter-spacing: 0.25px;
      text-transform: uppercase;
    }

    .kop-english {
      font-size: 12.5pt;
      font-weight: 700;
      letter-spacing: 0.2px;
      text-transform: uppercase;
      margin-top: 2px;
    }

    .kop-address {
      font-size: 9.5pt;
      color: #14532d;
      margin-top: 3px;
    }

    .kop-divider {
      border-top: 2.5px solid #15803d;
      border-bottom: 1px solid #15803d;
      height: 4px;
      margin: 5px 0 14px;
    }

    .doc-title {
      text-align: center;
      font-size: 11.5pt;
      font-weight: 700;
      text-decoration: underline;
      margin: 0 0 18px;
    }

    .section-lead {
      margin: 12px 0 5px;
    }

    .info-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 8px;
    }

    .info-table td {
      vertical-align: top;
      padding: 3px 0;
    }

    .info-label {
      width: 160px;
      padding-right: 6px;
    }

    .info-colon {
      width: 16px;
      text-align: center;
    }

    .info-value {
      white-space: pre-line;
    }

    .closing-paragraph {
      margin: 14px 0 24px;
      text-align: left;
    }

    .date-row {
      text-align: right;
      margin-bottom: 6px;
    }

    .mengetahui-row {
      display: flex;
      align-items: flex-end;
      gap: 5px;
      min-height: 30px;
      margin-bottom: 3px;
    }

    .mengetahui-sig-wrap {
      display: inline-flex;
      align-items: flex-end;
      gap: 5px;
    }

    .mengetahui-sig-img {
      height: 26px;
      max-width: 75px;
      object-fit: contain;
      filter: contrast(1.6) brightness(0.75) drop-shadow(0 0 0.35px #000);
    }

    .mengetahui-date {
      font-size: 9.5pt;
      font-weight: 700;
      font-style: normal;
      color: #000000;
      line-height: 1.1;
    }

    .sig-table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
      margin-top: 2px;
    }

    .sig-table td {
      border: 0.5pt solid #333333;
      vertical-align: top;
      padding: 10px 8px 9px;
      text-align: center;
      width: 33.3333%;
    }

    .sig-role {
      font-weight: 400;
      font-size: 10.5pt;
      min-height: 26px;
      display: flex;
      align-items: flex-start;
      justify-content: center;
    }

    .sig-canvas-box {
      height: 82px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 6px 0;
    }

    .sig-img {
      max-height: 76px;
      max-width: 100%;
      object-fit: contain;
      filter: contrast(1.5) brightness(0.8) drop-shadow(0 0 0.35px #000);
    }

    .sig-placeholder {
      font-size: 8.5pt;
      color: #64748b;
      font-style: italic;
    }

    .sig-name {
      font-weight: 400;
      font-size: 9.5pt;
      text-decoration: underline;
      line-height: 1.3;
      text-align: left;
      margin-top: 4px;
      white-space: nowrap;
      letter-spacing: -0.1px;
    }

    .sig-id {
      font-weight: 400;
      font-size: 9.5pt;
      text-align: left;
      line-height: 1.3;
      white-space: nowrap;
    }

    .tembusan-block {
      margin-top: 18px;
      font-size: 8.5pt;
      line-height: 1.4;
    }

    .tembusan-title {
      text-decoration: underline;
      margin-bottom: 2px;
    }

    .tembusan-block ol {
      margin: 2px 0 0 18px;
      padding: 0;
    }

    @media screen and (max-width: 820px) {
      body {
        padding: 12px 10px 32px;
      }
      .print-toolbar {
        flex-direction: column;
        align-items: stretch;
      }
      .print-toolbar > div:last-child {
        width: 100%;
      }
      .print-toolbar .btn {
        flex: 1;
        justify-content: center;
      }
      .a4-scroll-wrap {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
      }
    }

    @media print {
      body {
        background: #ffffff;
        padding: 0;
      }
      .print-toolbar {
        display: none !important;
      }
      .a4-sheet {
        width: auto;
        min-height: auto;
        margin: 0;
        padding: 0;
        box-shadow: none;
      }
    }
  </style>
</head>
<body>
  <div class="print-toolbar">
    <div>
      <strong>{{ $judulFormulir }}</strong>
      <span style="color:#64748b;">• Status: {{ $record->statusLabel() }}</span>
    </div>
    <div style="display:flex; flex-wrap:wrap; gap:8px;">
      @if (! empty($canEditSigners))
        <button type="button" class="btn btn-secondary-print" id="btnToggleSignerPanel">Ubah Penandatangan</button>
      @endif
      <button type="button" class="btn btn-primary-print" onclick="window.print()">Cetak / Simpan PDF</button>
      <button type="button" class="btn btn-secondary-print" onclick="window.close(); history.back();">Kembali</button>
    </div>
  </div>

  @if (! empty($canEditSigners))
    <div id="signerEditorPanel" class="print-toolbar" style="display:none; flex-direction:column; align-items:stretch;">
      @if (session('success'))
        <div style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:6px 10px; border-radius:6px; font-size:12px;">{{ session('success') }}</div>
      @endif
      <form action="{{ route('surat.cuti-izin.update-signers', ['tipe' => $tipe, 'id' => $record->id]) }}" method="POST" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:12px; width:100%;">
        @csrf
        @method('PATCH')
        <div style="border:1px solid #e2e8f0; border-radius:8px; padding:10px; background:#f8fafc;">
          <div style="font-weight:700; font-size:11.5px; color:#1e3a8a; margin-bottom:6px;">KOLOM TENGAH (ATASAN / KEPALA UNIT)</div>
          <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:3px;">Pejabat</label>
          <select name="atasan_user_id" id="editSuratAtasanSel" style="width:100%; padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; margin-bottom:8px;">
            <option value="">-- Otomatis sesuai OTK --</option>
            @foreach ($signerOptions as $opt)
              <option value="{{ $opt['id'] }}" data-jabatan="{{ $opt['jabatan'] }}" @selected((int) ($atasanUserId ?? 0) === (int) $opt['id'])>
                {{ $opt['nama'] }} ({{ $opt['jabatan'] }})
              </option>
            @endforeach
          </select>
          <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:3px;">Judul Jabatan di Kotak</label>
          <input type="text" name="atasan_jabatan_label" id="editSuratAtasanJab" value="{{ $atasanJabatan }}" style="width:100%; padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;" placeholder="Contoh: Kepala LPTI / Plt. Kepala ...">
        </div>

        <div style="border:1px solid #e2e8f0; border-radius:8px; padding:10px; background:#f8fafc;">
          <div style="font-weight:700; font-size:11.5px; color:#1e3a8a; margin-bottom:6px;">KOLOM KANAN (WAKIL REKTOR II / PIMPINAN)</div>
          <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:3px;">Pejabat</label>
          <select name="wr2_user_id" id="editSuratWr2Sel" style="width:100%; padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; margin-bottom:8px;">
            <option value="">-- Otomatis Wakil Rektor II --</option>
            @foreach ($signerOptions as $opt)
              <option value="{{ $opt['id'] }}" data-jabatan="{{ $opt['jabatan'] }}" @selected((int) ($wr2UserId ?? 0) === (int) $opt['id'])>
                {{ $opt['nama'] }} ({{ $opt['jabatan'] }})
              </option>
            @endforeach
          </select>
          <label style="display:block; font-size:11.5px; font-weight:600; margin-bottom:3px;">Judul Jabatan di Kotak</label>
          <input type="text" name="wr2_jabatan_label" id="editSuratWr2Jab" value="{{ $wr2Jabatan ?? 'Wakil Rektor II' }}" style="width:100%; padding:6px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px;" placeholder="Contoh: Wakil Rektor II / Rektor">
        </div>

        <div style="grid-column: 1 / -1; display:flex; justify-content:flex-end; gap:8px;">
          <button type="button" class="btn btn-secondary-print" onclick="document.getElementById('signerEditorPanel').style.display='none';">Batal</button>
          <button type="submit" class="btn btn-primary-print">Simpan Perubahan Penandatangan</button>
        </div>
      </form>
    </div>
  @endif

  <div class="a4-scroll-wrap">
  <div class="a4-sheet">
    <!-- Kop Surat Resmi -->
    <table class="kop-table">
      <tr>
        <td class="kop-logo-cell">
          @if (file_exists(public_path('assets/images/logo-yayasan-uis.jpg')))
            <img src="{{ asset('assets/images/logo-yayasan-uis.jpg') }}" alt="Logo Yayasan Pendidikan Ibnu Sina Batam" class="kop-logo">
          @endif
        </td>
        <td class="kop-text-cell">
          <div class="kop-yayasan">YAYASAN PENDIDIKAN IBNU SINA BATAM</div>
          <div class="kop-english">AVICENNA EDUCATIONAL FOUNDATION</div>
          <div class="kop-address">
            Jalan Teuku Umar, Kec. Lubuk Baja, Kota Batam Telp. (0778) 4881714,<br>
            Email : yapista.ibnusina@gmail.com, Sekretariat Email : yapista@ibnusinabatam.com<br>
            KOTA BATAM – INDONESIA
          </div>
        </td>
      </tr>
    </table>
    <div class="kop-divider"></div>

    <h1 class="doc-title">{{ $judulFormulir }}</h1>

    <div class="section-lead">Yang Bertanda Tangan di bawah ini :</div>
    <table class="info-table">
      <tr>
        <td class="info-label">Nama</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $pemohonNama }}</td>
      </tr>
      <tr>
        <td class="info-label">Jabatan</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $pemohonJabatan }}</td>
      </tr>
      <tr>
        <td class="info-label">Alamat</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $pemohonAlamat }}</td>
      </tr>
    </table>

    <div class="section-lead">Mengambil {{ $tipe === 'cuti' ? 'Cuti' : 'Izin' }} Terhitung</div>
    <table class="info-table">
      <tr>
        <td class="info-label">Mulai Tanggal</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $rentangTanggal }}</td>
      </tr>
      <tr>
        <td class="info-label">Selama</td>
        <td class="info-colon">:</td>
        <td class="info-value">({{ $lamaHari }}) Hari Kerja</td>
      </tr>
      <tr>
        <td class="info-label">Keperluan {{ $tipe === 'cuti' ? 'Cuti' : 'Izin' }}</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $keperluan }}</td>
      </tr>
      <tr>
        <td class="info-label">Alamat Tujuan</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $alamatTujuan }}</td>
      </tr>
      <tr>
        <td class="info-label">No. HP selama {{ $tipe === 'cuti' ? 'cuti' : 'izin' }}</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $noHpSelama }}</td>
      </tr>
    </table>

    <div class="section-lead">Selama {{ $tipe === 'cuti' ? 'Cuti' : 'Izin' }} tugas diserahkan kepada :</div>
    <table class="info-table">
      <tr>
        <td class="info-label">Nama</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $penggantiNama }}</td>
      </tr>
      <tr>
        <td class="info-label">Jabatan</td>
        <td class="info-colon">:</td>
        <td class="info-value">{{ $penggantiJabatan }}</td>
      </tr>
    </table>

    <p class="closing-paragraph">
      Demikianlah permohonan {{ $tipe === 'cuti' ? 'cuti' : 'izin' }} ini saya ajukan, atas perhatiannya saya ucapkan terima kasih.
    </p>

    <div class="date-row">Batam, {{ $tanggalSurat }}</div>

    <!-- Mengetahui (Paraf / TTD Digital HRD/SDM + Tanggal) -->
    <div class="mengetahui-row">
      <span>Mengetahui,</span>
      @if ($ttdSdm)
        <span class="mengetahui-sig-wrap">
          <img src="{{ $ttdSdm }}" alt="Paraf SDM / HRD" class="mengetahui-sig-img">
          @if ($sdmTanggal)
            <span class="mengetahui-date">{{ $sdmTanggal }}</span>
          @endif
        </span>
      @elseif ($sdmTanggal)
        <span class="mengetahui-date">(Diverifikasi SDM — {{ $sdmTanggal }})</span>
      @endif
    </div>

    <!-- Tabel 3 Kolom Tanda Tangan Digital -->
    <table class="sig-table">
      <tr>
        <td>
          <div class="sig-role">Hormat Saya</div>
          <div class="sig-canvas-box">
            @if ($ttdPemohon)
              <img src="{{ $ttdPemohon }}" alt="TTD Pemohon" class="sig-img">
            @else
              <span class="sig-placeholder">(Belum ditandatangani)</span>
            @endif
          </div>
          <div class="sig-name">{{ $pemohonNama }}</div>
          <div class="sig-id">{{ $pemohonIdLabel }}</div>
        </td>
        <td>
          <div class="sig-role">{{ $atasanJabatan }}</div>
          <div class="sig-canvas-box">
            @if ($ttdAtasan)
              <img src="{{ $ttdAtasan }}" alt="TTD Atasan" class="sig-img">
            @else
              <span class="sig-placeholder">(Menunggu ACC Atasan)</span>
            @endif
          </div>
          <div class="sig-name">{{ $atasanNama }}</div>
          <div class="sig-id">{{ $atasanIdLabel }}</div>
        </td>
        <td>
          <div class="sig-role">{{ $wr2Jabatan ?? 'Wakil Rektor II' }}</div>
          <div class="sig-canvas-box">
            @if ($ttdWr2)
              <img src="{{ $ttdWr2 }}" alt="TTD Wakil Rektor II" class="sig-img">
            @else
              <span class="sig-placeholder">(Menunggu ACC WR II)</span>
            @endif
          </div>
          <div class="sig-name">{{ $wr2Nama }}</div>
          <div class="sig-id">{{ $wr2IdLabel }}</div>
        </td>
      </tr>
    </table>

    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-top: 16px;">
      <div class="tembusan-block" style="margin-top: 0;">
        <div class="tembusan-title">Tembusan :</div>
        <ol>
          <li>Yayasan Pendidikan Ibnu Sina Batam</li>
          <li>Rektor Universitas Ibnu Sina</li>
          <li>Dekan Universitas Ibnu Sina</li>
          <li>SDM / Kepegawaian UIS</li>
          <li>Arsip</li>
        </ol>
      </div>

      @if (! empty($verificationUrl))
        <div style="display: flex; align-items: center; gap: 8px; border: 0.5pt solid #cbd5e1; border-radius: 4px; padding: 5px 8px; max-width: 245px;">
          <div id="suratQrBox" data-qr-url="{{ $verificationUrl }}" style="width: 56px; height: 56px; flex-shrink: 0;"></div>
          <div style="font-size: 7pt; line-height: 1.3; color: #334155;">
            <div style="font-weight: 700; color: #0f172a;">Verifikasi Digital</div>
            <div>Pindai QR untuk validasi keaslian dokumen resmi SIUISKU.</div>
            <div style="font-family: monospace; font-weight: 700; margin-top: 2px;">{{ $verificationCode ?? '' }}</div>
          </div>
        </div>
      @endif
    </div>
  </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const qrBox = document.getElementById('suratQrBox');
      if (qrBox && typeof qrcode !== 'undefined') {
        const url = qrBox.getAttribute('data-qr-url');
        if (url) {
          const qr = qrcode(0, 'M');
          qr.addData(url);
          qr.make();
          qrBox.innerHTML = qr.createSvgTag({ cellSize: 2, margin: 0, scalable: true });
          const svg = qrBox.querySelector('svg');
          if (svg) {
            svg.style.width = '56px';
            svg.style.height = '56px';
            svg.style.display = 'block';
          }
        }
      }
      document.getElementById('btnToggleSignerPanel')?.addEventListener('click', function () {
        const panel = document.getElementById('signerEditorPanel');
        if (panel) panel.style.display = panel.style.display === 'none' ? 'flex' : 'none';
      });
      document.getElementById('editSuratAtasanSel')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const jab = opt ? (opt.getAttribute('data-jabatan') || '') : '';
        if (jab) document.getElementById('editSuratAtasanJab').value = jab;
      });
      document.getElementById('editSuratWr2Sel')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const jab = opt ? (opt.getAttribute('data-jabatan') || '') : '';
        if (jab) document.getElementById('editSuratWr2Jab').value = jab;
      });

      document.querySelectorAll('.sig-name').forEach(function (el) {
        const cell = el.closest('td');
        if (!cell) return;
        const maxW = cell.clientWidth - 12;
        let size = parseFloat(window.getComputedStyle(el).fontSize) || 11.5;
        while (el.scrollWidth > maxW && size > 8) {
          size -= 0.4;
          el.style.fontSize = size.toFixed(1) + 'px';
        }
      });

      // Auto-crop whitespace transparan pada gambar TTD/paraf lama agar tampil besar, tebal, dan rapat
      document.querySelectorAll('.mengetahui-sig-img, .sig-img').forEach(function (imgEl) {
        if (!imgEl.src || !imgEl.src.startsWith('data:image/')) return;
        const processImg = function () {
          try {
            const w = imgEl.naturalWidth;
            const h = imgEl.naturalHeight;
            if (!w || !h) return;
            const c = document.createElement('canvas');
            c.width = w;
            c.height = h;
            const cx = c.getContext('2d');
            cx.drawImage(imgEl, 0, 0);
            const data = cx.getImageData(0, 0, w, h).data;
            let minX = w, minY = h, maxX = 0, maxY = 0, found = false;
            for (let y = 0; y < h; y++) {
              const rowOff = y * w * 4;
              for (let x = 0; x < w; x++) {
                if (data[rowOff + x * 4 + 3] > 10) {
                  if (x < minX) minX = x;
                  if (x > maxX) maxX = x;
                  if (y < minY) minY = y;
                  if (y > maxY) maxY = y;
                  found = true;
                }
              }
            }
            if (!found) return;
            const pad = 6;
            const sx = Math.max(0, minX - pad);
            const sy = Math.max(0, minY - pad);
            const sw = Math.min(w - sx, (maxX - minX) + pad * 2);
            const sh = Math.min(h - sy, (maxY - minY) + pad * 2);
            if (sw >= w * 0.9 && sh >= h * 0.9) return;
            const out = document.createElement('canvas');
            out.width = sw;
            out.height = sh;
            out.getContext('2d').drawImage(c, sx, sy, sw, sh, 0, 0, sw, sh);
            imgEl.src = out.toDataURL('image/png');
          } catch (_) {}
        };
        if (imgEl.complete) processImg();
        else imgEl.addEventListener('load', processImg, { once: true });
      });
    });
  </script>
</body>
</html>
