@extends('layouts.anggota')

@section('title', 'Pinjaman & Cicilan Saya')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-semibold text-text-main">Pinjaman &amp; Jadwal Cicilan</h1>
                <p class="text-sm text-text-muted mt-0.5">Daftar pinjaman uang (0%) dan pinjaman barang milik Anda.</p>
            </div>
            <div class="bg-surface-card border border-surface-border rounded-xl px-4 py-3 shrink-0">
                <p class="text-xs font-medium text-text-muted">Total Sisa Tagihan ({{ $jumlahPinjamanAktif }} Aktif)</p>
                <p class="mt-0.5 text-xl font-semibold tabular-nums text-text-main">{{ format_rupiah($totalSisaPinjaman) }}</p>
            </div>
        </div>

        @if ($daftarPinjaman->isEmpty())
            <div class="bg-surface-card border border-surface-border rounded-xl p-10 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto w-5 h-5 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="20" height="14" x="2" y="5" rx="2" />
                    <line x1="2" x2="22" y1="10" y2="10" />
                </svg>
                <p class="mt-3 text-base font-semibold text-text-main">Belum Ada Data Pinjaman</p>
                <p class="mt-1 text-sm text-text-muted">Anda saat ini tidak memiliki pinjaman berjalan maupun riwayat pinjaman.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($daftarPinjaman as $pinjaman)
                    @php
                        $totalTagihanVal = (float) $pinjaman->total_tagihan;
                        $sisaTagihanVal = (float) $pinjaman->sisa_tagihan;
                        $terbayarVal = max(0, $totalTagihanVal - $sisaTagihanVal);
                        $persenLunas = $totalTagihanVal > 0 ? min(100, (int) round(($terbayarVal / $totalTagihanVal) * 100)) : 0;
                        $jumlahCicilanLunas = $pinjaman->cicilan->where('status', \App\Models\CicilanPinjaman::STATUS_LUNAS)->count();
                        $isBarang = $pinjaman->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG;
                        $isBerjalan = $pinjaman->status === \App\Models\Pinjaman::STATUS_BERJALAN;
                    @endphp

                    <article
                        x-data="{ open: false }"
                        class="bg-surface-card border border-surface-border rounded-xl overflow-hidden"
                    >
                        <div class="p-5 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $isBarang ? 'bg-stone-100 text-text-main' : 'bg-status-success-bg text-status-success-text' }}">
                                            {{ $isBarang ? 'PINJAMAN BARANG' : 'PINJAMAN UANG' }}
                                        </span>
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $isBerjalan ? 'bg-status-warning-bg text-status-warning-text' : 'bg-status-success-bg text-status-success-text' }}">
                                            {{ $pinjaman->status }}
                                        </span>
                                        @if ($pinjaman->is_migrasi)
                                            <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                                                Migrasi
                                            </span>
                                        @endif
                                    </div>

                                    <h2 class="mt-2 font-display text-lg font-semibold text-text-main">
                                        {{ $isBarang ? ($pinjaman->nama_barang ?: 'Pinjaman Barang') : 'Pinjaman Uang Tunai (Margin 0%)' }}
                                    </h2>
                                    <p class="text-xs text-text-muted mt-0.5">
                                        <span class="tabular-nums font-medium text-text-main">{{ $pinjaman->nomor_pinjaman }}</span>
                                        &middot; Cair <span class="tabular-nums">{{ $pinjaman->tanggal_cair->translatedFormat('d M Y') }}</span>
                                        &middot; Margin <span class="tabular-nums">{{ number_format((float) $pinjaman->persen_margin, 0) }}%</span>
                                    </p>
                                </div>

                                <div class="sm:text-right">
                                    <p class="text-xs font-medium text-text-muted">Sisa Tagihan</p>
                                    <p class="mt-0.5 tabular-nums text-xl font-semibold {{ $isBerjalan ? 'text-status-danger-text' : 'text-status-success-text' }}">
                                        {{ format_rupiah($pinjaman->sisa_tagihan) }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 rounded-lg bg-stone-50 border border-surface-border p-3.5 text-xs">
                                <div>
                                    <p class="text-text-muted">Pokok Pinjaman</p>
                                    <p class="mt-0.5 tabular-nums font-semibold text-text-main">{{ format_rupiah($pinjaman->pokok_pinjaman) }}</p>
                                </div>
                                <div>
                                    <p class="text-text-muted">Total Tagihan</p>
                                    <p class="mt-0.5 tabular-nums font-semibold text-text-main">{{ format_rupiah($pinjaman->total_tagihan) }}</p>
                                </div>
                                <div>
                                    <p class="text-text-muted">Cicilan / Bulan</p>
                                    <p class="mt-0.5 tabular-nums font-semibold text-text-main">{{ format_rupiah($pinjaman->cicilan_per_bulan) }}</p>
                                </div>
                                <div>
                                    <p class="text-text-muted">Progres Tenor</p>
                                    <p class="mt-0.5 tabular-nums font-semibold text-text-main">{{ $jumlahCicilanLunas }}/{{ $pinjaman->tenor_bulan }} bulan</p>
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center justify-between text-xs mb-1.5">
                                        <span class="text-text-muted">Progres Pelunasan</span>
                                        <span class="tabular-nums font-semibold text-text-main">{{ $persenLunas }}%</span>
                                    </div>
                                    <div class="h-2 rounded-md bg-stone-100 overflow-hidden">
                                        <div class="h-full bg-brand-secondary transition-all duration-300" style="width: {{ $persenLunas }}%"></div>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-4 py-2 text-xs font-medium text-text-main transition-colors duration-150 cursor-pointer shrink-0"
                                >
                                    <span x-text="open ? 'Tutup Jadwal Cicilan' : 'Lihat Jadwal Cicilan'">Lihat Jadwal Cicilan</span>
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        class="w-4 h-4 text-text-muted transition-transform duration-150"
                                        :class="open ? 'rotate-180' : ''"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.75"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div x-show="open" x-transition x-cloak class="border-t border-surface-border">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-surface-border text-sm">
                                    <thead class="bg-stone-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                                        <tr>
                                            <th class="px-4 py-2.5 text-left">Cicilan Ke</th>
                                            <th class="px-4 py-2.5 text-left">Jatuh Tempo</th>
                                            <th class="px-4 py-2.5 text-right">Tagihan</th>
                                            <th class="px-4 py-2.5 text-right">Terbayar</th>
                                            <th class="px-4 py-2.5 text-center">Status</th>
                                            <th class="px-4 py-2.5 text-left">Tanggal Bayar</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-surface-border bg-surface-card">
                                        @foreach ($pinjaman->cicilan as $cicilan)
                                            @php
                                                $cicilanBadgeClass = match ($cicilan->status) {
                                                    \App\Models\CicilanPinjaman::STATUS_LUNAS => 'bg-status-success-bg text-status-success-text',
                                                    \App\Models\CicilanPinjaman::STATUS_SEBAGIAN => 'bg-status-warning-bg text-status-warning-text',
                                                    default => 'bg-status-danger-bg text-status-danger-text',
                                                };
                                                $cicilanBadgeLabel = match ($cicilan->status) {
                                                    \App\Models\CicilanPinjaman::STATUS_LUNAS => 'LUNAS',
                                                    \App\Models\CicilanPinjaman::STATUS_SEBAGIAN => 'SEBAGIAN',
                                                    default => 'BELUM BAYAR',
                                                };
                                            @endphp
                                            <tr class="hover:bg-stone-50/70 transition-colors">
                                                <td class="px-4 py-3 tabular-nums font-medium text-text-main whitespace-nowrap">
                                                    Cicilan {{ $cicilan->cicilan_ke }}
                                                </td>
                                                <td class="px-4 py-3 text-text-muted tabular-nums whitespace-nowrap">
                                                    {{ $cicilan->jatuh_tempo->translatedFormat('d M Y') }}
                                                </td>
                                                <td class="px-4 py-3 text-right tabular-nums text-text-main whitespace-nowrap">
                                                    {{ format_rupiah($cicilan->nominal_tagihan) }}
                                                </td>
                                                <td class="px-4 py-3 text-right tabular-nums font-medium text-status-success-text whitespace-nowrap">
                                                    {{ format_rupiah($cicilan->nominal_terbayar) }}
                                                </td>
                                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $cicilanBadgeClass }}">
                                                        {{ $cicilanBadgeLabel }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-xs text-text-muted tabular-nums whitespace-nowrap">
                                                    {{ $cicilan->tanggal_bayar ? $cicilan->tanggal_bayar->translatedFormat('d M Y') : '-' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
