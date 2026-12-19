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
| `AGENTS.md` | Aturan kerja multi-sesi (worktree divisi, alur branch, commit, build & cache server), matriks role, dokumen rencana, dan **alur bisnis resmi §7**. |
| `DESIGN_SYSTEM.md` | Satu-satunya sumber aturan UI/UX: kondisi kapan pakai apa, tombol, Lynk Dashboard Style, anti-slop, toast & konfirmasi, dropdown, tipografi & warna, motion, polish detail. |
| `CODE_STANDARDS.md` | Standar kualitas kode backend: test, struktur modul, kapan perlu review AI terpisah, larangan perintah destruktif. |
| `docs/reference/SISTEM-WEB.md` | Dokumentasi arsitektur dan cara kerja sistem secara lengkap (tech stack, modul, role, data, alur, operasional). |
| `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md` | Detail lengkap token tipografi, warna teks, kontras, dan tema aksen. |
| `docs/reference/DESIGN.md` | Catatan token dan komponen; pelengkap `DESIGN_SYSTEM.md`. |

## Isi website per modul

| Modul | Isinya |
|---|---|
| **Dashboard** | Dashboard utama role-aware (agenda, status project, customer terbaru) dan dashboard per divisi; KPI, kartu status, donut, sparkline SVG (Lynk Dashboard Style), serta tab workspace internal. |
| **Marketing** | Lead/Opportunity (pencatatan calon customer, pipeline kanban, import Excel, BOQ, activity log, monitoring), Partners, WhatsApp Center (multi akun perusahaan, histori percakapan, webhook gateway, bot), Dashboard Marketing. |
| **Sales** | Dashboard, My Leads, Follow Up, Meeting (Online/Offline + foto bukti), Schedule, DAR, POC, Quotation (penomoran, revisi, PDF per PT), dan Request. |
| **Inside Sales** | Request Queue (task lead, item pekerjaan, komentar, chat, lampiran), Clients & PIC, To Do List, Quotation List & Rekap, Project Documents, Folders & Letter Archive, Spreadsheet & API Settings. |
| **Estimator** | Queue permintaan harga modal produk, Price History, Pricelist/Produk, Suppliers; turut memproses Price Request instalasi dari Sales/Teknisi. |
| **Management** | Manage Sales (lead marketing, assign ke sales, KPI & target, activity log, team activity, drill-down sales rep), Monitoring lintas divisi, Manage Marketing/Technical/Admin. |
| **Teknisi / Engineer** | Dashboard, Work, Tasks, Sizing, Survey, Instalasi, Jadwal (FullCalendar + embed Google Calendar read-only), Project, Document, Work Results, Request, Field Work, dan BAST. |
| **Admin / Procurement / Finance** | Hub Admin: Purchasing (Customer PO, Supplier PO, Suppliers, Goods Receipts, Deliveries), Finance (Invoice, Payment, Supplier Invoices), Project Closing (BAST), dan Reports (Procurement Reports). |
| **Customer & Dokumen** | Master customer + kontak/PIC, project documents, Document Center, Knowledge Base, Product KB. |
| **Penunjang** | AI Assistant (Office Assistant via OpenRouter), Knowledge Base (Gemini), Product KB (Firecrawl + LLM), WhatsApp bot (Gemini), Notifikasi realtime (Reverb) + web push, Profil, Pengaturan bahasa/tema/aksen/notifikasi, Trash, dan tab workspace internal. |
| **Admin Panel** | Khusus Super Admin: User Management, Roles & Permissions, Work Type, Document Category, Project Status, Audit Log, dan Rekap Progres (developer worklog). |

## Siapa yang memakai (role pengguna)

| Role | Peran |
|---|---|
| `super-admin` | Akses penuh + Admin Panel; melewati semua pengecekan permission/role. |
| `management` | Assign lead ke sales, monitoring, KPI/target sales, rekap lintas divisi (baca). |
| `lead-marketing` | Kelola marketing, monitor marketing, plus baca read-only teknisi (dokumen instalasi). |
| `marketing` | Mengelola lead, pipeline, WhatsApp Center, partners. |
| `sales` (termasuk `sales-nti`, `sales-mgk`, `sales-tps`, `sales-wani`) | Customer, follow-up, meeting, schedule, quotation, request, PO customer. Penulisan dibatasi PT masing-masing lewat `PtAccess`. |
| `inside-sales` | Task lead yang ditugaskan, antrean request, draft/rekap quotation, PDF. |
| `estimator` | Queue permintaan harga, price history, produk, dan supplier. |
| `technician` / `lead-technician` | Pengerjaan project, jadwal, survey, instalasi, BAST. Lead teknisi ditambah koordinasi & baca read-only sales/admin. |
| `admin` / `purchasing` / `finance` | Admin: invoice, payment, procurement penuh. Purchasing: supplier/PO/receipt/AP tanpa bukti transfer customer. Finance: AP, bukti bayar customer, dan dashboard; baca-saja terhadap dokumen procurement. |
| `prakerin-technician` / `prakerin-admin` | Read-only di divisinya. |
| `ceo` | Semua `view-*` tanpa `manage-*` (read-only). |

Aturan singkat:

- Mutasi selalu di belakang `manage-*`, baca di belakang `view-*`.
- **Multi-role didukung**; user boleh memegang lebih dari satu role.
- Hak akses granular memakai `spatie/laravel-permission`, ditambah pengecekan
  kepemilikan data, batas PT, dan permission baca khusus area sensitif
  (`view-payment-proofs`, `view-supplier-pos`, `view-customer-finance`, dst.).
- Semua role juga mendapat `view-customer`, `view-trash`, dan `view-products`.

## Alur bisnis end-to-end (Lead → Lunas)

Urutan resmi ada di `AGENTS.md` §7. Ringkasnya:

1. **Lead masuk (Marketing)** — lead dibuat bersama customer berstatus `lead`,
   status awal `cool` (tampil "New"); BOQ bisa dilampirkan.
2. **Kualifikasi (Sales)** — follow-up dan meeting (Online/Offline + foto
   bukti). Pipeline naik ke `warm`/`hot`; customer otomatis menjadi `deal`.
3. **Task & diskusi (Inside Sales)** — task lead, item pekerjaan, request
   quotation/dokumen, komentar, chat internal.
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

Daftar ini mengikuti konstanta model terkini. `AGENTS.md` §7.4 memuat
ringkasan alur inti; bila ada status tambahan di kode, konstanta model menjadi
acuan teknis.

| Entitas | Status |
|---|---|
| Lead | `cool` (tampil New), `warm`, `hot`, `won`, `lost` |
| Customer | `lead`, `deal` |
| Proposal (quotation) | `draft`, `pending_technical`, `ready`, `sent`, `viewed`, `revision`, `accepted`, `rejected`, `expired`, `cancelled` |
| Price request | `waiting_lead`, `accepted`, `assigned`, `in_progress`, `waiting_sales_review`, `revision`, `completed`, `rejected`, `cancelled` |
| Technical request | `waiting_lead`, `accepted`, `rejected`, `assigned`, `in_progress`, `completed`, `cancelled` |
| Project | `Open`, `On Progress`, `Pending` (default), `Hold`, `Done`, `Cancelled`, `Warranty`, `Maintenance` |
| Goods delivery | `prepared`, `shipped`, `delivered` |
| Goods receipt | `draft`, `verified` |
| Invoice | `unpaid`, `partial`, `paid`, `cancelled` |
| Lead task | `todo`, `waiting_inside_sales`, `in_progress`, `quotation_ready`, `review`, `done`, `cancelled` |

Jangan mengarang status baru; tambah konstanta, label, badge, dan test lebih
dulu.

## Teknologi yang dipakai (ringkas)

- **Backend:** Laravel 13.8 (PHP 8.3), PostgreSQL di produksi (`tridayadb`) dan
  SQLite untuk lokal/test, queue/session database, cache file, Laravel Reverb
  untuk notifikasi realtime, Laravel Breeze + Google OAuth (Socialite) untuk
  autentikasi, Spatie permission, Dompdf untuk PDF quotation, Google Sheets
  OAuth, web push VAPID, gateway WhatsApp (Green API & Meta webhook).
- **AI:** Knowledge Base & WhatsApp bot memakai Gemini (`laravel/ai`); Office
  Assistant dan ekstraksi produk memakai OpenRouter; Product KB mengambil
  konten via Firecrawl.
- **Tampilan:** Blade dengan komponen `x-*`, Livewire 4.3 (chat lead/price
  request, project status list), Alpine.js, Tailwind CSS 3 + Vite 8. React 19
  island dengan Motion untuk notification center, toast, glide select, dan
  tab slider. Laravel Echo + Reverb untuk realtime.
- **Data & interaksi:** komponen SVG internal (`x-donut-chart`, sparkline
  `SparklineBuilder`), FullCalendar, SortableJS untuk kanban, AutoAnimate
  untuk animasi daftar, PDF.js + marked/DOMPurify untuk preview dokumen dan
  chat AI.
- **Tema & bahasa:** mode terang/gelap/sistem + empat aksen (Ocean, Terracotta,
  Purple, Emerald), disimpan sebagai preferensi server per user; antarmuka
  tersedia dalam Bahasa Indonesia dan Inggris.
- **Catatan Google Calendar:** sinkronisasi API/OAuth sudah dihapus; halaman
  Jadwal Teknisi memakai embed Google Calendar read-only.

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
- **Build & server:** `npm run build` selalu dijalankan dari `/var/www/3dyapp`
  (main), bukan dari folder divisi. Setelah merge ke main: `php artisan
  view:clear` dan reload PHP-FPM agar perubahan controller/view terbaca.
