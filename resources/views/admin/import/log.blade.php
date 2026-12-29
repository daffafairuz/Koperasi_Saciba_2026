@extends('layouts.admin')

@section('title', 'Detail Log Import')
@section('header', 'Detail Audit Log Import')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-zinc-950">{{ $log->labelJenis() }}</h2>
                <p class="text-xs font-mono text-zinc-500 mt-0.5">{{ $log->nama_file_asli }} &middot; {{ $log->created_at->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
            <a
                href="{{ route('admin.import.index') }}"
                class="rounded-xl border border-zinc-200 bg-white px-3.5 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 transition"
            >
                &larr; Kembali ke Pusat Import
            </a>
        </div>

        <section class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Total Baris</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-zinc-950">{{ $log->total_baris }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Dibuat</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-emerald-700">{{ $log->baris_dibuat }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">Diperbarui</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-amber-700">{{ $log->baris_diperbarui }}</p>
            </div>
            <div class="rounded-2xl bg-white border border-zinc-200/80 p-4 shadow-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500">Dilewati</p>
                <p class="mt-1.5 font-mono tabular-nums text-2xl font-bold text-zinc-700">{{ $log->baris_dilewati }}</p>
            </div>
        </section>

        <section class="rounded-2xl bg-white border border-zinc-200/80 p-6 shadow-xs space-y-4">
            <h3 class="text-sm font-bold uppercase tracking-wider text-zinc-500">Metadata &amp; Ringkasan Finansial</h3>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-zinc-500">Diimpor Oleh</dt>
                    <dd class="font-semibold text-zinc-950">{{ $log->diimporOleh?->nama_lengkap ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-zinc-500">Format &amp; Ukuran</dt>
                    <dd class="font-mono text-zinc-900">{{ strtoupper($log->format_file) }} &middot; {{ number_format($log->ukuran_bytes / 1024, 1, ',', '.') }} KB</dd>
                </div>
                <div>
                    <dt class="text-xs text-zinc-500">Mode Import</dt>
                    <dd class="font-mono text-zinc-900">{{ $log->mode_import }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-zinc-500">Status</dt>
                    <dd>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-500/10 text-emerald-700 border-emerald-500/20">
                            {{ $log->status }}
                        </span>
                    </dd>
                </div>
            </dl>

            @if (! empty($log->ringkasan_json))
                <div class="pt-4 border-t border-zinc-100 space-y-3">
                    @foreach ($log->ringkasan_json as $key => $val)
                        <div class="rounded-xl bg-zinc-50 border border-zinc-200/80 p-4">
                            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-zinc-600">{{ str_replace('_', ' ', $key) }}</p>
                            @if (is_array($val))
                                <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    @foreach ($val as $subKey => $subVal)
                                        @if ($subKey === 'placeholders' && is_array($subVal) && count($subVal) > 0)
                                            <div class="sm:col-span-2 mt-2 rounded-lg bg-amber-500/10 border border-amber-500/20 p-3 text-amber-800">
                                                <p class="font-semibold">Anggota dengan No. HP Placeholder ({{ count($subVal) }}):</p>
                                                <ul class="mt-1 list-disc pl-4 space-y-0.5 font-mono text-[11px]">
                                                    @foreach ($subVal as $ph)
                                                        <li>{{ $ph['nomor_anggota'] }} — {{ $ph['nama_lengkap'] }} ({{ $ph['no_hp_placeholder'] }})</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @elseif (! is_array($subVal))
                                            <div class="flex justify-between gap-2 bg-white rounded-lg px-3 py-1.5 border border-zinc-200/60">
                                                <span class="text-zinc-500">{{ str_replace('_', ' ', ucfirst($subKey)) }}</span>
                                                <span class="font-mono tabular-nums font-semibold text-zinc-900">{{ $subVal }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-1 font-mono tabular-nums text-lg font-bold text-emerald-700">{{ $val }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
