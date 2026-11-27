# CRM Workflow End-to-End: Marketing sampai Closing

**Status:** Audit dan dokumentasi. Belum implementasi.
**Tanggal:** 2026-11-26
**Repository:** `/var/www/3dyapp`
**Mode:** Read-only. Tidak ada perubahan kode, database, migration, atau production.
**Sumber utama:** hasil wawancara Sales, Admin/Purchasing/Finance, dan Management yang sudah dirangkum di `docs/reference/BUSINESS-DISCOVERY-3DY-V1.md`; keputusan bisnis di `docs/architecture-audit/business-decision-alignment.md`; audit workflow di `docs/architecture-audit/business-workflow-map.md`; status keputusan di `docs/architecture-audit/phase-2.1-business-alignment-matrix.md`; roadmap di `docs/architecture-audit/phase-2.2-implementation-roadmap.md`.

## 0. Cara Membaca Dokumen

Setiap poin diberi tag sumber. Dokumen ini tidak menambahkan wawancara baru dan tidak mengubah pertanyaan terbuka menjadi keputusan.

| Tag | Arti |
|---|---|
| `[WD-S]` | Wawancara Sales (SRC-01), dirangkum di Business Discovery bagian 5-6 |
| `[WD-A]` | Wawancara Admin/Purchasing/Finance (SRC-02), bagian 7 |
| `[WD-M]` | Wawancara Management (SRC-03), bagian 8 |
| `[BR-xxx]` | Business Rules Register di Business Discovery bagian 9 |
| `[BDA-xxx]` | Keputusan bisnis di `business-decision-alignment.md`; status implementasi di `phase-2.1-business-alignment-matrix.md` |
| `[BWF]` | `business-workflow-map.md` |
| `[BWF-WF-xx]` | Temuan workflow spesifik di `business-workflow-map.md` |
| `[P21]` | `phase-2.1-business-alignment-matrix.md` |
| `[P22]` | `phase-2.2-implementation-roadmap.md` |
| `[RSK-xxx]` | `phase-2.2-risk-register.md` |
| `[CODE]` | Verifikasi baca kode/schema pada 2026-11-26 |
| `[W1]` | Hasil Wave 1 yang sudah masuk production: arsip customer, proteksi delete, Work Type aktif, dan audit Customer/Work Type |

**Aturan konflik:** bila sumber wawancara dan implementasi berbeda, dokumen ini menampilkan keduanya. Perbedaan tidak diselesaikan dengan asumsi. Statusnya ditulis sebagai "perlu keputusan" atau "konflik".

**Batasan:** dokumen ini tidak menilai kualitas kode secara umum dan tidak menetapkan desain teknis final. Fokusnya hanya urutan proses, peran, data, gate, dukungan sistem, dependensi, dan risiko.

---

## 1. Ringkasan Eksekutif

- Alur bisnis yang diminta adalah **Marketing -> Sales Leader -> Sales -> Estimator -> Inside Sales -> Quotation -> PO Customer -> Admin/Purchasing -> Teknisi -> BAST -> Invoice/Payment -> Closing -> Management** `[WD-S]` `[WD-A]` `[WD-M]`.
- Sistem saat ini sudah memiliki modul di hampir semua tahap, tetapi belum menjadi satu state machine yang utuh. Gate tersebar di controller, model, policy, dan service `[BWF]`.
- Tiga masalah paling berdampak pada Closing:
  1. Progress project masih bisa diubah manual dan workflow memakai syarat survey/sizing yang tidak selalu berlaku `[BDA-004]` `[BWF-WF-03]` `[BWF-WF-05]`.
  2. BAST disimpan tanpa sinkronisasi workflow, sehingga progress dan Closing bisa tertinggal `[BWF-WF-04]` `[BDA-026]`.
  3. Definisi Won/PO, omzet, dan Closing belum konsisten antara wawancara, status lead, dan KPI `[WD-S]` `[BDA-020]` `[P21]`.
- Rekomendasi modul pertama: **Project Workflow, Status, dan BAST (WS2)**. Modul ini menjadi tulang punggung yang menentukan apakah quotation, PO, procurement, delivery, invoice, payment, dan laporan Management berada pada data yang sama `[P22]`.

---

## 2. Peta Alur End-to-End

```mermaid
flowchart TD
    A["Marketing: lead / opt-in"] --> B["Sales Leader: assign lead"]
    B --> C["Sales: customer, DAR, follow-up"]
    C --> D["Estimator: price request dan harga modal"]
    D --> E["Inside Sales: draft quotation"]
    E --> F["Sales: cross-check dan kirim quotation"]
    F --> G["Customer: negosiasi / revisi"]
    G -->|Accepted| H["Sales: upload PO customer"]
    G -->|Rejected| X["Lead Loss"]
    H --> I["Admin/CEO: verifikasi PO"]
    I -->|Returned| H
    I -->|Verified| J["Sales/Admin: convert to project"]
    J --> K["Purchasing: PO supplier"]
    K --> L["Purchasing: goods receipt"]
    L --> M["Purchasing: delivery"]
    M --> N["Teknisi: survey / sizing / instalasi"]
    N --> O["BAST"]
    O --> P["Admin Invoice: PI / invoice"]
    P --> Q["Finance: payment / pelunasan"]
    Q --> R["Closing"]
    R --> S["Management: dashboard, target, KPI"]

    E -.->|butuh review teknis| T["Technical review"]
    T -.->|return| E
    T -.->|complete| F

    K -.->|bisa lebih awal| J
    P -.->|DP boleh sebelum BAST| O
```

**Catatan peta:**
- Panah procurement ke project adalah kemungkinan paralel, bukan urutan wajib. Supplier PO dapat dibuat sebelum project conversion dan `project_id` diisi saat konversi `[BWF-WF-06]`.
- Invoice DP boleh terbit sebelum BAST, tetapi Closing tetap membutuhkan BAST dan pelunasan `[BDA-001]` `[BDA-026]`.
- Technical review hanya dipakai bila quotation membutuhkan review teknis `[BWF]`.

### Ringkasan tahap

| No | Tahap | Aktor utama | Output utama | Sumber |
|---:|---|---|---|---|
| 1 | Lead / opt-in | Marketing | Lead, customer prospect | `[WD-S]` `[WD-M]` |
| 2 | Assignment | Sales Leader | Assignment owner dan status acknowledgement | `[WD-S]` `[BR-001]` |
| 3 | Customer, DAR, follow-up | Sales/AM | Customer, DAR, follow-up, pipeline status | `[WD-S]` `[BR-003]` |
| 4 | Price request dan harga modal | Sales/AM, Estimator | Price request, harga modal, histori harga | `[WD-S]` `[BR-010]` |
| 5 | Quotation draft | Inside Sales | Draft quotation dan nomor quotation | `[WD-S]` `[BR-007]` |
| 6 | Cross-check, kirim, revisi | Sales, customer | Quotation terkirim, revisi, accepted/rejected | `[WD-S]` `[BR-008]` `[BR-009]` |
| 7 | PO customer dan verifikasi | Sales, Admin/CEO | PO terverifikasi atau dikembalikan | `[BWF]` |
| 8 | Convert to project | Sales/Admin/Management/CEO | Project dan workflow awal | `[BWF]` |
| 9 | Purchasing dan delivery | Purchasing/Admin | PO supplier, goods receipt, delivery | `[WD-A]` |
| 10 | Survey, sizing, instalasi, BAST | Teknisi, Admin | Laporan teknis dan BAST | `[WD-A]` `[WD-S]` |
| 11 | Invoice dan payment | Admin Invoice, Finance | PI, invoice, pembayaran | `[WD-A]` |
| 12 | Closing dan reporting | Sistem, Management | Closing, target, KPI | `[WD-A]` `[WD-M]` |

---

## 3. Peran dan Tanggung Jawab

| Peran operasional | Tanggung jawab menurut sumber | Output | Role sistem saat ini | Sumber | Catatan |
|---|---|---|---|---|---|
| Marketing | Menghasilkan dan memasukkan prospek opt-in | Lead | `marketing`, `lead-marketing` | `[WD-S]` `[CODE]` | Wawancara Marketing belum mendalam; alur hanya dari Sales/Management |
| Sales Leader | Membagikan lead, memonitor performa tim, melihat detail pekerjaan Sales | Assignment, monitoring | Tidak ada role `sales-leader` khusus; `management` memegang `manage-sales-leads` | `[WD-M]` `[CODE]` `[BDA-019]` | Wawancara Management menyebut Sales Leader mengatur target, tetapi BDA-019 menyebut Management yang menentukan KPI/target. Perlu penyelarasan |
| Sales / AM | Mengelola customer, DAR, follow-up, komunikasi, negosiasi, upload PO, mengawal DP/pengiriman/pelunasan | Customer, DAR, follow-up, PO customer | `sales`, `sales-<pt>` | `[WD-S]` `[CODE]` | Sales tidak boleh melihat data Sales lain `[BR-021]` |
| Estimator | Mencari harga beli supplier dan memasukkan harga modal | Price request, harga modal, histori harga | `estimator` dengan `manage-price-requests`, `manage-products` | `[WD-S]` `[CODE]` | Admin/Purchasing juga dapat mengubah cost saat ini; ini konflik dengan BDA-003 `[P21]` |
| Inside Sales | Membantu Sales menyusun quotation, mengelola nomor, stok, garansi, margin sesuai akses | Draft quotation | `inside-sales` | `[WD-S]` `[CODE]` | Pembuatan draft dibatasi Inside Sales/Management `[BWF]` |
| Teknisi | Estimasi pekerjaan, survey, sizing, instalasi, BAST | Laporan survey/sizing/instalasi, BAST | `technician`, `lead-technician` | `[WD-S]` `[WD-A]` `[CODE]` | BAST juga dapat diinput Admin `[WD-A]` |
| Admin Purchasing | PO supplier, penerimaan barang, pengiriman, invoice supplier | PO supplier, goods receipt, delivery | `purchasing` dan `admin` dengan `manage-admin` | `[WD-A]` `[CODE]` | Ini fungsi operasional; pemisahan role belum final |
| Admin Invoice | PI, invoice customer, penagihan | PI, invoice | `admin` dengan `manage-admin` | `[WD-A]` `[CODE]` | Finance dan Admin Invoice adalah fungsi, bukan selalu role terpisah |
| Finance | Memantau pembayaran, pelunasan, piutang | Payment, status lunas | `finance` | `[WD-A]` `[CODE]` | Finance memperbarui status invoice; dashboard Sales ikut berubah `[WD-M]` |
| Management | Monitoring performa, target, KPI, perkembangan bisnis | Dashboard, target, laporan | `management`, `ceo` | `[WD-M]` `[CODE]` | Management menentukan KPI/target `[BDA-019]` |

**Catatan role:** pembagian di atas adalah pembagian tanggung jawab dari wawancara, bukan struktur organisasi final `[WD-S]`. Jangan membuat role baru hanya karena nama peran muncul di wawancara. Petakan dulu ke role/permission yang ada `[BDA-019]` `[CODE]`.

---

## 4. Tahap Proses, Data, Status, dan Gate

### 4.1 Marketing: Lead / Opt-in

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Marketing | `[WD-S]` |
| Input | Prospek opt-in dan data lead | `[WD-S]` |
| Output | Lead baru; customer dengan status `lead` bila customer baru | `[WD-S]` `[BWF]` |
| Aturan | Lead masuk grup Sales berdasarkan kode PT; lead terkunci sebelum di-assign | `[WD-S]` `[BR-001]` |
| Dukungan sistem | Lead intake melalui form dan konversi WhatsApp; customer baru berstatus `lead`; akses PT diperiksa | `[BWF]` |
| Gap | Intake belum transaksional; jalur WhatsApp memakai validasi dan urutan tulis yang berbeda | `[BWF-WF-07]` |
| Batas sumber | Wawancara Marketing belum dilakukan mendalam; kriteria lead valid dan opt-in belum final | `[WD-S]` |

### 4.2 Sales Leader: Assignment

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Sales Leader | `[WD-S]` `[WD-M]` |
| Input | Lead baru per PT | `[WD-S]` |
| Output | Assignment owner, timestamp, status acknowledgement, notifikasi, riwayat assignment | `[WD-S]` |
| Gate | Lead tidak dapat diproses sebelum di-assign; setelah assignment hanya Sales terkait yang boleh memproses | `[BR-001]` `[BR-002]` |
| Dukungan sistem | Assignment target harus role Sales/Marketing; owner/creator restrictions; lead policy | `[BWF]` `[P21]` |
| Gap | Tidak ada role `sales-leader` khusus di seeder; team view memakai permission Management | `[CODE]` `[BDA-019]` |
| Konflik | Wawancara Management menyebut Sales Leader mengatur target; BDA-019 menyebut Management yang menentukan KPI/target | `[WD-M]` `[BDA-019]` |

### 4.3 Sales: Customer, DAR, Follow-up, Pipeline

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Sales/AM | `[WD-S]` |
| Input | Lead assigned, data customer, kebutuhan proyek | `[WD-S]` |
| Output | Customer, DAR, follow-up, meeting, status pipeline | `[WD-S]` `[BWF]` |
| Status pipeline | Cool, Warm, Hot, Won/PO, Loss | `[WD-S]` |
| Aturan status | Warm/Hot/Won membutuhkan follow-up; Won membutuhkan quotation accepted; Loss membutuhkan alasan dan catatan | `[BWF]` |
| Aturan DAR | Follow-up pada tanggal berbeda dicatat sebagai baris baru; DAR diperbarui sebelum tahap berikutnya | `[BR-003]` `[BR-004]` `[BR-005]` |
| Dukungan sistem | Follow-up/meeting, DAR, transisi status lead, activity log | `[BWF]` |
| Konflik utama | Sistem menandai lead `won` saat quotation accepted; wawancara mendefinisikan Won/PO saat PO resmi diterima | `[BWF]` `[WD-S]` `[CODE]` |
| Gap | DAR belum menjadi gate wajib yang benar-benar diperiksa sistem | `[BR-005]` `[BWF]` |
| Gap | Customer otomatis menjadi `deal` pada Warm/Hot/Won; kapan customer resmi aktif masih terbuka | `[BWF-WF-01]` `[P21]` |

**Dampak konflik Won/PO:** pipeline dapat menunjukkan "Won" sebelum PO diterima, sedangkan omzet baru dihitung saat PO `[BDA-020]`. Laporan pipeline, pencapaian Sales, dan Closing bisa memakai titik waktu yang berbeda.

### 4.4 Estimator: Price Request dan Harga Modal

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Sales/AM meminta; Estimator menginput | `[WD-S]` |
| Input | Item, supplier, customer/proyek, PT | `[WD-S]` |
| Output | Price request, harga modal, histori harga | `[WD-S]` `[BR-010]` |
| Aturan | Supplier wajib pada input harga modal baru; lampiran permintaan harga opsional | `[BR-011]` `[WD-S]` |
| Dukungan sistem | Price request, product price log, akses cost | `[BWF]` `[P21]` |
| Konflik akses | Keputusan: Estimator yang mengubah harga modal. Implementasi: Admin/Purchasing juga dapat mengubah cost | `[BDA-003]` `[P21]` |
| Gap data | `supplier_id` pada log cost masih nullable; harga sebelumnya tidak eksplisit | `[P21]` `[BDA-010]` |
| Gap master | Master supplier dan produk belum satu sumber | `[BDA-008]` `[BDA-009]` |

### 4.5 Inside Sales: Quotation Draft

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Inside Sales, bersama Sales | `[WD-S]` |
| Input | Customer, PT, item, harga beli, stok, garansi, margin | `[WD-S]` |
| Output | Draft quotation dengan nomor `[Kode PT] / [Kode-Nomor] / [Inisial Sales] / [Tahun]` | `[WD-S]` `[BR-007]` |
| Gate | Satu lead hanya boleh punya satu quotation aktif; pembuatan membutuhkan follow-up; konten billable wajib | `[BWF]` |
| Dukungan sistem | Draft, item, nomor quotation, technical review, PDF | `[BWF]` |
| Gap | Format nomor final dan validasi unik belum seragam | `[BR-007]` `[BDA-011]` |
| Gap | Persetujuan revisi quotation belum diputuskan | `[P21]` |

### 4.6 Sales: Cross-check, Kirim, Negosiasi, Revisi

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Sales mengirim; customer merespons | `[WD-S]` |
| Output | Quotation terkirim, revisi, accepted/rejected | `[WD-S]` `[BWF]` |
| Aturan revisi | Sebelum dikirim: tambahan item digabung tanpa revisi. Setelah dikirim: revisi dengan nomor induk tetap | `[BR-008]` `[BR-009]` |
| Dukungan sistem | Status draft, pending technical, ready, sent, viewed, revision, accepted, rejected, cancelled; owner-only untuk kirim/respond | `[BWF]` |
| Gap | Siapa yang menyetujui revisi belum diputuskan | `[P21]` |
| Catatan | Daftar status di wawancara adalah usulan kebutuhan, bukan status final | `[WD-S]` |

### 4.7 PO Customer dan Verifikasi Admin

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Sales upload; Admin/CEO verifikasi | `[BWF]` |
| Input | PO file, nomor PO, tanggal PO, deadline pengiriman, alamat pengiriman, skema pembayaran | `[BWF]` |
| Output | PO terverifikasi atau dikembalikan dengan alasan | `[BWF]` |
| Gate | Quotation accepted; ada follow-up note; alamat pengiriman; PO file; enam field lengkap; tidak dalam status returned | `[BWF]` |
| Dukungan sistem | Upload, verifikasi, return, notifikasi Sales, activity log | `[BWF]` |
| Gap | Kapan Admin boleh menarik data quotation belum diputuskan | `[P21]` `[WD-A]` |
| Catatan | Omzet Sales dihitung saat PO resmi diterima, bukan saat quotation accepted | `[BDA-020]` |

### 4.8 Convert to Project

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Sales owner, Admin, Management, CEO | `[BWF]` |
| Input | Quotation accepted, PO verified, skema pembayaran, Work Type, engineer/support | `[BWF]` |
| Output | Project, workflow awal, backfill procurement, notifikasi | `[BWF]` |
| Gate | Quotation accepted; PO file/nomor/skema pembayaran; PO tidak returned; PO verified; konten billable; Work Type valid; belum ada project untuk quotation yang sama | `[BWF]` |
| Dukungan sistem | Konversi dalam transaksi; workflow sync sekali setelah pembuatan | `[BWF]` |
| Pengecualian | Admin/Teknisi dapat membuat project langsung dari lead tanpa quotation | `[BWF-WF-02]` |
| Keputusan terbuka | Apakah Admin/Teknisi boleh membuat project langsung tanpa lead Sales belum diputuskan | `[P21]` |
| Risiko | Project tanpa quotation/PO memutus jejak komersial dan membuat laporan Closing sulit dipercaya | `[BWF-WF-02]` |

### 4.9 Purchasing: Supplier PO, Goods Receipt, Delivery

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Purchasing/Admin | `[WD-A]` |
| Input | Quotation yang siap untuk supplier PO, supplier, item, kuantitas | `[BWF]` `[WD-A]` |
| Output | PO supplier, goods receipt, delivery, invoice supplier | `[WD-A]` |
| Status | Supplier PO: draft, ordered, partially received, received, cancelled. Goods receipt: draft, verified. Delivery: prepared, shipped, delivered | `[BWF]` |
| Gate | Supplier PO hanya dari draft; receipt tidak boleh melebihi sisa; serial wajib bila berlaku; delivery tidak boleh kembali dari delivered | `[BWF]` |
| Dukungan sistem | PO supplier, partial goods receipt, delivery, supplier invoice/payment | `[BWF]` `[BDA-022]` `[BDA-023]` |
| Gap master | Supplier dan produk belum satu sumber; SKU belum unik | `[BDA-008]` `[BDA-009]` |
| Gap delivery | Status kirim dan terima customer belum terpisah; bukti terima belum terstruktur | `[BDA-025]` `[RSK-008]` |
| Gap deadline | Peringatan deadline ada, tetapi eskalasi/denda belum diputuskan | `[BDA-024]` `[RSK-010]` |
| Risiko urutan | Procurement dapat dimulai sebelum project conversion; `project_id` nullable | `[BWF-WF-06]` |

### 4.10 Teknisi: Survey, Sizing, Instalasi, BAST

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Teknisi; Admin untuk BAST | `[WD-A]` `[WD-S]` |
| Input | Project, Work Type, layout, kebutuhan instalasi | `[WD-S]` |
| Output | Laporan survey, attachment sizing, laporan instalasi, BAST | `[BWF]` |
| Status | Survey: draft, scheduled, on_survey, completed. Sizing: draft, in_progress, waiting_approval, completed. Instalasi: scheduled, on_progress, waiting, completed, cancelled | `[BWF]` |
| Gate | Survey completed + report; sizing completed + attachment; instalasi completed + report; BAST punya dokumen dan tanda tangan kedua pihak | `[BWF]` |
| Dukungan sistem | Modul survey, sizing, instalasi; workflow steps; BAST ready | `[BWF]` |
| Gap workflow | Workflow mewajibkan survey dan sizing meski project tidak membutuhkannya; progress bisa tidak mencapai 100% | `[BWF-WF-03]` `[CODE]` |
| Gap BAST | Simpan BAST tidak memanggil sinkronisasi workflow; progress/closing bisa tertinggal | `[BWF-WF-04]` `[CODE]` |
| Gap histori | Riwayat BAST dan audit perubahan masih lemah | `[BDA-026]` `[RSK-007]` |
| Gap status | Status sizing/instalasi masih string dengan validasi lokal | `[BWF-WF-08]` |

### 4.11 Admin Invoice dan Finance: PI, Invoice, Payment

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Admin Invoice, Finance | `[WD-A]` |
| Input | Quotation/PO, BAST, skema pembayaran, DP/termin | `[WD-A]` `[BDA-001]` `[BDA-027]` |
| Output | PI, invoice customer, payment, status lunas | `[WD-A]` |
| Gate | Status invoice diturunkan dari payment; overpayment ditolak; invoice dengan payment tidak bisa dihapus | `[BWF]` |
| Aturan BAST | Wawancara: BAST prasyarat invoicing. Keputusan: invoice DP boleh sebelum BAST; status invoice dan project dipisah | `[WD-A]` `[BR-019]` `[BDA-001]` |
| Dukungan sistem | Invoice, payment, DP, skema full/dp/tempo | `[BWF]` `[P21]` |
| Gap | Belum ada aturan eksplisit DP vs invoice penuh sebelum BAST | `[P21]` |
| Gap | Belum ada jadwal termin bertingkat | `[BDA-027]` |
| Risiko | Invoice sebelum BAST dapat disalahartikan sebagai Closing | `[RSK-017]` |
| Konflik KPI | Pencapaian omzet memakai closed paid deal, bukan nilai PO | `[P21]` `[BDA-020]` `[CODE]` |

### 4.12 Closing dan Management Reporting

| Aspek | Isi | Sumber |
|---|---|---|
| Aktor | Sistem mengevaluasi; Management memonitor | `[BWF]` `[WD-M]` |
| Input | Delivery, kewajiban procurement, instalasi/BAST, invoice/payment | `[BWF]` |
| Output | `commercial_closed_at`, closing performance, target, KPI | `[BWF]` `[BDA-020]` |
| Gate | Delivery delivered atau tidak diperlukan; kewajiban procurement terpenuhi; instalasi/BAST + progress 100%/Done; semua invoice non-cancelled lunas | `[BWF]` `[CODE]` |
| Dukungan sistem | Evaluasi closing otomatis; dashboard/target/KPI | `[BWF]` `[CODE]` |
| Gap | Progress manual dapat menimpa workflow | `[BWF-WF-05]` `[BDA-004]` |
| Gap | BAST tidak memicu sync workflow | `[BWF-WF-04]` |
| Gap | Survey/sizing wajib meski tidak relevan | `[BWF-WF-03]` |
| Konflik definisi | Won/PO, omzet PO, dan Closing belum satu definisi | `[WD-S]` `[BDA-020]` `[P21]` |
| Gap reporting | Isolasi data Sales, kalender, dan target masih sebagian | `[BDA-013]` `[BDA-018]` `[BDA-019]` |

---

## 5. Matriks Gate Antar-Tahap

| Transisi | Syarat pindah | Aktor/approver | Status sistem | Sumber |
|---|---|---|---|---|
| Lead -> assigned | Lead terkunci sampai Sales Leader memberi assignment | Sales Leader | Didukung sebagian | `[BR-001]` `[BWF]` |
| Assigned -> follow-up | Hanya Sales assigned yang boleh memproses | Sales | Didukung | `[BR-002]` `[BWF]` |
| Follow-up -> Warm/Hot | Ada follow-up; DAR diperbarui sebelum tahap berikutnya | Sales | Sebagian; gate DAR belum penuh | `[BR-005]` `[BWF]` |
| Warm/Hot -> Won/PO | Wawancara: PO resmi diterima. Sistem: quotation accepted | Sales | Konflik definisi | `[WD-S]` `[BWF]` `[CODE]` |
| Quotation draft -> ready | Konten billable; review teknis bila perlu | Inside Sales/Technical | Didukung | `[BWF]` |
| Ready -> sent | Owner; konten billable | Sales/Inside Sales | Didukung | `[BWF]` |
| Sent/Viewed -> revision | Negosiasi setelah quotation dikirim; nomor induk tetap | Sales/Inside Sales | Sebagian; approval revisi belum diputuskan | `[BR-009]` `[P21]` |
| Sent/Viewed/Revision/Ready -> accepted/rejected | Owner; accepted butuh konten billable | Sales/customer | Didukung | `[BWF]` |
| Accepted -> PO uploaded | PO file, alamat pengiriman, follow-up note | Sales | Didukung | `[BWF]` |
| PO uploaded -> verified | Enam field PO lengkap; Admin/CEO | Admin/CEO | Didukung | `[BWF]` |
| Verified -> project | Accepted + verified + tidak returned + skema pembayaran + Work Type | Sales/Admin/Management/CEO | Didukung | `[BWF]` |
| Quotation ready -> supplier PO | Siap untuk supplier PO; project belum harus ada | Purchasing | Didukung, tetapi bisa mendahului project | `[BWF-WF-06]` |
| Supplier PO -> goods receipt | Receipt dari draft; kuantitas tidak melebihi sisa; serial bila berlaku | Purchasing | Didukung | `[BWF]` |
| Goods receipt -> delivery | Delivery prepared/shipped/delivered; tidak boleh kembali dari delivered | Purchasing | Didukung | `[BWF]` |
| Delivery -> BAST | Instalasi selesai; BAST punya dokumen dan tanda tangan | Teknisi/Admin | Sebagian; sync workflow belum ada | `[BWF-WF-04]` |
| BAST -> invoice | Wawancara: BAST prasyarat. Keputusan: DP boleh sebelum BAST | Admin Invoice/Finance | Sebagian; aturan DP vs invoice penuh belum eksplisit | `[BR-019]` `[BDA-001]` `[P21]` |
| Invoice -> payment | Payment tidak melebihi sisa; status invoice dari payment | Finance | Didukung | `[BWF]` |
| Payment -> Closing | Delivery, procurement, instalasi/BAST, semua invoice lunas | Sistem | Sebagian; progress/BAST/KPI masih bermasalah | `[BWF]` `[BDA-026]` |
| Closing -> Management | Closing performance dan target | Management | Sebagian; definisi omzet belum selaras | `[BDA-020]` `[WD-M]` |

---

## 6. Dukungan Sistem Saat Ini vs Gap

Status di bawah adalah status setelah Wave 1. Phase 2.1 matrix dibuat sebelum Wave 1, jadi BDA-005 dan BDA-006 sudah berubah status.

| Area | Status | Bukti/isi | Gap utama | Sumber |
|---|---|---|---|---|
| Lead intake dan assignment | Sebagian | Lead intake, assignment, akses PT, ownership | Intake belum transaksional; WhatsApp ownership; DAR gate | `[BWF-WF-07]` `[P21]` |
| Customer dan pipeline | Sebagian | Customer, follow-up, status pipeline | Customer promotion Warm/Hot; Won/PO vs accepted | `[BWF-WF-01]` `[WD-S]` |
| DAR | Sebagian | DAR dan follow-up tersedia | DAR belum menjadi gate wajib | `[BR-005]` `[BWF]` |
| Price request dan cost | Sebagian | Price request, price log | Admin/Purchasing bisa ubah cost; supplier nullable; histori belum lengkap | `[BDA-003]` `[BDA-010]` |
| Quotation dan revisi | Sebagian | Draft, send, revision, accepted/rejected | Approval revisi; format nomor; PDF non-fatal | `[BWF]` `[P21]` |
| PO customer dan verifikasi | Didukung | Upload, verify, return, six-field gate | Tidak ada gap besar yang tercatat | `[BWF]` |
| Convert to project | Didukung dengan pengecualian | Gate quotation + PO verified | Admin/Teknisi bisa buat project tanpa quotation | `[BWF-WF-02]` |
| Purchasing dan receipt | Sebagian | Supplier PO, partial receipt, delivery | Master supplier/product; deadline; customer receipt | `[BDA-008]` `[BDA-009]` `[BDA-024]` `[BDA-025]` |
| Survey/sizing/instalasi | Sebagian | Modul dan workflow steps | Step wajib meski tidak relevan; status string | `[BWF-WF-03]` `[BWF-WF-08]` |
| BAST | Sebagian | BAST ready dan closing | Sync workflow; history/audit | `[BWF-WF-04]` `[BDA-026]` |
| Invoice/payment | Sebagian | Invoice, payment, DP, tempo | DP vs invoice penuh; multi-termin; KPI | `[BDA-001]` `[BDA-027]` `[BDA-020]` |
| Closing | Sebagian | Closing otomatis | Progress manual; BAST sync; definisi Won/Closing | `[BWF-WF-05]` `[BDA-020]` |
| Audit log | Sebagian (Wave 1) | Audit Customer, Work Type, Trash | Finance, PO, role/permission, numbering belum | `[W1]` `[BDA-012]` |
| Archive Customer | Selesai (Wave 1) | Arsip customer dan proteksi delete | Bukan prioritas berikutnya | `[W1]` `[BDA-005]` |
| Work Type protection | Selesai (Wave 1) | Status aktif dan proteksi delete | Bukan prioritas berikutnya | `[W1]` `[BDA-006]` |

**Status BDA setelah Wave 1:**

| BDA | Status sebelum Wave 1 | Status setelah Wave 1 | Catatan |
|---|---|---|---|
| BDA-005 | Konflik | Selesai | Arsip customer dan proteksi delete `[W1]` |
| BDA-006 | Konflik | Selesai | Work Type aktif dan proteksi delete `[W1]` |
| BDA-012 | Belum | Sebagian | Audit baru Customer/Work Type/Trash `[W1]` `[CODE]` |
| BDA-004 | Konflik | Konflik | Progress manual masih ada `[BWF-WF-05]` |
| BDA-007 | Sebagian | Sebagian | Status inti belum dipisah `[P21]` |
| BDA-026 | Sebagian | Sebagian | BAST sync/history belum `[BWF-WF-04]` |
| BDA-003 | Konflik | Konflik | Cost edit masih terlalu luas `[P21]` |
| BDA-020 | Konflik | Konflik | KPI masih closed paid deal `[P21]` `[CODE]` |

---

## 7. Ketergantungan Antar-Modul dan Risiko Urutan

### 7.1 Dependensi utama

| Modul/stage | Bergantung pada | Alasan | Sumber |
|---|---|---|---|
| Quotation | Lead assigned, DAR/follow-up, price request | Quotation butuh customer, follow-up, dan harga | `[BWF]` `[WD-S]` |
| PO verification | Quotation accepted | Admin memverifikasi PO dari quotation accepted | `[BWF]` |
| Convert to project | PO verified, Work Type | Project hanya boleh dari transaksi yang sudah terverifikasi | `[BWF]` |
| Procurement | Quotation ready for supplier PO | Supplier PO bisa dibuat sebelum project | `[BWF-WF-06]` |
| Delivery | Supplier PO dan goods receipt | Delivery memakai item yang sudah diterima | `[BWF]` |
| Instalasi | Delivery/barang tersedia | Teknisi butuh barang untuk instalasi | `[WD-A]` |
| BAST | Instalasi selesai | BAST menandai pekerjaan selesai | `[WD-A]` |
| Invoice/payment | Quotation/PO, BAST/DP rule | Invoice butuh dasar komersial dan status BAST | `[BDA-001]` `[BR-019]` |
| Closing | Delivery, procurement, BAST, payment | Empat syarat Closing | `[WD-A]` `[BDA-026]` |
| Management KPI | Closing/PO, target | Target dan omzet bergantung definisi PO/Closing | `[BDA-020]` `[WD-M]` |

### 7.2 Risiko jika urutan dilanggar

| Risiko | Pemicu | Dampak | Sumber |
|---|---|---|---|
| Project tanpa quotation/PO | Admin/Teknisi membuat project langsung dari lead | Jejak komersial hilang; Closing/KPI tidak akurat | `[BWF-WF-02]` |
| Procurement mendahului project | Supplier PO dibuat sebelum conversion | PO supplier tanpa project; laporan harus menangani `project_id` null | `[BWF-WF-06]` |
| Progress manual mendahului BAST/payment | User mengisi progress/status Done | Project tampak selesai padahal BAST/payment belum | `[BWF-WF-05]` `[BDA-004]` |
| BAST tanpa sync workflow | BAST disimpan tanpa memanggil workflow sync | Progress/closing tertinggal; status tidak konsisten | `[BWF-WF-04]` |
| Survey/sizing tidak relevan | Project delivery-only atau installation-only | Progress tidak mencapai 100%; closing terhambat | `[BWF-WF-03]` |
| Invoice sebelum BAST tanpa aturan DP | Invoice dibuat sebelum BAST | Closing disalahartikan; aturan BAST kabur | `[BDA-001]` `[RSK-017]` |
| Won sebelum PO | Lead ditandai won saat quotation accepted | Pipeline dan omzet berbeda titik waktu | `[WD-S]` `[BWF]` `[BDA-020]` |
| Customer promotion terlalu dini | Customer menjadi deal saat Warm/Hot | Customer menu berisi prospek belum komit | `[BWF-WF-01]` |
| Master supplier/produk ganda | Data partner/supplier/produk tidak dipetakan | Harga modal dan PO salah sumber | `[BDA-008]` `[BDA-009]` |
| Cost diubah pihak yang salah | Admin/Purchasing mengubah cost | Margin dan keputusan harga tidak sesuai peran | `[BDA-003]` `[RSK-010]` |
| Nomor dokumen duplikat | Generator tidak retry/unique | Quotation/PO/invoice ganda | `[BDA-011]` |
| Audit tidak lengkap | Finance/PO/role/numbering tidak dicatat | Sulit menelusuri perubahan penting | `[BDA-012]` `[W1]` |
| Sales melihat data Sales lain | Ownership/PT tidak konsisten | Kebocoran data dan performa | `[BDA-013]` |
| Kalender memuat non-meeting | SalesSchedule tipe call/visit dll | Agenda meeting tidak fokus | `[BDA-018]` |
| KPI historis berubah | Omzet berpindah dari closed paid ke PO | Angka bulan lalu berbeda | `[RSK-009]` `[BDA-020]` |

---

## 8. Keputusan yang Masih Terbuka

Ini bukan wawancara baru. Ini daftar pertanyaan yang sudah tercatat di sumber dan belum final.

| Topik | Status | Dampak ke workflow | Sumber |
|---|---|---|---|
| Kapan customer resmi aktif pada Warm/Hot | Belum dijawab eksplisit | Customer promotion dan laporan customer | `[P21]` mapping DEC-001 |
| Apakah Hot hanya peluang >50% | Belum diputuskan | Definisi pipeline dan prioritas follow-up | `[WD-S]` `[P21]` |
| Siapa yang boleh mengubah cost | BDA-003: Estimator; implementasi masih lebih luas | Margin dan kontrol harga | `[BDA-003]` `[P21]` |
| Manual progress boleh override workflow | BDA-004: tidak boleh; implementasi masih bisa | Closing dan KPI | `[BDA-004]` `[BWF-WF-05]` |
| Admin/Teknisi boleh buat project tanpa lead | Belum ada keputusan baru | Jejak komersial project | `[P21]` mapping DEC-006 |
| Won/PO dan Closing | BDA-020/BDA-026 memperjelas omzet PO dan BAST; status lead belum selaras | Pipeline, KPI, Closing | `[BDA-020]` `[BDA-026]` `[P21]` |
| Kapan Admin menarik data quotation | Belum ada keputusan baru | Handoff Sales ke Admin | `[P21]` mapping DEC-008 |
| Siapa menyetujui revisi quotation | Belum ada keputusan baru | Revisi dan audit quotation | `[P21]` mapping DEC-015 |
| Closing wajib semua invoice lunas | BDA-001/BDA-026: Closing tetap butuh lunas; DP sebelum BAST | Invoice dan Closing | `[BDA-001]` `[BDA-026]` |
| Siapa bertanggung jawab jika BAST belum ada | BDA-026: BAST wajib; owner operasional belum eksplisit | BAST dan invoice | `[P21]` mapping DEC-019 |
| Denda keterlambatan SPK | BDA-024: deadline/peringatan; denda belum | Delivery dan risiko komersial | `[BDA-024]` `[P21]` |
| Target margin minimum | BDA-021 pending | Target dan margin | `[BDA-021]` |
| Pengingat follow-up otomatis | BDA-015 ditunda | SLA lead | `[BDA-015]` |

---

## 9. Rekomendasi Modul CRM Pertama

### 9.1 Rekomendasi

**Modul pertama: Project Workflow, Status, dan BAST (WS2).**

Ini adalah modul yang paling tepat dikerjakan setelah Wave 1, bukan modul quotation, purchasing, atau invoice baru. Archive Customer tidak termasuk dalam rekomendasi ini karena sudah selesai di Wave 1 `[W1]`.

### 9.2 Alasan

1. **Menjadi tulang punggung Closing.** Closing saat ini bergantung pada progress, BAST, delivery, procurement, dan payment `[BWF]` `[BDA-026]`. Selama progress dan BAST belum satu sumber, modul invoice/payment/KPI akan membangun di atas data yang tidak stabil.
2. **Menyelesaikan gap dengan severity tertinggi.** WF-03, WF-04, dan WF-05 adalah temuan High/Medium yang langsung memengaruhi Closing `[BWF-WF-03]` `[BWF-WF-04]` `[BWF-WF-05]`. BDA-004 juga masih konflik `[P21]`.
3. **Merupakan urutan roadmap yang sudah ditetapkan.** Setelah WS1 dan audit, roadmap menempatkan WS2 sebelum WS3, WS5, dan WS6 `[P22]`. Wave 1 sudah menutup WS1 dan sebagian audit `[W1]`.
4. **Membuka modul berikutnya.** WS5 Commercial dan WS6 Delivery bergantung pada progress/BAST yang benar `[P22]`. Tanpa WS2, invoice/payment dan delivery receipt akan menambah data baru di atas status project yang bisa salah.
5. **Cakupannya bisa kecil dan terukur.** Perbaikannya terbatas pada workflow, status inti, BAST, dan test. Tidak perlu membuka master supplier/produk atau mengubah invoice/payment sekaligus `[P22]`.

### 9.3 Scope slice pertama yang disarankan

1. **Satu sumber progress project.**
   - Progress hanya dari workflow; input manual `progress` dan `project_status_id` dihapus atau dijaga `[BDA-004]` `[BWF-WF-05]`.
   - Bila override tetap dibutuhkan, wajib alasan dan audit. Keputusan ini harus eksplisit.
2. **Step workflow kondisional.**
   - Survey, sizing, dan instalasi hanya dihitung bila relevan untuk Work Type/project `[BWF-WF-03]`.
   - Perlu pemetaan Work Type ke kebutuhan survey/sizing/installation. Sumber menyebut ada pekerjaan software/network dan pekerjaan fisik/kabel `[WD-S]`, tetapi daftar final Work Type belum ada.
3. **BAST sebagai pemicu workflow.**
   - Simpan BAST harus memanggil sinkronisasi workflow dan evaluasi Closing `[BWF-WF-04]` `[BDA-026]`.
   - Tambah riwayat/audit BAST `[RSK-007]`.
4. **Status inti project.**
   - Pisahkan status inti dari status custom; status inti tidak boleh diubah/dihapus Admin biasa `[BDA-007]`.
5. **Test dan audit.**
   - Test progress manual ditolak, BAST memicu sync, project delivery-only/installation-only mencapai 100%, Closing tidak terjadi tanpa BAST/payment `[P22]`.
   - Audit perubahan status/progress/BAST masuk audit log `[BDA-012]` `[W1]`.

### 9.4 Yang tidak termasuk modul pertama

| Item | Alasan |
|---|---|
| Archive Customer | Sudah selesai di Wave 1 dan bukan prioritas berikutnya `[W1]` |
| Master supplier/produk | WS3, bisa berjalan paralel tetapi bukan tulang punggung Closing `[P22]` |
| Invoice/payment terms/KPI | WS5, bergantung pada WS2 `[P22]` |
| Delivery customer receipt | WS6, bergantung pada WS2/WS5 `[P22]` |
| Role Sales Leader baru | BDA-019 menyatakan tidak perlu role khusus untuk KPI `[BDA-019]` |
| Target margin minimum | BDA-021 masih pending `[BDA-021]` |
| Pengingat follow-up otomatis | BDA-015 ditunda `[BDA-015]` |
| AI internal | Prioritas jangka panjang, bukan workflow inti `[WD-M]` |

### 9.5 Keputusan yang perlu diambil sebelum implementasi WS2

1. Apakah manual progress/status override dihapus total atau diizinkan dengan alasan dan audit? `[BDA-004]` `[BWF-WF-05]`
2. Work Type mana yang membutuhkan survey, sizing, dan instalasi? `[BWF-WF-03]` `[WD-S]`
3. Apakah BAST wajib untuk semua project atau hanya project dengan instalasi? `[BDA-026]` `[P21]`
4. Siapa yang bertanggung jawab atas BAST: Teknisi, Admin, atau keduanya? `[WD-A]` `[P21]`
5. Apakah status inti project sudah ditetapkan daftarnya? `[BDA-007]`

Pertanyaan di atas berasal dari keputusan yang sudah tercatat. Tidak perlu wawancara ulang; cukup keputusan bisnis dan pemetaan data.

---

## 10. Traceability Sumber

| File | Isi yang dipakai |
|---|---|
| `docs/reference/BUSINESS-DISCOVERY-3DY-V1.md` | Peran, alur, pipeline, DAR, quotation, price request, Admin/Purchasing, BAST, Closing, aturan bisnis, dependensi, gap, prioritas |
| `docs/architecture-audit/business-decision-alignment.md` | BDA-001 sampai BDA-027, terutama invoice/BAST, progress, cost, audit, omzet, BAST, termin |
| `docs/architecture-audit/business-workflow-map.md` | Verifikasi stage, gate, status, dan temuan WF-01 sampai WF-08 |
| `docs/architecture-audit/phase-2.1-business-alignment-matrix.md` | Status implementasi BDA dan konflik utama |
| `docs/architecture-audit/phase-2.1-decision-id-mapping.md` | Pemetaan DEC lama ke BDA baru |
| `docs/architecture-audit/phase-2.2-implementation-roadmap.md` | WS1-WS8, dependensi, urutan implementasi |
| `docs/architecture-audit/phase-2.2-risk-register.md` | Risiko BAST, delivery, KPI, cost, audit, invoice |
| Kode dan schema (read-only) | Verifikasi status lead `won`, workflow project, BAST sync, progress manual, closing, KPI, audit, role |

---

**Kesimpulan:** alur CRM dari Marketing sampai Closing sudah ada dalam potongan-potongan modul, tetapi belum menjadi satu alur yang konsisten. Prioritas pertama bukan menambah modul baru, melainkan menyatukan **workflow project, status inti, dan BAST**. Setelah itu, modul commercial, delivery, dan reporting Management dapat dibangun di atas data yang sama.

---

## 11. Rekomendasi Akhir

**Modul CRM pertama: Project Workflow, Status, dan BAST (WS2).**

Alasan utama:

1. Modul ini adalah sumber kebenaran untuk progress, status project, BAST, dan Closing `[BWF]` `[BDA-004]` `[BDA-026]`.
2. Modul ini menyelesaikan gap workflow dengan dampak tertinggi: survey/sizing yang tidak kondisional, BAST tanpa sync, dan progress manual `[BWF-WF-03]` `[BWF-WF-04]` `[BWF-WF-05]`.
3. Modul commercial, delivery, dan reporting Management bergantung pada data progress/BAST yang benar `[P22]`.
4. Archive Customer sudah selesai di Wave 1 dan tidak perlu dibuka lagi `[W1]`.

Implementasi belum dimulai. Dokumen ini berhenti pada audit, peta workflow, dan rekomendasi modul.
