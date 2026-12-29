@extends('layouts.admin')

@section('title', 'Detail Anggota — '.$anggota->nama_lengkap)
@section('header', 'Detail Profil Anggota')

@section('content')
    @php
        $defaultStatusBaru = $anggota->isAktif() ? \App\Models\User::STATUS_KELUAR : \App\Models\User::STATUS_AKTIF;
    @endphp
    <div
        x-data="{
            modalStatusOpen: {{ $errors->ubahStatus->any() ? 'true' : 'false' }},
            modalPasswordOpen: {{ $errors->resetPassword->any() ? 'true' : 'false' }},
            statusBaru: @js(old('status_baru', $defaultStatusBaru)),
            isOnlyActiveAdmin: {{ $isOnlyActiveAdmin ? 'true' : 'false' }}
        }"
        @keydown.escape.window="modalStatusOpen = false; modalPasswordOpen = false"
        class="max-w-7xl mx-auto space-y-6"
    >
        {{-- Header Profil --}}
        <div class="bg-surface-card border border-surface-border rounded-xl p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ route('admin.anggota.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-text-muted hover:text-text-main transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m12 19-7-7 7-7" />
                                <path d="M19 12H5" />
                            </svg>
                            <span>Daftar Anggota</span>
                        </a>
                        <span class="text-surface-border">/</span>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $anggota->isAktif() ? 'bg-status-success-bg text-status-success-text' : 'bg-status-danger-bg text-status-danger-text' }}">
                            {{ $anggota->status }}
                        </span>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $anggota->isAdmin() ? 'bg-brand-primary text-white' : 'bg-slate-100 text-text-muted' }}">
                            {{ $anggota->peran }}
                        </span>
                    </div>

                    <h2 class="mt-2 font-display text-2xl font-semibold text-text-main">{{ $anggota->nama_lengkap }}</h2>
                    <p class="mt-1 text-sm text-text-muted">
                        <span class="tabular-nums font-medium text-text-main">{{ $anggota->nomor_anggota }}</span>
                        &middot; HP: <span class="tabular-nums font-medium text-text-main">{{ $anggota->no_hp }}</span>
                        &middot; Gabung <span class="tabular-nums">{{ $anggota->tanggal_gabung->translatedFormat('d M Y') }}</span>
                        @if ($anggota->tanggal_keluar)
                            &middot; Keluar <span class="tabular-nums text-status-danger-text font-medium">{{ $anggota->tanggal_keluar->translatedFormat('d M Y') }}</span>
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <a
                        href="{{ route('admin.anggota.edit', $anggota) }}"
                        class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-xs font-medium text-text-main transition-colors duration-150"
                    >
                        Edit Profil
                    </a>

                    <button
                        type="button"
                        @click="modalPasswordOpen = true"
                        class="rounded-lg border border-status-warning-text/25 bg-status-warning-bg px-4 py-2 text-xs font-medium text-status-warning-text hover:opacity-90 transition-opacity cursor-pointer"
                    >
                        Reset Password
                    </button>

                    <button
                        type="button"
                        @click="modalStatusOpen = true"
                        class="rounded-lg px-4 py-2 text-xs font-medium text-white transition-colors duration-150 cursor-pointer {{ $anggota->isAktif() ? 'bg-status-danger-text hover:opacity-90' : 'bg-brand-secondary hover:bg-brand-secondary-hover' }}"
                    >
                        {{ $anggota->isAktif() ? 'Ubah Status (Soft-Exit)' : 'Re-aktivasi Anggota' }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Ringkasan Simpanan --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Total Simpanan Akhir</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">{{ format_rupiah($anggota->simpanan?->total_simpanan_akhir ?? 0) }}</p>
                <p class="mt-1.5 text-xs text-text-muted">
                    SW terakhir: {{ format_periode($anggota->simpanan?->periode_sw_terakhir) }}
                </p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-text-muted">Simpanan Pokok</p>
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $anggota->simpanan?->status_simpanan_pokok === \App\Models\SimpananAnggota::STATUS_POKOK_LUNAS ? 'bg-status-success-bg text-status-success-text' : 'bg-status-danger-bg text-status-danger-text' }}">
                        {{ $anggota->simpanan?->status_simpanan_pokok === \App\Models\SimpananAnggota::STATUS_POKOK_LUNAS ? 'LUNAS' : 'BELUM BAYAR' }}
                    </span>
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($anggota->simpanan?->nominal_simpanan_pokok ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">
                    Wajib SW: {{ $anggota->wajib_simpanan ? 'Ya' : 'Tidak' }}
                </p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Saldo Awal SW</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($anggota->simpanan?->saldo_sw_awal ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">Saldo pindahan tutup buku.</p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Total Simpanan Wajib</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($anggota->simpanan?->total_simpanan_wajib ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">Akumulasi saldo awal + setoran SW.</p>
            </div>
        </section>

        {{-- Daftar Pinjaman Anggota --}}
        <section class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-surface-border">
                <h3 class="font-display text-lg font-semibold text-text-main">Daftar Pinjaman ({{ $anggota->pinjaman->count() }})</h3>
                <p class="text-xs text-text-muted">Pinjaman uang (0%) dan pinjaman barang milik anggota.</p>
            </div>

            @if ($anggota->pinjaman->isEmpty())
                <div class="p-8 text-center text-sm text-text-muted">
                    Anggota ini belum memiliki catatan pinjaman.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Nomor &amp; Jenis</th>
                                <th class="px-5 py-3 text-left">Tanggal Cair</th>
                                <th class="px-5 py-3 text-right">Total Tagihan</th>
                                <th class="px-5 py-3 text-right">Sisa Tagihan</th>
                                <th class="px-5 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($anggota->pinjaman as $pinjaman)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <p class="tabular-nums font-medium text-text-main">
                                            {{ $pinjaman->nomor_pinjaman }}
                                            <span class="ml-1 inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $pinjaman->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG ? 'bg-slate-100 text-text-main' : 'bg-status-success-bg text-status-success-text' }}">
                                                {{ $pinjaman->jenis_pinjaman }}
                                            </span>
                                        </p>
                                        @if ($pinjaman->nama_barang)
                                            <p class="text-xs text-text-muted mt-0.5">{{ $pinjaman->nama_barang }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-text-muted tabular-nums whitespace-nowrap">
                                        {{ $pinjaman->tanggal_cair->translatedFormat('d M Y') }} ({{ $pinjaman->tenor_bulan }} bln)
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-text-main whitespace-nowrap">
                                        {{ format_rupiah($pinjaman->total_tagihan) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums font-semibold {{ $pinjaman->status === \App\Models\Pinjaman::STATUS_BERJALAN ? 'text-status-danger-text' : 'text-status-success-text' }} whitespace-nowrap">
                                        {{ format_rupiah($pinjaman->sisa_tagihan) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $pinjaman->status === \App\Models\Pinjaman::STATUS_BERJALAN ? 'bg-status-warning-bg text-status-warning-text' : 'bg-status-success-bg text-status-success-text' }}">
                                            {{ $pinjaman->status }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Riwayat Perubahan Status --}}
        <section class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-surface-border">
                <h3 class="font-display text-lg font-semibold text-text-main">Riwayat Perubahan Status Keanggotaan</h3>
                <p class="text-xs text-text-muted">Catatan proses Soft-Exit dan Re-aktivasi anggota.</p>
            </div>

            @if ($anggota->riwayatStatus->isEmpty())
                <div class="p-8 text-center text-sm text-text-muted">
                    Belum ada riwayat perubahan status untuk anggota ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Waktu Perubahan</th>
                                <th class="px-5 py-3 text-left">Perubahan Status</th>
                                <th class="px-5 py-3 text-left">Alasan</th>
                                <th class="px-5 py-3 text-left">Disetujui Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($anggota->riwayatStatus as $riwayat)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-3.5 text-text-muted tabular-nums whitespace-nowrap">
                                        {{ ($riwayat->tanggal_disetujui ?? $riwayat->created_at)->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-medium text-text-muted">{{ $riwayat->status_sebelumnya }}</span>
                                        <span class="mx-1 text-text-muted">&rarr;</span>
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $riwayat->status_baru === \App\Models\RiwayatStatusAnggota::STATUS_AKTIF ? 'bg-status-success-bg text-status-success-text' : 'bg-status-danger-bg text-status-danger-text' }}">
                                            {{ $riwayat->status_baru }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-text-main">
                                        {{ $riwayat->alasan ?: '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-text-muted whitespace-nowrap">
                                        {{ $riwayat->disetujuiOleh?->nama_lengkap ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Modal 1: Ubah Status Keanggotaan --}}
        <div
            x-show="modalStatusOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
            @click.self="modalStatusOpen = false"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-status-title"
        >
            <div class="w-full max-w-md rounded-xl bg-surface-card border border-surface-border p-6 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="modal-status-title" class="font-display text-lg font-semibold text-text-main">
                            Ubah Status Keanggotaan
                        </h3>
                        <p class="mt-1 text-xs text-text-muted">
                            Data anggota berstatus KELUAR tidak dihapus, tetapi akses login otomatis diblokir.
                        </p>
                    </div>
                    <button type="button" @click="modalStatusOpen = false" aria-label="Tutup modal" class="rounded-lg p-1 text-text-muted hover:bg-slate-50 hover:text-text-main cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                @if ($errors->ubahStatus->any())
                    <div class="rounded-lg bg-status-danger-bg border border-status-danger-text/20 p-3 text-xs text-status-danger-text">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->ubahStatus->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.anggota.status', $anggota) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="status_baru" class="block text-xs font-medium text-text-muted">Status Baru</label>
                        <select
                            id="status_baru"
                            name="status_baru"
                            x-model="statusBaru"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                            <option value="{{ \App\Models\User::STATUS_KELUAR }}">
                                KELUAR (Nonaktifkan / Soft-Exit){{ $isOnlyActiveAdmin ? ' — Terkunci' : '' }}
                            </option>
                            <option value="{{ \App\Models\User::STATUS_AKTIF }}">
                                AKTIF (Aktifkan Kembali)
                            </option>
                        </select>

                        @if ($isOnlyActiveAdmin)
                            <div
                                x-show="statusBaru === '{{ \App\Models\User::STATUS_KELUAR }}'"
                                x-cloak
                                class="mt-2.5 flex items-start gap-2 rounded-lg bg-status-warning-bg border border-status-warning-text/20 px-3 py-2.5 text-xs text-status-warning-text"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z" />
                                    <path d="M12 8v4" />
                                    <path d="M12 16h.01" />
                                </svg>
                                <span>Status keanggotaan tidak dapat dinonaktifkan (KELUAR) karena akun ini adalah satu-satunya Admin yang aktif. Tambahkan akun Admin aktif lain terlebih dahulu untuk mencegah system lockout.</span>
                            </div>
                        @endif
                    </div>

                    <div>
                        <label for="alasan" class="block text-xs font-medium text-text-muted">Alasan Perubahan Status</label>
                        <textarea
                            id="alasan"
                            name="alasan"
                            rows="3"
                            required
                            placeholder="Tuliskan alasan pengunduran diri atau re-aktivasi..."
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >{{ old('alasan') }}</textarea>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="modalStatusOpen = false"
                            class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-xs font-medium text-text-main cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="isOnlyActiveAdmin && statusBaru === '{{ \App\Models\User::STATUS_KELUAR }}'"
                            :class="isOnlyActiveAdmin && statusBaru === '{{ \App\Models\User::STATUS_KELUAR }}' ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-status-danger-text hover:opacity-90 text-white cursor-pointer'"
                            class="rounded-lg px-4 py-2 text-xs font-medium transition-colors"
                        >
                            Simpan Perubahan Status
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal 2: Reset Password Anggota --}}
        <div
            x-show="modalPasswordOpen"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
            @click.self="modalPasswordOpen = false"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-password-title"
        >
            <div class="w-full max-w-md rounded-xl bg-surface-card border border-surface-border p-6 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="modal-password-title" class="font-display text-lg font-semibold text-text-main">
                            Reset Password Anggota
                        </h3>
                        <p class="mt-1 text-xs text-text-muted">
                            Atur kata sandi baru untuk {{ $anggota->nama_lengkap }} (<span class="tabular-nums">{{ $anggota->no_hp }}</span>).
                        </p>
                    </div>
                    <button type="button" @click="modalPasswordOpen = false" aria-label="Tutup modal" class="rounded-lg p-1 text-text-muted hover:bg-slate-50 hover:text-text-main cursor-pointer">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                @if ($errors->resetPassword->any())
                    <div class="rounded-lg bg-status-danger-bg border border-status-danger-text/20 p-3 text-xs text-status-danger-text">
                        <ul class="list-disc pl-4 space-y-1">
                            @foreach ($errors->resetPassword->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.anggota.reset-password', $anggota) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="password_baru" class="block text-xs font-medium text-text-muted">Kata Sandi Baru</label>
                        <input
                            id="password_baru"
                            name="password_baru"
                            type="password"
                            required
                            minlength="6"
                            placeholder="Minimal 6 karakter"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>

                    <div>
                        <label for="password_baru_confirmation" class="block text-xs font-medium text-text-muted">Konfirmasi Kata Sandi Baru</label>
                        <input
                            id="password_baru_confirmation"
                            name="password_baru_confirmation"
                            type="password"
                            required
                            minlength="6"
                            placeholder="Ulangi kata sandi baru"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="modalPasswordOpen = false"
                            class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-xs font-medium text-text-main cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2 text-xs font-medium text-white cursor-pointer"
                        >
                            Simpan Kata Sandi Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
