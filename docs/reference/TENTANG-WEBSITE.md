# Tentang Website Ini — Tridaya App (3DY App)

> Aplikasi web operasional internal **Tridaya Group** — satu platform CRM + ERP
> yang dipakai semua divisi, dari lead masuk sampai proyek selesai dan tertagih.
> Moto internalnya: *Full Visibility, Zero Guesswork* — semua divisi melihat
> kondisi terbaru satu customer yang sama, tanpa menebak-nebak.

## Website ini bergerak di bidang apa?

**Jasa teknik / system integrator IT.** Tridaya Group menaungi beberapa
perusahaan (`pt_group`: NTI, MGK, TPS, WANI) yang menjual, memasang, dan
merawat sistem untuk customer korporat. Alur kerjanya terlihat jelas di
aplikasi: pra-penjualan (survei, demo/POC, sizing, penawaran harga/quotation)
→ PO customer & verifikasi → instalasi & BAST → penagihan (invoice/payment).
Ini bukan toko online atau aplikasi retail — ini **alat kerja karyawan
internal**.

## Maksud dan tujuan website

Berawal dari kebutuhan sederhana: admin teknisi kesulitan melacak histori
tiap customer. Website ini menjawabnya dengan menjadi **satu sumber kebenaran**:

1. Setiap customer punya riwayat lengkap: lead, meeting, follow-up, quotation,
   PO, project, dokumen instalasi, BAST, invoice, payment — semua saling
   terhubung.
2. Setiap divisi bekerja di modulnya masing-masing, tapi datanya satu.
3. Manajemen bisa memantau progres per customer lintas divisi tanpa bertanya
   satu per satu ke tiap tim.
4. Perubahan status penting punya jejak aktivitas dan notifikasi ke pihak
   terkait.

## Rujukan aturan (baca sebelum bekerja)

`TENTANG-WEBSITE.md` adalah **gambaran produk dan konteks**. Ini bukan sumber
aturan teknis. Kalau ada yang bertentangan, dokumen aturan di bawah yang menang.

| Dokumen | Isinya |
|---|---|
| `AGENTS.md` | Aturan kerja multi-sesi (worktree divisi, alur branch, commit, papan Plane), matriks role, dan **alur bisnis resmi §7**. |
| `DESIGN_SYSTEM.md` | Satu-satunya sumber aturan UI/UX: kondisi kapan pakai apa, tombol, Lynk Dashboard Style, anti-slop, toast & konfirmasi, dropdown, tipografi & warna, motion, polish detail. |
| `CODE_STANDARDS.md` | Standar kualitas kode backend: test, struktur modul, kapan perlu review AI terpisah, larangan perintah destruktif. |
| `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md` | Detail lengkap token tipografi, warna teks, kontras, dan tema aksen. |
| `docs/reference/DESIGN.md` | Catatan token dan komponen; pelengkap `DESIGN_SYSTEM.md`. |

## Isi website per modul

| Modul | Isinya |
|---|---|
| **Dashboard** | Ringkasan per divisi dengan KPI, kartu status, donut, dan sparkline SVG (Lynk Dashboard Style). |
| **Marketing** | Leads (pencatatan calon customer, pipeline kanban, import Excel, status lead), WhatsApp Center (4 akun WhatsApp company + histori percakapan), Partners. |
| **Sales** | Dashboard, My Leads, Follow Up, Meeting (Online/Offline + foto bukti), Schedule, Quotation, Request (permintaan teknis ke teknisi). |
| **Inside Sales** | Task lead, draft quotation, dan dokumen PDF. |
| **Estimator** | Price Request, riwayat harga, produk, dan supplier. |
| **Management** | Manage Sales (melihat lead marketing, mengisi solusi/progress, assign ke sales) dan Monitoring lintas divisi. |
| **Teknisi / Engineer** | Dashboard, Work, Tasks, Survey & Sizing, Jadwal (FullCalendar tersinkron Google Calendar), dokumen instalasi, work result, dan BAST. |
| **Admin / Procurement / Finance** | Hub admin (Purchasing, Finance, Documents, Procurement & AP), delivery barang + goods receipt, invoice customer, payment, BAST, PO supplier, invoice supplier, dan laporan purchasing. |
| **Customer & Dokumen** | Master customer + kontak/PIC, project documents, Document Center, product knowledge. |
| **Penunjang** | AI Assistant (Gemini) & Knowledge Base, Notifikasi + web push, Profil, Pengaturan tema/aksen, Trash. |
| **Admin Panel** | Khusus Super Admin: kelola user, role/permission, audit log, dan data master. |

## Siapa yang memakai (role pengguna)

| Role | Peran |
|---|---|
| `super-admin` | Akses penuh + Admin Panel. |
| `management` | Assign lead ke sales, monitoring, dan rekap baca lintas divisi. |
| `lead-marketing` | Kelola marketing, monitor marketing, plus baca read-only teknisi (dokumen instalasi). |
| `marketing` | Mengelola lead, pipeline, WhatsApp Center, partners. |
| `sales` (termasuk `sales-nti`, `sales-mgk`, `sales-tps`, `sales-wani`) | Customer, follow-up, meeting, quotation, request, PO customer. Penulisan dibatasi PT masing-masing. |
| `inside-sales` | Task lead yang di-assign, draft quotation, PDF. |
| `estimator` | Price Request, produk, dan supplier. |
| `technician` / `lead-technician` | Pengerjaan project, jadwal, instalasi, BAST. Lead teknisi ditambah koordinasi & baca read-only sales/admin. |
| `admin` / `purchasing` / `finance` | Invoice, payment, procurement. Purchasing fokus supplier/PO/receipt; Finance fokus AP, bukti bayar customer, dan dashboard. |
| `prakerin-technician` / `prakerin-admin` | Read-only di divisinya. |
| `ceo` | Semua `view-*` tanpa `manage-*` (read-only). |

Aturan singkat:

- Mutasi selalu di belakang `manage-*`, baca di belakang `view-*`.
- **Multi-role didukung**; user boleh memegang lebih dari satu role.
- Hak akses granular memakai `spatie/laravel-permission`, ditambah pengecekan
  kepemilikan data dan batas PT.

## Alur bisnis end-to-end (Lead → Lunas)

Urutan resmi ada di `AGENTS.md` §7. Ringkasnya:

1. **Lead masuk (Marketing)** — lead dibuat bersama customer berstatus `lead`,
   status awal `cool` (tampil "New"); BOQ bisa dilampirkan.
2. **Kualifikasi (Sales)** — follow-up dan meeting (Online/Offline + foto
   bukti). Pipeline naik ke `warm`/`hot`; customer otomatis menjadi `deal`.
3. **Task & diskusi (Inside Sales)** — task lead, item pekerjaan, komentar,
   chat internal.
4. **Price request (Sales/Teknisi → Estimator)** — permintaan harga, diskusi,
   revisi, lalu harga dipakai di quotation.
5. **Quotation (Sales)** — draft, kirim, dilihat customer, revisi, lalu
   `accepted` atau `rejected`. **Quotation accepted = lead WON** dan wajib
   punya item tagihan.
6. **PO customer (Sales)** — unggah file PO, nomor PO, tanggal PO, cara bayar,
   deadline, alamat kirim.
7. **Verifikasi PO (Admin)** — diverifikasi atau dikembalikan dengan alasan.
8. **Convert project (Sales/Admin)** — hanya dari quotation `accepted` dengan
   PO terverifikasi dan belum pernah dikonversi. Item, nilai, nomor quotation,
   PO, dan deadline disalin ke project.
9. **Delivery (Admin/gudang)** — barang disiapkan, dikirim, diterima; goods
   receipt diverifikasi Admin.
10. **Survey, sizing, instalasi (Teknisi)** — technical request dari Sales,
    dokumen teknis, work result, progres project, jadwal teknisi.
11. **BAST (Teknisi/Admin)** — disiapkan, ditandatangani 3DY dan customer,
    lalu masuk Document Center.
12. **Invoice (Admin)** — DP, termin, atau pelunasan (`unpaid` → `partial` →
    `paid`).
13. **Payment (Admin/Finance)** — nominal dan bukti bayar dicatat; bukti hanya
    untuk yang berhak.
14. **Monitoring (Management)** — rekap per customer, aktivitas terakhir, dan
    status akhir lintas divisi.

Gate penting:

- **Satu pintu:** lead tidak boleh langsung menjadi project. Project hanya
  dibuat dari quotation `accepted` yang PO-nya sudah diverifikasi.
- Convert hanya sekali; project wajib punya customer dan sales owner.
- Pelanggaran aturan bisnis memakai pesan 422 yang jelas, bukan error 500.
- Procurement supplier (PO supplier, goods receipt, invoice supplier) terpisah
  dari invoice customer.

## Status resmi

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

Jangan mengarang status baru; tambah konstanta, label, badge, dan test lebih
dulu (`AGENTS.md` §7.4).

## Teknologi yang dipakai (ringkas)

- **Backend:** Laravel 13 (PHP 8.3), MySQL di produksi, SQLite lokal di folder
  divisi, Laravel Breeze untuk autentikasi, Spatie permission, sinkron Google
  Calendar, notifikasi WhatsApp gateway + web push, AI Gemini untuk asisten
  kantor.
- **Tampilan:** Blade dengan komponen `x-*`, Livewire 4, Alpine.js, Tailwind
  CSS 3 + Vite. Interaksi kompleks (toast, tab geser, dropdown, notification
  center) memakai Motion di React island.
- **Data & grafik:** komponen SVG internal (`x-donut-chart`, sparkline
  `SparklineBuilder`), FullCalendar untuk jadwal, SortableJS untuk kanban,
  AutoAnimate untuk animasi daftar.
- **Tema:** mode terang/gelap/sistem + tema aksen (Ocean, Terracotta, Purple,
  Emerald), token warna dan motion di `resources/css/app.css`.

## Standar pengerjaan singkat

- **UI/UX:** semua halaman mengikuti `DESIGN_SYSTEM.md`. Penjaga otomatis
  (`UiFeedbackStandardTest`, `DesignSystemGuardTest`) dan hook pre-commit
  menolak pelanggaran pada baris baru; halaman lama dimigrasi bertahap saat
  disentuh.
- **Backend:** ikuti `CODE_STANDARDS.md` (test lulus, struktur modul Customer,
  review AI untuk perubahan sensitif seperti hak akses, uang/invoice, migrasi,
  dan alur bisnis).
- **Kerja paralel:** satu divisi satu folder kerja dan satu branch (`AGENTS.md`
  §1). Fitur dikerjakan di folder divisi, merge ke `main` setelah test lulus.
- **Build:** `npm run build` selalu dijalankan dari `/var/www/3dyapp` (main),
  bukan dari folder divisi.
