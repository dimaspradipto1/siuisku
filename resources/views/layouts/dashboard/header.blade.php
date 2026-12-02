  <!-- Header -->
  <header class="header">
    <div class="header-left">
      <a href="{{ route('dashboard') }}" class="header-logo">
        <img src="{{ asset('assets/img/logouis.png') }}" alt="SIUISKU">
        <span>SIUISKU</span>
      </a>
    </div>

    <button class="sidebar-toggle" title="Toggle Sidebar">
      <i class="bi bi-layout-sidebar-inset"></i>
    </button>

    <div class="header-search position-relative">
      <form id="globalSearchForm" class="search-form" action="{{ route('global-search.index') }}" method="GET">
        <i class="bi bi-search search-icon"></i>
        <input
          id="globalSearchInput"
          type="search"
          name="q"
          value="{{ request()->routeIs('global-search.*') ? request('q') : '' }}"
          placeholder="Cari menu, pegawai (NIP/Nama), unit kerja..."
          autocomplete="off"
          data-suggest-url="{{ route('global-search.suggest') }}"
          data-search-url="{{ route('global-search.index') }}"
        >
        <kbd class="search-shortcut">/</kbd>
      </form>
      <div
        id="globalSearchDropdown"
        class="dropdown-menu w-100 shadow-lg border mt-1 p-0"
        style="display: none; max-height: 420px; overflow-y: auto; z-index: 1080;"
      ></div>
    </div>

    <div class="header-right">
      <div class="header-actions-desktop">
        <div class="header-action-cluster">
          <div class="header-action-wrap dropdown quickaccess-dropdown">
            <button class="header-action dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Daftar Modul">
              <i class="bi bi-grid-3x3-gap"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end quickaccess-menu">
              <div class="menu-title d-flex align-items-center justify-content-between">
                <span>Daftar Modul</span>
                <a href="{{ route('modul') }}" class="small text-decoration-none">Semua</a>
              </div>
              <div class="quickaccess-grid">
                @forelse ($headerModules ?? [] as $modul)
                  <a
                    href="{{ $modul->resolvedUrl() }}"
                    class="quickaccess-item"
                    title="{{ $modul->nama }}"
                    @if ($modul->isExternal()) target="_blank" rel="noopener noreferrer" @endif
                  >
                    <span class="quickaccess-icon" style="background: {{ $modul->warna_bg }}; color: {{ $modul->warna }};">
                      <i class="bi {{ $modul->icon }}"></i>
                    </span>
                    <span class="quickaccess-label">{{ $modul->singkatan ?: $modul->nama }}</span>
                  </a>
                @empty
                  <div class="text-center text-muted small py-2" style="grid-column: 1 / -1;">
                    Belum ada modul
                  </div>
                @endforelse
              </div>
            </div>
          </div>

          <button class="header-action theme-toggle" title="Toggle Theme">
            <i class="ph-light ph-moon-stars theme-icon-dark"></i>
            <i class="ph-light ph-sun theme-icon-light"></i>
          </button>

          <div class="header-action-wrap dropdown notification-dropdown">
            <button class="header-action dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi">
              <i class="bi bi-bell"></i>
              <span
                id="headerNotificationBadge"
                class="header-badge {{ ($headerUnreadNotificationCount ?? 0) === 0 ? 'd-none' : '' }}"
              >{{ $headerUnreadNotificationCount ?? 0 }}</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end notification-menu">
              <div class="notification-header">
                <div>
                  <h6>Notifikasi</h6>
                  <span id="headerNotificationCountText" class="notification-count">{{ $headerUnreadNotificationCount ?? 0 }} belum dibaca</span>
                </div>
                <a
                  href="{{ route('notifications.read-all') }}"
                  id="headerMarkAllRead"
                  class="notification-mark-read"
                  data-read-all-url="{{ route('notifications.read-all') }}"
                >Tandai dibaca</a>
              </div>

              <div class="notification-list">
                @forelse ($headerNotifications ?? [] as $notif)
                  <a href="{{ $notif['url'] }}" class="notification-item {{ $notif['unread'] ? 'unread' : '' }}">
                    @if ($notif['unread'])
                      <span class="notification-dot"></span>
                    @endif
                    <div class="notification-icon {{ $notif['type'] }}">
                      <i class="bi {{ $notif['icon'] }}"></i>
                    </div>
                    <div class="notification-content">
                      <div class="notification-title">{{ $notif['title'] }}</div>
                      <div class="notification-text">{{ $notif['text'] }}</div>
                      <span class="notification-time">{{ $notif['time'] }}</span>
                    </div>
                  </a>
                @empty
                  <div class="text-center text-muted small py-4 px-3">
                    <i class="bi bi-bell-slash d-block fs-4 mb-1"></i>
                    Belum ada notifikasi baru.
                  </div>
                @endforelse
              </div>

              <div class="notification-footer">
                <a href="{{ route('notifications.index') }}">Buka pusat notifikasi <i class="bi bi-arrow-right"></i></a>
              </div>
            </div>
          </div>
        </div>

        <span class="header-divider"></span>

        <div class="header-action-wrap dropdown user-dropdown">
          <button class="dropdown-toggle user-trigger" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="{{ Auth::user()?->avatar_url }}" alt="User" class="user-avatar">
            <div class="user-brief">
              <span class="user-name">{{ Auth::user()->name ?? 'User' }}</span>
              <span class="user-role">{{ session('active_role_name') ?? ucwords(Auth::user()->roles ?? '') }}</span>
            </div>
            <i class="bi bi-chevron-down user-chevron"></i>
          </button>

          <div class="dropdown-menu dropdown-menu-end user-menu">
            <div class="user-menu-header">
              <img src="{{ Auth::user()?->avatar_url }}" alt="User" class="user-menu-avatar">
              <div class="user-menu-info">
                <div class="user-menu-name">{{ Auth::user()->name ?? 'User' }}</div>
                <div class="user-menu-email">{{ Auth::user()->email ?? '' }}</div>
              </div>
            </div>
            <div class="user-menu-body">
              <a class="user-menu-item" href="{{ route('modul') }}">
                <span class="user-menu-icon"><i class="bi bi-grid"></i></span>
                <span>Daftar Modul</span>
              </a>
              <a class="user-menu-item {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.index') }}">
                <span class="user-menu-icon"><i class="bi bi-person"></i></span>
                <span>My Profile</span>
              </a>
              <a class="user-menu-item {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                <span class="user-menu-icon"><i class="bi bi-bell"></i></span>
                <span>Notifikasi</span>
              </a>
              <a class="user-menu-item {{ request()->routeIs('activity.*') ? 'active' : '' }}" href="{{ route('activity.index') }}">
                <span class="user-menu-icon"><i class="bi bi-activity"></i></span>
                <span>Activity Log</span>
              </a>
            </div>
            <div class="user-menu-footer">
              <a class="user-menu-logout" href="{{ route('logout') }}">
                <i class="bi bi-box-arrow-right"></i>
                <span>Sign Out</span>
              </a>
            </div>
          </div>
        </div>
      </div>

      <div class="header-actions-mobile">
        <button class="header-action search-toggle" title="Search">
          <i class="bi bi-search"></i>
        </button>

        <button class="header-action mobile-menu-toggle" title="More">
          <i class="bi bi-three-dots"></i>
        </button>
      </div>
    </div>
  </header>
