# PLAN-SISTEM-GOOGLE-LOGIN: Kepatuhan Login Google dan Halaman Legal

**Status Pengerjaan:** Siap Dikerjakan
**Work:** SYS-GOOGLE-LOGIN
**PIC:** Yeski
**Menu:** Sistem / Login dan Halaman Legal
**Branch:** feature/div-sys
**Terakhir diperbarui:** 2026-12-14

## Tujuan & Hasil Akhir

Login Google tetap dipakai karyawan, Privacy Policy dan Syarat & Ketentuan
lengkap, serta tombol hapus akun mandiri untuk user yang masuk lewat Google
tanpa harus tahu password acak. Halaman depan publik dihapus atas permintaan
user, jadi tamu yang membuka aplikasi langsung melihat halaman login.

## Ruang Lingkup

- Halaman depan publik dihapus; route `/` kembali menampilkan halaman login
  untuk tamu. User yang sudah login tetap langsung diarahkan ke dashboard.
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

1. Hapus halaman depan publik dan kembalikan route `/` ke halaman login.
2. Lengkapi Privacy Policy dan Syarat & Ketentuan.
3. Pasang link legal di halaman login dan profil.
4. Tambah alur hapus akun Google dengan konfirmasi email.
5. Tambah test link legal dan hapus akun Google.

## Verifikasi

- [x] Tamu yang membuka `/` langsung melihat halaman login.
- [x] User yang sudah login tetap diarahkan ke dashboard dari `/`.
- [x] Privacy Policy memuat data Google, Limited Use, dan kontak.
- [x] Link legal tersedia di login dan profil.
- [x] User Google bisa menghapus akun dengan email yang benar.
- [x] Email yang salah dan akun yang dilindungi ditolak.
- [x] Test terkait lulus.
- [ ] Dicek user di layar dan status papan `Cek User`.

## Dependensi

- Karena halaman depan publik dihapus, syarat Google "homepage tidak boleh hanya
  halaman login" belum terpenuhi. Jika nanti butuh verifikasi brand Google,
  siapkan halaman publik terpisah (misalnya `/about`).
- Pemilik project Google Cloud perlu mengisi URL berikut di OAuth consent
  screen: privacy policy `https://app.3dy-group.com/privacy-policy` dan terms
  `https://app.3dy-group.com/terms-of-service`.
- Tidak ada perubahan database atau permission baru.
