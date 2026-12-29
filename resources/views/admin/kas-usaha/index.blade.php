@extends('layouts.admin')

@section('title', 'Buku Kas Usaha')
@section('header', 'Buku Kas Usaha')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Header & Aksi --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-text-main">Arus Kas Usaha &amp; Operasional</h2>
                <p class="text-sm text-text-muted mt-0.5">
                    Pencatatan pemasukan unit usaha (warung, sewa kantin) dan pengeluaran operasional secara permanen.
                </p>
            </div>
            <a
                href="{{ route('admin.kas-usaha.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 self-start sm:self-auto"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Catat Transaksi Kas</span>
            </a>
        </div>

        {{-- 3 Kartu Ringkasan Saldo --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-xl bg-brand-primary text-white border border-brand-primary p-5">
                <p class="text-xs font-medium text-slate-300">Total Kas Koperasi Saat Ini</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-white">{{ format_rupiah($totalKasKoperasi) }}</p>
                <p class="mt-1.5 text-xs text-slate-300">Saldo kas aktual termasuk setoran anggota dan pencairan pinjaman.</p>
            </div>

            <div class="rounded-xl bg-surface-card border border-surface-border p-5">
                <p class="text-xs font-medium text-text-muted">Total Pemasukan Usaha</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-status-success-text">{{ format_rupiah($totalPemasukanUsaha) }}</p>
                <p class="mt-1.5 text-xs text-text-muted">Akumulasi seluruh arus masuk di buku kas usaha.</p>
            </div>

            <div class="rounded-xl bg-surface-card border border-surface-border p-5">
                <p class="text-xs font-medium text-text-muted">Total Pengeluaran Usaha</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-status-danger-text">{{ format_rupiah($totalPengeluaranUsaha) }}</p>
                <p class="mt-1.5 text-xs text-text-muted">Akumulasi seluruh arus keluar (operasional, THR, dan lainnya).</p>
            </div>
        </section>

        {{-- Filter Transaksi --}}
        <section class="rounded-xl bg-surface-card border border-surface-border p-4">
            <form method="GET" action="{{ route('admin.kas-usaha.index') }}" class="flex flex-col md:flex-row md:items-center gap-3">
                <select
                    name="jenis_arus"
                    class="rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                >
                    <option value="SEMUA" @selected($jenisArusFilter === 'SEMUA')>Semua Jenis Arus</option>
                    <option value="{{ \App\Models\TransaksiKasUsaha::ARUS_MASUK }}" @selected($jenisArusFilter === \App\Models\TransaksiKasUsaha::ARUS_MASUK)>Arus MASUK</option>
                    <option value="{{ \App\Models\TransaksiKasUsaha::ARUS_KELUAR }}" @selected($jenisArusFilter === \App\Models\TransaksiKasUsaha::ARUS_KELUAR)>Arus KELUAR</option>
                </select>

                <select
                    name="kategori"
                    class="rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                >
                    <option value="SEMUA" @selected($kategoriFilter === 'SEMUA')>Semua Kategori</option>
                    @foreach ($kategoriTersedia as $kodeKategori => $labelKategori)
                        <option value="{{ $kodeKategori }}" @selected($kategoriFilter === $kodeKategori)>
                            {{ $labelKategori }} ({{ $kodeKategori }})
                        </option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button
                        type="submit"
                        class="rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        Terapkan Filter
                    </button>

                    @if ($jenisArusFilter !== 'SEMUA' || $kategoriFilter !== 'SEMUA')
                        <a
                            href="{{ route('admin.kas-usaha.index') }}"
                            class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel Riwayat Kas Usaha --}}
        <section class="rounded-xl bg-surface-card border border-surface-border overflow-hidden">
            <div class="px-5 py-3 bg-slate-50 border-b border-surface-border flex items-center gap-2 text-xs text-text-muted">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-text-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                </svg>
                <span>Transaksi kas yang telah dicatat tidak dapat dihapus atau diubah. Jika terjadi kekeliruan, catat transaksi koreksi balik.</span>
            </div>

            @if ($daftarTransaksi->isEmpty())
                <div class="p-10 text-center text-sm text-text-muted">
                    Tidak ada transaksi kas usaha yang sesuai dengan filter.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Nomor &amp; Tanggal</th>
                                <th class="px-5 py-3 text-center">Arus</th>
                                <th class="px-5 py-3 text-left">Kategori &amp; Keterangan</th>
                                <th class="px-5 py-3 text-left">Diinput Oleh</th>
                                <th class="px-5 py-3 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($daftarTransaksi as $transaksi)
                                @php
                                    $isMasuk = $transaksi->jenis_arus === \App\Models\TransaksiKasUsaha::ARUS_MASUK;
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="tabular-nums font-medium text-text-main">{{ $transaksi->nomor_transaksi }}</p>
                                        <p class="text-xs text-text-muted tabular-nums">{{ $transaksi->tanggal_transaksi->translatedFormat('d M Y') }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $isMasuk ? 'bg-status-success-bg text-status-success-text' : 'bg-status-danger-bg text-status-danger-text' }}">
                                            {{ $transaksi->jenis_arus }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-text-main">
                                            {{ $transaksi->kategori }}
                                        </span>
                                        <p class="mt-1 text-xs sm:text-sm text-text-main">{{ $transaksi->keterangan }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-text-muted whitespace-nowrap">
                                        {{ $transaksi->diinputOleh?->nama_lengkap ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums font-semibold whitespace-nowrap {{ $isMasuk ? 'text-status-success-text' : 'text-status-danger-text' }}">
                                        {{ $isMasuk ? '+' : '-' }}{{ format_rupiah($transaksi->nominal) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($daftarTransaksi->hasPages())
                    <div class="px-5 py-4 border-t border-surface-border">
                        {{ $daftarTransaksi->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
