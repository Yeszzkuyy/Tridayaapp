# PLAN-TEKNISI-MENU: Menu Engineer Ringkas + Papan Pekerjaan

**Status Pengerjaan:** Siap Dikerjakan
**Work:** MENU-ENGINEER
**PIC:** Raafi
**Menu:** Teknisi / Pekerjaan
**Branch:** feature/tek-menu-engineer
**Terakhir diperbarui:** 2026-12-03

## Tujuan & Hasil Akhir

Menu Engineer diringkas dari 8 sub-menu menjadi 5: **Beranda, Pekerjaan,
Jadwal, Project, Dokumen**. Semua pekerjaan lapangan (permintaan Sales,
jadwal manual, survey, instalasi, request harga) berkumpul di satu halaman
**Pekerjaan** dengan tiga tahap: Masuk, Dikerjakan, Selesai.

Semua engineer boleh melihat pekerjaan engineer lain. Yang boleh mengubah
status/mengisi hasil hanya engineer pemilik tugas, engineer support yang
ditunjuk, dan Kepala Teknisi. Tombol aksi yang bukan haknya tidak
ditampilkan.

Sizing Project pindah menjadi tab di halaman Project dengan penanda jumlah,
sehingga tidak ada lagi menu terpisah.

## Ruang Lingkup

Dikerjakan:

- Sidebar Teknisi menjadi 5 sub-menu.
- Halaman Pekerjaan: tab Semua (default), Masuk, Dikerjakan, Selesai;
  pencarian, filter jenis, filter engineer (untuk koordinator), tombol
  cepat "My work", dan paginasi.
- Pengalihan otomatis halaman lama: Request Sales, Tugas Saya, Field Work,
  daftar Survey, dan daftar Instalasi.
- Tab Project | Sizing pada halaman Project dan daftar Sizing.
- Pembatasan hak ubah (Opsi A) dan hak lihat semua engineer (Opsi B).

Tidak dikerjakan di tahap ini:

- Perubahan skema database.
- Penggabungan dua mesin status (TechnicalRequest dan TechnicianSchedule)
  menjadi satu; pemetaan tahap dilakukan di lapisan tampilan.
- Beranda engineer baru, kartu mobile, dan perapian kalender (tahap
  berikutnya).

## Langkah Pengerjaan

1. Papan kerja baru (`EngineerWorkBoard`) yang menggabungkan permintaan
   Sales, jadwal manual, survey, instalasi, dan request harga tanpa
   duplikasi baris.
2. Controller dan route `teknisi.work.index`, plus tab Sizing di Project.
3. Sidebar 5 menu dan pengalihan rute lama.
4. Pembatasan hak ubah di controller teknis (pemilik, support, Kepala
   Teknisi, super-admin).
5. Test akses role, pengalihan, isi tab, filter, dan hak ubah.

## Kriteria Selesai

- Menu Teknisi hanya menampilkan 5 sub-menu.
- Satu pekerjaan hanya muncul satu kali di halaman Pekerjaan.
- Engineer lain dapat membuka detail pekerjaan (read-only) dan tidak
  menemukan tombol ubah.
- Request Sales, Tugas Saya, dan Field Work lama mengarah ke Pekerjaan.
- Tab Sizing menampilkan jumlah dan empty state.
- `php artisan test` lulus untuk test yang terdampak.
- User sudah mencoba di layar dan menyatakan sesuai.

## Dependensi

- Notifikasi lama yang menaut ke `teknisi.tasks.show` tetap hidup.
- Halaman detail survey/instalasi dan form tambah tetap memakai rute lama.
- Build CSS/JS dilakukan dari `/var/www/3dyapp` setelah merge ke `main`.
