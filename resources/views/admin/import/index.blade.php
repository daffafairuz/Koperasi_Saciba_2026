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
        {{-- Hero Header + Stepper 3 Langkah --}}
        <section class="rounded-2xl bg-gradient-to-br from-zinc-950 via-zinc-900 to-emerald-950 text-white border border-emerald-500/20 p-6 shadow-md">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/15 border border-emerald-500/25 px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-widest text-emerald-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        Two-Phase Commit &middot; Strict Mode
                    </span>
                    <h2 class="mt-2 text-2xl font-bold tracking-tight text-white">Pusat Import Data Massal</h2>
                    <p class="mt-1 text-sm text-zinc-300 max-w-2xl">
                        Unggah file <span class="font-mono text-emerald-300">.xlsx</span>, <span class="font-mono text-emerald-300">.xls</span>, atau <span class="font-mono text-emerald-300">.csv</span> (pemisah <code class="font-mono">,</code> maupun <code class="font-mono">;</code>). Sistem selalu menjalankan <strong>Dry-Run Preview</strong> terlebih dahulu sebelum menyimpan ke database.
                    </p>
                </div>

                <div class="flex items-center gap-3 text-xs shrink-0">
                    <div class="rounded-xl bg-white/10 border border-white/15 px-3.5 py-2.5">
                        <p class="font-mono text-[10px] text-emerald-300 font-semibold">01</p>
                        <p class="font-semibold text-white">Upload File</p>
                    </div>
                    <span class="text-zinc-500">&rarr;</span>
                    <div class="rounded-xl bg-white/5 border border-white/10 px-3.5 py-2.5">
                        <p class="font-mono text-[10px] text-zinc-400 font-semibold">02</p>
                        <p class="font-medium text-zinc-300">Preview &amp; Cek</p>
                    </div>
                    <span class="text-zinc-500">&rarr;</span>
                    <div class="rounded-xl bg-white/5 border border-white/10 px-3.5 py-2.5">
                        <p class="font-mono text-[10px] text-zinc-400 font-semibold">03</p>
                        <p class="font-medium text-zinc-300">Commit &amp; Audit</p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Form Upload & Opsi Import --}}
            <section class="lg:col-span-7 rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs space-y-5">
                <div>
                    <h3 class="text-base font-bold tracking-tight text-zinc-950">Unggah File Import</h3>
                    <p class="text-xs text-zinc-500 mt-0.5">Maksimal 10 MB / 5.000 baris per sekali unggah. Baris header wajib di baris pertama.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 text-sm text-rose-700">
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
                        <label for="jenis_import" class="block text-xs font-semibold uppercase tracking-wider text-zinc-600">Jenis Data Import</label>
                        <select
                            id="jenis_import"
                            name="jenis_import"
                            x-model="jenisImport"
                            required
                            class="mt-1.5 block w-full rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-sm text-zinc-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 transition"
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
                        class="grid grid-cols-1 sm:grid-cols-2 gap-4 rounded-xl bg-zinc-50 border border-zinc-200/80 p-4"
                    >
                        <div>
                            <label for="mode_import" class="block text-xs font-semibold uppercase tracking-wider text-zinc-600">Mode Simpanan Pokok Default</label>
                            <select
                                id="mode_import"
                                name="mode_import"
                                x-model="modeImport"
                                class="mt-1.5 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                                <option value="MIGRASI">Migrasi Tutup Buku (Default SP = LUNAS)</option>
                                <option value="TAMBAH_BARU">Anggota Baru (Default SP = BELUM_BAYAR)</option>
                            </select>
                        </div>

                        <div>
                            <label for="periode_tutup_buku" class="block text-xs font-semibold uppercase tracking-wider text-zinc-600">Periode Tutup Buku (YYYYMM)</label>
                            <input
                                id="periode_tutup_buku"
                                name="periode_tutup_buku"
                                type="text"
                                maxlength="6"
                                value="{{ old('periode_tutup_buku', $periodeDefault) }}"
                                placeholder="202512"
                                class="mt-1.5 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 font-mono tabular-nums text-sm text-zinc-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                        </div>

                        <div>
                            <label for="password_awal" class="block text-xs font-semibold uppercase tracking-wider text-zinc-600">Password Awal Akun Baru (Opsional)</label>
                            <input
                                id="password_awal"
                                name="password_awal"
                                type="password"
                                minlength="6"
                                placeholder="Kosong = default 'password'"
                                class="mt-1.5 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                        </div>

                        <div>
                            <label for="tanggal_cut_off" class="block text-xs font-semibold uppercase tracking-wider text-zinc-600">Tanggal Fallback / Cut-Off</label>
                            <input
                                id="tanggal_cut_off"
                                name="tanggal_cut_off"
                                type="date"
                                value="{{ old('tanggal_cut_off', $tanggalCutOffDefault) }}"
                                class="mt-1.5 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 font-mono tabular-nums text-sm text-zinc-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                            >
                        </div>
                    </div>

                    <div x-show="jenisImport === 'PIUTANG'" x-transition x-cloak class="rounded-xl bg-zinc-50 border border-zinc-200/80 p-4">
                        <label for="tanggal_cut_off_piutang" class="block text-xs font-semibold uppercase tracking-wider text-zinc-600">Tanggal Fallback Jatuh Tempo Cicilan</label>
                        <input
                            id="tanggal_cut_off_piutang"
                            name="tanggal_cut_off"
                            type="date"
                            :disabled="jenisImport !== 'PIUTANG'"
                            value="{{ old('tanggal_cut_off', $tanggalCutOffDefault) }}"
                            class="mt-1.5 block w-full sm:w-64 rounded-xl border border-zinc-200 bg-white px-3 py-2 font-mono tabular-nums text-sm text-zinc-950 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
                        >
                    </div>

                    {{-- Dropzone File Upload --}}
                    <div>
                        <label for="file_import" class="block text-xs font-semibold uppercase tracking-wider text-zinc-600">Pilih File (.xlsx, .xls, .csv)</label>
                        <label
                            for="file_import"
                            class="mt-1.5 flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-zinc-300 hover:border-emerald-500 bg-zinc-50/70 hover:bg-emerald-500/[0.03] px-6 py-8 text-center cursor-pointer transition"
                        >
                            <div class="h-11 w-11 rounded-xl bg-white border border-zinc-200 text-emerald-600 flex items-center justify-center shadow-xs">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                    <polyline points="17 8 12 3 7 8" />
                                    <line x1="12" x2="12" y1="3" y2="15" />
                                </svg>
                            </div>
                            <p class="mt-3 text-sm font-semibold text-zinc-900" x-text="fileName || 'Klik untuk memilih file Excel atau CSV'"></p>
                            <p class="mt-1 text-xs text-zinc-500">Mendukung .xlsx, .xls, .csv (UTF-8, pemisah koma atau titik koma)</p>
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

                    <div class="pt-3 border-t border-zinc-100 flex items-center justify-end">
                        <button
                            type="submit"
                            :disabled="isUploading"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition cursor-pointer disabled:bg-emerald-400"
                        >
                            <svg x-show="isUploading" x-cloak class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                            </svg>
                            <span x-text="isUploading ? 'Memvalidasi File...' : 'Upload & Preview Validasi'">Upload &amp; Preview Validasi</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Kartu Unduh Template Baku --}}
            <aside class="lg:col-span-5 space-y-4">
                <div class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs space-y-4">
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-zinc-950">Template File Baku</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">Gunakan template berikut agar urutan kolom A, B, C, D... langsung dikenali oleh sistem.</p>
                    </div>

                    <div class="space-y-3">
                        @foreach ($templates as $jenisKey => $tpl)
                            <div class="rounded-xl border border-zinc-200/80 bg-zinc-50/60 p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-zinc-900 truncate">{{ $tpl['sheet_title'] }}</p>
                                    <p class="text-[11px] font-mono text-zinc-500 truncate">{{ count($tpl['headers']) }} kolom baku</p>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a
                                        href="{{ route('admin.import.template', ['jenis' => $jenisKey, 'format' => 'xlsx']) }}"
                                        class="rounded-lg bg-zinc-900 hover:bg-zinc-800 px-2.5 py-1.5 text-[11px] font-semibold text-white transition"
                                    >
                                        .XLSX
                                    </a>
                                    <a
                                        href="{{ route('admin.import.template', ['jenis' => $jenisKey, 'format' => 'csv']) }}"
                                        class="rounded-lg border border-zinc-200 bg-white hover:bg-zinc-100 px-2.5 py-1.5 text-[11px] font-semibold text-zinc-700 transition"
                                    >
                                        .CSV
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="rounded-xl bg-amber-500/10 border border-amber-500/20 p-3 text-xs text-amber-800">
                        <strong>Mode Workbook Multi-Sheet:</strong> Gabungkan tab sheet <code class="font-mono">Anggota_sw</code>, <code class="font-mono">Piutang</code>, dan <code class="font-mono">Neraca 2025</code> dalam 1 file <code class="font-mono">.xlsx</code> untuk migrasi tutup buku sekaligus.
                    </div>
                </div>
            </aside>
        </div>

        {{-- Riwayat Audit Import (import_logs) --}}
        <section class="rounded-2xl bg-white border border-zinc-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-zinc-100 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm sm:text-base font-bold tracking-tight text-zinc-950">Riwayat Audit Import</h3>
                    <p class="text-xs text-zinc-500">Rekam jejak seluruh eksekusi import Excel/CSV yang pernah dikonfirmasi Admin.</p>
                </div>
            </div>

            @if ($logs->isEmpty())
                <div class="p-8 text-center text-sm text-zinc-500">
                    Belum ada riwayat import melalui panel web.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-200/80 text-sm">
                        <thead class="bg-zinc-50/80 text-xs font-semibold uppercase tracking-wider text-zinc-500">
                            <tr>
                                <th class="px-5 py-3 text-left">Waktu</th>
                                <th class="px-5 py-3 text-left">Jenis &amp; File</th>
                                <th class="px-5 py-3 text-center">Hasil Baris</th>
                                <th class="px-5 py-3 text-left">Diimpor Oleh</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                <th class="px-5 py-3 text-right">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 bg-white">
                            @foreach ($logs as $log)
                                <tr class="hover:bg-zinc-50/70 transition">
                                    <td class="px-5 py-3.5 text-xs text-zinc-600 tabular-nums whitespace-nowrap">
                                        {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-semibold text-zinc-950">{{ $log->labelJenis() }}</p>
                                        <p class="font-mono text-[11px] text-zinc-500 truncate max-w-xs">{{ $log->nama_file_asli }} ({{ strtoupper($log->format_file) }})</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-center font-mono tabular-nums text-xs whitespace-nowrap">
                                        <span class="text-emerald-700 font-semibold">+{{ $log->baris_dibuat }}</span> /
                                        <span class="text-amber-700 font-semibold">~{{ $log->baris_diperbarui }}</span> /
                                        <span class="text-zinc-500">{{ $log->baris_dilewati }} skip</span>
                                    </td>
                                    <td class="px-5 py-3.5 text-zinc-700 whitespace-nowrap">
                                        {{ $log->diimporOleh?->nama_lengkap ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-500/10 text-emerald-700 border-emerald-500/20">
                                            {{ $log->status }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('admin.import.logs.show', $log) }}"
                                            class="inline-flex items-center rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 transition"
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
                    <div class="px-5 py-3 border-t border-zinc-100">
                        {{ $logs->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
