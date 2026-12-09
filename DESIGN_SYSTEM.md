# DESIGN SYSTEM - 3DY App

**Status:** aturan resmi desain UI/UX seluruh halaman website.
**Pemutus akhir:** Yeski. Perubahan standar desain wajib seizin user dulu.
**Relasi:** `AGENTS.md` §7 menunjuk ke file ini. Urusan desain, file ini
sumbernya; aturan kerja tim tetap di `AGENTS.md`.

Cara pakai untuk AI/developer:

1. Baca bab 1 (tabel kondisi) sebelum membuka file view.
2. Ikuti bab komponen yang relevan (tombol, dropdown, toast, dst).
3. Sebelum bilang selesai, jalankan Pre-Flight Check di bab 4 bagian H.

## 1. Kondisi Kapan Pakai Apa (tabel keputusan cepat)

Tabel ini ringkasan; aturan lengkap tiap komponen ada di bab masing-masing.
**Berlaku untuk seluruh halaman**, light dan dark mode.

| Keadaan | Wajib pakai |
|---|---|
| Navigasi kembali (Back) di halaman apa pun | `<x-back-button>` — standar + animasi panel accent meluncur dari kiri (bab 2) |
| CTA Add/New satu-satunya di header halaman | `<x-icon-button variant="solid" reveal>` — label meluncur keluar saat hover (bab 2) |
| 2 tombol utama atau lebih berdampingan | `<x-flow-button>` — maksimal 2 bersebelahan (bab 2) |
| Simpan / submit utama form | `<x-primary-button>` |
| Batal di form/modal | `<x-secondary-button>` |
| Hapus baris (icon-only) | `<x-icon-button icon="delete">` |
| Konfirmasi teks berbahaya di modal | `<x-danger-button>` |
| Aksi baris tabel, filter, sort, navigasi kecil | `<x-icon-button>` (icon-only) |
| Pilih satu nilai di form/filter/sort | `<x-glide-select>` — smooth slider (bab 6) |
| Pilih data saat input dan opsinya banyak (± lebih dari 8) | wajib versi ber-pencarian: `<x-glide-select searchable ...>` atau `<x-searchable-select>` |
| Menu aksi baris (tiga titik) | `<x-dropdown>` + `<x-dropdown-link>` |
| Input harga / nominal Rupiah | `<x-rupiah-input>` — langsung format `Rp`, angka bulat, **tanpa desimal** |
| Menampilkan harga di halaman | `Rp` + pemisah ribuan `id-ID`, tanpa desimal (`window.formatRupiah` / `number_format($n, 0, ',', '.')`) |
| Memberitahukan hasil aksi (sukses/gagal/peringatan) | Toast via `toast-store` — 3 detik (bab 5) |
| Notifikasi baru & pengingat | Toast — 8 detik (bab 5) |
| Aksi berisiko (hapus, tolak, terima, kirim, ubah status) | `<x-confirm-dialog>` (bab 5) |
| Kartu KPI, donut status, list bersih | Anatomi Lynk Dashboard Style (bab 3) |
| 2+ bagian/halaman sejajar dalam satu konteks (tab) | Bar slider `RubberSegment` (`data-rubber-segment`) |

**Contoh resmi bar slider (sudah terpasang, JANGAN diubah — jadi rujukan):**

- Dashboard Admin: tab **Purchasing, Finance, Documents, Procurement & AP**
  (`resources/views/admin/hub.blade.php`).
- Jadwal teknisi dan dropdown template BAST (`resources/views/teknisi/`).

Halaman lain yang butuh tab geser wajib meniru cara pakai rujukan di atas:
`data-rubber-segment` + `data-items` + `data-active` + `data-event-name`,
ukuran `md`, radius `12`.

## 2. Tombol (konvensi UI)

Semua tombol di aplikasi ini wajib konsisten dalam bentuk, sudut lengkung (**wajib `rounded-xl`**),
ukuran, feedback interaktif, dan warna agar tidak ada tombol yang terasa belang.

### Peta Aksi Standar:

| Aksi | Pola standar / Komponen | Detail Style |
|---|---|---|
| Simpan / Submit utama (Save) | `<x-primary-button>` | `group relative overflow-hidden rounded-xl bg-accent-600 hover:bg-accent-700 text-white px-6 py-2.5 text-sm font-medium` + shine + `hover:shadow-xl hover:shadow-accent-500/50 hover:brightness-110 active:scale-95` |
| Batal (Cancel, di form/modal) | `<x-secondary-button>` | `group relative overflow-hidden rounded-xl bg-accent-500 hover:bg-accent-600 text-white px-6 py-2.5 text-sm font-medium text-center active:scale-95` + shine |
| Aksi tabel/baris/filter/navigasi | `<x-icon-button>` | `rounded-xl` — idle putih + border tipis + **ikon berwarna per aksi**, hover fill warna aksi solid + ikon putih + shine + `hover:scale-110 active:scale-95` |
| **CTA utama tunggal per halaman** (New Request, Add Meeting, Add Follow Up, Add Survey, dst.) | `<x-icon-button variant="solid">` | `rounded-xl h-10 bg-accent-600 text-white` + `shadow-accent-500/20` + shine + `active:scale-95`. Ikon `h-4 w-4` stroke 3.5. Animasi `reveal` **standar** (lihat bawah). |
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
- **Animasi `reveal` (standar untuk CTA Add berdiri sendiri):** `<x-icon-button variant="solid" reveal>` meringkas tombol jadi icon-only (`px-2.5`) lalu melebarkan label saat hover (`max-w-0 → max-w-44`, ikon `rotate-90`, 500ms). Tombol Add/New yang berdiri sendiri di header halaman **wajib** memakai `reveal` (keputusan user, Des 2026) agar tetap stylist namun hemat tempat. Wajib tetap isi `title`/`aria-label` supaya terbaca saat collapsed, dan `motion-reduce:transition-none` sudah otomatis. Varian statis (label selalu tampil) hanya untuk toolbar/aksi kecil yang labelnya memang harus selalu terlihat.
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

## 3. Standar Desain UI/UX ("Lynk Dashboard Style") & Aturan Anti-Filler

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

## 4. Aturan Anti-Slop

Prinsipnya diadaptasi dari pendekatan Anti-Slop `design-taste-frontend` (tasteskill,
untuk landing page/portfolio). Skill aslinya **tidak dipakai lagi** di repo ini, jadi
file ini yang jadi rujukan resminya. Yang dipakai di sini hanya prinsip yang relevan
untuk aplikasi internal (dashboard, list, detail, form, modal). Aturan hero, logo
wall, bento, scroll-stacking, dan scroll cue **tidak berlaku** di repo ini.
Bab Tombol dan Bab Lynk Dashboard Style di file ini tetap menang bila
terjadi benturan.

### A. Baca konteks sebelum menulis UI

1. Tentukan jenis layar (dashboard / list / detail / form / modal) dan role pemakainya.
2. Cek komponen & token yang sudah ada: `x-icon-button`, `x-flow-button`,
   `x-back-button`, `x-donut-chart`, `SparklineBuilder`, `lynk-*`. Jangan bikin pola
   baru bila komponen yang ada sudah cukup.
3. Untuk pekerjaan UI baru atau redesign, tulis satu baris **"Reading this as: ..."**
   di rencana sebelum coding. Kalau brief benar-benar ambigu, tanya **satu**
   pertanyaan; jangan mengarang arah desain.
4. Redesign: audit layar lama dulu, pertahankan yang sudah sesuai bab Tombol/Lynk, ubah
   hanya bagian yang diminta.

### B. Anti-Default (DILARANG sebagai default)

- Gradient ungu/biru ala "AI", neon glow, dan glassmorphism generik.
- Tiga kartu fitur identik berjajar sebagai pengganti struktur konten. Kartu KPI
  dashboard tetap mengikuti bab Lynk Dashboard Style.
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
  sudah dilarang di bab Lynk Dashboard Style.

### C. Tipografi & warna

- Maksimal 2 keluarga font. Hierarki lewat weight + warna, bukan H1 raksasa.
- Body `max-w-[65ch]` + `leading-relaxed`; jangan center teks panjang.
- Italic di display wajib `leading-[1.1]` + ruang descender.
- Satu accent per halaman (token `accent-*`). Dilarang hex acak, `bg-slate-*`/
  `bg-gray-*` untuk tombol (bab Tombol), dan mencampur warm/cool gray.
- Kontras WCAG AA: teks 4.5:1, teks besar 3:1. Placeholder, helper, dan focus ring
  ikut dicek.
- Dark mode memakai token yang sama; jangan mengubah tema per section.
- Standar rinci tipografi dan warna ada di bab Tipografi & Warna dan
  `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md`. Aturan bab Tipografi & Warna menang bila
  contoh ukuran atau warna di bab Lynk/Anti-Slop berbeda. Penerapan massal belum
  dilakukan; aturan ini wajib dipakai untuk file baru atau file yang sedang
  disentuh.

### D. Layout & material

- Kartu hanya bila elevation menyampaikan hierarki; selain itu pakai `divide-y`,
  border tipis, atau whitespace.
- Radius konsisten: tombol `rounded-xl`, kartu `rounded-2xl`. Jangan campur
  `rounded-md`/`rounded-lg` (bab Tombol).
- Dilarang kartu bersarang di dalam kartu list (bab Lynk Dashboard Style).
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
  (bab Tombol).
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
- Ikon-only wajib punya `title`/`aria-label` (bab Tombol).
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
6. Cek tombol mengikuti bab Tombol (radius, ikon, hierarki CTA).
7. Cek tidak ada kartu bersarang, 3 kartu identik, atau section theme flip.
8. Jalankan `npm run build` dari `/var/www/3dyapp` bila ada kelas Tailwind baru.

## 5. Standar Feedback Aksi: Toast & Kartu Konfirmasi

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

## 6. Standar Dropdown & Menu Aksi (WAJIB)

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
   `<x-confirm-dialog>` (bab Toast & Konfirmasi), bukan langsung dijalankan.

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

## 7. Standar Tipografi & Warna (WAJIB)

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

## 8. Rujukan lain

- `docs/reference/TYPOGRAPHY-COLOR-STANDARD.md` — sumber lengkap tipografi &
  warna (bab 7 merangkum aturan wajibnya).
- `docs/reference/DESIGN.md` — design token, layout, daftar komponen Blade.
- `docs/reference/DARK-MODE-SYSTEM.md` — sistem dark mode & tema aksen.
- Pekerjaan UI otomatis memuat aturan file ini (peta skill `AGENTS.md` §16.1).

## 9. Verifikasi & penjaga

1. `php artisan test --filter=UiFeedbackStandardTest` — menolak view yang
   masih memakai `confirm()` atau komponen feedback lama.
2. Bila menambah kelas Tailwind baru: `npm run build` dari `/var/www/3dyapp`
   (folder utama) setelah merge — jangan dari folder divisi.
3. Jalankan Pre-Flight Check (bab 4 bagian H) sebelum menyatakan selesai.
4. File view yang sedang disentuh wajib mengikuti bab 1; view lama dimigrasi
   bertahap setiap kali disentuh, jangan dirapikan massal tanpa paket
   terpisah.
