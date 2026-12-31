<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Anggota') — Koperasi Jasa Berkah Saciba</title>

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
                            'brand-primary': '#166534',
                            'brand-primary-hover': '#14532D',
                            'brand-secondary': '#15803D',
                            'brand-secondary-hover': '#166534',
                            'brand-accent': '#CA8A04',
                            'surface-bg': '#FAF9F6',
                            'surface-card': '#FFFFFF',
                            'surface-border': '#E7E5E4',
                            'text-main': '#1C1917',
                            'text-muted': '#78716C',
                            'status-success-text': '#166534',
                            'status-success-bg': '#F0FDF4',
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
            background-color: #FAF9F6;
            color: #1C1917;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4 {
            font-family: 'Outfit', ui-sans-serif, system-ui, sans-serif;
            letter-spacing: -0.025em;
        }
        * {
            scrollbar-width: thin;
            scrollbar-color: #D6D3D1 transparent;
        }
        *::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        *::-webkit-scrollbar-track,
        *::-webkit-scrollbar-corner {
            background: transparent;
        }
        *::-webkit-scrollbar-thumb {
            background-color: #E7E5E4;
            border-radius: 9999px;
        }
        *::-webkit-scrollbar-thumb:hover {
            background-color: #D6D3D1;
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
</head>
<body class="min-h-screen bg-surface-bg text-text-main antialiased">
    @php
        $user = auth()->user();
        $navItems = [
            ['label' => 'Beranda', 'route' => 'anggota.dashboard', 'active' => 'anggota.dashboard', 'icon' => 'home'],
            ['label' => 'Simpanan', 'route' => 'anggota.simpanan', 'active' => 'anggota.simpanan', 'icon' => 'wallet'],
            ['label' => 'Pinjaman', 'route' => 'anggota.pinjaman', 'active' => 'anggota.pinjaman', 'icon' => 'credit-card'],
            ['label' => 'Riwayat', 'route' => 'anggota.riwayat', 'active' => 'anggota.riwayat', 'icon' => 'clock'],
        ];
    @endphp

    {{-- Header Utama Portal Anggota --}}
    <header class="sticky top-0 z-30 bg-surface-card border-b border-surface-border">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-3">
                <a href="{{ route('anggota.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                    <div class="h-9 w-9 rounded-lg bg-brand-primary text-white flex items-center justify-center shrink-0">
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
                        <p class="font-display text-sm font-semibold text-text-main truncate">Koperasi Jasa Berkah Saciba</p>
                        <p class="text-xs text-text-muted truncate">
                            {{ $user->nama_lengkap }} &middot; <span class="tabular-nums">{{ $user->nomor_anggota }}</span>
                        </p>
                    </div>
                </a>

                {{-- Navigasi Desktop --}}
                <nav class="hidden md:flex items-center gap-1 rounded-lg bg-stone-100 border border-surface-border p-1" aria-label="Navigasi Portal Anggota">
                    @foreach ($navItems as $item)
                        @php $isActive = request()->routeIs($item['active']); @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            class="px-3.5 py-1.5 rounded-md text-xs font-medium transition-colors duration-150 {{ $isActive ? 'bg-brand-primary text-white' : 'text-text-muted hover:text-text-main' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    @if ($user->isAdmin())
                        <a
                            href="{{ route('admin.dashboard') }}"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-3 py-1.5 text-xs font-medium text-white transition-colors duration-150"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m12 19-7-7 7-7" />
                                <path d="M19 12H5" />
                            </svg>
                            <span class="hidden sm:inline">Kembali ke Panel Admin</span>
                            <span class="sm:hidden">Admin</span>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-3 py-1.5 text-xs font-medium text-text-main transition-colors duration-150 cursor-pointer"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                <polyline points="16 17 21 12 16 7" />
                                <line x1="21" x2="9" y1="12" y2="12" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-24 md:pb-12">
        @yield('content')
    </main>

    {{-- Navigasi Bawah Mobile --}}
    <nav class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-surface-card border-t border-surface-border" aria-label="Navigasi Bawah Anggota">
        <div class="grid grid-cols-4 h-16 max-w-md mx-auto">
            @foreach ($navItems as $item)
                @php $isActive = request()->routeIs($item['active']); @endphp
                <a
                    href="{{ route($item['route']) }}"
                    class="relative flex flex-col items-center justify-center gap-1 text-[11px] transition-colors duration-150 {{ $isActive ? 'text-brand-secondary font-semibold' : 'text-text-muted hover:text-text-main font-medium' }}"
                >
                    @if ($isActive)
                        <span class="absolute top-0 h-0.5 w-10 bg-brand-secondary"></span>
                    @endif

                    @switch($item['icon'])
                        @case('home')
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                                <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            </svg>
                            @break
                        @case('wallet')
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1" />
                                <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4" />
                            </svg>
                            @break
                        @case('credit-card')
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <rect width="20" height="14" x="2" y="5" rx="2" />
                                <line x1="2" x2="22" y1="10" y2="10" />
                            </svg>
                            @break
                        @case('clock')
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <polyline points="12 6 12 12 16 14" />
                            </svg>
                            @break
                    @endswitch
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
