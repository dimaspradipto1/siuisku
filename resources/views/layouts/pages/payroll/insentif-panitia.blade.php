@extends('layouts.dashboard.template')

@section('content')
  <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
      <h1 class="page-title">Insentif Panitia</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Beranda</a></li>
          <li class="breadcrumb-item">Payroll</li>
          <li class="breadcrumb-item active">Insentif Panitia</li>
        </ol>
      </nav>
    </div>
    @if ($canManage)
      <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addInsentifModal">
        <i class="bi bi-plus-circle me-1"></i>Input Insentif Panitia
      </button>
    @endif
  </div>

  @if (session('success'))
    <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
      <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
      <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif
  @if ($errors->any())
    <div class="alert alert-danger py-2 small">
      <ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <div class="row g-3 mb-3">
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-primary">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Total Transaksi</div>
          <div class="fs-5 fw-bold text-primary">{{ number_format($summary['count'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-info">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Total Insentif Bruto</div>
          <div class="fs-6 fw-bold text-info">Rp {{ number_format($summary['total_bruto'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-warning">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Potongan Pinjaman (≤ 50%)</div>
          <div class="fs-6 fw-bold text-warning">Rp {{ number_format($summary['total_potongan'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
    <div class="col-md-3 col-6">
      <div class="card h-100 border-start border-4 border-success">
        <div class="card-body py-2 px-3">
          <div class="small text-muted">Total Bersih Diterima</div>
          <div class="fs-6 fw-bold text-success">Rp {{ number_format($summary['total_bersih'], 0, ',', '.') }}</div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div class="small text-muted">
        <i class="bi bi-info-circle me-1"></i>Jika pegawai memiliki pinjaman aktif dengan opsi <strong>Potong Insentif Panitia</strong>, pencairan otomatis memotong maksimal <strong>50%</strong> dari nominal bruto dan mencatat ke riwayat pembayaran pinjaman.
      </div>
      <form method="GET" action="{{ route('insentif-panitia.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
        <select name="periode" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
          <option value="">Semua Periode</option>
          @foreach ($availablePeriodes as $p)
            <option value="{{ $p }}" @selected($periode === $p)>{{ $p }}</option>
          @endforeach
        </select>
        <select name="status" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
          <option value="">Semua Status</option>
          <option value="dicairkan" @selected($status === 'dicairkan')>Dicairkan</option>
          <option value="draft" @selected($status === 'draft')>Draft</option>
        </select>
        <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm" style="width:180px;" placeholder="Cari pegawai / kegiatan...">
        <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-search"></i></button>
      </form>
    </div>

    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
          <thead class="table-light">
            <tr>
              <th>Tanggal / Periode</th>
              <th>Pegawai</th>
              <th>Kegiatan &amp; Jabatan Panitia</th>
              <th class="text-end">Insentif Bruto</th>
              <th class="text-end">Potongan Pinjaman</th>
              <th class="text-end">Bersih Diterima</th>
              <th>Status</th>
              @if ($canManage)<th class="text-end">Aksi</th>@endif
            </tr>
          </thead>
          <tbody>
            @forelse ($items as $item)
              <tr>
                <td>
                  <div class="fw-semibold">{{ $item->tanggal_cair?->format('d/m/Y') }}</div>
                  <div class="text-muted" style="font-size:11px;">{{ $item->periode_kode }}</div>
                </td>
                <td>
                  <div class="fw-semibold">{{ $item->pegawai?->nama_lengkap ?? $item->pegawai?->nama ?? '-' }}</div>
                  <div class="text-muted" style="font-size:11px;">{{ $item->pegawai?->nip }} • {{ $item->pegawai?->unitKerja?->nama ?? '-' }}</div>
                </td>
                <td>
                  <div class="fw-semibold">{{ $item->nama_kegiatan }}</div>
                  @if ($item->jabatan_panitia)
                    <div class="text-muted" style="font-size:11px;">{{ $item->jabatan_panitia }}</div>
                  @endif
                  @if ($item->catatan)
                    <div class="text-muted fst-italic" style="font-size:10.5px;">{{ $item->catatan }}</div>
                  @endif
                </td>
                <td class="text-end">Rp {{ number_format($item->nominal_bruto, 0, ',', '.') }}</td>
                <td class="text-end">
                  @if ($item->potongan_pinjaman > 0)
                    <div class="fw-semibold text-warning">- Rp {{ number_format($item->potongan_pinjaman, 0, ',', '.') }}</div>
                    <div class="text-muted" style="font-size:10.5px;">
                      {{ number_format($item->persen_potongan_pinjaman, 0) }}% • {{ $item->pinjamanPegawai?->jenisPinjaman?->nama ?? 'Pinjaman' }}
                    </div>
                  @else
                    <span class="text-muted">Rp 0</span>
                  @endif
                </td>
                <td class="text-end fw-bold text-success">Rp {{ number_format($item->nominal_bersih, 0, ',', '.') }}</td>
                <td>
                  @if ($item->status === 'dicairkan')
                    <span class="badge bg-success-subtle text-success">Dicairkan</span>
                  @else
                    <span class="badge bg-secondary-subtle text-secondary">Draft</span>
                  @endif
                </td>
                @if ($canManage)
                  <td class="text-end text-nowrap">
                    @if ($item->status === 'draft')
                      <form method="POST" action="{{ route('insentif-panitia.cairkan', $item) }}" class="d-inline" data-confirm="Cairkan insentif panitia ini? Jika pegawai memiliki pinjaman aktif (Potong Insentif), sistem otomatis memotong hingga 50%." data-confirm-title="Cairkan Insentif" data-confirm-btn="Ya, Cairkan" data-confirm-type="primary">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-success" title="Cairkan & Potong Pinjaman Otomatis">
                          <i class="bi bi-check2-circle"></i>
                        </button>
                      </form>
                    @endif
                    @if (! ($item->status === 'dicairkan' && $item->potongan_pinjaman > 0))
                      <form method="POST" action="{{ route('insentif-panitia.destroy', $item) }}" class="d-inline" data-confirm="Hapus data insentif panitia ini?" data-confirm-title="Hapus Insentif" data-confirm-btn="Ya, Hapus">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    @endif
                  </td>
                @endif
              </tr>
            @empty
              <tr>
                <td colspan="{{ $canManage ? 8 : 7 }}" class="text-center text-muted py-4">Belum ada data insentif panitia.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    @if ($items->hasPages())
      <div class="card-footer py-2">{{ $items->links() }}</div>
    @endif
  </div>

  @if ($canManage)
    <div class="modal fade" id="addInsentifModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header py-2">
            <h5 class="modal-title fs-6"><i class="bi bi-award me-1"></i>Input Insentif Panitia</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <form method="POST" action="{{ route('insentif-panitia.store') }}">
            @csrf
            <div class="modal-body">
              <div class="mb-2">
                <label class="form-label small fw-semibold">Pegawai <span class="text-danger">*</span></label>
                <select name="pegawai_id" id="insentifPegawaiSelect" class="form-select form-select-sm" required>
                  <option value="">-- Pilih Pegawai --</option>
                  @foreach ($pegawais as $p)
                    <option value="{{ $p->id }}">{{ $p->nip }} - {{ $p->nama_lengkap ?? $p->nama }}</option>
                  @endforeach
                </select>
              </div>

              <div id="insentifLoanAlert" class="alert alert-warning py-2 px-3 small d-none mb-2">
                <div class="fw-semibold"><i class="bi bi-exclamation-circle me-1"></i>Pegawai memiliki Pinjaman Aktif (Potong Insentif):</div>
                <div id="insentifLoanDetail" class="mt-1"></div>
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold">Nama Kegiatan / Panitia <span class="text-danger">*</span></label>
                  <input type="text" name="nama_kegiatan" class="form-control form-control-sm" placeholder="Contoh: Panitia Wisuda 2027" required>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold">Jabatan Panitia</label>
                  <input type="text" name="jabatan_panitia" class="form-control form-control-sm" placeholder="Contoh: Sekretaris / Anggota">
                </div>
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Tanggal Pencairan <span class="text-danger">*</span></label>
                  <input type="date" name="tanggal_cair" class="form-control form-control-sm" value="{{ now('Asia/Jakarta')->toDateString() }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                  <select name="status" id="insentifStatusSelect" class="form-select form-select-sm" required>
                    <option value="dicairkan" selected>Langsung Dicairkan (Potong Pinjaman Otomatis)</option>
                    <option value="draft">Simpan sebagai Draft</option>
                  </select>
                </div>
              </div>

              <div class="row g-2 mb-2">
                <div class="col-md-7">
                  <label class="form-label small fw-semibold">Nominal Insentif Bruto (Rp) <span class="text-danger">*</span></label>
                  <input type="number" name="nominal_bruto" id="insentifBrutoInput" class="form-control form-control-sm" min="1000" step="1000" placeholder="1000000" required>
                </div>
                <div class="col-md-5">
                  <label class="form-label small fw-semibold">Potong Pinjaman (%)</label>
                  <input type="number" name="persen_potongan_pinjaman" id="insentifPersenInput" class="form-control form-control-sm" min="0" max="50" step="1" value="50">
                  <div class="form-text" style="font-size:10.5px;">Maks. 50% (hanya berlaku jika ada pinjaman aktif).</div>
                </div>
              </div>

              <div class="p-2 rounded bg-light border small mb-2">
                <div class="d-flex justify-content-between">
                  <span>Estimasi Potongan Pinjaman:</span>
                  <strong class="text-warning" id="insentifSimPotongan">Rp 0</strong>
                </div>
                <div class="d-flex justify-content-between">
                  <span>Insentif Bersih Diterima Pegawai:</span>
                  <strong class="text-success" id="insentifSimBersih">Rp 0</strong>
                </div>
              </div>

              <div class="mb-0">
                <label class="form-label small fw-semibold">Catatan</label>
                <textarea name="catatan" rows="2" class="form-control form-control-sm" placeholder="Opsional (nomor SK panitia / keterangan)..."></textarea>
              </div>
            </div>
            <div class="modal-footer py-2">
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i>Simpan Insentif</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection

@push('script')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const activeLoans = @json($activeLoans);
  const pegEl = document.getElementById('insentifPegawaiSelect');
  const brutoEl = document.getElementById('insentifBrutoInput');
  const persenEl = document.getElementById('insentifPersenInput');
  const statusEl = document.getElementById('insentifStatusSelect');
  const alertBox = document.getElementById('insentifLoanAlert');
  const detailEl = document.getElementById('insentifLoanDetail');
  const simPot = document.getElementById('insentifSimPotongan');
  const simBersih = document.getElementById('insentifSimBersih');

  function updatePreview() {
    if (!pegEl || !brutoEl) return;
    const pegId = pegEl.value;
    const loan = activeLoans[pegId] || null;
    const bruto = Math.max(0, parseInt(brutoEl.value || '0', 10));
    const persen = Math.min(50, Math.max(0, parseFloat(persenEl?.value || '0')));
    const isDicairkan = !statusEl || statusEl.value === 'dicairkan';

    if (loan) {
      alertBox?.classList.remove('d-none');
      if (detailEl) {
        detailEl.innerHTML = `${loan.jenis} • Sisa: <strong>Rp ${loan.sisa.toLocaleString('id-ID')}</strong>` +
          (loan.denda > 0 ? ` + Denda: <strong class="text-danger">Rp ${loan.denda.toLocaleString('id-ID')}</strong>` : '');
      }
    } else {
      alertBox?.classList.add('d-none');
    }

    let potongan = 0;
    if (loan && isDicairkan && bruto > 0 && persen > 0) {
      potongan = Math.min(Math.round(bruto * (persen / 100)), loan.total_tagihan);
    }
    const bersih = Math.max(0, bruto - potongan);
    if (simPot) simPot.textContent = 'Rp ' + potongan.toLocaleString('id-ID');
    if (simBersih) simBersih.textContent = 'Rp ' + bersih.toLocaleString('id-ID');
  }

  [pegEl, brutoEl, persenEl, statusEl].forEach(el => {
    if (!el) return;
    el.addEventListener('input', updatePreview);
    el.addEventListener('change', updatePreview);
  });
  updatePreview();
});
</script>
@endpush
