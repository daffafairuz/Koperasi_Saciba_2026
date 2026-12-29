@extends('layouts.admin')

@section('title', 'Laporan & Export Excel')
@section('header', 'Laporan & Export Excel / CSV')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Header --}}
        <section class="rounded-xl bg-brand-primary text-white border border-brand-primary p-6">
            <p class="text-xs font-medium text-slate-300">Format Excel (.xlsx) &amp; CSV UTF-8</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-white">Laporan Keuangan Siap Unduh</h2>
            <p class="mt-1 text-sm text-slate-300 max-w-2xl">
                Seluruh file .xlsx dilengkapi formula Excel (=SUM dan saldo berjalan), format Rupiah numerik, Freeze Panes, AutoFilter, serta proteksi terhadap injeksi formula.
            </p>
        </section>

        {{-- Grid 6 Kartu Laporan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            {{-- R-1: Anggota & Simpanan --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'anggota-simpanan') }}" class="rounded-xl bg-surface-card border border-surface-border p-6 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-status-success-text bg-status-success-bg rounded-md px-2 py-0.5">R-1</span>
                        <span class="text-xs text-text-muted">1 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-text-main">{{ $katalog['anggota-simpanan']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-text-muted">{{ $katalog['anggota-simpanan']['deskripsi'] }}</p>
                    </div>
                    <div>
                        <label for="r1_status" class="block text-xs font-medium text-text-muted">Filter Status Anggota</label>
                        <select id="r1_status" name="status" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                            <option value="SEMUA">SEMUA STATUS</option>
                            <option value="AKTIF">AKTIF</option>
                            <option value="KELUAR">KELUAR</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-3 border-t border-surface-border">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white cursor-pointer transition-colors duration-150">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main cursor-pointer transition-colors duration-150">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-2: Tagihan & Tunggakan SW --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'tagihan-sw') }}" class="rounded-xl bg-surface-card border border-surface-border p-6 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-status-success-text bg-status-success-bg rounded-md px-2 py-0.5">R-2</span>
                        <span class="text-xs text-text-muted">2 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-text-main">{{ $katalog['tagihan-sw']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-text-muted">{{ $katalog['tagihan-sw']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="r2_status" class="block text-xs font-medium text-text-muted">Status</label>
                            <select id="r2_status" name="status" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                                <option value="SEMUA">SEMUA</option>
                                <option value="BELUM_LUNAS">TUNGGAKAN</option>
                                <option value="BELUM_BAYAR">BELUM BAYAR</option>
                                <option value="SEBAGIAN">SEBAGIAN</option>
                                <option value="LUNAS">LUNAS</option>
                            </select>
                        </div>
                        <div>
                            <label for="r2_dari" class="block text-xs font-medium text-text-muted">Dari (YYYYMM)</label>
                            <input id="r2_dari" name="periode_dari" type="text" maxlength="6" placeholder="202601" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                        <div>
                            <label for="r2_sampai" class="block text-xs font-medium text-text-muted">Sampai</label>
                            <input id="r2_sampai" name="periode_sampai" type="text" maxlength="6" placeholder="{{ $bulanIni }}" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-3 border-t border-surface-border">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white cursor-pointer transition-colors duration-150">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main cursor-pointer transition-colors duration-150">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-3: Pinjaman & Piutang --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'pinjaman') }}" class="rounded-xl bg-surface-card border border-surface-border p-6 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-status-success-text bg-status-success-bg rounded-md px-2 py-0.5">R-3</span>
                        <span class="text-xs text-text-muted">2 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-text-main">{{ $katalog['pinjaman']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-text-muted">{{ $katalog['pinjaman']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="r3_jenis" class="block text-xs font-medium text-text-muted">Jenis</label>
                            <select id="r3_jenis" name="jenis_pinjaman" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2.5 py-1.5 text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                                <option value="SEMUA">SEMUA JENIS</option>
                                <option value="UANG">UANG</option>
                                <option value="BARANG">BARANG</option>
                            </select>
                        </div>
                        <div>
                            <label for="r3_status" class="block text-xs font-medium text-text-muted">Status</label>
                            <select id="r3_status" name="status" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2.5 py-1.5 text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                                <option value="SEMUA">SEMUA STATUS</option>
                                <option value="BERJALAN">BERJALAN</option>
                                <option value="LUNAS">LUNAS</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-3 border-t border-surface-border">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white cursor-pointer transition-colors duration-150">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main cursor-pointer transition-colors duration-150">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-4: Riwayat Setoran / Pembayaran --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'pembayaran') }}" class="rounded-xl bg-surface-card border border-surface-border p-6 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-status-success-text bg-status-success-bg rounded-md px-2 py-0.5">R-4</span>
                        <span class="text-xs text-text-muted">2 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-text-main">{{ $katalog['pembayaran']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-text-muted">{{ $katalog['pembayaran']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="r4_dari" class="block text-xs font-medium text-text-muted">Dari Tgl</label>
                            <input id="r4_dari" name="tanggal_dari" type="date" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                        <div>
                            <label for="r4_sampai" class="block text-xs font-medium text-text-muted">Sampai</label>
                            <input id="r4_sampai" name="tanggal_sampai" type="date" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                        <div>
                            <label for="r4_metode" class="block text-xs font-medium text-text-muted">Metode</label>
                            <select id="r4_metode" name="metode_bayar" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                                <option value="SEMUA">SEMUA</option>
                                <option value="TUNAI">TUNAI</option>
                                <option value="TRANSFER">TRANSFER</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-3 border-t border-surface-border">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white cursor-pointer transition-colors duration-150">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main cursor-pointer transition-colors duration-150">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-5: Buku Kas Usaha --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'kas-usaha') }}" class="rounded-xl bg-surface-card border border-surface-border p-6 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-status-success-text bg-status-success-bg rounded-md px-2 py-0.5">R-5</span>
                        <span class="text-xs text-text-muted">1 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-text-main">{{ $katalog['kas-usaha']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-text-muted">{{ $katalog['kas-usaha']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="r5_arus" class="block text-xs font-medium text-text-muted">Arus Kas</label>
                            <select id="r5_arus" name="jenis_arus" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2.5 py-1.5 text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                                <option value="SEMUA">SEMUA ARUS</option>
                                <option value="MASUK">MASUK</option>
                                <option value="KELUAR">KELUAR</option>
                            </select>
                        </div>
                        <div>
                            <label for="r5_kat" class="block text-xs font-medium text-text-muted">Kategori</label>
                            <select id="r5_kat" name="kategori" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2.5 py-1.5 text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                                <option value="SEMUA">SEMUA KATEGORI</option>
                                @foreach ($kategoriTersedia as $kode => $label)
                                    <option value="{{ $kode }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="r5_dari" class="block text-xs font-medium text-text-muted">Dari Tgl</label>
                            <input id="r5_dari" name="tanggal_dari" type="date" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                        <div>
                            <label for="r5_sampai" class="block text-xs font-medium text-text-muted">Sampai Tgl</label>
                            <input id="r5_sampai" name="tanggal_sampai" type="date" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-3 border-t border-surface-border">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white cursor-pointer transition-colors duration-150">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main cursor-pointer transition-colors duration-150">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-6: Paket Tutup Buku Multi-Sheet --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'tutup-buku') }}" class="rounded-xl bg-surface-card border border-brand-secondary p-6 flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-white bg-brand-primary rounded-md px-2 py-0.5">R-6</span>
                        <span class="text-xs text-status-success-text font-medium">6 Sheet &middot; XLSX Khusus</span>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-text-main">{{ $katalog['tutup-buku']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-text-muted">{{ $katalog['tutup-buku']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="r6_dari" class="block text-xs font-medium text-text-muted">Dari Tgl (Opsional)</label>
                            <input id="r6_dari" name="tanggal_dari" type="date" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                        <div>
                            <label for="r6_sampai" class="block text-xs font-medium text-text-muted">Sampai Tgl (Opsional)</label>
                            <input id="r6_sampai" name="tanggal_sampai" type="date" class="mt-1 block w-full rounded-lg border border-surface-border bg-surface-card px-2 py-1.5 tabular-nums text-xs text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20">
                        </div>
                    </div>
                </div>
                <div class="pt-3 border-t border-surface-border">
                    <button type="submit" name="format" value="xlsx" class="w-full rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-4 py-2.5 text-sm font-medium text-white cursor-pointer transition-colors duration-150">
                        Unduh Paket Tutup Buku Lengkap (.XLSX)
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
