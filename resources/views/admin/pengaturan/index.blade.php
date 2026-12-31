@extends('layouts.admin')

@section('title', 'Pengaturan Koperasi')
@section('header', 'Pengaturan Tarif Koperasi')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- 3 Kartu Tarif Aktif --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Simpanan Pokok Aktif</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($pengaturan?->nominal_simpanan_pokok ?? 100000) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">Dibayar 1 kali saat pendaftaran anggota.</p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Simpanan Wajib Aktif</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($pengaturan?->nominal_simpanan_wajib ?? 50000) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">Tarif tagihan bulanan anggota aktif.</p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Margin Pinjaman Barang</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ number_format((float) ($pengaturan?->persen_margin_barang ?? 15), 2, ',', '.') }}%
                </p>
                <p class="mt-1.5 text-xs text-text-muted">Tenor &gt;10 bln dikenakan 2&times; margin dasar.</p>
            </div>
        </section>

        {{-- Info Pembaruan Terakhir --}}
        <section class="bg-surface-card border border-surface-border rounded-xl px-5 py-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-text-muted">
            <div class="flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                    <path d="m9 12 2 2 4-4" />
                </svg>
                <span>
                    <span class="font-medium text-text-main">Terakhir diperbarui oleh:</span>
                    @if ($pengaturan?->diperbaruiOleh)
                        {{ $pengaturan->diperbaruiOleh->nama_lengkap }}
                        (<span class="tabular-nums">{{ $pengaturan->diperbaruiOleh->nomor_anggota }}</span>)
                    @else
                        Sistem / Default Awal
                    @endif
                </span>
            </div>
            <div class="tabular-nums">
                <span class="font-medium text-text-main">Waktu:</span>
                {{ $pengaturan?->diperbarui_pada ? $pengaturan->diperbarui_pada->translatedFormat('d M Y, H:i') : '-' }}
            </div>
        </section>

        {{-- Catatan Tidak Retroaktif --}}
        <section class="rounded-xl bg-status-warning-bg border border-status-warning-text/20 p-4 text-sm text-status-warning-text" role="note">
            <div class="flex items-start gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10" />
                    <path d="M12 16v-4" />
                    <path d="M12 8h.01" />
                </svg>
                <div class="space-y-0.5">
                    <p class="font-semibold text-xs uppercase tracking-wider">Perubahan Tarif Tidak Retroaktif</p>
                    <p class="text-xs leading-relaxed">
                        Perubahan tarif hanya berlaku untuk pendaftaran anggota baru, penerbitan tagihan Simpanan Wajib periode berikutnya, dan pencairan pinjaman barang baru. Tagihan dan jadwal cicilan lama tidak ikut berubah.
                    </p>
                </div>
            </div>
        </section>

        {{-- Form Pembaruan Tarif --}}
        <section class="bg-surface-card border border-surface-border rounded-xl p-6">
            <div class="mb-5">
                <h2 class="font-display text-lg font-semibold text-text-main">Perbarui Tarif Koperasi</h2>
                <p class="text-xs text-text-muted mt-0.5">Masukkan nominal dalam Rupiah penuh dan persentase margin barang (0–100%).</p>
            </div>

            @if ($errors->any())
                <div class="mb-5 rounded-lg bg-status-danger-bg border border-status-danger-text/20 p-4 text-sm text-status-danger-text">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="space-y-5">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nominal_simpanan_pokok" class="block text-xs font-medium text-text-muted">
                            Nominal Simpanan Pokok (Rp)
                        </label>
                        <input
                            id="nominal_simpanan_pokok"
                            name="nominal_simpanan_pokok"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            value="{{ old('nominal_simpanan_pokok', (float) ($pengaturan?->nominal_simpanan_pokok ?? 100000)) }}"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>

                    <div>
                        <label for="nominal_simpanan_wajib" class="block text-xs font-medium text-text-muted">
                            Nominal Simpanan Wajib / Bulan (Rp)
                        </label>
                        <input
                            id="nominal_simpanan_wajib"
                            name="nominal_simpanan_wajib"
                            type="number"
                            step="0.01"
                            min="0"
                            required
                            value="{{ old('nominal_simpanan_wajib', (float) ($pengaturan?->nominal_simpanan_wajib ?? 50000)) }}"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>
                </div>

                <div class="max-w-sm">
                    <label for="persen_margin_barang" class="block text-xs font-medium text-text-muted">
                        Persentase Margin Pinjaman Barang (%)
                    </label>
                    <input
                        id="persen_margin_barang"
                        name="persen_margin_barang"
                        type="number"
                        step="0.01"
                        min="0"
                        max="100"
                        required
                        value="{{ old('persen_margin_barang', (float) ($pengaturan?->persen_margin_barang ?? 15)) }}"
                        class="mt-1.5 block w-full rounded-lg border border-surface-border px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >
                    <p class="mt-1 text-xs text-text-muted">Contoh: 15 untuk margin dasar 15% (tenor &gt;10 bln otomatis 2&times;).</p>
                </div>

                <div class="pt-4 border-t border-surface-border flex items-center justify-end">
                    <button
                        type="submit"
                        class="rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        Simpan Pengaturan Tarif
                    </button>
                </div>
            </form>
        </section>

        {{-- Pemicu Manual Tagihan SW Bulanan --}}
        <section class="bg-surface-card border border-surface-border rounded-xl p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                    Jadwal otomatis: tanggal 1 pukul 00:05 WIB
                </span>
                <h2 class="font-display text-lg font-semibold text-text-main">Penerbitan Tagihan Simpanan Wajib</h2>
                <p class="text-xs sm:text-sm text-text-muted max-w-prose">
                    Pemicu manual untuk menerbitkan tagihan bulan berjalan (<strong class="text-text-main">{{ format_periode(now('Asia/Jakarta')->format('Ym')) }}</strong>). Anggota yang sudah memiliki tagihan otomatis dilewati.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.pengaturan.generate-sw') }}" class="shrink-0">
                @csrf
                <button
                    type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8" />
                        <path d="M21 3v5h-5" />
                    </svg>
                    <span>Terbitkan Tagihan SW Bulan Ini</span>
                </button>
            </form>
        </section>
    </div>
@endsection
