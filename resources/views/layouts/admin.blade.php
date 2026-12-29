<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Admin') — Koperasi Jasa Berkah Saciba</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            'brand-primary': '#1E293B',
                            'brand-primary-hover': '#0F172A',
                            'brand-secondary': '#0D9488',
                            'brand-secondary-hover': '#0F766E',
                            'brand-accent': '#EAB308',
                            'surface-bg': '#F8FAFC',
                            'surface-card': '#FFFFFF',
                            'surface-border': '#E2E8F0',
                            'text-main': '#0F172A',
                            'text-muted': '#64748B',
                            'status-success-text': '#0F766E',
                            'status-success-bg': '#F0FDFA',
                            'status-warning-text': '#B45309',
                            'status-warning-bg': '#FFFBEB',
                            'status-danger-text': '#B91C1C',
                            'status-danger-bg': '#FEF2F2',
                        },
                        fontFamily: {
                            display: ['"Outfit"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                            sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        },
                    },
                },
            };
        </script>
    @endif

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body {
            background-color: #F8FAFC;
            color: #0F172A;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4 {
            font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif;
            letter-spacing: -0.025em;
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>
<body class="min-h-screen bg-surface-bg text-text-main antialiased" x-data="{ sidebarOpen: false }">
    @php
        $admin = auth()->user();
        $inisialAdmin = collect(explode(' ', trim($admin->nama_lengkap)))
            ->filter()
            ->take(2)
            ->map(fn (string $kata): string => strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');

        $menuGroups = [
            [
                'heading' => 'Ringkasan',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'href' => route('admin.dashboard'),
                        'active' => request()->routeIs('admin.dashboard'),
                        'icon' => 'layout-dashboard',
                    ],
                ],
            ],
            [
                'heading' => 'Data Master',
                'items' => [
                    [
                        'label' => 'Data Anggota',
                        'href' => route('admin.anggota.index'),
                        'active' => request()->routeIs('admin.anggota.*'),
                        'icon' => 'users',
                    ],
                    [
                        'label' => 'Pengaturan Koperasi',
                        'href' => route('admin.pengaturan.index'),
                        'active' => request()->routeIs('admin.pengaturan.*'),
                        'icon' => 'sliders',
                    ],
                ],
            ],
            [
                'heading' => 'Transaksi & Kas',
                'items' => [
                    [
                        'label' => 'Pinjaman',
                        'href' => route('admin.pinjaman.index'),
                        'active' => request()->routeIs('admin.pinjaman.*'),
                        'icon' => 'credit-card',
                    ],
                    [
                        'label' => 'Input Pembayaran',
                        'href' => route('admin.pembayaran.index'),
                        'active' => request()->routeIs('admin.pembayaran.*'),
                        'icon' => 'receipt',
                    ],
                    [
                        'label' => 'Kas Usaha',
                        'href' => route('admin.kas-usaha.index'),
                        'active' => request()->routeIs('admin.kas-usaha.*'),
                        'icon' => 'wallet',
                    ],
                ],
            ],
            [
                'heading' => 'Data & Laporan',
                'items' => [
                    [
                        'label' => 'Import Data',
                        'href' => route('admin.import.index'),
                        'active' => request()->routeIs('admin.import.*'),
                        'icon' => 'upload',
                    ],
                    [
                        'label' => 'Laporan & Export',
                        'href' => route('admin.laporan.index'),
                        'active' => request()->routeIs('admin.laporan.*'),
                        'icon' => 'file-spreadsheet',
                    ],
                ],
            ],
        ];
    @endphp

    <div class="min-h-screen flex">
        {{-- Overlay Sidebar Mobile --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="print:hidden fixed inset-0 z-40 bg-slate-900/50 lg:hidden"
        ></div>

        {{-- Sidebar Utama (Slate 800 / brand-primary) --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="print:hidden fixed inset-y-0 left-0 z-50 w-64 bg-brand-primary text-slate-100 flex flex-col transition-transform duration-150 lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen shrink-0 border-r border-slate-700/60"
        >
            {{-- Header Brand --}}
            <div class="h-16 px-5 flex items-center justify-between border-b border-slate-700/60">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <div class="h-9 w-9 rounded-lg bg-brand-secondary text-white flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18" />
                            <path d="M3 10h18" />
                            <path d="M5 6l7-3 7 3" />
                            <path d="M4 10v11" />
                            <path d="M20 10v11" />
                            <path d="M8 14v3" />
                            <path d="M12 14v3" />
                            <path d="M16 14v3" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="font-display text-sm font-semibold text-white truncate">Berkah Saciba</p>
                        <p class="text-[11px] text-slate-300 truncate">Panel Pengurus</p>
                    </div>
                </a>

                <button
                    type="button"
                    @click="sidebarOpen = false"
                    aria-label="Tutup navigasi"
                    class="lg:hidden rounded-lg p-1.5 text-slate-300 hover:bg-slate-700 hover:text-white cursor-pointer"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 6 6 18" />
                        <path d="m6 6 12 12" />
                    </svg>
                </button>
            </div>

            {{-- Navigasi --}}
            <nav class="flex-1 px-3 py-5 space-y-5 overflow-y-auto" aria-label="Navigasi Admin">
                @foreach ($menuGroups as $group)
                    <div>
                        <p class="px-3 mb-1.5 text-[11px] font-medium uppercase tracking-wider text-slate-400">
                            {{ $group['heading'] }}
                        </p>
                        <div class="space-y-1">
                            @foreach ($group['items'] as $menu)
                                <a
                                    href="{{ $menu['href'] }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors duration-150 {{ $menu['active'] ? 'bg-brand-secondary text-white' : 'text-slate-200 hover:bg-slate-700/70 hover:text-white' }}"
                                >
                                    @switch($menu['icon'])
                                        @case('layout-dashboard')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="7" height="9" x="3" y="3" rx="1" />
                                                <rect width="7" height="5" x="14" y="3" rx="1" />
                                                <rect width="7" height="9" x="14" y="12" rx="1" />
                                                <rect width="7" height="5" x="3" y="16" rx="1" />
                                            </svg>
                                            @break
                                        @case('users')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                                <circle cx="9" cy="7" r="4" />
                                                <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                                                <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                                            </svg>
                                            @break
                                        @case('sliders')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="21" x2="14" y1="4" y2="4" />
                                                <line x1="10" x2="3" y1="4" y2="4" />
                                                <line x1="21" x2="12" y1="12" y2="12" />
                                                <line x1="8" x2="3" y1="12" y2="12" />
                                                <line x1="21" x2="16" y1="20" y2="20" />
                                                <line x1="12" x2="3" y1="20" y2="20" />
                                                <line x1="14" x2="14" y1="2" y2="6" />
                                                <line x1="8" x2="8" y1="10" y2="14" />
                                                <line x1="16" x2="16" y1="18" y2="22" />
                                            </svg>
                                            @break
                                        @case('credit-card')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <rect width="20" height="14" x="2" y="5" rx="2" />
                                                <line x1="2" x2="22" y1="10" y2="10" />
                                            </svg>
                                            @break
                                        @case('receipt')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" />
                                                <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8" />
                                                <path d="M12 17.5v-11" />
                                            </svg>
                                            @break
                                        @case('wallet')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1" />
                                                <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4" />
                                            </svg>
                                            @break
                                        @case('upload')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                                <polyline points="17 8 12 3 7 8" />
                                                <line x1="12" x2="12" y1="3" y2="15" />
                                            </svg>
                                            @break
                                        @case('file-spreadsheet')
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" />
                                                <path d="M14 2v4a2 2 0 0 0 2 2h4" />
                                                <path d="M8 13h2" />
                                                <path d="M14 13h2" />
                                                <path d="M8 17h2" />
                                                <path d="M14 17h2" />
                                            </svg>
                                            @break
                                    @endswitch
                                    <span class="truncate">{{ $menu['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            {{-- Footer Sidebar --}}
            <div class="p-3 border-t border-slate-700/60 space-y-2">
                @if ($admin->wajib_simpanan)
                    <a
                        href="{{ route('anggota.dashboard') }}"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg border border-slate-600 bg-slate-700/50 hover:bg-slate-700 px-3 py-2 text-xs font-medium text-slate-100 transition-colors duration-150"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                            <circle cx="12" cy="7" r="4" />
                        </svg>
                        <span>Lihat Mode Anggota Saya</span>
                    </a>
                @endif

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg border border-slate-600 bg-transparent hover:bg-slate-700/70 px-3 py-2 text-xs font-medium text-slate-200 transition-colors duration-150 cursor-pointer"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                            <polyline points="16 17 21 12 16 7" />
                            <line x1="21" x2="9" y1="12" y2="12" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="print:hidden sticky top-0 z-30 h-16 bg-surface-card border-b border-surface-border px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden rounded-lg border border-surface-border bg-surface-card p-2 text-text-muted hover:bg-slate-50 hover:text-text-main cursor-pointer"
                        aria-label="Buka menu"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" x2="20" y1="12" y2="12" />
                            <line x1="4" x2="20" y1="6" y2="6" />
                            <line x1="4" x2="20" y1="18" y2="18" />
                        </svg>
                    </button>
                    <h1 class="font-display text-lg font-semibold text-text-main truncate">@yield('header', 'Dashboard Admin')</h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="hidden sm:block text-right">
                        <p class="text-xs font-semibold text-text-main">{{ $admin->nama_lengkap }}</p>
                        <p class="text-[11px] tabular-nums text-text-muted">
                            {{ $admin->nomor_anggota }} &middot; {{ $admin->peran }}
                        </p>
                    </div>
                    <div class="h-9 w-9 rounded-lg bg-brand-primary text-white text-xs font-semibold flex items-center justify-center">
                        {{ $inisialAdmin ?: 'AD' }}
                    </div>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                @if (session('success'))
                    <div
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        class="max-w-7xl mx-auto mb-6 rounded-xl bg-status-success-bg border border-brand-secondary/25 px-4 py-3 text-sm text-status-success-text flex items-center justify-between gap-3"
                        role="status"
                    >
                        <div class="flex items-center gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="show = false" aria-label="Tutup notifikasi" class="text-status-success-text/70 hover:text-status-success-text cursor-pointer">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 6 6 18" />
                                <path d="m6 6 12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
