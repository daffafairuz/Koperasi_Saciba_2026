@extends('layouts.anggota')

@section('title', 'Riwayat Pembayaran')

@section('content')
    <div class="space-y-6">
        <div>
            <h1 class="font-display text-2xl font-semibold text-text-main">Riwayat Pembayaran</h1>
            <p class="text-sm text-text-muted mt-0.5">Struk setoran Anda beserta rincian alokasi ke Simpanan Pokok, Simpanan Wajib, dan Cicilan Pinjaman.</p>
        </div>

        @if ($daftarPembayaran->isEmpty())
            <div class="bg-surface-card border border-surface-border rounded-xl p-10 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto w-5 h-5 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z" />
                    <path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8" />
                    <path d="M12 17.5v-11" />
                </svg>
                <p class="mt-3 text-base font-semibold text-text-main">Belum Ada Riwayat Pembayaran</p>
                <p class="mt-1 text-sm text-text-muted">Setiap pembayaran yang dicatat pengurus koperasi akan tampil otomatis di sini.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($daftarPembayaran as $pembayaran)
                    <article class="bg-surface-card border border-surface-border rounded-xl overflow-hidden">
                        <div class="px-5 py-4 bg-stone-50 border-b border-surface-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h2 class="font-display tabular-nums text-base font-semibold text-text-main">{{ $pembayaran->nomor_transaksi }}</h2>
                                    <span class="inline-flex items-center rounded-md bg-surface-card border border-surface-border px-2 py-0.5 text-xs font-medium text-text-muted">
                                        {{ $pembayaran->metode_bayar }}
                                    </span>
                                </div>
                                <p class="text-xs text-text-muted mt-0.5">
                                    <span class="tabular-nums">{{ $pembayaran->tanggal_bayar->translatedFormat('d M Y, H:i') }}</span>
                                    @if ($pembayaran->diinputOleh)
                                        &middot; Dicatat oleh {{ $pembayaran->diinputOleh->nama_lengkap }}
                                    @endif
                                </p>
                            </div>

                            <div class="sm:text-right">
                                <p class="text-xs font-medium text-text-muted">Total Dibayar</p>
                                <p class="tabular-nums text-xl font-semibold text-text-main">{{ format_rupiah($pembayaran->total_bayar) }}</p>
                            </div>
                        </div>

                        <div class="divide-y divide-surface-border">
                            @foreach ($pembayaran->detailPembayaran as $detail)
                                @php
                                    if ($detail->jenis_pembayaran === \App\Models\DetailPembayaran::JENIS_SIMPANAN_POKOK) {
                                        $jenisLabel = 'Simpanan Pokok';
                                        $jenisClass = 'bg-stone-100 text-text-main';
                                        $deskripsi = 'Pelunasan Simpanan Pokok Keanggotaan';
                                    } elseif ($detail->jenis_pembayaran === \App\Models\DetailPembayaran::JENIS_SIMPANAN_WAJIB) {
                                        $jenisLabel = 'Simpanan Wajib';
                                        $jenisClass = 'bg-status-success-bg text-status-success-text';
                                        $deskripsi = 'Periode '.format_periode($detail->tagihanSimpananWajib?->periode);
                                    } else {
                                        $jenisLabel = 'Cicilan Pinjaman';
                                        $jenisClass = 'bg-status-warning-bg text-status-warning-text';
                                        $cicilan = $detail->cicilanPinjaman;
                                        $pinjaman = $cicilan?->pinjaman;
                                        $namaPinjaman = $pinjaman?->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG
                                            ? ($pinjaman->nama_barang ?: 'Pinjaman Barang')
                                            : 'Pinjaman Uang';
                                        $deskripsi = 'Cicilan ke-'.($cicilan?->cicilan_ke ?? '-').' — '.$namaPinjaman.($pinjaman ? ' ('.$pinjaman->nomor_pinjaman.')' : '');
                                    }
                                @endphp
                                <div class="px-5 py-3 flex items-center justify-between gap-4 text-sm hover:bg-stone-50/70 transition-colors">
                                    <div class="min-w-0">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $jenisClass }}">
                                            {{ $jenisLabel }}
                                        </span>
                                        <p class="mt-1 text-xs sm:text-sm text-text-main">{{ $deskripsi }}</p>
                                    </div>
                                    <p class="tabular-nums font-semibold text-text-main text-right whitespace-nowrap shrink-0">
                                        {{ format_rupiah($detail->nominal_bayar) }}
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        @if ($pembayaran->catatan)
                            <div class="px-5 py-3 bg-stone-50 border-t border-surface-border text-xs text-text-muted">
                                <span class="font-medium text-text-main">Catatan:</span> {{ $pembayaran->catatan }}
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            @if ($daftarPembayaran->hasPages())
                <div class="pt-2">
                    {{ $daftarPembayaran->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
