<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ganti Password Wajib — SIUISKU</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body {
      min-height: 100vh;
      background: #f1f5f9;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }
    .fp-card {
      width: 100%;
      max-width: 440px;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
      overflow: hidden;
    }
    .fp-header {
      padding: 22px 24px 16px;
      border-bottom: 1px solid #e2e8f0;
      background: #f8fafc;
    }
    .fp-body {
      padding: 22px 24px 24px;
    }
  </style>
</head>
<body>
  <div class="fp-card">
    <div class="fp-header">
      <div class="d-flex align-items-center gap-2 mb-1">
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Keamanan Akun</span>
      </div>
      <h5 class="fw-bold mb-1 text-dark">Wajib Ganti Password Baru</h5>
      <p class="small text-muted mb-0">
        Halo <strong>{{ $user->name }}</strong>, akun Anda masih menggunakan password default atau baru saja direset. Buat password baru minimal 8 karakter untuk melindungi data pribadi dan slip gaji Anda.
      </p>
    </div>

    <div class="fp-body">
      @if ($errors->any())
        <div class="alert alert-danger py-2 small">
          <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form action="{{ route('password.force.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="mb-3">
          <label for="newPwd" class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
          <div class="input-group">
            <input type="password" id="newPwd" name="password" class="form-control" minlength="8" required autofocus autocomplete="new-password" placeholder="Minimal 8 karakter">
            <button type="button" class="btn btn-outline-secondary" onclick="toggleVis('newPwd', this)"><i class="bi bi-eye"></i></button>
          </div>
        </div>

        <div class="mb-4">
          <label for="confirmPwd" class="form-label small fw-semibold">Ulangi Password Baru <span class="text-danger">*</span></label>
          <div class="input-group">
            <input type="password" id="confirmPwd" name="password_confirmation" class="form-control" minlength="8" required autocomplete="new-password" placeholder="Ketik ulang password baru">
            <button type="button" class="btn btn-outline-secondary" onclick="toggleVis('confirmPwd', this)"><i class="bi bi-eye"></i></button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 fw-semibold py-2 mb-2">
          <i class="bi bi-shield-check me-1"></i>Simpan Password &amp; Lanjutkan
        </button>
      </form>

      <div class="text-center mt-2">
        <a href="{{ route('logout') }}" class="btn btn-link btn-sm text-muted text-decoration-none">Keluar (Logout)</a>
      </div>
    </div>
  </div>

  <script>
    function toggleVis(id, btn) {
      const inp = document.getElementById(id);
      if (!inp) return;
      const isPwd = inp.type === 'password';
      inp.type = isPwd ? 'text' : 'password';
      btn.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    }
  </script>
</body>
</html>
