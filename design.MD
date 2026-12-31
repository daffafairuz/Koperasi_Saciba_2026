# DESIGN.md — Sistem Desain & Aturan UI Koperasi Jasa Berkah Saciba

Dokumen ini adalah satu-satunya acuan visual untuk seluruh halaman **Landing Page** dan **Dashboard (Admin & Anggota)** pada proyek **Koperasi Jasa Berkah Saciba (Laravel + Tailwind CSS v4)**.
Tujuan: menghasilkan antarmuka yang **bersih, modern, amanah, nyaman dibaca, dan tidak terlihat seperti buatan AI (*anti-AI-slop*)**.

---

## 1. Setup Tailwind CSS v4 (`resources/css/app.css`)

Gunakan konfigurasi token `@theme` berikut. Jangan menulis kode warna hex secara acak di dalam file Blade.

```css
@import "tailwindcss";

@theme {
  /* === Brand & Accent === */
  --color-brand-primary: #166534;       /* Green 800 (Deep Forest) — Tombol Utama, Menu Aktif, Kartu Sorotan */
  --color-brand-primary-hover: #14532D;
  --color-brand-secondary: #15803D;     /* Green 700 — CTA Transaksi */
  --color-brand-secondary-hover: #166534;
  --color-brand-accent: #CA8A04;        /* Yellow 600 — Highlight Ringan */

  /* === Neutrals === */
  --color-surface-bg: #FAF9F6;          /* Warm off-white — Latar halaman */
  --color-surface-card: #FFFFFF;        /* Card, tabel, sidebar, modal */
  --color-surface-border: #E7E5E4;      /* Stone 200 — Border tipis 1px */
  --color-text-main: #1C1917;           /* Stone 900 — Teks utama */
  --color-text-muted: #78716C;          /* Stone 500 — Subjudul, label, caption */

  /* === Semantic Status === */
  --color-status-success-text: #166534;
  --color-status-success-bg: #F0FDF4;
  --color-status-warning-text: #B45309;
  --color-status-warning-bg: #FFFBEB;
  --color-status-danger-text: #B91C1C;
  --color-status-danger-bg: #FEF2F2;

  /* === Typography === */
  --font-display: "Outfit", ui-sans-serif, system-ui, sans-serif;
  --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;

  /* === Radius === */
  --radius-card: 0.75rem;   /* 12px (rounded-xl) */
  --radius-control: 0.5rem; /* 8px (rounded-lg) */
  --radius-badge: 0.375rem; /* 6px (rounded-md) */
}

@layer base {
  body {
    background-color: var(--color-surface-bg);
    color: var(--color-text-main);
    font-family: var(--font-sans);
    -webkit-font-smoothing: antialiased;
  }

  h1, h2, h3, h4 {
    font-family: var(--font-display);
    letter-spacing: -0.025em;
  }
}
Google Fonts (<head> di Layout Utama)
Pastikan font berikut dimuat di resources/views/layouts/app.blade.php dan layout guest/landing:

HTML
<link rel="preconnect" href="[https://fonts.googleapis.com](https://fonts.googleapis.com)">
<link rel="preconnect" href="[https://fonts.gstatic.com](https://fonts.gstatic.com)" crossorigin>
<link href="[https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap](https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap)" rel="stylesheet">
Scrollbar Tipis: scrollbar-width thin + scrollbar-color #D6D3D1 transparent (lihat @layer base di app.css), tanpa scrollbar abu-abu tebal bawaan Windows.

2. Tipografi & Aturan Angka Keuangan
Heading (font-display): Outfit (font-semibold atau font-bold, tracking-tight).

H1: text-3xl sm:text-4xl font-bold leading-tight

H2: text-2xl font-semibold

H3: text-lg font-semibold

Body (font-sans): Plus Jakarta Sans (text-sm untuk dashboard, text-base untuk landing page, leading-relaxed).

Label / Caption: text-xs font-medium text-text-muted.

Aturan Nominal Rupiah (WAJIB):

Selalu gunakan class tabular-nums pada semua nominal uang (saldo, simpanan pokok, simpanan wajib, cicilan, sisa pinjaman) agar digit sejajar lurus.

Pada tabel, kolom nominal wajib rata kanan (text-right).

Gunakan format Indonesia konsisten: Rp150.000 (tanpa desimal ,00 kecuali diperlukan).

3. Spacing & Konsistensi Layout
Landing Page: Jarak antar section py-16 lg:py-24. Lebar konten maksimal max-w-6xl mx-auto px-4 sm:px-6 lg:px-8. Paragraf dibatasi max-w-prose.

Dashboard: Padding konten utama p-4 sm:p-6 lg:p-8. Jarak antar elemen grid gap-4 atau gap-6.

Border Radius Proporsional:

Card / Panel / Modal: rounded-xl

Tombol / Input / Select: rounded-lg

Badge Status: rounded-md

4. Spesifikasi Komponen
Card KPI Dashboard:

bg-surface-card border border-surface-border rounded-xl p-5

Tanpa shadow-lg atau gradasi. Isi maksimal: 1 label kecil (text-xs text-text-muted), 1 angka utama (text-2xl font-semibold tabular-nums text-text-main), dan 1 baris info pembanding singkat.

Tabel Data (Anggota, Simpanan, Pinjaman, Cicilan):

Bungkus dengan bg-surface-card border border-surface-border rounded-xl overflow-hidden.

Header tabel: bg-stone-50 text-xs font-medium uppercase tracking-wider text-text-muted.

Baris: divide-y divide-surface-border, hover halus hover:bg-stone-50/70 transition-colors.

Jangan membungkus tiap baris menjadi kotak terpisah.

Tombol:

Primary: bg-brand-primary hover:bg-brand-primary-hover text-white rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150.

Secondary / CTA Hijau Hutan: bg-brand-secondary hover:bg-brand-secondary-hover text-white rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150.

Outline / Netral: bg-surface-card hover:bg-stone-50 text-text-main border border-surface-border rounded-lg px-4 py-2 text-sm font-medium transition-colors duration-150.

Badge Status (rounded-md px-2 py-0.5 text-xs font-medium):

LUNAS / AKTIF: bg-status-success-bg text-status-success-text

SEBAGIAN / MENUNGGU: bg-status-warning-bg text-status-warning-text

KELUAR / TERLAMBAT: bg-status-danger-bg text-status-danger-text

Modal Konfirmasi:

Aksi krusial (pencairan pinjaman, pembayaran cicilan, perubahan status/role anggota ADMIN ↔ ANGGOTA, KELUAR) wajib memakai modal konfirmasi dengan border bersih, ringkasan nama & nominal yang jelas, dan tombol batal yang netral.

Ikon: Gunakan satu set ikon outline saja (Heroicons atau Lucide Icons) ukuran w-4 h-4 atau w-5 h-5.

5. Larangan Keras (Anti-AI-Slop Rules)
AI Agent DILARANG:

Menggunakan gradasi ungu, biru, atau neon (from-indigo-500, to-purple-600, dll.) pada tombol, heading, atau background.

Menggunakan glassmorphism berlebihan (backdrop-blur-lg) atau bayangan tebal (shadow-lg, shadow-xl, glowing shadow).

Membuat layout 3 kotak fitur simetris rata tengah dengan ikon bulat di tengah. Gunakan alignment kiri (left-aligned), divider tipis, atau variasi grid.

Menaruh emoji (🚀, ✨, 💰, 📊, dll.) di dalam UI, judul, tombol, maupun label.

Menambahkan animasi berlebihan (animate-bounce, animate-pulse dekoratif, atau hover:scale-105 pada card).

Mengubah logika backend, nama route, atribut name pada form input, atau directive Blade/Livewire saat memperbaiki tampilan.

Menulis microcopy klise. Gunakan bahasa Indonesia yang lugas dan langsung ke fungsi koperasi.

6. Prompt Instruksi untuk AI Coding Agent
Salin dan kirimkan instruksi ini saat meminta AI merombak halaman:

Baca file DESIGN.md di root proyek ini dan jadikan sebagai aturan mutlak.

Tugasmu adalah merombak tampilan UI agar bersih, modern, amanah, dan tidak terlihat seperti buatan AI (anti-AI-slop).

Langkah yang harus kamu lakukan:

Periksa resources/css/app.css dan layout utama (resources/views/layouts/...). Terapkan konfigurasi @theme Tailwind CSS v4 serta link Google Fonts (Outfit dan Plus Jakarta Sans) persis seperti di DESIGN.md.

Perombakan tampilan fokus pada: [sebutkan file/halaman, misalnya: seluruh Blade view dashboard, tabel anggota, simpanan, pinjaman, dan landing page].

Bersihkan semua gaya generik AI:

Hapus gradasi ungu/biru/neon, shadow-lg/shadow-xl, backdrop-blur, dan hover:scale-*.

Ganti dengan palet token dari @theme (brand-primary, brand-secondary, surface-bg, surface-card, surface-border).

Pastikan semua nominal uang menggunakan tabular-nums dan rata kanan (text-right) di tabel.

Hapus semua emoji di UI dan ganti dengan ikon outline yang konsisten (w-4 h-4 atau w-5 h-5).

Ubah teks/heading yang terlalu kaku atau klise menjadi bahasa Indonesia yang lugas.

PENTING: Jangan mengubah logika backend, query, nama route, @csrf, directive Blade/Livewire, maupun atribut name dan id yang dibutuhkan form/JavaScript.

Setelah selesai, berikan ringkasan singkat file apa saja yang diubah dan apa saja perbaikan visual yang kamu terapkan.


<ElicitationsGroup message="Langkah selanjutnya yang bisa kamu lakukan:">
  <Elicitation label="Prompt khusus Landing Page" query="Buatkan prompt versi khusus untuk merombak Landing Page koperasi sesuai DESIGN.md."/>
  <Elicitation label="Checklist audit hasil UI" query="Buatkan checklist singkat untuk mengecek hasil rombakan UI dari AI agent di browser desktop dan mobile."/>
</ElicitationsGroup>