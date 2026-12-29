@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('header', 'Dashboard Utama Koperasi')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- 4 Kartu KPI Utama --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Total Kas Koperasi</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">{{ format_rupiah($totalKasKoperasi) }}</p>
                <p class="mt-1.5 text-xs text-text-muted tabular-nums">
                    Masuk {{ format_rupiah($totalKasMasuk) }} &middot; Keluar {{ format_rupiah($totalKasKeluar) }}
                </p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Total Dana Simpanan</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">{{ format_rupiah($totalDanaSimpanan) }}</p>
                <p class="mt-1.5 text-xs text-text-muted tabular-nums">
                    Pokok {{ format_rupiah($totalSimpananPokokLunas) }} &middot; Wajib {{ format_rupiah($totalSimpananWajib) }}
                </p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-text-muted">Piutang Pinjaman Berjalan</p>
                    <span class="inline-flex items-center rounded-md bg-status-warning-bg px-2 py-0.5 text-xs font-medium text-status-warning-text">
                        {{ $jumlahPinjamanBerjalan }} Aktif
                    </span>
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">{{ format_rupiah($totalPiutangPinjaman) }}</p>
                <p class="mt-1.5 text-xs text-text-muted">Akumulasi sisa tagihan kontrak berjalan.</p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-text-muted">Statistik Anggota</p>
                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                        Total {{ $totalAnggota }}
                    </span>
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">{{ $jumlahAnggotaAktif }} <span class="text-sm font-normal text-text-muted">Aktif</span></p>
                <p class="mt-1.5 text-xs text-text-muted tabular-nums">{{ $jumlahAnggotaKeluar }} anggota berstatus keluar.</p>
            </div>
        </section>

        {{-- Top 5 Piutang Terbesar & Setoran Terbaru --}}
        <section class="grid grid-cols-1 2xl:grid-cols-2 gap-6">
            <div class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-surface-border flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-text-main">Top 5 Piutang Terbesar</h2>
                        <p class="text-xs text-text-muted">Pinjaman berjalan dengan sisa tagihan tertinggi.</p>
                    </div>
                    <span class="inline-flex items-center rounded-md bg-status-warning-bg px-2 py-0.5 text-xs font-medium text-status-warning-text">
                        Berjalan
                    </span>
                </div>

                @if ($topPinjamanAktif->isEmpty())
                    <div class="p-8 text-center text-sm text-text-muted">
                        Tidak ada pinjaman yang sedang berjalan.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-surface-border text-sm">
                            <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                                <tr>
                                    <th class="px-5 py-3 text-left">Anggota</th>
                                    <th class="px-5 py-3 text-left">Pinjaman</th>
                                    <th class="px-5 py-3 text-right">Total</th>
                                    <th class="px-5 py-3 text-right">Sisa Tagihan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-border bg-surface-card">
                                @foreach ($topPinjamanAktif as $pinjaman)
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <p class="font-medium text-text-main">{{ $pinjaman->anggota->nama_lengkap }}</p>
                                            <p class="tabular-nums text-xs text-text-muted">{{ $pinjaman->anggota->nomor_anggota }}</p>
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $pinjaman->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG ? 'bg-slate-100 text-text-main' : 'bg-status-success-bg text-status-success-text' }}">
                                                    {{ $pinjaman->jenis_pinjaman }}
                                                </span>
                                                <span class="tabular-nums text-xs text-text-muted">{{ $pinjaman->nomor_pinjaman }}</span>
                                            </div>
                                            @if ($pinjaman->nama_barang)
                                                <p class="text-xs text-text-muted mt-0.5">{{ $pinjaman->nama_barang }}</p>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-right tabular-nums text-text-muted whitespace-nowrap">
                                            {{ format_rupiah($pinjaman->total_tagihan) }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right tabular-nums font-semibold text-status-danger-text whitespace-nowrap">
                                            {{ format_rupiah($pinjaman->sisa_tagihan) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-surface-border flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-text-main">Transaksi Setoran Terbaru</h2>
                        <p class="text-xs text-text-muted">5 struk pembayaran anggota terakhir yang masuk.</p>
                    </div>
                    <span class="inline-flex items-center rounded-md bg-status-success-bg px-2 py-0.5 text-xs font-medium text-status-success-text">
                        Terbaru
                    </span>
                </div>

                @if ($pembayaranTerbaru->isEmpty())
                    <div class="p-8 text-center text-sm text-text-muted">
                        Belum ada transaksi pembayaran anggota.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-surface-border text-sm">
                            <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                                <tr>
                                    <th class="px-5 py-3 text-left">Transaksi</th>
                                    <th class="px-5 py-3 text-left">Anggota</th>
                                    <th class="px-5 py-3 text-center">Metode</th>
                                    <th class="px-5 py-3 text-right">Total Bayar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-border bg-surface-card">
                                @foreach ($pembayaranTerbaru as $pembayaran)
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <p class="tabular-nums font-medium text-text-main">{{ $pembayaran->nomor_transaksi }}</p>
                                            <p class="text-xs text-text-muted tabular-nums">
                                                {{ $pembayaran->tanggal_bayar->translatedFormat('d M Y') }} &middot; {{ $pembayaran->detailPembayaran->count() }} item
                                            </p>
                                        </td>
                                        <td class="px-5 py-3.5 whitespace-nowrap">
                                            <p class="font-medium text-text-main">{{ $pembayaran->anggota->nama_lengkap }}</p>
                                            <p class="tabular-nums text-xs text-text-muted">{{ $pembayaran->anggota->nomor_anggota }}</p>
                                        </td>
                                        <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                            <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                                                {{ $pembayaran->metode_bayar }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right tabular-nums font-semibold text-status-success-text whitespace-nowrap">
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
        <section class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-surface-border flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-semibold text-text-main">Anggota Keluar Terbaru</h2>
                    <p class="text-xs text-text-muted">Catatan perubahan status keanggotaan menjadi KELUAR.</p>
                </div>
                <span class="inline-flex items-center rounded-md bg-status-danger-bg px-2 py-0.5 text-xs font-medium text-status-danger-text">
                    Audit Status
                </span>
            </div>

            @if ($anggotaKeluarTerbaru->isEmpty())
                <div class="p-8 text-center text-sm text-text-muted">
                    Belum ada riwayat anggota keluar.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Anggota</th>
                                <th class="px-5 py-3 text-left">Tanggal Keluar</th>
                                <th class="px-5 py-3 text-left">Alasan</th>
                                <th class="px-5 py-3 text-left">Disetujui Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($anggotaKeluarTerbaru as $riwayat)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="font-medium text-text-main">{{ $riwayat->anggota->nama_lengkap }}</p>
                                        <p class="tabular-nums text-xs text-text-muted">{{ $riwayat->anggota->nomor_anggota }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-text-muted tabular-nums whitespace-nowrap">
                                        {{ $riwayat->anggota->tanggal_keluar ? $riwayat->anggota->tanggal_keluar->translatedFormat('d M Y') : ($riwayat->tanggal_disetujui ? $riwayat->tanggal_disetujui->translatedFormat('d M Y') : '-') }}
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
    </div>
@endsection
