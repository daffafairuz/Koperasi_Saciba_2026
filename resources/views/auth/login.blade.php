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
    </style>
</head>
<body class="min-h-screen bg-surface-bg text-text-main antialiased">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Panel Informasi Koperasi (Flat Slate 800) --}}
        <section class="hidden lg:flex lg:col-span-6 xl:col-span-7 flex-col justify-between bg-brand-primary text-white p-10 xl:p-16 border-r border-slate-700/60">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-lg bg-brand-secondary text-white flex items-center justify-center shrink-0">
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
                <div>
                    <p class="font-display text-base font-semibold text-white">Koperasi Jasa Berkah Saciba</p>
                    <p class="text-xs text-slate-300">Sistem Simpan Pinjam &amp; Pencatatan Anggota</p>
                </div>
            </div>

            <div class="max-w-lg space-y-8 my-auto py-10">
                <div class="space-y-4">
                    <h1 class="font-display text-3xl sm:text-4xl font-bold leading-tight text-white">
                        Pencatatan koperasi yang tertib, jelas, dan mudah dicek.
                    </h1>
                    <p class="text-base text-slate-300 leading-relaxed max-w-prose">
                        Akses data simpanan pokok, simpanan wajib, jadwal cicilan, dan riwayat setoran secara langsung dari akun anggota maupun pengurus.
                    </p>
                </div>

                <div class="divide-y divide-slate-700 border-t border-b border-slate-700">
                    <div class="py-4 flex items-start gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-brand-secondary shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1" />
                            <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4" />
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-white">Rekap Simpanan Teratur</p>
                            <p class="text-xs text-slate-300 mt-0.5">Simpanan Pokok, Simpanan Wajib, dan status tagihan bulanan tercatat rapi per anggota.</p>
                        </div>
                    </div>

                    <div class="py-4 flex items-start gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-brand-secondary shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                            <path d="m9 12 2 2 4-4" />
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-white">Pinjaman Uang 0% &amp; Barang Terukur</p>
                            <p class="text-xs text-slate-300 mt-0.5">Jadwal angsuran dibuat otomatis dan dapat dipantau sisa tagihannya setiap saat.</p>
                        </div>
                    </div>

                    <div class="py-4 flex items-start gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-brand-secondary shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                            <path d="M14 2v6h6" />
                            <path d="M16 13H8" />
                            <path d="M16 17H8" />
                        </svg>
                        <div>
                            <p class="text-sm font-semibold text-white">Bukti Setoran Permanen</p>
                            <p class="text-xs text-slate-300 mt-0.5">Setiap pembayaran menampilkan alokasi pos simpanan maupun cicilan pinjaman.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-700 text-xs text-slate-400">
                &copy; {{ date('Y') }} Koperasi Jasa Berkah Saciba
            </div>
        </section>

        {{-- Form Login --}}
        <section class="lg:col-span-6 xl:col-span-5 flex flex-col justify-center bg-surface-bg px-5 py-10 sm:px-10 lg:px-12">
            <div class="w-full max-w-md mx-auto">
                {{-- Header Mobile --}}
                <div class="lg:hidden mb-6 rounded-xl bg-brand-primary text-white p-5 flex items-center gap-3">
                    <div class="h-10 w-10 rounded-lg bg-brand-secondary text-white flex items-center justify-center shrink-0">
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
                    <div>
                        <h1 class="font-display text-base font-semibold text-white">Koperasi Jasa Berkah Saciba</h1>
                        <p class="text-xs text-slate-300">Portal Anggota &amp; Pengurus</p>
                    </div>
                </div>

                <div class="bg-surface-card rounded-xl border border-surface-border p-6 sm:p-8">
                    <div class="mb-6">
                        <h2 class="font-display text-2xl font-semibold text-text-main">Masuk ke Akun</h2>
                        <p class="mt-1 text-sm text-text-muted">
                            Gunakan nomor HP terdaftar dan kata sandi keanggotaan Anda.
                        </p>
                    </div>

                    @if ($errors->any())
                        <div class="mb-5 rounded-lg bg-status-danger-bg border border-status-danger-text/20 p-3.5 text-sm text-status-danger-text" role="alert">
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
                            <label for="no_hp" class="block text-xs font-medium text-text-muted">
                                Nomor HP
                            </label>
                            <div class="mt-1.5 relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-text-muted">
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
                                    class="block w-full rounded-lg border @error('no_hp') border-status-danger-text focus:border-status-danger-text @else border-surface-border focus:border-brand-secondary @enderror bg-surface-card pl-10 pr-4 py-2 text-sm tabular-nums text-text-main placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                                >
                            </div>
                            <p class="mt-1.5 text-xs text-text-muted">
                                Awalan 08, 628, atau 8 otomatis disesuaikan.
                            </p>
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-medium text-text-muted">
                                Kata Sandi
                            </label>
                            <div class="mt-1.5 relative">
                                <div class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-text-muted">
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
                                    class="block w-full rounded-lg border @error('password') border-status-danger-text focus:border-status-danger-text @else border-surface-border focus:border-brand-secondary @enderror bg-surface-card pl-10 pr-10 py-2 text-sm text-text-main placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                                >
                                <button
                                    type="button"
                                    id="togglePassword"
                                    aria-label="Tampilkan atau sembunyikan kata sandi"
                                    class="absolute inset-y-0 right-0 px-3 flex items-center text-text-muted hover:text-text-main focus:outline-none cursor-pointer"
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

                        <div class="flex items-center justify-between">
                            <label for="remember" class="inline-flex items-center gap-2 cursor-pointer select-none">
                                <input
                                    id="remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    @checked(old('remember'))
                                    class="h-4 w-4 rounded border-surface-border text-brand-secondary focus:ring-brand-secondary"
                                >
                                <span class="text-sm text-text-muted">Ingat saya</span>
                            </label>
                        </div>

                        <button
                            type="submit"
                            class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2.5 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                        >
                            <span>Masuk</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14" />
                                <path d="m12 5 7 7-7 7" />
                            </svg>
                        </button>
                    </form>

                    <div class="mt-6 pt-5 border-t border-surface-border">
                        <p class="text-xs text-text-muted">
                            Pendaftaran anggota baru dan reset kata sandi dikelola oleh pengurus koperasi.
                        </p>
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-text-muted lg:hidden">
                    &copy; {{ date('Y') }} Koperasi Jasa Berkah Saciba
                </p>
            </div>
        </section>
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
