@extends('layouts.anggota')

@section('title', 'Beranda Anggota')

@section('content')
    <div class="space-y-6">
        {{-- Ringkasan Identitas Anggota --}}
        <section class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="font-display text-2xl font-semibold text-text-main">{{ $anggota->nama_lengkap }}</h1>
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $anggota->status === \App\Models\User::STATUS_AKTIF ? 'bg-status-success-bg text-status-success-text' : 'bg-status-danger-bg text-status-danger-text' }}">
                        {{ $anggota->status }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-text-muted">
                    No. Anggota <span class="tabular-nums font-medium text-text-main">{{ $anggota->nomor_anggota }}</span>
                    &middot; Bergabung <span class="tabular-nums">{{ $anggota->tanggal_gabung->translatedFormat('d M Y') }}</span>
                </p>
            </div>
            <a
                href="{{ route('anggota.simpanan') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150 self-start sm:self-auto"
            >
                <span>Rincian Simpanan</span>
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="m12 5 7 7-7 7" />
                </svg>
            </a>
        </section>

        {{-- 3 Kartu KPI Anggota --}}
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Total Simpanan Akhir</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($simpanan?->total_simpanan_akhir ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">
                    Pokok {{ format_rupiah($simpanan?->nominal_simpanan_pokok ?? 0) }} &middot; Wajib {{ format_rupiah($simpanan?->total_simpanan_wajib ?? 0) }}
                </p>
                @if ($simpanan?->periode_sw_terakhir)
                    <p class="mt-1 text-xs text-status-success-text font-medium">
                        SW lunas s.d. {{ format_periode($simpanan->periode_sw_terakhir) }}
                    </p>
                @endif
            </div>

            <a href="{{ route('anggota.simpanan') }}" class="bg-surface-card border border-surface-border rounded-xl p-5 hover:border-brand-secondary/50 transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-text-muted">Tunggakan Simpanan Wajib</p>
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $jumlahBulanTunggakan > 0 ? 'bg-status-danger-bg text-status-danger-text' : 'bg-status-success-bg text-status-success-text' }}">
                        {{ $jumlahBulanTunggakan > 0 ? $jumlahBulanTunggakan.' Bulan' : 'Lunas' }}
                    </span>
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums {{ $jumlahBulanTunggakan > 0 ? 'text-status-danger-text' : 'text-status-success-text' }}">
                    {{ format_rupiah($totalTunggakanSw) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">
                    {{ $jumlahBulanTunggakan > 0 ? 'Dapat diselesaikan lewat pengurus koperasi.' : 'Tidak ada tunggakan saat ini.' }}
                </p>
            </a>

            <a href="{{ route('anggota.pinjaman') }}" class="bg-surface-card border border-surface-border rounded-xl p-5 hover:border-brand-secondary/50 transition-colors">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-text-muted">Sisa Pinjaman</p>
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $jumlahPinjamanAktif > 0 ? 'bg-status-warning-bg text-status-warning-text' : 'bg-status-success-bg text-status-success-text' }}">
                        {{ $jumlahPinjamanAktif }} Aktif
                    </span>
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($totalSisaPinjaman) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">
                    {{ $jumlahPinjamanAktif > 0 ? 'Lihat jadwal angsuran Anda.' : 'Tidak ada pinjaman berjalan.' }}
                </p>
            </a>
        </section>

        {{-- 3 Transaksi Terakhir --}}
        <section class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-surface-border flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-text-main">3 Transaksi Terakhir</h2>
                    <p class="text-xs text-text-muted">Setoran terbaru yang sudah tercatat di kas koperasi.</p>
                </div>
                <a href="{{ route('anggota.riwayat') }}" class="inline-flex items-center gap-1 text-xs font-medium text-brand-secondary hover:text-brand-secondary-hover transition-colors">
                    <span>Semua Riwayat</span>
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14" />
                        <path d="m12 5 7 7-7 7" />
                    </svg>
                </a>
            </div>

            @if ($pembayaranTerakhir->isEmpty())
                <div class="p-8 text-center text-sm text-text-muted">
                    Belum ada riwayat pembayaran yang tercatat.
                </div>
            @else
                <div class="divide-y divide-surface-border">
                    @foreach ($pembayaranTerakhir as $pembayaran)
                        <div class="px-5 py-4 flex items-center justify-between gap-4 hover:bg-stone-50/70 transition-colors">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="tabular-nums text-sm font-semibold text-text-main">{{ $pembayaran->nomor_transaksi }}</span>
                                    <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                                        {{ $pembayaran->metode_bayar }}
                                    </span>
                                    <span class="inline-flex items-center rounded-md bg-status-success-bg px-2 py-0.5 text-xs font-medium text-status-success-text">
                                        {{ $pembayaran->detailPembayaran->count() }} pos
                                    </span>
                                </div>
                                <p class="mt-0.5 text-xs text-text-muted truncate">
                                    <span class="tabular-nums">{{ $pembayaran->tanggal_bayar->translatedFormat('d M Y, H:i') }}</span>
                                    @if ($pembayaran->diinputOleh)
                                        &middot; Dicatat oleh {{ $pembayaran->diinputOleh->nama_lengkap }}
                                    @endif
                                </p>
                            </div>
                            <p class="tabular-nums text-sm font-semibold text-text-main shrink-0">
                                {{ format_rupiah($pembayaran->total_bayar) }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
