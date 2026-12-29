@extends('layouts.admin')

@section('title', 'Laporan & Export Excel')
@section('header', 'Pusat Laporan & Export Excel / CSV')

@section('content')
    <div class="max-w-7xl mx-auto space-y-6">
        {{-- Hero Banner --}}
        <section class="rounded-2xl bg-gradient-to-br from-zinc-950 via-zinc-900 to-emerald-950 text-white border border-emerald-500/20 p-6 shadow-md">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/25 px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-widest text-emerald-300">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                Format Akuntansi Excel &amp; CSV UTF-8
            </span>
            <h2 class="mt-2 text-2xl font-bold tracking-tight text-white">Laporan Keuangan Siap Unduh</h2>
            <p class="mt-1 text-sm text-zinc-300 max-w-2xl">
                Seluruh file <span class="font-mono text-emerald-300">.xlsx</span> dilengkapi formula asli Excel (<code class="font-mono">=SUM</code> &amp; Saldo Berjalan), format Rupiah numerik, Freeze Panes, AutoFilter, dan proteksi <em>Formula Injection</em>.
            </p>
        </section>

        {{-- Bento Grid 6 Kartu Laporan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            {{-- R-1: Anggota & Simpanan --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'anggota-simpanan') }}" class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] font-semibold text-emerald-700 bg-emerald-500/10 border border-emerald-500/20 rounded-md px-2 py-0.5">R-1</span>
                        <span class="text-[11px] font-mono text-zinc-400">1 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-zinc-950">{{ $katalog['anggota-simpanan']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-zinc-500">{{ $katalog['anggota-simpanan']['deskripsi'] }}</p>
                    </div>
                    <div>
                        <label for="r1_status" class="block text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Filter Status Anggota</label>
                        <select id="r1_status" name="status" class="mt-1 block w-full rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20">
                            <option value="SEMUA">SEMUA STATUS</option>
                            <option value="AKTIF">AKTIF</option>
                            <option value="KELUAR">KELUAR</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-zinc-100">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer transition">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 px-3.5 py-2 text-xs font-semibold text-zinc-700 cursor-pointer transition">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-2: Tagihan & Tunggakan SW --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'tagihan-sw') }}" class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] font-semibold text-emerald-700 bg-emerald-500/10 border border-emerald-500/20 rounded-md px-2 py-0.5">R-2</span>
                        <span class="text-[11px] font-mono text-zinc-400">2 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-zinc-950">{{ $katalog['tagihan-sw']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-zinc-500">{{ $katalog['tagihan-sw']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="r2_status" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Status</label>
                            <select id="r2_status" name="status" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 text-xs">
                                <option value="SEMUA">SEMUA</option>
                                <option value="BELUM_LUNAS">TUNGGAKAN</option>
                                <option value="BELUM_BAYAR">BELUM BAYAR</option>
                                <option value="SEBAGIAN">SEBAGIAN</option>
                                <option value="LUNAS">LUNAS</option>
                            </select>
                        </div>
                        <div>
                            <label for="r2_dari" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Dari (YYYYMM)</label>
                            <input id="r2_dari" name="periode_dari" type="text" maxlength="6" placeholder="202601" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 font-mono text-xs">
                        </div>
                        <div>
                            <label for="r2_sampai" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Sampai</label>
                            <input id="r2_sampai" name="periode_sampai" type="text" maxlength="6" placeholder="{{ $bulanIni }}" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 font-mono text-xs">
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-zinc-100">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer transition">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 px-3.5 py-2 text-xs font-semibold text-zinc-700 cursor-pointer transition">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-3: Pinjaman & Piutang --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'pinjaman') }}" class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] font-semibold text-emerald-700 bg-emerald-500/10 border border-emerald-500/20 rounded-md px-2 py-0.5">R-3</span>
                        <span class="text-[11px] font-mono text-zinc-400">2 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-zinc-950">{{ $katalog['pinjaman']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-zinc-500">{{ $katalog['pinjaman']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="r3_jenis" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Jenis</label>
                            <select id="r3_jenis" name="jenis_pinjaman" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs">
                                <option value="SEMUA">SEMUA JENIS</option>
                                <option value="UANG">UANG</option>
                                <option value="BARANG">BARANG</option>
                            </select>
                        </div>
                        <div>
                            <label for="r3_status" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Status</label>
                            <select id="r3_status" name="status" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs">
                                <option value="SEMUA">SEMUA STATUS</option>
                                <option value="BERJALAN">BERJALAN</option>
                                <option value="LUNAS">LUNAS</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-zinc-100">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer transition">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 px-3.5 py-2 text-xs font-semibold text-zinc-700 cursor-pointer transition">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-4: Riwayat Setoran / Pembayaran --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'pembayaran') }}" class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] font-semibold text-emerald-700 bg-emerald-500/10 border border-emerald-500/20 rounded-md px-2 py-0.5">R-4</span>
                        <span class="text-[11px] font-mono text-zinc-400">2 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-zinc-950">{{ $katalog['pembayaran']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-zinc-500">{{ $katalog['pembayaran']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label for="r4_dari" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Dari Tgl</label>
                            <input id="r4_dari" name="tanggal_dari" type="date" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 font-mono text-xs">
                        </div>
                        <div>
                            <label for="r4_sampai" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Sampai</label>
                            <input id="r4_sampai" name="tanggal_sampai" type="date" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 font-mono text-xs">
                        </div>
                        <div>
                            <label for="r4_metode" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Metode</label>
                            <select id="r4_metode" name="metode_bayar" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 text-xs">
                                <option value="SEMUA">SEMUA</option>
                                <option value="TUNAI">TUNAI</option>
                                <option value="TRANSFER">TRANSFER</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-zinc-100">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer transition">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 px-3.5 py-2 text-xs font-semibold text-zinc-700 cursor-pointer transition">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-5: Buku Kas Usaha --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'kas-usaha') }}" class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] font-semibold text-emerald-700 bg-emerald-500/10 border border-emerald-500/20 rounded-md px-2 py-0.5">R-5</span>
                        <span class="text-[11px] font-mono text-zinc-400">1 Sheet &middot; XLSX / CSV</span>
                    </div>
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-zinc-950">{{ $katalog['kas-usaha']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-zinc-500">{{ $katalog['kas-usaha']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="r5_arus" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Arus Kas</label>
                            <select id="r5_arus" name="jenis_arus" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs">
                                <option value="SEMUA">SEMUA ARUS</option>
                                <option value="MASUK">MASUK</option>
                                <option value="KELUAR">KELUAR</option>
                            </select>
                        </div>
                        <div>
                            <label for="r5_kat" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Kategori</label>
                            <select id="r5_kat" name="kategori" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2.5 py-1.5 text-xs">
                                <option value="SEMUA">SEMUA KATEGORI</option>
                                @foreach ($kategoriTersedia as $kode => $label)
                                    <option value="{{ $kode }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="r5_dari" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Dari Tgl</label>
                            <input id="r5_dari" name="tanggal_dari" type="date" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 font-mono text-xs">
                        </div>
                        <div>
                            <label for="r5_sampai" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-500">Sampai Tgl</label>
                            <input id="r5_sampai" name="tanggal_sampai" type="date" class="mt-1 block w-full rounded-lg border border-zinc-200 px-2 py-1.5 font-mono text-xs">
                        </div>
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2 border-t border-zinc-100">
                    <button type="submit" name="format" value="xlsx" class="flex-1 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3.5 py-2 text-xs font-semibold text-white cursor-pointer transition">Unduh .XLSX</button>
                    <button type="submit" name="format" value="csv" class="rounded-xl border border-zinc-200 bg-white hover:bg-zinc-50 px-3.5 py-2 text-xs font-semibold text-zinc-700 cursor-pointer transition">Unduh .CSV</button>
                </div>
            </form>

            {{-- R-6: Paket Tutup Buku Multi-Sheet (Obsidian Card) --}}
            <form method="GET" action="{{ route('admin.laporan.export', 'tutup-buku') }}" class="rounded-2xl bg-gradient-to-br from-zinc-950 via-zinc-900 to-emerald-950 text-white border border-emerald-500/25 p-6 shadow-md flex flex-col justify-between gap-4">
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-[11px] font-semibold text-emerald-300 bg-emerald-500/15 border border-emerald-500/25 rounded-md px-2 py-0.5">R-6</span>
                        <span class="text-[11px] font-mono text-zinc-400">6 Sheet &middot; XLSX Khusus</span>
                    </div>
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-white">{{ $katalog['tutup-buku']['judul'] }}</h3>
                        <p class="mt-1 text-xs text-zinc-300">{{ $katalog['tutup-buku']['deskripsi'] }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="r6_dari" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Dari Tgl (Opsional)</label>
                            <input id="r6_dari" name="tanggal_dari" type="date" class="mt-1 block w-full rounded-lg border border-white/15 bg-white/5 px-2 py-1.5 font-mono text-xs text-white">
                        </div>
                        <div>
                            <label for="r6_sampai" class="block text-[10px] font-semibold uppercase tracking-wider text-zinc-400">Sampai Tgl (Opsional)</label>
                            <input id="r6_sampai" name="tanggal_sampai" type="date" class="mt-1 block w-full rounded-lg border border-white/15 bg-white/5 px-2 py-1.5 font-mono text-xs text-white">
                        </div>
                    </div>
                </div>
                <div class="pt-2 border-t border-white/10">
                    <button type="submit" name="format" value="xlsx" class="w-full rounded-xl bg-emerald-500 hover:bg-emerald-400 px-4 py-2.5 text-xs font-bold text-zinc-950 cursor-pointer transition">
                        Unduh Paket Tutup Buku Lengkap (.XLSX)
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
