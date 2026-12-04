# Audit Kesiapan Pindah VPS - 3DY App

**Tanggal audit:** 2026-12-04
**Status:** Belum aman
**Server lama:** `/var/www/3dyapp` - Ubuntu 24.04.5 LTS, LXC Proxmox
**Server baru:** belum terukur dari sesi audit ini (tidak ada akses SSH/host)
**Referensi:** `docs/panduan/CHECKLIST-VPS.md`, `docs/panduan/DATABASE-RESTORE-RUNBOOK.md`

> Dokumen ini disusun read-only. Tidak ada file, config, service, atau database
> yang diubah saat audit. Tidak ada nilai rahasia (password, API key, token,
> isi `.env`) yang ditulis di sini. Untuk variabel `.env`, status hanya
> ADA/TIDAK ADA.

---

## Cara Pakai untuk AI di VPS Baru

1. Baca dokumen ini dan `docs/panduan/CHECKLIST-VPS.md` sampai selesai.
2. Jangan ubah konfigurasi apa pun dulu. Lakukan audit read-only.
3. Bandingkan hasil ukur VPS baru dengan angka dan target di dokumen ini.
4. Laporkan setiap area dengan status **LULUS / GAGAL / PERLU KEPUTUSAN**.
5. Jangan restore ke database produksi. Restore hanya ke database uji
   terpisah, lalu cocokkan jumlah user, role, dan data inti.
6. Jangan menjalankan `key:generate` di server baru.

### Aturan Keras

- Dilarang: `migrate:fresh`, `migrate:refresh`, `db:wipe`, `DROP DATABASE`,
  `DROP TABLE`, `git clean -fdx`, `rm -rf storage`.
- Dilarang mengubah `APP_KEY`, `SESSION_DRIVER`, atau nama database tanpa
  persetujuan.
- Jangan menyalin `node_modules`, `vendor`, `backups`, `project.zip`, logs,
  atau database uji ke server produksi baru.
- Jangan menyalin `.env` mentah ke chat, issue, atau commit. Salin langsung
  lewat kanal aman.

---

## Ringkasan Eksekutif

1. **Cron mati sejak 30 November 2026 10:03** (4 hari). Semua tugas terjadwal
   berhenti: pengingat follow-up, meeting, proposal kedaluwarsa, pembersih
   Trash, sinkron Google Calendar, polling WhatsApp, dan backup harian.
2. **Backup penuh terakhir 1 Desember 2026 14:32.** Backup harian terakhir
   30 November. Belum ada backup untuk data 2-4 Desember. Backup harian juga
   tidak memasukkan `storage/app/private`.
3. **Kode produksi tidak reproducible.** Ada 14 view modified dan 1 komponen
   Blade untracked yang belum di-commit. Jika server baru di-deploy dari git,
   perubahan itu hilang.
4. **Batas PHP terlalu kecil untuk PDF/export.** FPM memakai 128 MB / 30 detik
   dan hanya 5 worker. Pemakaian memori puncak pernah 7,16 GB dari 7,6 GB.
5. **Integrasi WhatsApp Meta rusak untuk POST** karena `META_WA_APP_SECRET`
   tidak ada (kode fail-closed, semua POST ditolak 403). Google Calendar juga
   belum terhubung.
6. **Cutover domain/TLS belum satu pintu.** HTTPS publik diterminasi Cloudflare,
   origin hanya HTTP port 80. Domain `tridayaapp.com` dijawab Cloudflare 1001.
   Ada dua proses tunnel sementara ke port 8093 yang tidak listening.

---

## 1. Versi dan Lingkungan

| Komponen | Server lama (terukur) | Target VPS baru |
|---|---|---|
| OS | Ubuntu 24.04.5 LTS, kernel 6.17.2-1-pve, LXC Proxmox | Ubuntu 24.04 LTS |
| PHP | 8.3.6 CLI + FPM | 8.3.x |
| nginx | 1.24.0 | 1.24.x |
| Node / npm | 22.23.5 / 10.9.9 | Node 22 |
| Composer | 2.7.1 | 2.x |
| PostgreSQL | 16.15 | 16.x, jangan beda major |
| Redis | tidak ada server dan tidak ada ekstensi | tidak wajib |
| Docker / Portainer | tidak ada | tidak wajib |

Ekstensi PHP yang ada: `pdo_pgsql`, `pgsql`, `gd`, `zip`, `intl`, `mbstring`,
`bcmath`, `exif`, `curl`, `dom`, `xml`, `fileinfo`, `openssl`, `sodium`,
`pcntl`, `opcache`.

Tidak ada: `redis`, `imagick`. Keduanya tidak dipakai aplikasi, jadi bukan
penghalang pindah.

### Batas PHP

| Setelan | CLI | FPM | Target |
|---|---|---|---|
| `memory_limit` | -1 | 128M | 512M |
| `max_execution_time` | 0 | 30s | 120s |
| `upload_max_filesize` | 20M | 20M | 20M |
| `post_max_size` | 25M | 20M | 25M |
| `pm.max_children` | - | 5 | 12-16 untuk 16 GB |
| Opcache | default | default 128M, validate on | 256M, validate off |
| nginx `client_max_body_size` | - | 20M | 25M |
| nginx `fastcgi_read_timeout` | - | default 60s | 120s |

Catatan: CLI dan FPM berbeda. Uji PDF/export harus lewat FPM, bukan hanya
`php artisan`.

### Zona Waktu

- Server: `Asia/Jakarta`.
- Aplikasi Laravel: `Asia/Jakarta`.
- PostgreSQL: `Asia/Jakarta`.
- PHP CLI `date.timezone`: UTC (aplikasi tetap memakai `Asia/Jakarta`).
- Cron berjalan dengan zona waktu server (WIB).
- NTP service tidak aktif, tetapi jam saat audit tersinkron. Aktifkan NTP di
  VPS baru.

---

## 2. Layanan yang Jalan

| Layanan | Status | Catatan |
|---|---|---|
| nginx | aktif, enabled | port 80, root `public` |
| php8.3-fpm | aktif, enabled | socket `/run/php/php8.3-fpm.sock` |
| PostgreSQL 16 | aktif, enabled-runtime | `127.0.0.1:5432` |
| Reverb | aktif, enabled | systemd, `127.0.0.1:8080`, user `www-data` |
| Queue worker | aktif, enabled | systemd `3dyapp-queue.service`, 1 worker |
| Cron | mati sejak 30 Nov 10:03 | enabled tetapi inactive |
| BIND/named | aktif | DNS internal `dbteknisi.local` dan reverse `10.10.11` |
| Postfix | aktif | loopback-only, bukan relay email aplikasi |
| SSH | aktif | port 36, password login masih aktif, root login mati |
| Tailscale | aktif | logged out, tidak dipakai |
| Cloudflared | 2 proses manual user `yeski` | target `127.0.0.1:8093` yang tidak listening, bukan systemd |
| Supervisor | tidak ada | memakai systemd |
| Docker / Portainer | tidak ada | checklist menyebut Docker, server ini bukan Docker |

### Antrean

Ada dua mekanisme yang berjalan bersamaan saat cron hidup:

1. Worker permanen systemd: `queue:work --sleep=1 --tries=3 --timeout=120`.
2. Penjadwal menjalankan `queue:work --stop-when-empty --max-time=50` tiap menit.

Ini berisiko dobel proses. Pilih satu mekanisme saja. Selain itu
`retry_after=90` lebih kecil dari `--timeout=120`, sehingga job bisa diambil
worker lain sebelum selesai. Target: `retry_after` 150.

### Reverb

- Aktif, `127.0.0.1:8080`, systemd `Restart=always`.
- nginx sudah mem-proxy `/app` dan `/apps` ke Reverb.
- Ada bukti koneksi WebSocket `101` dari browser.
- `VITE_REVERB_HOST` cocok dengan host `APP_URL`, scheme `https`, port 443.
- `REVERB_ALLOWED_ORIGINS` berisi 3 origin, termasuk domain aktif.
- `REVERB_HOST` sisi server berbeda dari host publik. Ini normal untuk publish
  internal.

---

## 3. Status Variabel `.env` (tanpa nilai)

| Variabel | Status | Catatan |
|---|---|---|
| `APP_URL` | ADA | https, domain aktif |
| `APP_KEY` | ADA, terisi | wajib disalin sama persis |
| `DB_*` | ADA 6/6 | pgsql |
| `REDIS_*` | ADA 4/4 | server Redis tidak ada, hanya sisa konfigurasi |
| `MAIL_*` | ADA 9/9 | smtp |
| `GOOGLE_*` | ADA 8/8 | login dan calendar |
| `META_WA_VERIFY_TOKEN` | ADA, terisi | webhook GET |
| `META_WA_APP_SECRET` | TIDAK ADA | webhook POST Meta akan 403 |
| `REVERB_*` | ADA 9/9 | |
| `VITE_REVERB_*` | ADA 5/5 | host/scheme/port cocok |
| `VAPID_*` | ADA 2/2 | push notification |
| `SESSION_DRIVER` | ADA | database |
| `SESSION_DOMAIN` | ADA | cookie terikat domain |
| `SESSION_SECURE_COOKIE` | TIDAK ADA | sebaiknya true di server baru |
| `QUEUE_CONNECTION` | ADA | database, hanya key ini |
| `CACHE_STORE` | ADA | file, hanya key ini |
| `BROADCAST_CONNECTION` | ADA | reverb |
| `APP_TIMEZONE` | TIDAK ADA | tidak masalah, config memakai `Asia/Jakarta` |
| `LOG_CHANNEL` / `LOG_LEVEL` | ADA | |
| `FILESYSTEM_DISK` | ADA | |

Semua kredensial yang dicek terisi, kecuali `META_WA_APP_SECRET`.
`CACHE_PREFIX` dan `QUEUE_FAILED_DRIVER` tidak ada, tetapi tidak wajib.

---

## 4. Database dan Backup

| Item | Nilai |
|---|---|
| DB produksi | `tridayadb`, 19 MB |
| Jumlah tabel | 91 |
| Migrasi | 227 file / 227 tercatat, tidak ada yang menggantung |
| User | 65 |
| Role | 20 |
| Permission | 26 |
| Assignment role | 83 |
| `failed_jobs` | 0 |
| `jobs` / `job_batches` | 0 / 0 |
| Sesi aktif | 7 |
| Timezone DB | `Asia/Jakarta` |
| DB lain di server | `tridayaapp_preview` 21 MB, `tridayaapp_testsprite` 13 MB |

Aktivitas terakhir:

| Data | Terakhir |
|---|---|
| Lead | 30 Nov 2026 |
| Proposal | 27 Nov 2026 |
| Project | 9 Nov 2026 |
| Invoice | 27 Okt 2026 |
| Notifikasi | 2 Des 2026 |

### Backup

| Backup | Waktu | Ukuran | Isi |
|---|---|---|---|
| Harian terakhir | 30 Nov 2026 02:00 | 50 MB | DB + `.env` + `storage/app/public` + `public/images`, tanpa private |
| Manual premigrasi | 1 Des 2026 14:32 | 98 MB | DB + `.env` + public + private + template + `public/build` + images |
| Backup DB legacy | 30 Nov 2026 02:30 | 0 byte | gagal, script masih memakai DB lama `db_teknisi` |

Kesimpulan backup:

- Backup penuh terakhir: **1 Desember 2026 14:32**.
- Data 2-4 Desember belum masuk backup.
- Backup harian tidak memasukkan `storage/app/private` (54 MB, 259 file).
- Script `/usr/local/bin/dbteknisi-backup.sh` masih menunjuk `db_teknisi` dan
  menghasilkan 60 file dump 0 byte.
- Passphrase backup ada di file home user (mode 600). Wajib disalin aman.
  Tanpa file itu, backup terenkripsi tidak bisa dibuka.
- Remote `gdrive:` terkonfigurasi dan upload terakhir sukses 30 November.
  Salin konfigurasi/token rclone atau auth ulang di server baru.

---

## 5. Storage dan File Upload

| Folder | Ukuran | Jumlah file |
|---|---|---|
| `storage/app/public` | 44 MB | 55 |
| `storage/app/private` | 54 MB | 259 |
| Total upload | 98 MB | 314 |
| `storage/logs` | 45 MB | log, bukan upload |
| `public/images` | 9,3 MB | 34 file tracked |
| `public/videos` | 34 MB | 5 file tracked |

Isi public terbesar: `documents` 19 MB, `avatars` 15 MB, `meeting-reports`
4,5 MB, `project-documents` 3,2 MB, `covers` 2,9 MB.

Isi private terbesar: `quotations` 12 MB, `documents` 10 MB, `price-requests`
8,5 MB, `leads` 5,5 MB, `surveys` 4,3 MB, `customers` 4,1 MB.

### File di Luar Storage Standar

- `project.zip` 96 MB, masih tracked di git.
- `backups/` 449 MB, gitignored.
- `graphify-out/` 22 MB.
- `storage/app/template-references` 1,4 MB.
- `storage/app/local` 12 KB.
- `storage/app/public/p-3da1017f95f8/` 940 KB, berisi HTML alur bisnis.
- `scratch_test.php` dan `DatabaseSeeder.php` di root.
- `/var/backups/dbteknisi` 3,6 MB, isinya dump 0 byte.
- `public/storage` symlink absolut ke `/var/www/3dyapp/storage/app/public`.
  Wajib dibuat ulang di server baru.

Repo total 2,1 GB: `node_modules` 694 MB, `backups` 449 MB, `vendor` 371 MB,
`storage` 147 MB, `project.zip` 96 MB. `.git` 180 MB.

---

## 6. Cron, Schedule, Script, Patch, Permission

### Schedule Laravel (10 tugas)

- `schedules:remind` tiap menit.
- `followups:remind` 00:00.
- `leads:overdue` tiap jam.
- `meetings:remind` 17:00.
- `proposals:expire` 01:30.
- `documents:purge-trash` tiap jam.
- `gcal:sync` tiap 5 menit.
- `queue:work --stop-when-empty --max-time=50` tiap menit.
- `whatsapp:receive` tiap 30 detik.
- `whatsapp:bot` tiap 30 detik.

### Cron User `yeski`

- `schedule:run` tiap menit.
- `whatsapp:receive` 2x per menit.
- `whatsapp:bot` 2x per menit.
- Backup `scripts/backup-3dyapp.sh` pukul 02:00.

Cron daemon mati sejak 30 November 10:03. Bukti: log scheduler berhenti
30 November 10:03, backup berhenti 30 November, notifikasi terakhir 2 Desember.

### Script Custom

- `scripts/backup-3dyapp.sh` - jalan, tetapi belum memasukkan private.
- `scripts/fix-storage-perms.sh`.
- `scripts/setup-hooks.sh`.
- `scripts/squash-wip.sh`.
- `/usr/local/bin/dbteknisi-backup.sh` - rusak, masih `db_teknisi`.
- `scratch_test.php`, `DatabaseSeeder.php` di root.
- `backups/tab-finance-partial-label.patch` - patch lama.

### Patch Manual di Produksi

Ada 14 file view modified dan 1 komponen untracked:

- `resources/views/components/pt-badge.blade.php` (untracked).
- 14 view memakai `<x-pt-badge>` menggantikan badge PT inline.
- `package-lock.json` modified.

Jika server baru di-deploy dari git, perubahan ini hilang. Commit dulu atau
salin working tree persis, lalu build ulang aset.

### Permission Tidak Standar

- `storage` 2777, world-writable.
- `storage/logs` 777.
- `bootstrap/cache` 2777, owner `yeski`.
- `.env` 660, owner `yeski:www-data`.
- `storage/app/private/inside-sales-archives` 2700.
- Kepemilikan campur `www-data`, `yeski`, `raafi`.
- `storage/fonts` tidak ada. Dompdf perlu dicek saat uji PDF.

### Lainnya

- BIND internal untuk `web.dbteknisi.local`.
- nginx `server_name` memuat `tridayaapp.com`, `web.dbteknisi.local`, dan IP LAN.
- UFW hanya membuka 36 dan 80. Port 443 tidak ada di origin.
- `tridayaapp.com` dijawab Cloudflare error 1001 (origin DNS tidak ditemukan).
- Domain aktif di `APP_URL` berbeda dari `server_name` nginx. Saat ini tetap
  jalan karena nginx hanya punya satu default server.

---

## 7. Integrasi

| Integrasi | Status | Catatan |
|---|---|---|
| Google Login | Aktif | 6 user punya `google_id`, kredensial lengkap |
| Google Calendar | Tidak aktif/bermasalah | 1 credential, 0 credential per user, sync terakhir 3 Desember gagal "belum terhubung (OAuth)" |
| WhatsApp | Terpasang, sedang mati | 4 akun: 1 Meta authorized, 3 Green API, 28 pesan, terakhir 27 November, polling/bot via cron mati |
| WhatsApp webhook Meta | Rusak untuk POST | `META_WA_APP_SECRET` tidak ada, kode fail-closed, semua POST 403 |
| Email | Terkonfigurasi, belum diuji | 9 key SMTP terisi, Postfix hanya loopback, belum ada test kirim |
| PDF/Export | Aktif | dompdf, route PDF proposal/quotation, export my-leads, price-requests, estimator |
| Push Notif | Aktif | VAPID lengkap, 1 subscription, `sw.js` 200, Reverb 101 |
| AI | Aktif | 34 percakapan, `GOOGLE_API_KEY` ada, di luar scope audit |

Catatan WhatsApp:

- Jika produksi memakai Meta, webhook POST tidak akan lolos sampai
  `META_WA_APP_SECRET` diisi.
- Jika produksi memakai Green API, token per akun ada di database. Pastikan
  token masih valid dan polling cron hidup.
- Jangan mengaktifkan dua jalur (webhook Meta dan polling Green API) untuk
  akun yang sama tanpa memastikan tidak ada pesan dobel.

---

## 8. Risiko Pindah

| Prioritas | Risiko | Dampak user |
|---|---|---|
| P0 | Cron/scheduler mati 4 hari | Pengingat follow-up, meeting, proposal kedaluwarsa, pembersih Trash, sync kalender, bot WA tidak jalan |
| P0 | Backup penuh terakhir 1 Desember, harian 30 November, backup DB legacy 0 byte | Data 2-4 Desember dan dokumen privat berisiko hilang |
| P0 | Domain/TLS/DNS belum satu pintu | `tridayaapp.com` error 1001, domain aktif beda dari `server_name`, origin hanya HTTP, tunnel 8093 mati |
| P1 | `APP_KEY` atau `SESSION_DOMAIN` berubah | Semua user logout, token integrasi terenkripsi bisa tidak terbaca |
| P1 | PHP 128M/30s, FPM 5 worker | PDF/export blank atau timeout, halaman mengantre saat ramai |
| P1 | 14 view + 1 komponen belum di-commit | Badge PT berubah atau hilang jika deploy dari git |
| P1 | `META_WA_APP_SECRET` kosong | Pesan masuk Meta ditolak 403 |
| P1 | `storage` 777, `.env` 660, owner campur | Risiko keamanan dan error tulis file setelah pindah |
| P1 | Hanya public yang dicopy | Dokumen privat (quotation, BOQ, bukti bayar, task) hilang |
| P2 | Dua mekanisme queue dan `retry_after` 90 < timeout 120 | Notifikasi atau proses bisa dobel |
| P2 | Log 45 MB, 777, tanpa rotasi | Disk cepat penuh, log sulit diamankan |
| P2 | Redis tidak ada tetapi `REDIS_*` ada | Jika Redis dinyalakan tanpa ekstensi, cache/queue langsung error |
| P2 | Repo 2,1 GB | Transfer lambat, jangan salin `node_modules`/`vendor`/`project.zip` |
| P2 | SSH password aktif, NTP inactive, origin port 80 terbuka | Keamanan dan jam server kurang ideal |

---

## 9. Status per Area (untuk Laporan VPS Baru)

| Area | Status | Catatan |
|---|---|---|
| OS, timezone, jam | PERLU PERBAIKAN | Zona waktu benar, NTP service tidak aktif |
| Firewall dan port publik | PERLU KEPUTUSAN | Hanya 36/80, SSH password aktif, origin 80 terbuka |
| Layanan setelah reboot | GAGAL | Cron mati, layanan lain aktif |
| Modul PHP | LULUS | Ekstensi wajib lengkap |
| Batas PHP-FPM | GAGAL | 128M/30s/5 worker, target 512M/120s/12-16 |
| nginx | PERLU PERBAIKAN | Proxy Reverb benar, HTTPS origin belum ada, body 20M |
| Database | LULUS | 91 tabel, 227 migrasi, `failed_jobs` 0 |
| Redis | TIDAK DIPAKAI | `CACHE_STORE=file`, `QUEUE_CONNECTION=database` |
| `APP_KEY` dan VAPID | LULUS | Ada dan terisi, wajib disalin sama |
| Shortcut storage dan permission | GAGAL | Symlink absolut, folder 777/2777 |
| Reverb | LULUS | Systemd, 8080 lokal, proxy `/app` dan `/apps` |
| Penjadwal | GAGAL | Cron daemon mati sejak 30 November |
| Antrean | GAGAL | Dua mekanisme, `retry_after` lebih kecil dari timeout |
| Backup | GAGAL | Stale, private tidak ikut harian, backup DB legacy 0 byte |
| HTTPS | GAGAL | Publik via Cloudflare, origin HTTP, tidak ada 443 |
| Docker/Portainer | TIDAK BERLAKU | Tidak ada Docker di server lama |
| Integrasi | CAMPURAN | Google Login dan push aktif, Calendar dan WA Meta bermasalah |

---

## Aman pindah / Belum aman

**Belum aman.**

Alasan:

1. Operasional sudah terganggu sekarang: cron mati sejak 30 November, sehingga
   reminder, WhatsApp bot, sync kalender, dan backup tidak berjalan.
2. Backup belum layak jadi titik pindah: backup penuh terakhir 1 Desember,
   harian terakhir 30 November, backup DB legacy 0 byte, dan dokumen privat
   tidak masuk backup harian.
3. Paritas VPS baru belum terbukti: `APP_KEY`, domain, session, VITE Reverb,
   WA secret, permission, dan batas PHP belum diverifikasi di sana.
4. Kode produksi tidak reproducible: 14 view dan 1 komponen belum di-commit.
5. Integrasi WA Meta dan Google Calendar sudah bermasalah sebelum pindah.

### Wajib Disamakan Dulu

- [ ] **APP_KEY sama persis.** Jangan `key:generate`.
- [ ] **Satu domain resmi.** Samakan `APP_URL`, `SESSION_DOMAIN`, nginx
      `server_name`, Google OAuth redirect URI, dan URL webhook WhatsApp.
- [ ] **`SESSION_SECURE_COOKIE=true`**, `SESSION_DRIVER=database` tetap.
- [ ] **Database PostgreSQL 16.x**, restore `tridayadb`, cek 227 migrasi,
      65 user, 20 role, 26 permission, `failed_jobs=0`, timezone
      `Asia/Jakarta`.
- [ ] **Salin upload:** `storage/app/public` 55 file, `storage/app/private`
      259 file, `template-references`, dan `public/images`.
- [ ] **Rebuild `public/build`** dengan `VITE_REVERB_*` yang benar.
- [ ] **Buat ulang `public/storage`** ke path server baru.
- [ ] **PHP 8.3.6 + ekstensi yang sama.** FPM 512M/120s/12-16 worker,
      opcache 256M/validate off.
- [ ] **nginx:** body 25M, `fastcgi_read_timeout` 120s, proxy `/app` dan
      `/apps`, HTTPS permanen di origin.
- [ ] **Layanan:** nginx, php-fpm, PostgreSQL, Reverb `127.0.0.1:8080`
      enabled, satu queue worker, cron `schedule:run`, dan WA polling.
- [ ] **Queue:** pilih satu mekanisme, `retry_after` 150 > timeout 120,
      `queue:restart` setelah deploy.
- [ ] **Cron:** 10 tugas di atas benar-benar jalan sebagai `www-data`,
      timezone WIB, backup 02:00.
- [ ] **Integrasi:** Google Calendar re-auth, `META_WA_APP_SECRET`, token
      Green API, SMTP test + SPF/DKIM, VAPID sama.
- [ ] **Permission:** `storage`/`bootstrap/cache` 775 `www-data`,
      `.env` 600/640 milik web server, `storage/fonts` writable.
- [ ] **Backup:** dump + rsync final saat cutover, sertakan private, salin
      passphrase dan konfigurasi rclone, uji restore ke database terpisah.
- [ ] **Cutover:** turunkan TTL DNS, maintenance mode, sync final, arahkan
      domain, smoke test, simpan server lama 2-3 hari.

### Jangan Dibawa

- `node_modules` dan `vendor`, install ulang di server baru.
- `backups/` kecuali backup penuh terakhir.
- `project.zip`, `graphify-out`, logs, cache, view cache.
- Database `tridayaapp_preview` dan `tridayaapp_testsprite`.
- Tunnel sementara port 8093.
- Docker/Portainer, karena tidak ada di server lama.
- BIND/Postfix, kecuali memang dipakai kantor.

---

## Checklist Uji Setelah Cutover

- [ ] `GET /up` mengembalikan 200.
- [ ] Login password dan Google berhasil.
- [ ] Upload dokumen, buka lewat `public/storage`, dan download berhasil.
- [ ] Cetak PDF proposal dan quotation berhasil.
- [ ] Export Excel/CSV berhasil.
- [ ] Lonceng notifikasi: buka dua browser, kirim satu notifikasi, keduanya
      menerima.
- [ ] WhatsApp: satu pesan masuk dan satu pesan keluar berhasil.
- [ ] Google Calendar: `gcal:sync` berhasil tanpa error OAuth.
- [ ] Email percobaan terkirim dan tidak masuk spam.
- [ ] Queue: dispatch satu job, pastikan diproses tepat satu kali.
- [ ] Scheduler: jalankan satu reminder manual, jam sesuai WIB.
- [ ] Backup: jalankan script, cek isi tar, restore ke database uji.
- [ ] Reboot server: semua layanan kembali aktif, cron hidup, Reverb bisa
      koneksi 101.

---

## Riwayat

| Tanggal | Keterangan |
|---|---|
| 2026-12-04 | Audit read-only server lama, dokumen dibuat dan di-commit |
