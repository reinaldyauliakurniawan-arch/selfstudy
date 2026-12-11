# Manual Book Just Speak LMS

Panduan singkat untuk tiga peran: **Siswa**, **Tutor**, dan **Admin**. Tampilan aplikasi berbahasa Inggris, jadi nama tombol dan menu di panduan ini ditulis persis seperti di layar (dicetak **tebal**).

**Daftar isi**

- [Untuk semua peran](#untuk-semua-peran)
- [Siswa](#siswa)
- [Tutor](#tutor)
- [Admin](#admin)
- [Pertanyaan umum](#pertanyaan-umum)

---

## Untuk semua peran

### Masuk pertama kali

1. Buka alamat aplikasi, isi **Username** dan **Password** yang diberikan admin, lalu klik **Log in**.
2. Password pertama adalah password sementara. Aplikasi langsung meminta password baru: isi **New password** (minimal 8 karakter) dan **Confirm new password**, lalu klik **Save password**.
3. Setelah itu kamu masuk ke halaman **Home**.

### Ganti password atau keluar

Klik ikon orang di kanan atas, lalu pilih **Change password** atau **Log out**.

### Lupa password

Aplikasi tidak bisa mengirim email. Hubungi admin dan minta **Reset password**. Admin akan memberi password sementara baru, dan kamu diminta membuat password baru saat login berikutnya.

### Di HP

Semua halaman bisa dipakai di HP. Menu ada di tombol **Menu** di kanan atas.

---

## Siswa

Menu siswa: **Home**, **Tests**, **My Progress**, **Reports & Certificates**.

### Mengerjakan test

1. Buka **Tests**. Gunakan filter **All**, **Not done yet**, atau **Done**.
2. Klik kartu test. Halaman awal menampilkan jumlah soal, waktu, dan sisa kesempatan (attempt).
3. Kalau tersedia, pilih cara mengerjakan:
   - **Practice mode**: tanpa timer, boleh ditinggal dan dilanjutkan kapan saja.
   - **Timed mode**: dengan timer, seperti ujian sungguhan. Timer tetap berjalan walau halaman ditutup atau ditinggal lewat **Save & exit**, dan saat waktu habis jawaban dikirim otomatis. Kalau mau mengerjakan dengan jeda, pilih **Practice mode**.
4. Klik **Start**.

**Saat mengerjakan**

- Pilih jawaban dengan mengklik opsinya. Jawaban tersimpan otomatis (muncul tulisan **Saved**).
- Pindah soal dengan **Previous** / **Next** di bar bawah, atau klik nomor soal di panel **Questions** di kiri. Bar bawah juga menunjukkan berapa soal yang sudah dijawab.
- Untuk lompat ke section lain (Listening, Structure, Reading), klik nama section di bar atas.
- Ragu? Klik **Flag for review**. Nomor soal itu akan diberi tanda bendera.
- Di laptop bisa pakai keyboard: panah kiri/kanan untuk pindah soal, huruf A–E untuk memilih opsi.
- Kalau koneksi putus atau halaman tertutup, buka lagi test-nya. Jawaban dan posisi soal terakhir masih ada.
- Soal bacaan (reading) menampilkan teks di samping soal. Di HP, pindah antara bacaan dan soal lewat tab.
- Soal listening memakai pemutar audio dari Google Drive. Klik **Hide** di kartu audio untuk mengecilkannya. Audio tetap berbunyi selama disembunyikan.
- Supaya layar lebih lega, panel **Questions** bisa disembunyikan dengan tombol **Hide**. Bar atas juga bisa disembunyikan dengan tombol panah di kanan atas. Timer, nomor soal, dan **Submit** tetap terlihat. Pilihan ini diingat browser sampai diubah lagi.

**Mengirim jawaban**

Klik **Submit** di atas. Aplikasi menyebutkan berapa soal belum dijawab dan berapa yang di-flag. Soal kosong dihitung salah.

### Melihat hasil dan pembahasan

Setelah submit, kamu langsung melihat:

- Skor, jumlah benar, salah, kosong, dan waktu yang dipakai.
- **Skills in this test**: akurasi per skill (misalnya Structure, Inference).
- **Explanation**: jawabanmu, kunci jawaban, dan pembahasan setiap soal. Pakai filter **Wrong**, **Correct**, atau **Not answered**.

Kalau tutor mematikan pembahasan (misalnya saat tryout), kamu hanya melihat skor.

### Mengulang soal yang salah

Di halaman hasil, klik **Retry wrong answers**. Hanya soal yang salah atau kosong yang muncul, tanpa timer, dan tidak memakai jatah attempt. Hasil retry tidak masuk ke skor perkembangan.

### My Progress

- Jumlah test selesai, skor terakhir, dan rata-rata 5 test terakhir.
- **Score trend**: grafik skor dari waktu ke waktu (tab **Normal** untuk skor 0–100, **TOEFL ITP** untuk skor 310–677). Grafik muncul setelah minimal 2 test.
- **Skill strengths and weaknesses**: akurasi per skill selama 90 hari terakhir. Skill dengan kurang dari 10 soal ditaruh paling bawah.
- **Practice next**: saran skill yang perlu dilatih (muncul setelah minimal 10 soal per skill).

### Report & sertifikat

1. Buka **Reports & Certificates**. Setiap kelas yang report-nya sudah dirilis tutor muncul sebagai kartu.
2. Klik kartu untuk melihat report: nilai per parameter beserta artinya (**What it means**), komentar tutor, dan kehadiran.
3. Klik **View certificate** kalau kamu mendapat sertifikat.
4. Untuk menyimpan PDF, klik **Download PDF**, lalu di jendela cetak pilih **Save as PDF**. Paling bagus di Chrome atau Edge.

---

## Tutor

Menu tutor: **Home**, **Classes**, **Question Bank**, **Tests**.

Tutor hanya melihat kelas yang dia ajar. Akun tutor dan kelas dibuat oleh admin.

### Home

Daftar kelas yang kamu ajar, jumlah siswa, dan berapa report yang belum lengkap.

### Bank soal (Question Bank)

Semua tutor bisa memakai semua soal. Kamu hanya bisa mengedit soal buatanmu sendiri.

**Membuat soal** (**New question**)

- Tipe **Multiple choice**: 2–5 opsi, tepat satu jawaban benar.
- Tipe **Fill in the blank**: teks soal harus memuat `___` (tiga garis bawah) sebagai tempat isian. Bisa diisi beberapa jawaban yang diterima, misalnya `colour` dan `color`. Huruf besar/kecil dan titik di akhir diabaikan, tetapi ejaan harus tepat.
- Wajib diisi: teks soal, kunci jawaban, pembahasan (minimal 10 karakter), dan minimal satu skill tag.

**Format teks**

| Tulis | Hasil |
| --- | --- |
| `**teks**` | **tebal** |
| `*teks*` | *miring* |
| `___` | kotak isian kosong |
| `[u:A]teks[/u]` | teks bergaris bawah dengan huruf A (untuk soal Written Expression TOEFL) |

Pratinjau tampil langsung di samping form.

**Passage** (**New passage**)

- **Reading**: teks bacaan. Nomor baris otomatis muncul setiap 5 baris, jadi soal seperti "line 12" bisa dirujuk.
- **Listening**: tempel link Google Drive file audio. Pastikan file di Drive diatur ke **Anyone with the link**. Transkrip (opsional) hanya tampil di halaman pembahasan.
- Soal yang memakai passage selalu ikut bersama passage-nya ke dalam test.

### Membuat test

1. Buka **Tests**, klik **New test** (atau **New TOEFL test** untuk format TOEFL ITP).
2. Isi **Title**, lalu atur:
   - **Timer**: **No timer**, **Student chooses Practice mode or Timed mode**, atau **Always timed**. Kalau timer aktif, isi **Time limit (minutes)**.
   - **Attempt limit**: kosongkan untuk tanpa batas, atau isi 1–20.
   - **Show explanations after submitting**: matikan kalau siswa hanya boleh melihat skor (misalnya tryout). Bisa dinyalakan lagi nanti.
   - **Who can see this test**: centang kelas yang boleh melihat.
3. Klik **Create test**.
4. Di bagian **Sections**, klik **Add questions**. Saring soal dengan **Search**, **Question type**, **Skill tag**, atau **Created by**, centang soal yang dipilih, lalu klik **Add selected**. Urutan soal bisa diubah dengan tombol naik/turun.
5. Klik **Publish**. Kalau masih ada yang kurang (misalnya section kosong atau audio listening belum ada), aplikasi menampilkan daftar yang harus diperbaiki.

Test **TOEFL ITP** wajib punya tepat 3 section (Listening, Structure, Reading) dengan waktu per section, dan skornya dikonversi ke skala 310–677.

Untuk menyembunyikan test lagi, klik **Move to draft**. Siswa yang sudah mulai tetap bisa menyelesaikannya.

### Melihat hasil siswa

Di **Tests**, klik **Results** pada sebuah test: daftar siswa, skor terbaik, jumlah attempt, dan tanggal. Klik baris siswa untuk melihat jawabannya.

Di halaman kelas (**Classes** → pilih kelas) ada tab **Students** untuk daftar siswa dan perkembangan mereka.

### Mengisi report dan sertifikat

1. Buka **Classes** → pilih kelas → tab **Report**.
2. Isi tabel seperti spreadsheet:
   - Satu kolom per parameter (misalnya Grammar, Speaking): angka bulat 0–100. Angka kecil **LMS: 72** di bawahnya adalah akurasi latihan siswa sebagai referensi.
   - **Attendance**: jumlah pertemuan yang dihadiri.
   - **Komentar afektif**: klik selnya untuk membuka panel samping. Tulis 20–1500 karakter. Panel juga menampilkan ringkasan siswa (kehadiran, skor, tren, skill terkuat/terlemah). Pakai tombol siswa sebelumnya/berikutnya untuk menulis berurutan.
   - **Certificate**: centang kalau siswa mendapat sertifikat.
3. Setiap sel tersimpan otomatis. Kamu juga bisa menempel nilai dari Excel/Google Sheets.
4. Keyboard: panah untuk pindah sel, Enter untuk turun, Tab untuk ke kanan, Esc untuk batal.
5. Satu baris **lengkap** kalau semua nilai, kehadiran, dan komentar sudah terisi.
6. Klik **Release reports**. Hanya baris yang lengkap yang dirilis, dan aplikasi menyebutkan siapa yang belum. Tombol ini bisa diklik lagi nanti untuk baris yang baru lengkap.
7. Report yang sudah dirilis masih bisa diedit. Perubahan langsung terlihat oleh siswa.

Untuk mencetak semuanya sekaligus, pakai **Print all reports** dan **Print all certificates**, lalu pilih **Save as PDF** di jendela cetak.

Kalau satu kelas punya beberapa tutor, semua tutor bisa mengisi tabel yang sama. Setiap baris mencatat siapa yang terakhir mengubahnya.

---

## Admin

Admin bisa melakukan semua yang dilakukan tutor untuk semua kelas, ditambah menu **Users**, **Programs**, dan **Settings**. Menu kelas untuk admin bernama **Classes & Enrollment**.

### Urutan setup pertama kali

Kalau belum ada kelas, halaman **Home** menampilkan tiga langkah ini dengan link langsung:

1. Buat program.
2. Tambah akun tutor.
3. Isi tabel enrollment (kelas dan siswa).

### 1. Programs

1. **Programs** → **New program**.
2. Isi **Program name**, **Code** (2–6 huruf kapital, dipakai di nomor sertifikat, misalnya `GE`), dan **Certificate text** (kalimat di sertifikat).
3. Klik **Save**.
4. Di bagian **Cognitive parameters**, isi nama parameter (misalnya Grammar, Reading, Speaking), deskripsi opsional, dan **Linked skill tags** (opsional, untuk menampilkan nilai referensi LMS di tabel report). Minimal 1, maksimal 12 parameter aktif. Klik **Save parameters**.

Parameter yang sudah dipakai di report tidak bisa dihapus, hanya dinonaktifkan.

### 2. Users

- **Add account**: isi **Full name**, **Username** (huruf kecil, angka, titik, atau garis bawah; 3–30 karakter), dan **Role**. Password sementara hanya tampil sekali. Klik **Download CSV** untuk menyimpannya.
- **Reset password**: memberi password sementara baru kepada pengguna yang lupa password. Password pengguna tidak bisa dilihat siapa pun, termasuk admin, karena aplikasi tidak menyimpan password aslinya. Jadi kalau lupa, solusinya selalu reset.
- **Reset all at once**: muncul kalau ada akun yang masih memakai password sementara, misalnya admin lupa menyimpan daftar password setelah input banyak akun. Klik **Filter** dulu kalau hanya ingin role atau nama tertentu. Lalu klik tombolnya, dan semua akun itu mendapat password sementara baru. Akun yang sudah membuat password sendiri dan akun admin yang sedang login tidak ikut direset. Password sementara yang lama langsung tidak berlaku, jadi segera klik **Download CSV**. Satu klik maksimal 150 akun. Kalau lebih, download dulu, lalu klik lagi untuk sisanya.
- **Deactivate**: menonaktifkan akun tanpa menghapus datanya.
- Akun siswa biasanya dibuat otomatis lewat tabel enrollment (langkah 3).

Sebaiknya selalu ada minimal 2 akun admin, supaya admin yang lupa password bisa di-reset oleh admin lain.

### 3. Classes & Enrollment

Buka **Classes & Enrollment** → tab **Enrollment tables**. Ada dua tabel:

- **Class list**: satu baris per kelas. Kolom: nama kelas, kode program, tanggal mulai, tanggal selesai (format `YYYY-MM-DD` atau `DD/MM/YYYY`), total pertemuan, dan username tutor (pisahkan dengan koma kalau lebih dari satu).
- **Students per class**: satu baris per siswa per kelas. Kolom: nama lengkap, username, nama kelas. Username baru otomatis dibuatkan akun siswa.

Cara mengisi:

1. Klik satu sel, lalu tempel (Ctrl+V) data dari Excel/Google Sheets, atau ketik langsung.
2. Klik **Check**. Baris yang bermasalah diberi warna merah dengan penjelasannya di kolom **Problem**.
3. Perbaiki, klik **Check** lagi, lalu **Save**.
4. Password sementara siswa baru tampil sekali. Klik **Download CSV** untuk membagikannya.

Catatan:

- Nama kelas yang sudah ada akan diperbarui, bukan dibuat ulang.
- Menghapus baris siswa berarti mengeluarkan siswa dari kelas itu. Aplikasi meminta konfirmasi dulu.
- Kalau kamu meninggalkan halaman sebelum menyimpan, browser akan bertanya dulu supaya isian tidak hilang.

### Settings

| Tab | Fungsi |
| --- | --- |
| **General** | Mengganti logo |
| **What it means** | Rentang nilai dan artinya (misalnya 90–100 = Excellent). Harus menutupi 0–100 tanpa celah |
| **Certificate design** | Mengganti latar sertifikat dan menggeser posisi teks (mouse atau tombol panah). **Reset to default** mengembalikan posisi awal |
| **TOEFL conversion** | Tabel konversi skor mentah ke skor TOEFL untuk 3 section. Bisa ditempel dari spreadsheet |
| **Skill tags** | Mengganti nama atau menggabungkan skill tag |

### Nomor sertifikat

Format: `JS-{KODE}-{YYMM}-{NNNN}-{XX}`, contoh `JS-GE-2611-0012-SR`. Nomor dibuat sekali saat sertifikat pertama kali dirilis dan tidak pernah berubah, meskipun nama siswa dikoreksi.

---

## Pertanyaan umum

**Siswa tidak melihat test yang sudah saya buat.**
Pastikan statusnya **Published** dan siswa ada di kelas yang dicentang di **Who can see this test** (atau admin mencentang **All students**).

**Test TOEFL tidak bisa dipublish.**
Biasanya karena audio listening belum ada. Tambahkan link Google Drive di passage listening lewat **Question Bank**.

**Audio listening tidak berbunyi.**
File di Google Drive harus diatur ke **Anyone with the link**.

**PDF terpotong atau latar sertifikat tidak muncul.**
Pakai Chrome atau Edge terbaru, lalu pilih **Save as PDF** sebagai tujuan cetak.

**Report siswa tidak bisa dirilis.**
Baris belum lengkap. Semua nilai parameter, kehadiran, dan komentar (minimal 20 karakter) harus terisi.
