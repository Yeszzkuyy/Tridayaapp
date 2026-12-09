# PLAN-TEKNISI-VICON-PTZ-ROOM-SETUPS: Rekomendasi PTZ dan Perangkat Instalasi

**Status Pengerjaan:** Siap Dikerjakan
**PIC:** Yeski
**Menu:** Teknisi / Sizing / Video Conference
**Branch:** feature/div-tek
**Terakhir diperbarui:** 2026-12-09

## Tujuan & hasil akhir

Konfigurator Video Conference merekomendasikan perangkat kamera dan audio
sesuai kapasitas serta dimensi ruangan. Ruangan dekat memakai video bar;
ruangan menengah/besar memakai PTZ dengan lensa, audio, pemasangan, kontrol,
dan kebutuhan kabel yang sesuai ukuran.

## Ruang lingkup

- Phone Booth, Huddle Room, dan Small Room tetap menggunakan All-in-One Video
  Bar; opsi PTZ tidak tersedia untuk ketiga kategori ini.
- Medium Room memakai 1 PTZ 12x dengan 1-2 mikrofon meja dan 2 speaker.
- Large Room memakai 1 PTZ 12x-20x dengan auto/voice tracking, audio yang
  sesuai, DSP, dan kabel jaringan/kontrol.
- Alternative/Auditorium memakai 2 PTZ 20x-30x, kontrol/switching multi-kamera,
  audio plafon, speaker, amplifier, DSP, Cat6, SDI sesuai jarak, dan conduit.
- BOM, catatan ruangan, pratinjau 3D, dan hasil tersimpan mengikuti kelas
  perangkat yang direkomendasikan.
- Rincian perangkat dan catatan tetap bisa dibuka dari bagian yang dilipat.

## Tidak dikerjakan

- Pemilihan merek/model dan harga perangkat.
- Perubahan alur penyimpanan Sizing atau database.
- Perubahan ke kategori ruangan selain ukuran standar yang disepakati.

## Langkah pengerjaan

1. Kunci perilaku rekomendasi dan daftar perangkat dengan test untuk tiap kelas.
2. Sesuaikan perhitungan kamera, audio, BOM, dan catatan instalasi.
3. Sesuaikan pilihan perangkat, pratinjau 3D, dan tampilan hasil tersimpan.
4. Verifikasi test otomatis dan tampilan terang/gelap serta desktop/mobile.

## Kriteria selesai / cara verifikasi

- Medium 7 × 5 m / 12 kursi: 1 PTZ 12x, 1-2 mic meja, 2 speaker.
- Large 9 × 6 m / 20 kursi: 1 PTZ 12x-20x dengan tracking, mic dan speaker
  sesuai ukuran, serta 1 DSP.
- Alternative 12 × 8 m / lebih dari 20 kursi: 2 PTZ 20x-30x, 2 mic array
  plafon, 4 speaker, joystick, switcher/matrix, amplifier, DSP, dan jalur kabel
  sesuai jarak.
- Phone Booth, Huddle Room, dan Small Room tetap tidak menawarkan PTZ.
- Pratinjau 3D dan data hasil tersimpan cocok dengan pilihan perangkat.
- Test `ViconConfiguratorTest`, `LangParityTest`, dan standar UI terkait lulus.

## Dependensi

- Menggunakan halaman dan layanan Video Conference Sizing yang sudah ada.
- Tidak memerlukan migration atau perubahan alur divisi lain.
