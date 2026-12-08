# PLAN-TEKNISI-SIZING-MENU: Menu Sizing Terpisah di Bawah Work

**Status Pengerjaan:** Siap Dikerjakan
**Work:** SIZING-MENU
**PIC:** Yeski
**Menu:** Teknisi / Sizing
**Branch:** feature/div-tek
**Terakhir diperbarui:** 2026-12-08

## Tujuan & Hasil Akhir

Sizing menjadi menu sendiri di bawah Work pada sidebar Teknisi. Halaman
Project kembali hanya berisi daftar project, tanpa tab Project | Sizing.

## Ruang Lingkup

Dikerjakan:

- Menu Sizing di sidebar Teknisi, tepat di bawah Work.
- Halaman Sizing tetap memakai daftar, filter, tambah, detail, dan edit yang
  sudah ada.
- Breadcrumb memakai "Teknisi / Sizing".
- Tab Project | Sizing dihapus dari halaman Project dan Sizing.

Tidak dikerjakan:

- Perubahan data, status, atau alur sizing.
- Perubahan hak akses; menu tetap untuk view-technician/manage-technician.
- Perubahan tampilan form dan detail sizing.

## Langkah Pengerjaan

1. Tambah tautan Sizing di sidebar Teknisi setelah Work.
2. Lepaskan penanda aktif Sizing dari menu Project.
3. Hapus section switch Project | Sizing dari kedua halaman.
4. Sesuaikan breadcrumb dan test navigasi.

## Kriteria Selesai

- Teknisi melihat menu Work lalu Sizing di sidebar.
- Halaman Project tidak lagi menampilkan tab Sizing.
- Halaman Sizing bisa dibuka langsung dari sidebar.
- `php artisan test --filter=EngineerWorkBoardTest` lulus.
- User sudah mencoba di layar dan menyatakan sesuai.

## Dependensi

- Tautan alur Sizing di detail Project tetap berjalan.
- Tidak ada perubahan route atau database.
