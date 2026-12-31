@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('header', 'Dashboard Utama Koperasi')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Layout KPI Asimetris: Hero Total Kas Koperasi + 3 Metrik Ringkas di Bawahnya --}}
        <section class="space-y-4">
            {{-- Kartu Utama: Total Kas Koperasi --}}
            <div class="rounded-xl bg-brand-primary text-white border border-green-900/20 p-6 sm:p-7">
                <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-green-200">Total Kas Koperasi</p>
                        <p class="mt-2 font-display text-3xl sm:text-4xl font-semibold tracking-tight tabular-nums text-white">
                            {{ format_rupiah($totalKasKoperasi) }}
                        </p>
                        <p class="mt-2 text-xs text-green-100">
                            Saldo kas likuid aktual koperasi (simpanan, setoran angsuran, kas usaha, dikurangi pencairan pinjaman).
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:gap-4 shrink-0 lg:min-w-80">
                        <div class="rounded-lg bg-white/10 border border-white/15 px-4 py-3">
                            <p class="text-[11px] font-medium text-green-200">Total Kas Masuk</p>
                            <p class="mt-1 text-base sm:text-lg font-semibold tabular-nums text-white">
                                {{ format_rupiah($totalKasMasuk) }}
                            </p>
                        </div>
                        <div class="rounded-lg bg-white/10 border border-white/15 px-4 py-3">
                            <p class="text-[11px] font-medium text-green-200">Total Kas Keluar</p>
                            <p class="mt-1 text-base sm:text-lg font-semibold tabular-nums text-white">
                                {{ format_rupiah($totalKasKeluar) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 3 Metrik Pendukung dalam 1 Baris 3 Kolom --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-surface-card border border-stone-200 rounded-xl p-5">
                    <p class="text-xs font-medium text-text-muted">Total Dana Simpanan</p>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">{{ format_rupiah($totalDanaSimpanan) }}</p>
                    <p class="mt-1.5 text-xs text-text-muted tabular-nums">
                        Pokok {{ format_rupiah($totalSimpananPokokLunas) }} &middot; Wajib {{ format_rupiah($totalSimpananWajib) }}
                    </p>
                </div>

                <div class="bg-surface-card border border-stone-200 rounded-xl p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-text-muted">Piutang Pinjaman Berjalan</p>
                        <span class="inline-flex items-center rounded-md bg-status-warning-bg px-2 py-0.5 text-xs font-medium text-status-warning-text">
                            {{ $jumlahPinjamanBerjalan }} Aktif
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">{{ format_rupiah($totalPiutangPinjaman) }}</p>
                    <p class="mt-1.5 text-xs text-text-muted">Akumulasi sisa tagihan kontrak berjalan.</p>
                </div>

                <div class="bg-surface-card border border-stone-200 rounded-xl p-5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-text-muted">Statistik Anggota</p>
                        <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                            Total {{ $totalAnggota }}
                        </span>
                    </div>
                    <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                        {{ $jumlahAnggotaAktif }} <span class="text-sm font-normal text-text-muted">Aktif</span>
                    </p>
                    <p class="mt-1.5 text-xs text-text-muted tabular-nums">{{ $jumlahAnggotaKeluar }} anggota berstatus keluar.</p>
                </div>
            </div>
        </section>

        {{-- Top 5 Piutang Terbesar & Setoran Terbaru --}}
        <section class="grid grid-cols-1 2xl:grid-cols-2 gap-6">
            {{-- Top 5 Piutang Terbesar --}}
            <div class="bg-surface-card border border-stone-200 rounded-xl overflow-hidden">
                <div class="px-6 py-5 border-b border-stone-200 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-text-main">Top 5 Piutang Terbesar</h2>
                        <p class="text-xs text-text-muted mt-0.5">Pinjaman berjalan dengan sisa tagihan tertinggi.</p>
                    </div>
                    <span class="inline-flex items-center rounded-md bg-status-warning-bg px-2.5 py-1 text-xs font-medium text-status-warning-text">
                        Berjalan
                    </span>
                </div>

                @if ($topPinjamanAktif->isEmpty())
                    <div class="p-10 text-center text-sm text-text-muted">
                        Tidak ada pinjaman yang sedang berjalan.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm border-collapse">
                            <thead class="bg-stone-50/80 border-b border-stone-200 text-xs font-medium uppercase tracking-wider text-text-muted">
                                <tr>
                                    <th class="px-6 py-3.5 text-left border-0">Anggota</th>
                                    <th class="px-6 py-3.5 text-left border-0">Pinjaman</th>
                                    <th class="px-6 py-3.5 text-right border-0">Total</th>
                                    <th class="px-6 py-3.5 text-right border-0">Sisa Tagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 bg-surface-card">
                                @foreach ($topPinjamanAktif as $pinjaman)
                                    <tr class="hover:bg-stone-50/70 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap border-0">
                                            <p class="font-medium text-text-main">{{ $pinjaman->anggota->nama_lengkap }}</p>
                                            <p class="tabular-nums text-xs text-text-muted mt-0.5">{{ $pinjaman->anggota->nomor_anggota }}</p>
                                        </td>
                                        <td class="px-6 py-4 border-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $pinjaman->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG ? 'bg-stone-100 text-text-main' : 'bg-status-success-bg text-status-success-text' }}">
                                                    {{ $pinjaman->jenis_pinjaman }}
                                                </span>
                                                <span class="tabular-nums text-xs text-text-muted">{{ $pinjaman->nomor_pinjaman }}</span>
                                            </div>
                                            @if ($pinjaman->nama_barang)
                                                <p class="text-xs text-text-muted mt-1">{{ $pinjaman->nama_barang }}</p>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-right tabular-nums text-text-muted whitespace-nowrap border-0">
                                            {{ format_rupiah($pinjaman->total_tagihan) }}
                                        </td>
                                        <td class="px-6 py-4 text-right tabular-nums font-semibold text-rose-700 whitespace-nowrap border-0">
                                            {{ format_rupiah($pinjaman->sisa_tagihan) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Transaksi Setoran Terbaru --}}
            <div class="bg-surface-card border border-stone-200 rounded-xl overflow-hidden">
                <div class="px-6 py-5 border-b border-stone-200 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-text-main">Transaksi Setoran Terbaru</h2>
                        <p class="text-xs text-text-muted mt-0.5">5 struk pembayaran anggota terakhir yang masuk.</p>
                    </div>
                    <span class="inline-flex items-center rounded-md bg-status-success-bg px-2.5 py-1 text-xs font-medium text-status-success-text">
                        Terbaru
                    </span>
                </div>

                @if ($pembayaranTerbaru->isEmpty())
                    <div class="p-10 text-center text-sm text-text-muted">
                        Belum ada transaksi pembayaran anggota.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm border-collapse">
                            <thead class="bg-stone-50/80 border-b border-stone-200 text-xs font-medium uppercase tracking-wider text-text-muted">
                                <tr>
                                    <th class="px-6 py-3.5 text-left border-0">Transaksi</th>
                                    <th class="px-6 py-3.5 text-left border-0">Anggota</th>
                                    <th class="px-6 py-3.5 text-center border-0">Metode</th>
                                    <th class="px-6 py-3.5 text-right border-0">Total Bayar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 bg-surface-card">
                                @foreach ($pembayaranTerbaru as $pembayaran)
                                    <tr class="hover:bg-stone-50/70 transition-colors">
                                        <td class="px-6 py-4 whitespace-nowrap border-0">
                                            <p class="tabular-nums font-medium text-text-main">{{ $pembayaran->nomor_transaksi }}</p>
                                            <p class="text-xs text-text-muted tabular-nums mt-0.5">
                                                {{ $pembayaran->tanggal_bayar->translatedFormat('d M Y') }} &middot; {{ $pembayaran->detailPembayaran->count() }} item
                                            </p>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap border-0">
                                            <p class="font-medium text-text-main">{{ $pembayaran->anggota->nama_lengkap }}</p>
                                            <p class="tabular-nums text-xs text-text-muted mt-0.5">{{ $pembayaran->anggota->nomor_anggota }}</p>
                                        </td>
                                        <td class="px-6 py-4 text-center whitespace-nowrap border-0">
                                            <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                                                {{ $pembayaran->metode_bayar }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right tabular-nums font-semibold text-status-success-text whitespace-nowrap border-0">
                                            {{ format_rupiah($pembayaran->total_bayar) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        {{-- Daftar Anggota Keluar Terbaru --}}
        <section class="bg-surface-card border border-stone-200 rounded-xl overflow-hidden">
            <div class="px-6 py-5 border-b border-stone-200 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold text-text-main">Anggota Keluar Terbaru</h2>
                    <p class="text-xs text-text-muted mt-0.5">Catatan perubahan status keanggotaan menjadi KELUAR.</p>
                </div>
                <span class="inline-flex items-center rounded-md bg-status-danger-bg px-2.5 py-1 text-xs font-medium text-status-danger-text">
                    Audit Status
                </span>
            </div>

            @if ($anggotaKeluarTerbaru->isEmpty())
                <div class="p-10 text-center text-sm text-text-muted">
                    Belum ada riwayat anggota keluar.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm border-collapse">
                        <thead class="bg-stone-50/80 border-b border-stone-200 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-6 py-3.5 text-left border-0">Anggota</th>
                                <th class="px-6 py-3.5 text-left border-0">Tanggal Keluar</th>
                                <th class="px-6 py-3.5 text-left border-0">Alasan</th>
                                <th class="px-6 py-3.5 text-left border-0">Disetujui Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 bg-surface-card">
                            @foreach ($anggotaKeluarTerbaru as $riwayat)
                                <tr class="hover:bg-stone-50/70 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap border-0">
                                        <p class="font-medium text-text-main">{{ $riwayat->anggota->nama_lengkap }}</p>
                                        <p class="tabular-nums text-xs text-text-muted mt-0.5">{{ $riwayat->anggota->nomor_anggota }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-text-muted tabular-nums whitespace-nowrap border-0">
                                        {{ $riwayat->anggota->tanggal_keluar ? $riwayat->anggota->tanggal_keluar->translatedFormat('d M Y') : ($riwayat->tanggal_disetujui ? $riwayat->tanggal_disetujui->translatedFormat('d M Y') : '-') }}
                                    </td>
                                    <td class="px-6 py-4 text-text-main border-0">
                                        {{ $riwayat->alasan ?: '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-text-muted whitespace-nowrap border-0">
                                        {{ $riwayat->disetujuiOleh?->nama_lengkap ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
