<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SIUISKU</title>
    <meta name="description" content="sistem informasi SIUISKU">
    <meta name="keywords" content="admin, dashboard, bootstrap">

    <!-- Favicons -->
    <link href="{{ asset('assets/img/logouis.png') }}" rel="icon">
    <link href="{{ asset('assets/img/logouis.png') }}" rel="siuisku">

    <!-- Google Fonts - Manrope + Sora + JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700&display=swap"
        rel="stylesheet">

    <!-- Vendor CSS Files -->
    <link href="{{ asset('assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/remixicon/remixicon.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/phosphor-icons/phosphor-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/lucide-icons/lucide.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/simple-datatables/style.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/quill/quill.snow.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/quill/quill.bubble.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/choices.js/choices.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/flatpickr/flatpickr.min.css') }}" rel="stylesheet">

    <!-- Template Main CSS File -->
    <link href="{{ asset('assets/css/main.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/siuisku-theme.css') }}?v={{ filemtime(public_path('assets/css/siuisku-theme.css')) }}" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    <style>
        .select2-container {
            width: 100% !important;
        }
        .select2-container .select2-selection--single {
            height: 38px;
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: var(--bs-border-radius, 0.375rem);
            display: flex;
            align-items: center;
            background-color: var(--bs-body-bg, #fff);
        }
        .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: normal;
            padding-left: 0.75rem;
            padding-right: 2rem;
            color: var(--bs-body-color, #212529);
            font-size: 0.875rem;
        }
        .select2-container .select2-selection--single .select2-selection__arrow {
            height: 36px;
            right: 6px;
        }
        .select2-dropdown {
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: var(--bs-border-radius, 0.375rem);
            font-size: 0.875rem;
            z-index: 1065;
        }
        /* Global Pagination & Table Polish */
        nav[role="navigation"] svg,
        nav[aria-label*="Pagination"] svg,
        .pagination svg {
            width: 14px !important;
            height: 14px !important;
            max-width: 14px !important;
            max-height: 14px !important;
        }
        .pagination {
            margin-bottom: 0;
            flex-wrap: wrap;
            gap: 3px;
        }
        .pagination .page-link {
            font-size: 0.8125rem;
            padding: 0.28rem 0.62rem;
            border-radius: 0.375rem;
            line-height: 1.35;
        }
        .main-content nav.d-flex.justify-items-center.justify-content-between {
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .main-content nav.d-flex.justify-items-center.justify-content-between p.small {
            margin-bottom: 0;
        }
        .select2-search--dropdown .select2-search__field {
            border: 1px solid var(--bs-border-color, #dee2e6);
            border-radius: 0.25rem;
            padding: 0.3rem 0.6rem;
            outline: none;
        }
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background-color: var(--accent-color, #0d6efd);
        }
        /* Global Professional Wide 2-Column Responsive Modal System (14"-16" Laptop, Tablet, Mobile) */
        .modal .modal-content {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.14);
            overflow: hidden;
        }
        .modal .modal-header {
            padding: 0.78rem 1.25rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .modal .modal-body {
            padding: 0.95rem 1.25rem;
            max-height: calc(100vh - 150px);
            overflow-y: auto;
        }
        .modal .modal-footer {
            padding: 0.68rem 1.25rem;
            border-top: 1px solid #e2e8f0;
            background-color: #f8fafc;
        }
        @media (min-width: 992px) {
            .modal-dialog:not(.modal-sm):not(.modal-lg):not(.modal-xl):not(.modal-fullscreen):has(form .modal-body) {
                max-width: min(860px, 94vw) !important;
            }
            .modal-dialog.modal-lg:not(.modal-fullscreen) {
                max-width: min(960px, 95vw) !important;
            }
            .modal-dialog.modal-xl:not(.modal-fullscreen) {
                max-width: min(1140px, 96vw) !important;
            }
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)):has(> .mb-3:nth-of-type(2)),
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)):has(> .mb-2:nth-of-type(2)) {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                column-gap: 1rem;
                row-gap: 0.65rem;
                align-items: start;
            }
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)) > .mb-3,
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)) > .mb-2 {
                margin-bottom: 0 !important;
            }
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)) > .alert,
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)) > hr,
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)) > p,
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)) > .table-responsive,
            .modal:not(.modal-single-col) form .modal-body:not(:has(> .row)) > [id*="Preview"] {
                grid-column: 1 / -1;
            }
        }
        @media (min-width: 768px) and (max-width: 991.98px) {
            .modal-dialog:not(.modal-sm):not(.modal-fullscreen) {
                max-width: 92vw !important;
            }
        }
        @media (max-width: 767.98px) {
            .modal-dialog:not(.modal-fullscreen) {
                max-width: calc(100vw - 1rem) !important;
                margin: 0.5rem auto !important;
            }
            .modal .modal-body {
                max-height: calc(100vh - 135px);
                padding: 0.85rem 1rem;
            }
        }
        /* Global Uniform Action Button Sizing across ALL Tables & Menus */
        .table td .btn.btn-sm {
            height: 30px;
            min-height: 30px;
            padding: 0 0.6rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            border-radius: 6px;
            font-size: 12px;
            line-height: 1;
            vertical-align: middle;
        }
        .table td .btn.btn-sm.p-0,
        .table td .btn.btn-action-icon,
        .btn.btn-action-icon {
            width: 30px !important;
            height: 30px !important;
            min-width: 30px !important;
            min-height: 30px !important;
            padding: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            border-radius: 6px !important;
            line-height: 1 !important;
            vertical-align: middle !important;
        }
        .table td .btn.btn-sm.p-0 > i,
        .table td .btn.btn-action-icon > i,
        .btn.btn-action-icon > i {
            font-size: 13px !important;
            line-height: 1 !important;
            margin: 0 !important;
        }
    </style>

</head>

<body>
    @include('layouts.dashboard.header')

    <div class="mobile-search">
        <form class="search-form" action="{{ route('global-search.index') }}" method="GET">
            <input type="search" name="q" value="{{ request()->routeIs('global-search.*') ? request('q') : '' }}" placeholder="Cari menu, pegawai, unit kerja..." autocomplete="off">
            <button type="submit"><i class="bi bi-search"></i></button>
        </form>
    </div>

    <div class="mobile-header-menu">
        <div class="mobile-header-menu-content">
            <button class="mobile-menu-item theme-toggle" title="Toggle Theme">
                <i class="ph-light ph-moon-stars theme-icon-dark"></i>
                <i class="ph-light ph-sun theme-icon-light"></i>
                <span class="mobile-menu-label">Theme</span>
            </button>

            <a href="{{ route('notifications.index') }}" class="mobile-menu-item">
                <i class="bi bi-bell"></i>
                @if (($headerUnreadNotificationCount ?? 0) > 0)
                    <span class="badge">{{ $headerUnreadNotificationCount }}</span>
                @endif
                <span class="mobile-menu-label">Notifikasi</span>
            </a>

            <a href="{{ route('activity.index') }}" class="mobile-menu-item">
                <i class="bi bi-activity"></i>
                <span class="mobile-menu-label">Aktivitas</span>
            </a>

            <a href="{{ route('profile.index') }}" class="mobile-menu-item">
                <i class="bi bi-person"></i>
                <span class="mobile-menu-label">Profile</span>
            </a>

            <a href="{{ route('modul') }}" class="mobile-menu-item">
                <i class="bi bi-grid"></i>
                <span class="mobile-menu-label">Modul</span>
            </a>

            <a href="{{ route('logout') }}" class="mobile-menu-item mobile-menu-item-danger">
                <i class="bi bi-box-arrow-right"></i>
                <span class="mobile-menu-label">Sign Out</span>
            </a>
        </div>
    </div>

    @include('layouts.dashboard.sidebar')

    <!-- Sidebar Overlay (Mobile) -->
    <div class="sidebar-overlay"></div>

    @sweetAlert
    @yield('content')

    <!-- Back to Top -->
    <a href="#" class="back-to-top">
        <i class="bi bi-arrow-up"></i>
    </a>

    <!-- Vendor JS Files -->
    <script src="{{ asset('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/chart.js/chart.umd.js') }}"></script>
    <script src="{{ asset('assets/vendor/echarts/echarts.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/simple-datatables/simple-datatables.js') }}"></script>
    <script src="{{ asset('assets/vendor/quill/quill.js') }}"></script>
    <script src="{{ asset('assets/vendor/tinymce/tinymce.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/choices.js/choices.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/flatpickr/flatpickr.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/php-email-form/validate.js') }}"></script>

    <!-- Template Main JS Files -->
    <script src="{{ asset('assets/js/theme.js') }}"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>

    <!-- App Sidebar Toggle (for app pages with sidebars) -->
    <script src="{{ asset('assets/js/apps-sidebar-toggle.js') }}"></script>

    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        window.initSelect2 = function (context) {
            if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;
            var $root = context ? $(context) : $(document);
            $root.find('select.select2').each(function () {
                var $el = $(this);
                if ($el.hasClass('select2-hidden-accessible')) {
                    $el.select2('destroy');
                }
                var $modal = $el.closest('.modal');
                var options = {
                    width: '100%',
                    placeholder: $el.data('placeholder') || 'Pilih opsi...',
                    allowClear: Boolean($el.data('allow-clear'))
                };
                if ($modal.length) {
                    options.dropdownParent = $modal;
                }
                $el.select2(options);
            });
        };

        window.initTimePicker24h = function (context) {
            if (typeof flatpickr === 'undefined') return;
            var root = context || document;
            root.querySelectorAll('input.timepicker-24h').forEach(function (el) {
                if (el._flatpickr) {
                    el._flatpickr.destroy();
                }
                flatpickr(el, {
                    enableTime: true,
                    noCalendar: true,
                    dateFormat: 'H:i',
                    time_24hr: true,
                    allowInput: true,
                    minuteIncrement: 1,
                    defaultDate: el.value || null
                });
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            window.initSelect2(document);
            window.initTimePicker24h(document);
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const accentColor = getComputedStyle(document.documentElement).getPropertyValue('--accent-color')
        .trim();
            const successColor = getComputedStyle(document.documentElement).getPropertyValue('--success-color')
                .trim();
            const warningColor = getComputedStyle(document.documentElement).getPropertyValue('--warning-color')
                .trim();
            const infoColor = getComputedStyle(document.documentElement).getPropertyValue('--info-color').trim();
            const borderColor = getComputedStyle(document.documentElement).getPropertyValue('--border-color')
        .trim();
            const mutedColor = getComputedStyle(document.documentElement).getPropertyValue('--muted-color').trim();
            const surfaceColor = getComputedStyle(document.documentElement).getPropertyValue('--surface-color')
                .trim();
            // Revenue data sets per period
            const revenueData = {
                monthly: {
                    categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov',
                        'Dec'
                    ],
                    revenue: [4200, 5800, 4900, 6200, 5100, 7400, 6800, 8100, 7200, 9500, 8900, 10200],
                    expenses: [2800, 3200, 2900, 3400, 3100, 3800, 3500, 4200, 3900, 4800, 4200, 5100],
                    totals: {
                        revenue: '$48,295',
                        expenses: '$28,450',
                        profit: '$19,845'
                    }
                },
                weekly: {
                    categories: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                    revenue: [8450, 9820, 7630, 10350],
                    expenses: [5200, 6100, 4800, 6450],
                    totals: {
                        revenue: '$36,250',
                        expenses: '$22,550',
                        profit: '$13,700'
                    }
                },
                daily: {
                    categories: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    revenue: [1850, 2100, 1620, 2340, 2780, 1200, 960],
                    expenses: [1100, 1350, 980, 1420, 1680, 750, 580],
                    totals: {
                        revenue: '$12,850',
                        expenses: '$7,860',
                        profit: '$4,990'
                    }
                }
            };

            function formatCurrency(value) {
                return '$' + value.toLocaleString();
            }

            function updateSummary(period) {
                var totals = revenueData[period].totals;
                document.getElementById('summaryRevenue').textContent = totals.revenue;
                document.getElementById('summaryExpenses').textContent = totals.expenses;
                document.getElementById('summaryProfit').textContent = totals.profit;
            }
            // Revenue Overview Chart
            var revenueOptions = {
                series: [{
                    name: 'Revenue',
                    data: revenueData.monthly.revenue
                }, {
                    name: 'Expenses',
                    data: revenueData.monthly.expenses
                }],
                chart: {
                    type: 'bar',
                    height: 320,
                    fontFamily: 'inherit',
                    toolbar: {
                        show: false
                    },
                    zoom: {
                        enabled: false
                    },
                    stacked: false,
                    animations: {
                        enabled: true,
                        easing: 'easeinout',
                        speed: 500
                    }
                },
                colors: [accentColor, successColor],
                plotOptions: {
                    bar: {
                        columnWidth: '50%',
                        borderRadius: 4,
                        borderRadiusApplication: 'end'
                    }
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    show: true,
                    width: 2,
                    colors: ['transparent']
                },
                xaxis: {
                    categories: revenueData.monthly.categories,
                    axisBorder: {
                        show: false
                    },
                    axisTicks: {
                        show: false
                    },
                    labels: {
                        style: {
                            colors: mutedColor,
                            fontSize: '12px'
                        }
                    }
                },
                yaxis: {
                    labels: {
                        style: {
                            colors: mutedColor,
                            fontSize: '12px'
                        },
                        formatter: function(value) {
                            return '$' + (value / 1000).toFixed(0) + 'k';
                        }
                    }
                },
                grid: {
                    borderColor: borderColor,
                    strokeDashArray: 4,
                    xaxis: {
                        lines: {
                            show: false
                        }
                    }
                },
                legend: {
                    show: false
                },
                fill: {
                    opacity: 1
                },
                tooltip: {
                    y: {
                        formatter: function(value) {
                            return formatCurrency(value);
                        }
                    }
                }
            };
            var revenueEl = document.querySelector('#revenueChart');
            var revenueChart = null;
            if (revenueEl) {
                revenueChart = new ApexCharts(revenueEl, revenueOptions);
                revenueChart.render();
            }
            // Period tab switching
            document.querySelectorAll('.dash-chart-tab').forEach(function(tab) {
                tab.addEventListener('click', function() {
                    if (!revenueChart) return;
                    document.querySelectorAll('.dash-chart-tab').forEach(function(t) {
                        t.classList.remove('active');
                    });
                    tab.classList.add('active');
                    var period = tab.getAttribute('data-period');
                    var data = revenueData[period];
                    revenueChart.updateOptions({
                        xaxis: {
                            categories: data.categories
                        },
                    });
                    revenueChart.updateSeries([{
                            name: 'Revenue',
                            data: data.revenue
                        },
                        {
                            name: 'Expenses',
                            data: data.expenses
                        }
                    ]);
                    updateSummary(period);
                });
            });
            // Traffic Sources Donut Chart
            var trafficOptions = {
                series: [42, 28, 18, 12],
                chart: {
                    type: 'donut',
                    height: 260,
                    fontFamily: 'inherit'
                },
                colors: [accentColor, successColor, warningColor, infoColor],
                labels: ['Direct', 'Organic', 'Referral', 'Social'],
                plotOptions: {
                    pie: {
                        donut: {
                            size: '72%',
                            labels: {
                                show: true,
                                name: {
                                    fontSize: '13px',
                                    color: mutedColor
                                },
                                value: {
                                    fontSize: '22px',
                                    fontWeight: 700,
                                    formatter: function(val) {
                                        return val + '%';
                                    }
                                },
                                total: {
                                    show: true,
                                    label: 'Total Visits',
                                    fontSize: '13px',
                                    color: mutedColor,
                                    formatter: function(w) {
                                        return w.globals.seriesTotals.reduce(function(a, b) {
                                            return a + b;
                                        }, 0) + '%';
                                    }
                                }
                            }
                        }
                    }
                },
                dataLabels: {
                    enabled: false
                },
                legend: {
                    show: false
                },
                stroke: {
                    width: 3,
                    colors: [surfaceColor]
                }
            };
            var trafficEl = document.querySelector('#trafficChart');
            var trafficChart = null;
            if (trafficEl) {
                trafficChart = new ApexCharts(trafficEl, trafficOptions);
                trafficChart.render();
            }
            // Update charts on theme change
            document.addEventListener('themeChanged', function() {
                var newBorderColor = getComputedStyle(document.documentElement).getPropertyValue(
                    '--border-color').trim();
                var newMutedColor = getComputedStyle(document.documentElement).getPropertyValue(
                    '--muted-color').trim();
                var newSurfaceColor = getComputedStyle(document.documentElement).getPropertyValue(
                    '--surface-color').trim();
                var newAccentColor = getComputedStyle(document.documentElement).getPropertyValue(
                    '--accent-color').trim();
                var newSuccessColor = getComputedStyle(document.documentElement).getPropertyValue(
                    '--success-color').trim();
                var newWarningColor = getComputedStyle(document.documentElement).getPropertyValue(
                    '--warning-color').trim();
                var newInfoColor = getComputedStyle(document.documentElement).getPropertyValue(
                    '--info-color').trim();
                if (revenueChart) {
                    revenueChart.updateOptions({
                        colors: [newAccentColor, newSuccessColor],
                        grid: {
                            borderColor: newBorderColor
                        },
                        xaxis: {
                            labels: {
                                style: {
                                    colors: newMutedColor
                                }
                            }
                        },
                        yaxis: {
                            labels: {
                                style: {
                                    colors: newMutedColor
                                }
                            }
                        }
                    });
                }
                if (trafficChart) {
                    trafficChart.updateOptions({
                        colors: [newAccentColor, newSuccessColor, newWarningColor, newInfoColor],
                        stroke: {
                            colors: [newSurfaceColor]
                        }
                    });
                }
            });
        });
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrfToken = @json(csrf_token());

            // 1. Header Notifications: Mark all read via AJAX
            const markAllReadBtn = document.getElementById('headerMarkAllRead');
            markAllReadBtn?.addEventListener('click', function (event) {
                event.preventDefault();
                const url = markAllReadBtn.dataset.readAllUrl;
                if (!url) return;

                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                    .then((response) => (response.ok ? response.json() : null))
                    .then(() => {
                        const badge = document.getElementById('headerNotificationBadge');
                        const countText = document.getElementById('headerNotificationCountText');
                        if (badge) {
                            badge.textContent = '0';
                            badge.classList.add('d-none');
                        }
                        if (countText) {
                            countText.textContent = '0 belum dibaca';
                        }
                        document.querySelectorAll('.notification-menu .notification-item.unread').forEach((item) => {
                            item.classList.remove('unread');
                            item.querySelector('.notification-dot')?.remove();
                        });
                    })
                    .catch(() => {});
            });

            // 2. Global Header Search with live suggestions & "/" shortcut
            const searchInput = document.getElementById('globalSearchInput');
            const searchDropdown = document.getElementById('globalSearchDropdown');
            let searchTimer = null;
            let searchAbort = null;

            const escapeHtml = (value) => String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');

            const hideSearchDropdown = () => {
                if (searchDropdown) {
                    searchDropdown.style.display = 'none';
                }
            };

            const renderSection = (title, items, iconDefault) => {
                if (!items || !items.length) return '';
                const rows = items.map((item) => `
                    <a href="${escapeHtml(item.url)}" class="dropdown-item d-flex align-items-start gap-2 py-2 text-wrap">
                        <i class="bi ${escapeHtml(item.icon || iconDefault)} text-primary mt-1"></i>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small">${escapeHtml(item.title)}</div>
                            ${item.subtitle || item.category ? `<div class="text-muted" style="font-size: 11px;">${escapeHtml(item.subtitle || item.category)}</div>` : ''}
                        </div>
                    </a>
                `).join('');
                return `<div class="px-3 py-1 bg-light text-muted fw-semibold border-bottom" style="font-size: 11px;">${escapeHtml(title)}</div>${rows}`;
            };

            const runSuggest = (keyword) => {
                if (!searchInput || !searchDropdown) return;
                const suggestUrl = searchInput.dataset.suggestUrl;
                const searchUrl = searchInput.dataset.searchUrl;
                if (!suggestUrl) return;

                if (searchAbort) searchAbort.abort();
                searchAbort = new AbortController();

                fetch(`${suggestUrl}?q=${encodeURIComponent(keyword)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    signal: searchAbort.signal,
                })
                    .then((res) => (res.ok ? res.json() : null))
                    .then((data) => {
                        if (!data) return;
                        const html = [
                            renderSection('Menu & Halaman', data.menus, 'bi-compass'),
                            renderSection('Data Pegawai', data.pegawais, 'bi-person'),
                            renderSection('Unit Kerja', data.unit_kerjas, 'bi-building'),
                            renderSection('Pengguna', data.users, 'bi-person-gear'),
                        ].join('');

                        if (!html) {
                            searchDropdown.innerHTML = `
                                <div class="px-3 py-3 text-center text-muted small">
                                    Tidak ditemukan hasil untuk "<strong>${escapeHtml(keyword)}</strong>".
                                </div>
                            `;
                        } else {
                            searchDropdown.innerHTML = `
                                ${html}
                                <a href="${escapeHtml(searchUrl)}?q=${encodeURIComponent(keyword)}" class="dropdown-item text-center text-primary fw-semibold small py-2 border-top">
                                    Lihat semua hasil untuk "${escapeHtml(keyword)}" <i class="bi bi-arrow-right"></i>
                                </a>
                            `;
                        }
                        searchDropdown.style.display = 'block';
                    })
                    .catch(() => {});
            };

            searchInput?.addEventListener('input', function () {
                const keyword = this.value.trim();
                clearTimeout(searchTimer);
                if (keyword.length < 1) {
                    hideSearchDropdown();
                    return;
                }
                searchTimer = setTimeout(() => runSuggest(keyword), 200);
            });

            searchInput?.addEventListener('focus', function () {
                const keyword = this.value.trim();
                if (keyword.length >= 1 && searchDropdown && searchDropdown.innerHTML.trim() !== '') {
                    searchDropdown.style.display = 'block';
                }
            });

            document.addEventListener('click', function (event) {
                if (!event.target.closest('.header-search')) {
                    hideSearchDropdown();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    hideSearchDropdown();
                    return;
                }
                const tag = (event.target?.tagName || '').toLowerCase();
                const isEditable = tag === 'input' || tag === 'textarea' || tag === 'select' || event.target?.isContentEditable;
                if (event.key === '/' && !isEditable && !event.ctrlKey && !event.metaKey && !event.altKey) {
                    event.preventDefault();
                    searchInput?.focus();
                    searchInput?.select();
                }
            });

            // 3. Global SweetAlert2 Confirmation for forms with data-confirm
            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement)) return;
                const message = form.dataset.confirm;
                if (!message || form.dataset.confirmed === 'true') return;

                event.preventDefault();
                const title = form.dataset.confirmTitle || 'Konfirmasi';
                const confirmText = form.dataset.confirmBtn || 'Ya, Lanjutkan';
                const isDanger = (form.dataset.confirmType || 'danger') === 'danger';

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: title,
                        text: message,
                        icon: isDanger ? 'warning' : 'question',
                        showCancelButton: true,
                        confirmButtonColor: isDanger ? '#dc3545' : '#0f766e',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: confirmText,
                        cancelButtonText: 'Batal',
                        reverseButtons: true,
                    }).then((result) => {
                        if (result.isConfirmed) {
                            form.dataset.confirmed = 'true';
                            form.submit();
                        }
                    });
                } else {
                    if (window.confirm(message)) {
                        form.dataset.confirmed = 'true';
                        form.submit();
                    }
                }
            });
        });
    </script>

    {{-- Global Inline File Preview Modal (Validasi Riwayat) --}}
    <div class="modal fade" id="validasiFilePreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden;">
                <div class="modal-header bg-white border-bottom" style="border-top: 3px solid #1e3a8a; padding: 1rem 1.25rem;">
                    <div>
                        <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #1e3a8a;">Preview Berkas Validasi</div>
                        <h5 class="modal-title fw-bold mb-0" style="font-size: 1rem; color: #0f172a;" id="validasiPreviewTitle">Preview File</h5>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="#" id="validasiPreviewOpenTab" target="_blank" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-box-arrow-up-right me-1"></i>Tab Baru
                        </a>
                        <a href="#" id="validasiPreviewDownload" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-download me-1"></i>Unduh
                        </a>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                </div>
                <div class="modal-body p-0 bg-light" id="validasiPreviewBody" style="min-height: 520px;"></div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modalEl = document.getElementById('validasiFilePreviewModal');
            const titleEl = document.getElementById('validasiPreviewTitle');
            const bodyEl = document.getElementById('validasiPreviewBody');
            const openTabEl = document.getElementById('validasiPreviewOpenTab');
            const downloadEl = document.getElementById('validasiPreviewDownload');

            document.addEventListener('click', function (e) {
                const btn = e.target.closest('.btn-validasi-file-preview');
                if (!btn || !modalEl || !bodyEl) return;
                e.preventDefault();

                const url = btn.dataset.previewUrl || '';
                const name = btn.dataset.fileName || 'Berkas';
                if (!url) return;

                titleEl.textContent = name;
                openTabEl.href = url;
                downloadEl.href = url + (url.includes('?') ? '&' : '?') + 'download=1';

                const lower = name.toLowerCase();
                if (/\.(jpg|jpeg|png|webp|gif)$/.test(lower)) {
                    bodyEl.innerHTML = '<div class="p-3 text-center"><img src="' + url.replace(/"/g, '&quot;') + '" alt="' + name.replace(/"/g, '&quot;') + '" class="img-fluid rounded border bg-white" style="max-height: 70vh;"></div>';
                } else {
                    bodyEl.innerHTML = '<iframe src="' + url.replace(/"/g, '&quot;') + '" class="w-100 border-0 bg-white" style="height: 72vh;" title="' + name.replace(/"/g, '&quot;') + '"></iframe>';
                }

                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            });

            modalEl?.addEventListener('hidden.bs.modal', function () {
                if (bodyEl) bodyEl.innerHTML = '';
            });
        })();
    </script>

    @stack('script')
    @stack('scripts')
    @stack('style')
</body>

</html>
