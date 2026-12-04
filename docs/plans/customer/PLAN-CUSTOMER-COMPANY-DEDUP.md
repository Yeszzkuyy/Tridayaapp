# PLAN-CUSTOMER-COMPANY-DEDUP: Hapus Duplikasi Name dan Company pada Data Customer

**Status Pengerjaan:** Siap Dikerjakan
**Work:** CUSTOMER-COMPANY-DEDUP
**PIC:** Raafi
**Menu:** Customer
**Branch:** feature/cus-company-dedup
**Terakhir diperbarui:** 2026-12-04

## Tujuan & hasil akhir

Kolom `name` dan `company` pada data customer tidak lagi menyimpan teks yang
sama. Nama customer tetap menjadi sumber utama; `company` hanya dipakai bila
memang ada nama perusahaan/badan hukum yang berbeda. Data lama yang dobel
dibersihkan, dan halaman yang menampilkan `company` tidak lagi menampilkan
baris ganda.

## Ruang lingkup

Dikerjakan:

- Menghentikan penyalinan otomatis `name` ke `company` saat customer dibuat
  atau diubah dari menu Customer, form Lead, Import Lead, dan WhatsApp Center.
- Migration data untuk mengosongkan `company` yang nilainya sama dengan `name`
  (tanpa menghapus customer atau relasi).
- Penjagaan tampilan agar `company` yang kosong atau sama dengan `name` tidak
  ditampilkan sebagai baris kedua.
- Test regresi untuk jalur pembuatan customer dan migration data.

Tidak dikerjakan:

- Menghapus kolom `company` dari database.
- Menggabungkan atau menghapus baris customer yang berbeda.
- Mengubah label "Company" pada daftar customer yang berisi grup PT
  (NTI/MGK/TPS/WANI).

## Langkah pengerjaan

1. Tambah test yang gagal: customer baru dari menu Customer, Lead, dan
   WhatsApp Center tidak menyimpan `company` yang sama dengan `name`.
2. Hentikan pengisian otomatis di controller terkait dan normalisasi nilai
   company yang sama dengan name.
3. Tambah migration data untuk membersihkan nilai lama yang dobel.
4. Tambah penjagaan tampilan di Monitoring, detail Lead, detail Technical
   Request, dan data turunan WhatsApp Center.
5. Jalankan test terkait dan seluruh suite.

## Kriteria selesai

- Customer baru dari semua jalur tidak lagi punya `company` yang sama dengan
  `name`.
- Query data double menghasilkan 0 baris setelah migration.
- Halaman Monitoring dan detail terkait tidak menampilkan nama perusahaan dua
  kali.
- `php artisan test` lulus.
- User sudah mengecek hasilnya di website.

## Dependensi

- Migration data dijalankan setelah merge ke `main` agar data produksi ikut
  bersih.
- Tidak ada perubahan schema, jadi tidak ada dependensi ke menu lain.
