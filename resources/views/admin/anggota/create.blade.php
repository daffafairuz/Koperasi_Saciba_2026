@extends('layouts.admin')

@section('title', 'Tambah Anggota Baru')
@section('header', 'Pendaftaran Anggota Baru')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-semibold text-text-main">Form Anggota Baru</h2>
                <p class="text-sm text-text-muted mt-0.5">
                    Dompet simpanan anggota dibuat otomatis dengan tarif Simpanan Pokok
                    <span class="tabular-nums font-medium text-text-main">{{ format_rupiah($nominalSimpananPokokDefault) }}</span> (status BELUM BAYAR).
                </p>
            </div>
            <a
                href="{{ route('admin.anggota.index') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-3.5 py-2 text-xs font-medium text-text-main transition-colors duration-150 shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7" />
                    <path d="M19 12H5" />
                </svg>
                <span>Kembali</span>
            </a>
        </div>

        <div class="bg-surface-card border border-surface-border rounded-xl p-6">
            @if ($errors->any())
                <div class="mb-5 rounded-lg bg-status-danger-bg border border-status-danger-text/20 p-4 text-sm text-status-danger-text">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.anggota.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nomor_anggota" class="block text-xs font-medium text-text-muted">Nomor Anggota</label>
                        <input
                            id="nomor_anggota"
                            name="nomor_anggota"
                            type="text"
                            required
                            value="{{ old('nomor_anggota') }}"
                            placeholder="Contoh: K.10.201"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>

                    <div>
                        <label for="tanggal_gabung" class="block text-xs font-medium text-text-muted">Tanggal Gabung</label>
                        <input
                            id="tanggal_gabung"
                            name="tanggal_gabung"
                            type="date"
                            required
                            value="{{ old('tanggal_gabung', now()->toDateString()) }}"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>
                </div>

                <div>
                    <label for="nama_lengkap" class="block text-xs font-medium text-text-muted">Nama Lengkap</label>
                    <input
                        id="nama_lengkap"
                        name="nama_lengkap"
                        type="text"
                        required
                        value="{{ old('nama_lengkap') }}"
                        placeholder="Masukkan nama lengkap sesuai KTP"
                        class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="no_hp" class="block text-xs font-medium text-text-muted">Nomor HP (Login)</label>
                        <input
                            id="no_hp"
                            name="no_hp"
                            type="tel"
                            required
                            value="{{ old('no_hp') }}"
                            placeholder="081234567890"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                        <p class="mt-1 text-xs text-text-muted">Format 628 atau 8 otomatis disesuaikan ke 08.</p>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-medium text-text-muted">Kata Sandi Awal</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            minlength="6"
                            placeholder="Minimal 6 karakter"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label for="peran" class="block text-xs font-medium text-text-muted">Peran Akun</label>
                        <select
                            id="peran"
                            name="peran"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                            <option value="{{ \App\Models\User::PERAN_ANGGOTA }}" @selected(old('peran', \App\Models\User::PERAN_ANGGOTA) === \App\Models\User::PERAN_ANGGOTA)>ANGGOTA</option>
                            <option value="{{ \App\Models\User::PERAN_ADMIN }}" @selected(old('peran') === \App\Models\User::PERAN_ADMIN)>ADMIN (Pengurus)</option>
                        </select>
                    </div>

                    <div class="pt-2 sm:pt-5">
                        <input type="hidden" name="wajib_simpanan" value="0">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input
                                type="checkbox"
                                name="wajib_simpanan"
                                value="1"
                                @checked(old('wajib_simpanan', '1'))
                                class="h-4 w-4 rounded border-surface-border text-brand-secondary focus:ring-brand-secondary"
                            >
                            <span class="text-sm font-medium text-text-main">Wajib Simpanan Bulanan (SW)</span>
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-surface-border flex items-center justify-end gap-3">
                    <a
                        href="{{ route('admin.anggota.index') }}"
                        class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main transition-colors duration-150"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        Simpan Anggota Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
