# PLAN-SALES-REQUEST-DOKUMEN: Request Dokumen ke Inside Sales + My Leads Tanpa Panduan

**Status Pengerjaan:** Siap Dikerjakan
**Work:** REQUEST-DOKUMEN
**PIC:** Yeski
**Menu:** Sales / Request, Sales / My Leads
**Branch:** feature/div-sales
**Terakhir diperbarui:** 2026-12-14

## 1. Tujuan & Hasil Akhir

1. Halaman **My Leads** bersih dari panduan: kartu "Quick guide", tombol "?",
   dan sorotan otomatis (driver.js) dihapus. Filter dan aksi tetap.
2. Di **Request -> Inside Sales**, Sales bisa mengirim dua jenis permintaan:
   **Quotation** (alur lama) atau **Dokumen**. Tahap pertama yang dibuka:
   **Dokumen Tender**. Sales mengisi brief, link referensi, dan lampiran
   format; Inside Sales mengunggah dokumen hasil jadi, lalu Sales menerima
   dokumen dan request ditutup.

## 2. Ruang Lingkup

**Dikerjakan:**

- Hapus komponen panduan My Leads (`leads-tour.js`, tombol "?", kartu 3
  langkah) termasuk dependensi `driver.js`.
- Kolom baru `lead_tasks.request_type` (`quotation`/`document`),
  `document_type` (`tender` aktif; `vendor`/`spk` disiapkan), dan
  `reference_link`.
- Form request dengan pilihan jenis, jenis dokumen, link referensi, dan
  lampiran format.
- Halaman detail request menampilkan badge jenis, langkah proses sesuai jenis,
  kartu "Hasil Dokumen", dan tombol **Accept Document** untuk Sales pembuat
  setelah status Review.
- Notifikasi "Dokumen baru" ke pembuat request saat hasil diunggah.
- Penjagaan: request dokumen tidak bisa dibuatkan quotation (form quotation
  ditolak dengan pesan jelas).

**Tidak dikerjakan (tahap lanjut):**

- Request Supplier/Vendor dan SPK (alurnya belum diputuskan). Label sudah ada
  di kode tetapi validasi menolak.
- Form isian dokumen di dalam website. Hasil kerja tetap berupa file unggahan.
- Bukti submit tender ke portal customer.
- Perubahan label/filter antrean Inside Sales (dikerjakan di folder
  `/var/www/3dyapp-inside` setelah perubahan ini merge).

## 3. Langkah Pengerjaan

1. Migrasi `add_request_type_to_lead_tasks_table` + konstanta di model.
2. Form request: jenis request, jenis dokumen, link referensi, lampiran.
3. Simpan: status awal `waiting_inside_sales`, blok estimator hanya untuk
   quotation.
4. Detail request: badge, langkah proses, kartu hasil dokumen, tombol terima.
5. Unggah hasil oleh Inside Sales: status `review` + notifikasi `document`.
6. Test fitur: pembuatan request, validasi jenis, unggah hasil, penerimaan
   dokumen, batas akses Sales lain, dan penjagaan quotation.

## 4. Kriteria Selesai / Verifikasi

- Sales membuat request dokumen tender dengan link dan lampiran; Inside Sales
  melihatnya di antrean dengan label "Dokumen Tender".
- Inside Sales mengunggah hasil; status berubah "Review / Cek Sales"; Sales
  pembuat mendapat notifikasi dan bisa mengunduh file.
- Sales pembuat menekan Accept Document; status menjadi Done. Sales lain
  mendapat 403.
- Request quotation lama tetap berjalan seperti sebelumnya.
- `php artisan test` untuk LeadTask, InsideSales, dan test baru lulus.

## 5. Dependensi

- Antrean Inside Sales (badge jenis + filter) dikerjakan di
  `/var/www/3dyapp-inside` setelah merge, agar tidak ada dua divisi dalam satu
  folder.
- Jenis dokumen Supplier/Vendor dan SPK menunggu keputusan alur dari user.
