# PLAN-SISTEM-NAMA-AKUN: Nama Profil Tidak Memakai Nama Akun Google

**Status Pengerjaan:** Siap Dikerjakan
**Work:** SYS-NAMA-AKUN
**PIC:** Yeski
**Menu:** Sistem / Akun & Profil
**Branch:** feature/div-sys
**Terakhir diperbarui:** 2026-12-10

## Tujuan & Hasil Akhir

Nama di profil, quotation, BAST, dan dokumen resmi memakai nama asli orang,
bukan nama akun Google seperti "engineer3dy 05". Akun baru dari Google wajib
mengisi nama asli sebelum dipakai, dan nama akun lama diperbaiki.

## Ruang Lingkup

- Halaman "Menunggu Persetujuan" punya isian nama lengkap wajib dengan
  validasi nama orang (huruf, spasi, titik, koma, apostrof, tanda hubung).
- Batas panjang nama dinaikkan dari 16 menjadi 60 karakter di Setting,
  Profil, Pendaftaran, dan panel Admin.
- Nama akun Google yang mengandung angka atau simbol ditolak sampai diperbaiki.
- Akun `engineer3dy.05@gmail.com` diganti menjadi "Agil Nurohman".
- Tidak mengubah format nomor quotation, inisial, atau alur persetujuan role.

## Langkah Pengerjaan

1. Tambah aturan validasi nama orang yang dipakai bersama.
2. Tambah route dan form nama di halaman pending approval.
3. Naikkan batas panjang nama dan pesan bantuannya di semua form.
4. Perbaiki data akun engineer 05.
5. Tambah test untuk positif, negatif, dan akses langsung.

## Verifikasi

- [x] Akun baru Google bisa menyimpan nama asli dari halaman pending.
- [x] Nama dengan angka ditolak di pending, profil, daftar, dan Admin.
- [x] Nama panjang sampai 60 karakter tersimpan.
- [ ] Dicek user di layar dan di-merge ke `main` (status papan `Cek User`).

## Dependensi

- Tidak ada. Modul quotation dan dokumen hanya membaca nama user.
