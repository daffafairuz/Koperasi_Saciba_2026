@extends('layouts.admin')

@section('title', 'Riwayat Pembayaran Anggota')
@section('header', 'Pembayaran Gabungan')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Header & Aksi --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-text-main">Riwayat Struk Pembayaran Anggota</h2>
                <p class="text-sm text-text-muted mt-0.5">
                    Satu struk dapat menggabungkan Simpanan Pokok, Simpanan Wajib (termasuk bayar di muka), dan Cicilan Pinjaman.
                </p>
            </div>
            <a
                href="{{ route('admin.pembayaran.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 self-start sm:self-auto"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Input Pembayaran Baru</span>
            </a>
        </div>

        {{-- Filter Bar --}}
        <section class="rounded-xl bg-surface-card border border-surface-border p-4">
            <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="flex flex-col md:flex-row md:items-center gap-3">
                <div class="flex-1 relative">
                    <div class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-text-muted">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>
                    </div>
                    <input
                        type="search"
                        name="q"
                        value="{{ $keyword }}"
                        placeholder="Cari nomor transaksi, nama anggota, atau nomor anggota..."
                        class="w-full rounded-lg border border-surface-border bg-surface-card pl-9 pr-4 py-2 text-sm text-text-main placeholder:text-text-muted focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <select
                        name="metode_bayar"
                        class="rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >
                        <option value="SEMUA" @selected($metodeFilter === 'SEMUA')>Semua Metode</option>
                        <option value="{{ \App\Models\PembayaranAnggota::METODE_TUNAI }}" @selected($metodeFilter === \App\Models\PembayaranAnggota::METODE_TUNAI)>TUNAI</option>
                        <option value="{{ \App\Models\PembayaranAnggota::METODE_TRANSFER }}" @selected($metodeFilter === \App\Models\PembayaranAnggota::METODE_TRANSFER)>TRANSFER</option>
                    </select>

                    <button
                        type="submit"
                        class="rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        Cari
                    </button>

                    @if ($keyword !== '' || $metodeFilter !== 'SEMUA')
                        <a
                            href="{{ route('admin.pembayaran.index') }}"
                            class="rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel Riwayat Struk --}}
        <section class="rounded-xl bg-surface-card border border-surface-border overflow-hidden">
            @if ($daftarPembayaran->isEmpty())
                <div class="p-10 text-center text-sm text-text-muted">
                    Tidak ada riwayat struk pembayaran yang sesuai dengan filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-stone-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Nomor &amp; Tanggal</th>
                                <th class="px-5 py-3 text-left">Anggota</th>
                                <th class="px-5 py-3 text-center">Metode</th>
                                <th class="px-5 py-3 text-center">Item</th>
                                <th class="px-5 py-3 text-left">Petugas</th>
                                <th class="px-5 py-3 text-right">Total Bayar</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($daftarPembayaran as $pembayaran)
                                <tr class="hover:bg-stone-50/70 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="tabular-nums font-medium text-text-main">{{ $pembayaran->nomor_transaksi }}</p>
                                        <p class="text-xs text-text-muted tabular-nums">{{ $pembayaran->tanggal_bayar->translatedFormat('d M Y, H:i') }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="font-medium text-text-main">{{ $pembayaran->anggota->nama_lengkap }}</p>
                                        <p class="tabular-nums text-xs text-text-muted">{{ $pembayaran->anggota->nomor_anggota }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-main">
                                            {{ $pembayaran->metode_bayar }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md bg-status-success-bg px-2 py-0.5 text-xs font-medium text-status-success-text">
                                            {{ $pembayaran->detail_pembayaran_count }} alokasi
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-text-muted whitespace-nowrap">
                                        {{ $pembayaran->diinputOleh?->nama_lengkap ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums font-semibold text-status-success-text whitespace-nowrap">
                                        {{ format_rupiah($pembayaran->total_bayar) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.pembayaran.show', $pembayaran) }}"
                                            class="inline-flex items-center rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-3 py-1.5 text-xs font-medium text-text-main transition-colors duration-150"
                                        >
                                            Lihat Struk
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($daftarPembayaran->hasPages())
                    <div class="px-5 py-4 border-t border-surface-border">
                        {{ $daftarPembayaran->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
