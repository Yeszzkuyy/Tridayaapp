# PLAN-TEKNISI-PROJECT-WORK-INTEGRATION: Integrasi Project dan Work

**Status Pengerjaan:** Siap Dikerjakan
**Work:** PROJECT-WORK-INTEGRATION
**PIC:** Raafi
**Menu:** Teknisi / Project & Work
**Branch:** feature/tek-work-field
**Terakhir diperbarui:** 2026-12-08

## Tujuan & hasil akhir

Tugas lapangan milik satu project bisa dilihat dan ditambah langsung dari
detail project, sementara papan Work tetap menampilkan semua tugas lintas
project. Bidang teknis project menjadi nilai awal saat membuat tugas baru.

## Ruang lingkup

Dikerjakan:

- Filter **Terkait Project / Non-Project** di papan Work, bisa digabung dengan
  tab status, jenis pekerjaan, bidang teknis, dan engineer.
- Label project (kode/nama) atau badge **Non-project** pada setiap baris Work.
- Tab **Work** di detail project berisi tugas yang hanya terikat ke project
  tersebut, dengan tombol tambah Work yang otomatis mengunci project.
- Kolom **Bidang Teknis** (nullable) pada Project, tampil di tab Info dan form
  create/edit.
- Bidang teknis project otomatis terpilih saat membuat Survey, Instalasi,
  atau Request Harga dari project tersebut; tetap bisa diubah manual.

Tidak dikerjakan:

- Menambah master bidang baru selain Work Type.
- Mengubah alur Lead → Quotation → Project.
- Menampilkan jadwal kalender di papan Work.

## Langkah pengerjaan

1. Migration `technical_field_id` (FK Work Type, nullable, nullOnDelete) di
   tabel `projects`.
2. Model Project: fillable + relasi `technicalField`, ProjectService menyimpan
   nilai saat create/update.
3. Form create/edit Project memakai dropdown Bidang Teknis; tab Info
   menampilkan nilainya.
4. EngineerWorkBoard menambah `project_id`/`project_code` dan metode
   `rowsForProject` untuk tab Work project.
5. Controller Work menambah filter `project_scope`; view menambah dropdown dan
   badge project.
6. Detail project menambah tab Work + tombol tambah Work (Survey, Instalasi,
   Request Harga) dengan `project_id` terisi.
7. Form Work di atas menerima preset bidang teknis dari project (server-side)
   dan menyinkronkan saat project diganti (client-side).

## Kriteria selesai

- Filter project/non-project di Work bekerja bersama filter lain.
- Tab Work hanya menampilkan tugas project yang dibuka.
- Membuat Work dari project mengisi Bidang Teknis otomatis dan bisa diubah.
- Bidang teknis boleh dikosongkan (nullable) tanpa error validasi.

## Dependensi

- Admin Panel → Work Type (kategori `field` dan `stage`).
- Detail project dan form Survey, Instalasi, Request Harga.
