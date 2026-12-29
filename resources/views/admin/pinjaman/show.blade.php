@extends('layouts.admin')

@section('title', 'Detail Pinjaman — '.$pinjaman->nomor_pinjaman)
@section('header', 'Detail Kontrak & Jadwal Cicilan')

@section('content')
    @php
        $isBarang = $pinjaman->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG;
        $isBerjalan = $pinjaman->status === \App\Models\Pinjaman::STATUS_BERJALAN;
        $jumlahCicilanLunas = $pinjaman->cicilan->where('status', \App\Models\CicilanPinjaman::STATUS_LUNAS)->count();
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Header Kontrak --}}
        <section class="rounded-xl bg-surface-card border border-surface-border p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="{{ route('admin.pinjaman.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-text-muted hover:text-text-main transition-colors">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m12 19-7-7 7-7" />
                                <path d="M19 12H5" />
                            </svg>
                            <span>Daftar Pinjaman</span>
                        </a>
                        <span class="text-slate-300">/</span>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $isBarang ? 'bg-slate-100 text-text-main' : 'bg-status-success-bg text-status-success-text' }}">
                            PINJAMAN {{ $pinjaman->jenis_pinjaman }}
                        </span>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $isBerjalan ? 'bg-status-warning-bg text-status-warning-text' : 'bg-status-success-bg text-status-success-text' }}">
                            {{ $pinjaman->status }}
                        </span>
                        @if ($pinjaman->is_migrasi)
                            <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-text-muted">
                                Pinjaman Migrasi
                            </span>
                        @endif
                    </div>

                    <h2 class="mt-2.5 text-2xl font-semibold tracking-tight text-text-main">
                        <span class="tabular-nums">{{ $pinjaman->nomor_pinjaman }}</span>
                        @if ($isBarang && $pinjaman->nama_barang)
                            <span class="font-medium text-text-muted">— {{ $pinjaman->nama_barang }}</span>
                        @endif
                    </h2>

                    <p class="mt-1 text-sm text-text-muted">
                        Peminjam:
                        <a href="{{ route('admin.anggota.show', $pinjaman->anggota) }}" class="font-medium text-brand-secondary hover:underline">
                            {{ $pinjaman->anggota->nama_lengkap }}
                            (<span class="tabular-nums">{{ $pinjaman->anggota->nomor_anggota }}</span>)
                        </a>
                        &middot; Tanggal Cair: <span class="font-medium text-text-main tabular-nums">{{ $pinjaman->tanggal_cair->translatedFormat('d M Y') }}</span>
                        @if ($pinjaman->dicairkanOleh)
                            &middot; Dicairkan oleh: {{ $pinjaman->dicairkanOleh->nama_lengkap }}
                        @endif
                    </p>
                    @if ($pinjaman->keterangan)
                        <p class="mt-2.5 inline-flex items-start gap-2 rounded-lg bg-slate-50 border border-surface-border px-3 py-2 text-xs text-text-muted">
                            <span class="font-medium text-text-main shrink-0">Keterangan:</span>
                            <span>{{ $pinjaman->keterangan }}</span>
                        </p>
                    @endif
                </div>

                <div class="rounded-lg bg-slate-50 border border-surface-border px-4 py-3 text-right shrink-0">
                    <p class="text-xs font-medium text-text-muted">Progres Tenor</p>
                    <p class="mt-0.5 tabular-nums text-lg font-semibold text-text-main">{{ $jumlahCicilanLunas }} / {{ $pinjaman->tenor_bulan }} Bulan</p>
                </div>
            </div>
        </section>

        {{-- 4 Kartu Keuangan Kontrak --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-xl bg-surface-card border border-surface-border p-5">
                <p class="text-xs font-medium text-text-muted">Pokok Pinjaman</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-text-main">{{ format_rupiah($pinjaman->pokok_pinjaman) }}</p>
                <p class="mt-1 text-xs text-text-muted">{{ $pinjaman->is_migrasi ? 'Tidak memotong kas berjalan.' : 'Memotong kas koperasi.' }}</p>
            </div>

            <div class="rounded-xl bg-surface-card border border-surface-border p-5">
                <p class="text-xs font-medium text-text-muted">Margin ({{ number_format((float) $pinjaman->persen_margin, 2, ',', '.') }}%)</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-text-main">{{ format_rupiah($nominalMargin) }}</p>
                <p class="mt-1 text-xs text-text-muted">{{ $isBarang ? 'Margin flat pinjaman barang.' : 'Pinjaman uang margin 0%.' }}</p>
            </div>

            <div class="rounded-xl bg-surface-card border border-surface-border p-5">
                <p class="text-xs font-medium text-text-muted">Total Tagihan</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold text-text-main">{{ format_rupiah($pinjaman->total_tagihan) }}</p>
                <p class="mt-1 text-xs text-text-muted tabular-nums">Dasar {{ format_rupiah($pinjaman->cicilan_per_bulan) }}/bln</p>
            </div>

            <div class="rounded-xl bg-brand-primary text-white border border-brand-primary p-5">
                <p class="text-xs font-medium text-slate-300">Sisa Tagihan</p>
                <p class="mt-2 tabular-nums text-2xl font-semibold {{ $isBerjalan ? 'text-amber-200' : 'text-white' }}">{{ format_rupiah($pinjaman->sisa_tagihan) }}</p>
                <p class="mt-1 text-xs text-slate-300">Status kontrak: {{ $pinjaman->status }}.</p>
            </div>
        </section>

        {{-- Tabel Jadwal Cicilan Lengkap --}}
        <section class="rounded-xl bg-surface-card border border-surface-border overflow-hidden">
            <div class="px-5 py-4 border-b border-surface-border">
                <h3 class="text-lg font-semibold text-text-main">Jadwal Angsuran ({{ $pinjaman->cicilan->count() }} Cicilan)</h3>
                <p class="text-xs text-text-muted">Total seluruh nominal tagihan cicilan selalu sama persis dengan total tagihan kontrak.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-surface-border text-sm">
                    <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                        <tr>
                            <th class="px-5 py-3 text-left">Cicilan Ke</th>
                            <th class="px-5 py-3 text-left">Jatuh Tempo</th>
                            <th class="px-5 py-3 text-right">Nominal Tagihan</th>
                            <th class="px-5 py-3 text-right">Nominal Terbayar</th>
                            <th class="px-5 py-3 text-center">Status</th>
                            <th class="px-5 py-3 text-left">Tanggal Bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-border bg-surface-card">
                        @foreach ($pinjaman->cicilan as $cicilan)
                            @php
                                $badgeClass = match ($cicilan->status) {
                                    \App\Models\CicilanPinjaman::STATUS_LUNAS => 'bg-status-success-bg text-status-success-text',
                                    \App\Models\CicilanPinjaman::STATUS_SEBAGIAN => 'bg-status-warning-bg text-status-warning-text',
                                    default => 'bg-status-danger-bg text-status-danger-text',
                                };
                                $badgeLabel = match ($cicilan->status) {
                                    \App\Models\CicilanPinjaman::STATUS_LUNAS => 'LUNAS',
                                    \App\Models\CicilanPinjaman::STATUS_SEBAGIAN => 'SEBAGIAN',
                                    default => 'BELUM BAYAR',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="px-5 py-3.5 tabular-nums font-medium text-text-main whitespace-nowrap">
                                    Cicilan ke-{{ $cicilan->cicilan_ke }}
                                </td>
                                <td class="px-5 py-3.5 text-text-main tabular-nums whitespace-nowrap">
                                    {{ $cicilan->jatuh_tempo->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums font-medium text-text-main whitespace-nowrap">
                                    {{ format_rupiah($cicilan->nominal_tagihan) }}
                                </td>
                                <td class="px-5 py-3.5 text-right tabular-nums font-semibold text-status-success-text whitespace-nowrap">
                                    {{ format_rupiah($cicilan->nominal_terbayar) }}
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                        {{ $badgeLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-xs text-text-muted tabular-nums whitespace-nowrap">
                                    {{ $cicilan->tanggal_bayar ? $cicilan->tanggal_bayar->translatedFormat('d M Y, H:i') : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold text-text-main border-t border-surface-border">
                        <tr>
                            <td colspan="2" class="px-5 py-3.5 text-left">Total Kontrak</td>
                            <td class="px-5 py-3.5 text-right tabular-nums">{{ format_rupiah($pinjaman->total_tagihan) }}</td>
                            <td class="px-5 py-3.5 text-right tabular-nums text-status-success-text">
                                {{ format_rupiah((float) $pinjaman->total_tagihan - (float) $pinjaman->sisa_tagihan) }}
                            </td>
                            <td colspan="2" class="px-5 py-3.5 text-right text-xs text-text-muted tabular-nums">
                                Sisa: {{ format_rupiah($pinjaman->sisa_tagihan) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>
@endsection
