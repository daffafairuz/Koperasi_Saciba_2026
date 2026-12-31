@extends('layouts.anggota')

@section('title', 'Simpanan Saya')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold text-text-main">Simpanan Saya</h1>
            <p class="text-sm text-text-muted mt-0.5">Rekap Simpanan Pokok, Simpanan Wajib, dan status tagihan bulanan Anda.</p>
        </div>

        {{-- Kartu Ringkasan Simpanan --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Total Simpanan Akhir</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($simpanan?->total_simpanan_akhir ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">
                    SW terakhir: {{ format_periode($simpanan?->periode_sw_terakhir) }}
                </p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-medium text-text-muted">Simpanan Pokok</p>
                    @if ($simpanan?->status_simpanan_pokok === \App\Models\SimpananAnggota::STATUS_POKOK_LUNAS)
                        <span class="inline-flex items-center rounded-md bg-status-success-bg px-2 py-0.5 text-xs font-medium text-status-success-text">
                            LUNAS
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-md bg-status-danger-bg px-2 py-0.5 text-xs font-medium text-status-danger-text">
                            BELUM BAYAR
                        </span>
                    @endif
                </div>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($simpanan?->nominal_simpanan_pokok ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted tabular-nums">
                    @if ($simpanan?->tanggal_lunas_pokok)
                        Lunas {{ $simpanan->tanggal_lunas_pokok->translatedFormat('d M Y') }}
                    @else
                        Menunggu pelunasan
                    @endif
                </p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Saldo SW Awal</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($simpanan?->saldo_sw_awal ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted">Saldo pindahan tutup buku.</p>
            </div>

            <div class="bg-surface-card border border-surface-border rounded-xl p-5">
                <p class="text-xs font-medium text-text-muted">Total Simpanan Wajib</p>
                <p class="mt-2 text-2xl font-semibold tabular-nums text-text-main">
                    {{ format_rupiah($simpanan?->total_simpanan_wajib ?? 0) }}
                </p>
                <p class="mt-1.5 text-xs text-text-muted tabular-nums">
                    {{ $jumlahLunas }} lunas &middot; {{ $jumlahBelumLunas }} belum lunas
                </p>
            </div>
        </section>

        {{-- Daftar Tagihan Simpanan Wajib --}}
        <section class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-surface-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-semibold text-text-main">Daftar Tagihan Simpanan Wajib</h2>
                    <p class="text-xs text-text-muted">Diurutkan dari periode terbaru ke terlama.</p>
                </div>
                @if ($jumlahBelumLunas > 0)
                    <span class="inline-flex items-center gap-1.5 rounded-md bg-status-danger-bg px-2.5 py-1 text-xs font-medium text-status-danger-text self-start sm:self-auto">
                        <span>Tunggakan:</span>
                        <span class="tabular-nums font-semibold">{{ format_rupiah($totalTunggakanSw) }}</span>
                    </span>
                @endif
            </div>

            @if ($daftarTagihanSw->isEmpty())
                <div class="p-8 text-center text-sm text-text-muted">
                    Belum ada tagihan Simpanan Wajib yang tercatat.
                </div>
            @else
                {{-- Tampilan Mobile --}}
                <div class="sm:hidden divide-y divide-surface-border">
                    @foreach ($daftarTagihanSw as $tagihan)
                        @php
                            $badgeClass = match ($tagihan->status) {
                                \App\Models\TagihanSimpananWajib::STATUS_LUNAS => 'bg-status-success-bg text-status-success-text',
                                \App\Models\TagihanSimpananWajib::STATUS_SEBAGIAN => 'bg-status-warning-bg text-status-warning-text',
                                default => 'bg-status-danger-bg text-status-danger-text',
                            };
                            $badgeLabel = match ($tagihan->status) {
                                \App\Models\TagihanSimpananWajib::STATUS_LUNAS => 'LUNAS',
                                \App\Models\TagihanSimpananWajib::STATUS_SEBAGIAN => 'SEBAGIAN',
                                default => 'BELUM BAYAR',
                            };
                        @endphp
                        <div class="p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-sm font-semibold text-text-main">{{ format_periode($tagihan->periode) }}</p>
                                    <p class="tabular-nums text-xs text-text-muted">{{ $tagihan->periode }}</p>
                                </div>
                                <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                    {{ $badgeLabel }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs pt-1">
                                <span class="text-text-muted">Tagihan <span class="tabular-nums font-medium text-text-main">{{ format_rupiah($tagihan->nominal_tagihan) }}</span></span>
                                <span class="text-text-muted">Terbayar <span class="tabular-nums font-medium text-status-success-text">{{ format_rupiah($tagihan->nominal_terbayar) }}</span></span>
                            </div>
                            @if ($tagihan->tanggal_lunas)
                                <p class="text-xs text-text-muted tabular-nums">Lunas {{ $tagihan->tanggal_lunas->translatedFormat('d M Y') }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Tabel Desktop --}}
                <div class="hidden sm:block overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-stone-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Periode</th>
                                <th class="px-5 py-3 text-right">Tagihan</th>
                                <th class="px-5 py-3 text-right">Terbayar</th>
                                <th class="px-5 py-3 text-right">Sisa</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-left">Tanggal Lunas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($daftarTagihanSw as $tagihan)
                                @php
                                    $badgeClass = match ($tagihan->status) {
                                        \App\Models\TagihanSimpananWajib::STATUS_LUNAS => 'bg-status-success-bg text-status-success-text',
                                        \App\Models\TagihanSimpananWajib::STATUS_SEBAGIAN => 'bg-status-warning-bg text-status-warning-text',
                                        default => 'bg-status-danger-bg text-status-danger-text',
                                    };
                                    $badgeLabel = match ($tagihan->status) {
                                        \App\Models\TagihanSimpananWajib::STATUS_LUNAS => 'LUNAS',
                                        \App\Models\TagihanSimpananWajib::STATUS_SEBAGIAN => 'SEBAGIAN',
                                        default => 'BELUM BAYAR',
                                    };
                                @endphp
                                <tr class="hover:bg-stone-50/70 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="font-medium text-text-main">{{ format_periode($tagihan->periode) }}</p>
                                        <p class="tabular-nums text-xs text-text-muted">{{ $tagihan->periode }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums text-text-main whitespace-nowrap">
                                        {{ format_rupiah($tagihan->nominal_tagihan) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums font-medium text-status-success-text whitespace-nowrap">
                                        {{ format_rupiah($tagihan->nominal_terbayar) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right tabular-nums font-medium {{ (float) $tagihan->sisa_tagihan > 0 ? 'text-status-danger-text' : 'text-text-muted' }} whitespace-nowrap">
                                        {{ format_rupiah($tagihan->sisa_tagihan) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                            {{ $badgeLabel }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-text-muted tabular-nums whitespace-nowrap">
                                        {{ $tagihan->tanggal_lunas ? $tagihan->tanggal_lunas->translatedFormat('d M Y') : '-' }}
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
