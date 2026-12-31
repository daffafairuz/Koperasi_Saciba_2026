@extends('layouts.admin')

@section('title', 'Preview Validasi Import')
@section('header', 'Pratinjau & Validasi Import')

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
        {{-- Ringkasan Status Pratinjau --}}
        <section class="rounded-xl bg-surface-card border border-surface-border p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $canCommit ? 'bg-status-success-bg text-status-success-text' : 'bg-status-danger-bg text-status-danger-text' }}">
                        {{ $canCommit ? 'Siap Diproses (0 Error)' : "Strict Mode: {$errorCount} Error Ditemukan" }}
                    </span>
                    <span class="text-xs text-text-muted">{{ $preview['nama_file_asli'] }} ({{ strtoupper($preview['format_file']) }})</span>
                </div>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight text-text-main">Hasil Pratinjau Validasi — Belum Ada Data Disimpan</h2>
                <p class="mt-0.5 text-sm text-text-muted">
                    Periksa seluruh baris dan ringkasan nominal di bawah sebelum mengonfirmasi proses import.
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                <a
                    href="{{ route('admin.import.index') }}"
                    class="rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-4 py-2 text-sm font-medium text-text-main transition-colors duration-150"
                >
                    Batal &amp; Upload Ulang
                </a>

                @if (! $canCommit)
                    <a
                        href="{{ route('admin.import.errors', $token) }}"
                        class="rounded-lg bg-status-danger-text hover:bg-red-800 px-4 py-2 text-sm font-medium text-white transition-colors duration-150"
                    >
                        Unduh Laporan Error (.CSV)
                    </a>
                @else
                    <button
                        type="button"
                        @click="confirmModalOpen = true"
                        class="rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer"
                    >
                        Konfirmasi &amp; Proses Import
                    </button>
                @endif
            </div>
        </section>

        {{-- Ringkasan Angka Pratinjau --}}
        <section class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-text-muted">Total Baris</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-text-main">{{ $summary['total_baris'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-status-success-text">Akan Dibuat</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-status-success-text">{{ $summary['akan_dibuat'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-status-warning-text">Akan Diperbarui</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-status-warning-text">{{ $summary['akan_diperbarui'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-text-muted">Dilewati (Skip)</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-text-main">{{ $summary['akan_dilewati'] ?? 0 }}</p>
            </div>
            <div class="rounded-xl {{ $errorCount > 0 ? 'bg-status-danger-bg border-red-200' : 'bg-surface-card border-surface-border' }} border p-4">
                <p class="text-xs font-medium {{ $errorCount > 0 ? 'text-status-danger-text' : 'text-text-muted' }}">Baris Error</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold {{ $errorCount > 0 ? 'text-status-danger-text' : 'text-text-main' }}">{{ $errorCount }}</p>
            </div>
        </section>

        {{-- Daftar Error Validasi --}}
        @if (! empty($preview['errors']))
            <section class="rounded-xl bg-status-danger-bg border border-red-200 p-5 space-y-2">
                <h3 class="text-sm font-semibold text-status-danger-text">Daftar Kesalahan Validasi (Wajib Diperbaiki)</h3>
                <ul class="list-disc pl-5 space-y-1 text-xs text-status-danger-text max-h-56 overflow-y-auto">
                    @foreach (array_slice($preview['errors'], 0, 50) as $err)
                        <li>
                            <strong>{{ $err['row'] > 0 ? "Baris {$err['row']}" : 'Validasi Saldo' }}:</strong>
                            {{ $err['message'] }}
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Tabel Preview per Bagian / Sheet --}}
        @foreach ($preview['sections'] as $sectionKey => $section)
            <section class="rounded-xl bg-surface-card border border-surface-border overflow-hidden">
                <div class="px-5 py-4 border-b border-surface-border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <h3 class="text-base font-semibold text-text-main">{{ $section['title'] }}</h3>
                    <div class="flex items-center gap-3 text-xs tabular-nums text-text-muted flex-wrap">
                        @if (isset($section['summary']['total_sw_awal_label']))
                            <span>Total SW Awal: <strong class="text-status-success-text">{{ $section['summary']['total_sw_awal_label'] }}</strong></span>
                        @endif
                        @if (isset($section['summary']['total_piutang_label']))
                            <span>Total Piutang: <strong class="text-status-success-text">{{ $section['summary']['total_piutang_label'] }}</strong></span>
                        @endif
                        @if (isset($section['summary']['total_masuk_label']))
                            <span>Masuk: <strong class="text-status-success-text">{{ $section['summary']['total_masuk_label'] }}</strong></span>
                            <span>Keluar: <strong class="text-status-danger-text">{{ $section['summary']['total_keluar_label'] }}</strong></span>
                            <span>Proyeksi Saldo: <strong class="text-text-main">{{ $section['summary']['saldo_akhir_label'] }}</strong></span>
                        @endif
                        @if (isset($section['summary']['total_nominal_label']))
                            <span>{{ $section['summary']['jumlah_struk'] ?? 0 }} struk &middot; Total: <strong class="text-status-success-text">{{ $section['summary']['total_nominal_label'] }}</strong></span>
                        @endif
                        @if (isset($section['saldo_label']))
                            <span>Saldo Kas Awal Tercatat: <strong class="text-status-success-text">{{ $section['saldo_label'] }}</strong></span>
                        @endif
                    </div>
                </div>

                @if (! empty($section['rows']))
                    @php
                        $displayHeaders = array_keys($section['rows'][0]['display'] ?? []);
                    @endphp
                    <div class="overflow-x-auto max-h-[28rem] overflow-y-auto">
                        <table class="min-w-full divide-y divide-surface-border text-xs">
                            <thead class="bg-stone-50 sticky top-0 z-10 text-xs font-medium uppercase tracking-wider text-text-muted">
                                <tr>
                                    <th class="px-4 py-2.5 text-left whitespace-nowrap">Baris</th>
                                    <th class="px-4 py-2.5 text-center whitespace-nowrap">Aksi</th>
                                    @foreach ($displayHeaders as $dh)
                                        <th class="px-3 py-2.5 text-left whitespace-nowrap">{{ $dh }}</th>
                                    @endforeach
                                    <th class="px-3 py-2.5 text-left whitespace-nowrap">Catatan Validasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-surface-border bg-surface-card">
                                @foreach (array_slice($section['rows'], 0, 200) as $row)
                                    @php
                                        $badge = match ($row['action']) {
                                            'CREATE' => 'bg-status-success-bg text-status-success-text',
                                            'UPDATE' => 'bg-status-warning-bg text-status-warning-text',
                                            'SKIP' => 'bg-stone-100 text-text-muted',
                                            default => 'bg-status-danger-bg text-status-danger-text',
                                        };
                                    @endphp
                                    <tr class="{{ $row['action'] === 'ERROR' ? 'bg-red-50/40' : 'hover:bg-stone-50/70 transition-colors' }}">
                                        <td class="px-4 py-2.5 tabular-nums text-text-muted">{{ $row['row'] }}</td>
                                        <td class="px-4 py-2.5 text-center">
                                            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium {{ $badge }}">
                                                {{ $row['action'] }}
                                            </span>
                                        </td>
                                        @foreach ($displayHeaders as $dh)
                                            <td class="px-3 py-2.5 text-text-main max-w-[13rem] break-words tabular-nums">{{ $row['display'][$dh] ?? '-' }}</td>
                                        @endforeach
                                        <td class="px-3 py-2.5 text-xs min-w-[12rem]">
                                            @foreach ($row['errors'] as $msg)
                                                <p class="text-status-danger-text font-medium">{{ $msg }}</p>
                                            @endforeach
                                            @foreach ($row['warnings'] as $msg)
                                                <p class="text-status-warning-text">{{ $msg }}</p>
                                            @endforeach
                                            @if (empty($row['errors']) && empty($row['warnings']))
                                                <span class="text-status-success-text">Valid</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if (count($section['rows']) > 200)
                        <div class="px-5 py-2.5 bg-stone-50 border-t border-surface-border text-xs text-text-muted">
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

        {{-- Modal Konfirmasi Proses Import --}}
        @if ($canCommit)
            <div
                x-show="confirmModalOpen"
                x-cloak
                x-transition.opacity
                @click.self="if (!isSubmitting) { confirmModalOpen = false; }"
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-stone-900/40"
                role="dialog"
                aria-modal="true"
            >
                <div class="w-full max-w-md rounded-xl bg-surface-card border border-surface-border p-6 space-y-5">
                    <div>
                        <h3 class="text-base font-semibold text-text-main">Konfirmasi Proses Import Data</h3>
                        <p class="mt-1 text-xs text-text-muted">
                            Seluruh baris akan disimpan dalam satu transaksi database. Jika terjadi kendala sistem, seluruh perubahan dibatalkan otomatis.
                        </p>
                    </div>

                    <dl class="rounded-lg bg-stone-50 border border-surface-border p-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-text-muted">File Sumber</dt>
                            <dd class="text-xs font-medium text-text-main truncate max-w-[60%]">{{ $preview['nama_file_asli'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-text-muted">Akan Dibuat</dt>
                            <dd class="tabular-nums font-semibold text-status-success-text">{{ $summary['akan_dibuat'] ?? 0 }} baris</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-text-muted">Akan Diperbarui</dt>
                            <dd class="tabular-nums font-semibold text-status-warning-text">{{ $summary['akan_diperbarui'] ?? 0 }} baris</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-xs text-text-muted">Dilewati (Idempoten)</dt>
                            <dd class="tabular-nums font-medium text-text-main">{{ $summary['akan_dilewati'] ?? 0 }} baris</dd>
                        </div>
                    </dl>

                    <div class="flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="confirmModalOpen = false"
                            :disabled="isSubmitting"
                            class="rounded-lg border border-surface-border bg-surface-card hover:bg-stone-50 px-4 py-2 text-sm font-medium text-text-main cursor-pointer disabled:opacity-50"
                        >
                            Periksa Kembali
                        </button>
                        <button
                            type="button"
                            @click="confirmCommit()"
                            :disabled="isSubmitting"
                            class="inline-flex items-center gap-2 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white cursor-pointer disabled:opacity-60"
                        >
                            <svg x-show="isSubmitting" x-cloak class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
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
