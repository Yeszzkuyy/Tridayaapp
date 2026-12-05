# DESIGN_SYSTEM.md - Standar Desain 3DY App

**Status:** WAJIB untuk semua halaman yang terlihat user.
**Berlaku untuk:** Blade, Livewire, React, modal, toast, dropdown, chart, dan komponen UI lain.
**Sumber rinci:** [`docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`](docs/reference/TYPOGRAPHY-COLOR-STANDARD.md), [`docs/reference/DARK-MODE-SYSTEM.md`](docs/reference/DARK-MODE-SYSTEM.md).
**Catatan:** aturan desain yang sebelumnya tercampur di `AGENTS.md` sekarang dipusatkan di file ini. Jika ada perbedaan, file ini yang dipakai.

Dokumen ini menangkap style yang sudah dipakai di aplikasi, sekaligus menetapkan aturan untuk komponen baru. Bagian yang belum diterapkan di semua halaman lama disebut **target** dan dimigrasikan saat file disentuh. Jangan meniru halaman lama yang masih melanggar aturan di sini.

## 0. Cara Pakai

1. Tentukan jenis layar: dashboard, list, detail, form, atau modal. Tentukan role pemakainya.
2. Cek komponen dan token yang sudah ada sebelum membuat pola baru.
3. Untuk UI baru atau redesign, tulis satu baris **"Reading this as: ..."** di rencana sebelum coding.
4. Redesign: audit layar lama dulu, pertahankan yang sudah sesuai, ubah hanya bagian yang diminta.
5. Sebelum menyatakan selesai, jalankan checklist §10.
6. Untuk pekerjaan UI, muat `.opencode/skills/3dy-ui-anti-slop/SKILL.md` sebagai filter. Arah visual tetap dari file ini; kalau berbeda, file ini yang menang.

## 1. Prinsip Desain

### 1.1 Lynk Dashboard Style

- Bersih, lapang, dan data-driven. Setiap elemen harus punya fungsi.
- **No filler text:** dilarang sub-judul dekoratif seperti "Latest figures from...", "Monitor project status...", "4 indicators", atau "Summary of your agenda".
- **Open header:** sapaan/judul halaman menyatu dengan background, tidak dibungkus kartu. Pill tanggal dan CTA utama sejajar di kanan.
- Hierarki lewat weight dan warna, bukan H1 raksasa.
- Gunakan chart dan sparkline hanya bila datanya nyata dan membantu keputusan.

### 1.2 Anti-Slop

Dilarang sebagai default:

- Gradient ungu/biru ala "AI", neon glow, dan glassmorphism generik.
- Tiga kartu fitur identik berjajar sebagai pengganti struktur konten. Kartu KPI dashboard tetap mengikuti §4.
- Animasi infinite di semua elemen, atau motion tanpa alasan.
- Font Inter sebagai default. Repo memakai **Plus Jakarta Sans** dan **Outfit**.
- Emoji sebagai ikon; ikon dekoratif yang tidak menyampaikan makna.
- Data palsu yang terlihat rapi: `99.99%`, `1234567`, "John Doe", "Acme", "Lorem ipsum", testimoni/logo klien fiktif.
- Label mikro-meta: `01 / 04`, `Stage 1`, `v1.4.2`, `last sync 4s ago`, `Scroll to explore`.
- Em-dash (`—`) dan en-dash (`–`) di teks yang dilihat user. Pakai hyphen biasa.
- Teks dekoratif di bawah judul.

Filter operasional untuk pekerjaan UI ada di `.opencode/skills/3dy-ui-anti-slop/SKILL.md`. Skill itu hanya menyaring pola AI generik; palette, font, radius, komponen, dan layout tetap mengikuti file ini.

### 1.3 Accent & Status

- Satu accent per halaman memakai token `accent-*`. Default Ocean.
- Kelas `blue-*`/`indigo-*` adalah lapisan kompatibilitas; jangan dipakai untuk kode baru.
- Jangan mencampur warm/cool gray dalam satu halaman.
- Warna status **tidak mengikuti accent**: sukses, warning, danger, info selalu semantik.
- Dark mode memakai token yang sama; jangan mengubah tema per section.

### 1.4 Bahasa & Data

- Semua teks UI lewat `__('...')`; default Inggris, Indonesia di `lang/id.json`.
- Angka harus berasal dari data riil atau diberi label contoh.
- Data demo memakai nama dan konteks Indonesia yang wajar.
- Baca ulang semua string: judul, label, tombol, error, alt text.

## 2. Layout & Halaman

### 2.1 Container

- Layout utama memakai `main` full-width dengan padding `px-4 sm:px-6 lg:px-8 pb-8`. Tidak ada container `max-w-*` global.
- Halaman dashboard/list memakai `w-full space-y-6` atau `mb-6`; jangan menambah `max-w-*` tanpa alasan.
- Grid multi-kolom wajib punya perilaku mobile eksplisit: `grid-cols-1 sm:grid-cols-2 ...`.
- Satu view = satu wrapper. Jangan membuat container bertingkat tanpa alasan.

### 2.2 Header

- Judul halaman di kiri, pill tanggal (`rounded-full border px-4 py-2 text-xs font-semibold`) dan CTA di kanan.
- Jangan membungkus sapaan/judul di kartu ber-border.
- Jangan menaruh paragraf penjelas kecil melayang di pojok kanan header section; taruh di bawah judul atau susun 2 kolom yang sejajar.
- Breadcrumb topbar ringkas: `[Icon Grup] / Sub-menu`. Jangan menduplikasi nama grup/halaman dan jangan menampilkan tanggal ganda.

### 2.3 Kartu

- Kartu untuk elevation/hierarki, bukan untuk semua blok. Alternatif: `divide-y`, border tipis, atau whitespace.
- Radius: tombol `rounded-xl`, kartu `rounded-2xl`, pill `rounded-full`.
- Shadow diberi tint warna background, bukan hitam pekat.
- Dilarang kartu bersarang di dalam kartu list.
- Satu tema per halaman: jangan menyisipkan section terang di halaman gelap (atau sebaliknya).

### 2.4 List

- Baris list bersih: `rounded-xl p-2.5 transition-colors hover:bg-slate-50/90 dark:hover:bg-slate-700/35`.
- Jangan membungkus setiap baris dengan border kotak bersarang.
- Gunakan **Date Block Box** (`h-11 w-11 rounded-xl`, tanggal besar + bulan 3 huruf) atau **Soft Colored Icon Box** di kiri.
- Mini progress bar: `w-16 h-1.5 rounded-full` + pill status di kanan.
- Untuk aktivitas `System` (`user === null`), `<x-user-avatar>` wajib merender ikon SVG Sparkles di lingkaran indigo lembut, bukan `?`.

## 3. Tombol & CTA

Semua tombol wajib konsisten bentuk, radius, tinggi, feedback, dan warna. Jangan menulis ulang class tombol; panggil komponennya.

### 3.1 Peta Aksi

| Aksi | Komponen | Catatan |
|---|---|---|
| Simpan / submit utama | `<x-primary-button>` | Hanya untuk aksi utama form |
| Batal di form/modal | `<x-secondary-button>` | Solid accent + shine |
| Aksi tabel/baris/filter/navigasi | `<x-icon-button>` | Icon-only, warna per aksi |
| CTA utama tunggal per halaman | `<x-icon-button variant="solid">` atau `<x-flow-button>` | Pilih salah satu, jangan dua CTA primer bersaing |
| Tambah data | `<x-icon-button icon="add" label="Add ...">` atau `<x-flow-button icon="add">` | Pakai label yang menyebut objeknya |
| Navigasi kembali | `<x-back-button>` | Wajib, bukan icon-button `back` |
| Hapus / destructive icon-only | `<x-icon-button icon="delete">` | Idle putih, hover merah solid |
| Konfirmasi hapus (teks modal) | `<x-danger-button>` | Border merah, hover merah solid |

### 3.2 Bentuk, Radius & Ukuran

- **Radius wajib `rounded-xl` (12px)** untuk semua tombol. Dilarang `rounded-lg`/`rounded-md`. Pengecualian: `<x-flow-button>` saat idle berbentuk pill (`rounded-[100px]`) dan mengeras menjadi `rounded-xl` saat hover.
- Tombol teks: `px-6 py-2.5 text-sm font-medium` (tinggi ~40px).
- Icon-only: `h-10 w-10` (`size="md"`).
- Icon + label: `h-10 px-4 text-sm font-medium gap-2`.
- Semua tinggi tombol sejajar dengan input form (`h-10`).
- Ikon tombol berlabel: **`h-4 w-4` + `stroke-width="3.5"`**. Dilarang `h-5 w-5` di tombol berlabel. Pengecualian: `<x-flow-button>` mengikuti aturan khusus §3.3.
- Icon-only: `h-5 w-5` + stroke 2.
- Rumus ketebalan tampil: `stroke-width × (ukuran ikon / 24)`. 3.5 pada 16px ≈ 2.33px; 2 pada 20px ≈ 1.67px (terlalu tipis). Saat mengecilkan ikon, naikkan stroke.
- `<x-add-button>` adalah komponen legacy dan sudah tidak dipakai. Jangan pakai untuk komponen baru; gunakan `<x-icon-button icon="add" label="...">` atau `<x-flow-button>`.

### 3.3 Hierarki CTA

- **Satu CTA primer per halaman** (`variant="solid"` atau `<x-flow-button>`).
- Aksi sekunder, baris tabel, filter, dan navigasi wajib icon-only.
- Jangan menaruh dua CTA primer yang bersaing di header yang sama.
- `<x-flow-button>` (pill → kotak + lingkaran membesar) maksimal 2 tombol berdampingan.
- Flow button: `h-10 px-8`, `rounded-[100px] hover:rounded-xl`, border `accent-600/40`, lingkaran `group-hover:w-[220px]`, ikon `h-4 w-4` stroke 2.5. Varian `accent` (default) atau `neutral`.

### 3.4 Ikon & Warna per Aksi

Warna otomatis dari `icon=` di `<x-icon-button>`:

| Ikon | Idle | Hover |
|---|---|---|
| `view` | indigo-600 | bg indigo-600 + ikon putih |
| `customer` | sky-600 | bg sky-600 + ikon putih |
| `project` | violet-600 | bg violet-600 + ikon putih |
| `edit` | amber-600 | bg amber-600 + ikon putih |
| `delete` | red-600 | bg red-600 + ikon putih |
| `add`, `sparkles` | green-600 | bg green-600 + ikon putih |
| `whatsapp` | emerald-600 | bg emerald-600 + ikon putih |
| `mail` | cyan-600 | bg cyan-600 + ikon putih |
| `download`, `upload`, `import`, `print` | teal-600 | bg teal-600 + ikon putih |
| `archive` | amber-600 | bg amber-600 + ikon putih |
| `unarchive` | green-600 | bg green-600 + ikon putih |
| `reset`, `more` | slate-500 | bg slate-600 + ikon putih |
| lainnya (filter/back/search/...) | accent | bg accent + ikon putih |

- Varian dark mode sudah otomatis di komponen. Jangan tulis ulang.
- **Background tombol tidak boleh transparan/alpha** (`/15`, `/25`, `bg-white/50`). Efek shine bawaan komponen tetap boleh karena itu overlay, bukan background.
- Tooltip pill gelap hanya bila prop `tooltip` diisi eksplisit. Tanpa itu cukup `title` bawaan browser. Jangan pasang tooltip di semua tombol baris tabel.

### 3.5 Label & Bahasa

- Tombol teks murni (tanpa ikon) hanya untuk **Save** dan **Cancel**.
- Semua aksi lain icon-only via `<x-icon-button>`; pakai `label` bila teks perlu terlihat.
- Label default **Inggris** lewat `__('...')`: `title="Filter"`, `title="Reset"`, `title="Back"`, bukan "Saring"/"Atur Ulang"/"Kembali".
- Teks Indonesia hanya lewat file terjemahan; jangan hardcode di view.
- Aksi baris tabel (view/edit/delete/WA) icon-only + `title`. Dilarang tombol teks "Cari", "Lihat", "+ Catat ...".

### 3.6 Contoh Blade

```blade
<x-icon-button icon="filter" type="submit" title="Filter" />
<x-icon-button as="a" icon="reset" href="{{ route('leads.index') }}" title="Reset" />
<x-icon-button as="a" icon="view" href="{{ route('leads.show', $lead) }}" title="View" />
<x-icon-button as="a" icon="edit" href="{{ route('leads.edit', $lead) }}" title="Edit" />
<x-icon-button icon="delete" type="submit" title="Delete" />
<x-icon-button as="a" icon="add" href="{{ route('leads.create') }}" label="Add Lead" title="Add Lead" />
<x-back-button :href="route('leads.index')" />
```

### 3.7 Larangan Tombol

- Menulis tombol manual dengan `bg-slate-*`, `bg-gray-*`, atau `bg-white`; pakai komponen standar yang sudah punya pasangan dark mode.
- Tombol teks untuk aksi yang seharusnya icon-only.
- Dua CTA primer di header yang sama.
- `rounded-lg`/`rounded-md` untuk tombol.
- Ikon `h-5 w-5` di tombol berlabel.
- Tombol tanpa `active:scale-95`, transisi, dan focus ring.

## 4. Dashboard, KPI & Chart

### 4.1 Anatomi Kartu KPI

- **Atas:** Icon Box `h-11 w-11 rounded-xl` warna translucent lembut di kiri, berdampingan `flex items-center gap-3.5` dengan label `text-xs font-medium text-content-secondary` di atas dan angka `text-2xl sm:text-3xl font-extrabold tabular-nums` di bawah.
- **Tengah:** sub-metrik sebagai teks bersih dengan panah tren (`↗ +X new this month`) atau rincian ringkas (`X Open · Y On Progress`).
- **Dilarang** garis pembatas horizontal (`border-t`/`hr`) di tengah kartu KPI dan ikon chevron `>`.
- **Ambient corner light:** `pointer-events-none absolute -right-10 -top-10 h-28 w-28 rounded-full bg-<color>-500/15 blur-2xl dark:bg-<color>-500/20`.
- **Bawah:** sparkline SVG berbasis data riil.

### 4.2 Sparkline (Wajib Data Riil)

- Gunakan `App\Support\SparklineBuilder::fromSeries($monthlySeries, $currentValue)`.
- Data historis 6 bulan dari `SparklineBuilder::monthlyCounts(...)`.
- **Zero/Flat Rule:** jika nilai saat ini `0` atau semua data `0`/datar, render **garis lurus mendatar** (`M0,43 L240,43`). Dilarang merender kurva naik palsu pada metrik `0`.
- Jika tren riil naik/turun, gunakan Cubic Bezier yang mengikuti titik data.
- Jangan memakai angka contoh untuk mengisi sparkline.

### 4.3 Donut Chart & Legend

- Layout 2 kolom di dalam kartu: `flex flex-col sm:flex-row items-center justify-between gap-6`.
- Kiri: `<x-donut-chart :size="176" :strokeWidth="24">` dengan total di tengah.
- Kanan: legend vertikal seluruh status aktif (`count > 0`) dengan dot warna, nama status, dan `jumlah (persentase%)`.
- Total segmen donut dan legend harus genap **100%** tanpa celah.
- Warna status semantik, bukan accent. Jangan mengubah warna per mode/accent.

### 4.4 Motion

Sumber: `resources/views/partials/lynk-dashboard-motion.blade.php`.

- **Staggered fade-in up (`.lynk-enter`):** 650ms, easing `cubic-bezier(0.22, 1, 0.36, 1)`, delay 0ms header, 100-340ms KPI, 420-500ms baris tengah, 580-660ms baris bawah.
- **Count-up (`data-countup`):** 1800ms, easeOutExpo (`1 - Math.pow(2, -10 * p)`).
- **Sparkline draw:** `.lynk-spark-line` dengan `pathLength="100"`, 1400ms. Area fill `.lynk-spark-area`, delay 300ms, 1000ms.
- **Donut:** cincin berputar 1200ms.
- **Progress bar:** `.lynk-progress-bar`, 1000ms.
- Semua animasi wajib menghormati `prefers-reduced-motion: reduce`.

### 4.5 Card Container

- KPI card: `rounded-2xl border border-slate-100 bg-white shadow-sm dark:border-slate-800/60 dark:bg-slate-800/90`.
- Hover KPI: `-translate-y-1 transition-all duration-300 hover:shadow-lg`.
- Dilarang `dark:bg-[#232b3e]`/`dark:border-[#334070]`; pakai token slate konsisten (`dark:bg-slate-800/90`, `dark:border-slate-800/60`, `dark:text-slate-100`).

## 5. Tipografi & Warna

Sumber lengkap dan nilai target: [`docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`](docs/reference/TYPOGRAPHY-COLOR-STANDARD.md).

### 5.1 Font

- Hanya **Plus Jakarta Sans** dan **Outfit**.
- Outfit hanya untuk judul/penegas. Jangan di tabel, form, atau tombol.
- `Exo 2` dan `Urbanist` adalah warisan; jangan dipakai untuk komponen baru.

### 5.2 Skala & Weight

- Ukuran minimum **12px**. Dilarang `text-[10px]`, `text-[11px]`, `font-size: 10px`, atau `font-size: 11px`.
- Skala pilot: 12, 13, 14, 16, 18, 22, dan 27px untuk KPI.
- `text-xs` = 12px (sudah di-set di Tailwind).
- **Target:** tabel dan komponen lama masih memakai `text-[10px]`/`text-[11px]`. Jangan meniru; perbaiki saat file disentuh.
- Label form dan metadata weight **500**. Body 400/500. Judul kartu 600. Angka KPI 800.
- Angka uang dan metrik wajib `tabular-nums`.
- Body text: `max-w-[65ch]` + `leading-relaxed`; jangan center teks panjang.
- Italic di display wajib `leading-[1.1]` + ruang descender.
- Jangan mengecilkan teks agar muat; perbaiki layout.

### 5.3 Token Teks

- Tiga tingkat: `--text-primary`, `--text-secondary`, `--text-tertiary`. `--text-muted` lama dipetakan ke tertiary.
- Label form memakai secondary, bukan tertiary.
- Metadata/hint memakai tertiary.
- Informasi kritis tidak boleh memakai tertiary/disabled.
- Dilarang opacity/alpha pada teks untuk membuatnya redup.
- Dilarang `text-white/60`, `text-slate-500`, `text-gray-400`, atau warna mentah sejenis pada pekerjaan baru. Gunakan token.

### 5.4 Token Permukaan

| Kebutuhan | Token |
|---|---|
| Background halaman | `--bg` |
| Kartu/panel | `--card-bg`, `--card-border` |
| Input/hover row | `--input-bg`, `--input-bg-hover`, `--input-border` |
| Teks | `--text-primary`, `--text-secondary`, `--text-tertiary` |
| Aksen | `--accent-*` |
| Status | `--success`, `--warning`, `--danger`, `--info` |
| Hover menu/dropdown | `--menu-hover-bg` |

- Nilai token ada di `resources/css/app.css` dan `resources/css/themes/accent/*.css`. Jangan hardcode hex.
- Status wajib memakai token status + ikon atau teks. Jangan mengandalkan warna saja.

### 5.5 Dark Mode

- Mode: kelas `.dark` pada `<html>`; accent: atribut `data-theme`.
- Kelas `bg-white`, `bg-slate-50`, `border-slate-200`, `text-slate-*` di-override `!important` di layout. Jangan menambah `dark:` untuk properti yang sudah di-override; hasilnya mubazir.
- Untuk properti tanpa override, `dark:` biasa tetap dipakai.
- Input diatur global via CSS var; jangan paksa `bg-white`/`border-slate-300` di Blade.
- Jangan mengubah surface per accent.
- Detail: [`docs/reference/DARK-MODE-SYSTEM.md`](docs/reference/DARK-MODE-SYSTEM.md).

### 5.6 Kontras

- WCAG AA: teks 4.5:1, teks besar 3:1, border/focus ring penting 3:1.
- Cek light dan dark mode, serta tema accent yang terdampak.
- Jangan menurunkan ambang kontras untuk meloloskan token. Sesuaikan token/layout.

## 6. Form, State & Feedback

### 6.1 Form

- Label di atas input. Placeholder bukan pengganti label.
- Helper opsional di bawah input; error di bawah input.
- Input memakai token global; jangan paksa background/border sendiri.
- Tombol simpan memakai `<x-primary-button>`, batal `<x-secondary-button>`.
- Satu intent = satu label CTA. Jangan "Simpan" + "Submit" untuk aksi yang sama.

### 6.2 State Wajib

Setiap halaman/komponen wajib punya:

- **Loading:** skeleton yang mengikuti bentuk konten. Spinner generik hanya untuk aksi singkat.
- **Empty:** jelaskan cara mengisi data, bukan sekadar "No data".
- **Error:** pesan jelas + tindakan yang bisa dilakukan.
- **Success:** konfirmasi via toast/state, bukan kotak pesan buatan sendiri.

### 6.3 Toast

- **Satu antrean, satu tampilan.** Semua feedback aksi dan notifikasi baru memakai `resources/js/toast-store.js` + `ToastViewport` + `NotificationToast`.
- Dilarang membuat pop up sendiri, `alert()`, atau kotak sukses/gagal baru di atas halaman.
- Sumber sah:
  - `session('success' | 'warning' | 'error')` dari controller.
  - Middleware `FlashActionToast` untuk aksi mutasi tanpa pesan.
  - `window.toast(message, ok, action)` untuk respons AJAX.
  - Notifikasi baru/pengingat dari server.
- **Pengecualian:** `<x-toast type="error">` hanya untuk ringkasan error validasi server di layout. Komponen ini legacy, default 6 detik, dan tidak boleh dipakai untuk feedback aksi baru.
- Isi kartu: ikon dalam kotak `h-10 w-10 rounded-xl` berwarna lembut, judul tebal per jenis, keterangan maksimal 3 baris, tombol aksi opsional, tombol silang.
- Maksimal 3 kartu menumpuk ala Sonner. Hover mengembang dan menghentikan hitungan hilang.
- Durasi: toast aksi **3 detik**; notifikasi baru/pengingat **8 detik**.
- Gaya: `rounded-2xl`, border slate, `shadow-2xl`, mode gelap `zinc-900`. Warna cukup pada ikon/judul, bukan border tebal berbeda-beda.
- Hormati `prefers-reduced-motion`.

### 6.4 Kartu Konfirmasi

- Semua aksi yang butuh persetujuan (hapus, batal, tolak, terima, kirim, arsip, pindah ke Trash, ubah status) wajib memakai `<x-confirm-dialog>` yang dipasang sekali di `layouts/app.blade.php`.
- Dilarang `window.confirm()`, `confirm()`, atau `onclick="return confirm(...)"`. Interceptor global ada di `resources/js/confirm-dialog.js`.
- Pasang atribut pada `<form>`, `<a>`, atau tombol ber-aksi:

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
| `data-confirm-tone` | `success`, `danger`, `warning`, `info` |
| `data-confirm-label` | label tombol aksi, mis. "Yes, accept price" |
| `data-confirm-cancel` | label tombol batal (opsional) |
| `data-confirm-details` | JSON baris rincian data penting |

- Isi wajib: judul singkat, penjelasan akibat, rincian data penting (customer, nomor request, nominal), label tombol yang menyebut aksinya, bukan "OK".
- Perilaku wajib: fokus awal di tombol batal, Esc & klik latar = batal, Tab terkunci di dua tombol, anti dobel-submit, submit loader tetap tampil.
- Verifikasi: `php artisan test --filter=UiFeedbackStandardTest`.

### 6.5 Larangan Feedback

- `confirm()`, `alert()`, atau `x-status-card` untuk konfirmasi aksi.
- Toast/pop up baru di luar sistem toast.
- Notifikasi sukses/gagal berbentuk kotak hijau/merah di atas halaman. `x-toast` hanya untuk ringkasan error validasi server.

## 7. Dropdown & Menu Aksi

### 7.1 Komponen Wajib

| Kebutuhan | Komponen |
|---|---|
| Pilih satu nilai di form/filter/sort | `<x-glide-select>` |
| Menu aksi baris (View/Edit/Hapus/dll) | `<x-dropdown>` + `<x-dropdown-link>` |
| Menu aksi beranimasi khusus (mis. template BAST) | `<x-dropdown>` + pill accent yang sudah ada |

- `x-glide-select` adalah island React dan punya style sendiri.
- `x-dropdown` adalah panel Alpine yang di-teleport ke `body`.
- Dilarang membuat dropdown baru dari `div absolute` + `x-show`.
- Dilarang memakai `<select>` native untuk dropdown baru. Pilihan native lama dimigrasi bertahap setiap file disentuh.

### 7.2 Glide Select

| Bagian | Nilai |
|---|---|
| Trigger `md` | 32px, font 13px |
| Trigger `field` | 40px, font 14px, sejajar input `h-10` |
| Trigger `lg` | 44px, font 14px |
| Lebar menu | 176px default, ubah lewat `menuWidth` |
| Radius menu / padding | 10px / 4px |
| Baris `md` | 30px, font 13px |
| Baris `field` | 34px, font 14px |
| Baris `lg` | 40px, font 14px |

- Token: trigger `--input-bg`, hover/terbuka `--input-bg-hover`, permukaan `--card-bg`, sorotan baris `--menu-hover-bg`, teks `--text-primary`.
- Sorotan baris wajib `--menu-hover-bg`. Dilarang `#f8fafc`, `--card-bg-hover`, `hover:bg-gray-100`, atau `hover:bg-slate-50` karena menyatu dengan kartu putih.
- Item terpilih memakai latar accent lembut + ikon centang accent.
- Searchable memakai placeholder `Search...`; opsi kosong memakai `emptyLabel`.
- `autosubmit` hanya untuk filter, bukan form yang butuh konfirmasi.

### 7.3 Dropdown Menu Aksi

- Panel di-teleport ke `body`, `position: fixed`, `z-[100]`, jarak 8px dari viewport.
- Lebar default `w-48` (192px). Untuk menu lebih lebar, kirim `width="w-60"` atau class lain.
- Panel memakai `rounded-md` (6px), `shadow-lg`, dan `ring-1 ring-black/5`.
- Item `px-4 py-2 text-sm text-slate-700`, hover/focus `--menu-hover-bg`, dark `text-slate-200`.
- Trigger bebas; untuk menu baris pakai `<x-icon-button icon="more" title="...">`.
- `contentClasses` default `py-1 bg-white`; dark mode di-override layout. Jangan menambah `dark:bg-*` yang bertabrakan.
- Aksi destruktif di menu memakai warna merah dan wajib lewat `<x-confirm-dialog>`.

### 7.4 Perilaku & Aksesibilitas

1. Klik trigger membuka menu; klik luar, Esc, scroll, atau resize menutup.
2. Panel `x-dropdown` di-teleport dan diposisikan fixed; panel `x-glide-select` memakai portal saat perlu.
3. Keyboard `<x-glide-select>`: panah atas/bawah, Home/End, Enter/Space memilih, Esc/Tab menutup, huruf pertama untuk lompat (type-ahead).
4. Focus ring wajib terlihat. Trigger memakai `<button type="button">`, bukan `div` yang bisa diklik.
5. Hormati `prefers-reduced-motion`; animasi panel dimatikan.
6. Aksi destruktif tidak langsung dijalankan; selalu lewat `<x-confirm-dialog>`.

### 7.5 Contoh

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

### 7.6 Checklist Sebelum Merge

1. Light & dark: baris hover terlihat, tidak menyatu; trigger terasa aktif.
2. Keyboard dan Esc jalan; klik luar menutup.
3. Tidak ada `<select>` native baru atau dropdown buatan sendiri.
4. `php artisan test --filter=UiFeedbackStandardTest` lulus.
5. `npm run build` dari `/var/www/3dyapp` setelah merge ke `main`.

## 8. Copy & Data

- Semua teks UI lewat `__('...')`; default Inggris, Indonesia lewat `lang/id.json`.
- Dilarang filler/AI-copy: "Elevate", "Seamless", "Unleash", "Next-Gen", "Revolutionize", atau kalimat mock-puitis.
- Angka harus dari data riil atau diberi label contoh. Dilarang angka presisi palsu.
- Data demo memakai nama & konteks Indonesia yang wajar, bukan "John Doe"/"Acme".
- Baca ulang semua string sebelum selesai: judul, label, tombol, error, alt text.
- Ganti kalimat yang ambigu atau terasa seperti terjemahan mesin.

## 9. Aksesibilitas & Motion

- Fokus keyboard terlihat di semua elemen interaktif. Jangan `outline-none` tanpa pengganti.
- Ikon-only wajib punya `title`/`aria-label`.
- Hormati `prefers-reduced-motion`; animasi hanya untuk hierarki, feedback, atau transisi state.
- Jangan menambah dependency UI/animasi baru tanpa persetujuan; satu sistem desain per proyek.
- Kontras teks, placeholder, helper, dan focus ring wajib dicek.
- Jangan mengandalkan warna saja untuk status atau membedakan seri chart.

## 10. Pre-Flight Check

Sebelum bilang "selesai":

1. Buka halaman di light & dark mode, desktop & mobile.
2. Cek kontras teks, tombol, placeholder, dan focus ring.
3. Cek state: loading, empty, error, sukses.
4. Cek keyboard: Tab, Enter, Esc, dan focus ring.
5. Cek tidak ada teks filler, em-dash, angka palsu, atau nama generik.
6. Cek tombol mengikuti §3 (radius, ikon, hierarki CTA).
7. Cek tidak ada kartu bersarang, 3 kartu identik, atau section theme flip.
8. Jalankan `npm run build` dari `/var/www/3dyapp` bila ada kelas Tailwind baru.

## Lampiran A. Komponen Inti

| Komponen | Kegunaan |
|---|---|
| `primary-button`, `secondary-button`, `danger-button` | Tombol teks standar |
| `icon-button`, `flow-button`, `back-button` | Tombol aksi, CTA flow, navigasi kembali |
| `glide-select`, `searchable-select`, `datepicker`, `text-input`, `input-label`, `input-error` | Form controls |
| `dropdown`, `dropdown-link` | Menu aksi |
| `modal`, `confirm-dialog` | Modal & konfirmasi |
| `NotificationToast`, `ToastViewport` | Feedback aksi & notifikasi |
| `donut-chart`, `section-header`, `empty-state` | Dashboard & list |
| `status-badge`, `handoff-status`, `proposal-status-badge` | Badge status |
| `user-avatar`, `activity-item`, `info-tip` | Elemen pendukung |

**Ikon `x-icon-button` bawaan:** `filter reset leads add import back sparkles view edit customer project delete search download upload print mail send whatsapp more archive unarchive receipt`. Nama lain memakai `<x-icon>` lewat fallback atau slot SVG sendiri.

### Komponen Legacy

Jangan dipakai untuk komponen baru. Pertahankan hanya sampai halaman lama dimigrasi.

| Komponen | Kondisi |
|---|---|
| `add-button` | Tidak dipakai. Tinggi aktual sekitar 36px, bukan `h-10`. |
| `stat-card` | Tidak dipakai. Bukan anatomi KPI §4.1. |
| `toast` (Blade) | Hanya ringkasan error validasi server, default 6 detik. |

## Lampiran B. Referensi Terkait

- Token warna & tema: `resources/css/app.css`, `resources/css/themes/accent/*.css`
- Konfigurasi font: `tailwind.config.js`
- Layout & dark mode: `resources/views/layouts/app.blade.php`
- Motion dashboard: `resources/views/partials/lynk-dashboard-motion.blade.php`
- Sparkline: `app/Support/SparklineBuilder.php`
- Toast: `resources/js/toast-store.js`, `resources/js/components/NotificationToast.jsx`, `resources/js/components/ToastViewport.jsx`
- Konfirmasi: `resources/js/confirm-dialog.js`
- Glide Select: `resources/views/components/glide-select.blade.php`, `resources/js/components/GlideSelect.jsx`, `resources/js/components/GlideSelect.css`
- Dropdown: `resources/views/components/dropdown.blade.php`, `resources/views/components/dropdown-link.blade.php`
