@extends('layouts.admin')

@section('title', 'Cairkan Pinjaman Baru')
@section('header', 'Pencairan Pinjaman Baru')

@section('content')
    <div
        x-data="{
            jenisPinjaman: @js(old('jenis_pinjaman', \App\Models\Pinjaman::JENIS_UANG)),
            namaBarang: @js(old('nama_barang', '')),
            pokokPinjaman: Number(@js(old('pokok_pinjaman', 1000000))) || 0,
            tenorBulan: Number(@js(old('tenor_bulan', 10))) || 1,
            marginBarangPersen: {{ number_format($persenMarginBarang, 2, '.', '') }},
            maxKas: {{ number_format($totalKasKoperasiAngka, 2, '.', '') }},
            keterangan: @js(old('keterangan', '')),
            confirmModalOpen: false,
            isSubmitting: false,
            selectedAnggotaNama: '',

            get isExtendedMargin() {
                return this.jenisPinjaman === 'BARANG' && this.tenorValid > 10;
            },
            get persenMargin() {
                if (this.jenisPinjaman === 'BARANG' && this.tenorValid <= 10) {
                    return this.marginBarangPersen;
                }
                if (this.jenisPinjaman === 'BARANG' && this.tenorValid > 10) {
                    return Number((this.marginBarangPersen * 2).toFixed(2));
                }
                return 0;
            },
            get pokokCents() {
                return Math.max(0, Math.round((Number(this.pokokPinjaman) || 0) * 100));
            },
            get marginCents() {
                return Math.round(this.pokokCents * (this.persenMargin / 100));
            },
            get totalTagihanCents() {
                return this.pokokCents + this.marginCents;
            },
            get tenorValid() {
                const t = parseInt(this.tenorBulan, 10);
                return Number.isFinite(t) && t >= 1 ? Math.min(60, t) : 1;
            },
            get cicilanDasarCents() {
                return Math.floor(this.totalTagihanCents / this.tenorValid);
            },
            get cicilanTerakhirCents() {
                return this.totalTagihanCents - (this.cicilanDasarCents * (this.tenorValid - 1));
            },
            get melebihiKas() {
                return (this.pokokCents / 100) > this.maxKas;
            },
            formatRp(cents) {
                const nilai = Math.round(cents / 100);
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(nilai);
            },
            openConfirmModal() {
                if (this.melebihiKas || this.isSubmitting) {
                    return;
                }
                if (!this.$refs.pinjamanForm.reportValidity()) {
                    return;
                }
                const selectEl = this.$refs.anggotaSelect;
                this.selectedAnggotaNama = selectEl && selectEl.selectedIndex > 0
                    ? selectEl.options[selectEl.selectedIndex].text.trim()
                    : '-';
                this.confirmModalOpen = true;
            },
            confirmSubmit() {
                if (this.isSubmitting) {
                    return;
                }
                this.isSubmitting = true;
                this.$refs.pinjamanForm.submit();
            }
        }"
        @keydown.escape.window="if (!isSubmitting) { confirmModalOpen = false; }"
        class="max-w-5xl mx-auto space-y-6"
    >
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight text-text-main">Form Pencairan Pinjaman</h2>
                <p class="text-sm text-text-muted mt-0.5">
                    Jadwal angsuran bulanan dibuat otomatis saat pencairan disimpan (penyesuaian pembulatan pada cicilan terakhir).
                </p>
            </div>
            <a
                href="{{ route('admin.pinjaman.index') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-3.5 py-2 text-sm font-medium text-text-main transition-colors duration-150 shrink-0"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m12 19-7-7 7-7" />
                    <path d="M19 12H5" />
                </svg>
                <span>Kembali</span>
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Form Input --}}
            <div class="lg:col-span-7 rounded-xl bg-surface-card border border-surface-border p-6">
                @if ($errors->any())
                    <div class="mb-5 rounded-lg bg-status-danger-bg border border-red-200 p-4 text-sm text-status-danger-text">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form x-ref="pinjamanForm" method="POST" action="{{ route('admin.pinjaman.store') }}" @submit.prevent="openConfirmModal()" class="space-y-5">
                    @csrf

                    <div>
                        <label for="anggota_id" class="block text-xs font-medium text-text-muted">Anggota Peminjam (Aktif)</label>
                        <select
                            id="anggota_id"
                            x-ref="anggotaSelect"
                            name="anggota_id"
                            required
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                            <option value="">-- Pilih Anggota Aktif --</option>
                            @foreach ($daftarAnggotaAktif as $anggota)
                                <option value="{{ $anggota->id }}" @selected(old('anggota_id') === $anggota->id)>
                                    {{ $anggota->nomor_anggota }} — {{ $anggota->nama_lengkap }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="jenis_pinjaman" class="block text-xs font-medium text-text-muted">Jenis Pinjaman</label>
                            <select
                                id="jenis_pinjaman"
                                name="jenis_pinjaman"
                                x-model="jenisPinjaman"
                                required
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                            >
                                <option value="{{ \App\Models\Pinjaman::JENIS_UANG }}">Pinjaman Uang (Margin 0%)</option>
                                <option value="{{ \App\Models\Pinjaman::JENIS_BARANG }}">Pinjaman Barang (Margin {{ number_format($persenMarginBarang, 2, ',', '.') }}% &le;10 bln / {{ number_format($persenMarginBarang * 2, 2, ',', '.') }}% &gt;10 bln)</option>
                            </select>
                        </div>

                        <div>
                            <label for="tanggal_cair" class="block text-xs font-medium text-text-muted">Tanggal Cair</label>
                            <input
                                id="tanggal_cair"
                                name="tanggal_cair"
                                type="date"
                                required
                                value="{{ old('tanggal_cair', now()->toDateString()) }}"
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                            >
                        </div>
                    </div>

                    <div x-show="jenisPinjaman === 'BARANG'" x-transition x-cloak>
                        <label for="nama_barang" class="block text-xs font-medium text-text-muted">Nama / Spesifikasi Barang</label>
                        <input
                            id="nama_barang"
                            name="nama_barang"
                            type="text"
                            x-model="namaBarang"
                            :required="jenisPinjaman === 'BARANG'"
                            placeholder="Contoh: Kulkas 2 Pintu Sharp / Laptop Lenovo"
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="pokok_pinjaman" class="block text-xs font-medium text-text-muted">Pokok Pinjaman (Rp)</label>
                            <input
                                id="pokok_pinjaman"
                                name="pokok_pinjaman"
                                type="number"
                                step="1000"
                                min="50000"
                                required
                                x-model.number="pokokPinjaman"
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                            >
                            <p class="mt-1 text-xs text-text-muted tabular-nums">Min Rp 50.000 &middot; Maks {{ format_rupiah($totalKasKoperasi) }}</p>
                        </div>

                        <div>
                            <label for="tenor_bulan" class="block text-xs font-medium text-text-muted">Tenor (Bulan)</label>
                            <input
                                id="tenor_bulan"
                                name="tenor_bulan"
                                type="number"
                                min="1"
                                max="60"
                                required
                                x-model.number="tenorBulan"
                                class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 tabular-nums text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                            >
                            <p class="mt-1 text-xs text-text-muted">Rentang 1–60 bulan. Tenor &gt; 10 bln (Barang): 2&times; margin.</p>
                        </div>
                    </div>

                    <div>
                        <label for="keterangan" class="block text-xs font-medium text-text-muted">Keterangan Tambahan (Opsional)</label>
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            rows="2"
                            maxlength="500"
                            x-model="keterangan"
                            placeholder="Catatan opsional terkait pencairan..."
                            class="mt-1.5 block w-full rounded-lg border border-surface-border bg-surface-card px-3.5 py-2 text-sm text-text-main focus:border-brand-secondary focus:outline-none focus:ring-2 focus:ring-brand-secondary/20 transition-colors"
                        >{{ old('keterangan') }}</textarea>
                    </div>

                    <div class="pt-4 border-t border-surface-border flex items-center justify-end gap-3">
                        <a
                            href="{{ route('admin.pinjaman.index') }}"
                            class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main transition-colors duration-150"
                        >
                            Batal
                        </a>
                        <button
                            type="button"
                            @click="openConfirmModal()"
                            :disabled="melebihiKas || isSubmitting"
                            :class="melebihiKas || isSubmitting ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-brand-secondary hover:bg-brand-secondary-hover text-white cursor-pointer'"
                            class="rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150"
                        >
                            Cairkan Pinjaman &amp; Buat Jadwal
                        </button>
                    </div>
                </form>
            </div>

            {{-- Panel Kalkulator Cicilan --}}
            <aside class="lg:col-span-5 rounded-xl bg-brand-primary text-white border border-brand-primary p-6 space-y-5 lg:sticky lg:top-20">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-medium text-slate-300">Simulasi Otomatis</p>
                        <h3 class="mt-1 text-lg font-semibold text-white">Kalkulator Cicilan</h3>
                        <p class="text-xs text-slate-300 mt-0.5">Mengikuti jenis pinjaman, pokok, dan tenor yang diisi.</p>
                    </div>
                    <div class="w-9 h-9 rounded-lg bg-slate-700 text-slate-100 flex items-center justify-center shrink-0">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="16" height="20" x="4" y="2" rx="2" />
                            <line x1="8" x2="16" y1="6" y2="6" />
                            <line x1="16" x2="16" y1="14" y2="18" />
                            <path d="M16 10h.01" />
                            <path d="M12 10h.01" />
                            <path d="M8 10h.01" />
                            <path d="M12 14h.01" />
                            <path d="M8 14h.01" />
                            <path d="M12 18h.01" />
                            <path d="M8 18h.01" />
                        </svg>
                    </div>
                </div>

                <div class="rounded-lg bg-slate-700/60 border border-slate-600 px-4 py-3 text-xs flex items-center justify-between gap-2">
                    <span class="text-slate-300">Kas Tersedia Saat Ini</span>
                    <span class="tabular-nums font-semibold text-white">{{ format_rupiah($totalKasKoperasi) }}</span>
                </div>

                <div x-show="melebihiKas" x-cloak class="rounded-lg bg-red-900/50 border border-red-400/50 p-3 text-xs text-red-100">
                    Pokok pinjaman melebihi saldo kas koperasi yang tersedia saat ini.
                </div>

                <dl class="space-y-3 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-300">Pokok Pinjaman</dt>
                        <dd class="tabular-nums font-semibold text-white" x-text="formatRp(pokokCents)"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-slate-300">
                            Margin (<span class="tabular-nums" x-text="persenMargin"></span>%)
                            <span x-show="isExtendedMargin" x-cloak class="ml-1 inline-flex items-center rounded-md bg-brand-accent/20 px-1.5 py-0.5 text-xs font-medium text-amber-200">2x Tenor &gt;10</span>
                        </dt>
                        <dd class="tabular-nums font-semibold text-amber-200" x-text="formatRp(marginCents)"></dd>
                    </div>
                    <div class="pt-3 border-t border-slate-600 flex items-center justify-between gap-2">
                        <dt class="font-medium text-slate-200">Total Tagihan</dt>
                        <dd class="tabular-nums text-lg font-semibold text-white" x-text="formatRp(totalTagihanCents)"></dd>
                    </div>
                </dl>

                <div class="rounded-lg bg-slate-900/50 border border-slate-600 p-4 space-y-1.5">
                    <p class="text-xs font-medium text-slate-300">
                        Estimasi Angsuran / Bulan (<span class="tabular-nums" x-text="tenorValid"></span>x)
                    </p>
                    <p class="tabular-nums text-3xl font-semibold text-white" x-text="formatRp(cicilanDasarCents)"></p>
                    <p
                        x-show="cicilanTerakhirCents !== cicilanDasarCents"
                        x-cloak
                        class="text-xs text-slate-300"
                    >
                        Cicilan terakhir (ke-<span class="tabular-nums" x-text="tenorValid"></span>):
                        <strong class="tabular-nums text-white" x-text="formatRp(cicilanTerakhirCents)"></strong> (penyesuaian pembulatan).
                    </p>
                </div>
            </aside>
        </div>

        {{-- Modal Konfirmasi Pencairan Pinjaman --}}
        <div
            x-show="confirmModalOpen"
            x-cloak
            x-transition.opacity
            @click.self="if (!isSubmitting) { confirmModalOpen = false; }"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-konfirmasi-pinjaman-title"
        >
            <div class="w-full max-w-md rounded-xl bg-surface-card border border-surface-border p-6 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-lg bg-status-success-bg text-status-success-text flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10" />
                                <path d="m9 12 2 2 4-4" />
                            </svg>
                        </div>
                        <div>
                            <h3 id="modal-konfirmasi-pinjaman-title" class="text-base font-semibold text-text-main">
                                Konfirmasi Pencairan Pinjaman
                            </h3>
                            <p class="mt-0.5 text-xs text-text-muted">
                                Pastikan seluruh rincian kontrak sudah benar sebelum kas dicairkan.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="if (!isSubmitting) { confirmModalOpen = false; }"
                        :disabled="isSubmitting"
                        aria-label="Tutup modal konfirmasi"
                        class="rounded-lg p-1 text-text-muted hover:bg-slate-100 hover:text-text-main cursor-pointer disabled:opacity-40"
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M18 6 6 18" />
                            <path d="m6 6 12 12" />
                        </svg>
                    </button>
                </div>

                <dl class="rounded-lg bg-slate-50 border border-surface-border p-4 space-y-2.5 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs text-text-muted shrink-0">Anggota Penerima</dt>
                        <dd class="text-right font-medium text-text-main" x-text="selectedAnggotaNama"></dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs text-text-muted shrink-0">Jenis Pinjaman</dt>
                        <dd class="text-right font-medium text-text-main">
                            <span x-text="jenisPinjaman === 'BARANG' ? 'BARANG' : 'UANG (0%)'"></span>
                            <span x-show="jenisPinjaman === 'BARANG' && namaBarang" class="block text-xs font-normal text-text-muted" x-text="namaBarang"></span>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-xs text-text-muted">Pokok Pinjaman</dt>
                        <dd class="tabular-nums font-semibold text-text-main" x-text="formatRp(pokokCents)"></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-xs text-text-muted">Margin</dt>
                        <dd class="tabular-nums font-medium text-text-main">
                            <span x-text="persenMargin"></span>% &middot; <span x-text="formatRp(marginCents)"></span>
                            <span x-show="isExtendedMargin" x-cloak class="ml-1 inline-flex items-center rounded-md bg-status-warning-bg px-1.5 py-0.5 text-xs font-medium text-status-warning-text">2x</span>
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-xs text-text-muted">Tenor &amp; Cicilan/Bln</dt>
                        <dd class="tabular-nums font-medium text-text-main">
                            <span x-text="tenorValid"></span> bln &middot; <span x-text="formatRp(cicilanDasarCents)"></span>
                        </dd>
                    </div>
                    <div x-show="keterangan.trim() !== ''" x-cloak class="flex items-start justify-between gap-3">
                        <dt class="text-xs text-text-muted shrink-0">Keterangan</dt>
                        <dd class="text-right text-xs text-text-main break-words max-w-[60%]" x-text="keterangan.trim()"></dd>
                    </div>
                    <div class="pt-2.5 border-t border-surface-border flex items-center justify-between gap-3">
                        <dt class="text-xs font-medium text-text-muted">Total Tagihan Akhir</dt>
                        <dd class="tabular-nums text-lg font-semibold text-status-success-text" x-text="formatRp(totalTagihanCents)"></dd>
                    </div>
                </dl>

                <div class="flex items-center justify-end gap-2.5 pt-1">
                    <button
                        type="button"
                        @click="confirmModalOpen = false"
                        :disabled="isSubmitting"
                        class="rounded-lg border border-surface-border bg-surface-card hover:bg-slate-50 px-4 py-2 text-sm font-medium text-text-main transition-colors duration-150 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        Periksa Kembali
                    </button>
                    <button
                        type="button"
                        @click="confirmSubmit()"
                        :disabled="isSubmitting"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-secondary hover:bg-brand-secondary-hover px-4 py-2 text-sm font-medium text-white transition-colors duration-150 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <svg x-show="isSubmitting" x-cloak class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                        </svg>
                        <span x-text="isSubmitting ? 'Memproses Pencairan...' : 'Ya, Cairkan Pinjaman'">Ya, Cairkan Pinjaman</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
