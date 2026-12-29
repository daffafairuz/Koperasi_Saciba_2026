@extends('layouts.admin')

@section('title', 'Preview Validasi Import')
@section('header', 'Preview & Validasi Import (Dry-Run)')

@section('content')
    @php
        $summary = $preview['summary'] ?? [];
        $errorCount = (int) ($summary['error'] ?? 0);
        $canCommit = $errorCount === 0;
        $token = $preview['token'];
    @endphp

    <div
        x-data="{
            confirmModalOpen: false,
            isSubmitting: false,
            confirmCommit() {
                if (this.isSubmitting) return;
                this.isSubmitting = true;
                this.$refs.commitForm.submit();
            }
        }"
        @keydown.escape.window="if (!isSubmitting) { confirmModalOpen = false; }"
        class="max-w-7xl mx-auto space-y-6"
    >
        {{-- Top Banner Status Preview --}}
        <section class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-widest {{ $canCommit ? 'bg-emerald-500/10 text-emerald-700 border-emerald-500/20' : 'bg-rose-500/10 text-rose-700 border-rose-500/20' }}">
                        {{ $canCommit ? 'Siap Diproses (0 Error)' : "Strict Mode: {$errorCount} Error Ditemukan" }}
                    </span>
                    <span class="font-mono text-xs text-zinc-500">{{ $preview['nama_file_asli'] }} ({{ strtoupper($preview['format_file']) }})</span>
                </div>
                <h2 class="mt-2 text-xl font-bold tracking-tight text-zinc-950">Hasil Pratinjau Validasi — Belum Ada Data Ditulis ke Database</h2>
                <p class="mt-0.5 text-sm text-zinc-500">
                    Periksa seluruh baris dan ringkasan nominal di bawah sebelum mengonfirmasi proses import.
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <a
                    href="{{ route('admin.import.index') }}"
                    class="rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 transition"
                >
                    Batal &amp; Upload Ulang
                </a>

                @if (! $canCommit)
                    <a
                        href="{{ route('admin.import.errors', $token) }}"
                        class="rounded-xl bg-rose-600 hover:bg-rose-500 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition"
                    >
                        Unduh Laporan Error (.CSV)
                    </a>
                @else
                    <button
                        type="button"
                        @click="confirmModalOpen = true"
                        class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition cursor-pointer"
                    >
                        Konfirmasi &amp; Proses Import
                    </button>
                @endif
            </div>
        </section>

        {{-- Bento Ringkasan Angka Preview --}}
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Total Baris</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-zinc-950">{{ $summary['total_baris'] ?? 0 }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Akan Dibuat</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-emerald-700">{{ $summary['akan_dibuat'] ?? 0 }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">Akan Diperbarui</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-amber-700">{{ $summary['akan_diperbarui'] ?? 0 }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Dilewati (Skip)</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-zinc-700">{{ $summary['akan_dilewati'] ?? 0 }}</p>
            </div>
            <div class="rounded-2xl {{ $errorCount > 0 ? 'bg-rose-50 border-rose-200' : 'bg-white border-zinc-200/80' }} border p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider {{ $errorCount > 0 ? 'text-rose-700' : 'text-zinc-500' }}">Baris Error</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold {{ $errorCount > 0 ? 'text-rose-700' : 'text-zinc-950' }}">{{ $errorCount }}</p>
            </div>
        </section>

        {{-- Daftar Error Global / Validasi Strict Mode --}}
        @if (! empty($preview['errors']))
            <section class="rounded-2xl bg-rose-500/10 border border-rose-500/20 p-5 space-y-2">
                <h3 class="text-sm font-bold text-rose-800">Daftar Kesalahan Validasi (Wajib Diperbaiki)</h3>
                <ul class="list-disc pl-5 space-y-1 text-xs text-rose-700 max-h-56 overflow-y-auto">
                    @foreach (array_slice($preview['errors'], 0, 50) as $err)
                        <li>
                            <strong>{{ $err['row'] > 0 ? "Baris {$err['row']}" : 'Validasi Saldo' }}:</strong>
                            {{ $err['message'] }}
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Tabel Preview per Section / Sheet --}}
        @foreach ($preview['sections'] as $sectionKey => $section)
            <section class="rounded-2xl bg-white border border-zinc-200/80 shadow-xs overflow-hidden">
                <div class="px-5 py-4 border-b border-zinc-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h3 class="text-sm sm:text-base font-bold tracking-tight text-zinc-950">{{ $section['title'] }}</h3>
                    <div class="flex items-center gap-3 text-xs font-mono tabular-nums text-zinc-600 flex-wrap">
                        @if (isset($section['summary']['total_sw_awal_label']))
                            <span>Total SW Awal: <strong class="text-emerald-700">{{ $section['summary']['total_sw_awal_label'] }}</strong></span>
                        @endif
                        @if (isset($section['summary']['total_piutang_label']))
                            <span>Total Piutang: <strong class="text-emerald-700">{{ $section['summary']['total_piutang_label'] }}</strong></span>
                        @endif
                        @if (isset($section['summary']['total_masuk_label']))
                            <span>Masuk: <strong class="text-emerald-700">{{ $section['summary']['total_masuk_label'] }}</strong></span>
                            <span>Keluar: <strong class="text-rose-700">{{ $section['summary']['total_keluar_label'] }}</strong></span>
                            <span>Proyeksi Saldo: <strong class="text-zinc-950">{{ $section['summary']['saldo_akhir_label'] }}</strong></span>
                        @endif
                        @if (isset($section['summary']['total_nominal_label']))
                            <span>{{ $section['summary']['jumlah_struk'] ?? 0 }} struk &middot; Total: <strong class="text-emerald-700">{{ $section['summary']['total_nominal_label'] }}</strong></span>
                        @endif
                        @if (isset($section['saldo_label']))
                            <span>Saldo Kas Awal Tercatat: <strong class="text-emerald-700">{{ $section['saldo_label'] }}</strong></span>
                        @endif
                    </div>
                </div>

                @if (! empty($section['rows']))
                    @php
                        $displayHeaders = array_keys($section['rows'][0]['display'] ?? []);
                    @endphp
                    <div class="overflow-x-auto max-h-[28rem] overflow-y-auto">
                        <table class="min-w-full divide-y divide-zinc-200/80 text-xs">
                            <thead class="bg-zinc-50/90 sticky top-0 z-10 text-[11px] font-semibold uppercase tracking-wider text-zinc-500">
                                <tr>
                                    <th class="px-4 py-2.5 text-left">Baris</th>
                                    <th class="px-4 py-2.5 text-center">Aksi</th>
                                    @foreach ($displayHeaders as $dh)
                                        <th class="px-4 py-2.5 text-left">{{ $dh }}</th>
                                    @endforeach
                                    <th class="px-4 py-2.5 text-left">Catatan Validasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-100 bg-white">
                                @foreach (array_slice($section['rows'], 0, 200) as $row)
                                    @php
                                        $badge = match ($row['action']) {
                                            'CREATE' => 'bg-emerald-500/10 text-emerald-700 border-emerald-500/20',
                                            'UPDATE' => 'bg-amber-500/10 text-amber-700 border-amber-500/20',
                                            'SKIP' => 'bg-zinc-100 text-zinc-600 border-zinc-200',
                                            default => 'bg-rose-500/10 text-rose-700 border-rose-500/20',
                                        };
                                    @endphp
                                    <tr class="{{ $row['action'] === 'ERROR' ? 'bg-rose-50/40' : 'hover:bg-zinc-50/70' }}">
                                        <td class="px-4 py-2.5 font-mono tabular-nums text-zinc-500">{{ $row['row'] }}</td>
                                        <td class="px-4 py-2.5 text-center">
                                            <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $badge }}">
                                                {{ $row['action'] }}
                                            </span>
                                        </td>
                                        @foreach ($displayHeaders as $dh)
                                            <td class="px-4 py-2.5 text-zinc-800 whitespace-nowrap">{{ $row['display'][$dh] ?? '-' }}</td>
                                        @endforeach
                                        <td class="px-4 py-2.5 text-xs">
                                            @foreach ($row['errors'] as $msg)
                                                <p class="text-rose-700 font-medium">{{ $msg }}</p>
                                            @endforeach
                                            @foreach ($row['warnings'] as $msg)
                                                <p class="text-amber-700">{{ $msg }}</p>
                                            @endforeach
                                            @if (empty($row['errors']) && empty($row['warnings']))
                                                <span class="text-emerald-600">Valid</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($section['rows']) > 200)
                        <div class="px-5 py-2.5 bg-zinc-50 border-t border-zinc-100 text-xs text-zinc-500">
                            Menampilkan 200 baris pertama dari total {{ count($section['rows']) }} baris. Seluruh baris tetap akan diproses saat konfirmasi.
                        </div>
                    @endif
                @endif
            </section>
        @endforeach

        {{-- Form tersembunyi untuk Commit --}}
        <form x-ref="commitForm" method="POST" action="{{ route('admin.import.commit') }}" class="hidden">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
        </form>

        {{-- Confirmation Guard Modal --}}
        @if ($canCommit)
            <div
                x-show="confirmModalOpen"
                x-cloak
                x-transition.opacity
                @click.self="if (!isSubmitting) { confirmModalOpen = false; }"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-zinc-950/60 backdrop-blur-xs"
                role="dialog"
                aria-modal="true"
            >
                <div class="w-full max-w-md rounded-2xl bg-white border border-zinc-200 p-6 shadow-2xl space-y-5">
                    <div>
                        <h3 class="text-base font-bold tracking-tight text-zinc-950">Konfirmasi Proses Import Data</h3>
                        <p class="mt-1 text-xs text-zinc-500">
                            Seluruh baris akan disimpan secara atomik ke PostgreSQL dalam satu transaksi. Jika terjadi kendala sistem, seluruh perubahan dibatalkan otomatis.
                        </p>
                    </div>

                    <dl class="rounded-xl bg-zinc-50 border border-zinc-200/80 p-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-zinc-500">File Sumber</dt>
                            <dd class="font-mono text-xs font-semibold text-zinc-950 truncate max-w-[60%]">{{ $preview['nama_file_asli'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-zinc-500">Akan Dibuat</dt>
                            <dd class="font-mono tabular-nums font-bold text-emerald-600">{{ $summary['akan_dibuat'] ?? 0 }} baris</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-zinc-500">Akan Diperbarui</dt>
                            <dd class="font-mono tabular-nums font-bold text-amber-600">{{ $summary['akan_diperbarui'] ?? 0 }} baris</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-zinc-500">Dilewati (Idempoten)</dt>
                            <dd class="font-mono tabular-nums font-semibold text-zinc-700">{{ $summary['akan_dilewati'] ?? 0 }} baris</dd>
                        </div>
                    </dl>

                    <div class="flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="confirmModalOpen = false"
                            :disabled="isSubmitting"
                            class="rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 cursor-pointer disabled:opacity-50"
                        >
                            Periksa Kembali
                        </button>
                        <button
                            type="button"
                            @click="confirmCommit()"
                            :disabled="isSubmitting"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2.5 text-xs font-semibold text-white cursor-pointer disabled:bg-emerald-400"
                        >
                            <svg x-show="isSubmitting" x-cloak class="h-3.5 w-3.5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                            </svg>
                            <span x-text="isSubmitting ? 'Menyimpan ke DB...' : 'Ya, Proses Import Sekarang'">Ya, Proses Import Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
