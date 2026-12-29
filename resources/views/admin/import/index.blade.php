@extends('layouts.admin')

@section('title', 'Import Data Excel & CSV')
@section('header', 'Import Data Excel & CSV')

@section('content')
    <div
        x-data="{
            jenisImport: @js(old('jenis_import', \App\Models\ImportLog::JENIS_ANGGOTA_SW)),
            modeImport: @js(old('mode_import', 'MIGRASI')),
            fileName: '',
            isUploading: false
        }"
        class="max-w-7xl mx-auto space-y-6"
    >
        {{-- Header & Alur 3 Langkah --}}
        <section class="rounded-xl bg-brand-primary text-white border border-brand-primary p-6">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div>
                    <p class="text-xs font-medium text-slate-300">Validasi Dua Tahap &middot; Tanpa Menulis Data Sebelum Disetujui</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-white">Import Data Excel &amp; CSV</h2>
                    <p class="mt-1 text-sm text-slate-300 max-w-2xl">
                        Unggah file .xlsx, .xls, atau .csv (pemisah koma maupun titik koma). Sistem selalu menampilkan pratinjau validasi terlebih dahulu sebelum menyimpan ke database.
                    </p>
                </div>

                <div class="flex items-center gap-2.5 text-xs shrink-0 flex-wrap">
                    <div class="rounded-lg bg-slate-700 border border-slate-600 px-3 py-2">
                        <p class="text-slate-300">Langkah 1</p>
                        <p class="font-medium text-white">Unggah File</p>
                    </div>
                    <span class="text-slate-400">&rarr;</span>
                    <div class="rounded-lg bg-slate-900/40 border border-slate-600 px-3 py-2">
                        <p class="text-slate-300">Langkah 2</p>
                        <p class="font-medium text-slate-200">Pratinjau &amp; Cek</p>
                    </div>
                    <span class="text-slate-400">&rarr;</span>
                    <div class="rounded-lg bg-slate-900/40 border border-slate-600 px-3 py-2">
                        <p class="text-slate-300">Langkah 3</p>
                        <p class="font-medium text-slate-200">Simpan &amp; Catat</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Form Upload & Opsi Import --}}
            <section class="lg:col-span-7 rounded-xl bg-surface-card border border-surface-border p-6 space-y-5">
                <div>
                    <h3 class="text-lg font-semibold text-text-main">Unggah File Import</h3>
                    <p class="text-xs text-text-muted mt-0.5">Maksimal 10 MB / 5.000 baris per sekali unggah. Baris judul kolom wajib di baris pertama.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-lg bg-status-danger-bg border border-red-200 p-4 text-sm text-status-danger-text">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('admin.import.preview') }}"
                    enctype="multipart/form-data"
                    @submit="isUploading = true"
                    class="space-y-5"
                >
                    @csrf

                    <div>
                        <label for="jenis_import" class="block text-xs font-medium text-text-muted">Jenis Data Import</label>
                        <select
                            id="jenis_import"
                            name="jenis_import"
                            x-model="jenisImport"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                            <option value="{{ \App\Models\ImportLog::JENIS_ANGGOTA_SW }}">1. Data Anggota &amp; Saldo SW Awal (.xlsx / .csv)</option>
                            <option value="{{ \App\Models\ImportLog::JENIS_PIUTANG }}">2. Piutang / Pinjaman Migrasi (.xlsx / .csv)</option>
                            <option value="{{ \App\Models\ImportLog::JENIS_KAS_USAHA }}">3. Transaksi Kas Usaha Massal (.xlsx / .csv)</option>
                            <option value="{{ \App\Models\ImportLog::JENIS_PEMBAYARAN }}">4. Setoran Pembayaran Massal (.xlsx / .csv)</option>
                            <option value="{{ \App\Models\ImportLog::JENIS_WORKBOOK }}">5. Workbook Migrasi Multi-Sheet (.xlsx / .xls khusus)</option>
                        </select>
                    </div>

                    {{-- Opsi tambahan khusus Anggota & Workbook --}}
                    <div
                        x-show="jenisImport === 'ANGGOTA_SW' || jenisImport === 'WORKBOOK_LENGKAP'"
                        x-transition
                        class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-lg bg-slate-50 border border-surface-border p-4"
                    >
                        <div>
                            <label for="mode_import" class="block text-xs font-medium text-text-muted">Mode Simpanan Pokok Default</label>
                            <select
                                id="mode_import"
                                name="mode_import"
                                x-model="modeImport"
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20"
                            >
                                <option value="MIGRASI">Migrasi Tutup Buku (Default SP = LUNAS)</option>
                                <option value="TAMBAH_BARU">Anggota Baru (Default SP = BELUM_BAYAR)</option>
                            </select>
                        </div>

                        <div>
                            <label for="periode_tutup_buku" class="block text-xs font-medium text-text-muted">Periode Tutup Buku (YYYYMM)</label>
                            <input
                                id="periode_tutup_buku"
                                name="periode_tutup_buku"
                                type="text"
                                maxlength="6"
                                value="{{ old('periode_tutup_buku', $periodeDefault) }}"
                                placeholder="202512"
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20"
                            >
                        </div>

                        <div>
                            <label for="password_awal" class="block text-xs font-medium text-text-muted">Password Awal Akun Baru (Opsional)</label>
                            <input
                                id="password_awal"
                                name="password_awal"
                                type="password"
                                minlength="6"
                                placeholder="Kosong = default 'password'"
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20"
                            >
                        </div>

                        <div>
                            <label for="tanggal_cut_off" class="block text-xs font-medium text-text-muted">Tanggal Fallback / Cut-Off</label>
                            <input
                                id="tanggal_cut_off"
                                name="tanggal_cut_off"
                                type="date"
                                value="{{ old('tanggal_cut_off', $tanggalCutOffDefault) }}"
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20"
                            >
                        </div>
                    </div>

                    <div x-show="jenisImport === 'PIUTANG'" x-transition x-cloak class="rounded-lg bg-slate-50 border border-surface-border p-4">
                        <label for="tanggal_cut_off_piutang" class="block text-xs font-medium text-text-muted">Tanggal Fallback Jatuh Tempo Cicilan</label>
                        <input
                            id="tanggal_cut_off_piutang"
                            name="tanggal_cut_off"
                            type="date"
                            :disabled="jenisImport !== 'PIUTANG'"
                            value="{{ old('tanggal_cut_off', $tanggalCutOffDefault) }}"
                            class="mt-1.5 block w-full sm:w-64 rounded-lg border border-surface-border bg-surface-card px-3 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20"
                        >
                    </div>

                    {{-- Area Upload File --}}
                    <div>
                        <label for="file_import" class="block text-xs font-medium text-text-muted">Pilih File (.xlsx, .xls, .csv)</label>
                        <label
                            for="file_import"
                            class="mt-1.5 flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-surface-border hover:border-brand-secondary bg-slate-50 hover:bg-status-success-bg px-6 py-8 text-center cursor-pointer transition-colors"
                        >
                            <div class="w-10 h-10 rounded-lg bg-surface-card border border-surface-border text-brand-secondary flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                    <polyline points="17 8 12 3 7 8" />
                                    <line x1="12" x2="12" y1="3" y2="15" />
                                </svg>
                            </div>
                            <p class="mt-3 text-sm font-medium text-text-main" x-text="fileName || 'Klik untuk memilih file Excel atau CSV'"></p>
                            <p class="mt-1 text-xs text-text-muted">Mendukung .xlsx, .xls, .csv (UTF-8, pemisah koma atau titik koma)</p>
                            <input
                                id="file_import"
                                name="file"
                                type="file"
                                required
                                accept=".xlsx,.xls,.csv"
                                @change="fileName = $event.target.files[0]?.name || ''"
                                class="sr-only"
                            >
                        </label>
                    </div>

                    <div class="pt-3 border-t border-surface-border flex items-center justify-end">
                        <button
                            type="submit"
                            :disabled="isUploading"
                            class="inline-flex items-center gap-2 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer disabled:opacity-60"
                        >
                            <svg x-show="isUploading" x-cloak class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                            </svg>
                            <span x-text="isUploading ? 'Memvalidasi File...' : 'Upload & Preview Validasi'">Upload &amp; Preview Validasi</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Template File Baku --}}
            <aside class="lg:col-span-5">
                <div class="rounded-xl bg-surface-card border border-surface-border p-6 space-y-4">
                    <div>
                        <h3 class="text-lg font-semibold text-text-main">Template File Baku</h3>
                        <p class="text-xs text-text-muted mt-0.5">Gunakan template berikut agar urutan kolom langsung dikenali oleh sistem.</p>
                    </div>

                    <div class="space-y-3">
                        @foreach ($templates as $jenisKey => $tpl)
                            <div class="rounded-lg border border-surface-border bg-slate-50 p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-text-main truncate">{{ $tpl['sheet_title'] }}</p>
                                    <p class="text-xs tabular-nums text-text-muted truncate">{{ count($tpl['headers']) }} kolom baku</p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a
                                        href="{{ route('admin.import.template', ['jenis' => $jenisKey, 'format' => 'xlsx']) }}"
                                        class="rounded-lg bg-brand-primary hover:bg-brand-primary-hover px-2.5 py-1.5 text-xs font-medium text-white transition-colors duration-150"
                                    >
                                        .XLSX
                                    </a>
                                    <a
                                        href="{{ route('admin.import.template', ['jenis' => $jenisKey, 'format' => 'csv']) }}"
                                        class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-100 px-2.5 py-1.5 text-xs font-medium text-text-main transition-colors duration-150"
                                    >
                                        .CSV
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="rounded-lg bg-status-warning-bg border border-amber-200 p-3 text-xs text-status-warning-text">
                        <strong>Mode Workbook Multi-Sheet:</strong> Gabungkan sheet <span class="font-medium">Anggota_sw</span>, <span class="font-medium">Piutang</span>, dan <span class="font-medium">Neraca 2025</span> dalam satu file .xlsx untuk migrasi tutup buku sekaligus.
                    </div>
                </div>
            </aside>
        </div>

        {{-- Riwayat Import --}}
        <section class="rounded-xl bg-surface-card border border-surface-border overflow-hidden">
            <div class="px-5 py-4 border-b border-surface-border">
                <h3 class="text-lg font-semibold text-text-main">Riwayat Import</h3>
                <p class="text-xs text-text-muted">Daftar proses import Excel/CSV yang sudah dikonfirmasi oleh Admin.</p>
            </div>

            @if ($logs->isEmpty())
                <div class="p-8 text-center text-sm text-text-muted">
                    Belum ada riwayat import melalui panel web.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-surface-border text-sm">
                        <thead class="bg-slate-50 text-xs font-medium uppercase tracking-wider text-text-muted">
                            <tr>
                                <th class="px-5 py-3 text-left">Waktu</th>
                                <th class="px-5 py-3 text-left">Jenis &amp; File</th>
                                <th class="px-5 py-3 text-center">Hasil Baris</th>
                                <th class="px-5 py-3 text-left">Diimpor Oleh</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-border bg-surface-card">
                            @foreach ($logs as $log)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-3.5 text-xs text-text-muted tabular-nums whitespace-nowrap">
                                        {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-text-main">{{ $log->labelJenis() }}</p>
                                        <p class="text-xs text-text-muted truncate max-w-xs">{{ $log->nama_file_asli }} ({{ strtoupper($log->format_file) }})</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-center tabular-nums text-xs whitespace-nowrap">
                                        <span class="text-status-success-text font-semibold">+{{ $log->baris_dibuat }}</span> /
                                        <span class="text-status-warning-text font-semibold">~{{ $log->baris_diperbarui }}</span> /
                                        <span class="text-text-muted">{{ $log->baris_dilewati }} skip</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-text-main whitespace-nowrap">
                                        {{ $log->diimporOleh?->nama_lengkap ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium bg-status-success-bg text-status-success-text">
                                            {{ $log->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.import.logs.show', $log) }}"
                                            class="inline-flex items-center rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-3 py-1.5 text-xs font-medium text-text-main transition-colors duration-150"
                                        >
                                            Lihat Log
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($logs->hasPages())
                    <div class="px-5 py-3 border-t border-surface-border">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
