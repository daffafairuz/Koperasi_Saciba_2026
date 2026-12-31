<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Koperasi Jasa Berkah Saciba</title>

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

    <style>
        body {
            background-color: #FFFFFF;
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
    </style>
</head>
<body class="min-h-screen bg-white text-text-main antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Panel Kiri: Editorial Deep Forest (#123524) --}}
        <section class="relative hidden lg:flex lg:col-span-7 flex-col justify-between overflow-hidden bg-[#123524] text-[#F5F3EE] p-12 xl:p-16">
            {{-- Dekorasi Garis Geometris Halus --}}
            <svg
                class="pointer-events-none absolute inset-0 h-full w-full opacity-[0.08]"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 800 900"
                fill="none"
                preserveAspectRatio="xMidYMid slice"
                aria-hidden="true"
            >
                <circle cx="680" cy="180" r="280" stroke="#F5F3EE" stroke-width="1" />
                <circle cx="680" cy="180" r="190" stroke="#F5F3EE" stroke-width="1" />
                <circle cx="140" cy="760" r="320" stroke="#F5F3EE" stroke-width="1" />
                <line x1="0" y1="540" x2="800" y2="540" stroke="#F5F3EE" stroke-width="0.75" />
                <line x1="480" y1="0" x2="480" y2="900" stroke="#F5F3EE" stroke-width="0.75" />
            </svg>

            {{-- Wordmark + Monogram Kustom (28x28) --}}
            <div class="relative z-10 flex items-center gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true" class="shrink-0">
                    <path d="M11.5 6.5C7.634 6.5 4.5 9.634 4.5 13.5C4.5 17.366 7.634 20.5 11.5 20.5C13.75 20.5 15.752 19.438 17.032 17.788" stroke="#F5F3EE" stroke-width="2.1" stroke-linecap="round" />
                    <path d="M16.5 21.5C20.366 21.5 23.5 18.366 23.5 14.5C23.5 10.634 20.366 7.5 16.5 7.5C14.25 7.5 12.248 8.562 10.968 10.212" stroke="#A7C4B5" stroke-width="2.1" stroke-linecap="round" />
                </svg>
                <span class="font-display text-lg font-semibold tracking-tight text-white">Berkah Saciba</span>
            </div>

            {{-- Tipografi Editorial Tengah-Bawah --}}
            <div class="relative z-10 mt-auto mb-10 max-w-xl space-y-4">
                <h1 class="font-display text-4xl xl:text-[2.75rem] font-semibold leading-[1.15] tracking-tight text-white">
                    Amanah dalam Pencatatan, Jelas untuk Semua Anggota.
                </h1>
                <p class="text-sm xl:text-base text-[#C8D8CE] leading-relaxed">
                    Sistem simpan pinjam dan pencatatan keuangan resmi Koperasi Jasa Berkah Saciba.
                </p>
            </div>

            {{-- Footer Ringkas --}}
            <div class="relative z-10 pt-6 border-t border-white/10 text-xs text-[#9BB5A6]">
                &copy; {{ date('Y') }} Koperasi Jasa Berkah Saciba
            </div>
        </section>

        {{-- Panel Kanan: Form Login Langsung di Atas Latar Putih Bersih --}}
        <main class="lg:col-span-5 bg-white flex flex-col justify-center px-8 py-12 sm:px-14 lg:px-16">
            <div class="w-full max-w-sm mx-auto">
                {{-- Wordmark + Monogram Kustom (Mobile) --}}
                <div class="lg:hidden mb-10">
                    <div class="flex items-center gap-2.5">
                        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true" class="shrink-0">
                            <path d="M11.5 6.5C7.634 6.5 4.5 9.634 4.5 13.5C4.5 17.366 7.634 20.5 11.5 20.5C13.75 20.5 15.752 19.438 17.032 17.788" stroke="#123524" stroke-width="2.1" stroke-linecap="round" />
                            <path d="M16.5 21.5C20.366 21.5 23.5 18.366 23.5 14.5C23.5 10.634 20.366 7.5 16.5 7.5C14.25 7.5 12.248 8.562 10.968 10.212" stroke="#4D7C62" stroke-width="2.1" stroke-linecap="round" />
                        </svg>
                        <span class="font-display text-lg font-semibold tracking-tight text-stone-900">Berkah Saciba</span>
                    </div>
                    <p class="mt-1 text-xs text-stone-500">Koperasi Jasa Berkah Saciba</p>
                </div>

                {{-- Heading Form --}}
                <div class="mb-8">
                    <h2 class="font-display text-2xl font-semibold tracking-tight text-stone-900">Masuk ke Akun</h2>
                    <p class="mt-1.5 text-sm text-stone-500">
                        Gunakan nomor HP terdaftar dan kata sandi keanggotaan Anda.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="mb-6 rounded-lg bg-status-danger-bg border border-red-200 p-3.5 text-sm text-status-danger-text" role="alert">
                        <div class="flex items-start gap-2.5">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10" />
                                <line x1="12" x2="12" y1="8" y2="12" />
                                <line x1="12" x2="12.01" y1="16" y2="16" />
                            </svg>
                            <ul class="space-y-1 text-xs sm:text-sm font-medium">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.process') }}" class="space-y-5" novalidate>
                    @csrf

                    <div>
                        <label for="no_hp" class="block text-xs font-medium text-stone-600">
                            Nomor HP
                        </label>
                        <div class="mt-1.5 relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="14" height="20" x="5" y="2" rx="2" ry="2" />
                                    <path d="M12 18h.01" />
                                </svg>
                            </div>
                            <input
                                id="no_hp"
                                name="no_hp"
                                type="tel"
                                inputmode="tel"
                                autocomplete="tel"
                                required
                                autofocus
                                value="{{ old('no_hp') }}"
                                placeholder="081200000001"
                                class="block w-full rounded-lg border @error('no_hp') border-status-danger-text focus:border-status-danger-text focus:ring-status-danger-text/20 @else border-stone-200 focus:border-[#123524] focus:ring-[#123524]/20 @enderror bg-white pl-10 pr-4 py-2.5 text-sm tabular-nums text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-1 transition-colors"
                            >
                        </div>
                        <p class="mt-1.5 text-xs text-stone-400">
                            Awalan 08, 628, atau 8 otomatis disesuaikan.
                        </p>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-medium text-stone-600">
                            Kata Sandi
                        </label>
                        <div class="mt-1.5 relative">
                            <div class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-stone-400">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2" />
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                                </svg>
                            </div>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="current-password"
                                required
                                placeholder="Masukkan kata sandi"
                                class="block w-full rounded-lg border @error('password') border-status-danger-text focus:border-status-danger-text focus:ring-status-danger-text/20 @else border-stone-200 focus:border-[#123524] focus:ring-[#123524]/20 @enderror bg-white pl-10 pr-10 py-2.5 text-sm text-stone-900 placeholder:text-stone-400 focus:outline-none focus:ring-1 transition-colors"
                            >
                            <button
                                type="button"
                                id="togglePassword"
                                aria-label="Tampilkan atau sembunyikan kata sandi"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-stone-400 hover:text-stone-700 focus:outline-none cursor-pointer"
                            >
                                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
                                    <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
                                    <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
                                    <path d="m2 2 20 20" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label for="remember" class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input
                                id="remember"
                                name="remember"
                                type="checkbox"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 rounded border-stone-300 text-[#123524] accent-[#123524] focus:ring-[#123524]/20"
                            >
                            <span class="text-sm text-stone-600">Ingat saya</span>
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-[#123524] hover:bg-[#0B2217] px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        <span>Masuk</span>
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14" />
                            <path d="m12 5 7 7-7 7" />
                        </svg>
                    </button>
                </form>

                <div class="mt-8 pt-6 border-t border-stone-100">
                    <p class="text-xs text-stone-400 leading-relaxed">
                        Pendaftaran anggota baru dan reset kata sandi dikelola oleh pengurus koperasi.
                    </p>
                </div>

                <p class="mt-8 text-xs text-stone-400 lg:hidden">
                    &copy; {{ date('Y') }} Koperasi Jasa Berkah Saciba
                </p>
            </div>
        </main>
    </div>

    <script>
        const toggleButton = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        const eyeOffIcon = document.getElementById('eyeOffIcon');

        if (toggleButton && passwordInput) {
            toggleButton.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeIcon?.classList.toggle('hidden', isHidden);
                eyeOffIcon?.classList.toggle('hidden', !isHidden);
            });
        }
    </script>
</body>
</html>
