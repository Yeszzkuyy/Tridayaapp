# SISTEM WEB 3DY APP

> Dokumentasi arsitektur dan cara kerja sistem web **3DY App** (Tridaya Group).
> Basis kode: `main` per 19 Desember 2026 (Laravel 13.x, PHP 8.3).
> Untuk gambaran produk yang lebih singkat, lihat `docs/reference/TENTANG-WEBSITE.md`.

---

## Daftar Isi

1. [Ringkasan Sistem](#1-ringkasan-sistem)
2. [Arsitektur & Tech Stack](#2-arsitektur--tech-stack)
3. [Struktur Folder Proyek](#3-struktur-folder-proyek)
4. [Modul & Alur Sistem per Divisi](#4-modul--alur-sistem-per-divisi)
5. [Role, Permission & Akses](#5-role-permission--akses)
6. [Struktur Data & Relasi](#6-struktur-data--relasi)
7. [Alur Penting End-to-End](#7-alur-penting-end-to-end)
8. [Keamanan & Operasional](#8-keamanan--operasional)
9. [Tema, Bahasa & Konvensi UI](#9-tema-bahasa--konvensi-ui)
10. [Pengembangan (Developer)](#10-pengembangan-developer)

---

## 1. Ringkasan Sistem

**3DY App** adalah aplikasi web internal berbasis CRM + ERP untuk **Tridaya Group** (3DY Group). Aplikasi menyatukan alur kerja seluruh divisi dalam satu platform multi-perusahaan (`pt_group`: NTI, MGK, TPS, WANI):

- **Marketing** — mencatat *lead* (calon customer), pipeline, partner, dan WhatsApp Center.
- **Sales** — mengelola lead miliknya, follow-up, meeting, jadwal, quotation, dan request teknis.
- **Inside Sales** — mengerjakan task/request dari Sales, antrean quotation, rekap, arsip dokumen, dan To Do List.
- **Estimator** — memproses permintaan harga modal produk, riwayat harga, pricelist, dan supplier.
- **Management** — meng-assign lead, memantau KPI/target sales, activity log, dan monitoring lintas divisi.
- **Teknisi / Engineer** — mengerjakan project, work, survey, sizing, instalasi, jadwal, work result, dan BAST.
- **Admin / Purchasing / Finance** — PO customer, supplier PO, delivery, goods receipt, invoice, payment, supplier invoice, BAST, dan laporan procurement.
- **Customer & Dokumen** — master customer/PIC, Document Center, project documents, Knowledge Base, Product KB.
- **Admin Panel** — khusus Super Admin: user, role/permission, data master, audit log, dan Rekap Progres (developer worklog).

Tagline aplikasi: **"Full Visibility. Zero Guesswork"** — semua divisi melihat kondisi terbaru satu customer, dari lead masuk sampai proyek selesai dan tertagih.

Alur inti bisnis resmi ada di `AGENTS.md` §7 dan diringkas di bagian 7 dokumen ini. Prinsip utamanya **satu pintu**: lead tidak boleh langsung menjadi project; project hanya dibuat dari quotation `accepted` yang PO customer-nya sudah diverifikasi.

---

## 2. Arsitektur & Tech Stack

Arsitektur: **monolitik** Laravel dengan pemisahan divisi lewat **role, permission, policy, dan batas PT** — bukan microservice. Sebagian besar halaman dirender di server (Blade) dan diperkaya komponen interaktif di sisi klien.

### Backend (`composer.json`)

| Teknologi | Versi | Kegunaan |
|---|---|---|
| PHP | ^8.3 | Bahasa pemrograman |
| Laravel Framework | ^13.8 | Kerangka aplikasi (MVC, queue, scheduler, events) |
| livewire/livewire | ^4.3 | Komponen stateful: chat lead/price request, project status list |
| spatie/laravel-permission | ^8.3 | Role & permission (RBAC) |
| laravel/reverb | ^1.12 | Broadcast realtime (notifikasi) |
| laravel/socialite | ^5.31 | Login/link Google OAuth |
| laravel-notification-channels/webpush | ^13.0 | Web push (VAPID) |
| laravel/ai | ^0.8.0 | Integrasi provider AI (Gemini/OpenAI/OpenRouter) |
| barryvdh/laravel-dompdf | ^3.1 | Generate PDF quotation |
| phpoffice/phpspreadsheet | ^5.9 | Baca/tulis Excel/CSV (import lead, export) |
| google/apiclient | ^2.19 | Google API (OAuth Sheets, dll.) |

Dev/test: Laravel Breeze (`^2.4`), PHPUnit (`^12.5`), Pint, Pail, Mockery, Collision.

### Frontend (`package.json` + `vite.config.js`)

| Teknologi | Versi | Kegunaan |
|---|---|---|
| Blade + komponen `x-*` | — | Render utama halaman dan komponen UI |
| Alpine.js | ^3.4 | Interaktivitas ringan (dropdown, modal, toggle, store UI) |
| React + Motion | ^19.3 / ^13.4 | Island interaktif: notification center, toast viewport, glide select, rubber segment |
| Tailwind CSS + `@tailwindcss/forms` | ^3.1 | Styling utility, token tema, normalisasi form |
| Vite + `@vitejs/plugin-react` | ^8.0 / ^6.1 | Build tool dan bundling entry JS/CSS |
| FullCalendar | ^6.1 | Tampilan kalender/jadwal |
| SortableJS | ^1.15 | Drag & drop kanban pipeline |
| @formkit/auto-animate | ^0.11 | Animasi daftar/kartu yang ditandai `data-auto-animate` |
| pdfjs-dist | ^6.4 | Preview PDF di browser |
| marked + DOMPurify | ^18 / ^3.4 | Render dan sanitasi Markdown chat AI |
| laravel-echo + pusher-js | ^2.3 / ^8.5 | Klien broadcast realtime (Reverb) |

Entry Vite utama (`resources/js/app.js`, `app.css`, `doc-thumbs.js`, `pipeline-dnd.js`, `rubber-segment.jsx`, `glide-select.jsx`, `notification-center.jsx`, `submit-loader.js`, `pending-name.js`) ditambah CSS/JS halaman yang di-import lewat `@vite`. Grafik dashboard memakai komponen SVG internal (`x-donut-chart`, `SparklineBuilder`), bukan library chart eksternal.

### Runtime & konfigurasi penting

- **Time zone:** `Asia/Jakarta` (`config/app.php`).
- **Bahasa:** dukungan `id` dan `en` lewat `lang/id.json` + `lang/en.json`, middleware `SetLocale` mengikuti preferensi user (Profil → Setting → Bahasa).
- **Database:** PostgreSQL di produksi (`tridayadb`) dan SQLite untuk lokal/test. Sebagian migration memakai fitur khusus PostgreSQL (partial unique index, trigger race guard, audit append-only), jadi MariaDB belum menjadi pengganti langsung.
- **Queue/session/cache/broadcast:** queue dan session `database`, cache `file`, broadcast `reverb`.
- **Storage:** disk lokal; file unggahan berada di `storage/` dan sebagian diakses lewat symlink publik.
- **AI:** Knowledge Base & WhatsApp bot memakai Gemini (`GEMINI_API_KEY`); Office Assistant dan ekstraksi produk memakai OpenRouter; Product KB memakai Firecrawl + LLM.
- **Integrasi Google:** login Google (Socialite), Google Sheets OAuth untuk penomoran/rekap quotation Inside Sales, Google Maps/Places untuk autocomplete lokasi jadwal. **Sinkronisasi API Google Calendar sudah dihapus** — halaman Jadwal Teknisi hanya menampilkan embed Google Calendar read-only.
- **WhatsApp:** integrasi gateway (webhook `api/whatsapp/webhook`, dikecualikan dari CSRF), multi-akun perusahaan, bot berbasis AI.
- **Scheduler** (`routes/console.php`): `schedules:remind` tiap menit, `followups:remind` harian, `leads:overdue` per jam, `meetings:remind` harian 17:00, `proposals:expire` harian 01:30, `documents:purge-trash` per jam.

---

## 3. Struktur Folder Proyek

```
3dyapp/
├── app/
│   ├── Ai/                     # Agent AI (WhatsApp sales bot, summarizer)
│   ├── Console/                # Command artisan + DestructiveCommandGuard
│   ├── Enums/                  # Enum (mis. ProjectStatus)
│   ├── Http/Controllers/       # ±71 controller per modul
│   ├── Http/Middleware/        # SetLocale, SetSecurityHeaders, workspace, instant save, dll.
│   ├── Livewire/               # LeadTaskChat, PriceRequestChat, ProjectStatusList
│   ├── Models/                 # ±73 model Eloquent
│   ├── Notifications/          # Notifikasi database, mail, web push
│   ├── Observers/              # Customer, Project, Survey, Instalasi, SizingProject, PriceRequest
│   ├── Policies/               # Otorisasi per record
│   ├── Providers/              # AppServiceProvider (Gate, observer, macro whereLike)
│   ├── Services/               # Alur bisnis: quotation, project, procurement, dokumen, dll.
│   └── Support/                # Helper: PtAccess, CustomerAccess, Quotation*, SparklineBuilder, dll.
├── config/                     # app, ai, services, workspace, quotation_sheets, dll.
├── database/
│   ├── migrations/             # ±252 migrasi + trigger PostgreSQL tertentu
│   └── seeders/                # RoleAndPermissionSeeder, SampleDataSeeder, Seeders master
├── lang/                       # en.json & id.json
├── resources/
│   ├── css/                    # Tailwind + token tema/aksen
│   ├── js/                     # app.js, appearance, confirm, workspace, island React, dll.
│   └── views/                  # Blade per divisi + components/layouts/partials
├── routes/
│   ├── web.php                 # Route utama modul (auth.php di-require di akhir)
│   ├── auth.php                # Auth Breeze/Google
│   ├── console.php             # Jadwal command
│   ├── channels.php            # Broadcast channel Reverb
│   └── ...                     # File route divisi lama tidak aktif
├── tests/
│   ├── Feature/                # ±234 file test fitur
│   ├── Unit/                   # ±21 file test unit
│   ├── js/                     # Test JS (node --test)
│   └── e2e/                    # Skenario Playwright
├── docs/                       # Dokumen produk, arsitektur, audit, rencana, panduan
├── AGENTS.md                   # Aturan kerja, role, alur bisnis resmi
├── DESIGN_SYSTEM.md            # Aturan UI/UX
└── CODE_STANDARDS.md           # Standar kode backend
```

Catatan route: `bootstrap/app.php` memuat `routes/web.php`, `routes/console.php`, dan `routes/channels.php`; `routes/auth.php` di-require dari `routes/web.php`. File seperti `routes/admin.php`, `marketing.php`, `teknisi.php`, `monitoring.php`, `admin-panel.php` bukan sumber route aktif — cek dengan `php artisan route:list --path=<awalan>`. Ada sekitar 550 entri route terdaftar (per tanggal dokumen ini).

---

## 4. Modul & Alur Sistem per Divisi

### 4.1 Dashboard

- **Dashboard utama (`/dashboard`)** bersifat role-aware: kartu KPI, ringkasan status project, agenda/task hari ini, dan customer terbaru sesuai hak akses.
- **Dashboard per divisi**: Marketing, Sales (KPI personal, target, lead terlambat, urgent follow-up), Teknisi (progres pekerjaan, project terbaru, teknisi aktif/idle, field jobs), Inside Sales (antrean request, draft/siap/sent/Won PO, pengingat harian).
- Gaya visual mengikuti Lynk Dashboard Style: kartu KPI, donut, bar, sparkline SVG internal, animasi sesuai skala motion `DESIGN_SYSTEM.md`.

### 4.2 Marketing

Menu: Dashboard, Lead/Opportunity, Pipeline, Partners, Activity Log, Monitoring, WhatsApp Center.

- **Lead/Opportunity** — status pipeline `cool` (tampil New), `warm`, `hot`, `won`, `lost`; sumber lead (WhatsApp, email, telepon, canvassing, event, website, referral, social media, other); segmentasi; PT group; lampiran BOQ/dokumen; import Excel/CSV.
- **Pipeline** — kanban drag & drop dengan SortableJS; kolom New (virtual, lead belum di-acknowledge) dan status pipeline.
- **Partners** — data partner eksternal yang bisa direlasikan ke lead.
- **WhatsApp Center** — akun WhatsApp perusahaan, histori percakapan, webhook gateway (Green API & Meta), penugasan percakapan, bot AI.
- **Dashboard Marketing** — tren lead per bulan, distribusi sumber, funnel status, tabel detail lead per status.

### 4.3 Sales

Menu utama: Dashboard, My Leads, Follow Up, Meeting, Schedule, Quotation, Request (ditambah DAR, POC, dan Price Request instalasi di area kerja Sales).

- **My Leads & Dashboard Sales** — lead milik sales (dibatasi PT lewat `PtAccess`), KPI personal & target, export CSV.
- **Follow Up & Meeting** — tindak lanjut customer dan meeting dengan mode Online/Offline serta foto bukti.
- **Schedule** — jadwal aktivitas sales; alamat dapat memakai Google Maps/Places.
- **Quotation (Proposal)** — draft, revisi, penomoran quotation, opsi item, kalkulasi harga/margin, PDF per PT (NTI/MGK/TPS/WANI via Dompdf), status `draft` sampai `accepted`/`rejected`, integrasi rekap Google Sheets.
- **Request** — hub permintaan dari Sales (technical request, diskusi, lampiran) dan Request Harga instalasi ke Estimator.

### 4.4 Inside Sales

Menu: Dashboard, Request Queue, Clients & PIC, To Do List, Quotation List & Rekap, Project Documents, Folders & Letter Archive, Spreadsheet & API Settings.

- **Request Queue / LeadTask** — task dari Sales (request quotation atau dokumen): status `todo`, `waiting_inside_sales`, `in_progress`, `quotation_ready`, `review`, `done`, `cancelled`; item pekerjaan, komentar, lampiran, chat internal (Livewire), dan pembuatan quotation.
- **Quotation List & Rekap** — daftar/rekap quotation beserta status dan PDF; terhubung ke OAuth Google Sheets untuk penomoran/rekap.
- **Clients & PIC** — data customer dan kontak PIC yang relevan untuk Inside Sales.
- **To Do List** — pengingat harian pribadi.
- **Project Documents & Folders/Letter Archive** — akses dokumen proyek dan arsip surat/folder.

### 4.5 Estimator

Menu: Queue, Price History, Pricelist, Suppliers.

- **Queue permintaan harga modal produk (`EstimatorRequest`)** — tiket dari Sales/Management/Inside Sales untuk harga modal produk; Estimator menjawab, revisi, atau menolak. Terpisah dari Price Request instalasi (`PriceRequest`) yang dikelola lewat alur Sales/Teknisi → Estimator.
- **Price History & Pricelist** — riwayat harga, katalog produk, pembaruan harga massal.
- **Suppliers** — Estimator dapat menambah/mengubah master supplier sendiri (`manage-suppliers`), tanpa menunggu Admin; modul procurement tetap di Admin.

### 4.6 Management

Menu: Manage Sales (dengan sub-menu KPI, Activity Log, Team Activity, drill-down sales rep), Manage Marketing, Manage Technical, Manage Admin, dan Monitoring.

- **Manage Sales** — melihat lead dari Marketing, mengisi solusi/progress, assign lead ke Sales, mengatur target/KPI, memantau aktivitas tim.
- **Monitoring** — rekap per customer lintas divisi: aktivitas terakhir, status keseluruhan, dan tautan ke halaman detail masing-masing divisi.

### 4.7 Teknisi / Engineer

Menu: Dashboard, Work, My Tasks, Sizing, Schedule, Project, Document, Work Results, Survey, Instalasi, Request, Field Work, BAST.

- **Project & Work** — project milik customer dengan status dari tabel `project_statuses`, work type, PIC engineer, teknisi pendukung, progres, task, support, activity, dan dokumen.
- **Survey/Sizing/Instalasi** — pelaksanaan pekerjaan lapangan; observer terkait menyinkronkan progres/status.
- **Jadwal Teknisi** — kalender FullCalendar dan embed Google Calendar read-only; perubahan jadwal dilakukan di Google Calendar. Integrasi sinkronisasi API/OAuth sudah dihapus.
- **Work Results & Document** — hasil kerja dan dokumentasi instalasi; BAST disiapkan/ditandatangani lalu masuk Document Center.
- **Request & Field Work** — daftar technical request dan pekerjaan lapangan yang ditugaskan.

### 4.8 Admin / Purchasing / Finance

Menu di bawah **Admin**: Dashboard Hub, Purchasing (Customer PO, Supplier PO, Suppliers, Goods Receipts, Deliveries), Finance (Invoice, Payment, Supplier Invoices), Project Closing (BAST), Reports (Procurement Reports).

- **Customer PO & verifikasi** — PO dari Sales diverifikasi/dikembalikan Admin; menjadi syarat convert project.
- **Supplier PO, Goods Receipts, Deliveries** — alur procurement dan logistik; goods receipt diverifikasi Admin.
- **Invoice & Payment** — invoice customer DP/termin/pelunasan dengan status `unpaid` → `partial` → `paid`; pencatatan payment dan bukti bayar (dibatasi `view-payment-proofs`).
- **Supplier Invoices** — invoice supplier terpisah dari invoice customer.
- **BAST & Procurement Reports** — project closing serta laporan procurement.
- Hak akses baca area admin dipecah per permission (`view-admin-hub`, `view-supplier-pos`, `view-supplier-invoices`, `view-payment-proofs`, `view-goods-receipts`, `view-customer-finance`), bukan hanya `view-admin`.

### 4.9 Customer, Dokumen & Penunjang

- **Customer & PIC** — master customer (`deal` tampil di daftar default; prospek `lead` lewat filter), kontak PIC, riwayat aktivitas.
- **Document Center & Project Documents** — penyimpanan/mirror dokumen (document registry, kategori, aktivitas dokumen, trash/restore).
- **Knowledge Base & Product KB** — basis pengetahuan AI (Gemini) dan katalog produk hasil ekstraksi konten (Firecrawl + LLM/OpenRouter).
- **AI Assistant** — Office Assistant (OpenRouter) dan chat AI; WhatsApp bot memakai Gemini.
- **Notifikasi** — Notification Center React island, toast global, broadcast Reverb, web push VAPID.
- **Profil, Settings, Trash** — bahasa, tema/aksen, notifikasi, dan pemulihan data terhapus sesuai hak akses.
- **Tab workspace internal** — beberapa halaman dapat dibuka sebagai tab di dalam workspace aplikasi (layout embed); batas tab desktop/mobile diatur di `config/workspace.php`.

### 4.10 Admin Panel (Super Admin)

Route di bawah `permission:manage-monitoring` (dipakai Super Admin karena bypass Gate):

- **User Management** — buat/ubah/hapus user dan assign role.
- **Roles & Permissions** — kelola role dan permission Spatie.
- **Work Type, Document Category, Project Status** — data master.
- **Audit Log** — log aktivitas penting.
- **Rekap Progres (developer worklog)** — generator rekap progres 2-harian dari commit git; antarmukanya mengikuti locale user (`id`/`en`).

---

## 5. Role, Permission & Akses

Package: **spatie/laravel-permission**. Permission dibuat dengan pola `manage-{divisi}` / `view-{divisi}` ditambah izin lintas divisi dan izin baca area sensitif.

Daftar permission utama (`RoleAndPermissionSeeder`):

```
manage-marketing, view-marketing
manage-sales, view-sales
manage-admin, view-admin
manage-technician, view-technician
manage-monitoring, view-monitoring
view-customer, view-trash
view-products, manage-products
manage-price-requests, manage-suppliers
monitor-marketing, monitor-technical
manage-sales-leads, view-management
manage-inside-sales
view-admin-hub, view-supplier-pos, view-supplier-invoices,
view-payment-proofs, view-goods-receipts, view-customer-finance
```

Semua role divisi juga mendapat `common` = `view-customer`, `view-trash`, `view-products`.

| Role | Permission utama |
|---|---|
| **super-admin** | Semua permission; bypass semua gate lewat `Gate::before`. |
| **marketing** | `manage-marketing`, `view-marketing` + common |
| **lead-marketing** | marketing + `monitor-marketing`, `view-technician` |
| **sales** / **sales-nti** / **sales-mgk** / **sales-tps** / **sales-wani** | `manage-sales`, `view-sales` + common; penulisan dibatasi PT lewat `PtAccess` |
| **inside-sales** | `manage-inside-sales` + common |
| **estimator** | `manage-price-requests`, `manage-products`, `manage-suppliers` + common |
| **technician** | `manage-technician`, `view-technician` + common |
| **lead-technician** | technician + `monitor-technical`, `view-sales`, `view-admin` |
| **management** | `manage-sales-leads`, `view-marketing`, `view-sales`, `view-technician`, `view-admin`, `view-monitoring`, `monitor-marketing` + seluruh izin baca admin + common |
| **admin** | `manage-admin`, `view-admin`, `view-sales`, seluruh izin baca admin + common |
| **purchasing** | `manage-admin`, `view-admin`, `view-sales`, baca admin kecuali `view-payment-proofs` + common |
| **finance** | `view-admin`, `view-sales`, seluruh izin baca admin termasuk `view-payment-proofs` + common (tanpa `manage-admin`) |
| **prakerin-technician** | `view-technician` + common |
| **prakerin-admin** | `view-admin` + common |
| **ceo** | Semua `view-*` (termasuk `view-management` dan baca admin), tanpa `manage-*` |

Cara pemakaian:

- **Middleware route:** `permission:manage-sales`, `permission:view-marketing|manage-marketing`, dst.
- **Guard view:** `@can(...)` untuk menu dan tombol aksi; sidebar menampilkan menu kerja untuk divisi yang boleh dikelola dan recap untuk divisi lain.
- **Policy & kepemilikan:** aksi record dicek di Policy/controller; `PtAccess` membatasi tulis per PT; `CustomerAccess`/`DocumentAccess` membatasi customer/dokumen.
- **Multi-role didukung:** user boleh memegang lebih dari satu role.
- **Admin vs Super Admin:** `admin` adalah divisi operasional; role root pemilik sistem disebut **Super Admin** (`super-admin`).

---

## 6. Struktur Data & Relasi

Per 19 Desember 2026 terdapat sekitar **73 model Eloquent** dan **252 file migrasi**. Relasi inti antar entitas utama:

```
User ──assigned_to──→ Lead ──customer_id──→ Customer ──→ Project
                         │                        │
                         ├──→ LeadActivity        ├──→ ProjectTask
                         ├──→ LeadDocument        ├──→ ProjectDocument
                         ├──→ LeadTask ──→ Proposal (Quotation) ──→ ProposalItem
                         └──partner_id──→ Partner │        │
                                                   │        └──→ Invoice ──→ Payment
Customer ──→ FollowUp / SalesSchedule              ├──→ Survey / SizingProject / Instalasi
Customer ──→ PurchaseOrder ──→ GoodsDelivery/Receipt
Customer ──→ SupplierInvoice ──→ SupplierPayment
Project   ──→ TechnicianSchedule ──→ User (teknisi)
```

Tabel utama (contoh kolom kunci):

| Tabel | Kolom/konsep penting |
|---|---|
| `users` | name, email, avatar, preferences (tema/bahasa), role legacy |
| `customers` | name, company, contact, address, phone, whatsapp, email, status (`lead`/`deal`), opportunity_type, sales_owner, deleted_by |
| `leads` | customer_id, partner_id, pt_group, segment, status, source, kebutuhan, solusi, progress_notes, incoming_date, assigned_to |
| `lead_tasks` | lead_id, title, request_type, assigned_to, created_by, status, priority, due_date, cancel_reason |
| `proposals` | lead_id, lead_task_id, proposal_number, revision_number, is_latest, company_code, status, subtotal/tax/grand_total, pdf_path |
| `proposal_items` | proposal_id, deskripsi item, opsi, quantity, harga, diskon, total |
| `price_requests` | lead/project/customer, requested_by, assigned_to, handled_by, status, file quotation/reply |
| `estimator_requests` | permintaan harga modal produk (terpisah dari Price Request instalasi) |
| `technical_requests` | lead_id, project_id, requested_by, request_type, status, assigned_technician_id, target_date |
| `surveys`, `sizing_projects`, `instalasis` | data pekerjaan lapangan dan status pelaksanaan |
| `projects` | customer_id, work_type_id, project_status_id, sales_user_id, pic_engineer, support_technicians, project_name, project_code, quotation_number, progress, workflow_state |
| `project_statuses` | name (Open/On Progress/Pending/Hold/Done/Cancelled/Warranty/Maintenance), code, is_default, sort_order |
| `invoices`, `invoice_items` | invoice_type (dp/termin/pelunasan/full), customer/project, status, nominal, due_date |
| `payments` | invoice_id, nominal, bukti bayar, tanggal |
| `purchase_orders`, `supplier_purchase_orders`, `goods_deliveries`, `goods_receipts` | PO customer, PO supplier, delivery, receipt |
| `supplier_invoices`, `supplier_payments` | AP dan pembayaran supplier |
| `technician_schedules` | user/teknisi, project, title, start_at, end_at, status; kolom Google Calendar lama dipertahankan sebagai data legacy |
| `whatsapp_accounts`, `whatsapp_conversations`, `whatsapp_messages` | multi-akun WhatsApp, histori, preferensi percakapan |
| `knowledge_base_documents`, `knowledge_documents`, `knowledge_chunks` | basis pengetahuan AI |
| `audit_logs` | jejak audit (append-only di PostgreSQL) |

Soft delete: banyak model memakai `SoftDeletes` dan masuk **Trash** untuk restore/hapus permanen sesuai izin dan aturan DPDP/retensi. Data transaksi keuangan, audit, dan trigger tertentu dilindungi di level database (race guard customer, audit log immutable, partial unique index).

Status yang dipakai di kode (konstanta model):

- **Lead:** `cool`, `warm`, `hot`, `won`, `lost` (`cool` tampil "New").
- **Customer:** `lead`, `deal`.
- **Proposal (Quotation):** `draft`, `pending_technical`, `ready`, `sent`, `viewed`, `revision`, `accepted`, `rejected`, `expired`, `cancelled`.
- **Price Request:** `waiting_lead`, `accepted`, `assigned`, `in_progress`, `waiting_sales_review`, `revision`, `completed`, `rejected`, `cancelled`.
- **Technical Request:** `waiting_lead`, `accepted`, `rejected`, `assigned`, `in_progress`, `completed`, `cancelled`.
- **Project:** `Open`, `On Progress`, `Pending` (default), `Hold`, `Done`, `Cancelled`, `Warranty`, `Maintenance`.
- **Goods Delivery:** `prepared`, `shipped`, `delivered`; **Goods Receipt:** `draft`, `verified`.
- **Invoice:** `unpaid`, `partial`, `paid`, `cancelled`.
- **Lead Task:** `todo`, `waiting_inside_sales`, `in_progress`, `quotation_ready`, `review`, `done`, `cancelled`.
- **Sales Schedule:** `scheduled`, `completed`, `cancelled`, `rescheduled`.

---

## 7. Alur Penting End-to-End

Urutan resmi ada di `AGENTS.md` §7. Ringkasnya:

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

Gate yang tidak boleh dilanggar:

1. **Quotation accepted = lead WON.** Status lead berubah lewat alur quotation resmi, bukan diubah manual di form lain.
2. **Convert hanya dari quotation.** Sales tidak boleh membuat project langsung dari lead; Admin/Teknisi tetap punya alur project non-quotation sesuai aturan lama.
3. **PO wajib lengkap sebelum convert:** file PO, nomor PO, tanggal PO, cara bayar, deadline, alamat kirim, sudah diverifikasi, dan tidak sedang dikembalikan.
4. **Convert hanya sekali.** Quotation yang sudah punya project tidak bisa dikonversi ulang, termasuk project yang sudah di-soft-delete.
5. **Quotation accepted wajib punya item tagihan.**
6. **Project wajib punya customer dan sales owner.**
7. **Customer `lead` tidak tampil di daftar Customer default**; berubah menjadi `deal` saat lead `warm`/`hot`/`won` atau quotation accepted.
8. **Perubahan status penting punya jejak** (aktivitas + notifikasi).
9. **Pelanggaran aturan bisnis memakai pesan 422 yang jelas**, bukan error 500.
10. **Dokumen transaksi bukan dokumen project.** Invoice, PO customer, dan bukti bayar dikelola di modul Admin.

---

## 8. Keamanan & Operasional

### Keamanan

- **Autentikasi:** email/password (Breeze, rate limit per akun/IP), Google OAuth (Socialite), verifikasi email, halaman pending approval untuk user tanpa role/permission, reset password dengan throttle.
- **Otorisasi berlapis:** middleware permission + guard `@can` di Blade + Policy per record + `PtAccess` per PT + permission baca khusus area admin sensitif. `super-admin` bypass lewat `Gate::before`.
- **Validasi input & file:** validasi request di controller, aturan `SecureFile`/batas ukuran untuk unggahan, pengecekan kepemilikan dokumen sebelum preview/download.
- **Keamanan web:** CSRF Laravel di semua form (kecuali webhook WhatsApp yang ditandai eksplisit), security headers middleware, hash password, token CSRF basi diarahkan ke login dengan pesan jelas.
- **Audit & integritas data:** `AuditLogger`, audit log append-only, trigger PostgreSQL untuk race guard transaksi customer, `DestructiveCommandGuard` yang menolak perintah DB destruktif di luar test.
- **Logging 422:** penolakan aturan bisnis dicatat agar pemicunya bisa dilacak.

### Operasional & multi-sesi

- Website dilayani dari folder `main` (`/var/www/3dyapp`). Folder ini tidak dipakai untuk kerja fitur.
- Pengembangan memakai **git worktree**: satu divisi satu folder & branch (`feature/div-<divisi>`), maksimal 9 folder aktif. Daftar aktual ada di `AGENTS.md` §1.2 dan panduan lengkap di `docs/ops/WORKTREE-GUIDE.md`.
- Database lokal folder divisi memakai SQLite di folder itu sendiri; jangan menyalin `.env` production.
- Alur: fitur di branch divisi → `php artisan test` lulus → merge ke `main` → folder divisi menarik `main`; build frontend (`npm run build`) selalu dijalankan dari `/var/www/3dyapp`.
- Setelah merge ke main: `php artisan view:clear`, rapikan izin cache storage bila perlu, dan `sudo systemctl reload php8.3-fpm` (opcache `validate_timestamps=0`, perubahan route/controller/view baru terbaca setelah reload).
- Hook git `.githooks` menegakkan format commit dan menjalankan penjaga desain; aktifkan dengan `scripts/setup-hooks.sh`.

### Perintah penting

```bash
# Test
php artisan test
npm run test:js

# Cache view (deteksi error Blade)
php artisan view:clear

# Build frontend — hanya dari /var/www/3dyapp
npm run build

# Seed ulang role & permission
php artisan db:seed --class=RoleAndPermissionSeeder

# Cek route aktif
php artisan route:list --path=<awalan>
```

---

## 9. Tema, Bahasa & Konvensi UI

- **Mode tampilan:** `light`, `dark`, `system` (`data-mode` di `<html>`) + empat tema aksen: Ocean, Terracotta, Purple, Emerald (`resources/css/themes/accent/*.css`). Preferensi disimpan di server (preferensi user), bukan localStorage.
- **Bahasa:** Indonesia (`id`) dan Inggris (`en`) lewat file JSON di `lang/`; semua teks UI memakai `__()`/`trans_choice()`. `LangParityTest` menjaga paritas kunci `en.json` ↔ `id.json`.
- **Sumber aturan UI:** `DESIGN_SYSTEM.md` — wajib dibaca sebelum mengubah halaman/komponen. Ringkasan:
  - Tombol: `<x-icon-button variant="solid" reveal>` untuk CTA Add berdiri sendiri; `<x-flow-button>` (maks 2) atau `<x-icon-button variant="solid">` tanpa `reveal` untuk tombol berdampingan; `<x-back-button>` untuk kembali.
  - Dropdown: `<x-glide-select>`; opsi banyak wajib versi ber-pencarian.
  - Input harga: `<x-rupiah-input>` (format Rp tanpa desimal).
  - Feedback: toast global; aksi berisiko: `<x-confirm-dialog>`.
  - Tab/halaman sejajar: bar slider `RubberSegment`.
  - Animasi: durasi dan kurva wajib dari skala resmi `DESIGN_SYSTEM.md` Bab 4.1; hormati `prefers-reduced-motion`.
  - Tipografi minimum 12px; dark mode wajib punya pasangan kelas `dark:*`; hindari komponen/tombol legacy yang belum dimigrasi.
- **Penjaga otomatis:** `php artisan test --filter=UiFeedbackStandardTest` dan `php artisan test --filter=DesignSystemGuardTest` (menolak dropdown bawaan browser, teks di bawah 12px, dan durasi animasi di luar skala resmi pada baris yang ditambahkan).

---

## 10. Pengembangan (Developer)

### Dokumentasi terkait

| Topik | File |
|---|---|
| Gambaran produk | `docs/reference/TENTANG-WEBSITE.md` |
| Dokumen arsitektur mendalam | `docs/architecture-audit/application-architecture.md`, `frontend-architecture.md`, `authorization-architecture.md`, `integration-architecture.md`, `business-workflow-map.md`, `module-inventory.md`, `module-dependency-map.md` |
| Database & ERD | `docs/reference/DATABASE-V1.md`, `docs/reference/ERD-V1.md`, `docs/architecture-audit/phase-2-database-inventory.md`, `phase-2-entity-relationship-map.md` |
| Desain & tema | `docs/reference/DESIGN.md`, `docs/reference/DARK-MODE-SYSTEM.md`, `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`, `DESIGN_SYSTEM.md` |
| Google Calendar | `docs/reference/GOOGLE-CALENDAR.md` |
| Panduan operasional | `docs/panduan/`, `docs/ops/WORKTREE-GUIDE.md` |
| Rencana & audit | `docs/plans/`, `docs/audit/`, index `docs/README.md` |
| Aturan kerja & alur bisnis | `AGENTS.md` (alur resmi §7), `CODE_STANDARDS.md` |

### Alur menambah/mengubah fitur

1. Tentukan divisi & folder worktree sesuai `AGENTS.md` §1.
2. Route di `routes/web.php` (atau `auth.php` untuk auth); cek permission yang tepat.
3. Controller tipis: validasi + otorisasi; aturan bisnis di Service/Model/Support; jangan menaruh query panjang di Blade.
4. View Blade + komponen `x-*` sesuai `DESIGN_SYSTEM.md`; gunakan `@vite` untuk entry JS/CSS yang sudah terdaftar.
5. Tambah/ubah test PHPUnit (Feature/Unit), test JS bila menyentuh modul JS, dan cek halaman dark/light/mobile.
6. Sebelum merge: `php artisan test` lulus (suite penuh; durasinya lama, jalankan di background), `UiFeedbackStandardTest`, `DesignSystemGuardTest`, `LangParityTest` bila menyentuh teks, dan `npm run build` dari main bila menambah kelas Tailwind baru.
7. Bila pekerjaan dikelola sebagai rencana repo, catat di `docs/plans/<divisi>/PLAN-*.md` sesuai `AGENTS.md` §8.2; ikuti aturan commit dan merge di `AGENTS.md` §5.

### Test

- Framework: PHPUnit 12.5 di atas Laravel 13; database test SQLite in-memory (`phpunit.xml`), Vite dinonaktifkan di test.
- Struktur: `tests/Feature` (±234 file), `tests/Unit` (±21 file), `tests/js` (node --test via `npm run test:js`), `tests/e2e` (Playwright).
- Perintah: `php artisan test`, `php artisan test --filter=...`, `npm run test:js`.
- Cakupan: auth/otorisasi, alur bisnis Lead→Quotation→Project→BAST→Invoice→Payment, procurement, role per PT, dokumentasi, AI/notifikasi, dan guard desain/bahasa.

### Deploy & rollback

- Perubahan view/controller/service: setelah merge ke `main` dan `git pull`, jalankan `php artisan view:clear` dan `sudo systemctl reload php8.3-fpm`; tidak perlu build jika tidak ada perubahan CSS/JS.
- Perubahan migrasi: jalankan `php artisan migrate` (bukan perintah destruktif), cek urutan migrasi PostgreSQL, dan siapkan rollback bila ada backfill data.
- Rollback kode: revert commit paket lalu reload FPM/view cache; untuk migrasi, gunakan migration rollback/forward fix yang disetujui, bukan reset database.
