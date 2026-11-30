@extends('layouts.dashboard.template')

@section('content')
  @php
    $formAction = $isEdit ? route('shift-kerja.update', $shiftKerja) : route('shift-kerja.store');
  @endphp

  <main class="main">
    <div class="main-content">
      <div class="page-header fx-page-header">
        <div>
          <h1 class="page-title">Shift Kerja <small class="fs-6 text-muted">Data Shift Kerja</small></h1>
          <nav class="breadcrumb mb-0">
            <a href="{{ route('dashboard') }}" class="breadcrumb-item">Beranda</a>
            <span class="breadcrumb-item">Operasional</span>
            <span class="breadcrumb-item">Kehadiran</span>
            <a href="{{ route('shift-kerja.index') }}" class="breadcrumb-item">Shift Kerja</a>
            <span class="breadcrumb-item active">Data Shift Kerja</span>
          </nav>
        </div>
      </div>

      @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <strong>Periksa kembali data shift:</strong>
          <ul class="mb-0 mt-1">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif

      <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-end gap-2">
          <a href="{{ route('shift-kerja.index') }}" class="btn btn-info btn-sm text-white">
            <i class="fa-solid fa-chevron-left me-1"></i> Kembali ke Daftar
          </a>
          @if ($isReadOnly && auth()->user()->hasPermission('kehadiran.update'))
            <a href="{{ route('shift-kerja.edit', $shiftKerja) }}" class="btn btn-warning btn-sm text-white">
              <i class="fa-solid fa-pen-to-square me-1"></i> Ubah
            </a>
          @elseif (! $isReadOnly)
            <button type="submit" form="shiftKerjaForm" class="btn btn-success btn-sm">
              <i class="fa-solid fa-floppy-disk me-1"></i> Simpan
            </button>
          @endif
        </div>

        <div class="card-body">
          <form id="shiftKerjaForm" action="{{ $formAction }}" method="POST">
            @csrf
            @if ($isEdit)
              @method('PUT')
            @endif

            <div class="row align-items-center py-3 border-bottom">
              <label for="nama" class="col-md-3 col-form-label fw-semibold text-primary">
                Nama Shift<span class="text-danger">*</span>
              </label>
              <div class="col-md-9">
                <input
                  type="text"
                  id="nama"
                  name="nama"
                  class="form-control"
                  maxlength="150"
                  value="{{ old('nama', $shiftKerja->nama) }}"
                  @disabled($isReadOnly)
                  required>
              </div>
            </div>

            @if ($jamKerjas->isEmpty() && ! $isReadOnly)
              <div class="alert alert-warning mt-3">
                Belum ada pilihan jam kerja. Buat pilihan jadwal terlebih dahulu melalui menu Jam Kerja.
              </div>
            @endif

            <div class="row">
              @foreach ([$leftWeekdays, $rightWeekdays] as $weekdayColumn)
                <div class="col-lg-6">
                  @foreach ($weekdayColumn as $day => $label)
                    @php
                      $field = $day . '_jam_kerja_id';
                      $selectedJamKerja = old($field, $shiftKerja->getAttribute($field));
                    @endphp
                    <div class="row align-items-center py-3 border-bottom">
                      <label for="{{ $field }}" class="col-sm-4 col-form-label fw-semibold text-primary">{{ $label }}</label>
                      <div class="col-sm-8">
                        <select
                          id="{{ $field }}"
                          name="{{ $field }}"
                          class="form-select"
                          @disabled($isReadOnly)>
                          <option value="">-- Pilih {{ $label }} --</option>
                          @foreach ($jamKerjas as $jamKerja)
                            <option value="{{ $jamKerja->id }}" @selected((string) $selectedJamKerja === (string) $jamKerja->id)>
                              {{ $jamKerja->jam_datang }} s/d {{ $jamKerja->jam_pulang }} ({{ $jamKerja->nama }})
                            </option>
                          @endforeach
                        </select>
                      </div>
                    </div>
                  @endforeach
                </div>
              @endforeach
            </div>

            <div class="alert alert-warning mt-3 mb-0">
              <strong>Keterangan:</strong> Hari yang jadwalnya dikosongkan dianggap sebagai hari libur.
            </div>
          </form>
        </div>
      </div>
    </div>
  </main>
@endsection
