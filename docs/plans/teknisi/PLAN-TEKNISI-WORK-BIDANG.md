# PLAN-TEKNISI-WORK-BIDANG: Pisahkan Papan Work per Bidang Teknis

**Status Pengerjaan:** Siap Dikerjakan
**Work:** WORK-BIDANG
**PIC:** Raafi
**Menu:** Teknisi / Work
**Branch:** feature/tek-work-field
**Terakhir diperbarui:** 2026-12-08

## Tujuan & hasil akhir

Teknisi bisa memisahkan daftar pekerjaan di halaman Work sesuai bidang teknis
(Video Conference, IP Phone, UPS, CCTV, Networking, dan bidang lain yang
ditambahkan admin). Setiap pekerjaan membawa satu bidang, bidang tampil di
baris daftar, dan daftar bisa disaring per bidang.

## Ruang lingkup

Dikerjakan:

- Master bidang memakai **Work Type** yang sudah ada di Admin Panel, dengan
  kategori `field` (bidang teknologi) dan `stage` (tahapan seperti Survey,
  Instalasi, POC). Pemilih bidang hanya memakai kategori `field`.
- Request Sales, Survey, Instalasi, dan Request Harga masing-masing punya
  pilihan bidang saat dibuat atau diubah.
- Jadwal manual **tidak** memakai bidang dan tidak tampil sebagai baris di
  papan Work; jadwal hanya ada di kalender Schedule.
- Baris di halaman Work menampilkan label bidang.
- Filter bidang di halaman Work, termasuk filter "Tanpa bidang teknis" untuk
  data lama.
- Seeder bidang awal: Video Conference, IP Phone / VoIP, UPS & Power,
  CCTV & Security, Networking / Firewall.

Tidak dikerjakan:

- Menambah master baru selain Work Type.
- Memisahkan halaman Work menjadi beberapa sub-menu.
- Mengubah aturan alur bisnis lead sampai payment.

## Langkah pengerjaan

1. Tambah kolom bidang (nullable) pada tabel pekerjaan lewat migration.
2. Hubungkan model pekerjaan ke master Work Type.
3. Tambah pilihan bidang di form buat/ubah Survey, Instalasi, Request Sales,
   dan Request Harga (komponen dropdown standar).
4. Tampilkan bidang di papan Work dan sediakan filter per bidang.
5. Test: filter bidang, simpan bidang, dan tolak bidang nonaktif.

## Kriteria selesai

- Halaman Work menampilkan label bidang di tiap baris yang punya bidang.
- Filter bidang menampilkan hanya pekerjaan dengan bidang tersebut.
- Pekerjaan lama tanpa bidang tetap tampil di filter "Tanpa bidang teknis".
- Bidang nonaktif tidak bisa dipilih untuk pekerjaan baru.

## Dependensi

- Admin Panel → Work Type (master bidang).
- Form Survey, Instalasi, Request Sales, dan Request Harga.
