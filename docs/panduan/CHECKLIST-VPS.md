# Checklist Kesiapan VPS 3DY App

- **Tanggal dibuat:** 30 November 2026
- **Tujuan:** memastikan aplikasi 3DY App berjalan tanpa kendala setelah dipindah atau dipasang di VPS baru.
- **Dipakai untuk:** audit kesiapan server, bukan panduan instalasi dari nol.
- **Jalankan audit ini sebelum domain diarahkan ke server baru.**

Dokumen terkait: `docs/panduan/DATABASE-RESTORE-RUNBOOK.md`, `scripts/backup-3dyapp.sh`.

---

## 0. Temuan Lapangan (Server 30 November 2026)

Hasil pemeriksaan langsung di server. Urut prioritas, bukan urut menu.

| Prioritas | Temuan | Dampak ke user | Target perbaikan |
|---|---|---|---|
| 1 | Penjadwal Laravel tidak ditemukan, tidak ada cron `schedule:run` maupun systemd timer | Pengingat jadwal, follow-up, meeting, penawaran kedaluwarsa, sinkron Google Calendar, dan pembersih Trash tidak pernah jalan sendiri | Cron tiap menit sebagai user web server |
| 2 | Backup hanya menyalin folder upload publik | 52 MB dokumen privat (BOQ, lampiran task, bukti bayar) tidak ikut tersimpan | Tambah `storage/app/private` dan `storage/app/template-references` |
| 3 | Backup file aplikasi belum terjadwal | Yang berjalan otomatis baru dump database | Jadwalkan `scripts/backup-3dyapp.sh` harian |
| 4 | Batas PHP kecil: memori 128 MB, waktu proses 30 detik | Cetak PDF dan export Excel bisa blank atau timeout | 512 MB dan 120 detik, diuji di FPM bukan hanya CLI |
| 5 | HTTPS belum permanen: tidak ada port 443 atau sertifikat, tunnel sementara mengarah ke port 8093 yang kosong | Situs bisa tidak bisa diakses publik atau alamatnya berubah-ubah | Sertifikat di server, atau tunnel resmi berdomain tetap |
| 6 | Worker PHP 5 untuk 4 core | Halaman mengantre saat user ramai | 12-16 worker |
| 7 | Waktu tunggu worker 120 detik, batas ambil ulang antrean 90 detik | Tugas bisa diambil dua kali dan notifikasi terkirim dobel | Batas ambil ulang lebih besar dari waktu tunggu, mis. 150 detik |
| 8 | Izin `storage` dan `bootstrap/cache` 777 | Semua user server bisa menulis ke folder aplikasi | 775 dengan grup web server |
| 9 | Redis berjalan tetapi tidak dipakai aplikasi | Boros memori tanpa manfaat | Pakai untuk cache/antrean, atau matikan container-nya |
| 10 | Portainer dan log Docker belum dibatasi | Panel bisa terbuka ke publik, log bisa memenuhi disk | Batasi akses dan rotasi log container |

Catatan: shortcut `public/storage` menyimpan alamat penuh server lama, jadi tetap wajib dibuat ulang di server baru.

---

## 1. Server & Keamanan

- [ ] Zona waktu server `Asia/Jakarta`.
- [ ] Jam server sinkron otomatis (NTP aktif).
- [ ] Firewall aktif. Hanya port 22, 80, dan 443 terbuka untuk publik.
- [ ] Port 8080 (Reverb), 5432 (database), dan 6379 (Redis) **tidak** terbuka ke publik.
- [ ] **Port Docker diperiksa satu per satu**, karena Docker bisa membuka port menembus firewall. Database dan Redis wajib bind ke `127.0.0.1`.
- [ ] Login SSH memakai kunci saja, login password dimatikan.
- [ ] Semua layanan hidup lagi setelah reboot: nginx, PHP-FPM, container database, container Redis, Reverb, cron.
- [ ] Container Docker memakai `restart: unless-stopped`.
- [ ] Sisa disk dan inode masih longgar.
- [ ] Rotasi log aktif, log tidak tumbuh tanpa batas.
- [ ] Cara HTTPS jelas dan permanen: sertifikat di server dengan perpanjangan otomatis, atau tunnel resmi berdomain tetap. Alamat tunnel sementara tidak dipakai untuk produksi.
- [ ] Tunnel atau proxy mengarah ke port yang benar-benar ada yang mendengarkan.
- [ ] Panel Portainer tidak terbuka ke publik.
- [ ] Log container Docker dibatasi ukurannya (mis. 10 MB x 3 file).

**Status layanan setelah reboot diuji dengan:** `systemctl is-enabled nginx php8.3-fpm cron` dan `docker inspect -f '{{.HostConfig.RestartPolicy.Name}}' <container>`.

---

## 2. PHP & Nginx

- [ ] Modul PHP lengkap: `pdo_pgsql`, `pgsql`, `gd`, `zip`, `intl`, `mbstring`, `bcmath`, `exif`, `curl`, `dom`, `xml`, `fileinfo`, `openssl`.
- [ ] `pm.max_children` sesuai kapasitas (12-16 untuk 4 core / 16 GB), `pm = dynamic`, `pm.max_requests = 500`.
- [ ] Opcache aktif, `opcache.memory_consumption = 256`, `opcache.validate_timestamps = 0` di produksi.
- [ ] `memory_limit = 512M` (PDF dan export Excel butuh memori lebih).
- [ ] `upload_max_filesize = 20M`, `post_max_size = 25M`.
- [ ] `max_execution_time = 120`.
- [ ] Batas di atas dicek di PHP-FPM, bukan hanya PHP CLI (keduanya bisa berbeda).
- [ ] Nginx `client_max_body_size 25m`.
- [ ] Nginx `fastcgi_read_timeout 120s`.
- [ ] Root Nginx menunjuk ke folder `public`, bukan root proyek.
- [ ] `.env` dan file tersembunyi lain tidak bisa diakses dari browser.
- [ ] HTTP dialihkan ke HTTPS, sertifikat valid dan perpanjangannya otomatis (di server atau lewat tunnel).
- [ ] Jalur `/app` dan `/apps` diteruskan ke Reverb dengan dukungan koneksi live (`Upgrade` dan `Connection`).
- [ ] Folder `public/build` ada dan berisi hasil build terbaru.

---

## 3. Database & Redis

- [ ] `APP_KEY` **sama** dengan server lama. Jangan pernah menjalankan `key:generate` di server produksi.
- [ ] Aplikasi bisa konek ke database dari server web.
- [ ] `php artisan migrate:status` bersih, tidak ada migrasi menggantung.
- [ ] Role dan permission utuh, akun `super-admin` ada.
- [ ] Jumlah user dan data inti cocok dengan server lama.
- [ ] Zona waktu database `Asia/Jakarta`.
- [ ] Tabel `failed_jobs` kosong atau sudah ditangani.
- [ ] Redis diuji konek kalau memang akan dipakai.
- [ ] **Jangan** mengubah `SESSION_DRIVER` tanpa rencana, karena semua user akan ter-logout.

Catatan: Redis saat ini tersedia di Docker tetapi aplikasi masih memakai `CACHE_STORE=file` dan `QUEUE_CONNECTION=database`. Ini keputusan sadar, bukan kesalahan otomatis. Kalau dipindah ke Redis, lakukan setelah server baru stabil dan uji kirim notifikasi.

---

## 4. Aplikasi

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`.
- [ ] `APP_URL` memakai `https`.
- [ ] `SESSION_SECURE_COOKIE=true`.
- [ ] Shortcut `public/storage` dibuat ulang (`php artisan storage:link`) dan berkas lama bisa dibuka.
- [ ] Izin folder `storage` dan `bootstrap/cache` dipegang user web server, mode 775, bukan 777.
- [ ] `php artisan about` berjalan tanpa error.
- [ ] Cache konfigurasi, route, dan tampilan berhasil dibentuk (`php artisan optimize`).
- [ ] Uji nyata: upload dokumen, buka dokumen, cetak PDF, export Excel.
- [ ] Folder font PDF bisa ditulis (dompdf menyimpan cache font di `storage/fonts`).

---

## 5. Notifikasi Realtime

- [ ] Reverb berjalan sebagai layanan permanen (systemd), `Restart=always`.
- [ ] Reverb hanya mendengarkan di `127.0.0.1:8080`.
- [ ] `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, dan `VITE_REVERB_SCHEME` diisi domain publik **sebelum** `npm run build`. Kalau terbalik, lonceng notifikasi mati.
- [ ] `REVERB_ALLOWED_ORIGINS` hanya berisi domain resmi.
- [ ] Kunci notifikasi HP (VAPID) disalin dari server lama, supaya HP yang sudah subscribe tetap menerima notifikasi.
- [ ] `public/sw.js` bisa diakses dari browser.
- [ ] Uji: buka dua browser, kirim satu notifikasi, keduanya berbunyi.

---

## 6. Penjadwal & Antrean

- [ ] Cron tiap menit menjalankan `php artisan schedule:run` sebagai user web server.
- [ ] Penjadwal **terbukti ada dan berjalan**, bukan hanya direncanakan. Cek cron user web server, `/etc/cron.d`, dan systemd timer.
- [ ] `php artisan schedule:list` menampilkan seluruh tugas: pengingat jadwal, follow-up, meeting, penawaran kedaluwarsa, bersih-bersih dokumen Trash, sinkron Google Calendar.
- [ ] Pilih satu cara antrean: worker permanen (systemd/supervisor) **atau** worker lewat penjadwal. Jangan dua-duanya.
- [ ] Batas ambil ulang antrean (`retry_after`) **lebih besar** dari `--timeout` worker, supaya tugas tidak diambil dua kali.
- [ ] Worker antrean memakai batas waktu dan `--max-time` agar tidak bocor memori.
- [ ] Setelah deploy: jalankan `php artisan queue:restart` agar worker memakai kode baru.
- [ ] Uji satu pengingat manual, jam kirim sesuai WIB.
- [ ] Zona waktu PHP, database, dan cron sama (`Asia/Jakarta`), karena ada tugas pada jam 17:00 dan 01:30.

---

## 7. Integrasi Luar

- [ ] Alamat balik login Google sudah memakai domain baru.
- [ ] Sinkron Google Calendar berjalan (uji `php artisan gcal:sync`).
- [ ] Webhook WhatsApp di Meta mengarah ke domain baru dan lolos verifikasi.
- [ ] `META_WA_APP_SECRET` terisi di produksi.
- [ ] Kirim email percobaan berhasil dan tidak masuk spam.
- [ ] Kunci API AI, Maps, dan lainnya masih valid.

---

## 8. Backup & Pemantauan

- [ ] Backup harian mencakup database, folder upload, dan `.env` terenkripsi.
- [ ] Backup juga mencakup dokumen privat `storage/app/private` dan template `storage/app/template-references`, bukan hanya folder publik.
- [ ] Backup file aplikasi terjadwal, bukan hanya dump database.
- [ ] Backup disimpan juga ke luar server (mis. Google Drive), dengan kunci enkripsi tersedia di server.
- [ ] Retensi backup jelas (harian dan bulanan).
- [ ] **Uji restore ke database terpisah**, jangan hanya percaya file backup ada.
- [ ] Pemantauan: halaman `/up` hidup, disk tidak penuh, error log diperiksa rutin.
- [ ] File `.env` hanya bisa dibaca pemilik server (mode `600`).

---

## 9. Prompt Audit untuk AI Agent

Salin blok berikut ke AI agent yang memeriksa server:

```text
Periksa kesiapan VPS ini untuk aplikasi Laravel di /var/www/3dyapp.
Jangan ubah konfigurasi apa pun dulu. Tugasmu hanya audit dan lapor.

Aturan:
- Jangan pernah jalankan migrate:fresh, migrate:refresh, db:wipe, atau drop database.
- Jangan tampilkan isi .env, password, API key, atau kunci pribadi di output. Sebut nama variabelnya saja.
- Kalau ada yang salah, tulis rekomendasi perbaikannya, jangan langsung eksekusi.

Periksa dan beri status LULUS / GAGAL / PERLU KEPUTUSAN untuk:
1. Zona waktu server, sinkron jam, firewall, port publik (khususnya 8080, 5432, 6379), binding port Docker, login SSH.
2. Layanan hidup setelah reboot: nginx, php8.3-fpm, container Postgres, container Redis, Reverb, cron.
3. Modul PHP wajib (pdo_pgsql, gd, zip, intl, mbstring, bcmath, exif), setelan php-fpm (max_children, opcache, memory_limit, max_execution_time, upload/post size), setelan nginx (client_max_body_size, timeout, deny .env, HTTPS, proxy /app dan /apps).
4. Batas PHP di FPM dibandingkan dengan PHP CLI, karena bisa berbeda.
5. Koneksi database, status migrasi, jumlah user/role, zona waktu database, isi failed_jobs.
6. Apakah Redis benar-benar dipakai aplikasi (cek CACHE_STORE, QUEUE_CONNECTION, SESSION_DRIVER). Laporkan ketidakcocokan.
7. APP_KEY, VAPID, dan kunci integrasi: laporkan hanya ada/tidak ada, bukan isinya.
8. Shortcut public/storage, izin storage dan bootstrap/cache (tandai kalau 777), keberadaan public/build, hasil php artisan about dan php artisan optimize (mode cek).
9. Reverb: status layanan, port, alamat publik, daftar origin, kecocokan dengan VITE_REVERB_*.
10. Penjadwal: buktikan schedule:run benar-benar ada di cron atau systemd timer dan berjalan, lalu tampilkan isi php artisan schedule:list.
11. Antrean: jumlah worker, apakah ada worker dobel, dan bandingkan --timeout worker dengan retry_after antrean.
12. Backup harian: jadwal, cakupan file (termasuk storage/app/private), tujuan luar server, dan bukti restore terakhir.
13. HTTPS: sertifikat di server atau tunnel, masa berlaku, target port tunnel, dan apakah port tujuannya benar-benar mendengarkan.
14. Portainer dan log Docker: apakah panel terbuka ke publik dan apakah log container dibatasi.
15. Uji baca saja: akses halaman login, halaman /up, file di public/storage, dan file public/sw.js.

Akhiri dengan: daftar masalah urut prioritas, dampaknya ke user, dan perbaikan yang disarankan.
```

---

## 10. Urutan Pindah yang Aman

1. Siapkan server baru dan uji aplikasi lewat alamat sementara, tanpa mengganggu server lama.
2. Turunkan masa aktif DNS satu hari sebelumnya.
3. Aktifkan mode pemeliharaan di server lama.
4. Ambil database dan folder upload terakhir, pindahkan, lalu build tampilan di server baru.
5. Arahkan domain, pasang SSL, lalu uji login, upload, PDF, notifikasi, WhatsApp, dan kalender.
6. Matikan server lama setelah 2-3 hari semuanya normal. Simpan cadangan minimal 30 hari.
