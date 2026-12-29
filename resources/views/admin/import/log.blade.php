@extends('layouts.admin')

@section('title', 'Detail Log Import')
@section('header', 'Detail Riwayat Import')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-text-main">{{ $log->labelJenis() }}</h2>
                <p class="text-xs text-text-muted mt-0.5 tabular-nums">{{ $log->nama_file_asli }} &middot; {{ $log->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
            <a
                href="{{ route('admin.import.index') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150 self-start sm:self-auto"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7" />
                    <path d="M19 12H5" />
                </svg>
                <span>Kembali ke Pusat Import</span>
            </a>
        </div>

        <section class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-text-muted">Total Baris</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-text-main">{{ $log->total_baris }}</p>
            </div>
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-status-success-text">Dibuat</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-status-success-text">{{ $log->baris_dibuat }}</p>
            </div>
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-status-warning-text">Diperbarui</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-status-warning-text">{{ $log->baris_diperbarui }}</p>
            </div>
            <div class="rounded-xl bg-surface-card border border-surface-border p-4">
                <p class="text-xs font-medium text-text-muted">Dilewati</p>
                <p class="mt-1.5 tabular-nums text-2xl font-semibold text-text-main">{{ $log->baris_dilewati }}</p>
            </div>
        </section>

        <section class="rounded-xl bg-surface-card border border-surface-border p-6 space-y-4">
            <h3 class="text-base font-semibold text-text-main">Metadata &amp; Ringkasan Keuangan</h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-text-muted">Diimpor Oleh</dt>
                    <dd class="font-medium text-text-main">{{ $log->diimporOleh?->nama_lengkap ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-text-muted">Format &amp; Ukuran</dt>
                    <dd class="tabular-nums text-text-main">{{ strtoupper($log->format_file) }} &middot; {{ number_format($log->ukuran_bytes / 1024, 1, ',', '.') }} KB</dd>
                </div>
                <div>
                    <dt class="text-xs text-text-muted">Mode Import</dt>
                    <dd class="text-text-main">{{ $log->mode_import }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-text-muted">Status</dt>
                    <dd>
                        <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium bg-status-success-bg text-status-success-text">
                            {{ $log->status }}
                        </span>
                    </dd>
                </div>
            </dl>

            @if (! empty($log->ringkasan_json))
                <div class="pt-4 border-t border-surface-border space-y-3">
                    @foreach ($log->ringkasan_json as $key => $val)
                        <div class="rounded-lg bg-slate-50 border border-surface-border p-4">
                            <p class="text-xs font-medium uppercase tracking-wider text-text-muted">{{ str_replace('_', ' ', $key) }}</p>
                            @if (is_array($val))
                                <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    @foreach ($val as $subKey => $subVal)
                                        @if ($subKey === 'placeholders' && is_array($subVal) && count($subVal) > 0)
                                            <div class="sm:col-span-2 mt-2 rounded-lg bg-status-warning-bg border border-amber-200 p-3 text-status-warning-text">
                                                <p class="font-medium">Anggota dengan No. HP Sementara ({{ count($subVal) }}):</p>
                                                <ul class="mt-1 list-disc pl-4 space-y-0.5 tabular-nums">
                                                    @foreach ($subVal as $ph)
                                                        <li>{{ $ph['nomor_anggota'] }} — {{ $ph['nama_lengkap'] }} ({{ $ph['no_hp_placeholder'] }})</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @elseif (! is_array($subVal))
                                            <div class="flex justify-between gap-2 bg-surface-card rounded-lg px-3 py-1.5 border border-surface-border">
                                                <span class="text-text-muted">{{ str_replace('_', ' ', ucfirst($subKey)) }}</span>
                                                <span class="tabular-nums font-medium text-text-main">{{ $subVal }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-1 tabular-nums text-lg font-semibold text-status-success-text">{{ $val }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
