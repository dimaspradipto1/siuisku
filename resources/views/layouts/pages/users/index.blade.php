@extends('layouts.dashboard.template')

@section('content')
    <main class="main">
        <div class="main-content page-users">
            <div class="page-users">
                <div class="page-header users-page-header">
                    <div>
                        <h1 class="page-title">People Directory</h1>
                        <p class="users-page-subtitle">Manajemen data pengguna, hak akses role, dan status akun SIUISKU.</p>
                    </div>
                    <div class="page-header-actions d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal"
                            data-bs-target="#addUserModal">
                            <i class="bi bi-lightning-charge me-1"></i> Quick Add
                        </button>
                        <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-lg me-1"></i> Add User
                        </a>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Terjadi kesalahan input:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="users-insight-row mb-3">
                    <div class="users-insight users-insight-total">
                        <span class="users-insight-icon"><i class="bi bi-people"></i></span>
                        <span class="users-insight-label">Total Users</span>
                        <span class="users-insight-value">{{ $totalUsers }}</span>
                        <span class="users-insight-meta">Seluruh akun terdaftar</span>
                    </div>
                    <div class="users-insight users-insight-active">
                        <span class="users-insight-icon"><i class="bi bi-shield-lock"></i></span>
                        <span class="users-insight-label">Super Admin</span>
                        <span class="users-insight-value">{{ $superAdminCount }}</span>
                        <span class="users-insight-meta">Akses penuh sistem</span>
                    </div>
                    <div class="users-insight users-insight-pending">
                        <span class="users-insight-icon"><i class="bi bi-person-gear"></i></span>
                        <span class="users-insight-label">Admin</span>
                        <span class="users-insight-value">{{ $adminCount }}</span>
                        <span class="users-insight-meta">Pengelola operasional</span>
                    </div>
                    <div class="users-insight users-insight-inactive">
                        <span class="users-insight-icon"><i class="bi bi-person-badge"></i></span>
                        <span class="users-insight-label">Staff</span>
                        <span class="users-insight-value">{{ $staffCount }}</span>
                        <span class="users-insight-meta">Pengguna unit kerja</span>
                    </div>
                </div>

                <div class="card users-list-card">
                    <div class="users-toolbar">
                        <div class="users-toolbar-left">
                            <div class="users-filter-tabs">
                                <a href="{{ route('users.index') }}"
                                    class="users-filter-tab {{ blank($selectedRoleId) && blank($selectedRole) ? 'active' : '' }}">
                                    All <span class="users-filter-count">{{ $totalUsers }}</span>
                                </a>
                                @foreach ($roles->take(3) as $roleItem)
                                    <a href="{{ route('users.index', ['role_id' => $roleItem->id]) }}"
                                        class="users-filter-tab {{ (string) $selectedRoleId === (string) $roleItem->id ? 'active' : '' }}">
                                        {{ $roleItem->nama }}
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div class="users-toolbar-right d-flex flex-wrap align-items-center gap-2">
                            <button type="button" id="btnBulkResetPassword" class="btn btn-outline-warning btn-sm fw-semibold" disabled>
                                <i class="bi bi-key me-1"></i>Reset Password (<span id="selectedUsersCount">0</span>)
                            </button>
                            <div class="dropdown">
                                @php
                                    $activeRoleFilter = $roles->firstWhere('id', (int) $selectedRoleId);
                                @endphp
                                <button class="users-toolbar-btn dropdown-toggle" data-bs-toggle="dropdown">
                                    <i class="bi bi-sliders"></i>
                                    {{ $activeRoleFilter ? $activeRoleFilter->nama : 'Filter Role' }}
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="{{ route('users.index') }}">Semua Role</a></li>
                                    @foreach ($roles as $roleItem)
                                        <li>
                                            <a class="dropdown-item {{ (string) $selectedRoleId === (string) $roleItem->id ? 'active' : '' }}"
                                                href="{{ route('users.index', ['role_id' => $roleItem->id]) }}">
                                                {{ $roleItem->nama }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive users-table-wrap p-3">
                        {!! $dataTable->table() !!}
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Quick Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form action="{{ route('users.store') }}" method="POST">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Add New User</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" name="name" class="form-control"
                                                value="{{ old('name') }}" placeholder="Masukkan nama lengkap" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="username" class="form-control"
                                                value="{{ old('username') }}" placeholder="Masukkan username" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Modul</label>
                                            <select name="role_assignments[0][modul_id]" class="form-select" required>
                                                @foreach ($modules as $mod)
                                                    <option value="{{ $mod->id }}" {{ $mod->kode === 'simpeg' ? 'selected' : '' }}>
                                                        {{ $mod->nama }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Role Hak Akses</label>
                                            <select name="role_assignments[0][role_ids][]" class="form-select select2" multiple data-placeholder="Pilih satu atau lebih role..." required>
                                                @foreach ($roles as $r)
                                                    <option value="{{ $r->id }}">{{ $r->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Unit Kerja (OTK)</label>
                                            <select name="role_assignments[0][unit_kerja_id]" class="form-select select2" data-placeholder="Pilih unit kerja...">
                                                <option value="">Universitas Ibnu Sina</option>
                                                @foreach ($unitKerjas as $unit)
                                                    <option value="{{ $unit->id }}">[{{ $unit->kode }}] {{ $unit->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Jabatan Struktural (OTK)</label>
                                            <select name="role_assignments[0][jenis_jabatan_struktural_id]" class="form-select select2" data-placeholder="-- Opsional --">
                                                <option value="">-- Opsional --</option>
                                                @foreach ($jabatans as $jab)
                                                    <option value="{{ $jab->id }}">[{{ $jab->kode }}] {{ $jab->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" name="email" class="form-control"
                                                value="{{ old('email') }}" placeholder="name@uis.ac.id" required>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Password <small class="text-muted">(Default: password)</small></label>
                                            <input type="password" name="password" class="form-control"
                                                placeholder="Kosongkan untuk default: password">
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">Confirm Password</label>
                                            <input type="password" name="password_confirmation" class="form-control"
                                                placeholder="Kosongkan jika pakai default">
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Add User</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

    <!-- Modal Bulk Reset Password -->
    <div class="modal fade" id="bulkResetPasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form id="bulkResetPasswordForm" action="{{ route('users.bulk-reset-password') }}" method="POST">
                    @csrf
                    <div id="bulkResetPasswordIds"></div>
                    <div class="modal-header py-3">
                        <div>
                            <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.05em; text-transform: uppercase; color: #b45309;">Keamanan Akun</div>
                            <h5 class="modal-title mb-0 fw-bold">Reset Password (<span id="modalResetCount">0</span> Pengguna Terpilih)</h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2">
                            <label for="bulkNewPasswordInput" class="form-label small fw-semibold">Password Baru <small class="text-muted fw-normal">(opsional, min. 6 karakter)</small></label>
                            <div class="input-group input-group-sm">
                                <input type="password" id="bulkNewPasswordInput" name="new_password" class="form-control" minlength="6" maxlength="100" placeholder="Kosongkan untuk reset ke default: password" autocomplete="new-password">
                                <button type="button" class="btn btn-outline-secondary" id="toggleBulkPwdBtn" title="Tampilkan / Sembunyikan Password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text" style="font-size: 11.5px;">Jika dikosongkan, password seluruh akun terpilih akan direset menjadi <code>password</code>.</div>
                        </div>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning btn-sm text-white fw-semibold px-3">
                            <i class="bi bi-key-fill me-1"></i>Reset Password Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('style')
    <style>
        .users-table-wrap,
        .users-table-wrap .dt-container,
        #users-table,
        #users-table th,
        #users-table td,
        #users-table code,
        #users-table .badge {
            font-size: 11px !important;
        }

        #users-table th,
        #users-table td {
            padding: 0.45rem 0.6rem;
            white-space: nowrap;
        }
    </style>
@endpush

@push('scripts')
    @if (app()->environment('production'))
        {!! str_replace('http:', 'https:', $dataTable->scripts()) !!}
    @else
        {!! $dataTable->scripts() !!}
    @endif
    <script>
        (function () {
            const selectedIds = new Set();
            const btnReset = document.getElementById('btnBulkResetPassword');
            const countEl = document.getElementById('selectedUsersCount');
            const modalEl = document.getElementById('bulkResetPasswordModal');
            const modalCountEl = document.getElementById('modalResetCount');
            const idsWrap = document.getElementById('bulkResetPasswordIds');

            function syncUi() {
                const count = selectedIds.size;
                if (countEl) countEl.textContent = String(count);
                if (btnReset) btnReset.disabled = count === 0;

                const rowCbs = Array.from(document.querySelectorAll('#users-table tbody .user-select-cb'));
                rowCbs.forEach((cb) => {
                    cb.checked = selectedIds.has(cb.value);
                });
                const checkedInPage = rowCbs.filter((cb) => cb.checked).length;
                document.querySelectorAll('#selectAllUsers').forEach((master) => {
                    master.checked = rowCbs.length > 0 && checkedInPage === rowCbs.length;
                    master.indeterminate = checkedInPage > 0 && checkedInPage < rowCbs.length;
                });
            }

            document.addEventListener('change', function (e) {
                const target = e.target;
                if (!(target instanceof HTMLInputElement)) return;

                if (target.id === 'selectAllUsers') {
                    const isChecked = target.checked;
                    document.querySelectorAll('#users-table tbody .user-select-cb').forEach((cb) => {
                        if (isChecked) selectedIds.add(cb.value);
                        else selectedIds.delete(cb.value);
                    });
                    syncUi();
                } else if (target.classList.contains('user-select-cb')) {
                    if (target.checked) selectedIds.add(target.value);
                    else selectedIds.delete(target.value);
                    syncUi();
                }
            });

            if (window.jQuery) {
                window.jQuery('#users-table').on('draw.dt', syncUi);
            }

            btnReset?.addEventListener('click', function () {
                if (selectedIds.size === 0 || !modalEl || !idsWrap) return;
                idsWrap.replaceChildren();
                selectedIds.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_ids[]';
                    input.value = id;
                    idsWrap.appendChild(input);
                });
                if (modalCountEl) modalCountEl.textContent = String(selectedIds.size);
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });

            document.getElementById('toggleBulkPwdBtn')?.addEventListener('click', function () {
                const pwd = document.getElementById('bulkNewPasswordInput');
                if (!pwd) return;
                const isPwd = pwd.type === 'password';
                pwd.type = isPwd ? 'text' : 'password';
                this.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
            });
        })();
    </script>
@endpush
