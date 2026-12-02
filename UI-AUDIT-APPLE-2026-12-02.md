# UI Audit (Apple HIG + Apple motion): Just Speak LMS, 2 Des 2026

Audit ini memakai sudut pandang skill `apple-look` (Human Interface Guidelines) dan `apple-motion` (WWDC *Designing Fluid Interfaces*). Ini aplikasi web, jadi yang dipakai adalah prinsip dan fondasinya (aksesibilitas, warna, tipografi, gerak, umpan balik). Konvensi khusus iOS/macOS seperti tab bar dan menu bar tidak dipakai.

**Rating: Good.** Aplikasinya tenang dan fungsional, dan ciri khasnya adalah hijau brand yang dipakai hemat. Kontras dan ukuran target sentuh sudah lulus. Kekurangannya ada di rasa gerak: tombol tidak bereaksi saat ditekan, dan dialog serta toast muncul tiba-tiba.

## Angka yang dicek

| Pasangan warna | Rasio | Syarat | Hasil |
|---|---|---|---|
| Teks muted `#4B5563` di `#F0FAF6` | 7.09:1 | 4.5:1 | ✓ |
| Teks putih di tombol `#007A5E` | 5.32:1 | 4.5:1 | ✓ |
| Border input `#6B7280` di putih | 4.83:1 | 3:1 | ✓ |
| Danger `#B91C1C` di `#FDECEC` | 5.66:1 | 4.5:1 | ✓ |
| Warning `#B45309` di `#FFF7E6` | 4.71:1 | 4.5:1 | ✓ |
| Indikator `#00A982` (garis tab/bar) di putih | 3.0:1 | 3:1 (non-teks) | ✓ pas batas |

- Teks terkecil 12px, di atas batas minimum 11pt. Body 16px dengan line-height 1.5.
- Tombol berukuran 44px (default), `.btn-sm` 36px, dan checkbox 20px, semuanya di atas batas minimum 28pt.
- Focus ring 2px hijau ada di semua kontrol. Reduced motion sudah ditangani.

## Temuan dan perbaikan (semua di `htdocs/assets/css/app.css`)

| # | Lensa | Temuan | Perbaikan |
|---|---|---|---|
| A1 · Medium | Motion › Response | Tombol tidak memberi umpan balik saat ditekan. `:active` warnanya sama dengan `:hover`, jadi di HP tidak ada respons sampai halaman berganti. | `.btn:active` diberi `scale(0.97)` dengan transisi 100ms ease-out. |
| A2 · Medium | Motion › Spatial consistency | Dialog dan backdrop muncul tanpa transisi, padahal dialog adalah lapisan modal utama. | Dialog masuk dengan fade, naik 8px, dan scale .97→1 dalam 220ms tanpa overshoot. Backdrop masuk dengan fade. |
| A3 · Low | Motion › Feedback | Toast muncul tiba-tiba di bawah layar. | Toast masuk dengan fade dan naik 8px dalam 200ms. |
| A4 · Medium | Interaction | Efek hover kartu (`translateY(-2px)`) "nyangkut" di layar sentuh setelah di-tap. | Efek hover dibungkus `@media (hover: hover)`. Saat ditekan, kartu mengecil (`scale(.99)`). |
| A5 · Medium | Accessibility › Reduced motion | Mode reduced motion mematikan semua animasi, termasuk fade yang membantu pemahaman. | Di mode reduced motion, dialog dan toast tetap memakai cross-fade 150ms tanpa gerakan. Efek scale saat ditekan dimatikan. |
| A6 · Medium | Accessibility › Increase contrast | Tidak ada respons terhadap `prefers-contrast: more`. Border `#DFE7E4` di putih hanya 1.26:1. | Di mode ini border memakai `#6B7280`, teks muted memakai `#374151`, dan backdrop dialog dibuat lebih gelap. |
| A7 · Low | Accessibility › Controls | Tombol hapus chip tag hanya 24px, di bawah minimum 28pt. | Ukurannya dinaikkan ke 28px. |

## Yang sudah bagus (jangan diubah)

- **Satu warna, satu arti.** Hijau brand dipakai untuk aksi utama dan status benar. Lime hanya untuk badge "new".
- **Tipografi rapi.** Ada satu typeface, dan hierarki dibangun dari ukuran dan berat (30/20/18/16). Tracking negatif hanya dipakai di h1 dan wordmark, sesuai aturan tracking per ukuran.
- **Bayangan konsisten.** Semua bayangan memakai warna ink transparan dengan arah yang sama.
- **Tidak ada blur atau kaca di konten.** Topbar solid, jadi tidak ada masalah keterbacaan.

## Tidak dikerjakan

- **Animasi keluar dialog.** Elemen `<dialog>` native langsung hilang saat `close()`. Animasi keluar butuh JS tambahan atau `@starting-style` dan `transition-behavior`, yang belum didukung merata. Dampaknya kecil.
- **Dark mode.** Aplikasi ini belum punya tema gelap. Itu fitur baru, bukan perbaikan.
- **Gesture, drag, dan pegas.** Tidak ada interaksi drag di aplikasi selain tabel sheet, jadi aturan velocity handoff dan rubber-band tidak relevan.
