@extends('layouts.dashboard.template')

@section('content')
  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h1 class="page-title">Penandatangan Slip Gaji</h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Referensi</span>
            <span class="breadcrumb-item">Payroll</span>
            <span class="breadcrumb-item active">Penandatangan Slip</span>
          </nav>
        </div>
        @if ($canCreate)
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addPenandatanganModal">
            <i class="fa-solid fa-plus me-1"></i>Tambah Penandatangan
          </button>
        @endif
      </div>

      @if (session('success'))<div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
      @if ($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

      <div class="card border-top border-success">
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-striped table-hover align-middle table-sm" style="font-size: 12px;">
              <thead class="table-light">
                <tr>
                  <th>Nama Penandatangan</th>
                  <th>Jabatan</th>
                  <th>Sumber Data</th>
                  <th class="text-center">Tanda Tangan (TTD)</th>
                  <th class="text-center">Default Slip</th>
                  <th>Status</th>
                  <th class="text-center">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($items as $item)
                  <tr>
                    <td class="fw-semibold">{{ $item->nama }}</td>
                    <td>{{ $item->jabatan ?: '-' }}</td>
                    <td>
                      @if ($item->pegawai)
                        <span class="badge bg-info-subtle text-info">Pegawai: {{ $item->pegawai->nama }}</span>
                      @elseif ($item->user)
                        <span class="badge bg-primary-subtle text-primary">Pengguna: {{ $item->user->name }}</span>
                      @else
                        <span class="badge bg-secondary-subtle text-secondary">Manual</span>
                      @endif
                    </td>
                    <td class="text-center">
                      @if ($item->ttd_path)
                        <img src="{{ route('penandatangan-slip.ttd', $item) }}" alt="TTD {{ $item->nama }}" style="max-height: 44px; max-width: 120px; object-fit: contain;">
                      @else
                        <span class="text-muted small">Belum diunggah (opsional)</span>
                      @endif
                    </td>
                    <td class="text-center">
                      @if ($item->is_default)
                        <span class="badge bg-success">Default Aktif</span>
                      @else
                        <span class="text-muted">-</span>
                      @endif
                    </td>
                    <td><span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-center text-nowrap">
                      @if ($canUpdate)
                        <button type="button" class="btn btn-warning btn-sm text-white" data-bs-toggle="modal" data-bs-target="#editSigner{{ $item->id }}"><i class="fa-solid fa-pen"></i></button>
                      @endif
                      @if ($canDelete)
                        <form action="{{ route('penandatangan-slip.destroy', $item) }}" method="POST" class="d-inline" data-confirm="Hapus penandatangan {{ $item->nama }}?" data-confirm-title="Hapus Penandatangan?" data-confirm-btn="Ya, Hapus">
                          @csrf @method('DELETE')
                          <button type="submit" class="btn btn-danger btn-sm btn-action-icon"><i class="fa-solid fa-trash-can"></i></button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="7" class="text-center text-muted py-4">Belum ada penandatangan slip gaji. Klik <strong>Tambah Penandatangan</strong> untuk memilih dari Pegawai atau Pengguna.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>

  @if ($canUpdate)
    @foreach ($items as $item)
      <div class="modal fade" id="editSigner{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
          <div class="modal-content">
            <form action="{{ route('penandatangan-slip.update', $item) }}" method="POST" enctype="multipart/form-data">
              @csrf @method('PUT')
              <div class="modal-header"><h5 class="modal-title">Edit Penandatangan Slip</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
              <div class="modal-body">
                <div class="mb-2">
                  <label class="form-label">Ambil dari Data Pegawai (opsional)</label>
                  <select name="pegawai_id" class="form-select form-select-sm select2" data-placeholder="Pilih Pegawai...">
                    <option value="">-- Tidak dipilih --</option>
                    @foreach ($pegawais as $pg)
                      @php $pgName = trim(($pg->gelar_depan ? $pg->gelar_depan.' ' : '').$pg->nama.($pg->gelar_belakang ? ', '.$pg->gelar_belakang : '')); @endphp
                      <option value="{{ $pg->id }}" @selected($item->pegawai_id === $pg->id)>{{ $pg->nip ? $pg->nip.' - ' : '' }}{{ $pgName }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="mb-2">
                  <label class="form-label">Atau Ambil dari Pengguna / Users (opsional)</label>
                  <select name="user_id" class="form-select form-select-sm select2" data-placeholder="Pilih Pengguna...">
                    <option value="">-- Tidak dipilih --</option>
                    @foreach ($users as $usr)
                      <option value="{{ $usr->id }}" @selected($item->user_id === $usr->id)>{{ $usr->name }} ({{ $usr->email }})</option>
                    @endforeach
                  </select>
                </div>
                <div class="mb-2">
                  <label class="form-label">Nama Tercetak di Slip (kosongkan untuk otomatis dari Pegawai/Pengguna)</label>
                  <input name="nama" class="form-control form-control-sm" value="{{ $item->nama }}">
                </div>
                <div class="mb-2">
                  <label class="form-label">Jabatan (opsional)</label>
                  <input name="jabatan" class="form-control form-control-sm" value="{{ $item->jabatan }}" placeholder="Contoh: Kepala BAUK / Bendahara Yayasan">
                </div>
                <div class="mb-2">
                  <label class="form-label">Upload Gambar TTD (PNG/JPG/WEBP, opsional)</label>
                  <input type="file" name="ttd" accept=".png,.jpg,.jpeg,.webp,image/*" class="form-control form-control-sm">
                  @if ($item->ttd_path)
                    <div class="mt-2 d-flex align-items-center justify-content-between border rounded p-2 bg-light">
                      <img src="{{ route('penandatangan-slip.ttd', $item) }}" alt="TTD" style="max-height: 44px;">
                      <div class="form-check mb-0"><input type="checkbox" name="hapus_ttd" value="1" class="form-check-input" id="delTtd{{ $item->id }}"><label class="form-check-label small text-danger" for="delTtd{{ $item->id }}">Hapus TTD</label></div>
                    </div>
                  @endif
                </div>
                <div class="d-flex gap-3 mt-2">
                  <div class="form-check"><input type="checkbox" name="is_default" value="1" class="form-check-input" id="def{{ $item->id }}" @checked($item->is_default)><label class="form-check-label" for="def{{ $item->id }}">Jadikan Default Slip Gaji</label></div>
                  <div class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="act{{ $item->id }}" @checked($item->is_active)><label class="form-check-label" for="act{{ $item->id }}">Aktif</label></div>
                </div>
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    @endforeach
  @endif

  @if ($canCreate)
    <div class="modal fade" id="addPenandatanganModal" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <form action="{{ route('penandatangan-slip.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Tambah Penandatangan Slip Gaji</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
              <div class="mb-2">
                <label class="form-label">Ambil dari Data Pegawai (opsional)</label>
                <select name="pegawai_id" class="form-select form-select-sm select2" data-placeholder="Pilih Pegawai...">
                  <option value="">-- Tidak dipilih --</option>
                  @foreach ($pegawais as $pg)
                    @php $pgName = trim(($pg->gelar_depan ? $pg->gelar_depan.' ' : '').$pg->nama.($pg->gelar_belakang ? ', '.$pg->gelar_belakang : '')); @endphp
                    <option value="{{ $pg->id }}">{{ $pg->nip ? $pg->nip.' - ' : '' }}{{ $pgName }}</option>
                  @endforeach
                </select>
              </div>
              <div class="mb-2">
                <label class="form-label">Atau Ambil dari Pengguna / Users (opsional)</label>
                <select name="user_id" class="form-select form-select-sm select2" data-placeholder="Pilih Pengguna...">
                  <option value="">-- Tidak dipilih --</option>
                  @foreach ($users as $usr)
                    <option value="{{ $usr->id }}">{{ $usr->name }} ({{ $usr->email }})</option>
                  @endforeach
                </select>
              </div>
              <div class="mb-2">
                <label class="form-label">Nama Tercetak di Slip (opsional jika sudah pilih Pegawai/Pengguna)</label>
                <input name="nama" class="form-control form-control-sm" placeholder="Contoh: Maya Novitasari, S.KOM., MM">
              </div>
              <div class="mb-2">
                <label class="form-label">Jabatan (opsional)</label>
                <input name="jabatan" class="form-control form-control-sm" placeholder="Contoh: Bendahara Yayasan / BAUK">
              </div>
              <div class="mb-2">
                <label class="form-label">Upload Gambar Tanda Tangan (PNG/JPG/WEBP, opsional / boleh kosong)</label>
                <input type="file" name="ttd" accept=".png,.jpg,.jpeg,.webp,image/*" class="form-control form-control-sm">
                <small class="text-muted">Disarankan PNG transparan agar menyatu rapi di atas nama penandatangan.</small>
              </div>
              <div class="form-check mt-2">
                <input type="checkbox" name="is_default" value="1" class="form-check-input" id="addDef" checked>
                <label class="form-check-label" for="addDef">Jadikan Penandatangan Default Slip Gaji</label>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-success btn-sm">Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
@endsection
