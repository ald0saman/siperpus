## 0. Ringkasan Strategi

SIPERPUS dirancang untuk petugas/admin ruang baca program studi dan mahasiswa yang saat ini terjebak antara pencatatan manual/spreadsheet yang rawan selisih stok dan software perpustakaan besar (SLiMS/INLISLite/Koha) yang terlalu rumit. Janji produk ini adalah sirkulasi multi-buku dengan denda otomatis yang tuntas dalam hitungan detik serta ekspor Laporan Harian, Bulanan, dan Tahunan berformat PDF sekali klik. Taruhan desain terbesar yang diambil adalah **Editorial Archival Utility**: meninggalkan tampilan dashboard SaaS generik (putih-ungu membulat) demi permukaan kertas hangat, garis batas tajam (*hairline*), tipografi serif-sans akademik, dan kepadatan data tinggi agar meja layanan terasa tenang, cepat dipindai, dan berwibawa saat demo maupun dipakai harian.

---

## 1. Design Principles

1. **Zero-Bloat Operational Speed (Kecepatan Operasional Tanpa Menu Sampah)**
   - *Penjelasan:* Setiap layar petugas harus memangkas jumlah klik menuju aksi utama (pinjam, kembali, cetak PDF) tanpa memaksa staf melewati menu birokratis ala MARC21.
   - *Lakukan:* Sediakan form peminjaman multi-buku dan tombol pengembalian langsung dari daftar aktif di satu layar `Sirkulasi`.
   - *Jangan:* Memecah peminjaman, perpanjangan, dan pengembalian ke 4 halaman wizard terpisah yang memperlambat antrean mahasiswa.
   - *Cara uji:* Hitung jumlah klik dari dashboard ke pencatatan peminjaman atau unduh PDF; melanggar jika melebihi 3 klik.

2. **Tabular Clarity Over Decorative Fluff (Kejelasan Data Mengalahkan Hiasan)**
   - *Penjelasan:* Kode buku, stok, jatuh tempo, dan nominal denda adalah informasi krusial yang harus sejajar vertikal dan mudah dipindai dalam sekali lirik.
   - *Lakukan:* Gunakan angka *tabular* (`tabular-nums`), font monospace untuk kode/NIM, border *hairline* `1px`, dan **Bootstrap Icons** fungsional tanpa emoji.
   - *Jangan:* Menggunakan emoji, gradasi warna dekoratif, ilustrasi besar di atas tabel, atau kartu penuh bayangan kabur yang mengurangi area baca tabel.
   - *Cara uji:* Cek apakah mata pengguna langsung menangkap status `Terlambat` dan jumlah `stok_tersedia` dalam < 2 detik tanpa scroll berlebih; melanggar jika ada emoji atau kolom angka tidak sejajar.

3. **Unmistakable State & Safe Recovery (Status Tegas dan Pemulihan Aman)**
   - *Penjelasan:* Petugas tidak boleh ragu apakah stok berkurang, buku terlambat, atau aksi hapus berdampak pada riwayat transaksi.
   - *Lakukan:* Gunakan warna semantik + teks + ikon pada setiap badge status, tampilkan kalkulasi denda sebelum konfirmasi pengembalian, dan blokir hapus buku yang sedang dipinjam dengan alasan eksplisit.
   - *Jangan:* Mengandalkan warna saja untuk membedakan status atau menghapus data langsung tanpa dialog konfirmasi.
   - *Cara uji:* Ubah tampilan layar menjadi *grayscale*; melanggar jika status `Dipinjam`, `Terlambat`, dan `Rusak/Hilang` tidak lagi dapat dibedakan.

---

## 2. Visual Direction

- **Mood:** Tenang (*calm*), terarsip (*archival*), presisi (*precise*), akademik (*scholarly*). Alasan: Petugas ruang baca bekerja dengan tabel data dan antrean berulang setiap hari sehingga membutuhkan kontras yang nyaman di mata, bukan visual mencolok yang melelahkan.
- **Referensi:**
  1. *Linear / Stripe Dashboard* — Diambil: kepadatan tabel tinggi, border *hairline* `1px`, hierarki teks netral yang tegas, dan fokus keyboard.
  2. *Katalog Perpustakaan Akademik Modern (MIT Libraries / Bodleian Digital) & Identitas UNG (`siakad.ung.ac.id`)* — Diambil: palet kertas hangat (*ivory*), aksen merah marun identitas Universitas Negeri Gorontalo, dan pasangan tipografi serif editorial + sans fungsional.
  3. *Notion / GitHub Issues* — Diambil: *filter bar* ringkas satu baris, *status badge* berikon kecil, dan *empty state* yang langsung memberi aksi.
- **Yang Dihindari (minimal 5):**
  1. **Gradient ungu-biru & neon SaaS** — Tidak relevan dengan karakter akademik dan menurunkan keterbacaan di proyektor ruang kelas saat demo UAS.
  2. **Emoji di UI maupun PDF** — Dilarang tegas oleh kebutuhan proyek; terkesan tidak profesional untuk laporan resmi kaprodi dan tidak konsisten lintas OS.
  3. **Kartu putih bersudut besar (`16px`–`24px`) dengan drop shadow tebal** — Memboroskan ruang layar (*whitespace* palsu) dan terlihat seperti template admin generik.
  4. **Tabel penuh garis vertikal tebal (*Excel grid*)** — Menciptakan kebisingan visual (*visual noise*); cukup garis horizontal *hairline*.
  5. **Animasi berat (parallax, bounce, slide-in lambat)** — Memperlambat ritme kerja petugas yang memproses puluhan transaksi per hari.
- **Gaya Ikon, Ilustrasi, Foto, & Motion:**
  - **Ikon:** 100% **Bootstrap Icons** (`16px` di tombol/tabel, `20px` di sidebar/KPI, `32px` di empty state), gaya *outline* konsisten.
  - **Ilustrasi & Foto:** Tidak menggunakan ilustrasi kartun atau foto stok; fokus pada tipografi, data, dan struktur ruang.
  - **Motion:** Cepat dan fungsional — `120ms` (`cubic-bezier(0.2, 0, 0, 1)`) untuk hover/focus/badge; `180ms` (`cubic-bezier(0.2, 0, 0, 1)`) untuk modal/toast; `0ms` bila `prefers-reduced-motion: reduce`.

---

## 3. Design Tokens

**Keputusan Besar Warna & Tipografi:**
- *(a) Keputusan:* Palet **UNG Maroon** (`#7B112C`) dengan aksen **Academic Gold** (`#B45309`) di atas kanvas **Warm Paper** (`#F7F5F0`) serta tipografi **Source Serif 4** (heading) + **IBM Plex Sans** (UI/tabel) + **IBM Plex Mono** (kode/NIM).
- *(b) Alasan:* Selaras dengan identitas visual Universitas Negeri Gorontalo (`siakad.ung.ac.id`) sehingga terasa autentik sebagai sistem ruang baca prodi UNG, tetap tenang di mata di atas kanvas kertas hangat, dan berwibawa pada kop laporan PDF resmi.
- *(c) Alternatif Ditolak:* Tema biru default Bootstrap (`#0D6EFD`) atau hijau perpustakaan generik (`#1B4332`) + font `Inter`/`Roboto` — ditolak karena tidak mencerminkan identitas kampus UNG dan terasa seperti template umum. *Dark mode* sengaja tidak dijadikan prioritas MVP karena ruang baca kampus digunakan siang hari di ruang terang dan laporan PDF dicetak di kertas putih.

### Tabel Token Warna

| Token | Hex | Peran | Alasan |
| :--- | :--- | :--- | :--- |
| `--color-primary` | `#7B112C` | Aksi utama, active nav, kop PDF | Merah marun identitas UNG; kontras tinggi (9.9:1 di putih) dan berbeda hue dari merah error terang |
| `--color-primary-hover` | `#5C0C20` | State hover tombol utama | Umpan balik klik tegas dan dalam (kontras 13.4:1 di putih) |
| `--color-primary-subtle` | `#F8EAEE` | Latar active menu & highlight ringan | Menandai menu aktif secara lembut (kontras 8.3:1 dengan `#7B112C`) |
| `--color-secondary` | `#B45309` | Aksen sekunder (emas akademik), highlight denda | Pasangan klasik marun UNG untuk aksen tanpa mencolok |
| `--color-neutral-50` | `#F7F5F0` | Canvas background aplikasi (`--surface-canvas`) | Kertas hangat mengurangi silau layar putih murni |
| `--color-neutral-100` | `#EFECE4` | Latar header tabel, input disabled | Membedakan zona baca tanpa garis berat |
| `--color-neutral-200` | `#DFDDD5` | Border *hairline* komponen & tabel | Batas presisi yang halus di atas canvas hangat |
| `--color-neutral-400` | `#8C8A82` | Placeholder, ikon sekunder | Tetap terbaca tanpa bersaing dengan data utama |
| `--color-neutral-600` | `#52514B` | Teks sekunder, label kolom, caption | Kontras ≥ 7:1 di putih |
| `--color-neutral-900` | `#181A1F` | Teks utama (`--text-primary`) | Hitam tinta arsip, lebih lembut dari `#000000` |
| `--surface-card` | `#FFFFFF` | Permukaan panel konten, modal, form | Memisahkan area kerja dari canvas `#F7F5F0` |
| `--color-success` | `#166534` | Teks/ikon status `Tersedia`, `Kembali`, `Aktif` | Semantik aman, kontras 7.1:1 di `#DCFCE7` |
| `--color-success-bg` | `#DCFCE7` | Latar badge & toast sukses | Lembut dan mudah dipindai |
| `--color-warning` | `#92400E` | Teks/ikon status `Jatuh Tempo Dekat`, `Rusak` | Membedakan peringatan dari error fatal |
| `--color-warning-bg` | `#FEF3C7` | Latar badge peringatan | Kontras tinggi dengan `#92400E` (6.8:1) |
| `--color-error` | `#B91C1C` | Teks/ikon `Terlambat`, `Hilang`, aksi `Hapus` | Merah terang (*crimson*) dibedakan jelas dari marun primer `#7B112C`, selalu disertai ikon; kontras 5.3:1 di `#FEE2E2` |
| `--color-error-bg` | `#FEE2E2` | Latar badge error & validasi gagal | Menarik perhatian instan untuk denda/keterlambatan |
| `--color-info` | `#1E40AF` | Teks/ikon status `Dipinjam` | Membedakan status aktif berjalan dari tersedia/error |
| `--color-info-bg` | `#DBEAFE` | Latar badge `Dipinjam` | Kontras 7.4:1 dengan `#1E40AF` |

### Tabel Token Tipografi

| Level | Font Family | Size | Line-Height | Weight | Letter-Spacing | Pemakaian |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `display` | Source Serif 4 | `28px` | `1.2` | `600` | `-0.02em` | Judul hero OPAC & kop laporan |
| `h1` | Source Serif 4 | `24px` | `1.25` | `600` | `-0.015em` | Judul halaman utama (`Dashboard`, `Sirkulasi`) |
| `h2` | Source Serif 4 | `18px` | `1.3` | `600` | `-0.01em` | Judul section / modal |
| `h3` | IBM Plex Sans | `15px` | `1.4` | `600` | `0` | Subjudul panel & judul kartu |
| `body` | IBM Plex Sans | `14px` | `1.5` | `400` | `0` | Teks utama, sel tabel, input form |
| `body-sm` | IBM Plex Sans | `13px` | `1.45` | `400` | `0` | Metadata, subteks tabel, bantuan form |
| `caption` | IBM Plex Sans | `12px` | `1.35` | `500` | `0.02em` | Header tabel (`uppercase`), badge, timestamp |
| `mono` | IBM Plex Mono | `13px` | `1.4` | `500` | `0` | `kode_buku`, `kode_transaksi`, `NIM`, nominal |

*Fallback:* `--font-serif: 'Source Serif 4', Georgia, serif;` | `--font-sans: 'IBM Plex Sans', system-ui, -apple-system, sans-serif;` | `--font-mono: 'IBM Plex Mono', ui-monospace, monospace;`

### Spacing, Radius, Shadow, Breakpoint, Z-Index, & Motion (CSS Variables)

```css
:root {
  /* Colors */
  --color-primary: #7B112C;
  --color-primary-hover: #5C0C20;
  --color-primary-subtle: #F8EAEE;
  --color-secondary: #B45309;
  --color-neutral-50: #F7F5F0;
  --color-neutral-100: #EFECE4;
  --color-neutral-200: #DFDDD5;
  --color-neutral-400: #8C8A82;
  --color-neutral-600: #52514B;
  --color-neutral-900: #181A1F;
  --surface-canvas: #F7F5F0;
  --surface-card: #FFFFFF;
  --color-success: #166534;
  --color-success-bg: #DCFCE7;
  --color-warning: #92400E;
  --color-warning-bg: #FEF3C7;
  --color-error: #B91C1C;
  --color-error-bg: #FEE2E2;
  --color-info: #1E40AF;
  --color-info-bg: #DBEAFE;

  /* Spacing (basis 4px) */
  --space-1: 4px;   /* jarak ikon ke teks */
  --space-2: 8px;   /* jarak antar tombol/badge */
  --space-3: 12px;  /* padding sel tabel vertikal & input */
  --space-4: 16px;  /* padding standar card & grid gap */
  --space-5: 20px;  /* padding panel utama */
  --space-6: 24px;  /* jarak antar section */
  --space-8: 32px;  /* margin vertikal utama desktop */

  /* Radius (tajam-editorial) */
  --radius-sm: 4px;   /* input, badge, tombol kecil */
  --radius-md: 6px;   /* tombol utama, ContentSurface, KpiCard */
  --radius-lg: 8px;   /* ActionModal, ToastAlert */

  /* Elevation (minimalis) */
  --shadow-none: none;                                   /* KpiCard & ContentSurface (pakai border 1px) */
  --shadow-sm: 0 1px 2px rgba(24, 26, 31, 0.06);         /* sticky topbar / dropdown */
  --shadow-md: 0 6px 16px rgba(24, 26, 31, 0.10);        /* ToastAlert */
  --shadow-lg: 0 16px 32px rgba(24, 26, 31, 0.16);       /* ActionModal */

  /* Breakpoints (selaras Bootstrap 5.3) */
  --bp-sm: 576px;
  --bp-md: 768px;
  --bp-lg: 992px;
  --bp-xl: 1200px;

  /* Z-index */
  --z-sticky: 100;
  --z-sidebar: 200;
  --z-modal: 1050;
  --z-toast: 1080;

  /* Motion */
  --duration-fast: 120ms;
  --duration-base: 180ms;
  --ease-standard: cubic-bezier(0.2, 0, 0, 1);
}
```

---

## 4. Screen Inventory

| Nama Screen | Tujuan | Pengguna | Entry Point | Prioritas |
| :--- | :--- | :--- | :--- | :--- |
| **OPAC Katalog Publik** (`index.php`) | Cari buku & cek ketersediaan stok/rak tanpa login | Pengunjung/Mahasiswa | URL root `/` | MVP |
| **Login Petugas** (`login.php`) | Autentikasi Admin/Petugas | Admin, Petugas | Tombol Login di OPAC | MVP |
| **Dashboard Operasional** (`dashboard.php`) | Pantau KPI, grafik 12 bulan, & jatuh tempo | Admin, Petugas | Redirect pasca-login / Sidebar | MVP |
| **Manajemen Buku & Kategori** (`buku.php`, `kategori.php`) | CRUD koleksi buku, stok, kategori, & rak | Admin, Petugas | Sidebar `Koleksi` | MVP |
| **Manajemen Anggota** (`anggota.php`) | CRUD anggota, riwayat pinjam, cetak Kartu PDF | Admin, Petugas | Sidebar `Anggota` | MVP |
| **Sirkulasi Multi-Buku** (`sirkulasi.php`) | Pinjam 1–3 buku, perpanjang, kembali + denda, Struk PDF | Admin, Petugas | Sidebar `Sirkulasi` / Quick CTA | MVP |
| **Laporan Periodik & PDF** (`laporan.php`) | Preview & export PDF Harian, Bulanan, Tahunan | Admin, Petugas | Sidebar `Laporan` | MVP |
| **Pengaturan & Kelola Petugas** (`pengaturan.php`, `petugas.php`) | Atur kop PDF, tarif denda/batas pinjam, & akun petugas | Admin only | Sidebar `Administrasi` | MVP |
| **Audit Log** (`audit_log.php`) | Pantau riwayat aksi kritikal seluruh petugas | Admin only | Sidebar `Audit Log` | MVP |
| **Output Dokumen PDF** (`laporan_pdf.php`, `cetak_kartu.php`, `cetak_struk.php`) | Render dokumen siap cetak/unduh via Dompdf | Admin, Petugas | Tombol Cetak/Download di screen terkait | MVP |
| **Profil & Ganti Password Mandiri** | Ubah password sendiri oleh petugas | Admin, Petugas | Menu akun di topbar | Berikutnya |

---

## 5. User Flow

### Flow 1: Peminjaman Multi-Buku & Cetak Struk PDF
```mermaid
flowchart TD
    A["Pemicu: Mahasiswa membawa 1-3 buku ke meja petugas"] --> B["Petugas buka Sirkulasi -> klik Transaksi Baru"]
    B --> C["Pilih Anggota Aktif & tambah 1-3 Buku Tersedia"]
    C --> D{"Validasi Server: Anggota aktif, total pinjam <= max, stok > 0, tidak duplikat?"}
    D -- "Tidak" --> E["Jalur Gagal: ToastAlert error spesifik, form mempertahankan input"]
    D -- "Ya" --> F["Transaksi Atomik DB: Insert peminjaman + detail_peminjaman, stok_tersedia - 1, tulis audit_logs"]
    F --> G["Kondisi Sukses: Redirect 303 + ToastAlert sukses + tombol Cetak Struk PDF"]
```

### Flow 2: Pengembalian Parsial/Penuh + Denda Otomatis (Terlambat / Rusak / Hilang)
```mermaid
flowchart TD
    A["Pemicu: Mahasiswa mengembalikan 1 atau lebih buku"] --> B["Petugas cari transaksi di Sirkulasi -> klik Kembalikan pada item buku"]
    B --> C["Sistem buka ActionModal: tampilkan hari terlambat, denda otomatis, & pilihan kondisi (Baik/Rusak/Hilang)"]
    C --> D{"Kondisi buku?"}
    D -- "Baik" --> E["Denda kondisi = Rp 0; stok_tersedia + 1"]
    D -- "Rusak" --> F["Isi/konfirmasi denda rusak; stok_tersedia + 1"]
    D -- "Hilang" --> G["Isi/konfirmasi denda hilang; stok_total - 1 (stok_tersedia tetap)"]
    E & F & G --> H["Petugas klik Konfirmasi Pengembalian (POST + CSRF)"]
    H --> I{"Semua item dalam kode transaksi sudah kembali?"}
    I -- "Ya" --> J["Header peminjaman -> status selesai + catat audit_logs"]
    I -- "Tidak" --> K["Header tetap berjalan + catat audit_logs"]
    J & K --> L["Kondisi Sukses: ToastAlert total denda & stok terbarui"]
```

### Flow 3: Pratinjau & Export Laporan Harian / Bulanan / Tahunan ke PDF
1. **Pemicu:** Petugas/Admin perlu menyerahkan laporan periodik ke kaprodi atau demo UAS.
2. **Langkah:** Petugas buka `Laporan` → pilih tab `Harian`, `Bulanan`, atau `Tahunan` → pilih periode (tanggal / bulan+tahun / tahun) → klik `Tampilkan`.
3. **Respons Sistem:** Query agregasi menampilkan kartu ringkasan KPI, tabel transaksi/rekap bulanan, dan daftar 5 buku terpopuler (untuk bulanan/tahunan).
4. **Titik Keputusan:** Jika data kosong, sistem menampilkan `EmptyState` (tombol PDF tetap boleh dicetak sebagai laporan nihil bertanda tangan); jika data tersedia, petugas klik `Download PDF`.
5. **Jalur Gagal:** Jika parameter tanggal tidak valid → HTTP 422 + `ToastAlert` error; jika Dompdf gagal → log error + pesan ramah dengan tombol coba lagi.
6. **Kondisi Sukses:** Browser mengunduh file `.pdf` (`laporan_harian_YYYY-MM-DD.pdf`, `laporan_bulanan_YYYY-MM.pdf`, atau `laporan_tahunan_YYYY.pdf`) dengan kop dinamis dan blok tanda tangan.

---

## 6. Layout per Screen

1. **OPAC Katalog Publik (`index.php`)**
   - *Urutan section:* TopNav (`AppShell` publik) → Header pencarian ringkas (`SearchInput` + `SelectField` kategori) → `DataTable` / daftar buku dengan lokasi rak & `StatusBadge`.
   - *Hierarki visual:* 1) Kotak pencarian judul, 2) Status ketersediaan buku (`Tersedia`/`Habis`), 3) Lokasi rak.
   - *Primary action:* `Button` (`primary`) `Cari Buku`. *Aksi sekunder:* Reset filter, link `Login Petugas`.
   - *Komponen:* `AppShell`, `TextInput`, `SelectField`, `Button`, `ContentSurface`, `DataTable`, `StatusBadge`, `EmptyState`.
   - *Sengaja disembunyikan:* Informasi stok internal detail (cukup jumlah tersedia), data peminjam, dan menu admin.

2. **Login Petugas (`login.php`)**
   - *Urutan section:* Panel terpusat (`ContentSurface`, max-width `400px`) → identitas SIPERPUS → form username & password → tombol masuk → link kembali ke OPAC.
   - *Hierarki visual:* 1) Judul login, 2) Input kredensial, 3) Tombol masuk.
   - *Primary action:* `Button` (`primary`) `Masuk`. *Aksi sekunder:* Kembali ke OPAC.
   - *Komponen:* `ContentSurface`, `TextInput`, `Button`, `ToastAlert`.
   - *Sengaja disembunyikan:* Sidebar, fitur registrasi mandiri (akun dibuat oleh Admin).

3. **Dashboard Operasional (`dashboard.php`)**
   - *Urutan section:* `AppShell` (sidebar + topbar) → Baris 5 `KpiCard` → Grid 2 kolom: Grafik tren 12 bulan (`ContentSurface` + Chart.js) & Ringkasan cepat → Tabel `Peminjaman Jatuh Tempo / Terlambat` (`DataTable`).
   - *Hierarki visual:* 1) KPI `Terlambat` & `Sedang Dipinjam`, 2) Daftar jatuh tempo, 3) Grafik tren 12 bulan.
   - *Primary action:* `Button` (`primary`) `Transaksi Pinjam Baru` (di topbar). *Aksi sekunder:* Link `Lihat Semua Laporan`, tombol cepat `Kembalikan` di tabel jatuh tempo.
   - *Komponen:* `AppShell`, `KpiCard`, `ContentSurface`, `DataTable`, `StatusBadge`, `Button`, `EmptyState`.
   - *Sengaja disembunyikan:* Log aktivitas mentah (pindah ke `Audit Log`).

4. **Manajemen Buku & Kategori (`buku.php`, `kategori.php`)**
   - *Urutan section:* `AppShell` → Page header + CTA → Filter bar (`TextInput` cari + `SelectField` kategori) → `DataTable` buku (kode mono, judul/penulis, kategori/rak, stok tersedia/total, aksi) + pagination.
   - *Hierarki visual:* 1) Daftar buku & rasio stok, 2) Filter/cari, 3) Tombol tambah buku.
   - *Primary action:* `Button` (`primary`) `Tambah Buku` (buka `ActionModal` atau form). *Aksi sekunder:* Tab `Kelola Kategori`, tombol `Edit` & `Hapus` per baris.
   - *Komponen:* `AppShell`, `TextInput`, `SelectField`, `Button`, `ContentSurface`, `DataTable`, `StatusBadge`, `ActionModal`, `ToastAlert`, `EmptyState`.
   - *Sengaja disembunyikan:* Metadata MARC21/cover gambar besar yang membuat baris tabel terlalu tinggi.

5. **Manajemen Anggota (`anggota.php`)**
   - *Urutan section:* `AppShell` → Page header + CTA → Filter bar (cari NIM/nama + filter status) → `DataTable` anggota + pagination.
   - *Hierarki visual:* 1) NIM & Nama anggota, 2) `StatusBadge` (`Aktif`/`Nonaktif`), 3) Aksi cepat (Riwayat, Cetak Kartu PDF, Edit).
   - *Primary action:* `Button` (`primary`) `Tambah Anggota`. *Aksi sekunder:* `Cetak Kartu PDF`, `Riwayat Pinjam` (`ActionModal`), `Edit`, `Nonaktifkan`.
   - *Komponen:* `AppShell`, `TextInput`, `SelectField`, `Button`, `ContentSurface`, `DataTable`, `StatusBadge`, `ActionModal`, `ToastAlert`, `EmptyState`.
   - *Sengaja disembunyikan:* Alamat rumah lengkap & unggah foto KTP.

6. **Sirkulasi Multi-Buku (`sirkulasi.php`)**
   - *Urutan section:* `AppShell` → Page header + tombol `Pinjam Multi-Buku` → Filter status tab (`Semua`, `Dipinjam`, `Terlambat`, `Kembali`) + cari kode transaksi/anggota → `DataTable` transaksi (kode mono, anggota, daftar buku per item, jatuh tempo, status, denda, aksi per item).
   - *Hierarki visual:* 1) Status `Terlambat` & jatuh tempo, 2) Tombol `Kembalikan` per buku, 3) Tombol `Pinjam Multi-Buku`.
   - *Primary action:* `Button` (`primary`) `Pinjam Multi-Buku` (membuka `ActionModal` dengan pemilih anggota + 1–3 baris `SelectField` buku). *Aksi sekunder:* `Kembalikan` (membuka `ActionModal` hitung denda + kondisi), `Perpanjang`, `Cetak Struk PDF`.
   - *Komponen:* `AppShell`, `TextInput`, `SelectField`, `Button`, `ContentSurface`, `DataTable`, `StatusBadge`, `ActionModal`, `ToastAlert`, `EmptyState`.
   - *Sengaja disembunyikan:* Input nominal denda manual saat kondisi `Baik` (otomatis dari sistem agar konsisten).

7. **Laporan Periodik & PDF (`laporan.php`)**
   - *Urutan section:* `AppShell` → Tab periode (`Harian`, `Bulanan`, `Tahunan`) → Filter tanggal/bulan/tahun dalam `ContentSurface` → Baris 4 `KpiCard` periode → `DataTable` rekap/transaksi (+ tabel 5 buku terpopuler untuk Bulanan & Tahunan).
   - *Hierarki visual:* 1) Angka ringkasan KPI periode & total denda, 2) Tombol `Download PDF`, 3) Tabel rincian.
   - *Primary action:* `Button` (`primary`) `Download PDF`. *Aksi sekunder:* `Tampilkan` (terapkan filter periode).
   - *Komponen:* `AppShell`, `TextInput`, `SelectField`, `Button`, `KpiCard`, `ContentSurface`, `DataTable`, `StatusBadge`, `ToastAlert`, `EmptyState`.
   - *Sengaja disembunyikan:* Opsi kustomisasi font/layout PDF oleh user (format dikunci profesional dari `Pengaturan`).

8. **Pengaturan & Kelola Petugas (`pengaturan.php`, `petugas.php`) — Admin Only**
   - *Urutan section:* `AppShell` → Form `Pengaturan` terbagi 2 `ContentSurface` (Identitas & Kop PDF; Aturan Sirkulasi & Denda) → Pada `petugas.php`: `DataTable` akun admin/petugas + modal tambah/reset password.
   - *Hierarki visual:* 1) Parameter denda & batas pinjam, 2) Kop PDF, 3) Tombol simpan.
   - *Primary action:* `Button` (`primary`) `Simpan Pengaturan` / `Tambah Petugas`. *Aksi sekunder:* `Reset Password`, `Nonaktifkan Akun`.
   - *Komponen:* `AppShell`, `TextInput`, `SelectField`, `Button`, `ContentSurface`, `DataTable`, `StatusBadge`, `ActionModal`, `ToastAlert`.
   - *Sengaja disembunyikan:* Kredensial database `.env` (tidak boleh diubah dari UI web demi keamanan).

9. **Audit Log (`audit_log.php`) — Admin Only**
   - *Urutan section:* `AppShell` → Filter bar (petugas, jenis aksi, rentang tanggal) → `DataTable` log bersifat *read-only* (waktu mono, petugas, badge aksi, entitas, ringkasan detail, IP) + pagination.
   - *Hierarki visual:* 1) Waktu & jenis aksi, 2) Petugas pelaku & detail perubahan.
   - *Primary action:* `Button` (`primary`) `Terapkan Filter`. *Aksi sekunder:* `Reset Filter`.
   - *Komponen:* `AppShell`, `TextInput`, `SelectField`, `Button`, `ContentSurface`, `DataTable`, `StatusBadge`, `EmptyState`.
   - *Sengaja disembunyikan:* Tombol hapus/edit log (log wajib *immutable*/*append-only*).

---

## 7. Component Library

| Komponen | Kegunaan & Anatomi | Variant | State | Aturan Pemakaian |
| :--- | :--- | :--- | :--- | :--- |
| **`AppShell`** | Kerangka halaman: Sidebar kiri (`240px` desktop, offcanvas mobile) + Topbar (`56px`) + Main canvas; atau TopNav minimalis untuk OPAC | `admin`, `public` | Link `default`, `hover`, `active` (`--color-primary-subtle`) | Wajib membungkus seluruh halaman agar navigasi konsisten; item menu Admin disembunyikan dari Petugas |
| **`Button`** | Pemicu aksi: ikon Bootstrap opsional (`16px`) + label teks ringkas | Tipe: `primary`, `secondary`, `danger`, `ghost`; Ukuran: `sm` (`32px`), `md` (`40px`) | `default`, `hover`, `focus`, `active`, `disabled`, `loading` | Maksimal **1 `primary`** per halaman/modal; gunakan `danger` hanya untuk hapus atau konfirmasi destruktif |
| **`TextInput`** | Input teks, angka, tanggal, pencarian: `<label>` + `<input>` + helper/error text | `text`, `number`, `date`, `search`, `password` | `default`, `focus`, `error` (`--color-error`), `disabled` | Selalu tampilkan `<label>` eksplisit di atas input (jangan hanya placeholder) |
| **`SelectField`** | Pemilihan opsi terbatas (kategori, anggota, buku, kondisi kembali) | `single`, `dynamic-row` (1–3 baris buku) | `default`, `focus`, `error`, `disabled` | Pakai `dynamic-row` hanya di modal peminjaman multi-buku |
| **`KpiCard`** | Ringkasan angka metrik: ikon Bootstrap + label `caption` + angka besar `tabular-nums` | `default`, `alert` (border kiri `3px --color-error` bila terlambat > 0) | `default` (statis / clickable) | Maksimal 5 kartu dalam 1 baris; jangan isi dengan paragraf panjang |
| **`ContentSurface`** | Wadah datar berlatar `#FFFFFF` + border `1px --color-neutral-200` + radius `6px` | `padded` (`20px`), `flush` (untuk `DataTable`) | `default` | Pengganti kartu bershadow tebal; gunakan untuk form, chart, dan pembungkus tabel |
| **`DataTable`** | Menampilkan data terstruktur: thead berlatar `--color-neutral-100`, baris border bawah `1px`, kolom aksi kanan | `compact` (Audit Log), `standard` (CRUD/Sirkulasi) | `default`, `row-hover`, `empty`, `loading` | Angka, tanggal, & kode wajib `tabular-nums`; bungkus `table-responsive` untuk mobile |
| **`StatusBadge`** | Indikator status ringkas: ikon Bootstrap (`12px`) + teks `12px` | `available`, `borrowed`, `overdue`, `returned`, `damaged`, `lost`, `active`, `inactive` | `default` (non-interaktif) | Wajib selalu kombinasikan warna + ikon + teks (aksesibel tanpa warna) |
| **`ActionModal`** | Dialog fokus: header judul + tombol tutup, body form/konfirmasi, footer aksi | `confirm` (`420px`), `form` (`560px`), `detail` (`680px`) | `closed`, `open`, `submitting` | Wajib dipakai untuk konfirmasi hapus, form pengembalian + denda, & form pinjam multi-buku |
| **`ToastAlert`** | Umpan balik singkat pasca-PRG di kanan atas: ikon + pesan + tombol tutup | `success`, `error`, `warning`, `info` | `visible`, `dismissed` | Auto-dismiss 5 detik untuk `success`; tetap tampil sampai ditutup untuk `error` |
| **`EmptyState`** | Penanda data kosong/pencarian nihil: ikon (`32px`) + judul + 1 kalimat + CTA | `no-data`, `no-search-result` | `default` | Selalu tawarkan aksi lanjutan (`Reset Filter` atau `Tambah Data`) |

---

## 8. State per Screen Kunci

*Keputusan Loading:* Karena aplikasi berbasis **Server-Rendered PHP**, navigasi halaman terjadi cepat tanpa SPA spinner besar; gunakan **tombol `loading` (spinner kecil 14px + teks "Memproses...")** saat submit form `POST` atau `Download PDF` agar mencegah *double-submit*, bukan full-page skeleton yang tidak perlu di MPA.

| Screen | Empty | Loading | Error | Success | Offline / Koneksi Lambat |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **OPAC (`index.php`)** | "Tidak ada buku yang cocok dengan kata kunci tersebut." + `Button` `Reset Pencarian` | Browser native load + disable tombol `Cari` saat submit | "Katalog sedang tidak dapat dimuat. Muat ulang halaman beberapa saat lagi." | Daftar buku tampil dengan badge `Tersedia (N)` | Pesan fallback browser + font sistem fallback tetap rapi tanpa CDN |
| **Sirkulasi (`sirkulasi.php`)** | "Belum ada transaksi peminjaman pada filter ini." + `Button` `Pinjam Multi-Buku` | Tombol `Simpan Transaksi` / `Konfirmasi Pengembalian` berubah disabled + spinner | "Peminjaman ditolak: stok buku 'Basis Data' habis." / "Anggota sudah mencapai batas maksimal 3 buku." | `ToastAlert`: "Transaksi TRX-20261205-0001 berhasil dicatat (2 buku)." + link `Cetak Struk PDF` | Cegah klik ganda dengan disable tombol submit hingga respons selesai |
| **Laporan (`laporan.php`)** | "Tidak ada transaksi tercatat pada periode ini. Anda tetap dapat mengunduh PDF laporan nihil." | Tombol `Download PDF` menampilkan "Menyiapkan PDF..." selama request | "Periode tanggal tidak valid. Pilih rentang tanggal yang benar." / "Gagal membuat PDF. Coba lagi." | Ringkasan KPI & tabel tampil; file `.pdf` otomatis terunduh | Timeout PDF ditangani dengan pesan ramah + tombol `Coba Unduh Ulang` |
| **Manajemen Buku (`buku.php`)** | "Belum ada koleksi buku." + `Button` `Tambah Buku Pertama` | Disable tombol `Simpan` saat POST | "Buku tidak dapat dihapus karena 2 eksemplar masih berstatus dipinjam." | `ToastAlert`: "Data buku berhasil disimpan." | Form mempertahankan nilai input bila request ditolak |
| **Audit Log (`audit_log.php`)** | "Belum ada catatan aktivitas untuk filter yang dipilih." + `Button` `Reset Filter` | Disable tombol `Terapkan Filter` | "Rentang tanggal tidak valid: tanggal mulai melebihi tanggal akhir." | Daftar log terurut terbaru ke terlama | Pagination membatasi 25 baris/halaman agar tetap ringan di koneksi lambat |

---

## 9. Responsive Behavior

| Breakpoint | Layout & Navigasi | Tap Target & Komponen | Prioritas Konten |
| :--- | :--- | :--- | :--- |
| **Mobile (`< 768px`)** | Sidebar berubah menjadi **Bootstrap Offcanvas Drawer** (tombol hamburger di topbar); grid KPI 2 kolom (`1` kolom untuk kartu ke-5); form 1 kolom penuh | Tinggi minimum semua tombol, input, dan link navigasi **`44px`**; `DataTable` dibungkus scroll horizontal dengan kolom judul & aksi mudah dijangkau | **Prioritas:** Pencarian OPAC, status buku, tombol `Kembalikan`, `Download PDF`. **Disembunyikan di tabel mobile (`d-none d-md-table-cell`):** ISBN, penerbit, tahun terbit, IP address di Audit Log |
| **Tablet (`768px – 991px`)** | Sidebar tetap Offcanvas agar area tabel lega; grid KPI 3 kolom; form modal 2 kolom untuk field pendek | Tinggi tombol standar `40px` (`44px` untuk aksi sentuh utama); Chart.js menyesuaikan rasio `16:9` | Seluruh kolom penting tampil; kolom sekunder seperti `penerbit` mulai ditampilkan |
| **Desktop (`≥ 992px`)** | Sidebar permanen di kiri (`240px`) + area konten utama maksimal `1200px` terpusat di sisa ruang; grid KPI 5 kolom sejajar | Tinggi tombol `40px` (`32px` untuk tombol aksi baris tabel); filter bar 1 baris horizontal | Semua kolom tabel, grafik tren 12 bulan, dan daftar jatuh tempo tampil berdampingan tanpa scroll horizontal |

---

## 10. Accessibility (Target: WCAG 2.2 AA)

- **Rasio Kontras Aktual (Terverifikasi):**
  - Teks utama `#181A1F` di `#FFFFFF` = **17.4:1** (di `#F7F5F0` = **15.9:1**) — AAA.
  - Teks sekunder `#52514B` di `#FFFFFF` = **7.9:1** (di `#F7F5F0` = **7.2:1**) — AAA.
  - Tombol utama `#FFFFFF` di `#7B112C` = **9.9:1** — AAA.
  - Active menu `#7B112C` di `#F8EAEE` = **8.3:1** — AAA.
  - Badge status: `#166534` di `#DCFCE7` (**7.1:1**), `#92400E` di `#FEF3C7` (**6.8:1**), `#B91C1C` di `#FEE2E2` (**5.3:1**), `#1E40AF` di `#DBEAFE` (**7.4:1**) — semua melebihi syarat AA (4.5:1).
  - Border input default `#8C8A82` (saat interaktif) di `#FFFFFF` = **3.5:1** (melebihi syarat UI non-teks 3:1).
- **Focus Ring & Urutan Fokus:**
  - Focus ring konsisten: `outline: 2px solid #7B112C; outline-offset: 2px;` (menggunakan `:focus-visible`).
  - Urutan fokus logis kiri-ke-kanan, atas-ke-bawah: Skip link (`Langsung ke konten utama`) → Sidebar/Topbar → Filter/Search → Primary CTA → Baris `DataTable` → Pagination.
- **Navigasi Keyboard:**
  - `Tab` / `Shift+Tab` berpindah antar elemen interaktif; `Enter` mengeksekusi tombol/link/submit form; `Esc` menutup `ActionModal` dan Offcanvas mobile serta mengembalikan fokus ke tombol pemicu; tombol panah pada elemen `<select>` dan tab periode laporan.
- **Kebutuhan ARIA:**
  - `<nav aria-label="Navigasi utama">`, link aktif memakai `aria-current="page"`.
  - `ToastAlert` memakai `role="status" aria-live="polite"` (sukses/info) dan `role="alert" aria-live="assertive"` (error).
  - `ActionModal` memakai `role="dialog" aria-modal="true" aria-labelledby="..."`.
  - Ikon Bootstrap dekoratif wajib `aria-hidden="true"`; tombol khusus ikon wajib `aria-label` eksplisit.
  - Input error dihubungkan dengan `aria-invalid="true"` dan `aria-describedby="err-..."`.
- **Target Sentuh, Reduced Motion, Zoom 200%, & Non-Color Error:**
  - Target sentuh minimum `44×44px` di mobile (dan minimal `24×24px` dengan jarak aman di desktop sesuai WCAG 2.2 AA).
  - Aturan `@media (prefers-reduced-motion: reduce)` menonaktifkan seluruh transisi CSS dan animasi Chart.js.
  - Layout memakai unit fleksibel (`rem`, `%`, Bootstrap grid) sehingga tetap terbaca tanpa tumpang tindih pada zoom browser **200%**.
  - Validasi error dan status selalu menggabungkan **ikon + teks eksplisit + warna**, tidak pernah warna saja.

---

## 11. Asumsi, Risiko, dan Pertanyaan Terbuka

- **Asumsi Eksplisit:**
  1. Petugas mengakses panel admin mayoritas dari laptop/PC di meja ruang baca, sedangkan mahasiswa mengakses OPAC mayoritas dari ponsel.
  2. Karena prodi belum memiliki SOP tertulis, tarif default diasumsikan: lama pinjam `7 hari`, maksimal `3 buku` aktif, denda keterlambatan `Rp 1.000/hari`, denda rusak default `Rp 25.000`, denda hilang default `Rp 75.000` (semua dapat diubah di `Pengaturan`).
  3. Koneksi internet tersedia saat demo untuk memuat CDN Bootstrap 5.3, Bootstrap Icons, Chart.js, dan Google Fonts (dengan fallback font sistem bila offline).
- **Risiko Desain Terbesar:**
  1. **Form peminjaman multi-buku terasa padat di mobile/modal:** Jika daftar buku panjang, `<select>` biasa sulit dicari. *Mitigasi:* Sediakan input filter cepat di atas dropdown atau tampilkan format `KODE — Judul (Stok: N)`.
  2. **Perbedaan rendering CSS antara tampilan web dan Dompdf:** Dompdf tidak mendukung penuh CSS Grid/Flexbox modern. *Mitigasi:* Template PDF (`reports/*.php`) menggunakan CSS khusus berbasis `<table>` klasik dengan warna token yang sama (`#7B112C`, `#181A1F`, `#DFDDD5`).
- **Hal yang Perlu Divalidasi Lewat Uji Coba Cepat (Pre-Demo):**
  1. Apakah petugas/teman uji dapat menyelesaikan 1 peminjaman 2 buku dan 1 pengembalian terlambat dalam < 1 menit tanpa instruksi lisan?
  2. Apakah PDF Laporan Tahunan dengan 20+ baris transaksi terpotong rapi antar-halaman (*page-break*) dan blok tanda tangan tidak terpisah sendirian di halaman terakhir?

---

## 12. Serah Terima ke Developer

### Urutan Pengerjaan yang Disarankan
1. **Fondasi & Token UI:** Siapkan `.env`, `sql/perpustakaan.sql` (8 tabel + seeder realistis lintas bulan/tahun), `config/`, `includes/` (auth, csrf, audit, settings), serta `public/assets/css/app.css` berisi seluruh CSS variables di Bagian 3 (meng-override default Bootstrap 5.3).
2. **Komponen Inti Lebih Dulu:** Bangun `AppShell` (`layout_header.php` & `layout_footer.php`), `ToastAlert`, `StatusBadge` helper, dan `EmptyState` helper sebelum membangun halaman fitur.
3. **Halaman Publik & Auth:** `index.php` (OPAC), `login.php`, `logout.php`, dan `dashboard.php` (KPI + Chart.js).
4. **Master Data:** `kategori.php`, `buku.php`, `anggota.php`, `pengaturan.php`, `petugas.php`, `audit_log.php`.
5. **Sirkulasi Multi-Buku:** `sirkulasi.php` (transaksi atomik PDO, perpanjangan, pengembalian + denda keterlambatan/rusak/hilang).
6. **Output PDF (Dompdf):** `laporan.php` + `laporan_pdf.php` (Harian, Bulanan, Tahunan), `cetak_kartu.php`, dan `cetak_struk.php`.

### Checklist Kualitas Sebelum Demo / Rilis
- [ ] Nol emoji di seluruh file PHP, HTML, dan template PDF (100% Bootstrap Icons).
- [ ] Seluruh warna dan radius mengacu pada CSS variables di Bagian 3 (tidak ada warna hex liar).
- [ ] Semua 9 screen MVP memiliki `EmptyState`, pesan error validasi, dan `ToastAlert` pasca-aksi.
- [ ] Uji keyboard (`Tab`, `Enter`, `Esc`) dan zoom 200% pada OPAC, Sirkulasi, dan Laporan.
- [ ] Uji transaksi atomik (pinjam 3 buku → stok turun 3 → kembali 1 rusak + 1 hilang + 1 baik → stok total & tersedia 100% akurat).
- [ ] Uji unduh 5 jenis PDF: Laporan Harian, Bulanan, Tahunan, Kartu Anggota, dan Struk Peminjaman (valid, rapi, kop dinamis mengikuti `Pengaturan`).
- [ ] Uji keamanan: SQLi, XSS, CSRF, RBAC (`petugas` ditolak di `pengaturan.php`, `petugas.php`, `audit_log.php`), dan `.env` terblokir dari akses browser.
