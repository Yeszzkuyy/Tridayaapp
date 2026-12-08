# PLAN-TEKNISI-SIZING-SIMULASI: Simulasi Sizing PLTS di Menu Sizing

**Status Pengerjaan:** Siap Dikerjakan
**Work:** SIZING-SIMULASI
**PIC:** Yeski
**Menu:** Teknisi / Sizing
**Branch:** feature/div-tek
**Terakhir diperbarui:** 2026-12-08

## Tujuan & Hasil Akhir

Menu Sizing (Teknisi) punya halaman **Simulasi PLTS** dengan alur wizard
(6 pertanyaan) yang sama persis seperti referensi: pengguna menjawab
tagihan/daya PLN, pola pemakaian, tujuan, lokasi pasang, beban penting, dan
jenis baterai, lalu mendapat rekomendasi panel, baterai, inverter, perkiraan
biaya, penghematan, balik modal, dan grafik 24 jam. Hasil bisa **disimpan ke
daftar Sizing** dengan memilih project terkait. Merek/teks disesuaikan ke 3DY.

## Ruang Lingkup

Dikerjakan:

- Halaman Simulasi PLTS (wizard + hasil + grafik) di menu Sizing.
- Simpan hasil simulasi ke `sizing_projects` dengan memilih project.
- Kolom `simulation_type` dan `simulation_data` pada `sizing_projects`.
- Tampilkan ringkasan hasil simulasi di halaman detail Sizing.
- Tombol buka Simulasi PLTS di daftar Sizing.
- Teks/branding disesuaikan ke 3DY (bukan E-Clont).

Tidak dikerjakan:

- Simulasi untuk jenis lain (Vicon/UPS) — tahap berikutnya.
- Panel admin harga yang tersimpan di server; tetap pakai pengaturan
  sementara di browser seperti referensi.
- Perubahan alur bisnis Project/Sizing yang sudah ada.

## Langkah Pengerjaan

1. Migration `simulation_type` + `simulation_data` di `sizing_projects`.
2. Route GET/POST simulasi di grup Teknisi.
3. Controller simpan hasil ke SizingProject (project wajib, status draft).
4. View wizard (port referensi, branding 3DY) + langkah Simpan.
5. Ringkasan hasil di halaman detail Sizing + tombol buka simulasi di daftar.
6. Test akses role dan simpan hasil.

## Kriteria Selesai

- Teknisi bisa membuka Simulasi PLTS dari menu Sizing dan menjawab wizard.
- Hasil simulasi tersimpan ke daftar Sizing dan terlihat detailnya.
- Role non-Teknisi tidak bisa mengakses/menyimpan simulasi.
- `php artisan test --filter=SizingSimulation` lulus.
- User sudah mencoba di layar dan menyatakan sesuai.

## Dependensi

- SizingProject sudah punya relasi project (wajib isi saat simpan).
- Build CSS/JS dari `main` bila menambah kelas Tailwind baru.
