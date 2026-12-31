@extends('layouts.admin')

@section('title', 'Daftar Pinjaman')
@section('header', 'Pinjaman & Pencairan')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Header & Aksi --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-text-main">Daftar Pinjaman Anggota</h2>
                <p class="text-sm text-text-muted mt-0.5">
                    Kelola pinjaman uang (margin 0%) dan pembiayaan barang beserta jadwal angsurannya.
                </p>
            </div>
            <a
                href="{{ route('admin.pinjaman.create') }}"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 self-start sm:self-auto"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14" />
                    <path d="M12 5v14" />
                </svg>
                <span>Cairkan Pinjaman Baru</span>
            </a>
        </div>

        {{-- 3 Kartu Ringkasan --}}
        <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rounded-xl bg-brand-primary text-white border border-brand-primary p-5">
                <p class="text-xs font-medium text-green-100">Kas Tersedia untuk Pencairan</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-white">{{ format_rupiah($totalKasKoperasi) }}</p>
                <p class="mt-1.5 text-xs text-green-100">Batas maksimal pokok pinjaman baru yang dapat dicairkan.</p>
            </div>

            <div class="rounded-xl bg-surface-card border border-surface-border p-5">
                <p class="text-xs font-medium text-text-muted">Total Piutang Berjalan</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-status-warning-text">{{ format_rupiah($totalPiutangBerjalan) }}</p>
                <p class="mt-1.5 text-xs text-text-muted">Dari <span class="tabular-nums font-medium text-text-main">{{ $jumlahBerjalan }}</span> kontrak pinjaman berstatus BERJALAN.</p>
            </div>

            <div class="rounded-xl bg-surface-card border border-surface-border p-5">
                <p class="text-xs font-medium text-text-muted">Ringkasan Kontrak</p>
                <div class="mt-2 flex items-baseline gap-4">
                    <div>
                        <span class="tabular-nums text-2xl font-semibold text-status-warning-text">{{ $jumlahBerjalan }}</span>
                        <span class="ml-1 text-xs font-medium text-text-muted">Berjalan</span>
                    </div>
                    <div class="h-5 w-px bg-surface-border"></div>
                    <div>
                        <span class="tabular-nums text-2xl font-semibold text-status-success-text">{{ $jumlahLunas }}</span>
                        <span class="ml-1 text-xs font-medium text-text-muted">Lunas</span>
                    </div>
                </div>
                <p class="mt-1.5 text-xs text-text-muted">Anggota aktif dapat memiliki lebih dari satu pinjaman barang.</p>
            </div>
        </section>

        {{-- Filter Bar --}}
        <section class="rounded-xl bg-surface-card border border-surface-border p-4">
            <form method="GET" action="{{ route('admin.pinjaman.index') }}" class="flex flex-col lg:flex-row lg:items-center gap-3">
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
                        placeholder="Cari nama/nomor anggota, nomor pinjaman, atau nama barang..."
                        class="w-full rounded-lg border border-surface-border bg-surface-card pl-9 pr-4 py-2 text-sm text-text-main placeholder:text-text-muted focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >
                </div>

                <div class="flex items-center gap-2 flex-wrap">
                    <select
                        name="jenis_pinjaman"
                        class="rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >
                        <option value="SEMUA" @selected($jenisFilter === 'SEMUA')>Semua Jenis</option>
                        <option value="{{ \App\Models\Pinjaman::JENIS_UANG }}" @selected($jenisFilter === \App\Models\Pinjaman::JENIS_UANG)>Pinjaman Uang (0%)</option>
                        <option value="{{ \App\Models\Pinjaman::JENIS_BARANG }}" @selected($jenisFilter === \App\Models\Pinjaman::JENIS_BARANG)>Pinjaman Barang</option>
                    </select>

                    <select
                        name="status"
                        class="rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >
                        <option value="SEMUA" @selected($statusFilter === 'SEMUA')>Semua Status</option>
                        <option value="{{ \App\Models\Pinjaman::STATUS_BERJALAN }}" @selected($statusFilter === \App\Models\Pinjaman::STATUS_BERJALAN)>BERJALAN</option>
                        <option value="{{ \App\Models\Pinjaman::STATUS_LUNAS }}" @selected($statusFilter === \App\Models\Pinjaman::STATUS_LUNAS)>LUNAS</option>
                    </select>

                    <button
                        type="submit"
                        class="rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        Filter
                    </button>

                    @if ($keyword !== '' || $jenisFilter !== 'SEMUA' || $statusFilter !== 'SEMUA')
                        <a
                            href="{{ route('admin.pinjaman.index') }}"
                            class="rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </section>

        {{-- Tabel Daftar Pinjaman --}}
        <section class="rounded-xl bg-surface-card border border-surface-border overflow-hidden">
            @if ($daftarPinjaman->isEmpty())
                <div class="p-10 text-center text-sm text-text-muted">
                    Tidak ada data pinjaman yang sesuai dengan filter pencarian.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-stone-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Kontrak &amp; Peminjam</th>
                                <th class="px-5 py-3 text-center">Jenis</th>
                                <th class="px-5 py-3 text-right">Total Tagihan</th>
                                <th class="px-5 py-3 text-right">Sisa Tagihan</th>
                                <th class="px-5 py-3 text-left">Progres Pelunasan</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($daftarPinjaman as $pinjaman)
                                @php
                                    $totalVal = (float) $pinjaman->total_tagihan;
                                    $sisaVal = (float) $pinjaman->sisa_tagihan;
                                    $persenLunas = $totalVal > 0 ? min(100, (int) round((max(0, $totalVal - $sisaVal) / $totalVal) * 100)) : 0;
                                    $isBarang = $pinjaman->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG;
                                    $isBerjalan = $pinjaman->status === \App\Models\Pinjaman::STATUS_BERJALAN;
                                @endphp
                                <tr class="hover:bg-stone-50/70 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <p class="tabular-nums font-medium text-text-main">{{ $pinjaman->nomor_pinjaman }}</p>
                                            @if ($pinjaman->is_migrasi)
                                                <span class="rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-muted">Migrasi</span>
                                            @endif
                                        </div>
                                        <p class="text-xs font-medium text-text-main mt-0.5">
                                            {{ $pinjaman->anggota->nama_lengkap }}
                                            (<span class="tabular-nums text-text-muted">{{ $pinjaman->anggota->nomor_anggota }}</span>)
                                        </p>
                                        <p class="text-xs text-text-muted">
                                            {{ $isBarang && $pinjaman->nama_barang ? $pinjaman->nama_barang.' · ' : '' }}Cair <span class="tabular-nums">{{ $pinjaman->tanggal_cair->translatedFormat('d M Y') }}</span>
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $isBarang ? 'bg-stone-100 text-text-main' : 'bg-status-success-bg text-status-success-text' }}">
                                            {{ $pinjaman->jenis_pinjaman }}
                                        </span>
                                        <p class="tabular-nums text-xs text-text-muted mt-0.5">Margin {{ number_format((float) $pinjaman->persen_margin, 0) }}%</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <p class="tabular-nums font-medium text-text-main">{{ format_rupiah($pinjaman->total_tagihan) }}</p>
                                        <p class="tabular-nums text-xs text-text-muted">Pokok {{ format_rupiah($pinjaman->pokok_pinjaman) }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums font-semibold whitespace-nowrap {{ $isBerjalan ? 'text-status-danger-text' : 'text-status-success-text' }}">
                                        {{ format_rupiah($pinjaman->sisa_tagihan) }}
                                    </td>
                                    <td class="px-5 py-3.5 min-w-40">
                                        <div class="flex items-center justify-between text-xs mb-1">
                                            <span class="tabular-nums text-text-muted">{{ $pinjaman->cicilan_lunas_count }}/{{ $pinjaman->tenor_bulan }} bln</span>
                                            <span class="tabular-nums font-medium text-text-main">{{ $persenLunas }}%</span>
                                        </div>
                                        <div class="h-1.5 rounded-full bg-stone-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-brand-secondary" style="width: {{ $persenLunas }}%"></div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $isBerjalan ? 'bg-status-warning-bg text-status-warning-text' : 'bg-status-success-bg text-status-success-text' }}">
                                            {{ $pinjaman->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.pinjaman.show', $pinjaman) }}"
                                            class="inline-flex items-center rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-3 py-1.5 text-xs font-medium text-text-main transition-colors duration-150"
                                        >
                                            Detail Cicilan
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($daftarPinjaman->hasPages())
                    <div class="px-5 py-4 border-t border-surface-border">
                        {{ $daftarPinjaman->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
