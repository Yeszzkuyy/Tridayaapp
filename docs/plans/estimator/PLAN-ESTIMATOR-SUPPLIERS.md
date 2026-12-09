# PLAN-ESTIMATOR-SUPPLIERS: Estimator Kelola Supplier Sendiri

**Status Pengerjaan:** Siap Dikerjakan
**Work:** ESTIMATOR-SUPPLIER
**PIC:** Yeski
**Menu:** Estimator / Suppliers
**Branch:** feature/div-estimator
**Terakhir diperbarui:** 2026-12-08

## Tujuan & hasil akhir

Estimator bisa menambah, mengubah, dan menonaktifkan/mengaktifkan kembali
supplier langsung dari menu Estimator -> Suppliers, tanpa menunggu Admin.
Supplier baru langsung tersedia di pilihan supplier saat mengisi price
request dan price history produk.

## Keputusan user (Interview Me)

1. Akses: **full access** (tambah, ubah, nonaktifkan/aktifkan kembali),
   khusus role Estimator.
2. Notifikasi ke Admin/Purchasing saat supplier berubah: **tidak perlu**.
3. Anti-duplikat: nama supplier yang sudah ada **ditolak** dengan pesan
   jelas.

## Ruang lingkup

- Menu Estimator -> Suppliers: tombol Add Supplier, aksi edit dan
  deactivate per baris (hanya role Estimator).
- Permission baru `manage-suppliers`, hanya untuk role estimator.
- Validasi supplier dipakai bersama Admin & Estimator (satu aturan),
  termasuk penolakan nama ganda.
- Halaman Admin -> Suppliers tidak berubah.

## Yang TIDAK dikerjakan

- PO supplier, invoice supplier, pembayaran supplier: tetap hanya
  Admin/Purchasing (`manage-admin`).
- Notifikasi perubahan supplier.
- Perubahan layout menu Admin.

## Langkah pengerjaan

1. Permission `manage-suppliers` di RoleAndPermissionSeeder (estimator).
2. Route kelola supplier di bawah prefix estimator.
3. Controller + validasi bersama (SupplierRequest) + halaman
   create/edit estimator.
4. Aksi baris (edit/deactivate + kartu konfirmasi) di direktori supplier.
5. Test otorisasi positif & negatif (EstimatorSupplierTest).

## Kriteria selesai / verifikasi

- Estimator: tambah supplier baru, ubah kontak, nonaktifkan, aktifkan
  kembali — semua dari menu Estimator -> Suppliers.
- Nama ganda ditolak dengan pesan jelas.
- Sales/role lain tidak melihat tombol kelola dan ditolak di URL langsung.
- Route Admin -> Suppliers tetap hanya bisa dipakai Admin/Purchasing.
- `php artisan test tests/Feature/EstimatorSupplierTest.php` lulus.

## Dependensi

- Tidak ada antar divisi; supplier yang dibuat estimator otomatis terbaca
  di menu Admin (data yang sama).
