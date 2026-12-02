# PRD: Just Speak LMS

Nov 23, 2026 · @Just Speak

## 1. Ringkasan

Just Speak LMS adalah aplikasi web PHP + MySQL yang di-host di InfinityFree. Aplikasi ini menyelesaikan dua masalah, dan **setiap fitur di dokumen ini harus menyelesaikan salah satunya. Fitur yang tidak tercantum di sini tidak boleh dibuat.**

| # | Masalah | Solusi inti | Ukuran keberhasilan |
| --- | --- | --- | --- |
| P1 | Siswa kekurangan guided learning hour (GLH), jadi sulit meningkatkan skill di luar kelas | Latihan mandiri dengan penilaian otomatis, pembahasan per soal, timer opsional, analitik per skill, dan ulangi soal yang salah | Siswa melihat nilai dan pembahasan kurang dari 1 detik setelah submit. Siswa bisa menyebutkan skill terlemahnya dari halaman analitik |
| P2 | Tutor kerepotan membuat sertifikat dan report sekaligus | Satu tabel isian per kelas, lalu report dan sertifikat terbit otomatis di akun siswa, dengan PDF opsional | Tutor menyelesaikan report + sertifikat untuk 20 siswa dalam waktu kurang dari 30 menit, tanpa mengetik data yang sama dua kali |

Kedua masalah terhubung: data latihan dari P1 tampil sebagai referensi waktu tutor mengisi nilai report di P2.

**Istilah**

- **Test:** satu paket soal yang dikerjakan siswa. Punya mode `normal` atau `toefl`.
- **Section:** bagian dari test. Test normal punya 1 section atau lebih, test TOEFL wajib tepat 3.
- **Passage:** teks bacaan atau audio yang dipakai bersama oleh beberapa soal.
- **Attempt:** satu kali pengerjaan test oleh satu siswa.
- **Skill tag:** label skill pada soal (misalnya *Inference*), dasar analitik.
- **Class:** kelompok siswa dalam satu program dan periode, diajar oleh satu tutor atau lebih.
- **Report:** rapor siswa per kelas, berisi aspek kognitif, afektif, dan kehadiran.

## 2. Instruksi untuk Claude Code

Baca dokumen ini sampai habis sebelum menulis kode. **Urutan otoritas: PRD ini > skill > preferensi kamu sendiri.** Kalau skill menyarankan sesuatu yang bertentangan dengan PRD (misalnya warna, framework, atau fitur tambahan), ikuti PRD.

### 2.1 Skill yang wajib diinstal sebelum mulai

| Skill | Fungsi di proyek ini | Cara instal |
| --- | --- | --- |
| [ui-ux-pro-max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) | Pola layout, UX guideline, dan checklist sebelum serah terima. **Jangan pakai palet atau font hasil skill ini.** Pakai design system di bagian 5 | `/plugin marketplace add nextlevelbuilder/ui-ux-pro-max-skill` lalu `/plugin install ui-ux-pro-max@ui-ux-pro-max-skill`. Butuh `python3` di mesin developer |
| [unslop](https://github.com/heydamir/unslop) | Audit tampilan supaya tidak terlihat "buatan AI" (gradient ungu, glow, emoji sebagai label, spacing tidak konsisten). Jalankan `/unslop <halaman>` di akhir tiap milestone yang punya UI | Dari root proyek: `claude plugin marketplace add heydamir/unslop` lalu `claude plugin install unslop@heydamir --scope project`. Setelah itu jalankan `/reload-plugins` |
| [ponytail](https://github.com/DietrichGebert/ponytail/blob/main/skills/ponytail/SKILL.md) | Disiplin kode: perubahan sekecil mungkin yang menyelesaikan tugas, tanpa abstraksi yang tidak diminta. Level `full` (default) | Repo ini tidak menyediakan perintah instal. Clone repo, lalu salin folder `skills/ponytail/` ke `.claude/skills/ponytail/` di proyek ini |

Setelah instalasi, pastikan ketiganya aktif (cek `/plugin` dan `.claude/skills/`). Laporkan ke pemilik proyek kalau ada yang gagal diinstal. Jangan lanjut diam-diam.

### 2.2 Aturan kerja

1. Kerjakan per milestone sesuai bagian 11. Jangan mulai milestone berikutnya sebelum acceptance criteria milestone saat ini terpenuhi.
2. **Jangan tambah fitur, halaman, kolom database, atau dependency yang tidak ada di PRD.**
3. **Jangan bertanya ke pemilik proyek.** Semua keputusan produk sudah diambil di dokumen ini. Kalau ada detail teknis yang tidak tercakup, ambil opsi paling sederhana yang konsisten dengan PRD dan prinsip ponytail. Catat keputusannya dalam satu baris di `DECISIONS.md` (tanggal, keputusan, alasan). Satu-satunya pengecualian: tindakan yang menghapus data atau tidak bisa dibatalkan.
4. Sesuai ponytail, beberapa hal tidak boleh dipangkas: validasi input, keamanan (bagian 3.4), aksesibilitas (bagian 5), dan penanganan error yang mencegah data hilang.
5. Semua teks antarmuka mengikuti bagian 5.6 (bahasa dan nada).

### 2.3 Definisi selesai (berlaku untuk setiap fitur)

- Acceptance criteria di bagian 11 terpenuhi dan sudah dicek manual di browser.
- Tampilan benar di lebar 360 px, 768 px, dan 1280 px.
- Bisa dioperasikan penuh dengan keyboard, dan fokus terlihat jelas.
- Tidak ada error atau warning di console browser maupun di log PHP.
- Setiap endpoint memeriksa peran dan kepemilikan data di server.
- `/unslop` sudah dijalankan untuk halaman baru, dan temuannya sudah diperbaiki.

## 3. Batasan teknis & stack

### 3.1 Batasan InfinityFree (wajib dipatuhi)

| Batasan | Konsekuensi untuk desain |
| --- | --- |
| Hanya PHP + MySQL, tanpa SSH, tanpa Node di server | PHP native. Tidak ada build step di server. Aset frontend dikirim sebagai file statis siap pakai |
| Tidak ada cron, script hanya jalan kalau dipanggil lewat browser | Timer dihitung di server dari `deadline_at`. Attempt yang lewat waktu diselesaikan otomatis saat request berikutnya menyentuh attempt itu (lihat 10.2) |
| `mail()` mati, SMTP diblokir | Tidak ada email. Reset password dilakukan admin (lihat 7.1) |
| Hanya bisa diakses dari browser asli (sistem keamanan berbasis JavaScript) | Semua AJAX dipanggil dari halaman aplikasi sendiri. Tidak ada API untuk klien luar |
| CPU dibatasi ketat | Penilaian dihitung sekali saat submit. Query memakai index. PDF dibuat di browser, bukan di server (lihat 7.7) |
| Versi PHP dan MySQL bisa berbeda antar akun | Target **PHP 8.1** (jangan pakai fitur PHP 8.2 ke atas) dan **MySQL 5.7 / MariaDB 10.x**. Jangan pakai tipe kolom `JSON` atau fungsi JSON SQL. Simpan JSON sebagai `TEXT`, lalu encode/decode di PHP |

### 3.2 Stack

- **Backend:** PHP 8.1 native, PDO MySQL dengan prepared statement. **Tanpa framework dan tanpa Composer.**
- **Frontend:** HTML yang di-render server + vanilla JavaScript (ES2020) + satu file CSS. Library yang diizinkan, disimpan lokal di `assets/vendor/` (bukan dari CDN): **Chart.js 4** untuk grafik analitik. Library lain perlu izin.
- **Font:** self-hosted di `assets/fonts/` dalam format woff2 (lihat 5.3).
- **Database:** satu database MySQL, charset `utf8mb4`, collation `utf8mb4_unicode_ci`, engine InnoDB.

### 3.3 Struktur folder

```
htdocs/
  index.php            # front controller: ?r=controller/action
  .htaccess            # paksa HTTPS, blokir listing direktori
  assets/
    css/app.css         # semua style + print style
    js/                 # satu file per fitur: exam.js, sheet.js, cert-designer.js, analytics.js
    vendor/chart.umd.min.js
    fonts/
  uploads/             # logo, latar sertifikat. .htaccess: matikan eksekusi PHP
  app/                 # .htaccess: Deny from all
    config.php          # kredensial DB (TIDAK di-commit; sediakan config.sample.php)
    bootstrap.php       # session, koneksi PDO, autoload sederhana
    lib/                # auth.php, csrf.php, view.php, grading.php, scoring.php, drive.php
    controllers/
    views/              # layout.php + satu folder per controller
  install/
    schema.sql          # diimpor lewat phpMyAdmin
    setup.php           # membuat akun admin pertama, lalu mengunci diri (lihat 10.8)
```

### 3.4 Keamanan (tidak boleh dipangkas)

- Password: `password_hash()` / `password_verify()` (bcrypt default).
- Semua query memakai prepared statement. Tidak ada SQL yang disusun dari string input.
- Semua output di-escape dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`. Teks soal dan pembahasan hanya mendukung format terbatas (bagian 6.2), dirender lewat fungsi yang meng-escape terlebih dulu.
- Token CSRF di setiap form dan setiap request AJAX `POST`.
- Cookie session: `HttpOnly`, `Secure`, `SameSite=Lax`. Panggil `session_regenerate_id(true)` saat login.
- Login dibatasi 5 percobaan gagal per username per 15 menit (tabel `login_attempts`).
- **Kunci jawaban tidak pernah dikirim ke browser sebelum attempt di-submit.**
- Setiap action controller memeriksa peran dan kepemilikan data. Contoh: tutor hanya bisa mengakses kelas yang dia ajar.
- Upload: hanya PNG/JPG/SVG (SVG hanya untuk logo, dibersihkan dari `<script>` dan atribut `on*`), ukuran maksimal 3 MB, tipe dicek dengan `finfo`, nama file diganti dengan nama acak.

## 4. Peran & hak akses

Ada tiga peran, dan satu akun hanya punya satu peran. Semua pemeriksaan hak akses dilakukan di server.

| Aksi | Siswa | Tutor | Admin |
| --- | --- | --- | --- |
| Mengerjakan test, melihat hasil, pembahasan, analitik diri sendiri | Ya | Tidak | Tidak |
| Melihat report dan sertifikat diri sendiri | Ya (yang sudah dirilis) | Tidak | Tidak |
| Membuat dan mengedit soal, passage, skill tag | Tidak | Ya | Ya |
| Mengedit soal buatan orang lain | Tidak | Tidak | Ya |
| Membuat dan mempublikasikan test | Tidak | Ya (hanya untuk kelas yang dia ajar) | Ya |
| Melihat hasil dan analitik siswa | Tidak | Ya (siswa di kelasnya) | Ya (semua) |
| Mengisi tabel report dan merilis report + sertifikat | Tidak | Ya (kelasnya) | Ya (semua) |
| Mengelola akun, program, kelas | Tidak | Tidak | Ya |
| Mengatur parameter kognitif, "what it means", desain sertifikat, tabel konversi TOEFL, logo | Tidak | Tidak | Ya |
| Reset password akun lain | Tidak | Tidak | Ya |

Semua soal di bank soal bisa **dilihat dan dipakai** oleh semua tutor. Hanya pembuatnya dan admin yang bisa **mengedit** soal itu.

## 5. Brand & design system

Target aksesibilitas: **WCAG 2.2 AA**. Warna brand asli Just Speak (`#00A982`, `#95D001`) tidak cukup kontras untuk teks kecil di atas putih, jadi keduanya dipakai sesuai aturan di 5.2. Semua rasio di bawah sudah dihitung.

### 5.1 Token warna

Definisikan sebagai CSS custom property di `:root` dalam `app.css`. **Jangan tulis kode hex langsung di tempat lain.**

| Token | Hex | Kegunaan | Kontras |
| --- | --- | --- | --- |
| `--brand-green` | `#00A982` | Warna brand: area besar, ikon, progress bar, garis aktif, seri grafik | 3.00:1 di atas putih (hanya untuk non-teks dan teks besar) |
| `--brand-lime` | `#95D001` | Aksen: badge, highlight, penanda "baru", dekorasi | 1.86:1 di atas putih (**tidak boleh** untuk teks atau garis penting di atas putih). 7.85:1 dengan teks `--ink` di atasnya |
| `--green-700` | `#007A5E` | Tombol utama (dengan teks putih), link, cincin fokus, teks berwarna hijau | 5.32:1 dengan putih |
| `--green-800` | `#006B52` | Hover / active tombol utama | 6.51:1 dengan putih |
| `--lime-800` | `#4D6B00` | Teks bernuansa lime, misalnya teks di dalam badge lime muda | 6.14:1 dengan putih, 5.79:1 di atas `--lime-50` |
| `--ink` | `#0F2E27` | Judul dan teks utama (hijau sangat gelap, senada dengan brand) | 14.58:1 dengan putih |
| `--muted` | `#4B5563` | Teks sekunder, label, keterangan | 7.56:1 dengan putih |
| `--border-input` | `#6B7280` | Border input, checkbox, radio | 4.83:1 dengan putih |
| `--border` | `#DFE7E4` | Garis pemisah dekoratif dan border card (bukan komponen interaktif) | Dekoratif |
| `--white` | `#FFFFFF` | Permukaan card, latar utama |  |
| `--green-50` | `#F0FAF6` | Latar halaman, latar sidebar |  |
| `--green-100` | `#E6F7F1` | Latar baris terpilih, status "benar" | `--green-700` di atasnya 4.80:1 |
| `--lime-50` | `#F4FBE6` | Latar badge lime, highlight lembut |  |
| `--danger` | `#B91C1C` | Error, jawaban salah, aksi hapus | 6.47:1 dengan putih |
| `--danger-50` | `#FDECEC` | Latar pesan error dan jawaban salah | `--danger` di atasnya 5.67:1 |
| `--warning` | `#B45309` | Peringatan, misalnya timer di bawah 5 menit | 5.02:1 dengan putih |
| `--warning-50` | `#FFF7E6` | Latar peringatan | `--warning` di atasnya 4.71:1 |
| `--info` | `#1D4ED8` | Informasi netral | 6.70:1 dengan putih |

### 5.2 Aturan pemakaian warna

1. **Tombol utama:** latar `--green-700`, teks putih, hover `--green-800`. **Jangan pakai teks putih di atas `#00A982`** karena rasionya hanya 3.00:1.
2. **Tombol sekunder:** latar putih, border 1.5 px `--green-700`, teks `--green-700`.
3. **Tombol bahaya:** latar `--danger`, teks putih.
4. `--brand-green` hanya untuk elemen non-teks (ikon, progress bar, garis indikator tab aktif, aksen kiri card) atau teks berukuran ≥ 24 px regular / ≥ 18.66 px bold.
5. `--brand-lime` tidak pernah menjadi warna teks. Pakai hanya sebagai latar dengan teks `--ink`, atau sebagai dekorasi.
6. **Warna tidak boleh jadi satu-satunya penanda.** Jawaban benar/salah selalu disertai ikon (✓ / ✕ dalam SVG) dan teks "Benar" / "Salah".
7. **Cincin fokus:** `outline: 2px solid var(--green-700); outline-offset: 2px` di semua elemen interaktif. Jangan pernah `outline: none` tanpa pengganti.
8. **Dilarang:** gradient ungu atau gradient warna-warni, efek glow, glassmorphism, emoji sebagai ikon atau label. Gradient hanya boleh satu, yaitu `#00A982 → #95D001` untuk elemen dekoratif tipis seperti garis 4 px di atas header sertifikat atau halaman login.

### 5.3 Tipografi

- **Plus Jakarta Sans** (self-hosted, woff2, bobot 400/500/600/700/800) untuk seluruh UI.
- Ukuran dasar 16 px, line-height 1.5. Teks bacaan TOEFL 17 px, line-height 1.7, lebar maksimal 68 karakter.
- Skala: 12 (caption, minimum) / 14 / 16 / 18 / 20 / 24 / 30 / 36 px.
- Angka di tabel, skor, dan timer memakai `font-variant-numeric: tabular-nums`.

### 5.4 Komponen

| Elemen | Radius | Shadow | Catatan |
| --- | --- | --- | --- |
| Card | 16 px | `--shadow-sm` | Latar putih, border 1 px `--border`, padding 24 px (16 px di layar < 768 px) |
| Card yang bisa diklik (misalnya kartu test) | 16 px | `--shadow-sm` → `--shadow-md` saat hover/fokus | Naik 2 px saat hover, transisi 150 ms. Tanpa animasi kalau `prefers-reduced-motion` |
| Tombol | 10 px | `--shadow-xs` | Tinggi minimal 44 px (target sentuh) |
| Input, select, textarea | 10 px | Tanpa shadow | Tinggi 44 px, border `--border-input` |
| Modal / dialog | 20 px | `--shadow-lg` | Pakai `<dialog>`, fokus terkunci di dalam, tutup dengan Esc |
| Dropdown, popover, toast | 12 px | `--shadow-md` |  |
| Badge / chip | 999 px (pil) | Tanpa shadow |  |
| Navbar atas | 0 | `--shadow-xs` | Sticky |

Token shadow (bernuansa hijau gelap, bukan hitam murni):

```css
--shadow-xs: 0 1px 2px rgba(15, 46, 39, 0.06);
--shadow-sm: 0 1px 3px rgba(15, 46, 39, 0.08), 0 1px 2px rgba(15, 46, 39, 0.04);
--shadow-md: 0 6px 16px -4px rgba(15, 46, 39, 0.12), 0 2px 4px rgba(15, 46, 39, 0.06);
--shadow-lg: 0 20px 40px -12px rgba(15, 46, 39, 0.22);
```

Spacing memakai kelipatan 4 px: 4, 8, 12, 16, 24, 32, 48, 64.

### 5.5 Logo

- **Lokasi file:** pemilik proyek menaruh logo di `htdocs/assets/brand/` dengan nama `logo.svg` (diutamakan) atau `logo.png` (latar transparan, tinggi minimal 256 px). Folder yang sama juga berisi `certificate-bg.png` dan `certificate-bg.svg` (7.4).
- Aplikasi memakai logo dari `settings.logo_path`. Saat instalasi, `setup.php` mengisinya dengan `assets/brand/logo.svg` atau `logo.png`, mana yang ada. Admin tetap bisa mengganti logo lewat Settings.
- Kalau file logo tidak ada, tampilkan wordmark teks **"Just Speak"** dengan Plus Jakarta Sans 700, warna `--ink`, dan kata "Speak" berwarna `--green-700`.
- Logo dipakai di navbar (tinggi 32 px), halaman login (tinggi 56 px), header report, dan sertifikat. Semua logo diberi `alt="Just Speak"`.

### 5.6 Bahasa & nada

- **Seluruh sistem memakai Bahasa Inggris** (keputusan branding): antarmuka, menu, tombol, pesan error, toast, state kosong, CSV yang diunduh, report, dan sertifikat. Pengecualian: `README.md` untuk pemilik proyek tetap Bahasa Indonesia.
- **Teks UI yang ditulis dalam Bahasa Indonesia di PRD ini hanya menjelaskan maksudnya.** Terjemahkan ke Bahasa Inggris yang natural, jangan kata per kata. Untuk istilah utama, pakai glosarium di bawah agar konsisten di semua halaman.
- Nada: singkat, ramah, dan jelas, tanpa jargon teknis. Contoh: "Answer saved", bukan "Data successfully POSTed".
- Pesan error menyebut apa yang salah dan cara memperbaikinya. Contoh: "Score must be between 0 and 100."
- Format tanggal: `23 Nov 2026` di tabel dan daftar, `23 November 2026` di report dan sertifikat. Format jam 24 jam: `14:05`. Zona waktu tidak perlu ditampilkan (selalu WIB).
- Simpan semua teks UI di satu file `app/lang/en.php` (array key → teks) agar mudah dirapikan nanti. Jangan tulis teks UI langsung di view.

**Glosarium istilah UI**

| Maksud di PRD | Teks di aplikasi |
| --- | --- |
| Beranda | Home |
| Test | Tests |
| Perkembangan | My Progress (siswa) / Progress (tutor) |
| Report & Sertifikat | Reports & Certificates |
| Bank Soal | Question Bank |
| Kelas & penempatan | Classes & Enrollment |
| Pengguna | Users |
| Pengaturan | Settings |
| Mode Latihan / Simulasi | Practice mode / Timed mode |
| Tandai ragu-ragu | Flag for review |
| Ulangi soal yang salah | Retry wrong answers |
| Pembahasan | Explanation |
| Latihan berikutnya | Practice next |
| Data belum cukup | Not enough data yet |
| Skor estimasi TOEFL ITP | Estimated TOEFL ITP Score |
| Selesaikan section | Finish section |
| Periksa / Simpan | Check / Save |
| Rilis report | Release reports |
| Belum lengkap / Siap dirilis / Dirilis | Incomplete / Ready to release / Released |
| Tersimpan / Menyimpan… / Gagal menyimpan | Saved / Saving… / Couldn't save, retrying… |
| Unduh PDF | Download PDF |
| Password sementara | Temporary password |

### 5.7 Aksesibilitas tambahan

- HTML semantik: `<main>`, `<nav>`, `<header>`, satu `<h1>` per halaman, urutan heading tidak loncat.
- Setiap input punya `<label>`. Pilihan ganda memakai `<fieldset>` + `<legend>` + radio asli (boleh distyle, tapi tetap radio).
- Timer diumumkan lewat `aria-live="polite"` hanya pada menit ke-10, 5, dan 1. Jangan setiap detik.
- Link "Lewati ke konten" di awal setiap halaman.
- Hormati `prefers-reduced-motion`.

## 6. Fitur Masalah 1: latihan terbimbing

### 6.1 Skill tag

- Skill tag adalah label skill pada soal, misalnya *Main Idea*, *Inference*, *Subject-Verb Agreement*, atau *Vocabulary in Context*.
- Tutor dan admin bisa membuat tag baru dari form soal. Input tag memakai autocomplete dari tag yang sudah ada. Pencocokan nama tidak peka huruf besar/kecil dan spasi di awal/akhir dipangkas, supaya tidak ada tag ganda.
- **Setiap soal wajib punya minimal 1 tag, maksimal 3.**
- Admin bisa mengganti nama atau menggabungkan dua tag. Saat digabung, semua soal dengan tag lama dipindah ke tag tujuan.

### 6.2 Format teks soal, passage, dan pembahasan

Teks disimpan mentah, lalu di-escape dulu sebelum format berikut dirender. Tidak ada editor WYSIWYG.

| Sintaks | Hasil | Kegunaan |
| --- | --- | --- |
| `**teks**` | **tebal** | Penekanan |
| `*teks*` | *miring* | Penekanan |
| `[u:A]teks[/u]` | teks bergaris bawah dengan huruf A kecil di bawahnya | Soal TOEFL *Written Expression* (bagian A–D yang digarisbawahi) |
| `___` (3 garis bawah atau lebih) | Kotak kosong | Posisi isian pada soal fill in the blank |
| Baris baru | `<br>`; dua baris baru = paragraf baru |  |

Form editor menampilkan pratinjau langsung di samping input.

### 6.3 Tipe soal

**Pilihan ganda (`mc`)**

- 2 sampai 5 opsi, tepat 1 jawaban benar. Label opsi A–E dibuat otomatis.
- Opsi tidak diacak (format TOEFL bergantung pada urutan A–D).

**Isian singkat (`fill`)**

- Satu kotak isian per soal. Teks soal wajib mengandung tepat satu `___`.
- Satu soal bisa punya 1 sampai 10 jawaban yang diterima (misalnya `colour` dan `color`).
- Jawaban siswa dan semua jawaban yang diterima dinormalisasi dengan langkah yang sama sebelum dibandingkan:
  1. Normalisasi Unicode NFC (`Normalizer::normalize` kalau ekstensi intl tersedia; kalau tidak, lewati langkah ini).
  2. Ganti tanda kutip melengkung (‘ ’ “ ”) dengan tanda kutip lurus (' ").
  3. Pangkas spasi di awal dan akhir, lalu ubah spasi beruntun di tengah menjadi satu spasi.
  4. Ubah ke huruf kecil dengan `mb_strtolower($s, 'UTF-8')`.
  5. Hapus tanda baca di akhir: `. , ! ? ; :`
- Dinilai benar jika hasil normalisasi **sama persis** dengan salah satu jawaban yang diterima. **Tidak ada pencocokan mirip (fuzzy)**, karena ejaan harus benar.
- Contoh benar untuk kunci `went`: `Went`, `WENT`, `went`, `went.` Contoh salah: `wnet`, `gone`.
- Fungsi ini ditaruh di `app/lib/grading.php`, dan **wajib** punya self-check berbasis `assert` untuk contoh-contoh di atas.

**Bidang wajib untuk setiap soal:** teks soal, kunci jawaban, pembahasan (minimal 10 karakter), dan skill tag. Poin per soal default 1, bisa 1–5 (hanya berlaku di mode Normal).

### 6.4 Passage (bacaan dan audio)

Passage adalah materi bersama untuk beberapa soal. Soal yang memakai passage tetap berupa soal `mc` atau `fill` biasa yang menyimpan `passage_id`.

**Passage reading**

- Berisi judul (opsional) dan teks (wajib, maksimal 10.000 karakter).
- Saat ditampilkan, setiap baris teks diberi nomor di margin kiri dengan teks `--muted`. Angka hanya muncul setiap 5 baris (5, 10, 15, ...) agar soal seperti "line 12" bisa dirujuk. Baris di sini adalah baris yang ditulis di editor (dipisah enter), bukan baris hasil wrap di layar.
- Layout pengerjaan di layar ≥ 1024 px: passage di kiri (55%) dengan scroll sendiri, soal di kanan (45%) dengan scroll sendiri. Di layar < 1024 px: tab "Bacaan" dan "Soal" yang bisa dipindah, dengan posisi scroll tetap terjaga.

**Passage listening**

- Berisi judul (opsional), link Google Drive (wajib), dan transkrip (opsional, hanya tampil di halaman pembahasan).
- Sistem menerima link Drive dalam format berikut dan mengambil ID file-nya (regex ID: `[A-Za-z0-9_-]{20,}`):
  - `https://drive.google.com/file/d/{ID}/view?usp=sharing`
  - `https://drive.google.com/open?id={ID}`
  - `https://drive.google.com/uc?id={ID}&export=download`
- Yang disimpan adalah `drive_file_id`. Pemutar ditampilkan sebagai `<iframe src="https://drive.google.com/file/d/{ID}/preview" title="Audio: {judul}" allow="autoplay">`, tinggi 80 px, lebar 100%.
- Form editor langsung menampilkan pemutar setelah link ditempel, dengan pengingat: "Pastikan file di Google Drive diatur ke 'Anyone with the link'." Link yang tidak dikenali ditolak dengan pesan error.
- Batasan yang diterima: pemutar Drive tidak bisa membatasi siswa hanya memutar sekali. Ini tidak perlu diakali.

Menghapus passage yang masih dipakai soal tidak diizinkan. Tampilkan jumlah soal yang memakainya.

### 6.5 Test dan section

| Bidang | Aturan |
| --- | --- |
| Judul | Wajib, maksimal 120 karakter |
| Deskripsi | Opsional, maksimal 500 karakter, tampil di halaman mulai |
| Mode | `normal` atau `toefl`. Tidak bisa diubah setelah ada attempt |
| Kebijakan timer | `off` (tanpa timer), `student_choice` (siswa memilih Latihan atau Simulasi), `always_on` (timer selalu aktif). Default `student_choice` untuk Normal, `always_on` untuk TOEFL |
| Batas waktu | Normal: satu batas untuk seluruh test (1–300 menit). TOEFL: per section (lihat 6.6). Wajib diisi kalau kebijakan timer bukan `off` |
| Tampilkan pembahasan setelah submit | Ya/tidak, default ya. Kalau tidak, siswa hanya melihat skor. Tutor bisa menyalakannya nanti, misalnya setelah tryout selesai |
| Batas attempt | Kosong = tidak terbatas, atau 1–20 |
| Visibilitas | Pilih satu atau lebih kelas. Hanya siswa di kelas itu yang melihat test. Admin juga bisa memilih "Semua siswa" |
| Status | `draft` atau `published`. Hanya yang `published` yang terlihat siswa |

- **Mode Normal:** 1 sampai 10 section. Tipe section bebas (`general`, `listening`, `structure`, `reading`), dan siswa bisa berpindah antar section.
- Soal dipilih dari bank soal dengan filter: teks, tipe soal, skill tag, dan pembuat. Kalau soal yang dipilih memakai passage, **semua soal dari passage itu ikut ditambahkan** dan dikelompokkan bersama.
- Urutan soal di dalam section bisa diatur dengan tombol naik/turun (tidak wajib drag and drop). Soal-soal dari passage yang sama selalu berdekatan.
- Sebelum publish, sistem memeriksa: setiap section punya minimal 1 soal, batas waktu terisi kalau timer aktif, dan aturan TOEFL di 6.6 terpenuhi. Kalau ada yang gagal, tampilkan daftar masalahnya.
- Mengedit soal yang sudah dipakai test berpengaruh ke attempt berikutnya saja. Jawaban dan penilaian attempt lama tidak berubah (lihat 10.4).

### 6.6 Mode TOEFL ITP

- **Wajib tepat 3 section**, dengan urutan dan tipe yang tetap:

| # | Section | Jumlah soal standar | Waktu default | Skala |
| --- | --- | --- | --- | --- |
| 1 | Listening Comprehension (`listening`) | 50 | 35 menit | 31–68 |
| 2 | Structure & Written Expression (`structure`) | 40 | 25 menit | 31–68 |
| 3 | Reading Comprehension (`reading`) | 50 | 55 menit | 31–67 |

- Waktu bisa diubah per section (1–120 menit).
- Jumlah soal boleh kurang dari standar (untuk latihan pendek). Builder menampilkan peringatan: "Non-standard question count. Scores will be scaled."
- Semua soal bernilai 1 poin (bidang poin diabaikan).
- **Rumus skor:**
  1. `raw` = jumlah jawaban benar di section itu.
  2. Kalau jumlah soal `n` berbeda dari standar `N`: `raw_eq = round(raw / n × N)`. Kalau sama, `raw_eq = raw`.
  3. `scaled` = nilai dari tabel `toefl_conversion` untuk (`section_type`, `raw_eq`).
  4. `total = round((L + S + R) × 10 / 3)`. Rentangnya 310–677.
- Hasil selalu diberi label **"Estimated TOEFL ITP Score"**, dengan catatan kecil: "This is an estimate, not an official ETS score."
- Navigasi: siswa hanya bisa berpindah soal di dalam section yang sedang aktif. Tombol "Finish section" menampilkan konfirmasi berisi jumlah soal yang belum dijawab. Setelah dikonfirmasi atau waktunya habis, section dikunci dan tidak bisa dibuka lagi.

**Tabel konversi bawaan (final, dimasukkan ke `schema.sql`)**

ETS tidak mempublikasikan tabel konversi resmi, karena setiap paket soal punya tabelnya sendiri. Tabel ini diturunkan dari tabel ilustrasi rentang skor ETS (dipublikasikan ulang oleh [Kasetsart University Language Institute](https://kulti.human.ku.ac.th/en/index.php/toefl-itp-structure/)), dengan interpolasi linear di dalam setiap rentang supaya setiap skor mentah punya satu nilai. Hasilnya naik terus (tidak pernah turun), rentang totalnya tepat 310–677, dan Structure 36–40 diperluas ke 63–68. Admin tetap bisa mengeditnya di Settings → TOEFL Conversion.

```csv
raw,listening,structure,reading
0,31,31,31
1,31,31,31
2,31,31,31
3,31,31,31
4,31,31,31
5,31,31,31
6,31,31,31
7,32,31,31
8,32,31,31
9,33,34,31
10,34,36,31
11,35,38,31
12,37,39,32
13,39,41,35
14,40,42,37
15,41,42,39
16,42,43,41
17,42,44,42
18,43,45,43
19,44,46,44
20,44,47,45
21,45,48,45
22,46,49,46
23,46,49,47
24,47,50,48
25,48,51,49
26,48,52,49
27,48,53,49
28,49,54,50
29,49,55,51
30,50,56,51
31,51,57,52
32,51,58,52
33,51,59,53
34,52,60,54
35,53,61,54
36,53,63,54
37,54,64,55
38,55,66,56
39,55,67,56
40,56,68,57
41,57,,58
42,58,,58
43,59,,59
44,60,,60
45,61,,61
46,62,,62
47,63,,63
48,64,,65
49,66,,66
50,68,,67
```

Structure hanya berisi raw 0–40 karena section ini 40 soal.

### 6.7 Pengerjaan test dan timer

1. **Halaman mulai:** judul, deskripsi, mode, jumlah soal per section, batas waktu, dan sisa attempt.
   - Kalau kebijakan timer `student_choice`, siswa memilih **Latihan** (tanpa timer, bisa dilanjutkan kapan saja) atau **Simulasi** (dengan timer).
   - Kalau masih ada attempt `in_progress` untuk test ini, yang tampil hanya tombol "Lanjutkan". Satu siswa hanya boleh punya satu attempt aktif per test.
2. **Layar pengerjaan:**
   - Navbar khusus berisi judul test, nama section, timer (kalau aktif), status simpan, dan tombol "Submit".
   - Panel navigasi nomor soal: belum dijawab (outline), sudah dijawab (isi `--green-700`), ditandai ragu-ragu (ikon bendera). Tombol "Tandai ragu-ragu" ada di setiap soal.
   - Tombol Sebelumnya / Berikutnya, plus pintasan keyboard: ← → untuk pindah soal, A–E untuk memilih opsi saat fokus tidak sedang di kotak isian.
3. **Simpan otomatis:** setiap jawaban yang berubah dikirim ke server setelah jeda 800 ms. Indikatornya: "Menyimpan…" → "Tersimpan" / "Gagal menyimpan, mencoba lagi…" (dicoba ulang dengan jeda 2, 4, 8 detik). Jawaban juga dicadangkan di `localStorage` (dibungkus try/catch) dan dikirim ulang saat koneksi kembali. Sebelum submit, semua antrean simpan dikirim dulu.
4. **Timer (server yang menentukan):**
   - Saat attempt atau section dimulai, server menyimpan `deadline_at`. Browser hanya menampilkan hitung mundur dari `deadline_at - waktu server` yang dikirim saat halaman dimuat.
   - Timer menjadi `--warning` saat sisa 5 menit, dan banner peringatan muncul saat sisa 1 menit.
   - Saat waktu habis, browser mengirim jawaban terakhir lalu otomatis submit (atau pindah section untuk TOEFL). Server menolak jawaban yang masuk lebih dari 10 detik setelah `deadline_at`.
   - Kalau siswa menutup browser, timer tetap berjalan. Saat dia kembali setelah waktu habis, attempt langsung diselesaikan dengan jawaban yang tersimpan.
5. **Submit:** dialog konfirmasi menampilkan jumlah soal yang belum dijawab dan yang ditandai ragu-ragu. Soal yang tidak dijawab dihitung salah.

### 6.8 Penilaian dan halaman hasil

- Penilaian dijalankan sekali saat submit, dalam satu transaksi database: `is_correct` diisi untuk setiap jawaban, lalu skor dihitung dan disimpan di `attempts`.
- **Skor mode Normal:** `round(jumlah poin benar / jumlah poin total × 100)`, bilangan bulat 0–100. Skor per section dihitung dengan rumus yang sama.
- **Halaman hasil:**
  1. Kartu skor utama (Normal: "78 / 100". TOEFL: "523" + label estimasi + skor tiga section).
  2. Ringkasan: jumlah benar, salah, tidak dijawab, dan durasi pengerjaan.
  3. Tabel skill untuk attempt ini: skill tag, benar/total, persen. Diurutkan dari yang terlemah.
  4. Tombol "Ulangi soal yang salah" (lihat 6.9).
  5. **Pembahasan** (kalau diizinkan test): daftar soal dengan filter Semua / Salah / Benar / Tidak dijawab. Setiap soal menampilkan teks soal, jawaban siswa, jawaban benar, status (ikon + teks + warna), dan pembahasan. Soal dengan passage menampilkan passage yang bisa dibuka-tutup, dan untuk listening juga transkripnya.

### 6.9 Ulangi soal yang salah

- Tombol ini muncul kalau ada minimal 1 soal salah atau tidak dijawab, **dan** pembahasan diizinkan.
- Klik tombol membuat attempt baru dengan `kind = 'retry'` dan `parent_attempt_id`, berisi hanya soal yang salah atau tidak dijawab (passage terkait ikut tampil). Retry selalu tanpa timer dan tidak mengurangi batas attempt.
- Setelah submit, hasil retry menampilkan soal mana yang sekarang benar. Kalau masih ada yang salah, siswa bisa mengulang lagi dari hasil retry itu.
- **Attempt retry tidak dihitung** di grafik tren maupun statistik skill, supaya analitik tidak naik palsu.

### 6.10 Analitik

Semua analitik hanya memakai attempt `kind = 'full'` dengan status `submitted`.

**Halaman Perkembangan (siswa)**

1. **Ringkasan:** jumlah test selesai, skor Normal terakhir, rata-rata 5 skor Normal terakhir, skor TOEFL terakhir.
2. **Grafik tren:** grafik garis Chart.js dengan dua tab, "Normal (0–100)" dan "TOEFL ITP (310–677)", karena skalanya berbeda. Sumbu X = tanggal submit, sumbu Y = skor. Garis `--brand-green` dengan titik terlihat. Tooltip menampilkan judul test, tanggal, dan skor. Kalau datanya kurang dari 2 titik, tampilkan pesan "Kerjakan minimal 2 test untuk melihat tren." Di bawah grafik ada tabel yang sama untuk pembaca layar (bisa dibuka-tutup).
3. **Kekuatan & kelemahan skill:** untuk setiap skill tag, `akurasi = benar / total soal dengan tag itu`, dari attempt dalam 90 hari terakhir. Soal tidak dijawab dihitung salah. Tampil sebagai bar horizontal (lebar = persen, warna `--brand-green`, angka persen dan "n soal" sebagai teks). Diurutkan dari yang terlemah. Skill dengan kurang dari 10 soal ditampilkan abu-abu dengan label "Data belum cukup" dan diletakkan paling bawah.
4. **Latihan berikutnya:** ambil skill terlemah yang punya ≥ 10 soal. Tampilkan maksimal 3 test `published` yang bisa diakses siswa, diurutkan berdasarkan jumlah soal dengan tag itu (terbanyak dulu). Test yang belum pernah dikerjakan didahulukan. Setiap kartu bertuliskan "Melatih: {nama skill} ({jumlah} soal)". Kalau tidak ada test yang cocok, tampilkan "Belum ada test untuk skill ini. Kabari tutormu."

**Untuk tutor dan admin**

- **Halaman kelas → tab Perkembangan:** tabel berisi siswa, jumlah test selesai, rata-rata skor Normal, skor TOEFL terakhir, skill terlemah, dan tanggal aktivitas terakhir. Tabel bisa diurutkan per kolom.
- **Bar akurasi skill rata-rata satu kelas**, untuk membantu tutor memilih materi kelas berikutnya.
- Klik nama siswa untuk membuka halaman Perkembangan siswa itu (hanya baca) dan daftar attempt-nya. Setiap attempt bisa dibuka untuk melihat halaman hasilnya.

## 7. Fitur Masalah 2: report & sertifikat

### 7.1 Akun, program, dan kelas

**Akun**

- Login memakai **username + password**, bukan email (tidak semua siswa punya email, dan aplikasi tidak bisa mengirim email).
- Bidang akun: nama lengkap (wajib, maksimal 100 karakter, dipakai apa adanya di sertifikat), username (3–30 karakter, `a-z 0-9 . _`, unik, disimpan dalam huruf kecil), peran, dan status aktif.
- Akun tutor dan admin dibuat satu per satu di halaman Pengguna. **Akun siswa dibuat otomatis lewat tabel penempatan** (lihat Kelas & penempatan di bawah), tapi juga bisa dibuat satu per satu di halaman Pengguna.
- Setiap akun baru mendapat password sementara acak 10 karakter. Password ini ditampilkan sekali dan bisa diunduh sebagai CSV.
- **Reset password:** admin klik "Reset password", lalu password sementara baru ditampilkan sekali. Akun dengan password sementara wajib membuat password baru saat login berikutnya (minimal 8 karakter).
- Akun yang punya data (attempt atau report) tidak bisa dihapus, hanya dinonaktifkan. Akun nonaktif tidak bisa login.

**Program**

- Nama (misalnya "General English"), kode (2–6 huruf kapital, unik, misalnya `GE`, dipakai di nomor sertifikat), teks sertifikat dalam Bahasa Inggris (misalnya "has successfully completed the General English Program"), dan status aktif.

**Kelas**

- Kelas punya: program, nama kelas (unik, misalnya "GE-A Nov 2026"), tanggal mulai dan selesai, total pertemuan (1–200), tutor (minimal 1, boleh lebih), dan siswa. Satu siswa boleh ada di beberapa kelas.

**Kelas & penempatan (admin): dua tabel ala spreadsheet**

Halaman ini memakai komponen tabel yang sama dengan tabel isian report (7.5): bisa diedit per sel, bisa ditempel langsung dari Excel/Google Sheets, dan bisa di-copy balik ke spreadsheet.

Tabel 1, **Daftar Kelas** (satu baris = satu kelas):

| Nama kelas | Kode program | Mulai | Selesai | Total pertemuan | Tutor |
| --- | --- | --- | --- | --- | --- |
| GE-A Nov 2026 | GE | 2026-11-01 | 2027-01-31 | 20 | budi, sari |
| TP-B Nov 2026 | TP | 2026-11-05 | 2026-12-20 | 12 | rina |

- Tanggal diterima dalam format `YYYY-MM-DD` atau `DD/MM/YYYY`.
- Kolom Tutor berisi username tutor, dipisah koma. Username harus milik akun tutor atau admin yang aktif.
- Nama kelas adalah kunci baris. Kalau nama kelas sudah ada, barisnya **memperbarui** kelas itu. Kalau belum ada, kelas baru dibuat.

Tabel 2, **Daftar Siswa per Kelas** (satu baris = satu siswa di satu kelas):

| Nama lengkap | Username | Kelas |
| --- | --- | --- |
| Siti Rahmawati | siti.r | GE-A Nov 2026 |
| Siti Rahmawati | siti.r | TP-B Nov 2026 |
| Andi Saputra | andi.s | GE-A Nov 2026 |

- Username yang belum terdaftar **otomatis dibuatkan akun siswa**. Setelah disimpan, tampilkan tabel akun baru beserta password sementaranya dan tombol "Unduh CSV".
- Username yang sudah terdaftar dipakai apa adanya. Kalau nama lengkap di tabel berbeda dengan yang tersimpan, tampilkan peringatan kuning (bukan error) dengan pilihan "Pakai nama baru" atau "Biarkan".
- Kolom Kelas harus berisi nama kelas yang sudah ada di Tabel 1 (atau yang sedang ditambahkan di Tabel 1 pada penyimpanan yang sama).
- Tabel ini bisa difilter per kelas.

**Alur simpan (berlaku untuk kedua tabel):**

1. Admin menempel atau mengedit data.
2. Klik "Periksa". Setiap baris divalidasi. Baris bermasalah diberi border `--danger` beserta alasannya, misalnya "Kode program tidak ditemukan", "Username tutor 'budi2' tidak ada", "Total pertemuan harus 1–200", atau "Baris ganda".
3. Ringkasan tampil di atas tabel: "3 kelas baru, 1 diperbarui, 24 siswa ditempatkan (5 akun baru), 2 baris bermasalah."
4. Tombol "Simpan" hanya aktif kalau tidak ada baris bermasalah. Semua perubahan disimpan dalam satu transaksi.
5. **Mengeluarkan siswa dari kelas** dilakukan dengan menghapus barisnya di Tabel 2 lalu Simpan. Sistem meminta konfirmasi dan menyebut nama siswa yang akan dikeluarkan. Siswa yang report-nya sudah dirilis di kelas itu tidak bisa dikeluarkan.
6. **Mengganti tutor** dilakukan dengan mengedit kolom Tutor. Tutor yang dihapus dari kelas langsung kehilangan akses ke kelas itu. Data yang sudah dia isi tetap ada.

**Tutor tidak bisa** membuat kelas atau memindahkan siswa. Tutor hanya melihat kelas tempat dia terdaftar.

### 7.2 Parameter kognitif (per program)

- Admin mengatur daftar parameter untuk setiap program: nama dalam Bahasa Inggris (misalnya "Grammar"), deskripsi opsional, dan urutan. Minimal 1, maksimal 12 parameter aktif. Skala nilainya selalu bilangan bulat 0–100.
- **Opsional: hubungkan parameter ke skill tag.** Misalnya parameter "Reading" dihubungkan ke tag *Main Idea* dan *Inference*. Dengan begitu, tabel isian bisa menampilkan nilai referensi dari LMS (lihat 7.5).
- Parameter yang sudah dipakai di report tidak bisa dihapus, hanya dinonaktifkan. Report yang sudah ada tetap menyimpan nama parameter lamanya (lihat 10.5).

### 7.3 "What it means" (rentang nilai)

- Satu set rentang nilai untuk semua program, diisi sekali oleh admin. Setiap rentang berisi: nilai minimal, nilai maksimal, label, dan makna (Bahasa Inggris, maksimal 300 karakter).
- Validasi: semua rentang harus menutupi 0–100 tanpa celah dan tanpa tumpang tindih.
- Sistem otomatis mencocokkan setiap nilai parameter dengan rentangnya.
- Isi bawaan saat instalasi (final, admin tetap bisa mengeditnya):

| Rentang | Label | Makna (contoh) |
| --- | --- | --- |
| 90–100 | Excellent | Consistently accurate and confident; works independently with minimal errors. |
| 80–89 | Very Good | Accurate in most situations; occasional minor errors that do not affect meaning. |
| 70–79 | Good | Generally accurate; some errors appear in more complex tasks. |
| 60–69 | Fair | Understands the basics but makes frequent errors; needs guided practice. |
| 0–59 | Needs Improvement | Has difficulty with core skills; needs focused support and regular practice. |

### 7.4 Desain sertifikat

- **Satu desain untuk semua program.** Bedanya hanya pada teks yang diisi otomatis.
- **Latar bawaan sudah tersedia:** `htdocs/assets/brand/certificate-bg.png` (3508 × 2480 px, A4 landscape 300 dpi) beserta sumbernya `certificate-bg.svg`. `setup.php` memasangnya sebagai latar awal dan mengisi posisi field dengan nilai bawaan di tabel bawah. **Jangan menggambar ulang atau mengubah file ini.**
- Latar ini sengaja tanpa teks. Layout-nya: panel hijau gelap di kiri (± 30% lebar) dengan tepi diagonal bergaris hijau dan lime, badge berpita di tepi panel (x ≈ 30%, y ≈ 47%), ornamen segitiga di pojok kanan atas dan kanan bawah, garis aksen gradient di bawah judul (y ≈ 34.5%), garis tipis di bawah nama (y ≈ 56%), dan dua garis tanda tangan (y ≈ 84%, di x 44.5–66% dan 71–93%). Area teks ada di sebelah kanan panel, mulai x = 44.5%, dan rata kiri. Semua teks dirender aplikasi dengan Plus Jakarta Sans.
- Admin bisa mengganti latar dengan mengunggah gambar lain (JPG/PNG, A4 landscape, minimal 1754 × 1240 px, maksimal 3 MB).
- Field dan posisi bawaannya (x/y = titik jangkar dalam % dari lebar/tinggi, ukuran font dalam px pada kanvas 1123 × 794):

| Field | Isi | Rata | x | y | Font | Warna | Lebar maks |
| --- | --- | --- | --- | --- | --- | --- | --- |
| `logo` | Logo (atau wordmark kalau logo tidak ada) | kiri | 44.5 | 11 | tinggi 40 px / wordmark 22 px 700 |  | 25 |
| `title` | Teks tetap, default "CERTIFICATE" | kiri | 44.5 | 22.5 | 64 px 800, letter-spacing 0.03em, line-height 1 | `--ink` | 50 |
| `title_sub` | Teks tetap, default "OF COMPLETION" | kiri | 44.5 | 29.5 | 22 px 600, letter-spacing 0.32em | `--green-700` | 50 |
| `subtitle` | Teks tetap, default "This certificate is proudly presented to" | kiri | 44.5 | 41.5 | 16 px 400 | `--muted` | 48 |
| `student_name` | Nama lengkap siswa | kiri | 44.5 | 50.5 | 52 px 700 | `--green-700` | 48 |
| `certificate_text` | Teks sertifikat program, maksimal 2 baris, line-height 1.45 | kiri | 44.5 | 63 | 18 px 400 | `--ink` | 48 |
| `program_name` | Nama program (tersembunyi secara default, karena sudah ada di teks sertifikat) | kiri | 44.5 | 66 | 16 px 600 | `--ink` | 48 |
| `period` | Tanggal mulai–selesai kelas, contoh "1 September – 30 November 2026" | kiri | 44.5 | 70.5 | 15 px 400 | `--muted` | 48 |
| `tutor_names` | Nama semua tutor kelas, dipisah koma | tengah | 55.3 | 80.8 | 16 px 600 | `--ink` | 21 |
| `label_left` | Teks tetap, "Tutor" (otomatis "Tutors" kalau lebih dari satu) | tengah | 55.3 | 87.5 | 12 px 400 | `--muted` | 21 |
| `issue_date` | Tanggal rilis pertama, contoh "23 November 2026" | tengah | 82.1 | 80.8 | 16 px 600 | `--ink` | 21 |
| `label_right` | Teks tetap, "Date of issue" | tengah | 82.1 | 87.5 | 12 px 400 | `--muted` | 21 |
| `certificate_number` | "Certificate No. " + nomor sertifikat | kiri | 44.5 | 94.5 | 11 px 400, letter-spacing 0.04em | `--muted` | 48 |

Jangkar dihitung dengan `translate(0, -50%)` untuk rata kiri, `translate(-50%, -50%)` untuk rata tengah, dan `translate(-100%, -50%)` untuk rata kanan. Teks pada field bertipe "teks tetap" bisa diedit admin. File `certificate-preview.png` di folder brand menunjukkan hasil yang diharapkan dengan data contoh. Hasil render aplikasi harus semirip mungkin dengan file itu.

- **Editor:** pratinjau sertifikat di kanvas 1123 × 794 (A4 landscape pada 96 dpi), diskalakan agar muat di layar. Field bisa digeser dengan mouse atau tombol panah (1 px, Shift + panah = 10 px). Panel samping berisi: tampil/sembunyi, teks (untuk teks tetap), posisi X/Y (%), ukuran font, tebal (400/600/700), warna (pilih dari token 5.1), perataan, dan lebar maksimal (%). Tombol "Reset to default" mengembalikan semua posisi ke tabel di atas.
- Pratinjau memakai data contoh, termasuk nama yang sangat panjang ("Muhammad Rizky Pratama Wijayakusuma Hadiningrat"). Kalau teks satu baris melebihi lebar maksimal, ukuran font mengecil otomatis sampai minimal 60% dari ukuran yang diatur.
- **Format nomor sertifikat (final):** `JS-{KODE}-{YYMM}-{NNNN}-{XX}`, contoh **`JS-GE-2611-0012-SR`**.
  - `KODE` = kode program.
  - `YYMM` = tahun dan bulan sertifikat pertama kali dirilis.
  - `NNNN` = nomor urut 4 digit per program per tahun kalender, mulai dari 0001 (tabel `certificate_sequences`, diambil dengan `SELECT ... FOR UPDATE`). Bagian ini yang menjamin nomor unik.
  - `XX` = inisial siswa: huruf pertama kata pertama + huruf pertama kata terakhir dari nama lengkap. Nama ditransliterasi dulu ke ASCII, lalu diambil huruf A–Z saja dalam huruf kapital. Nama satu kata = dua huruf pertamanya. Kalau tidak ada huruf yang tersisa, pakai `XX`.
  - Contoh: Siti Rahmawati → `SR`. Muhammad Rizky Pratama → `MP`. Ayu → `AY`.
  - Nomor dibuat sekali saat sertifikat pertama kali dirilis, dan **tidak pernah berubah atau dipakai ulang**, termasuk kalau nama siswa dikoreksi nanti.
  - Nomor sertifikat juga ditampilkan di halaman report siswa.

### 7.5 Tabel isian report (per kelas)

Tabel isian ada di halaman kelas → tab "Report". Bagian atasnya menampilkan program, periode, dan total pertemuan.

**Kolom (dari kiri ke kanan)**

| Kolom | Input | Aturan |
| --- | --- | --- |
| Nama siswa | Hanya baca | Kolom ini tetap terlihat (sticky) saat tabel digeser ke samping |
| Satu kolom per parameter kognitif aktif | Angka | Bilangan bulat 0–100. Di bawah input ada teks kecil "LMS: 72" sebagai referensi (lihat di bawah) |
| Rata-rata | Hanya baca | Rata-rata semua parameter, dibulatkan |
| Kehadiran | Angka | 0 sampai total pertemuan, tampil sebagai "18 / 20" |
| Komentar afektif | Panel samping | Sel menampilkan 40 karakter pertama atau "Belum diisi" |
| Sertifikat | Checkbox | Centang = siswa mendapat sertifikat. Syarat kelulusan ditentukan di luar sistem |
| Status | Hanya baca | "Belum lengkap" / "Siap dirilis" / "Dirilis" / "Dirilis, diubah {tanggal}" |

- **Nilai referensi LMS:** kalau parameter terhubung ke skill tag dan siswa punya ≥ 10 jawaban dengan tag itu dari attempt `full` selama periode kelas, tampilkan akurasinya dalam persen. Kalau tidak, tampilkan "—". Tooltip: "Akurasi latihan di LMS untuk skill terkait. Hanya referensi."
- **Keyboard seperti spreadsheet:** panah untuk pindah sel, Enter untuk turun, Tab untuk ke kanan, Esc untuk batal edit.
- **Tempel dari Excel/Google Sheets:** saat satu sel aktif, data yang ditempel (dipisah tab dan baris baru) diisi mulai dari sel itu ke kanan dan ke bawah. Hanya kolom angka (parameter dan kehadiran) yang menerima tempelan. Kolom berlebih diabaikan. Nilai yang tidak valid tidak disimpan: sel diberi border `--danger` dan pesan error. Setelah menempel, tampilkan ringkasan "38 sel terisi, 2 ditolak".
- **Simpan otomatis per sel** saat nilainya berubah (jeda 500 ms). Validasi juga dijalankan di server. Status simpan tampil per baris.
- **Panel komentar afektif** (membuka di samping, tabel tetap terlihat):
  - Kiri: ringkasan siswa, yaitu kehadiran, nilai kognitif yang sudah diisi, jumlah test selesai selama periode kelas, rata-rata skor Normal, arah tren (naik/turun/stabil, dengan membandingkan rata-rata paruh pertama dan kedua periode), serta skill terkuat dan terlemah.
  - Kanan: textarea komentar, 20–1500 karakter, dengan penghitung karakter.
  - Tombol "Siswa sebelumnya" dan "Siswa berikutnya" agar tutor bisa menulis komentar berurutan tanpa menutup panel.
- **Baris dianggap lengkap** kalau semua parameter aktif terisi, kehadiran terisi, dan komentar minimal 20 karakter.

**Kelas dengan lebih dari satu tutor:** semua tutor di kelas itu bisa mengisi dan mengedit semua kolom. **Setiap siswa tetap hanya punya satu report per kelas.**

- Setiap baris menampilkan teks kecil "Terakhir diubah oleh {nama tutor}, {tanggal jam}".
- Kalau dua tutor menyimpan sel yang sama, yang tersimpan terakhir yang dipakai. Saat menyimpan, server mengirim balik nilai terbaru satu baris itu, dan tabel memperbaruinya. Kalau nilainya ternyata diubah orang lain sejak halaman dimuat, sel itu disorot kuning sebentar.
- Komentar afektif hanya satu per siswa. Report menampilkan nama tutor yang terakhir menyimpan komentar (`comment_by`).

### 7.6 Rilis dan tampilan di akun siswa

**Rilis (langsung, tanpa persetujuan admin)**

- Tombol "Rilis report" membuka dialog: "{X} report lengkap akan dirilis. {Y} belum lengkap dan tidak ikut dirilis: {nama-nama}." Setelah dikonfirmasi, status menjadi `released` dan `released_at` diisi. Siswa yang dicentang sertifikatnya mendapat nomor sertifikat.
- Tombol yang sama bisa diklik lagi nanti untuk merilis baris yang baru lengkap.
- Setelah rilis, report masih bisa diedit. Perubahan langsung terlihat oleh siswa, dan report menampilkan "Terakhir diperbarui: {tanggal}".
- Kalau centang sertifikat dihapus setelah rilis, sertifikat disembunyikan dari siswa, tapi nomornya tetap tercatat dan tidak dipakai ulang.

**Tampilan siswa: menu "Report & Sertifikat"**

- Daftar kartu, satu per kelas yang report-nya sudah dirilis, diurutkan dari yang terbaru. Isi kartu: program, kelas, periode, dan tanggal rilis.
- **Halaman report:**
  1. Header: logo, judul "Student Progress Report", nama siswa, program, kelas, periode, dan nama tutor.
  2. **Cognitive:** tabel Parameter | Score | Level | What it means, ditambah baris Overall (rata-rata + level).
  3. **Affective:** komentar tutor beserta nama tutor yang mengisinya.
  4. **Attendance:** "18 / 20 sessions (90%)" dengan progress bar `--brand-green`.
  5. Tombol "Unduh PDF" dan "Lihat sertifikat" (kalau sertifikat diterbitkan).
- **Halaman sertifikat:** sertifikat dirender penuh dan responsif (diskalakan sesuai lebar layar), dengan tombol "Unduh PDF".

### 7.7 PDF dan cetak (dibuat di browser)

PDF dibuat lewat print dialog browser (`window.print()` → "Save as PDF"). Server tidak perlu bekerja, jadi tidak membebani CPU InfinityFree.

- Saat tombol "Unduh PDF" diklik, tampilkan toast: "Pilih 'Save as PDF' di bagian tujuan printer." Setelah itu panggil `window.print()`.
- **Report:** `@page { size: A4 portrait; margin: 15mm; }`. Sembunyikan navbar, tombol, dan footer aplikasi. Tabel tidak boleh terpotong di tengah baris (`break-inside: avoid`).
- **Sertifikat:** `@page { size: A4 landscape; margin: 0; }`. Gambar latar dipasang sebagai elemen `<img>`, **bukan** CSS `background-image`, karena browser tidak mencetak background secara default.
- **Cetak massal (tutor/admin):** di tab Report kelas, ada tombol "Cetak semua report" dan "Cetak semua sertifikat". Masing-masing membuka satu halaman berisi semua report yang sudah dirilis (atau semua sertifikat yang diterbitkan), dipisah dengan `break-after: page`. Report dan sertifikat dicetak terpisah karena orientasi kertasnya berbeda.
- Tes wajib: hasil cetak di Chrome dan Edge terbaru tepat 1 halaman per report (untuk maksimal 12 parameter dan komentar 1500 karakter) dan 1 halaman per sertifikat.

## 8. Model data

Semua tabel memakai InnoDB, `utf8mb4`, primary key `id INT UNSIGNED AUTO_INCREMENT` (kecuali disebut lain), serta `created_at` / `updated_at` `DATETIME` di tabel yang datanya bisa diedit. Kolom bertanda *JSON* bertipe `TEXT`. Semua waktu disimpan dalam zona **Asia/Jakarta** (`date_default_timezone_set` dan `SET time_zone = '+07:00'` di setiap koneksi). Tabel ini adalah **batas maksimal**: jangan menambah tabel atau kolom tanpa izin.

```
users            id, name, username UNIQUE, password_hash, role ENUM('admin','tutor','student'),
                 must_change_password TINYINT, is_active TINYINT, last_login_at
login_attempts   id, username, ip, attempted_at                      INDEX(username, attempted_at)
settings         key VARCHAR PK, value TEXT                           -- logo_path, org_name='Just Speak'

programs         id, name, code UNIQUE, certificate_text, is_active
classes          id, program_id FK, name, period_start DATE, period_end DATE, total_sessions
class_tutors     class_id, user_id                                    PK(class_id, user_id)
class_students   class_id, user_id                                    PK(class_id, user_id)

skill_tags       id, name UNIQUE
passages         id, type ENUM('reading','listening'), title NULL, body_text NULL,
                 drive_file_id NULL, transcript NULL, created_by FK users
questions        id, passage_id NULL FK, type ENUM('mc','fill'), prompt TEXT,
                 options JSON NULL,            -- ["opsi A","opsi B",...] untuk mc
                 correct_option TINYINT NULL,  -- index 0-based untuk mc
                 accepted_answers JSON NULL,   -- ["colour","color"] untuk fill
                 explanation TEXT, points TINYINT DEFAULT 1, is_archived TINYINT, created_by FK users
question_skill_tags  question_id, skill_tag_id                         PK(question_id, skill_tag_id)

tests            id, title, description, mode ENUM('normal','toefl'),
                 timer_policy ENUM('off','student_choice','always_on'), time_limit_minutes NULL,
                 show_review TINYINT DEFAULT 1, max_attempts NULL, visibility ENUM('classes','all'),
                 status ENUM('draft','published'), created_by FK users
test_classes     test_id, class_id                                    PK(test_id, class_id)
test_sections    id, test_id FK, position, section_type ENUM('general','listening','structure','reading'),
                 title, time_limit_minutes NULL                       -- dipakai mode toefl
section_questions section_id, question_id, position                   PK(section_id, question_id)

attempts         id, test_id FK, user_id FK, kind ENUM('full','retry'), parent_attempt_id NULL FK,
                 is_timed TINYINT, status ENUM('in_progress','submitted'),
                 current_section_position NULL, deadline_at DATETIME NULL,   -- deadline test (normal) atau section aktif (toefl)
                 started_at, submitted_at NULL, duration_seconds NULL,
                 score_normal TINYINT NULL, score_toefl SMALLINT NULL,
                 section_scores JSON NULL,   -- [{"section_id":1,"n":50,"raw":38,"raw_eq":38,"scaled":54}]
                 correct_count, wrong_count, unanswered_count
                 INDEX(user_id, status), INDEX(test_id)
attempt_answers  attempt_id, question_id, section_id, position, selected_option NULL, answer_text NULL,
                 is_flagged TINYINT, is_correct TINYINT NULL, correct_snapshot TEXT NULL, answered_at NULL
                 PK(attempt_id, question_id)
                 -- baris dibuat untuk SEMUA soal saat attempt dimulai = daftar & urutan soal attempt itu
toefl_conversion section_type, raw, scaled                            PK(section_type, raw)

cognitive_params            id, program_id FK, name, description NULL, position, is_active
cognitive_param_skill_tags  param_id, skill_tag_id                    PK(param_id, skill_tag_id)
score_bands      id, min_score, max_score, label, meaning
certificate_design  id (selalu 1), background_path NULL, fields JSON  -- {"student_name":{"visible":1,"x":50,"y":45,"size":40,"weight":700,"color":"#0F2E27","align":"center","max_width":80}, ...}
certificate_sequences  program_id, year, last_number                PK(program_id, year)

reports          id, class_id FK, student_id FK users, attended_sessions NULL, affective_comment NULL,
                 comment_by FK users NULL, issue_certificate TINYINT DEFAULT 0, certificate_number NULL UNIQUE,
                 status ENUM('draft','released'), released_at NULL, edited_after_release_at NULL,
                 updated_by FK users
                 UNIQUE(class_id, student_id)
report_scores    report_id, param_id, score TINYINT,
                 param_name, band_label, band_meaning                 -- snapshot, lihat 10.5
                 PK(report_id, param_id)
```

## 9. Halaman per peran

Ini daftar lengkap halaman. **Jangan buat halaman di luar daftar ini.** Setelah login, setiap peran langsung diarahkan ke Beranda-nya.

**Umum**

| Halaman | Isi |
| --- | --- |
| Login | Logo, username, password, tombol Masuk. Pesan error umum: "Username atau password salah." |
| Ganti password | Wajib muncul untuk akun dengan password sementara. Juga bisa dibuka dari menu profil |

**Siswa** (navigasi: Beranda, Test, Perkembangan, Report & Sertifikat)

| Halaman | Isi |
| --- | --- |
| Beranda | Attempt yang belum selesai (tombol Lanjutkan), kartu "Latihan berikutnya" (6.10), 3 hasil terakhir, dan report baru (kalau ada) |
| Test | Kartu test yang bisa diakses: judul, mode, jumlah soal, waktu, skor terbaik, sisa attempt. Filter: semua / belum dikerjakan / sudah dikerjakan |
| Mulai test | Lihat 6.7 langkah 1 |
| Pengerjaan | Lihat 6.7 langkah 2 |
| Hasil + pembahasan | Lihat 6.8 |
| Perkembangan | Lihat 6.10 |
| Report & Sertifikat | Daftar, halaman report, dan halaman sertifikat (7.6) |

**Tutor** (navigasi: Beranda, Kelas, Bank Soal, Test)

| Halaman | Isi |
| --- | --- |
| Beranda | Kelas yang diajar, masing-masing dengan jumlah siswa dan jumlah report yang belum lengkap |
| Kelas → detail | Tab: **Siswa** (daftar), **Perkembangan** (6.10), **Report** (7.5–7.7) |
| Bank Soal | Daftar soal dengan filter teks, tipe, skill tag, pembuat, dan passage. Tombol "Soal baru" dan "Passage baru" |
| Editor soal / passage | Form + pratinjau (6.2–6.4) |
| Test | Daftar test buatan sendiri + test untuk kelasnya. Status draft/published |
| Builder test | Pengaturan (6.5), section, pemilihan soal, pemeriksaan sebelum publish |
| Hasil test | Untuk satu test: tabel siswa, skor terbaik, jumlah attempt, tanggal. Klik untuk membuka hasil attempt |

**Admin** (navigasi: semua menu Tutor, ditambah Pengguna, Program, Pengaturan)

| Halaman | Isi |
| --- | --- |
| Pengguna | Daftar dengan filter peran, tambah satu akun, reset password, nonaktifkan |
| Program | Daftar program + editor (7.1) + parameter kognitif program itu (7.2) |
| Kelas & penempatan | Dua tabel ala spreadsheet: Daftar Kelas dan Daftar Siswa per Kelas (7.1). Detail kelas sama dengan tutor, dan admin melihat semua kelas |
| Pengaturan → Umum | Unggah logo |
| Pengaturan → What it means | Editor rentang nilai (7.3) |
| Pengaturan → Desain sertifikat | Editor sertifikat (7.4) |
| Pengaturan → Konversi TOEFL | Tabel raw → scaled untuk 3 section, bisa diedit langsung dan ditempel dari spreadsheet |
| Pengaturan → Skill tag | Ganti nama dan gabungkan tag (6.1) |

**State kosong wajib ada** di setiap daftar, berisi satu kalimat penjelasan dan tombol aksi utama. Contoh: "Belum ada soal. Buat soal pertama."

## 10. Aturan bisnis & edge case

### 10.1 Akses test

- Siswa melihat test kalau: status `published` **dan** (visibilitas `all` **atau** siswa ada di salah satu kelas yang dipilih test).
- Kalau siswa dikeluarkan dari kelas, test kelas itu hilang dari daftarnya. Attempt yang sudah selesai tetap ada di riwayat dan analitiknya.
- Batas attempt menghitung attempt `full` saja, termasuk yang sedang berjalan.
- Kalau test diubah ke `draft` saat ada attempt yang sedang berjalan, siswa tetap bisa menyelesaikan dan submit attempt itu.

### 10.2 Attempt yang lewat waktu

- Fungsi `finalize_expired_attempts()` menilai dan menutup attempt `in_progress` yang `deadline_at`-nya sudah lewat lebih dari 10 detik. Untuk TOEFL, section aktif dikunci, lalu section berikutnya dimulai dengan deadline baru dari waktu sekarang. Kalau ternyata section terakhir, attempt di-submit.
- Fungsi ini dipanggil: (a) setiap halaman siswa dimuat, untuk attempt milik siswa itu, dan (b) setiap halaman hasil test atau tab Perkembangan dibuka tutor/admin, untuk attempt dalam cakupan halaman itu.
- **Catatan TOEFL:** kalau siswa pergi di tengah section 1 dan kembali 3 jam kemudian, section 2 dan 3 tidak boleh dianggap otomatis habis waktunya. Section berikutnya mulai saat siswa kembali. Ini disengaja, karena tidak ada cron.
- Submit harus idempoten: `SELECT ... FOR UPDATE` pada attempt di dalam transaksi. Kalau status sudah `submitted`, kembalikan hasil yang sudah ada tanpa menilai ulang.
- Kalau attempt dibuka di dua tab, jawaban terakhir yang masuk ke server yang dipakai. Tab lain menampilkan "Attempt ini sudah di-submit" kalau attempt-nya sudah ditutup.

### 10.3 Mengubah test yang sudah dipakai

- Mode test tidak bisa diubah setelah ada attempt.
- Menambah, menghapus, atau mengurutkan ulang soal hanya berlaku untuk attempt baru, karena daftar soal setiap attempt sudah tercatat di `attempt_answers` saat attempt dimulai.
- Test yang punya attempt tidak bisa dihapus, hanya diubah ke `draft`.

### 10.4 Mengedit soal yang sudah dipakai

- Teks soal, pembahasan, dan jawaban yang diterima boleh diedit. Attempt yang sudah dinilai **tidak dinilai ulang**: `is_correct` dan `correct_snapshot` tetap seperti saat dinilai.
- Tipe soal (`mc` / `fill`) tidak bisa diubah kalau soal pernah dipakai di attempt.
- Soal yang pernah dipakai tidak bisa dihapus, hanya diarsipkan. Soal arsip tidak muncul di bank soal dan tidak bisa ditambahkan ke test baru, tapi tetap tampil di pembahasan attempt lama.
- Saat mengedit soal yang sudah dipakai, tampilkan peringatan: "Soal ini sudah dikerjakan {n} kali. Perubahan tidak mengubah nilai yang sudah ada."

### 10.5 Snapshot report

- Setiap kali nilai parameter disimpan, `param_name`, `band_label`, dan `band_meaning` ikut disimpan di `report_scores`. Report yang sudah ada tidak berubah kalau admin mengganti nama parameter atau mengedit "what it means". Perubahan itu baru berlaku saat nilai di report itu disimpan ulang.
- Nama program, nama kelas, dan periode di report/sertifikat diambil dari data saat ini (tidak di-snapshot), karena jarang berubah. Nama siswa juga diambil dari data saat ini, supaya salah ketik nama bisa dikoreksi.

### 10.6 Batas input

| Data | Batas |
| --- | --- |
| Teks soal | 5.000 karakter |
| Opsi pilihan ganda | 500 karakter per opsi |
| Jawaban isian siswa | 200 karakter |
| Pembahasan | 10–3.000 karakter |
| Teks passage | 10.000 karakter |
| Komentar afektif | 20–1.500 karakter |
| Daftar (soal, test, pengguna, attempt) | 25 baris per halaman, dengan pagination |

### 10.7 Error dan logging

- Di `config.php` ada `APP_DEBUG` (default `false`). Kalau `false`, `display_errors = 0` dan error dicatat ke `error_log`.
- Halaman error menampilkan pesan ramah dan tombol kembali, tanpa detail teknis.
- Request AJAX yang gagal mengembalikan JSON `{"ok":false,"error":"pesan untuk pengguna"}` dengan HTTP status yang sesuai (400, 403, 404, 409, 422, 500).

### 10.8 Instalasi dan deploy ke InfinityFree

Tulis langkah ini juga di `README.md` dalam Bahasa Indonesia yang mudah diikuti orang non-teknis:

1. Buat akun dan website di InfinityFree, lalu aktifkan SSL gratis di panel.
2. Buat database MySQL di panel, lalu impor `install/schema.sql` lewat phpMyAdmin. File ini berisi semua tabel, rentang nilai bawaan (7.3), dan tabel konversi TOEFL bawaan (6.6).
3. Salin `app/config.sample.php` menjadi `app/config.php`, lalu isi kredensial database.
4. Unggah semua isi folder `htdocs/` lewat FTP (FileZilla) atau File Manager.
5. Buka `https://{domain}/install/setup.php` untuk membuat akun admin pertama. File ini **menolak berjalan** kalau sudah ada akun admin.
6. Hapus folder `install/` dari server.

## 11. Urutan pengerjaan & acceptance criteria

Kerjakan berurutan. Di akhir setiap milestone, laporkan ke pemilik proyek: apa yang selesai, cara mengeceknya, dan apa yang dilewati beserta risikonya (format ponytail).

### M0: Fondasi

- [ ] Ketiga skill (2.1) terinstal dan aktif
- [ ] Struktur folder sesuai 3.3, `schema.sql` lengkap sesuai bagian 8, termasuk data bawaan
- [ ] `setup.php` membuat admin pertama dan menolak berjalan kalau admin sudah ada
- [ ] Login, logout, ganti password, dan pembatasan 5 percobaan gagal per 15 menit berjalan
- [ ] Layout dasar (navbar per peran, skip link, footer) memakai semua token di 5.1–5.4
- [ ] Halaman contoh komponen di `?r=dev/components` (hanya muncul kalau `APP_DEBUG=true`) menampilkan tombol, input, card, badge, modal, dan toast untuk dicek dengan `/unslop`

### M1: Pengguna, program, kelas

- [ ] Admin bisa membuat akun, menonaktifkan akun, dan mereset password
- [ ] CRUD program
- [ ] Tabel Daftar Kelas dan Daftar Siswa per Kelas: tempel dari spreadsheet, tombol Periksa dengan pesan per baris, Simpan dalam satu transaksi, akun siswa baru otomatis dibuat beserta CSV password sementara (7.1)
- [ ] Uji: tempel 3 kelas + 60 baris siswa (termasuk 1 kode program salah dan 1 username tutor salah) → 2 baris ditandai, sisanya tersimpan setelah diperbaiki
- [ ] Komponen tabel spreadsheet dibuat sebagai satu modul JS yang nanti dipakai ulang di tabel isian report (M6)
- [ ] Tutor hanya bisa melihat kelasnya sendiri (dicek dengan mengganti ID di URL → harus 403)

### M2: Bank soal

- [ ] CRUD soal `mc` dan `fill`, passage reading dan listening, serta skill tag dengan autocomplete
- [ ] Pratinjau format 6.2 berjalan, termasuk `[u:A]...[/u]`
- [ ] Ketiga format link Drive di 6.4 dikenali, link yang tidak valid ditolak
- [ ] Self-check `grading.php` lulus untuk semua contoh di 6.3

### M3: Test, pengerjaan, penilaian

- [ ] Builder test mode Normal dan TOEFL, dengan pemeriksaan sebelum publish
- [ ] Pengerjaan: simpan otomatis, tandai ragu-ragu, navigasi keyboard, timer dari server
- [ ] Menutup browser lalu kembali setelah waktu habis → attempt otomatis di-submit dengan jawaban tersimpan
- [ ] Skor Normal dan TOEFL sesuai rumus 6.8 dan 6.6 (cek manual dengan minimal 3 kasus, termasuk jumlah soal TOEFL tidak standar)
- [ ] Kunci jawaban tidak muncul di source HTML atau response AJAX sebelum submit
- [ ] Halaman hasil, pembahasan, dan "Ulangi soal yang salah" berjalan sesuai 6.8–6.9

### M4: Analitik

- [ ] Halaman Perkembangan siswa: tren dua tab, bar skill, dan latihan berikutnya, sesuai 6.10
- [ ] Attempt retry tidak memengaruhi tren dan statistik skill
- [ ] Tab Perkembangan kelas untuk tutor

### M5: Pengaturan report & sertifikat

- [ ] Parameter kognitif per program dengan hubungan ke skill tag
- [ ] Editor "what it means" dengan validasi 0–100 tanpa celah atau tumpang tindih
- [ ] Editor sertifikat: unggah latar, geser field, nama panjang mengecil otomatis
- [ ] Unggah logo menggantikan wordmark di semua tempat (5.5)

### M6: Tabel isian, rilis, tampilan siswa, cetak

- [ ] Tabel isian dengan keyboard ala spreadsheet, tempel dari Excel/Google Sheets, dan simpan otomatis per sel
- [ ] Panel komentar dengan ringkasan siswa dan tombol siswa sebelumnya/berikutnya
- [ ] Rilis hanya baris yang lengkap, nomor sertifikat dibuat sesuai format dan tidak pernah dipakai ulang
- [ ] Siswa melihat report dan sertifikat di akunnya, edit setelah rilis langsung terlihat
- [ ] Cetak satu dan cetak massal tepat 1 halaman per dokumen di Chrome dan Edge (7.7)
- [ ] **Uji waktu:** mengisi lengkap 20 siswa × 5 parameter lewat tempel + 20 komentar bisa selesai dalam waktu kurang dari 30 menit

### M7: QA dan deploy

- [ ] Semua halaman lolos definisi selesai (2.3) dan `/unslop`
- [ ] Deploy ke InfinityFree mengikuti 10.8, lalu uji ulang alur utama di server sungguhan
- [ ] `README.md` lengkap dalam Bahasa Indonesia

### Aset dari pemilik proyek

Semua keputusan produk sudah final. **Tidak ada pertanyaan terbuka.** Aset yang ada di folder proyek:

| File | Lokasi | Keterangan |
| --- | --- | --- |
| Logo | `htdocs/assets/brand/logo.svg` atau `logo.png` | Diletakkan pemilik proyek. Kalau belum ada saat dikerjakan, pakai wordmark (5.5) dan jangan menunggu |
| Latar sertifikat | `htdocs/assets/brand/certificate-bg.png` + `certificate-bg.svg` | Final, jangan diubah (7.4). \`certificate-preview.png\` di folder yang sama adalah acuan hasil akhirnya |
| Tabel konversi TOEFL ITP | Bagian 6.6 | Final, masukkan ke `schema.sql` |
| Rentang "what it means" | Bagian 7.3 | Final sebagai isi bawaan, masukkan ke `schema.sql` |
| Format nomor sertifikat | Bagian 7.4 | Final |
