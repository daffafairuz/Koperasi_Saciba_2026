@extends('layouts.admin')

@section('title', 'Catat Transaksi Kas Usaha')
@section('header', 'Catat Transaksi Kas Usaha')

@section('content')
    <div class="max-w-2xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-text-main">Catat Transaksi Kas Baru</h2>
                <p class="text-sm text-text-muted mt-0.5">Nomor transaksi dibuat otomatis dengan format <span class="tabular-nums text-text-main">KAS-YYYYMMDD-XXXX</span>.</p>
            </div>
            <a
                href="{{ route('admin.kas-usaha.index') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150 shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7" />
                    <path d="M19 12H5" />
                </svg>
                <span>Kembali</span>
            </a>
        </div>

        {{-- Ringkasan Saldo Kas Tersedia --}}
        <div class="rounded-xl bg-brand-primary text-white border border-brand-primary p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <p class="text-xs font-medium text-slate-300">Saldo Kas Koperasi Tersedia</p>
                <p class="text-xs text-slate-300 mt-0.5">Pengeluaran kas (KELUAR) tidak dapat melebihi saldo ini.</p>
            </div>
            <p class="tabular-nums text-2xl font-semibold text-white shrink-0">{{ format_rupiah($totalKasKoperasi) }}</p>
        </div>

        <div class="rounded-xl bg-surface-card border border-surface-border p-6">
            @if ($errors->any())
                <div class="mb-5 rounded-lg bg-status-danger-bg border border-red-200 p-4 text-sm text-status-danger-text">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.kas-usaha.store') }}" class="space-y-5">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="tanggal_transaksi" class="block text-xs font-medium text-text-muted">Tanggal Transaksi</label>
                        <input
                            id="tanggal_transaksi"
                            name="tanggal_transaksi"
                            type="date"
                            required
                            value="{{ old('tanggal_transaksi', now()->toDateString()) }}"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>

                    <div>
                        <label for="jenis_arus" class="block text-xs font-medium text-text-muted">Jenis Arus Kas</label>
                        <select
                            id="jenis_arus"
                            name="jenis_arus"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                            <option value="{{ \App\Models\TransaksiKasUsaha::ARUS_MASUK }}" @selected(old('jenis_arus', \App\Models\TransaksiKasUsaha::ARUS_MASUK) === \App\Models\TransaksiKasUsaha::ARUS_MASUK)>
                                MASUK (Pemasukan Kas)
                            </option>
                            <option value="{{ \App\Models\TransaksiKasUsaha::ARUS_KELUAR }}" @selected(old('jenis_arus') === \App\Models\TransaksiKasUsaha::ARUS_KELUAR)>
                                KELUAR (Pengeluaran Kas)
                            </option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="kategori" class="block text-xs font-medium text-text-muted">Kategori</label>
                        <select
                            id="kategori"
                            name="kategori"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                            @foreach ($daftarKategori as $kode => $label)
                                <option value="{{ $kode }}" @selected(old('kategori', 'USAHA_WARUNG') === $kode)>
                                    {{ $label }} ({{ $kode }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="nominal" class="block text-xs font-medium text-text-muted">Nominal (Rp)</label>
                        <input
                            id="nominal"
                            name="nominal"
                            type="number"
                            step="0.01"
                            min="1000"
                            required
                            value="{{ old('nominal') }}"
                            placeholder="Minimal 1000"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>
                </div>

                <div>
                    <label for="keterangan" class="block text-xs font-medium text-text-muted">Keterangan Transaksi</label>
                    <textarea
                        id="keterangan"
                        name="keterangan"
                        rows="3"
                        required
                        maxlength="500"
                        placeholder="Tuliskan rincian sumber pemasukan atau tujuan pengeluaran kas..."
                        class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                    >{{ old('keterangan') }}</textarea>
                </div>

                <div class="rounded-lg bg-status-warning-bg border border-amber-200 p-3.5 text-xs text-status-warning-text">
                    Pastikan nominal dan jenis arus kas sudah benar sebelum menyimpan. Transaksi yang sudah tercatat tidak dapat dihapus demi keakuratan pembukuan.
                </div>

                <div class="pt-2 border-t border-surface-border flex items-center justify-end gap-3">
                    <a
                        href="{{ route('admin.kas-usaha.index') }}"
                        class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main transition-colors duration-150"
                    >
                        Batal
                    </a>
                    <button
                        type="submit"
                        class="rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        Simpan Transaksi Kas
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
