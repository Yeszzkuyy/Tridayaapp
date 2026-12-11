# PLAN-SISTEM-GOOGLE-LOGIN: Kepatuhan Login Google dan Halaman Legal

**Status Pengerjaan:** Siap Dikerjakan
**Work:** SYS-GOOGLE-LOGIN
**PIC:** Yeski
**Menu:** Sistem / Login dan Halaman Legal
**Branch:** feature/div-sys
**Terakhir diperbarui:** 2026-12-11

## Tujuan & Hasil Akhir

Login Google tetap dipakai karyawan, tetapi aplikasi punya halaman depan publik
yang menjelaskan 3DY App, Privacy Policy dan Syarat & Ketentuan yang lengkap,
serta tombol hapus akun mandiri untuk user yang masuk lewat Google tanpa harus
tahu password acak.

## Ruang Lingkup

- Halaman depan publik di `/` untuk tamu; user yang sudah login tetap langsung
  diarahkan ke dashboard.
- Privacy Policy dilengkapi data Google, masa simpan, cara menghapus data,
  kontak, dan pernyataan Limited Use.
- Syarat & Ketentuan dirapikan dan ditautkan ke Privacy Policy.
- Link Privacy Policy dan Syarat & Ketentuan dipasang di halaman login dan
  profil.
- User dengan `google_id` dapat menghapus akun dengan mengetik email sebagai
  konfirmasi, tanpa password.
- Akun yang dilindungi (domain `@tridayaapp.com` dan super-admin terakhir) tetap
  tidak bisa dihapus sendiri.
- Tidak mengubah setelan Google Cloud Console, tidak menambah batas domain, dan
  tidak memakai mode Internal (diputuskan user).

## Langkah Pengerjaan

1. Buat halaman depan publik dan arahkan route `/` ke halaman itu untuk tamu.
2. Lengkapi Privacy Policy dan Syarat & Ketentuan.
3. Pasang link legal di halaman login dan profil.
4. Tambah alur hapus akun Google dengan konfirmasi email.
5. Tambah test halaman publik, link legal, dan hapus akun Google.

## Verifikasi

- [x] Tamu melihat halaman depan publik, bukan langsung halaman login.
- [x] User yang sudah login tetap diarahkan ke dashboard dari `/`.
- [x] Privacy Policy memuat data Google, Limited Use, dan kontak.
- [x] Link legal tersedia di login dan profil.
- [x] User Google bisa menghapus akun dengan email yang benar.
- [x] Email yang salah dan akun yang dilindungi ditolak.
- [x] Test terkait lulus (31 test).
- [ ] Dicek user di layar dan status papan `Cek User`.

## Dependensi

- Pemilik project Google Cloud perlu mengisi URL berikut di OAuth consent
  screen: homepage `https://app.3dy-group.com/`, privacy policy
  `https://app.3dy-group.com/privacy-policy`, dan terms
  `https://app.3dy-group.com/terms-of-service`.
- Tidak ada perubahan database atau permission baru.
