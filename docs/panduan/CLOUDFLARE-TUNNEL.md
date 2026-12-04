# Panduan Cloudflare Tunnel 3DY App

- **Tanggal dibuat:** 30 November 2026
- **Tujuan:** menyambungkan domain baru ke server ini lewat Cloudflare Tunnel tanpa membuka port ke internet.
- **Kondisi server:** nginx hanya mendengarkan `127.0.0.1:80`, database dan Redis juga lokal. Tunnel cocok dengan setup ini.

Dokumen terkait: `docs/panduan/CHECKLIST-VPS.md`.

---

## 1. Yang Sudah Disiapkan di Server

- `cloudflared` versi **2026.11.2** terpasang di `/usr/local/bin/cloudflared`.
- Koneksi keluar ke Cloudflare port **7844** sudah diuji terbuka (region1 dan region2).
- nginx melayani `/` (aplikasi), `/app` dan `/apps` (WebSocket Reverb ke `127.0.0.1:8080`).
- Laravel sudah memercayai proxy (`trustProxies(at: '*')`), jadi skema `https` dari Cloudflare terbaca benar.
- Batas upload server **25 MB**, jauh di bawah batas Cloudflare gratis (100 MB).

Belum ada yang perlu diubah di server sampai token tunnel didapat.

---

## 2. Yang Perlu Disiapkan di Dashboard Cloudflare

1. **Domain baru** sudah ditambahkan ke Cloudflare dan nameserver-nya sudah mengarah ke Cloudflare.
2. **Akun Cloudflare** yang punya izin membuat Tunnel.
3. **Zero Trust** diaktifkan sekali (gratis). Kalau diminta membuat nama tim, isi bebas.
4. Putuskan alamat website:
   - root domain, misal `3dyapp.co.id`, atau
   - subdomain, misal `app.3dyapp.co.id`.

---

## 3. Langkah Membuat Tunnel (Dashboard)

1. Buka **Networking > Tunnels** (di UI lama: **Zero Trust > Networks > Tunnels**).
2. Pilih **Create a tunnel**.
3. Pilih **Cloudflared**, beri nama, misal `3dyapp-prod`, lalu **Create tunnel**.
4. Pilih sistem operasi **Debian**, lalu salin perintah instalasi yang muncul. Bentuknya:

   ```bash
   sudo cloudflared service install <TOKEN_PANJANG>
   ```

   Token itu rahasia. Jangan ditempel di chat, dokumen, atau commit.

5. Setelah perintah dijalankan di server, tunggu sampai status tunnel **Healthy**, lalu **Continue**.
6. Buka tab **Routes > Add route > Published application**:
   - **Subdomain:** kosongkan untuk root domain, atau isi `app`.
   - **Domain:** pilih domain baru.
   - **Path:** kosongkan.
   - **Service URL:** `http://127.0.0.1:80`
7. Simpan. Cloudflare otomatis membuat record DNS (CNAME ke tunnel).

---

## 4. Pengaturan Cloudflare yang Disarankan

| Menu | Nilai |
|---|---|
| SSL/TLS > Overview | **Automatic SSL/TLS** (disarankan) atau **Full**. Jangan **Flexible**. |
| SSL/TLS > Edge Certificates | **Always Use HTTPS: On** |
| Network | **WebSockets: On** (bawaan) |
| Speed > Optimization | **Rocket Loader: Off** (sering mengganggu aplikasi JS) |

Catatan: origin memakai HTTP lokal karena koneksi Cloudflare ke `cloudflared` sudah terenkripsi. Mode SSL tetap jangan dibuat `Flexible` sesuai panduan Cloudflare.

---

## 5. Setelah Tunnel Sehat (Dikerjakan Bersama)

Saat domain sudah ditentukan, langkah berikutnya di server:

1. Ganti `server_name` nginx ke domain baru.
2. Perbarui `.env`:
   - `APP_URL=https://<domain>`
   - `REVERB_HOST=<domain>`, `REVERB_PORT=443`, `REVERB_SCHEME=https`
   - `REVERB_ALLOWED_ORIGINS=<domain>`
   - `VITE_REVERB_HOST=<domain>`, `VITE_REVERB_PORT=443`, `VITE_REVERB_SCHEME=https`
   - `SESSION_SECURE_COOKIE=true` (setelah HTTPS aktif)
3. Jalankan `npm run build` dari `/var/www/3dyapp` (bukan dari worktree).
4. Jalankan `php artisan config:cache`.
5. Muat ulang layanan:
   - `sudo systemctl reload php8.3-fpm nginx`
   - `sudo supervisorctl restart 3dyapp-reverb 3dyapp-worker:*`

---

## 6. Verifikasi

- [ ] `https://<domain>` terbuka dan login berhasil.
- [ ] File upload lama terbuka lewat `/storage/...`.
- [ ] Lonceng notifikasi menyala (uji dua browser).
- [ ] Unggah file 15-20 MB berhasil.
- [ ] Cetak PDF dan export Excel berhasil.
- [ ] `cloudflared` aktif setelah reboot (`systemctl is-enabled cloudflared`).

---

## 7. Catatan Penting

- **Tidak perlu membuka port 80/443.** Tunnel hanya membuat koneksi keluar.
- **Batas upload Cloudflare gratis 100 MB**, jadi batas server 25 MB aman.
- **Batas waktu Cloudflare 100 detik** untuk satu permintaan. Proses yang lebih lama (mis. export besar) bisa gagal dengan error 524; pantau lama proses PDF/Excel.
- `cloudflared` berjalan sebagai layanan systemd dan otomatis hidup setelah reboot.
- Kalau tunnel mati, website tidak bisa diakses dari luar, tetapi aplikasi tetap jalan di dalam server.
