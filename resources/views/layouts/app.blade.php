<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'SPK Hotel Bali') — Metode TOPSIS</title>

    <!-- Bootstrap 5 & Bootstrap Icons (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #0f172a;
            --sidebar-hover: rgba(148, 163, 184, 0.12);
            --sidebar-active: #0ea5e9;
            --page-bg: #f1f5f9;
            --card-border: #e2e8f0;
        }

        body {
            background-color: var(--page-bg);
            color: #1e293b;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            min-height: 100vh;
        }

        /* Sidebar Desktop */
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--sidebar-bg);
            color: #e2e8f0;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1030;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .sidebar-brand {
            padding: 1.25rem 1.25rem 1rem;
            border-bottom: 1px solid rgba(148, 163, 184, 0.15);
        }

        .sidebar-brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.15rem;
            flex-shrink: 0;
        }

        .sidebar-nav .nav-link {
            color: #cbd5e1;
            padding: 0.7rem 1rem;
            border-radius: 0.5rem;
            margin: 0.15rem 0.75rem;
            font-size: 0.92rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.7rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .sidebar-nav .nav-link i {
            font-size: 1.05rem;
            width: 1.25rem;
            text-align: center;
        }

        .sidebar-nav .nav-link:hover {
            background-color: var(--sidebar-hover);
            color: #ffffff;
        }

        .sidebar-nav .nav-link.active {
            background-color: var(--sidebar-active);
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(14, 165, 233, 0.35);
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 1rem 1.25rem;
            border-top: 1px solid rgba(148, 163, 184, 0.15);
            font-size: 0.78rem;
            color: #94a3b8;
        }

        /* Offcanvas mobile styling */
        .offcanvas.sidebar-mobile {
            background-color: var(--sidebar-bg);
            color: #e2e8f0;
            width: var(--sidebar-width);
        }

        /* Main Area */
        .main-wrapper {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        @media (min-width: 992px) {
            .main-wrapper {
                margin-left: var(--sidebar-width);
            }
        }

        .topbar {
            background-color: #ffffff;
            border-bottom: 1px solid var(--card-border);
            padding: 0.9rem 1.5rem;
        }

        .content-body {
            padding: 1.5rem;
            flex: 1;
        }

        /* Cards & Tables */
        .card {
            border: 1px solid var(--card-border);
            border-radius: 0.75rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid var(--card-border);
            border-top-left-radius: 0.75rem !important;
            border-top-right-radius: 0.75rem !important;
        }

        .table > thead > tr > th {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #475569;
            background-color: #f8fafc;
            border-bottom-width: 1px;
            white-space: nowrap;
        }

        .num {
            font-variant-numeric: tabular-nums;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
            font-size: 0.87rem;
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .topsis-scroll {
            max-height: 620px;
            overflow: auto;
        }

        .topsis-scroll thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }

        .badge-cost {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fecaca;
        }

        .badge-benefit {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .print-only {
            display: none;
        }

        @media print {
            body {
                background-color: #ffffff !important;
                font-size: 10pt;
            }
            .sidebar,
            .topbar,
            .no-print,
            .alert-dismissible .btn-close {
                display: none !important;
            }
            .main-wrapper {
                margin-left: 0 !important;
            }
            .content-body {
                padding: 0 !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
            .print-only {
                display: block !important;
            }
            .table-responsive {
                overflow: visible !important;
            }
            .table > thead > tr > th {
                background-color: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .rank-top5 {
                background-color: #f0f9ff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>

    @stack('styles')
</head>
<body>
    @php
        $navItems = [
            [
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'active' => request()->routeIs('dashboard'),
                'icon' => 'bi-speedometer2',
            ],
            [
                'label' => 'Data Alternatif',
                'route' => 'hotels.index',
                'active' => request()->routeIs('hotels.*'),
                'icon' => 'bi-building',
            ],
            [
                'label' => 'Kriteria & Bobot',
                'route' => 'criteria.index',
                'active' => request()->routeIs('criteria.*'),
                'icon' => 'bi-sliders2-vertical',
            ],
            [
                'label' => 'Perhitungan TOPSIS',
                'route' => 'topsis.index',
                'active' => request()->routeIs('topsis.*'),
                'icon' => 'bi-calculator',
            ],
            [
                'label' => 'Hasil Perankingan',
                'route' => 'ranking.index',
                'active' => request()->routeIs('ranking.*'),
                'icon' => 'bi-trophy',
            ],
        ];
    @endphp

    <!-- Sidebar Desktop -->
    <aside class="sidebar d-none d-lg-flex">
        <div class="sidebar-brand d-flex align-items-center">
            <span class="sidebar-brand-icon me-2">
                <i class="bi bi-compass"></i>
            </span>
            <div>
                <div class="fw-bold text-white lh-sm">SPK Hotel Bali</div>
                <small class="text-secondary" style="font-size: 0.72rem;">Metode TOPSIS</small>
            </div>
        </div>

        <nav class="sidebar-nav py-3">
            <div class="px-3 mb-2 text-uppercase text-secondary fw-semibold" style="font-size: 0.68rem; letter-spacing: 0.08em;">
                Menu Utama
            </div>
            <ul class="nav flex-column">
                @foreach ($navItems as $item)
                    <li class="nav-item">
                        <a href="{{ route($item['route']) }}" class="nav-link {{ $item['active'] ? 'active' : '' }}">
                            <i class="bi {{ $item['icon'] }}"></i>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="sidebar-footer">
            <div class="fw-semibold text-light mb-1">Referensi Bobot Default</div>
            <div>C1: 40% &middot; C2: 20% &middot; C3: 30% &middot; C4: 10%</div>
            <div class="mt-1 opacity-75">Adaptasi Sufarnap &amp; Sudarto (2022)</div>
        </div>
    </aside>

    <!-- Sidebar Mobile (Offcanvas) -->
    <div class="offcanvas offcanvas-start sidebar-mobile d-lg-none" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
            <div class="d-flex align-items-center gap-2">
                <span class="sidebar-brand-icon">
                    <i class="bi bi-compass"></i>
                </span>
                <div>
                    <h6 class="offcanvas-title fw-bold text-white mb-0" id="mobileSidebarLabel">SPK Hotel Bali</h6>
                    <small class="text-secondary" style="font-size: 0.72rem;">Metode TOPSIS</small>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body px-0 py-3">
            <nav class="sidebar-nav">
                <ul class="nav flex-column">
                    @foreach ($navItems as $item)
                        <li class="nav-item">
                            <a href="{{ route($item['route']) }}" class="nav-link {{ $item['active'] ? 'active' : '' }}">
                                <i class="bi {{ $item['icon'] }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </div>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <header class="topbar d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Buka menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="h5 fw-bold mb-0 text-dark">@yield('page-title', 'Dashboard')</h1>
                    @hasSection('page-subtitle')
                        <div class="small text-muted">@yield('page-subtitle')</div>
                    @endif
                </div>
            </div>
            <div class="d-none d-sm-flex align-items-center gap-2 text-muted small">
                <i class="bi bi-calendar3"></i>
                <span>{{ now()->translatedFormat('d M Y') }}</span>
            </div>
        </header>

        <main class="content-body">
            <!-- Flash Notifications -->
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 no-print" role="alert">
                    <i class="bi bi-check-circle-fill"></i>
                    <div>{{ session('success') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 no-print" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>{{ session('error') }}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show no-print" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-1"></i> Terjadi kesalahan validasi:</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-3 text-center text-muted small border-top bg-white no-print">
            Sistem Pendukung Keputusan Pemilihan Hotel Terbaik di Bali &mdash; Metode TOPSIS
        </footer>
    </div>

    <!-- Bootstrap 5 Bundle JS (CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
