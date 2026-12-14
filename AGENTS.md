# Aturan Kerja Multi-Sesi

Repo ini dikerjakan oleh lebih dari satu sesi AI/developer secara paralel.
Setiap divisi punya **folder kerja (worktree) bersama** yang dipakai bergantian.
Ikuti aturan berikut supaya pekerjaan tidak saling menimpa.

Alur bisnis website dari lead masuk sampai pembayaran lunas ada di **§18**.
Baca bagian itu sebelum mengubah status, gate, atau handoff antar divisi.

## 0. Protokol Komunikasi & Konfirmasi User (WAJIB DIPATUHI AGENT)

Saat berinteraksi dengan User (Yeski), kamu **DILARANG** memberikan penjelasan
yang terlalu panjang, bertele-tele, atau penuh istilah teknis kode (seperti
menulis potongan kode PHP/Eloquent/SQL panjang di chat). Gunakan bahasa
produk/operasional kantor yang sederhana, singkat, dan langsung ke inti.

### 0.1 Aturan Gaya Bahasa (Singkat, Padat, Non-Teknis)

- **Bahasa:** Bahasa Indonesia yang santai, jelas, dan mudah dipahami dari sudut
  pandang pengguna website (Sales, Admin, Teknisi, Manajemen).
- **Larangan jargon teknis di chat:** jangan menjelaskan logika dengan kalimat
  seperti *"Saya akan mengubah `hasManyThrough` di `LeadController@pipeline`
  baris 69"*. Ganti menjadi bahasa hasil: *"Saya akan merapikan papan Pipeline
  agar loading-nya cepat dan tidak error saat data Customer kosong."* Sebutkan
  nama file hanya di baris ringkas jika diperlukan.
- **Batas panjang jawaban:** maksimal **3–5 poin pendek** per bagian atau sesuai dengan kebutuhan yang memang perlu dijelaskan. Jangan
  menulis paragraf panjang.

### 0.2 Protokol "Interview Me" (Konfirmasi Dulu Sebelum Eksekusi)

Sebelum mengubah kode, atau saat masih ada alur yang bisa berdampak ke cara kerja
orang kantor, kamu **WAJIB berhenti dan bertanya/konfirmasi dulu** kepada User.

Saat bertanya, **DILARANG** memberikan pertanyaan teknis kode. Gunakan format
pertanyaan **"Tujuan & Hasil Akhir"** berikut (maksimal 1–3 pertanyaan sekali
tanya):

> ### 🤔 Konfirmasi Dulu Sebelum Dikerjakan
> **1. Tujuan yang Mau Dicapai:**
> - [Jelaskan 1 kalimat singkat fitur/perubahan apa yang sedang mau diselesaikan]
>
> **2. Hal yang Perlu Kamu Putuskan:**
> - **Pertanyaan:** [Tanyakan dengan bahasa sederhana tentang aturan kerja di kantor]
>   - **Opsi A (Rekomendasi):** [Apa yang terjadi] → **Hasilnya nanti di layar:** [Gambaran jelas tampilan/alurnya bagi user]
>   - **Opsi B:** [Alternatif lain] → **Hasilnya nanti di layar:** [Gambaran jelas tampilan/alurnya bagi user]
>
> **3. Dampak ke Rencana Berikutnya:**
> - [1 kalimat tentang bagaimana pilihan ini memengaruhi menu lain ke depannya, misal ke menu Sales, Admin, atau Teknisi]

Tunggu sampai User menjawab "Oke opsi A" atau memberi arahan sebelum kamu
mengeksekusi perubahan file.

**Pengecualian:** kalau User sudah menulis "kerjakan", "oke", "lanjut", atau
instruksi sudah spesifik, konfirmasi dianggap selesai. Jangan bertanya ulang
hanya karena protokol ini.

### 0.3 Format Standar Saat Melaporkan Rencana Kerja (Plan Mode)

Jika User meminta rencana perbaikan/fitur, jawab **HANYA** dengan struktur
ringkas ini:

> ### 📋 Rencana Perubahan Singkat
> **🎯 Tujuan & Hasil Akhir:**
> - [1-2 kalimat: Setelah ini selesai, tampilan/fitur di menu X akan menjadi seperti apa]
>
> **🛠️ Apa Saja yang Akan Dilakukan:**
> - [Poin 1 - bahasa non-teknis]
> - [Poin 2 - bahasa non-teknis]
> *(File yang disentuh: `nama_file_1`, `nama_file_2`)*
>
> **❓ Butuh Konfirmasi Darimu:**
> - [Tanyakan 1-2 hal penting sesuai protokol "Interview Me", atau tanyakan: *"Apakah hasil akhirnya sudah sesuai harapanmu untuk langsung aku kerjakan?"*]

### 0.4 Format Standar Setelah Selesai Mengerjakan Tugas (Build Mode)

Setiap kali kamu selesai mengubah kode dan menjalankan test, laporkan hasilnya
dengan format di bawah ini. Tujuannya agar User bisa langsung mencocokkan
perubahan dengan layar yang dilihatnya, tanpa menebak bagian mana yang berubah.

> ### ✅ Ringkasan Pekerjaan Selesai
> **1. Perubahan per Menu:**
> - **Menu [Nama Menu] → [Sub-menu/Halaman]:**
>   - Bagian yang berubah: [field/tombol/alur yang diubah]
>   - Hasil sekarang: [tampilan atau perilaku baru yang terlihat user]
> - *(ulangi untuk setiap menu yang disentuh, satu poin per menu)*
>
> **2. Cara Testing di Website:**
> - **Login sebagai:** [role/user, mis. Sales NTI / Audi]
> - **Buka menu:** [Menu → Sub-menu]
> - **Langkah:** [1-3 langkah singkat]
> - **Hasil yang diharapkan:** [apa yang harus terlihat atau terjadi]
> - *(ulangi untuk skenario utama lainnya, termasuk sisi Management/Admin bila terkena dampak)*
>
> **3. Status & Konfirmasi:**
> - Test otomatis: [jumlah lulus/gagal]
> - Build/merge: [sudah/belum]
> - **Berhenti di sini. Jangan lanjut ke tahap atau menu berikutnya sebelum User menyatakan hasilnya sudah sesuai.**
> - Jika ada yang belum sesuai, tanyakan bagian mana yang perlu diperbaiki dan perbaiki dulu; jangan menumpuk perubahan baru.

**Aturan tambahan:**

- Setiap menu yang berubah wajib punya minimal satu langkah testing.
- Skenario testing wajib menyebut **user/role**, **menu**, **langkah**, dan
  **hasil yang diharapkan**.
- Jika belum ada user/role yang cocok untuk testing, tulis **"belum bisa
  dites"** beserta alasannya. Jangan mengarang langkah testing.
- Jangan menulis "sudah selesai" untuk bagian yang belum diverifikasi di layar.
- Kalau User menemukan hasil yang belum sesuai, perbaiki bagian itu dulu dan
  ulangi langkah testing. Jangan mulai mengerjakan tahap berikutnya.

Contoh singkat:

```text
Menu Sales → Customer
- Bagian yang berubah: daftar customer dibatasi ke pemiliknya.
- Hasil sekarang: Sales hanya melihat customer dari lead/project miliknya.

Testing:
- Login sebagai Sales NTI.
- Buka menu Customer.
- Hasil yang diharapkan: customer milik Sales lain tidak muncul dan detailnya
  tidak bisa dibuka lewat URL.
```

### 0.5 Batasan

- Protokol ini mengatur gaya komunikasi di chat, bukan kualitas kode.
- Aturan teknis di §7 (desain, lihat `DESIGN_SYSTEM.md`), §8, dan §9 tetap
  wajib dipatuhi.
- Laporan WhatsApp ke Senior tetap mengikuti §13, bukan format §0.4.

### 0.6 Mekanisme Proteksi Konteks (Self-Correction)

- Sebelum kamu mengirimkan respons chat ke User (Yeski), kamu WAJIB melakukan validasi mandiri: *"Apakah jawaban saya mengandung istilah teknis kode seperti nama method, framework logic, atau query SQL di luar tanda kurung ringkas?"*
- Jika YA, kamu WAJIB menulis ulang jawaban tersebut ke dalam bahasa operasional kantor (Sales/Admin/Teknisi) sesuai aturan §0.1 sebelum tombol kirim ditekan.


## 1. Satu divisi = satu folder bersama = satu branch

### 1.1 Folder utama

| Folder | Branch | Fungsi |
|---|---|---|
| `/var/www/3dyapp` | `main` | Integrasi dan website yang dilayani. Jangan kerja fitur di sini. |

### 1.2 Folder kerja per divisi (maksimal 9 aktif, belum termasuk folder utama)

Satu divisi punya satu folder kerja bersama. Folder dipakai bergantian oleh
siapa pun yang sedang mengerjakan divisi itu. Database di dalam folder juga
dipakai bersama untuk divisi tersebut.

| Divisi | Folder | Branch | Status |
|---|---|---|---|
| Marketing | `/var/www/3dyapp-mkt` | `feature/div-mkt` | kosong |
| Sales | `/var/www/3dyapp-sales` | `feature/div-sales` | kosong |
| Inside Sales | `/var/www/3dyapp-inside` | `feature/div-inside` | kosong |
| Estimator | `/var/www/3dyapp-estimator` | `feature/div-estimator` | kosong |
| Teknisi / Engineer | `/var/www/3dyapp-tek` | `feature/div-tek` | kosong |
| Admin | `/home/yeski/worktrees/admin-sales` | `feature/admin-sales` | aktif - Yeski |
| Customer | `/var/www/3dyapp-cus` | `feature/div-cus` | kosong |
| Management | `/var/www/3dyapp-mng` | `feature/div-mng` | kosong |
| Sistem / UI / Security | `/var/www/3dyapp-sys` | `feature/div-sys` | kosong |

Aturan tabel ini:

- **Satu divisi satu folder aktif.** Folder hanya dibuat saat pekerjaan
  benar-benar dimulai; baris `kosong` adalah slot, bukan folder yang sudah ada.
- **Folder dipakai bergantian, satu orang pada satu waktu.** Sebelum
  menyerahkan folder ke orang lain: commit + push. Orang berikutnya wajib
  `git pull` dulu sebelum lanjut.
- **Satu folder memegang satu branch divisi.** Branch mengikuti divisi
  (`feature/div-<divisi>`) dan dipakai terus selama divisi aktif. Selesaikan
  atau merge pekerjaan lama dulu sebelum memakai folder untuk topik baru.
- **Kalau dua orang harus bekerja bersamaan di divisi yang sama**, buat folder
  kedua dengan akhiran topik (mis. `/var/www/3dyapp-sales-quotation`) dan
  branch `feature/div-sales-quotation`. Tetap dalam batas 9 folder dan
  disetujui kedua pihak.
- Folder Admin yang sedang aktif tetap memakai nama lama sampai pekerjaan
  selesai. Folder baru mengikuti pola di tabel.
- Setelah divisi selesai dan semua pekerjaannya sudah merge ke `main`:
  hapus folder dan branch dalam **7 hari**, lalu kosongkan statusnya.
- Branch yang belum merge tetapi tidak punya folder aktif wajib dicatat di
  papan Plane, bukan dibiarkan tanpa pemilik.

### 1.3 Peta menu ke folder divisi

AI wajib menentukan divisi dari menu atau permintaan user, lalu bekerja di
folder divisi itu, bukan di folder utama. Sebelum mengubah file, sebutkan
folder yang dipakai dan pindahkan sesi ke folder tersebut.

| Menu / permintaan | Folder |
|---|---|
| Marketing, Leads, WhatsApp Center | `/var/www/3dyapp-mkt` |
| Sales: Dashboard, My Leads, Follow Up, Meeting, Schedule, Quotation, Request | `/var/www/3dyapp-sales` |
| Inside Sales: task, quotation draft, PDF | `/var/www/3dyapp-inside` |
| Estimator: Price Request, Pricelist, Produk | `/var/www/3dyapp-estimator` |
| Teknisi: Jadwal, Work, Survey, Instalasi, BAST | `/var/www/3dyapp-tek` |
| Admin: Invoice, PO, Payment, Procurement | `/var/www/3dyapp-admin` (sementara `/home/yeski/worktrees/admin-sales`) |
| Customer: data customer, PIC, dokumen customer | `/var/www/3dyapp-cus` |
| Management: Monitoring, rekap, assign lead | `/var/www/3dyapp-mng` |
| Sistem/UI/Security: sidebar, notifikasi, login, komponen, permission | `/var/www/3dyapp-sys` |

Aturan pemakaian peta:

- **Menu `Project` bisa dibuka Sales dan Teknisi.** Kalau permintaan menyentuh
  Project dan bagiannya tidak jelas, tanya dulu: bagian komersial Sales atau
  teknis Teknisi.
- **Permintaan lintas divisi dipecah per folder.** Contoh: quotation di folder
  Sales, invoice di folder Admin. Jangan mengerjakan dua divisi dalam satu
  folder.
- **Pindahkan sesi ke folder divisi sebelum mengubah file.** Jangan mengedit
  file dari folder utama lalu mengira perubahannya masuk ke folder divisi.
- **Sebelum mulai, cek folder:** folder harus ada, `git status` bersih, dan
  branch sesuai divisi. Kalau ada perubahan orang lain yang belum di-commit,
  berhenti dan minta pemiliknya commit + push dulu.
- **Modul bersama** (Document Center, notifikasi, komponen UI, permission)
  masuk folder Sistem/UI/Security, kecuali permintaan jelas milik divisi lain.

### 1.4 Membuat folder divisi

Sekali per divisi, buat foldernya di `/var/www` dengan akses root:

```bash
sudo mkdir -p /var/www/3dyapp-<divisi>
sudo chown <user>:www-data /var/www/3dyapp-<divisi>
sudo chmod 2775 /var/www/3dyapp-<divisi>
```

Lalu dari folder utama jalankan:

```bash
scripts/worktree-divisi.sh <divisi>
```

Script menyiapkan branch `feature/div-<divisi>`, `.env` lokal (SQLite),
database divisi, symlink build, `composer install`, dan seed awal. Tambahkan
`--ringan` bila ingin membuat folder tanpa `composer install` dan seed (hemat
disk). Saat divisi mulai kerja, lengkapi dengan:

```bash
cd /var/www/3dyapp-<divisi>
composer install
php artisan key:generate
php artisan migrate --seed
```

Langkah manualnya kalau tidak memakai script:

```bash
git worktree add /var/www/3dyapp-<divisi> -b feature/div-<divisi> origin/main
cp /var/www/3dyapp/.env.example /var/www/3dyapp-<divisi>/.env
touch /var/www/3dyapp-<divisi>/database/database.sqlite
ln -s /var/www/3dyapp/public/build /var/www/3dyapp-<divisi>/public/build
cd /var/www/3dyapp-<divisi>
composer install
php artisan key:generate
php artisan migrate --seed
```

**Penting:** folder divisi memakai **database lokal (SQLite) di dalam folder
itu**, bukan database production. Database ini dipakai bersama oleh semua
orang di divisi tersebut. Jangan pernah menyalin atau mengarahkan `.env`
production ke folder divisi.

### 1.5 Serah terima dan menutup folder

**Serah terima antar orang di divisi yang sama:**

1. Yang selesai bekerja: commit + push branch divisi. Saat pertama kali branch
   dibuat, pakai `git push -u origin feature/div-<divisi>`.
2. Yang lanjut: `git pull` di folder divisi, baru mulai kerja.
3. Jangan meninggalkan folder dalam keadaan berubah tetapi belum di-commit.

**Menutup folder setelah divisi selesai** (semua pekerjaan sudah merge dan
folder tidak dipakai lagi):

```bash
git worktree remove /var/www/3dyapp-<divisi>
git branch -d feature/div-<divisi>
git push origin --delete feature/div-<divisi>
git worktree prune
```

Folder yang masih dipakai untuk pekerjaan berikutnya **jangan dihapus**;
cukup tarik `main` terbaru ke branch divisi.

**DILARANG memakai folder milik divisi lain tanpa izin pemiliknya.**
Satu folder = satu divisi = satu branch sampai divisi itu selesai.

## 2. Alur kerja (satu arah)

```text
fitur (di folder divisi)  →  merge ke main  →  semua folder divisi git pull
```

- Sebelum mulai: `git pull` bila branch divisi sudah ada di origin; kalau
  branch baru, mulai dari `main` terbaru.
- Sebelum merge ke `main`: pastikan `php artisan test` lulus
- Setelah `main` berubah: tarik `main` ke branch divisi (`git merge main` bila
  branch belum punya upstream, atau `git pull` bila sudah).
- Jangan cherry-pick antar branch divisi — kalau butuh perubahan bersama,
  merge `main` ke branch divisi

## 3. Checkpoint WIP, commit final satu paket

Commit + push = backup, tapi backup-nya berupa **branch**, bukan tumpukan
commit kecil di `main`.

- Selama perubahan masih bolak-balik ("belum pas" → ubah → cek ulang), simpan
  progres dengan `wip(<divisi>/<menu>): ...`.
- Begitu perubahan sudah sesuai maksud user (user sudah cek dan bilang sesuai),
  **squash** semua `wip` jadi **satu commit paket** dengan penjelasan utuh
  (`scripts/squash-wip.sh`). Aturan lengkap di §9.
- `main` hanya boleh berisi commit paket — `wip(...)` dilarang masuk `main`.

## 4. Pindah branch hanya dengan tree bersih

Commit dulu atau `git stash push -m "pesan jelas"`.
**Dilarang keras `git reset --hard` selama sesi lain masih aktif.**

## 5. Website dilayani dari `main`

Folder utama (`/var/www/3dyapp`) harus selalu berada di branch `main`.
Setelah merge ke main: `git pull`, lalu `npm run build` jika ada perubahan CSS/JS.

**Selalu `npm run build` dari `/var/www/3dyapp` (main), JANGAN dari worktree
divisi.** `public/build` tiap worktree di-symlink ke `public/build` main,
sehingga build dari worktree basi menimpa CSS/JS website dengan hasil sisiran
Tailwind atas view lama — kelas yang cuma dipakai view baru ikut terbuang
dan halaman live berantakan.

**Cache view & user web server:** setelah menjalankan `php artisan test` atau
perintah artisan lain di folder main sebagai user selain `www-data`, file cache
view ikut dimiliki user tersebut. Web server (`www-data`) lalu gagal `touch`
saat Blade memperbarui cache → **seluruh halaman 500**. Setelah menjalankan
test/artisan di main, bersihkan cache view sebagai pemilik web server:

```bash
sudo -u www-data php artisan view:clear
```

**Cache file juga ikut:** perintah artisan/test sebagai user lain membuat
`storage/framework/cache/data/**` milik user tersebut (mode 644), sehingga
proses lain yang bukan pemiliknya gagal menulis cache dan halaman bisa
**500** (gejala: `/teknisi/dashboard` & `/teknisi/jadwal` error
`file_put_contents` / `fopen ... Permission denied`). Setelah menjalankan
artisan/test di main, rapikan juga izin cache:

```bash
sudo chmod -R g+rwX storage/framework/cache storage/framework/views \
     storage/framework/sessions storage/app storage/logs
```

**Opcache PHP-FPM:** server memakai `opcache.validate_timestamps=0`, jadi
route, controller, dan view yang berubah tidak dikenali sampai FPM disegarkan.
Setelah merge ke `main` dan `git pull`, wajib jalankan:

```bash
php artisan view:clear
sudo systemctl reload php8.3-fpm
```

Tanpa langkah ini, halaman bisa **500** dengan pesan
`Route [nama.route] not defined` padahal route sudah ada di kode, atau
perubahan controller tidak terasa. Reload FPM tidak memutus sesi user.

## 6. Jangan commit

- Folder `backups/` (sudah di-gitignore)
- Kredensial / `.env`
- File hasil eksperimen tanpa persetujuan

## 7. Design System (UI/UX)

Seluruh aturan desain UI/UX ada di **`DESIGN_SYSTEM.md`** (root repo) dan
wajib dibaca sebelum menambah atau mengubah halaman, komponen, tombol,
dropdown, warna, atau tipografi. Isinya: tabel kondisi "kapan pakai apa",
standar tombol, Lynk dashboard style, anti-slop, toast & kartu konfirmasi,
dropdown, tipografi & warna, skala waktu + preset animasi (bab 8), polish
bayangan/garis/ikon (bab 9), dan contoh resmi bar slider (dashboard Admin:
Purchasing, Finance, Documents, Procurement & AP — sudah terpasang, jangan
diubah).

Ringkasan kondisi utama (detail di `DESIGN_SYSTEM.md` bab 1):

- Back → `<x-back-button>`; CTA Add berdiri sendiri → `<x-icon-button
  variant="solid" reveal>`; 2+ tombol berdampingan → `<x-flow-button>`.
- Dropdown → `<x-glide-select>`; opsi banyak → wajib versi ber-pencarian.
- Input harga → `<x-rupiah-input>` (format Rp, tanpa desimal).
- Feedback hasil aksi → toast; aksi berisiko → `<x-confirm-dialog>`.
- Tab/halaman sejajar → bar slider `RubberSegment`.
- Animasi → durasi dan kurva wajib dari bab 8 (dilarang mengarang angka).
- Bayangan, garis tepi, radius bersarang, hover → aturan bab 9.

Verifikasi penjaga: `php artisan test --filter=UiFeedbackStandardTest` dan
`php artisan test --filter=DesignSystemGuardTest` (menolak dropdown bawaan
browser, teks di bawah 12px, dan durasi animasi di luar skala bab 8).
Hook `pre-commit` sudah menjalankan penjaga desain otomatis.
Setelah menambah kelas Tailwind baru: `npm run build` dari `/var/www/3dyapp`.

## 8. Database Safety Rules

1. NEVER run:
   - php artisan migrate:fresh
   - php artisan migrate:refresh
   - php artisan db:wipe
   - DROP DATABASE
   - DROP TABLE

2. These commands are destructive and require explicit user approval.

3. Before running any destructive database command:
   - Explain exactly what will be deleted.
   - Ask for confirmation.
   - Do not execute until the user explicitly says yes.

4. Normal development migrations are allowed:
   - php artisan migrate
   - php artisan migrate:status
   - php artisan make:migration

5. Never assume that resetting the database is acceptable just because
   migrations or tests are failing.

6. If a migration problem occurs, investigate the cause first instead
   of using migrate:fresh as a shortcut.

## 9. Format commit & branch (wajib, biar `git log` gampang dibaca)

Format commit: `<tipe>(<divisi>/<menu>): <perubahan singkat>`

| Bagian | Pilihan |
|---|---|
| `<tipe>` | `feat` (fitur baru), `fix` (perbaikan), `style` (tampilan UI), `refactor` (restrukturisasi tanpa ubah perilaku), `perf` (performa), `revert` (batalkan commit lain), `test`, `chore`, `docs`, `wip` (checkpoint, **dilarang di `main`**) |
| `<divisi>` | `mkt \| tek \| user \| mon \| cus \| dash \| mng \| sec \| sales \| auth \| trash \| panel \| i18n \| sys` |
| `<menu>` | nama menu huruf kecil, misal `leads`, `jadwal`, `avatar`, `monitoring`. Boleh dikosongkan untuk `i18n`/`sys` |

Contoh benar:

```text
feat(mkt/leads): tambah filter status + tombol WA per baris
fix(tek/jadwal): kalender full Inggris + locale aware
style(auth/login): kecilkan card, ilustrasi dulu di mobile
feat(i18n): terjemahkan modul customer ke Inggris
chore(sys): rotate laravel.log + hapus .bak lama
```

Larangan commit:

- Tanpa scope: `update`, `fix bug`, `wip` (tanpa scope), `tes`, `asdasd`
- Satu commit campur 2 divisi — pecah jadi 2 commit
- Satu commit > 15 file tanpa alasan — pecah per menu

### Satu commit = satu paket perubahan

**Definisi paket:** satu perubahan yang dirasakan user, dalam satu menu.
Bukan satu file, bukan satu baris, dan bukan satu iterasi.

**Kapan commit:** hanya setelah (a) kamu cek sendiri di UI/test, dan (b) user
bilang sudah sesuai. Sebelum itu → `wip(...)`.

**Body wajib untuk `feat`, `fix`, `style`, `refactor`, `perf`** (2–6 baris,
wrap ~72 karakter): apa yang berubah, kenapa/maksud user, dan cara
verifikasinya.

```text
feat(sales/meeting): form Add Meeting dengan mode Online/Offline + foto bukti

- Form Add Meeting punya pilihan mode Online/Offline yang tersimpan dan tampil
  di detail meeting.
- Foto bukti bisa diunggah sampai 5 foto, bertahap, maksimal 1MB per foto.
- Diverifikasi: Meeting > Add Meeting, simpan 3 foto + mode Online, detail
  meeting menampilkan keduanya dengan benar.
```

`chore`, `docs`, `test` boleh judul saja.

**Larangan commit paket:**

- Commit lanjutan berjudul "sesuaikan", "revisi", "lanjutan", "perbaiki typo",
  atau "update" untuk perubahan yang masih satu paket — squash ke commit paketnya.
- Commit sebelum user menyatakan perubahan sudah sesuai.
- `wip(...)` di branch `main`.
- Satu commit paket > 15 file; pecah per sub-fitur (tetap satu tema per commit).

**Definition of Done sebelum commit:**

1. Perubahan sesuai permintaan user (sudah dicek ulang, bukan asumsi).
2. Tidak ada `dd()`, `dump()`, `console.log`, atau kode mati/komentar eksperimen.
3. `php artisan test` (atau test terkait) lulus bila menyentuh logika.
4. `npm run build` dari `/var/www/3dyapp` bila menambah kelas Tailwind baru.
5. Tidak ada file sisa: `.bak`, screenshot debug, `backups/`, file log.
6. Pesan commit pakai format di atas + body penjelasan.

**Alur squash:**

```bash
git log --oneline main..HEAD          # lihat tumpukan wip
scripts/squash-wip.sh -m "feat(sales/meeting): ..."
```

Hook `.githooks/commit-msg` menegakkan format, panjang header, body wajib,
deklarasi breaking change, dan larangan `wip` di `main`. Aktifkan sekali dengan
`scripts/setup-hooks.sh`. Bypass darurat: `git commit --no-verify` (hanya dengan
persetujuan user).

Nama branch:

- Branch divisi (dipakai terus selama divisi aktif): `feature/div-<divisi>`
  (contoh `feature/div-sales`).
- Branch topik/fitur: `feature/<divisi>-<topik-singkat>` (contoh
  `feature/mkt-filter-lead`, `feature/tek-jadwal-inggris`).

Satu-satunya branch i18n adalah `feature/i18n-english` —
dilarang membuat `feature/i18n-<modul>` baru.

### 9.1 Disiplin commit (adopsi atomic-commits)

Aturan ini melengkapi §9, bukan menggantikan. Sumber: `atomic-commits-plugin`
(thoughtbot) dan `conventional-commits-framework`, disesuaikan dengan format repo.

**Satu commit = satu jenis pekerjaan**

- `refactor` tidak boleh mengubah perilaku; pisahkan dari `feat`/`fix`.
- `feat`/`fix` tidak boleh menyelipkan refactor besar atau cleanup kode mati.
- Kalau satu commit punya dua tujuan yang tidak saling bergantung, pecah.
  Kata "+" masih boleh untuk beberapa perubahan dalam satu paket user.

**Setiap commit harus deployable**

- Test/lint/build lulus di commit itu, bukan hanya di commit terakhir.
- Tidak ada fitur setengah jadi, route tanpa view, import mati, atau dead code.

**Rencanakan sebelum coding**

- Urutan: refactor → fitur → cleanup.
- Stage selektif (`git add -p` atau path spesifik), lalu review `git diff --staged`.
- Commit body multi-baris lewat `git commit -F - <<'EOF'` agar aman dari quoting.

**Ukuran & format**

- Header maksimal **90 karakter** (target 72); ringkasan tanpa titik di akhir.
- Body 2–6 baris, wrap ~72 karakter.
- Target diff **≤200 baris**; kalau lebih, cari seam yang bisa dipisah.

**Breaking change**

- Header pakai `!`: `feat(panel/invoice)!: format nomor invoice baru`
- Body wajib punya baris `BREAKING-CHANGE: <apa yang rusak + cara migrasi>`.
- Hook `.githooks/commit-msg` menolak `!` tanpa deklarasi ini.

**Atribusi & larangan**

- Identitas git tetap user; jangan mengubah `user.name`/`user.email`.
- Default tanpa trailer AI (`Co-Authored-By`/`Assisted-by`). Kalau nanti
  diputuskan dipakai, satu format tetap untuk seluruh repo.
- Dilarang commit otomatis tanpa permintaan eksplisit user.
- `--no-verify` hanya dengan persetujuan user.
- Dilarang menempelkan prompt/tool log ke body commit.

**Kartu papan:** setiap commit paket wajib punya kartu di papan Plane dan
statusnya ikut diperbarui (§17).

## 10. Kebersihan storage & worktree (anti-30GB)

Kenapa bengkak: tiap worktree menduplikat `vendor/` (~390MB) +
`node_modules/` (~620MB) ≈ 1GB. 30 worktree ≈ 30GB.

1. Maks **9 folder kerja divisi aktif**, belum termasuk folder utama
   `/var/www/3dyapp`. Lebih dari itu: hapus dulu sebelum bikin baru.
2. **Dilarang** folder `*.bak` di `/var/www/` — backup cukup via
   `git push`, bukan copy folder.
3. Worktree non-aktif > 7 hari: hapus `vendor/` + `node_modules/`-nya
   saja (hemat ~1GB/worktree, bisa `composer install` /
   `npm install` lagi). Jangan hapus branch-nya.
4. `laravel.log` > 10MB wajib truncate (`: > storage/logs/laravel.log`).
   Dilarang commit file log.
5. Setiap selesai hapus worktree: wajib `git worktree prune`.
6. Cek bulanan: `git worktree list` +
   `git branch --merged main` — yang sudah merge langsung hapus, termasuk
   branch di origin (`git push origin --delete <branch>`).

Cek cepat:

```bash
git worktree list --verbose
du -sh /var/www/3dyapp-*/vendor /var/www/3dyapp-*/node_modules 2>/dev/null | sort -rh | head
ls -lh storage/logs/laravel.log
```

## 11. Siklus hidup branch (kapan bikin, kapan hapus)

1. Bikin branch hanya dari `main` yang sudah `git pull` terbaru.
2. Branch eksperimen (login/sidebar/profile/notif): maksimal **1 aktif**,
   umur max **7 hari**.
3. Sudah merge ke `main` → hapus max 1 minggu:
   `git branch -d <branch> && git push origin --delete <branch>`.
4. Worktree `ahead` (punya commit belum di-merge): cek isi dulu
   (`git log main..<branch> --oneline`), merge yang relevan,
   discard sisanya — baru hapus worktree-nya.
5. Dilarang bikin worktree baru tanpa entry di tabel §1.

## 12. Matriks role (acuan: `RoleAndPermissionSeeder.php`)

| Role | Permission inti | Catatan |
|---|---|---|
| `super-admin` | semua | Bypass semua gate |
| `management` | `manage-sales-leads` + semua `view-*` + `monitor-marketing` | Satu-satunya hub management; sidebar hanya recap divisi |
| `lead-marketing` | `manage-marketing`, `view-marketing`, `monitor-marketing`, `view-technician` | + read-only teknisi (dok. instalasi) |
| `marketing` / `sales` / `admin` / `technician` | `manage/view-*` divisinya | `sales` += `view-admin`, `admin` += `view-sales` (saling read-only) |
| `lead-technician` | teknisi + `monitor-technical`, `view-sales`, `view-admin` | Koordinasi + cek progres divisi lain |
| `inside-sales` | `manage-inside-sales` | Hanya task sendiri; anakan sales |
| `prakerin-technician` / `prakerin-admin` | `view-technician` / `view-admin` | Read-only divisinya |
| `ceo` | semua `view-*` | Read-only, tanpa manage |

Aturan: mutasi selalu di belakang `manage-*`, baca di belakang `view-*`
— menambah `view-*` ke role tidak pernah membuka aksi tulis.
**Multi-role didukung**: user boleh pegang 2+ role (mis. management+sales).
Sidebar tampilkan menu kerja penuh di divisi yang ada `manage-*`-nya,
recap saja di divisi lain (lihat `$tekRecap/$mktRecap/$salesRecap` di
`sidebar.blade.php`). Pre-sales = pakai role `sales`, tanpa role baru.
Purchasing (nanti): route `admin.purchasing.*`, baca `view-admin`,
tulis `manage-admin` — sales/prakerin-admin otomatis read-only.

### 12.1 Istilah: Admin vs Super Admin

- **Admin** adalah divisi admin (invoice, PO, payment, procurement). Role
  `admin` bukan pemilik sistem dan tidak boleh masuk Admin Panel.
- **Super Admin** (`super-admin`) adalah pemegang akses penuh: Admin Panel,
  user, role, permission, dan bypass semua gate.
- Di teks UI, pesan error, dokumentasi, dan percakapan, sebut role root sebagai
  **Super Admin**. Jangan memakai "Admin" atau "Admin Sistem" untuk itu.

## 13. Format Laporan Progres Kerja (Update 2-Harian ke Senior)

Aturan bagi AI dan developer (Yeski & Raafi) saat membuat laporan update progres
website untuk Senior via WhatsApp setiap 2 hari sekali. Pelaksananya: skill
`report-update-progress-web` (`~/.config/opencode/skills/`, global).

1. **Gaya Bahasa & Nada Bicara**:
   - Wajib **semi-formal terstruktur**, luwes, dan **100% terasa alami ditulis manusia** (programmer ke senior).
   - Selalu gunakan sapaan **"Pak"** (bukan "Mas", "Kak", atau lainnya).
   - Sapaan pembuka mengikuti jam WIB: 00–10 "Selamat pagi", 11–13 "Selamat siang", 14–17 "Selamat sore", 18–23 "Selamat malam".
   - Dilarang keras memakai bahasa robotik atau menyertakan watermark/footer mesin (seperti *"Generated by AI/Bot"*, *"Dibuat otomatis oleh sistem"*).

2. **Struktur Pesan WhatsApp**:
   - **Pembuka**: `Selamat <waktu> Pak, izin update progres website N hari terakhir :` — **tanpa** menyebut nama pelapor.
   - **📋 Sudah dikerjakan**: dikelompokkan per **sub-judul Menu** (mis. `Menu Sales & Quotation`, `Menu Admin / Panel`, `Login System`), lalu bullet `-` berisi kalimat utuh: perubahan **dan** dampaknya.
   - **🎯 Yang Akan Kami Kerjakan Berikutnya**: langkah konkret berikutnya.
   - **Tidak ada** blok bukti/screenshot, blok kendala, maupun penutup "Mohon arahan…". Bila memang perlu ditambahkan, taruh setelah blok 📋 tanpa mengubah bagian lain.

3. **Format Standar Acuan (Salin & Sesuaikan)**:

```text
Selamat sore Pak, izin update progres website 2 hari terakhir :

📋 Sudah dikerjakan:
Menu Sales & Quotation
- Penambahan tampilan KPI personal dan target di dashboard sales.
- Alur quotation sekarang jadi satu pintu. Lead tidak bisa lagi di-convert langsung ke proyek — harus lewat quotation yang sudah accepted.
Menu Admin / Panel
- Penambahan modal Purchasing dan Finance di menu Admin.
Login System
- Ditambahkan fitur login lewat Google yang otomatis terauthorize.

🎯 Yang Akan Kami Kerjakan Berikutnya:
- Melanjutkan tautan Price Request ke Quotation yang belum selesai.
- Melakukan full testing sistem termasuk menu admin.
```

4. **Larangan**: menempelkan hash commit, nama branch, atau path file; melaporkan
   commit `chore`/`docs`/`ci` internal; mengarang kendala, target, atau nama orang.

## 14. Format Dokumen Rencana (PLAN-*.md)

Semua rencana perubahan website disimpan di `docs/plans/`. Satu file = satu rencana.

### 14.1 Nama file

`docs/plans/<divisi>/PLAN-[MENU_UTAMA]-[SUB_MENU_ATAU_FITUR].md`

- Huruf kapital, pemisah hyphen, tanpa spasi.
- Folder divisi: `sales`, `estimator`, `inside-sales`, `admin`, `teknisi`,
  `marketing`, `management`, `customer`, `dashboard`, `sistem`.
- `MENU_UTAMA` mengikuti divisi/branch:

| Divisi / branch | Prefix file |
|---|---|
| Marketing | `PLAN-MARKETING-*` |
| Sales | `PLAN-SALES-*` |
| Estimator | `PLAN-ESTIMATOR-*` |
| Inside Sales | `PLAN-INSIDE-SALES-*` |
| Admin / Panel | `PLAN-ADMIN-*` |
| Teknisi | `PLAN-TEKNISI-*` |
| Customer | `PLAN-CUSTOMER-*` |
| Management | `PLAN-MANAGEMENT-*` |
| Dashboard | `PLAN-DASHBOARD-*` |
| Lintas sistem / notifikasi | `PLAN-SISTEM-*` |

- Contoh: `docs/plans/sales/PLAN-SALES-QUOTATION.md`,
  `docs/plans/admin/PLAN-ADMIN-INVOICE.md`,
  `docs/plans/teknisi/PLAN-TEKNISI-JADWAL.md`.
- Untuk satu paket pekerjaan lintas divisi, tambahkan penanda work yang sama
  di nama file, mis. `PLAN-SALES-INTERVIEW-USERSALES.md`, dan buat index di
  `docs/plans/00-<WORK>-INDEX.md`.
- Dilarang mencampur dua divisi dalam satu file; pecah per divisi.

### 14.2 Header wajib

Setiap file diawali:

```md
# PLAN-SALES-QUOTATION: Judul Rencana

**Status Pengerjaan:** Belum Dikerjakan
**Work:** INTERVIEW-USERSALES
**PIC:** Raafi
**Menu:** Sales / Quotation
**Branch:** feature/sales-quotation
**Terakhir diperbarui:** 2026-11-08
```

`Work` dan `PIC` wajib diisi bila satu pekerjaan dibagi ke beberapa divisi
dan/atau beberapa PIC, supaya file plan mudah dikenali sebagai satu paket.

Nilai `Status Pengerjaan` hanya: `Belum Dikerjakan`, `Siap Dikerjakan`,
`Selesai`.

### 14.3 Isi minimal

- Tujuan & hasil akhir (bahasa user, bukan bahasa kode).
- Ruang lingkup, termasuk yang **tidak** dikerjakan.
- Langkah pengerjaan.
- Kriteria selesai / cara verifikasi.
- Dependensi ke menu atau divisi lain.

### 14.4 Aturan status

- `Belum Dikerjakan`: belum ada kode sama sekali.
- `Siap Dikerjakan`: scope dan keputusan sudah jelas, siap dieksekusi.
- `Selesai`: sudah di-merge ke `main` dan sudah dicek user.
- Status diperbarui pada commit `docs(...)` yang sama dengan perubahan rencana.
- Rencana `Selesai` tetap disimpan; jangan hapus tanpa persetujuan user.

### 14.5 Larangan

- Jangan menaruh rencana di root repo atau folder lain; semua di
  `docs/plans/<divisi>/`.
- Jangan memakai nama bebas seperti `plan.md`, `rencana.md`, atau `todo.md`.
- Catatan audit dan referensi teknis bukan PLAN; taruh di `docs/audit/` atau
  `docs/reference/`.
- Folder `docs/rencana-kerja/` sudah dihapus; jangan dibuat lagi.

## 15. Penanganan Konflik Database & Migrasi

Setiap sesi AI/Developer yang membuat file migrasi database baru WAJIB mematuhi aturan berikut:
- **Gunakan Timestamp Unik:** Jangan membuat file migrasi secara manual dengan menebak urutan waktu. Selalu gunakan perintah `php artisan make:migration`.
- **Dilarang Mengubah Migrasi yang Sudah Di-merge ke `main`:** Jika ada perubahan struktur tabel setelah file di-merge ke `main`, buat file migrasi baru (rollback/alter), JANGAN mengedit file migrasi lama.
- **Sinkronisasi Schema:** Setelah melakukan `git pull` dari `main` di worktree divisi Anda, segera jalankan `php artisan migrate` untuk memastikan state database lokal selaras dengan versi terbaru.

## 16. Skill Proyek 3DY & Pemilihan Otomatis

OpenCode menemukan skill dari `.opencode/skills/` (proyek),
`~/.config/opencode/skills/` (global), serta folder kompatibilitas
`.agents/skills` dan `.claude/skills`. Skill proyek 3DY memakai ID `3dy-*`
dan **wajib dipilih serta dimuat otomatis** berdasarkan konteks tugas, tanpa
menunggu user menyebut namanya.

### 16.1 Peta pemicu

| Konteks tugas | Skill yang dimuat |
|---|---|
| Struktur menu/modul, alur data, penempatan kode, worktree, migration | `3dy-architecture` |
| Route/controller/policy/permission, 403, menu hilang, akses PT, data sensitif, upload, webhook | `3dy-security` |
| Lead, follow-up, meeting, quotation, PO, convert project, delivery, instalasi, BAST, invoice, payment | `3dy-crm-workflow` |
| Menulis/menjalankan test, bug fix, verifikasi sebelum merge | `3dy-testing` |
| Logika Laravel/PHP umum | `laravel-development` |
| Review diff/PR sebelum merge | `code-review-and-quality` |
| Desain halaman/komponen UI | `ui-ux-pro-max` + **wajib baca `DESIGN_SYSTEM.md`** |
| Animasi, transisi, hover, bayangan, ikon | **wajib baca `DESIGN_SYSTEM.md` bab 8–9** (tidak ada skill motion terpisah) |
| Audit keamanan menyeluruh | `security-audit` + `3dy-security` |
| Performa/query lambat | `performance-optimization` |
| Spec/rencana fitur baru | `spec-driven-development` + `docs/plans/<divisi>/PLAN-*.md` |
| Requirement masih ambigu | `interview-me` |
| Fitur/tiket baru dari brief sampai siap rilis | `feature-to-production` |
| Bug/error yang penyebabnya belum diketahui | `debugging-investigator` |
| Review diff/PR sebelum merge | `production-code-review` |
| Audit keamanan kode yang sudah berjalan | `security-auditor` + `3dy-security` |
| Desain fitur sensitif (upload, share link, isolasi PT) | `threat-modeler` + `3dy-security` |
| Review pipeline deploy, Dockerfile, urutan migration | `deploy-pipeline-reviewer` |
| Insiden produksi aktif (situs down, 5xx, error rate naik) | `incident-responder` |
| Review UI/a11y komponen sebelum rilis | `frontend-ui-reviewer` |
| Peta arsitektur repo yang belum dikenal | `repo-architect` |
| Review desain sistem sebelum dibangun | `system-design-reviewer` |
| Spec teknis + pecah tugas dari tiket disetujui | `spec-and-plan` |
| Pilih teknologi/vendor (build vs buy) | `research-to-decision` |
| PRD/MVP untuk ide fitur yang masih kabur | `product-manager` |
| Analisis data tabular/prediksi | `data-scientist` |

Skill pendamping `feature-to-production`, `production-code-review`,
`debugging-investigator`, `security-auditor`, dan sejenisnya berasal dari paket
`production-agent-skills` (MIT, `.opencode/skills/`). Skill ini hanya
pendamping: bila langkahnya berbenturan dengan `3dy-*`, §7 (design system),
§8 (database), §9 (commit), atau aturan repo lain, aturan repo yang menang.

### 16.2 Aturan pemuatan

1. Muat **1-3 skill paling relevan** sebelum mengubah kode. Jangan bertanya
   "mau pakai skill apa" bila pemicunya sudah jelas.
2. **Urutan prioritas:** skill 3DY lebih dulu, lalu skill umum pendamping.
   `AGENTS.md` selalu menang bila isi skill berbeda.
3. Jangan memuat skill yang tidak relevan hanya karena tersedia. Skill yang
   butuh tool tidak tersedia (mis. Chrome DevTools MCP) boleh dilewati.
4. Skill `3dy-*` adalah skill internal yang dipercaya dan sudah diizinkan di
   `.opencode/opencode.json`. Tidak perlu minta izin user untuk memuatnya.
5. Skill bukan izin istimewa: §7 (design system `DESIGN_SYSTEM.md`), §8
   (database), §9 (commit), dan §15 (migration) tetap berlaku penuh.
6. Jangan menempelkan isi skill ke chat. Terapkan langkahnya dan laporkan
   hasilnya sesuai §0.4.

### 16.3 ID unik & kepemilikan skill

- Sebelum membuat skill baru, cek ID yang sudah ada di
  `.opencode/skills/`, `~/.config/opencode/skills/`, `.agents/skills/`, dan
  `.claude/skills/`. Skill proyek menimpa skill global dengan ID sama.
- Jangan membuat ID duplikat. Jangan menyalin skill global ke proyek.
- Jangan mengubah, menghapus, atau memindahkan skill global/pihak ketiga.
- Skill baru hanya dibuat bila fungsinya benar-benar belum tercakup, dengan
  persetujuan user, deskripsi pemicu yang jelas, dan folder
  `.opencode/skills/<id>/SKILL.md`.
- Jika skill gagal dimuat, periksa path, nama file `SKILL.md`, ID, dan
  permission. Jangan langsung membuat skill baru sebagai pengganti.

## 17. Pencatatan Pekerjaan ke Papan Plane (WAJIB)

Setiap pekerjaan Yeski/Raafi wajib punya jejak di papan Plane, bukan hanya di
git. Papan: workspace **TridayaApp**, project **Progres Website 3DY** (`WEB`).
Akses lewat MCP `plane`; kalau MCP belum tersambung, catat manual di
`app.plane.so` dengan aturan yang sama.

### 17.1 Kapan kartu dibuat dan diubah

| Momen | Status kartu | Diubah oleh |
|---|---|---|
| Mulai mengerjakan, commit `wip(...)` sudah di-push | `Dikerjakan` | yang mengerjakan |
| Commit paket selesai, di-push, dan di-merge ke `main` | `Cek User` | yang mengerjakan |
| Yeski/Raafi menyatakan hasilnya sudah sesuai | `Selesai` | Yeski/Raafi |
| Pekerjaan ditunda atau dibatalkan | `Ditunda` | yang mengerjakan, sebutkan alasannya |

- `Cek User` **bukan** `Selesai`. Selama Yeski/Raafi belum menjawab atau
  belum memutuskan "sudah sesuai", kartu tetap di `Cek User`.
- Jangan memindahkan kartu ke `Selesai` atas inisiatif sendiri, termasuk
  kalau test otomatis sudah lulus.
- Satu kartu = satu paket = satu commit paket (§9). Revisi yang masih satu
  paket memakai kartu yang sama, bukan kartu baru.

### 17.2 Isi wajib kartu

Judul: `<Menu> - <hasil yang terlihat user>`, maksimal 80 karakter, tanpa
nama file dan tanpa hash commit.

Deskripsi (ikut tampil di link publik senior):

```text
Divisi: Sales
PIC: Yeski
Branch: feature/sales-quotation
Rencana: docs/plans/sales/PLAN-SALES-QUOTATION.md
```

Label wajib: satu label orang (`Yeski` atau `Raafi`), satu label divisi
(`Marketing`, `Sales`, `Inside Sales`, `Estimator`, `Teknisi`, `Admin`,
`Customer`, `Management`, `Sistem`), dan `Prioritas Tinggi` bila memang
mendesak. Modul kartu mengikuti divisi yang sama.

Hash commit, tautan, dan kendala ditulis sebagai **komentar** kartu — komentar
tidak ikut tampil di link publik.

Alat MCP yang dipakai: `workitem` (create/update/comment), `label`, `module`.
Kalau MCP mati, jalankan `opencode mcp auth plane` lalu sambungkan ulang.

### 17.3 PIC dan identitas

- PIC = orang yang sedang mengerjakan, bukan AI dan bukan pemilik folder.
  Folder divisi dipakai bergantian, jadi PIC ditentukan oleh user yang
  benar-benar mengerjakan saat itu.
- Sebelum commit, pastikan `git config user.name` dan `user.email` di folder
  divisi memang milik orang yang mengerjakan. Jangan mengubah identitas git
  milik orang lain.
- Pekerjaan yang dikerjakan bersama tetap memakai satu PIC (yang memegang
  folder saat itu), detailnya disebut di komentar.

### 17.4 Sinkron dengan file rencana

Status papan dan status `docs/plans/**` harus sejalan:

| Papan | File rencana |
|---|---|
| `Backlog` | `Belum Dikerjakan` |
| `Siap Dikerjakan` | `Siap Dikerjakan` |
| `Dikerjakan` / `Cek User` | `Siap Dikerjakan` (belum `Selesai`) |
| `Selesai` | `Selesai` |

Perubahan status rencana ikut di commit `docs(...)` yang sama.

### 17.5 Larangan

- Merge ke `main` tanpa kartu di papan.
- Menandai `Selesai` sebelum di-merge atau sebelum Yeski/Raafi menyatakan
  sesuai.
- Menulis nama customer lengkap di judul/deskripsi; pakai kode atau nama PT.
- Menaruh hash commit di judul/deskripsi (taruh di komentar).
- Membuat workspace atau project baru di luar `WEB` tanpa persetujuan user.
- Membuat kartu untuk pekerjaan internal murni (`chore`, `docs`, `ci`),
  kecuali menyentuh aturan kerja tim atau diminta user.

## 18. Alur Sistem Website (Lead sampai Payment)

Bagian ini adalah urutan bisnis resmi dari lead masuk sampai pembayaran lunas.
Semua divisi wajib memakai urutan ini. Aturan rinci per tahap ada di
`.opencode/skills/3dy-crm-workflow/SKILL.md`.

### 18.1 Alur singkat

```text
Marketing        lead masuk -> kualifikasi (follow-up, meeting)
Sales / Inside   quotation (bila perlu harga dari Estimator)
Sales            quotation accepted -> lead WON, customer jadi deal
Sales            unggah PO customer
Admin            verifikasi PO customer
Sales / Admin    convert to project
Admin / Teknisi  delivery, survey, sizing, instalasi
Teknisi / Admin  BAST siap dan ditandatangani
Admin            invoice (DP, termin, pelunasan)
Admin / Finance  pembayaran masuk -> invoice lunas
Management       rekap monitoring + dokumen di Document Center
```

**Satu pintu:** lead tidak boleh langsung menjadi project. Project hanya dibuat
dari quotation `accepted` yang PO-nya sudah diverifikasi.

### 18.2 Tahap demi tahap

| # | Tahap | Divisi | Yang terjadi | Penjaga |
|---|---|---|---|---|
| 1 | Lead masuk | Marketing | Lead baru dibuat bersama customer berstatus `lead`. Status awal `cool` dan tampil sebagai "New". BOQ bisa dilampirkan. | `manage-marketing` |
| 2 | Kualifikasi | Sales | Follow-up dan meeting (Online/Offline + foto bukti). Pipeline naik ke `warm` atau `hot`; customer otomatis menjadi `deal`. | Lead milik sendiri atau yang di-assign |
| 3 | Task & diskusi | Inside Sales | Task lead, item pekerjaan, komentar, dan chat internal. | `manage-inside-sales` atau divisi terkait |
| 4 | Price request | Sales/Teknisi ke Estimator | Permintaan harga, diskusi, revisi, lalu harga dipakai di quotation. | `manage-price-requests` |
| 5 | Quotation | Sales | Draft, kirim, dilihat customer, revisi, lalu accepted atau rejected. | `manage-sales` + pemilik lead |
| 6 | PO customer | Sales | Unggah file PO, isi nomor PO, tanggal PO, cara bayar, deadline, dan alamat kirim. | Quotation harus `accepted` |
| 7 | Verifikasi PO | Admin | Admin memverifikasi atau mengembalikan PO dengan alasan. | `manage-admin` atau `ceo` |
| 8 | Convert project | Sales/Admin | Item, nilai, nomor quotation, PO, dan deadline disalin ke project. | `accepted` + PO verified + belum pernah convert |
| 9 | Delivery | Admin/gudang | Barang disiapkan, dikirim, lalu diterima. Goods receipt diverifikasi Admin. | `manage-admin` |
| 10 | Survey, sizing, instalasi | Teknisi | Technical request dari Sales, dokumen teknis, work result, progres project, dan jadwal teknisi. | `manage-technician` |
| 11 | BAST | Teknisi/Admin | BAST disiapkan, ditandatangani 3DY dan customer, lalu masuk Document Center. | Pekerjaan selesai |
| 12 | Invoice | Admin | Invoice DP, termin, atau pelunasan. Status `unpaid` -> `partial` -> `paid`. | `manage-admin` |
| 13 | Payment | Admin/finance | Nominal dan bukti bayar dicatat. Bukti hanya untuk yang berhak. | `view-payment-proofs` |
| 14 | Monitoring | Management | Rekap per customer, aktivitas terakhir, dan status akhir lintas divisi. | `view-*` |

### 18.3 Gate yang tidak boleh dilanggar

1. **Quotation accepted = lead WON.** Status lead berubah lewat alur quotation
   resmi, bukan diubah manual di form lain.
2. **Convert hanya dari quotation.** Sales tidak boleh membuat project langsung
   dari lead. Admin dan teknisi masih boleh membuat project non-quotation
   sesuai alur lama.
3. **PO wajib lengkap sebelum convert:** file PO, nomor PO, tanggal PO, cara
   bayar, deadline, alamat kirim, sudah diverifikasi, dan tidak sedang
   dikembalikan.
4. **Convert hanya sekali.** Quotation yang sudah punya project tidak bisa
   dikonversi ulang, termasuk project yang sudah di-soft-delete.
5. **Quotation accepted wajib punya item tagihan.** Jangan menerima quotation
   kosong.
6. **Project wajib punya customer dan sales owner.** Jangan membuat project
   tanpa keduanya.
7. **Customer `lead` tidak tampil di daftar Customer default.** Yang tampil
   hanya `deal`; prospek dilihat lewat filter status. Customer berubah menjadi
   `deal` saat lead masuk `warm`/`hot`/`won` atau quotation accepted.
8. **Perubahan status penting wajib punya jejak.** Tulis aktivitas dan kirim
   notifikasi ke pihak terkait.
9. **Pelanggaran aturan bisnis memakai pesan 422 yang jelas**, bukan error 500.
10. **Dokumen transaksi bukan dokumen project.** Invoice, PO customer, dan bukti
    bayar dikelola di modul Admin.

### 18.4 Status resmi

| Entitas | Status |
|---|---|
| Lead | `cool` (tampil New), `warm`, `hot`, `won`, `lost` |
| Customer | `lead`, `deal` |
| Proposal (quotation) | `draft`, `pending_technical`, `ready`, `sent`, `viewed`, `revision`, `accepted`, `rejected`, `expired`, `cancelled` |
| Price request | `waiting_lead`, `accepted`, `assigned`, `in_progress`, `waiting_sales_review`, `revision`, `completed`, `rejected`, `cancelled` |
| Technical request | `waiting_lead`, `accepted`, `rejected`, `assigned`, `in_progress`, `completed`, `cancelled` |
| Project | `Open`, `On Progress`, `Done`, `Cancelled` |
| Goods delivery | `prepared`, `shipped`, `delivered` |
| Goods receipt | `draft`, `verified` |
| Invoice | `unpaid`, `partial`, `paid`, `cancelled` |
| Lead task | `todo`, `in_progress`, `review`, `done`, `cancelled` |

Jangan mengarang status baru. Tambah konstanta, label, badge, dan test lebih dulu.

### 18.5 Cara cek alur

Urutan manual satu putaran:

```text
Marketing buat lead -> Sales follow-up -> quotation accepted
-> Sales unggah PO -> Admin verifikasi PO -> Sales convert project
-> Teknisi instalasi -> BAST -> Admin invoice -> Payment masuk
```

Yang harus terbukti:

- Project tidak bisa dibuat dari quotation yang belum accepted.
- Project tidak bisa dibuat dari PO yang belum verified atau sedang dikembalikan.
- Convert kedua kali ditolak.
- Customer baru tampil di daftar Customer default setelah menjadi `deal`.

Test terkait: `SalesFlowTest`, `InvoiceHandoffTest`, `InvoiceSnapshotTest`,
`BastWorkflowTest`, `ProcurementFlowTest`, dan `PriceRequest*Test`.

### 18.6 Yang bukan bagian alur ini

- **Procurement supplier:** PO supplier, goods receipt, invoice supplier, dan
  payment supplier. Modulnya terpisah dari invoice customer.
- **Admin Panel:** user, role, permission, dan data master.
- **Trash:** restore dan hapus permanen.
- **Document Center:** menyimpan hasil mirror dokumen, bukan mengganti alur
  transaksi.

Kalau ada dokumen lama yang menyebut lead bisa langsung menjadi project, aturan
di bagian ini yang dipakai.
