@extends('layouts.admin')

@section('title', 'Struk Pembayaran — '.$pembayaran->nomor_transaksi)
@section('header', 'Struk Pembayaran Anggota')

@section('content')
    <div class="max-w-3xl mx-auto space-y-5">
        {{-- Baris Aksi (disembunyikan saat cetak) --}}
        <div class="print:hidden flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('admin.pembayaran.index') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7" />
                    <path d="M19 12H5" />
                </svg>
                <span>Riwayat Pembayaran</span>
            </a>

            <div class="flex items-center gap-2.5">
                <a
                    href="{{ route('admin.pembayaran.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-status-success-bg border border-brand-secondary/30 px-3.5 py-2 text-sm font-medium text-status-success-text hover:bg-green-100/70 transition-colors duration-150"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12h14" />
                        <path d="M12 5v14" />
                    </svg>
                    <span>Input Pembayaran Baru</span>
                </a>
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 6 2 18 2 18 9" />
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                        <rect width="12" height="8" x="6" y="14" />
                    </svg>
                    <span>Cetak Struk</span>
                </button>
            </div>
        </div>

        {{-- Kartu Struk Resmi --}}
        <article class="rounded-xl bg-surface-card border border-surface-border p-6 sm:p-8 print:border-stone-300 space-y-6">
            {{-- Kop Koperasi --}}
            <header class="border-b border-dashed border-stone-300 pb-5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-brand-primary text-white flex items-center justify-center shrink-0 print:border print:border-stone-800 print:text-stone-900 print:bg-white">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 21h18" />
                            <path d="M3 10h18" />
                            <path d="M5 6l7-3 7 3" />
                            <path d="M4 10v11" />
                            <path d="M20 10v11" />
                            <path d="M8 14v3" />
                            <path d="M12 14v3" />
                            <path d="M16 14v3" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-lg sm:text-xl font-semibold tracking-tight text-text-main">Koperasi Jasa Berkah Saciba</h2>
                        <p class="text-xs text-text-muted mt-0.5">Bukti Resmi Pembayaran Anggota</p>
                    </div>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-medium text-text-muted">Nomor Struk</p>
                    <p class="tabular-nums text-base font-semibold text-text-main">{{ $pembayaran->nomor_transaksi }}</p>
                    <p class="text-xs text-text-muted tabular-nums mt-0.5">{{ $pembayaran->tanggal_bayar->translatedFormat('d M Y, H:i') }}</p>
                </div>
            </header>

            {{-- Metadata Transaksi --}}
            <section class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="space-y-1">
                    <p class="text-xs font-medium text-text-muted">Diterima Dari</p>
                    <p class="font-semibold text-text-main">{{ $pembayaran->anggota->nama_lengkap }}</p>
                    <p class="text-xs text-text-muted">
                        No. Anggota: <span class="tabular-nums text-text-main">{{ $pembayaran->anggota->nomor_anggota }}</span>
                        &middot; HP: <span class="tabular-nums text-text-main">{{ $pembayaran->anggota->no_hp }}</span>
                    </p>
                </div>

                <div class="sm:text-right space-y-1">
                    <p class="text-xs font-medium text-text-muted">Metode &amp; Petugas</p>
                    <p class="font-medium text-text-main">
                        Metode:
                        <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-medium text-text-main">
                            {{ $pembayaran->metode_bayar }}
                        </span>
                    </p>
                    <p class="text-xs text-text-muted">
                        Dicatat oleh: {{ $pembayaran->diinputOleh?->nama_lengkap ?? '-' }}
                    </p>
                </div>
            </section>

            {{-- Tabel Rincian Alokasi --}}
            <section class="overflow-x-auto rounded-xl border border-surface-border print:border-stone-300">
                <table class="min-w-full divide-y divide-surface-border text-sm">
                    <thead class="bg-stone-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                        <tr>
                            <th class="px-4 py-3 text-left">Jenis Pos</th>
                            <th class="px-4 py-3 text-left">Rincian Alokasi</th>
                            <th class="px-4 py-3 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-border bg-surface-card">
                        @foreach ($pembayaran->detailPembayaran as $detail)
                            @php
                                if ($detail->jenis_pembayaran === \App\Models\DetailPembayaran::JENIS_SIMPANAN_POKOK) {
                                    $jenisLabel = 'Simpanan Pokok';
                                    $deskripsi = 'Pelunasan Simpanan Pokok Keanggotaan';
                                } elseif ($detail->jenis_pembayaran === \App\Models\DetailPembayaran::JENIS_SIMPANAN_WAJIB) {
                                    $jenisLabel = 'Simpanan Wajib';
                                    $deskripsi = 'Periode '.format_periode($detail->tagihanSimpananWajib?->periode);
                                } else {
                                    $jenisLabel = 'Cicilan Pinjaman';
                                    $cicilan = $detail->cicilanPinjaman;
                                    $pinjaman = $cicilan?->pinjaman;
                                    $namaPinjaman = $pinjaman?->jenis_pinjaman === \App\Models\Pinjaman::JENIS_BARANG
                                        ? ($pinjaman->nama_barang ?: 'Pinjaman Barang')
                                        : 'Pinjaman Uang';
                                    $deskripsi = 'Cicilan ke-'.($cicilan?->cicilan_ke ?? '-').' — '.$namaPinjaman.($pinjaman ? ' ('.$pinjaman->nomor_pinjaman.')' : '');
                                }
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-medium text-text-main whitespace-nowrap">{{ $jenisLabel }}</td>
                                <td class="px-4 py-3 text-text-muted">{{ $deskripsi }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-medium text-text-main whitespace-nowrap">
                                    {{ format_rupiah($detail->nominal_bayar) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t border-surface-border bg-stone-50">
                        <tr>
                            <td colspan="2" class="px-4 py-3.5 text-sm font-semibold text-text-main">
                                Total Pembayaran Diterima
                            </td>
                            <td class="px-4 py-3.5 text-right tabular-nums text-lg font-semibold text-status-success-text whitespace-nowrap">
                                {{ format_rupiah($pembayaran->total_bayar) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </section>

            @if ($pembayaran->catatan)
                <div class="rounded-lg bg-stone-50 border border-surface-border p-3.5 text-xs text-text-muted">
                    <span class="font-medium text-text-main">Catatan:</span> {{ $pembayaran->catatan }}
                </div>
            @endif

            <footer class="pt-4 border-t border-dashed border-stone-300 flex items-center justify-between text-xs text-text-muted">
                <span>Simpan struk ini sebagai bukti pembayaran yang sah.</span>
                <span class="font-medium text-text-main">Koperasi Jasa Berkah Saciba</span>
            </footer>
        </article>
    </div>
@endsection
