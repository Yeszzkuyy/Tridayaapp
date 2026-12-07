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
- Aturan teknis di §7, §7.1, §7.2, §8, dan §9 tetap wajib dipatuhi.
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

## 6. Jangan commit

- Folder `backups/` (sudah di-gitignore)
- Kredensial / `.env`
- File hasil eksperimen tanpa persetujuan

## 7. Tombol (konvensi UI)

Semua tombol di aplikasi ini wajib konsisten dalam bentuk, sudut lengkung (**wajib `rounded-xl`**),
ukuran, feedback interaktif, dan warna agar tidak ada tombol yang terasa belang.

### Peta Aksi Standar:

| Aksi | Pola standar / Komponen | Detail Style |
|---|---|---|
| Simpan / Submit utama (Save) | `<x-primary-button>` | `group relative overflow-hidden rounded-xl bg-accent-600 hover:bg-accent-700 text-white px-6 py-2.5 text-sm font-medium` + shine + `hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95` |
| Batal (Cancel, di form/modal) | `<x-secondary-button>` | `group relative overflow-hidden rounded-xl bg-accent-500 hover:bg-accent-600 text-white px-6 py-2.5 text-sm font-medium text-center active:scale-95` + shine |
| Aksi tabel/baris/filter/navigasi | `<x-icon-button>` | `rounded-xl` — idle putih + border tipis + **ikon berwarna per aksi**, hover fill warna aksi solid + ikon putih + shine + `hover:scale-110 active:scale-95` |
| **CTA utama tunggal per halaman** (New Request, Add Meeting, Add Follow Up, Add Survey, dst.) | `<x-icon-button variant="solid">` | `rounded-xl h-10 bg-accent-600 text-white` + `shadow-accent-500/20` + shine + `active:scale-95`. Ikon `h-4 w-4` stroke 3.5. Animasi `reveal` **opsional** (lihat bawah). |
| **CTA utama dengan efek "flow"** (pill→kotak + lingkaran membesar, mis. Field Work → Add Survey / Add Installation) | `<x-flow-button>` | Port template 21st.dev `flow-button` dengan warna `accent` (varian `neutral` tersedia) + ikon kontekstual (`icon="clipboard-check"`). `h-10 px-8`, `rounded-[100px] hover:rounded-xl`, `border-[1.5px] accent-600/40`, lingkaran `group-hover:w-[220px]` accent, panah keluar kanan. **Maksimal 2 aksi berdampingan**. |
| **Navigasi kembali (Back)** — **STANDAR** | `<x-back-button>` | `rounded-xl`. Idle: surface `bg-[var(--card-bg)]` (JANGAN `bg-white` — override dark-mode `!important` mematikan hover), panah accent. Hover: **panel accent-600 meluncur dari kiri** (`-translate-x-full → 0`, 500ms), teks/panah jadi putih, panah geser kiri dengan bayangan panah tertinggal (delay 100ms). `h-10 pr-4 text-sm font-semibold`, `active:scale-95`, `motion-reduce` dihormati. |
| Hapus / destructive (icon-only) | `<x-icon-button icon="delete">` | `rounded-xl` — idle putih + ikon merah, hover background merah solid + ikon putih |
| Konfirmasi hapus (tombol teks modal) | `<x-danger-button>` | `rounded-xl border border-red-200 text-red-600`, hover background merah solid + teks putih + shine + `active:scale-95` |

**Aturan Bentuk, Radius & Ukuran (Wajib Seragam):**
- **Sudut Lengkung Wajib `rounded-xl`:** Seluruh tombol (`primary-button`, `secondary-button`, `danger-button`, `icon-button`, `add-button`) wajib menggunakan `rounded-xl` (12px). Dilarang keras mencampur `rounded-lg` atau `rounded-md`.
- **Tinggi Elemen:** Tombol teks standar (`primary`, `secondary`, `danger`) memakai `px-6 py-2.5 text-sm font-medium` (tinggi ~40px). Tombol icon-only standar (`<x-icon-button>`) memakai `h-10 w-10` (`size="md"`), dan tombol icon dengan teks (`label="..."`) memakai `h-10 px-4 text-sm font-medium gap-2`. Seluruhnya sejajar 1:1 dengan tinggi field input form (`h-10`).
- **Ukuran ikon tombol berlabel (WAJIB):** ikon memakai **`h-4 w-4` (16px) + `stroke-width="3.5"`** agar sejajar dengan teks `text-sm` (14px) dan terasa tegas. **Dilarang** memakai ikon `h-5 w-5` di tombol berlabel karena membuat ikon terlihat lebih besar dari teksnya. Icon-only tetap `h-5 w-5` + stroke 2.
  - **Rumus ketebalan tampil:** `stroke-width × (ukuran ikon / 24)`. Contoh: 3.5 pada 16px ≈ **2.33px** (tegas); 2.5 pada 20px ≈ 2.08px; 2 pada 20px ≈ 1.67px (terlalu tipis). Saat mengecilkan ikon, naikkan `stroke-width` agar ketebalan tampil tidak ikut menipis.
  - Varian label di `<x-add-button>` wajib ikut aturan ini (`h-4 w-4` + stroke 3.5).
- **Animasi `reveal` (opsional, bukan default):** `<x-icon-button variant="solid" reveal>` meringkas tombol jadi icon-only (`px-2.5`) lalu melebarkan label saat hover (`max-w-0 → max-w-44`, ikon `rotate-90`, 500ms). Pakai hanya bila tombol aksi itu memang berdiri sendiri di header halaman; menu lain cukup varian statis (label selalu tampil). Wajib tetap isi `title`/`aria-label` supaya terbaca saat collapsed, dan `motion-reduce:transition-none` sudah otomatis.
- **Hierarki CTA (WAJIB):** **satu CTA primer per halaman** (`variant="solid"` atau `<x-flow-button>`). Aksi sekunder, baris tabel, filter, dan navigasi wajib icon-only. Jangan menaruh dua CTA primer yang bersaing di header yang sama.
- **Sumber ikon (WAJIB):** nama ikon harus ada di `<x-icon>`. `<x-icon-button>` otomatis fallback ke `<x-icon>` bila nama tidak ada di peta lokalnya, sehingga tombol tidak pernah tampil kosong — tetap cek `title`/`aria-label` tetap terisi.
- **Tombol Back (WAJIB):** semua navigasi kembali memakai **`<x-back-button>`** (label default "Back"), **bukan** `<x-icon-button icon="back" />` atau tombol teks buatan sendiri. Bila satu baris punya CTA + Back (mis. `Edit Customer` + `Back`), pasangkan `<x-flow-button>`/`<x-icon-button variant="solid">` untuk CTA dan `<x-back-button>` untuk Back.
- **Flow button:** `<x-flow-button>` (pill → kotak + lingkaran membesar) maksimal **2 tombol berdampingan**; warna mengikuti `variant` (`accent` default, `neutral` opsional) dan ikon aksi masuk dari kiri saat hover. Ikon `h-4 w-4` stroke 2.5.
- **Feedback Interaktif:** Seluruh tombol wajib memiliki respon sentuhan instan `active:scale-95` dan transisi halus `transition-all duration-300` ditambah efek kilau (*shine effect*).

**Warna per ikon** (tiap ikon punya identitas warna sendiri — biar tombol
berjajar tidak menyatu/monoton) — otomatis dari `icon=` di `x-icon-button`:

| Ikon | Idle | Hover |
|---|---|---|
| `view` | ikon indigo-600 | bg indigo-600 + ikon putih |
| `customer` | ikon sky-600 | bg sky-600 + ikon putih |
| `project` | ikon violet-600 | bg violet-600 + ikon putih |
| `edit` | ikon amber-600 | bg amber-600 + ikon putih |
| `delete` | ikon red-600 | bg red-600 + ikon putih |
| `add`, `sparkles` (positif) | ikon green-600 | bg green-600 + ikon putih |
| `whatsapp` | ikon emerald-600 | bg emerald-600 + ikon putih |
| `mail` | ikon cyan-600 | bg cyan-600 + ikon putih |
| `download`, `upload`, `import`, `print` | ikon teal-600 | bg teal-600 + ikon putih |
| `reset`, `more` | ikon slate-500 | bg slate-600 + ikon putih |
| lainnya (filter/back/search/...) | ikon accent theme | bg accent + ikon putih |

Varian dark mode sudah otomatis di komponen (`dark:bg-slate-800`,
`dark:border-slate-700`, hover warna solid) — jangan tulis ulang di
view. **Semua warna tombol wajib solid** — dilarang warna transparan
(`/15`, `/25`, `bg-white/50`) di light maupun dark mode.
Tooltip pill gelap hanya muncul bila prop `tooltip` diisi eksplisit
(tanpa itu cukup `title` bawaan browser — jangan pasang tooltip di semua
tombol baris tabel, nanti menyala bareng saat satu tombol di-hover).

Efek standar tombol teks (Save/Cancel/konfirmasi): `group relative overflow-hidden` + span shine
(`pointer-events-none absolute inset-0 -translate-x-full -skew-x-12 bg-gradient-to-r
from-transparent via-white/60 to-transparent transition-transform duration-700 ease-out
group-hover:translate-x-full`) + `transition-all duration-300 hover:shadow-xl
hover:shadow-accent-500/50 hover:brightness-110 active:scale-95`.

**Bentuk tombol (wajib):** hanya **Save** (submit utama) dan **Cancel**
(batal di form) yang boleh berupa tombol teks. Semua aksi lain **wajib
icon-only** via `<x-icon-button>` (pakai `label` bila teksnya perlu tetap
terlihat) — jangan tulis ulang, cukup `as`/`icon`/`title` (`href` bila link,
`type="submit"` bila submit):

```blade
<x-icon-button icon="filter" type="submit" title="Filter" />
<x-icon-button as="a" icon="reset" href="..." title="Reset" />
<x-icon-button as="a" icon="view" href="..." title="View" />
<x-icon-button as="a" icon="edit" href="..." title="Edit" />
<x-icon-button icon="delete" type="submit" title="Delete" />
<x-icon-button as="a" icon="add" href="..." label="Add Schedule" title="Add Schedule" />
```

Ikon bawaan komponen: `filter reset leads add import back sparkles view edit
customer project delete search download upload print mail whatsapp more` —
ikon lain pakai slot SVG sendiri.

Aksi baris tabel (view/edit/delete/WA) juga icon-only: `<x-icon-button>` +
`title` (contoh: `title="View details"`). Dilarang tombol teks
macam "Cari", "Lihat", "+ Catat ..." — ganti icon-only.

**Bahasa tombol (wajib):** default **Inggris** via `__('...')`
(`title="Filter"` bukan "Saring", `title="Reset"` bukan "Atur Ulang",
`title="Back"` bukan "Kembali"). Teks Indonesia hanya lewat file
terjemahan, jangan hardcode di view. View lama yang masih Indonesia
dirapikan bertahap setiap menyentuh file itu.

**Larangan:** jangan pakai `bg-slate-*`, `bg-gray-*`, atau `bg-white` sebagai
background tombol — CSS dark-mode global mengoverride kelas tersebut sehingga
tombol menyatu dengan background.

Setiap menambah **kelas Tailwind baru**: jalankan ulang `npm run build` setelah
merge ke main, kalau tidak kelasnya tidak akan ter-compile.

## 7.1 Standar Desain UI/UX ("Lynk Dashboard Style") & Aturan Anti-Filler

Seluruh halaman (terutama Dashboard, Monitoring, KPI, dan List/Detail) wajib mengikuti standar bahasa desain **"Lynk Dashboard Style"** agar tampilan aplikasi konsisten, modern, luwes, kaya grafis fungsional, dan bebas dari teks sampah (*filler text*):

1. **Aturan Global "No Filler Text" & Open Header Style:**
   - **DILARANG** menulis sub-judul dekoratif/basa-basi di bawah judul halaman atau di bawah judul kartu (seperti *"Latest figures from..."*, *"Monitor project status..."*, *"4 indicators"*, *"Summary of your agenda"*).
   - **Open Header Style:** Jangan membungkus sapaan halaman (`"Welcome back, [Name] 👋"`) atau judul utama halaman di dalam kotak/card ber-border. Biarkan menyatu langsung dengan background halaman di sisi kiri, dan letakkan pill tanggal (`rounded-full border px-4 py-2 text-xs font-semibold`) serta tombol aksi utama di sisi kanan sejajar dengan judul.
   - **Topbar Breadcrumb:** Dilarang menduplikasi nama grup/halaman di topbar (gunakan format ringkas `[Icon Grup] / Sub-menu`, dan jangan tampilkan tanggal ganda di topbar kanan).

2. **Anatomi Standar Kartu KPI (Lynk KPI Card):**
   - **Bagian Atas:** Letakkan **Icon Box** (`h-11 w-11 rounded-xl` dengan warna translucent lembut) di **sebelah kiri**, berdampingan langsung (`flex items-center gap-3.5`) dengan Label (`text-[12px] font-medium text-content-secondary`) di atas dan Angka Utama (`text-2xl sm:text-3xl font-extrabold tabular-nums`) di bawahnya.
   - **Bagian Tengah (Trend Text):** **DILARANG** memasang garis pembatas horizontal (`border-t`/`hr`) di tengah kartu KPI dan dilarang memasang ikon chevron `>`. Tampilkan sub-metrik sebagai teks bersih dengan panah tren (`↗ +X new this month` atau rincian ringkas `X Open · Y On Progress`).
   - **Ambient Corner Light:** Tambahkan pendaran cahaya lembut (*ambient glow*) di pojok kanan atas kartu (`pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-<color>-500/15 blur-2xl dark:bg-<color>-500/20`) sesuai warna aksen kartu.
   - **Bagian Bawah (Data-Driven SVG Sparkline — Wajib Berbasis Data Riil):**
     - Gunakan helper `App\Support\SparklineBuilder::fromSeries($monthlySeries, $currentValue)` yang menarik data agregat historis 6 bulan ke belakang dari database (`SparklineBuilder::monthlyCounts(...)`).
     - **Aturan Kejujuran Data (Zero/Flat Rule):** Jika nilai metrik saat ini `0` atau seluruh data historis bernilai `0`/datar, `SparklineBuilder` **wajib** merender **garis lurus mendatar (`M0,43 L240,43`)** — dilarang keras merender kurva naik palsu pada metrik bernilai `0`. Jika tren riil naik/turun, kurva Cubic Bezier otomatis mengikuti titik data riil tersebut.

3. **Distribusi Status (Side-by-Side Donut Chart & 100% Complete Legend):**
   - Untuk widget distribusi status (seperti *Project Status Breakdown*, *Work Progress*, *Lead Pipeline*), gunakan layout **2 kolom berdampingan di dalam kartu** (`flex flex-col sm:flex-row items-center justify-between gap-6`):
     - **Kiri:** `<x-donut-chart :size="176" :strokeWidth="24">` dengan angka total di tengah lubang cincin.
     - **Kanan:** Daftar Legend vertikal yang menampilkan **seluruh status aktif (`count > 0`)** lengkap dengan dot warna, nama status, dan `jumlah (persentase%)` sehingga total segmen Donut dan Legend selalu genap **100%** tanpa celah.

4. **Clean Lists (No Nested Card Borders), Date Block & System Avatar:**
   - **DILARANG** membungkus setiap baris item di dalam kartu list (*Agenda*, *Recent Activity*, *Latest Projects*, *Company Board*) dengan border kotak bersarang (*nested boxes*). Gunakan baris list bersih dengan hover halus (`rounded-xl p-2.5 transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35`).
   - Gunakan **Date Block Box** bergaya kalender (`h-11 w-11 rounded-xl` berisi tanggal besar `03` di atas dan bulan 3 huruf `NOV` di bawah) atau **Soft Colored Icon Box** di sisi kiri item, serta **mini progress bar** (`w-16 h-1.5 rounded-full`) + pill status di sisi kanan.
   - Untuk aktivitas yang dilakukan oleh `System` (`user === null`), `<x-user-avatar>` wajib merender **ikon SVG Sparkles** di dalam lingkaran indigo lembut, bukan tanda tanya `?`.

5. **Standar Animasi & Interaktivitas (`partials/lynk-dashboard-motion.blade.php`):**
   - **Staggered Fade-In Up (`.lynk-enter`):** Durasi `650ms` dengan easing `cubic-bezier(0.22, 1, 0.36, 1)` dan delay berurutan (`0ms` header, `100ms–340ms` kartu KPI, `420ms–500ms` baris tengah, `580ms–660ms` baris bawah).
   - **Smooth Count-Up (`data-countup`):** Durasi **`1800ms` (1.8 detik)** dengan *easeOutExpo* (`1 - Math.pow(2, -10 * p)`) agar pergerakan angka dari `0` menuju nilai akhir terlihat jelas dan halus.
   - **SVG Line Draw & Progress Fill:** Garis sparkline menggambar dari kiri ke kanan (`.lynk-spark-line` dengan `pathLength="100"`, durasi `1400ms`), area fill muncul halus (`.lynk-spark-area`, delay `300ms`, durasi `1000ms`), cincin Donut Chart berputar (`1200ms`), dan mini progress bar memanjang (`.lynk-progress-bar`, durasi `1000ms`). Seluruh animasi wajib menghormati `prefers-reduced-motion: reduce`.
   - **Card Container Styling:** Gunakan `rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90` dengan hover `-translate-y-1 transition-all duration-300 hover:shadow-lg` pada kartu KPI.
   - **Larangan Warna HEX Acak Dark Mode:** Jangan gunakan `dark:bg-[#232b3e]` atau `dark:border-[#334070]`; gunakan token Tailwind slate konsisten (`dark:bg-slate-800/90`, `dark:border-slate-800/60`, `dark:text-slate-100`).

## 7.2 Aturan Anti-Slop (Adopsi "design-taste-frontend")

Diadaptasi dari skill Anti-Slop `design-taste-frontend` (tasteskill). Skill aslinya
untuk landing page/portfolio, jadi yang dipakai di sini hanya prinsip yang relevan
untuk aplikasi internal (dashboard, list, detail, form, modal). Aturan hero, logo
wall, bento, scroll-stacking, dan scroll cue **tidak berlaku** di repo ini. §7
(tombol) dan §7.1 (Lynk) tetap menang bila terjadi benturan.

### A. Baca konteks sebelum menulis UI

1. Tentukan jenis layar (dashboard / list / detail / form / modal) dan role pemakainya.
2. Cek komponen & token yang sudah ada: `x-icon-button`, `x-flow-button`,
   `x-back-button`, `x-donut-chart`, `SparklineBuilder`, `lynk-*`. Jangan bikin pola
   baru bila komponen yang ada sudah cukup.
3. Untuk pekerjaan UI baru atau redesign, tulis satu baris **"Reading this as: ..."**
   di rencana sebelum coding. Kalau brief benar-benar ambigu, tanya **satu**
   pertanyaan; jangan mengarang arah desain.
4. Redesign: audit layar lama dulu, pertahankan yang sudah sesuai §7/§7.1, ubah
   hanya bagian yang diminta.

### B. Anti-Default (DILARANG sebagai default)

- Gradient ungu/biru ala "AI", neon glow, dan glassmorphism generik.
- Tiga kartu fitur identik berjajar sebagai pengganti struktur konten. Kartu KPI
  dashboard tetap mengikuti §7.1.
- Animasi infinite di semua elemen, atau motion tanpa alasan yang jelas.
- Font Inter sebagai default (repo memakai Plus Jakarta Sans + Outfit).
- Emoji sebagai ikon; ikon dekoratif yang tidak menyampaikan makna.
- Data palsu yang terlihat rapi: `99.99%`, `1234567`, nama "John Doe"/"Acme",
  "Lorem ipsum", testimoni atau logo klien fiktif.
- Label mikro-meta: `01 / 04`, `Stage 1`, `v1.4.2`, `last sync 4s ago`,
  `Scroll to explore`.
- Em-dash (`—`) dan en-dash (`–`) di teks yang dilihat user; pakai hyphen biasa.
  Teks lama dirapikan bertahap saat file itu disentuh.
- Teks dekoratif di bawah judul ("Latest figures from...", "4 indicators") —
  sudah dilarang di §7.1.

### C. Tipografi & warna

- Maksimal 2 keluarga font. Hierarki lewat weight + warna, bukan H1 raksasa.
- Body `max-w-[65ch]` + `leading-relaxed`; jangan center teks panjang.
- Italic di display wajib `leading-[1.1]` + ruang descender.
- Satu accent per halaman (token `accent-*`). Dilarang hex acak, `bg-slate-*`/
  `bg-gray-*` untuk tombol (§7), dan mencampur warm/cool gray.
- Kontras WCAG AA: teks 4.5:1, teks besar 3:1. Placeholder, helper, dan focus ring
  ikut dicek.
- Dark mode memakai token yang sama; jangan mengubah tema per section.
- Standar rinci tipografi dan warna ada di §7.5 dan
  `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`. Aturan §7.5 menang bila
  contoh ukuran atau warna di §7.1/§7.2 berbeda. Penerapan massal belum
  dilakukan; aturan ini wajib dipakai untuk file baru atau file yang sedang
  disentuh.

### D. Layout & material

- Kartu hanya bila elevation menyampaikan hierarki; selain itu pakai `divide-y`,
  border tipis, atau whitespace.
- Radius konsisten: tombol `rounded-xl`, kartu `rounded-2xl`. Jangan campur
  `rounded-md`/`rounded-lg` (§7).
- Dilarang kartu bersarang di dalam kartu list (§7.1).
- Shadow diberi tint warna background, bukan hitam pekat.
- Setiap grid multi-kolom wajib punya perilaku mobile eksplisit
  (`grid-cols-1 sm:grid-cols-2 ...`), bukan asumsi "Tailwind sudah urus".
- Satu tema per halaman: jangan menyisipkan section terang di halaman gelap
  (atau sebaliknya).
- Jangan menaruh paragraf penjelas kecil melayang di pojok kanan header section;
  taruh di bawah judul atau susun 2 kolom yang sejajar.

### E. State & interaksi

- Wajib ada state: loading, empty, error, success.
- Utamakan skeleton yang mengikuti bentuk konten; spinner generik hanya untuk aksi
  singkat.
- Empty state menjelaskan cara mengisi data, bukan sekadar "No data".
- Form: label di atas input, helper opsional, error di bawah input. Placeholder
  bukan pengganti label.
- Tombol wajib punya `active:scale-95`, focus ring, dan teks yang tidak wrap di
  desktop.
- Satu intent = satu label CTA. Jangan "Simpan" + "Submit" untuk aksi yang sama di
  satu halaman.

### F. Copy & data

- Semua teks UI lewat `__('...')`; default Inggris, Indonesia lewat `lang/id.json`
  (§7).
- Dilarang filler/AI-copy: "Elevate", "Seamless", "Unleash", "Next-Gen",
  "Revolutionize", atau kalimat mock-puitis.
- Angka harus berasal dari data riil atau diberi label contoh. Dilarang angka
  presisi palsu.
- Data demo/test memakai nama & konteks Indonesia yang wajar, bukan "John Doe".
- Baca ulang semua string sebelum selesai: judul, label, tombol, error, alt text.
  Ganti kalimat yang ambigu atau terasa seperti terjemahan mesin.

### G. Aksesibilitas & performa

- Fokus keyboard terlihat di semua elemen interaktif; jangan `outline-none` tanpa
  pengganti.
- Ikon-only wajib punya `title`/`aria-label` (§7).
- Hormati `prefers-reduced-motion`; animasi hanya untuk hierarki, feedback, atau
  transisi state.
- Jangan menambah dependency UI/animasi baru tanpa persetujuan; satu sistem desain
  per proyek.

### H. Pre-Flight Check (sebelum bilang "selesai")

1. Buka halaman di light & dark mode, desktop & mobile.
2. Cek kontras teks, tombol, placeholder, dan focus ring.
3. Cek state: loading, empty, error, sukses.
4. Cek keyboard: Tab, Enter, Esc, dan focus ring.
5. Cek tidak ada teks filler, em-dash, angka palsu, atau nama generik.
6. Cek tombol mengikuti §7 (radius, ikon, hierarki CTA).
7. Cek tidak ada kartu bersarang, 3 kartu identik, atau section theme flip.
8. Jalankan `npm run build` dari `/var/www/3dyapp` bila ada kelas Tailwind baru.

## 7.3 Standar Feedback Aksi: Toast & Kartu Konfirmasi

Satu sistem feedback untuk seluruh aplikasi. Tujuannya: setiap aksi user
langsung terlihat hasilnya, dan setiap aksi berisiko selalu minta persetujuan
dengan tampilan yang sama.

### A. Toast (pop up pojok kanan bawah)

1. **Satu antrean, satu tampilan.** Semua pesan aksi memakai
   `resources/js/toast-store.js` + `ToastViewport` + `NotificationToast`
   (dipasang lewat Notification Center di header). Dilarang membuat pop up
   sendiri, `alert()`, atau kotak pesan hijau/merah di atas halaman untuk
   konfirmasi aksi.
2. **Sumber pesan yang sah:**
   - `session('success' | 'warning' | 'error')` dari controller.
   - Middleware `FlashActionToast` untuk aksi mutasi yang belum punya pesan
     (otomatis: "Saved successfully.", "Deleted successfully.", dst.).
   - `window.toast(message, ok, action)` untuk respons AJAX.
   - Notifikasi baru & pengingat dari server (kartu yang sama, ikon berwarna
     sesuai jenis, klik membuka halaman terkait).
3. **Isi kartu:** ikon dalam kotak `h-10 w-10 rounded-xl` berwarna lembut,
   judul tebal per jenis (Berhasil / Gagal / Peringatan / Informasi),
   keterangan maksimal 3 baris, tombol aksi opsional, tombol silang.
4. **Perilaku & durasi:** maksimal 3 kartu menumpuk ala Sonner, hover
   mengembang dan menghentikan hitungan hilang. Toast hasil aksi
   (simpan/konfirmasi berhasil dan gagal/error) tampil **3 detik**. Toast
   notifikasi baru dan pengingat tampil **8 detik**. Hormati
   `prefers-reduced-motion`.
5. **Gaya kartu wajib selaras panel lonceng:** `rounded-2xl`, border slate,
   `shadow-2xl`, mode gelap `zinc-900`. Jangan memakai warna border tebal
   berbeda-beda per jenis; warna cukup pada ikon/judul.

### B. Kartu konfirmasi (pengganti `confirm()`)

1. Semua aksi yang butuh persetujuan (hapus, batal, tolak, terima, kirim,
   arsip, pindah ke Trash, ubah status) **wajib** memakai
   `<x-confirm-dialog>` yang dipasang sekali di `layouts/app.blade.php`.
2. **Dilarang** memakai `window.confirm()`, `confirm()`, atau
   `onclick="return confirm(...)"` di view mana pun. Interceptor global ada di
   `resources/js/confirm-dialog.js`.
3. **Cara pakai:** beri atribut pada `<form>`, `<a>`, atau tombol ber-aksi:

   ```blade
   <form action="..." method="POST"
         data-confirm="{{ __('The accepted price is locked and will be used in the quotation.') }}"
         data-confirm-title="{{ __('Accept this price as final?') }}"
         data-confirm-tone="success"
         data-confirm-label="{{ __('Yes, accept price') }}"
         data-confirm-details="{{ json_encode([
             ['label' => __('Customer'), 'value' => $customer->name],
             ['label' => __('Request'), 'value' => '#'.$request->id],
         ], JSON_HEX_QUOT | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE) }}">
   ```

   | Atribut | Isi |
   |---|---|
   | `data-confirm` | penjelasan akibat aksi (wajib) |
   | `data-confirm-title` | judul singkat, biasanya pertanyaan |
   | `data-confirm-tone` | `success` (terima), `danger` (hapus/batal/tolak), `warning` (arsip/pindah), `info` |
   | `data-confirm-label` | label tombol aksi, mis. "Yes, accept price" |
   | `data-confirm-cancel` | label tombol batal (opsional) |
   | `data-confirm-details` | JSON baris rincian data penting |

4. **Isi wajib:** judul singkat, penjelasan akibat, rincian data penting
   (customer, nomor request, nominal) bila ada, dan label tombol yang
   menyebut aksinya, bukan "OK".
5. **Perilaku wajib:** fokus awal di tombol batal, Esc & klik latar = batal,
   Tab terkunci di dua tombol, anti dobel-submit, dan setelah disetujui aksi
   berjalan seperti biasa (submit loader tetap tampil).
6. **Verifikasi:** `php artisan test --filter=UiFeedbackStandardTest` menolak
   view yang masih memakai `confirm()` atau `x-status-card`.

## 7.4 Standar Dropdown & Menu Aksi (WAJIB)

Berlaku untuk semua dropdown pilihan (form, filter, sort) dan menu aksi
(tombol tiga titik). Gaya baku ini sudah disetujui user; jangan mengubah
warna, ukuran, atau animasinya per halaman.

### A. Komponen wajib

| Kebutuhan | Komponen |
|---|---|
| Pilih satu nilai di form, filter, atau sort | `<x-glide-select>` |
| Menu aksi baris (View/Edit/Hapus/dll) | `<x-dropdown>` + `<x-dropdown-link>` |
| Menu aksi beranimasi khusus (mis. template BAST) | `<x-dropdown>` + pill accent yang sudah ada |

Dilarang membuat dropdown baru dari `div absolute` + `x-show`. Dilarang
memakai `<select>` native untuk dropdown baru; pilihan native lama dimigrasi
bertahap setiap file itu disentuh.

### B. Spesifikasi visual baku

| Bagian | Token | Light | Dark |
|---|---|---|---|
| Trigger normal | `--input-bg` | `#f1f5f9` | `#1e2640` |
| Trigger hover/terbuka | `--input-bg-hover` | `#e2e8f0` | `#2a3350` |
| Permukaan menu | `--card-bg` | `#ffffff` | `#232b3e` |
| Garis menu | `--card-border` | `#e2e8f0` | `#334070` |
| Sorotan baris | `--menu-hover-bg` | `#eef2f7` | `#2f3a58` |
| Teks utama | `--text-primary` | `#0f172a` | `#f1f5f9` |
| Item terpilih | `--accent-*` | accent tema | accent tema |

- Tinggi trigger mengikuti size komponen: `md` 32px (bawaan) dan `field` 40px
  agar sejajar input `h-10`.
- Menu radius 10px, padding 4px, lebar bawaan 176px (`menuWidth` bisa diubah),
  jarak antar baris 1px.
- Baris opsi: tinggi 30px (`md`), font 13px, radius 6px, padding kiri-kanan.
- Sorotan baris **wajib** memakai `--menu-hover-bg`. Dilarang `#f8fafc`,
  `--card-bg-hover`, `hover:bg-gray-100`, atau `hover:bg-slate-50` karena
  menyatu dengan kartu putih.
- Item terpilih memakai latar accent lembut + ikon centang accent; sorotan
  hover hanya menandai posisi kursor/keyboard.

### C. Perilaku & aksesibilitas

1. Klik trigger membuka menu; klik luar, Esc, scroll, atau resize menutup.
2. Panel di-teleport ke `body` dan diposisikan `fixed` supaya tidak terpotong
   tabel/overflow; posisi digeser agar tidak keluar viewport (jarak 8px).
3. Keyboard `<x-glide-select>`: panah atas/bawah, Home/End, Enter/Space
   memilih, Esc/Tab menutup, dan huruf pertama untuk lompat (type-ahead).
4. Focus ring wajib terlihat. Trigger memakai `<button type="button">`, bukan
   `div` yang bisa diklik.
5. Hormati `prefers-reduced-motion`: animasi pill/panel dimatikan.
6. Aksi destruktif di menu memakai warna merah dan wajib lewat
   `<x-confirm-dialog>` (§7.3), bukan langsung dijalankan.

### D. Contoh pemakaian

```blade
{{-- Dropdown pilihan --}}
<x-glide-select name="status" :options="$statuses" :value="request('status')"
    :empty-label="__('All Stages')" autosubmit />

{{-- Menu aksi --}}
<x-dropdown align="right" width="w-60">
    <x-slot name="trigger">
        <x-icon-button icon="more" title="{{ __('More actions') }}" />
    </x-slot>
    <x-slot name="content">
        <x-dropdown-link :href="route('sales.follow-ups.show', $fu)">{{ __('View') }}</x-dropdown-link>
    </x-slot>
</x-dropdown>
```

### E. Checklist sebelum merge

1. Light & dark: baris hover terlihat, tidak menyatu; trigger terasa aktif.
2. Keyboard dan Esc jalan; klik luar menutup.
3. Tidak ada `<select>` native baru atau dropdown buatan sendiri.
4. `php artisan test --filter=UiFeedbackStandardTest` lulus.
5. `npm run build` dari `/var/www/3dyapp` setelah merge ke `main`.

## 7.5 Standar Tipografi & Warna (WAJIB)

Sumber lengkap: `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`.
Status: **aturan resmi**. Pilot tiga halaman sudah selesai; halaman lain
menyusul bertahap. Aturan ini wajib dipakai untuk file baru atau file yang
sedang disentuh.

### A. Tipografi

1. Ukuran teks minimum **12px**. Dilarang `text-[10px]`, `text-[11px]`,
   `font-size: 10px`, atau `font-size: 11px`.
2. Skala Tailwind `xs` sudah di-set 12px (px, bukan rem), jadi `text-xs`
   tetap 12px meski root 90%. Ukuran lain mengikuti skala pilot di poin 5.
   Jangan mengecilkan teks agar muat; perbaiki layout.
3. Font hanya **Plus Jakarta Sans** dan **Outfit**. Outfit hanya untuk judul
   atau penegas. `Exo 2` dan `Urbanist` adalah warisan dan tidak boleh dipakai
   untuk komponen baru.
4. Label form dan metadata memakai weight **500**. Body 400/500. Judul kartu
   600. Angka KPI weight **800**. Angka uang dan metrik wajib
   `tabular-nums`.
5. Skala pilot yang dipakai: 12, 13, 14, 16, 18, 22, dan 27px untuk KPI.
   Target body 14px ditunda agar teks tidak terlalu besar. Tidak ada ukuran
   lain tanpa persetujuan.

### B. Warna Teks

1. Tiga tingkat teks: `--text-primary`, `--text-secondary`,
   `--text-tertiary`. Token lama `--text-muted` dipetakan ke tertiary.
2. Label form memakai secondary, bukan tertiary. Metadata dan hint memakai
   tertiary. Informasi kritis tidak boleh memakai tertiary/disabled.
3. Dilarang memakai `opacity` atau alpha pada teks untuk membuatnya redup.
   Dilarang `text-white/60`, `text-slate-500`, `text-gray-400`, atau warna
   mentah sejenis pada pekerjaan baru. Gunakan token.
4. Warna status wajib memakai token `--success`, `--warning`, `--danger`,
   atau `--info` dan disertai ikon atau teks. Jangan mengandalkan warna saja.
5. Nilai target token light/dark, tema aksen, dan pemetaan token lama ada di
   dokumen rujukan. Jangan mengganti token massal tanpa pekerjaan terpisah.

### C. Kontras & Verifikasi

1. Semua pasangan teks/latar wajib lolos WCAG AA: 4,5:1 untuk teks biasa,
   3:1 untuk teks besar dan border/focus ring penting.
2. Setiap perubahan yang menyentuh token atau komponen wajib memeriksa light
   dan dark mode, serta tema aksen yang terdampak.
3. Jalankan audit Bagian 8 pada dokumen rujukan sebelum menyatakan selesai.
4. Jangan menurunkan ambang kontras untuk meloloskan token. Sesuaikan token
   atau layout.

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
| Desain halaman/komponen UI | `ui-ux-pro-max` |
| Landing page/portfolio (bukan dashboard internal) | `design-taste-frontend` |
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
pendamping: bila langkahnya berbenturan dengan `3dy-*`, §7 (tombol), §8
(database), §9 (commit), atau aturan repo lain, aturan repo yang menang.

### 16.2 Aturan pemuatan

1. Muat **1-3 skill paling relevan** sebelum mengubah kode. Jangan bertanya
   "mau pakai skill apa" bila pemicunya sudah jelas.
2. **Urutan prioritas:** skill 3DY lebih dulu, lalu skill umum pendamping.
   `AGENTS.md` selalu menang bila isi skill berbeda.
3. Jangan memuat skill yang tidak relevan hanya karena tersedia. Skill yang
   butuh tool tidak tersedia (mis. Chrome DevTools MCP) boleh dilewati.
4. Skill `3dy-*` adalah skill internal yang dipercaya dan sudah diizinkan di
   `.opencode/opencode.json`. Tidak perlu minta izin user untuk memuatnya.
5. Skill bukan izin istimewa: §7 (tombol), §8 (database), §9 (commit), dan
   §15 (migration) tetap berlaku penuh.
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
| Lead task | `todo`, `in_progress`, `review`, `done` |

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
