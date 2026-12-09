# PLAN-ESTIMATOR-PRICELIST-FLOW: Pricelist Bertambah dari Price Request

**Status Pengerjaan:** Siap Dikerjakan
**Work:** ESTIMATOR-PRICELIST
**PIC:** Yeski
**Menu:** Estimator / Queue, Price History, Pricelist
**Branch:** feature/div-estimator
**Terakhir diperbarui:** 2026-12-09

## Tujuan & hasil akhir

Sales sering meminta barang yang belum ada di pricelist. Estimator tetap bisa
menjawab harga, dan saat menyimpan jawaban barang baru itu otomatis masuk
pricelist dengan data lengkap: brand, nama, model, part number, SKU, kategori,
satuan, supplier, harga modal, dan riwayat harga. Antrean Estimator juga
menampilkan request dengan aktivitas terbaru di paling atas.

## Keputusan user (Interview Me)

1. Urutan antrean: **aktivitas terakhir** (paling baru di atas).
2. Barang belum ada di pricelist: Estimator memilih **buat produk baru** atau
   **hubungkan ke produk yang sudah ada** agar tidak terjadi duplikat.
3. Kabel memakai satuan meter dengan **pilihan panjang standar** dari supplier
   (2, 5, 10, 15, 20, dst), bukan angka desimal.
4. Jumlah barang selalu **angka bulat** dengan tombol tambah/kurang 1.
5. Tombol Add Supplier memakai gaya **flow button** sesuai DESIGN_SYSTEM.md.

## Ruang lingkup

- Urutan antrean Estimator: `updated_at` terbaru di atas.
- Form jawaban Estimator: panel produk baru untuk item yang belum punya
  `product_id` (pilih produk baru atau hubungkan ke katalog).
- Simpan jawaban: buat produk, hubungkan supplier utama, catat harga modal +
  riwayat harga, tautkan item request ke produk.
- Duplikat produk baru (brand + nama + model sama) ditolak dengan pesan jelas.
- Form produk: isian brand dan model; pricelist menampilkan brand + filter
  brand; riwayat harga menampilkan brand.
- Form request: quantity bulat dengan tombol +/-, satuan meter menampilkan
  pilihan panjang standar.
- Tombol Add Supplier memakai `<x-flow-button>`.

## Yang TIDAK dikerjakan

- Perubahan harga jual otomatis; harga jual tetap urusan Admin/Sales.
- Master brand baru (tabel brands); brand tetap teks pada produk dengan
  autocomplete dari brand yang sudah ada.
- Konversi kolom `quantity` desimal di seluruh database; hanya aturan input
  dan validasi request yang diperketat.
- Perubahan format quantity pada quotation/invoice/procurement.

## Langkah pengerjaan

1. Urutkan antrean + test.
2. Brand/model produk + filter brand pricelist + tampilan riwayat harga.
3. Panel produk baru/hubungkan katalog di form jawaban Estimator.
4. Logika simpan: buat produk, supplier utama, price log, tautan item.
5. Quantity bulat + tombol +/- dan pilihan panjang kabel.
6. Ganti tombol Add Supplier ke flow button.
7. Test fitur + test JS terkait, lalu verifikasi layar.

## Kriteria selesai / verifikasi

- Request dengan aktivitas terbaru tampil paling atas di Queue.
- Item baru yang dijawab membuat produk di pricelist lengkap dengan brand,
  supplier, harga modal, dan riwayat harga.
- Item baru bisa dihubungkan ke produk lama tanpa membuat duplikat.
- Nama + brand + model yang sama ditolak saat membuat produk baru.
- Quantity request tidak menerima desimal; tombol +/- menambah 1.
- Satuan meter menampilkan pilihan 2, 5, 10, 15, 20, 25, 50, 100 meter.
- Tombol Add Supplier memakai gaya flow button.
- `php artisan test` untuk test terkait lulus.
