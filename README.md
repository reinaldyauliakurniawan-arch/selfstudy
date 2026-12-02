# Just Speak LMS

Aplikasi web untuk latihan mandiri siswa (nilai dan pembahasan langsung, analitik per skill) dan untuk tutor membuat report + sertifikat dari satu tabel isian. Dibuat dengan PHP 8.1 + MySQL, tanpa framework, siap dipasang di hosting gratis InfinityFree.

Semua file yang diunggah ke hosting ada di folder `htdocs/`.

**Panduan pemakaian untuk siswa, tutor, dan admin: [docs/MANUAL.md](docs/MANUAL.md).**

## Cara memasang di InfinityFree

1. **Buat akun dan website** di [infinityfree.com](https://www.infinityfree.com). Setelah website jadi, buka panel website, cari menu **SSL Certificates**, lalu aktifkan SSL gratis. Tunggu sampai statusnya aktif (bisa beberapa menit).
2. **Buat database.** Di panel, buka **MySQL Databases**, buat database baru. Catat 4 hal yang ditampilkan: *MySQL Hostname*, *MySQL Database Name*, *MySQL Username*, dan *MySQL Password* (password sama dengan password akun hosting, bisa dilihat di halaman akun).
3. **Impor tabel.** Di daftar database, klik **phpMyAdmin**. Pilih database tadi, klik tab **Import**, pilih file `htdocs/install/schema.sql` dari komputer, lalu klik **Go/Kirim**. File ini sudah berisi semua tabel, rentang nilai "What it means", dan tabel konversi TOEFL.
4. **Isi kredensial database.** Di komputer, salin file `htdocs/app/config.sample.php` menjadi `htdocs/app/config.php`. Buka dengan Notepad, ganti 4 baris berikut dengan data dari langkah 2, lalu simpan:
   ```php
   const DB_HOST = 'sqlXXX.infinityfree.com';
   const DB_NAME = 'if0_XXXXXXX_lms';
   const DB_USER = 'if0_XXXXXXX';
   const DB_PASS = 'password-database';
   ```
   Biarkan `APP_DEBUG = false`.
5. **Unggah file.** Buka **File Manager** di panel (atau pakai FileZilla dengan data FTP dari panel). Masuk ke folder `htdocs` di hosting, lalu unggah **seluruh isi** folder `htdocs/` dari komputer (folder `app`, `assets`, `install`, `uploads`, file `index.php`, dan `.htaccess`). Pastikan file `.htaccess` ikut terunggah (di FileZilla, aktifkan *Server → Force showing hidden files*).
6. **Buat akun admin pertama.** Buka `https://domain-anda/install/setup.php` di browser. Isi nama lengkap, username, dan password (minimal 8 karakter). Halaman ini otomatis menolak berjalan lagi setelah ada admin.
7. **Hapus folder `install/`** dari hosting lewat File Manager. Ini wajib demi keamanan.
8. Buka `https://domain-anda/` dan login dengan akun admin.

## Langkah pertama setelah login (admin)

1. **Programs** → buat program (misalnya General English, kode `GE`), isi teks sertifikat, lalu tambahkan parameter kognitif (misalnya Grammar, Reading, Speaking).
2. **Users** → tambahkan akun tutor. Password sementara tampil sekali, unduh CSV-nya.
3. **Classes & Enrollment → Enrollment tables** → tempel daftar kelas dan daftar siswa dari Excel/Google Sheets, klik **Check**, perbaiki baris yang merah, lalu **Save**. Akun siswa baru dibuat otomatis, dan password sementaranya bisa diunduh sebagai CSV.
4. **Settings** → cek logo, desain sertifikat, rentang "What it means", dan tabel konversi TOEFL.

## Lupa password

Aplikasi tidak bisa mengirim email (InfinityFree memblokir email). Admin membuka **Users**, klik **Reset password** pada akun tersebut, lalu memberikan password sementara yang muncul. Pengguna wajib membuat password baru saat login berikutnya.

Kalau admin lupa password, minta admin lain meresetnya. Karena itu, sebaiknya selalu ada minimal 2 akun admin. Kalau hanya ada satu admin: di phpMyAdmin jalankan `UPDATE users SET is_active = 0, role = 'tutor' WHERE username = 'nama-admin-lama';`, unggah ulang folder `install/`, buka `setup.php` untuk membuat admin baru, lalu hapus lagi folder `install/`.

## Membuat PDF report dan sertifikat

Klik **Download PDF**, lalu di jendela cetak pilih tujuan **Save as PDF**. Untuk hasil terbaik pakai Chrome atau Edge versi terbaru. Report dicetak A4 tegak, sertifikat A4 mendatar.

## Logo dan latar sertifikat

- Logo bawaan: `htdocs/assets/brand/logo.png` (atau `logo.svg`). Bisa diganti di **Settings → General**.
- Latar sertifikat bawaan: `htdocs/assets/brand/certificate-bg.png`. Bisa diganti di **Settings → Certificate design**.

## Untuk pengembang

- Uji fungsi penilaian dan skor: `php -d zend.assertions=1 htdocs/app/lib/grading.php`, `scoring.php`, `drive.php`, `certificate.php`.
- Server lokal: impor `install/schema.sql` ke MySQL lokal, isi `app/config.php`, lalu `php -S 127.0.0.1:8080 -t htdocs`.
- Halaman contoh komponen: `?r=dev/components` (hanya muncul kalau `APP_DEBUG = true`).
- Keputusan teknis dicatat di `DECISIONS.md`.
