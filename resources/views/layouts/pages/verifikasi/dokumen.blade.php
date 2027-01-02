<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $valid ? 'Verifikasi Dokumen Sah — SIUISKU' : 'Dokumen Tidak Ditemukan — SIUISKU' }}</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/img/logouis.png') }}">
  <link rel="stylesheet" href="{{ asset('assets/bootstrap-5.3.3/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    body {
      background: #f1f5f9;
      color: #0f172a;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
      min-height: 100vh;
      padding: 28px 14px 48px;
    }
    .verify-shell {
      max-width: 680px;
      margin: 0 auto;
    }
    .verify-card {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
    }
    .verify-header {
      background: #0f172a;
      color: #ffffff;
      padding: 20px 24px;
      display: flex;
      align-items: center;
      gap: 14px;
      border-bottom: 3px solid #16a34a;
    }
    .verify-header img {
      width: 48px;
      height: 48px;
      object-fit: contain;
      background: #ffffff;
      border-radius: 8px;
      padding: 4px;
    }
    .verify-status-banner {
      padding: 16px 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      border-bottom: 1px solid #e2e8f0;
    }
    .verify-status-banner.is-valid {
      background: #f0fdf4;
      color: #14532d;
    }
    .verify-status-banner.is-pending {
      background: #eff6ff;
      color: #1e3a8a;
    }
    .verify-status-banner.is-invalid {
      background: #fef2f2;
      color: #7f1d1d;
    }
    .meta-grid {
      width: 100%;
      border-collapse: collapse;
    }
    .meta-grid th, .meta-grid td {
      padding: 10px 0;
      border-bottom: 1px solid #f1f5f9;
      font-size: 0.92rem;
      vertical-align: top;
    }
    .meta-grid th {
      width: 38%;
      color: #475569;
      font-weight: 600;
    }
    .meta-grid td {
      color: #0f172a;
      font-weight: 500;
    }
    .signer-row {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      padding: 10px 12px;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      margin-bottom: 8px;
      background: #f8fafc;
    }
    .signer-row.is-done {
      border-color: #bbf7d0;
      background: #f0fdf4;
    }
    .code-chip {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 0.82rem;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 6px;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      color: #0f172a;
    }
  </style>
</head>
<body>
  <div class="verify-shell">
    <div class="verify-card">
      <div class="verify-header">
        <img src="{{ asset('assets/images/logo-yayasan-uis.jpg') }}" alt="Logo Yayasan Ibnu Sina">
        <div>
          <div class="fw-bold" style="font-size: 0.98rem; letter-spacing: 0.2px;">YAYASAN PENDIDIKAN IBNU SINA BATAM</div>
          <div class="small" style="color: #cbd5e1;">Sistem Verifikasi Keaslian Dokumen Digital — SIUISKU</div>
        </div>
      </div>

      @if ($valid)
        @php
          $bannerClass = $statusRejected ? 'is-invalid' : ($statusApproved ? 'is-valid' : 'is-pending');
          $bannerIcon = $statusRejected ? 'bi-x-octagon-fill text-danger' : ($statusApproved ? 'bi-patch-check-fill text-success' : 'bi-hourglass-split text-primary');
        @endphp
        <div class="verify-status-banner {{ $bannerClass }}">
          <div class="d-flex align-items-center gap-2">
            <i class="bi {{ $bannerIcon }} fs-4"></i>
            <div>
              <div class="fw-bold" style="font-size: 0.95rem;">DOKUMEN TERDAFTAR DI SISTEM RESMI</div>
              <div class="small">Status: <strong>{{ $statusLabel }}</strong></div>
            </div>
          </div>
          <span class="code-chip">{{ $code }}</span>
        </div>

        <div class="p-4">
          <div class="text-uppercase small fw-bold text-muted mb-2" style="letter-spacing: 0.5px;">{{ $docTitle }}</div>
          <table class="meta-grid mb-4">
            @foreach ($metadata as $label => $val)
              <tr>
                <th>{{ $label }}</th>
                <td>{{ $val }}</td>
              </tr>
            @endforeach
          </table>

          @if (! empty($signers))
            <div class="text-uppercase small fw-bold text-muted mb-2" style="letter-spacing: 0.5px;">Jejak Tanda Tangan &amp; Persetujuan Digital</div>
            <div class="mb-3">
              @foreach ($signers as $s)
                <div class="signer-row {{ $s['done'] ? 'is-done' : '' }}">
                  <div>
                    <div class="fw-semibold" style="font-size: 0.9rem;">{{ $s['peran'] }}</div>
                    <div class="small text-muted">{{ $s['nama'] }}</div>
                  </div>
                  <div class="text-end">
                    <span class="badge {{ $s['done'] ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $s['status'] }}</span>
                    @if (! empty($s['waktu']))
                      <div class="text-muted mt-1" style="font-size: 0.75rem;">{{ $s['waktu'] }}</div>
                    @endif
                  </div>
                </div>
              @endforeach
            </div>
          @endif

          @if (! empty($privacyNote))
            <div class="alert alert-light border small text-muted mb-3">
              <i class="bi bi-shield-lock me-1 text-primary"></i>{{ $privacyNote }}
            </div>
          @endif

          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 border-top small text-muted">
            <span><i class="bi bi-clock me-1"></i>Diverifikasi pada: {{ $verifiedAt }}</span>
            <span>siuisku.uisbatam.com</span>
          </div>
        </div>
      @else
        <div class="verify-status-banner is-invalid">
          <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-octagon-fill text-danger fs-4"></i>
            <div>
              <div class="fw-bold" style="font-size: 0.95rem;">DOKUMEN TIDAK DITEMUKAN / TIDAK VALID</div>
              <div class="small">Kode verifikasi tidak cocok dengan arsip resmi SIUISKU.</div>
            </div>
          </div>
        </div>
        <div class="p-4 text-center">
          <p class="text-muted small mb-3">
            Pastikan Anda memindai QR Code yang tercetak pada dokumen resmi dari sistem kepegawaian
            <strong>Universitas Ibnu Sina Batam</strong>. Jika Anda menduga adanya pemalsuan dokumen,
            silakan hubungi Bagian SDM / Kepegawaian.
          </p>
          <a href="{{ url('/') }}" class="btn btn-outline-dark btn-sm">Ke Halaman Login SIUISKU</a>
        </div>
      @endif
    </div>
  </div>
</body>
</html>
