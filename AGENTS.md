# AGENTS.md — Panduan Kerja 3DY App

> **Wajib dibaca setiap sesi baru.** File ini sengaja ringkas.
> Aturan desain/UI ada di [`DESIGN_SYSTEM.md`](DESIGN_SYSTEM.md).
> Rencana fitur ada di `docs/plans/`. Referensi teknis ada di `docs/reference/`.

## 0. Komunikasi, Konfirmasi & Rencana

- Chat pakai Bahasa Indonesia santai dan bahasa hasil, bukan jargon kode. Sapa user dengan "bro", bukan "Pak". Maksimal 3–5 poin pendek per bagian.
- Sebelum mengubah alur/fitur yang berdampak ke cara kerja user, konfirmasi dulu: **tujuan**, **1–2 opsi + hasil di layar**, dan **dampak ke menu lain**. Jangan bertanya dengan istilah kode.
- Kalau user sudah bilang "kerjakan", "oke", "lanjut", atau instruksinya spesifik, langsung kerjakan. Jangan tanya ulang.
- Saat user minta rencana, jawab ringkas: tujuan & hasil akhir, langkah bernomor, file yang disentuh, 1–2 pertanyaan konfirmasi.
- Selesai mengerjakan: pakai format **Test & review mode** di bawah. Jangan bilang "selesai" untuk yang belum dicek di layar.
- Berhenti setelah satu paket. Jangan lanjut ke menu/tahap berikutnya sebelum user menyatakan hasilnya sudah sesuai.

**Plan mode: rencana sebelum coding**

- Sebelum menulis kode apa pun, buat rencana implementasi langkah demi langkah berdasarkan PRD dan arsitektur yang sudah disepakati.
- Aturan penyusunan rencana:
  1. Beri nomor tiap langkah secara berurutan.
  2. Pastikan tiap langkah cukup kecil untuk dites terpisah.
  3. Tandai langkah yang berisiko tinggi atau masih kurang jelas, beserta alasan kenapa berisiko.
  4. Urutkan berdasarkan dependency: fondasi dulu, fitur turunan belakangan.
- Tunggu persetujuan eksplisit user sebelum mengerjakan Langkah 1. Jangan mulai coding pada respons yang menyampaikan rencana.

**Execution mode: setelah rencana disetujui**

- Jangan mulai Langkah 1 tanpa persetujuan eksplisit user.
- Kerjakan langkah bernomor secara berurutan; satu langkah = satu unit kerja yang bisa dites. Jangan melompat atau menggabungkan beberapa langkah tanpa persetujuan.
- Setelah tiap langkah, jalankan test/verifikasi yang relevan dan laporkan hasil singkat sebelum lanjut.
- Langkah berisiko tinggi atau masih kurang jelas wajib ditandai; jelaskan risikonya sebelum dieksekusi.
- Urutan tetap berdasarkan dependency: fondasi dulu, fitur turunan belakangan.
- Jangan mulai coding pada respons yang hanya berisi rencana atau menunggu persetujuan.

**Test & review mode: setelah pekerjaan selesai**

Laporan wajib memakai format ini:
1. Ringkasan perubahan dalam bahasa sederhana.
2. Daftar file yang tersentuh/berubah.
3. Langkah tes manual yang spesifik: klik/jalankan apa, dan hasil yang seharusnya muncul.
4. Fitur lain yang berisiko ikut rusak, ditandai eksplisit sebelum user mulai tes.

- Sertakan status test otomatis yang dijalankan.
- Jangan lanjut ke langkah berikutnya atau menandai selesai sebelum user mengonfirmasi hasil tes.

**Security & debugging review mode**

Saat diminta review kode sebelum production atau menelusuri bug:
1. Audit keamanan dasar: input validation, secret/API key terbuka, SQL/NoSQL injection, gap authentication/authorization, dan data sensitif yang ter-log atau ter-expose ke client.
2. Urutkan temuan berdasarkan severity: kritis, sedang, rendah.
3. Format temuan: tabel `severity | lokasi/file | deskripsi | rekomendasi fix`.
4. Untuk bug: tulis gejala, langkah reproduksi, dan error message; telusuri akar masalah bertahap sebelum memberi fix. Jangan menebak.
5. Kalau informasi kurang untuk menentukan akar masalah, tanya balik dulu sebelum memberi fix.
6. Jangan mengubah kode saat review; sampaikan temuan dulu dan tunggu keputusan user.

## 1. Tech Stack

3DY App adalah aplikasi internal multi-PT: **Laravel 13 / PHP 8.3** dengan **PostgreSQL**, **Blade + Livewire 4**, **Tailwind CSS 3 + Vite 8**, serta **Alpine.js 3** dan **React 19** untuk interaksi tertentu. Role & permission memakai **Spatie Laravel Permission**, realtime memakai **Laravel Reverb + WebPush**, PDF memakai **DomPDF**, Excel memakai **PhpSpreadsheet**, dan kalender memakai **FullCalendar**. Test: **PHPUnit 12** (SQLite in-memory) dan `node --test` untuk JS. Build aset: `npm run build`.

## 2. Struktur Folder

```text
3dyapp/
├── app/
│   ├── Http/Controllers/       # controller per divisi
│   ├── Http/Requests/          # validasi form
│   ├── Http/Middleware/
│   ├── Livewire/               # komponen interaktif
│   ├── Models/                 # Eloquent
│   ├── Policies/               # otorisasi per objek/PT
│   ├── Services/               # logika bisnis
│   ├── Support/                # helper lintas modul
│   ├── Enums/                  # status, tipe, kategori
│   ├── Notifications/          # database, email, webpush
│   └── ...
├── resources/
│   ├── views/
│   │   ├── layouts/            # app, guest, partials
│   │   ├── components/         # x-* (tombol, dropdown, toast, dll)
│   │   ├── partials/           # partial halaman & motion
│   │   └── <divisi>/           # marketing, sales, teknisi, admin, dll
│   ├── css/                    # token & tema accent
│   └── js/                     # interaksi, toast, confirm, dropdown
├── routes/
│   ├── web.php
│   ├── auth.php
│   ├── marketing.php
│   ├── teknisi.php
│   ├── admin.php
│   ├── admin-panel.php
│   ├── monitoring.php
│   └── api.php
├── database/{migrations,seeders,factories}
├── tests/{Feature,Unit}
├── docs/{plans,reference,panduan,audit}
├── scripts/                    # squash-wip, setup-hooks, backup
├── .githooks/                  # commit-msg & pre-commit
└── .opencode/skills/           # skill aktif (3dy-* + umum terpilih)
```

Aturan:

- Satu divisi = satu folder view/route/controller. Jangan mencampur logika divisi.
- Logika bisnis di `app/Services` atau `app/Support`. Controller tipis, Blade tanpa query.
- `/var/www/3dyapp` adalah **main** dan yang dilayani website. Jangan kerja fitur di sini.
- Fitur dikerjakan di worktree masing-masing. Satu worktree = satu branch (§3.6).
- File sementara di `storage/` atau `/tmp`; jangan taruh di root repo.

## 3. Konvensi Kode & Kerja

### 3.1 Penamaan

- Class `PascalCase`; method `camelCase`; tabel `snake_case` plural; route `divisi.menu.aksi`.
- Contoh: `LeadController`, `QuotationService`, `LeadPolicy`, `StoreLeadRequest`, `LeadTable`.
- View: `resources/views/<divisi>/<menu>/<aksi>.blade.php` (`index`, `create`, `edit`, `show`).
- Permission: `manage-<divisi>` untuk tulis, `view-<divisi>` untuk baca.
- Teks kode (variabel, komentar) Inggris. Teks UI lewat `__('...')`, default Inggris, terjemahan di `lang/id.json`.
- Status/tipe pakai enum di `app/Enums`; jangan string liar yang tersebar.

### 3.2 Penempatan Logika

| Kebutuhan | Tempat |
|---|---|
| Validasi form | `app/Http/Requests` (FormRequest) |
| Otorisasi | `app/Policies` atau gate; jangan `if role == ...` di Blade |
| Query kompleks / transaksi | `app/Services` |
| Helper format / agregasi | `app/Support` |
| Komponen UI | `resources/views/components` |
| Perilaku JS | `resources/js` |
| Notifikasi | `app/Notifications` |

- Jangan menaruh query di Blade, `@php` panjang, atau `DB::` di view.
- Jangan memanggil service dari view. View hanya menerima data siap tampil.

### 3.3 Blade & UI

- Pakai komponen `x-*` yang sudah ada sebelum membuat baru.
- Tombol, CTA, back, dropdown, toast, dan konfirmasi **wajib** mengikuti [`DESIGN_SYSTEM.md`](DESIGN_SYSTEM.md). Jangan menulis ulang class tombol; panggil komponennya.
- Semua teks UI lewat `__()`; jangan hardcode Indonesia/Inggris di view.
- Ikon-only wajib punya `title`/`aria-label`. Fokus keyboard harus terlihat.
- Dark mode pakai token; jangan `dark:bg-[#...]` atau `bg-white` untuk background tombol.
- Setiap kelas Tailwind baru: build dari main (§4).

### 3.4 Route, Permission & Multi-PT

- Route per divisi di file masing-masing; jangan menumpuk semua di `web.php`.
- Mutasi selalu di belakang `manage-*`; baca di belakang `view-*`. Menambah `view-*` tidak boleh membuka aksi tulis.
- Cek kepemilikan/PT di Policy, bukan hanya di UI. Jangan percaya ID dari request.
- Multi-PT: query wajib dibatasi PT/ownership yang berhak.
- `super-admin` bypass; role lain mengikuti `RoleAndPermissionSeeder`.

| Role | Inti |
|---|---|
| `super-admin` | semua |
| `management` | `manage-sales-leads` + semua `view-*` + `monitor-marketing` |
| `lead-marketing` | `manage-marketing`, `view-marketing`, `monitor-marketing`, `view-technician` |
| `marketing` / `sales` / `admin` / `technician` | `manage`/`view` divisinya; `sales` += `view-admin`; `admin` += `view-sales` |
| `lead-technician` | teknisi + `monitor-technical`, `view-sales`, `view-admin` |
| `inside-sales` | `manage-inside-sales` |
| `prakerin-technician` / `prakerin-admin` | `view-technician` / `view-admin` |
| `ceo` | semua `view-*` |

- Multi-role didukung. Sidebar menampilkan menu kerja penuh untuk divisi yang punya `manage-*`, recap untuk divisi lain.
- Pre-sales memakai role `sales`; purchasing memakai `view-admin`/`manage-admin`.

### 3.5 Database & Migrasi

- Migrasi baru selalu `php artisan make:migration`; jangan buat file manual.
- Jangan edit migrasi yang sudah merge ke `main`; buat migrasi alter baru.
- Setelah `git pull` dari main: `php artisan migrate`.
- Enum/status jelas; FK diberi index; transaksi untuk operasi multi-tabel.
- Hindari N+1 (`with`, `load`); query di dalam loop dilarang.
- `migrate:fresh`, `migrate:refresh`, `db:wipe`, `DROP DATABASE`, dan `DROP TABLE` dilarang tanpa persetujuan eksplisit user (§5).

### 3.6 Git, Branch & Worktree

- Branch dari `main` terbaru: `feature/<divisi>-<topik>`.
- Satu worktree = satu branch. **Dilarang pindah branch di worktree milik sesi lain.**
- Alur satu arah: fitur di worktree → merge ke `main` → semua worktree `git pull`.
- Sebelum merge: `php artisan test` lulus. Jangan merge saat konflik belum selesai.
- Jangan cherry-pick antar branch divisi. Butuh perubahan bersama: merge `main` ke branch-mu.
- Selama revisi: commit `wip(<divisi>/<menu>): ...` dan push ke branch. Setelah user setuju: squash jadi satu commit paket (`scripts/squash-wip.sh`).
- Format commit: `<tipe>(<divisi>/<menu>): <ringkasan>`.
  - Tipe: `feat`, `fix`, `style`, `refactor`, `perf`, `revert`, `test`, `chore`, `docs`, `wip`.
  - Divisi: `mkt`, `tek`, `user`, `mon`, `cus`, `dash`, `mng`, `sec`, `sales`, `auth`, `trash`, `panel`, `i18n`, `sys`.
  - Header maksimal 90 karakter (target 72), tanpa titik di akhir.
- Body wajib untuk `feat`, `fix`, `style`, `refactor`, `perf`: apa yang berubah, kenapa, dan `Diverifikasi: ...` (2–6 baris, wrap ~72 karakter).
- Satu commit = satu jenis pekerjaan + satu divisi. Jangan campur 2 divisi. Target diff ≤200 baris; >15 file pecah per sub-fitur.
- Sebelum commit: stage selektif (`git add -p` atau path spesifik), review `git diff --staged`, test lulus, tidak ada `dd()/dump()/console.log`, `.bak`, atau screenshot debug.
- Setiap commit harus deployable: tidak ada route tanpa view, import mati, atau fitur setengah jadi.
- Jangan menempelkan prompt/tool log ke body commit. Default tanpa trailer AI (`Co-Authored-By`/`Assisted-by`).
- Breaking change: header pakai `!` + baris `BREAKING-CHANGE:` di body.
- `wip(...)` dilarang di `main`. Jangan commit `.env`, `backups/`, log, atau file debug.
- Dilarang commit otomatis tanpa permintaan eksplisit user. Jangan ubah `user.name`/`user.email`.
- `--no-verify` hanya dengan persetujuan user.
- Branch i18n hanya `feature/i18n-english`; dilarang membuat `feature/i18n-<modul>` baru.

**Daftar worktree/topik** (buat saat mulai; cek yang aktif dengan `git worktree list`):

| Folder | Branch | Topik |
|---|---|---|
| `/var/www/3dyapp` | `main` | Integrasi + website |
| `/var/www/3dyapp-mkt` | `feature/div-marketing` | Lead, partner |
| `/var/www/3dyapp-tek` | `feature/div-teknisi` | Dashboard/jadwal teknisi |
| `/var/www/3dyapp-user` | `feature/user-management-avatar` | User, role, menu, avatar |
| `/var/www/3dyapp-mon` | `feature/div-mon` | Monitoring per customer |
| `/var/www/3dyapp-cus` | `feature/div-cus` | Customer |
| `/var/www/3dyapp-dash` | `feature/general-dashboard` | Dashboard umum |
| `/home/yeski/3dyapp-management` | `feature/management` | Activity Log, assign lead |
| `/var/www/3dyapp-sec` | `feature/security-hardening` | Security hardening |
| `/var/www/3dyapp-sales` | `feature/sales-flow` | Sales (dashboard, my-leads, meeting, follow-up) |
| `/home/raafi/3dyapp-sales` | `feature/sales-workspace` | Sales workspace (My Leads, Follow Up, DAR) |
| `/home/yeski/3dyapp-inside` | `feature/sales-inside` | Inside Sales (dashboard, quotation, PDF per PT) |
| `/var/www/3dyapp-notif` | `feature/sys-notif-center` | Notification Center (kartu, realtime Reverb, bell semua role) |
| `/home/raafi/3dyapp-notifpop` | `feature/sys-notif-popup` | Pop up notifikasi pojok layar (gaya toast 21st.dev) |
| `/home/raafi/3dyapp-i18n` | `feature/i18n-english` | i18n (konsistensi bahasa semua menu) + tampilan settings |
| `/home/raafi/3dyapp-price` | `feature/sales-price-sync` | Price Request sales+teknisi satu tabel (sementara, hapus setelah merge) |
| `/home/yeski/3dyapp-panel` | `feature/div-panel` | Admin Panel (invoice, PO, payment) |
| `/home/raafi/3dyapp-contacts` | `feature/cus-contact-source` | Satu sumber kontak customer (PIC) |
| `/home/raafi/3dyapp-doc` | `feature/sys-document-center` | Document Center lintas modul + tab Dokumen Customer |
| `/home/raafi/3dyapp-price-chat` | `feature/sales-price-chat` | Diskusi Price Request (Enter kirim, Shift+Enter baris baru) |
| `/home/raafi/3dyapp-tekflow` | `feature/tek-project-workflow` | Integrasi workflow project + engineer (survey, sizing, price request, instalasi, BAST) |
| `/home/yeski/3dyapp-sys` | `feature/sys-dropdown-standard` | Toast, konfirmasi, dropdown standar (lintas divisi) |
| `/home/yeski/3dyapp-estimator` | `feature/estimator-pricelist` | Estimator Pricelist (margin, filter, bulk price) |
| `/home/raafi/3dyapp-tekmenu` | `feature/tek-menu-engineer` | Menu Engineer 5 sub-menu + papan Pekerjaan |
| `/home/raafi/3dyapp-cus-company` | `feature/cus-company-dedup` | Customer: hapus duplikasi Name dan Company |

- Worktree baru butuh `composer install`, `npm install`, symlink `.env`, dan symlink `public/build` (§4).
- Maksimal **9 worktree aktif**. Worktree non-aktif > 7 hari: hapus `vendor/` + `node_modules/` saja, jangan hapus branch.
- Setelah menghapus worktree: `git worktree prune`.
- Sebelum hapus worktree yang `ahead`: cek `git log main..<branch> --oneline`; merge yang relevan, discard sisanya.
- Branch eksperimen maksimal 1 aktif, umur maksimal 7 hari. Branch yang sudah merge dihapus maksimal 1 minggu.
- Cek bulanan: `git worktree list` + `git branch --merged main`. Jangan buat worktree baru tanpa entry di tabel.

### 3.7 Dokumen, Papan & Laporan

**Rencana fitur**

- Semua rencana di `docs/plans/<divisi>/PLAN-<MENU>-<FITUR>.md`. Satu file = satu rencana.
- Header wajib: `Status Pengerjaan`, `Work`, `PIC`, `Menu`, `Branch`, `Terakhir diperbarui`.
- Status hanya: `Belum Dikerjakan`, `Siap Dikerjakan`, `Selesai`.
- Isi minimal: tujuan & hasil akhir, ruang lingkup (termasuk yang tidak dikerjakan), langkah, kriteria selesai/verifikasi, dependensi.
- Jangan memakai nama bebas seperti `plan.md`, `rencana.md`, atau `todo.md`.
- Audit/referensi teknis di `docs/audit/` atau `docs/reference/`; bukan PLAN.

**Papan Plane**

- Workspace `TridayaApp`, project `Progres Website 3DY` (`WEB`).
- Status kartu: mulai kerja → `Dikerjakan`; commit paket merge ke main → `Cek User`; user menyatakan sesuai → `Selesai`; ditunda → `Ditunda`.
- `Cek User` bukan `Selesai`. Jangan pindahkan ke `Selesai` atas inisiatif sendiri.
- Judul: `<Menu> - <hasil yang terlihat user>`, maksimal 80 karakter, tanpa file/hash.
- Deskripsi: `Divisi`, `PIC`, `Branch`, `Rencana`.
- Label: satu label orang, satu label divisi, `Prioritas Tinggi` bila mendesak.
- Hash commit, tautan, kendala ditulis di komentar kartu.
- PIC = pemilik worktree/manusia, bukan AI.
- Jangan menulis nama customer lengkap di judul/deskripsi; pakai kode atau nama PT.

**Laporan progres 2-harian**

- Bahasa Indonesia semi-formal. Laporan formal ke Senior memakai sapaan **"Pak"**; chat langsung dengan user memakai **"bro"**. Sapaan waktu mengikuti jam WIB (pagi/siang/sore/malam).
- Struktur: pembuka → `📋 Sudah dikerjakan:` per menu → `🎯 Yang Akan Kami Kerjakan Berikutnya:`.
- Tanpa hash commit, nama branch, path file, blok kendala, atau watermark AI.
- Jangan mengarang kendala/target/nama orang.

### 3.8 Skill AI

- Sebelum mengubah kode, muat **1–3 skill paling relevan**. Jangan bertanya "mau pakai skill apa" bila pemicunya jelas.
- Urutan prioritas: skill proyek `3dy-*` dulu, lalu skill umum pendamping.
- `AGENTS.md` menang bila isi skill berbeda.
- Jangan memuat skill yang tidak relevan. Jangan menempelkan isi skill ke chat.
- Skill proyek: `3dy-architecture`, `3dy-security`, `3dy-crm-workflow`, `3dy-testing`, `3dy-ui-anti-slop`.
- Skill umum aktif: `debugging-investigator`, `security-auditor`, `production-code-review`, `test-first-developer`, `feature-to-production`.
- Untuk pekerjaan UI, muat `3dy-ui-anti-slop` setelah `DESIGN_SYSTEM.md`. Skill itu filter; `DESIGN_SYSTEM.md` tetap sumber arah visual.
- Skill baru hanya dibuat bila fungsinya belum tercakup, dengan persetujuan user dan folder `.opencode/skills/<id>/SKILL.md`.
- Sebelum membuat skill baru, cek ID yang sudah ada di `.opencode/skills/` dan `~/.config/opencode/skills/`.
- Skill yang jarang dipakai diarsipkan di luar repo (`~/.config/opencode/skills-archive/`), bukan ditumpuk di `.opencode/skills/`.

## 4. Perintah

```bash
# Setup awal
composer install
npm install
cp .env.example .env && php artisan key:generate
php artisan migrate

# Harian
php artisan serve
npm run dev
composer dev        # server + queue + log + vite

# Test
php artisan test
php artisan test --filter=UiFeedbackStandardTest
npm run test:js

# Build (HANYA dari /var/www/3dyapp setelah merge ke main)
npm run build

# Setelah test/artisan di main: rapikan cache milik www-data
sudo -u www-data php artisan view:clear
sudo chmod -R g+rwX storage/framework/cache storage/framework/views \
     storage/framework/sessions storage/app storage/logs

# Worktree baru
git worktree add /var/www/3dyapp-<nama> feature/<branch>
ln -sf /var/www/3dyapp/.env /var/www/3dyapp-<nama>/.env
ln -s /var/www/3dyapp/public/build /var/www/3dyapp-<nama>/public/build
composer install && npm install

# Hook & squash
scripts/setup-hooks.sh
scripts/squash-wip.sh -m "feat(sales/meeting): ..."
```

- `npm run build` **jangan** dari worktree divisi. `public/build` worktree di-symlink ke main; build dari worktree basi menimpa CSS/JS live.
- Setelah menjalankan test/artisan di main sebagai user selain `www-data`, wajib `view:clear` dan rapikan izin cache. Kalau tidak, halaman bisa 500.
- `php artisan migrate` normal. `migrate:fresh`, `migrate:refresh`, `db:wipe`, dan drop table hanya dengan persetujuan eksplisit user.
- `laravel.log` > 10MB wajib truncate: `: > storage/logs/laravel.log`.
- Folder `*.bak` dilarang. Backup lewat `git push`, bukan copy folder.

## 5. Larangan

**Database**

- `php artisan migrate:fresh`, `migrate:refresh`, `db:wipe`, `DROP DATABASE`, `DROP TABLE` tanpa persetujuan eksplisit user.
- Mengedit migrasi yang sudah merge ke `main`.
- Menganggap reset database boleh hanya karena test/migrasi gagal. Cari penyebabnya dulu.

**Git**

- `git reset --hard` saat sesi lain masih aktif.
- Pindah branch di worktree milik sesi lain.
- Force push ke `main`.
- Cherry-pick antar branch divisi.
- Commit otomatis tanpa permintaan eksplisit user.
- `git commit --no-verify` tanpa persetujuan user.
- Commit `.env`, kredensial, `backups/`, log, atau file eksperimen.

**File & rahasia**

- Menaruh kredensial/API key/token di kode, log, atau chat.
- Menaruh folder `*.bak`, screenshot debug, atau `project.zip` di repo.
- Meninggalkan `dd()`, `dump()`, `console.log`, atau kode mati.

**UI & kode**

- `window.confirm()`, `alert()`, atau pop up konfirmasi buatan sendiri.
- Toast buatan sendiri di luar `toast-store.js` + `ToastViewport`.
- `<select>` native untuk dropdown baru; pakai `<x-glide-select>`.
- Menulis background tombol manual (`bg-slate-*`, `bg-gray-*`, `bg-white`); pakai komponen `x-*`.
- Teks di bawah 12px (`text-[10px]`, `text-[11px]`).
- Hex warna acak, gradient AI, glassmorphism generik, emoji sebagai ikon.
- Em-dash/en-dash di teks UI; pakai hyphen biasa.
- Data palsu (`99.99%`, "John Doe", "Acme", "Lorem ipsum") atau teks filler.
- Menambah dependency UI/animasi baru tanpa persetujuan.

**Proses**

- Kerja fitur langsung di `main`.
- Merge ke `main` tanpa kartu di papan Plane.
- Menandai kartu `Selesai` sebelum user menyatakan hasilnya sesuai.
- Menulis nama customer lengkap di judul/deskripsi Plane.
- Melanjutkan ke menu/tahap berikutnya sebelum paket sekarang disetujui.

## 6. Rujukan

- Aturan desain/UI: [`DESIGN_SYSTEM.md`](DESIGN_SYSTEM.md)
- Tipografi & warna rinci: [`docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`](docs/reference/TYPOGRAPHY-COLOR-STANDARD.md)
- Dark mode & accent: [`docs/reference/DARK-MODE-SYSTEM.md`](docs/reference/DARK-MODE-SYSTEM.md)
- Daftar rencana & audit: [`docs/README.md`](docs/README.md)
- Skill proyek: `.opencode/skills/`
- Hook commit: `.githooks/commit-msg`
