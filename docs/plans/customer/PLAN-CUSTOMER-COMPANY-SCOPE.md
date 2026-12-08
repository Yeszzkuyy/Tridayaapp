# PLAN-CUSTOMER-COMPANY-SCOPE: Daftar Customer Sesuai Company (PT)

**Status Pengerjaan:** Siap Dikerjakan
**Work:** CUSTOMER-COMPANY-SCOPE
**PIC:** Yeski
**Menu:** Customer
**Branch:** feature/div-cus
**Terakhir diperbarui:** 2026-12-08

## Tujuan & hasil akhir

Data customer adalah milik company (PT), bukan milik satu Sales. Setelah
perubahan ini, menu Customer menampilkan **satu daftar yang dikelompokkan per
PT** (NTI, MGK, TPS, WANI). Sales pemegang role PT melihat seluruh customer PT
yang dipegangnya, sehingga rekan satu PT tidak lagi terpisah daftarnya.

## Ruang lingkup

Dikerjakan:

- Cakupan baca customer memakai PT: Sales `sales-<pt>` melihat seluruh customer
  PT-nya (plus customer lama yang belum punya PT agar tidak hilang).
- Sales yang memegang lebih dari satu PT melihat gabungan PT tersebut dalam satu
  daftar.
- Daftar customer dikelompokkan per PT; kolom "Company" per baris diganti
  header kelompok.
- Penyaring PT hanya muncul bila user memegang lebih dari satu PT (atau Inside
  Sales/Management), dan isinya dibatasi PT yang boleh dilihat.
- Hak ubah tidak melebar: edit, arsip, dan hapus tetap hanya untuk customer
  milik sendiri (dibuat, lead/quotations/project/task/follow-up/POC-nya).

Tidak dikerjakan:

- Mengubah status customer, lead, atau alur quotation.
- Memberi Sales hak ubah atas customer rekan satu PT.
- Memindahkan customer antar PT.
- Mengganti label grup PT (NTI/MGK/TPS/WANI).

## Langkah pengerjaan

1. Pisahkan cakupan baca (company) dan cakupan ubah (kepemilikan) pada batas
   akses customer.
2. Ubah daftar customer di controller agar mengurutkan per PT, menerima filter
   PT yang dipegang, dan mengelompokkan baris per PT.
3. Sesuaikan tampilan daftar (desktop dan mobile) dengan header kelompok PT.
4. Tambah test: Sales melihat customer rekan satu PT, company lain tertutup,
   hak ubah tetap terbatas, pengelompokan tampil, dan filter PT tidak bisa
   dipakai membuka company lain.
5. Jalankan test terkait dan seluruh suite, lalu merge ke `main`.

## Kriteria selesai

- Sales NTI melihat seluruh customer NTI dan tidak melihat MGK/TPS/WANI.
- Daftar customer dikelompokkan per PT pada desktop dan mobile.
- Sales tetap tidak bisa mengubah customer milik rekannya.
- Sales polos tanpa role PT berperilaku seperti sebelumnya.
- `php artisan test` lulus.
- User sudah mengecek hasilnya di website.

## Dependensi

- Mengikuti peta akses PT (`PtAccess`) dan matriks role di `AGENTS.md` §12.
- Tidak ada perubahan schema database.
