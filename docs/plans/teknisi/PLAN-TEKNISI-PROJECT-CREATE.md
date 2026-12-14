# PLAN-TEKNISI-PROJECT-CREATE: Satu Pintu Pembuatan Project dari Lead

**Status Pengerjaan:** Siap Dikerjakan
**Work:** PROJECT-CREATE-LEAD
**PIC:** Yeski
**Menu:** Project / Lead
**Branch:** feature/div-tek
**Terakhir diperbarui:** 2026-12-14

## Tujuan & hasil akhir

- Project baru hanya bisa dibuat dari **Lead**, lewat menu **Project → Add Project**
  atau tombol di **detail Lead**.
- Hanya **Sales** (pemilik lead) dan **Lead Engineer** yang boleh membuat project.
  Management, Admin, dan Teknisi biasa hanya bisa melihat.
- Sales baru bisa membuat atau memfinalisasi project setelah **quotation accepted**
  dan **PO customer verified**. Lead Engineer boleh membuat draft tanpa PO.
- **Satu Lead hanya punya satu Project**, termasuk project yang sudah ada di Trash.
  Percobaan kedua diarahkan ke project yang sudah ada atau ditolak.
- Tidak ada lagi tombol Add Project di detail Customer supaya tidak ada pintu ganda.

## Ruang lingkup

Dikerjakan:

- Tambah penghubung `projects.lead_id` yang unik.
- Form Add Project memilih Lead; customer otomatis dari lead.
- Dropdown **Jenis Pekerjaan** hanya berisi tahapan; **Bidang Teknis**
  dipisah ke dropdown sendiri agar tidak tercampur.
- Tombol Buat Project / View Project di detail Lead.
- Gate PO verified untuk Sales.
- Guard anti-dobel (termasuk project soft-deleted).
- Admin PO Handoff dibuat read-only: tidak ada tombol/aksi Convert to Project.
- Test akses, gate PO, anti-dobel, dan penempelan quotation ke draft.

Tidak dikerjakan:

- Alur verifikasi PO milik Admin (tetap seperti sekarang).
- Invoice, delivery, BAST, dan modul procurement.
- Perubahan data project lama yang tidak punya lead.

## Langkah pengerjaan

1. Migrasi `lead_id` unik + backfill project lama dari quotation.
2. `ProjectCreationService` sebagai satu pintu pembuatan project dari lead.
3. Sesuaikan `ProjectController` create/store dan `ProjectPolicy`.
4. Sesuaikan `LeadController@convert` dan tombol di detail Lead.
5. Ubah `ProposalController@convertToProject` agar menempel ke draft yang ada.
6. Hapus pintu Add Project di detail Customer dan modal Convert Admin.
7. Perbarui dan tambah test.

## Kriteria selesai

- Sales tanpa PO verified tidak bisa membuat project.
- Lead Engineer bisa membuat draft tanpa PO.
- Satu lead tetap satu project walau percobaan diulang atau project di Trash.
- Admin/Management/Teknisi mendapat 403 saat mencoba membuat project.
- `php artisan test` lulus.

## Dependensi

- Modul Lead, Quotation, dan Project.
- Halaman PO Handoff Admin hanya untuk verifikasi/return PO.
