---
name: 3DY Plane Tracker
description: "Cara mencatat dan memperbarui kartu papan Plane untuk pekerjaan website 3DY (workspace TridayaApp, project Progres Website 3DY). Gunakan saat mulai mengerjakan tugas dengan commit wip, selesai commit paket dan merge ke main, saat pekerjaan ditunda/dibatalkan, atau saat kartu perlu disinkronkan dengan file rencana docs/plans."
metadata:
  opencode/autoinvoke: true
---

# 3DY Plane Tracker

Aturan resmi ada di `AGENTS.md` §8.3 bagian A. Skill ini panduan praktis
mencatat dan memperbarui kartu di papan Plane.

## Papan

- Workspace: **TridayaApp**
- Project: **Progres Website 3DY** (`WEB`)
- Akses lewat MCP `plane` (alat `workitem`, `label`, `module`). Kalau MCP mati,
  jalankan `opencode mcp auth plane` lalu sambungkan ulang. Kalau belum bisa,
  catat manual di `app.plane.so` dengan aturan yang sama.
- Jangan membuat workspace atau project baru di luar `WEB` tanpa persetujuan
  user.

## Kapan kartu dibuat dan diubah

| Momen | Status kartu | Diubah oleh |
|---|---|---|
| Mulai mengerjakan, commit `wip(...)` sudah di-push | `Dikerjakan` | yang mengerjakan |
| Commit paket selesai, di-push, dan di-merge ke `main` | `Cek User` | yang mengerjakan |
| Yeski/Raafi menyatakan hasilnya sudah sesuai | `Selesai` | Yeski/Raafi |
| Pekerjaan ditunda atau dibatalkan | `Ditunda` | yang mengerjakan, sebutkan alasannya |

- `Cek User` **bukan** `Selesai`; jangan pindahkan ke `Selesai` sebelum
  Yeski/Raafi menyatakan hasilnya sesuai, walaupun test sudah lulus.
- Satu kartu = satu paket = satu commit paket. Revisi dalam paket yang sama
  memakai kartu yang sama, bukan kartu baru.

## Isi kartu

Judul: `<Menu> - <hasil yang terlihat user>`, maksimal 80 karakter, tanpa nama
file dan tanpa hash commit.

Deskripsi:

```text
Divisi: Sales
PIC: Yeski
Branch: feature/sales-quotation
Rencana: docs/plans/sales/PLAN-SALES-QUOTATION.md
```

Label wajib: satu label orang (`Yeski` atau `Raafi`), satu label divisi
(`Marketing`, `Sales`, `Inside Sales`, `Estimator`, `Teknisi`, `Admin`,
`Customer`, `Management`, `Sistem`), dan `Prioritas Tinggi` bila memang
mendesak. Modul mengikuti divisi yang sama.

Hash commit, tautan, dan kendala ditulis sebagai **komentar** kartu — tidak
ikut tampil di link publik senior.

## PIC dan identitas

- PIC = orang yang sedang mengerjakan, bukan AI dan bukan pemilik folder.
- Sebelum commit, pastikan `git config user.name` dan `user.email` di folder
  divisi milik orang yang mengerjakan. Jangan mengubah identitas git orang lain.

## Sinkron dengan file rencana

| Papan | File rencana (`Status Pengerjaan`) |
|---|---|
| `Backlog` | `Belum Dikerjakan` |
| `Siap Dikerjakan` | `Siap Dikerjakan` |
| `Dikerjakan` / `Cek User` | `Siap Dikerjakan` (belum `Selesai`) |
| `Selesai` | `Selesai` |

Perubahan status rencana ikut di commit `docs(...)` yang sama.

## Larangan

- Merge ke `main` tanpa kartu di papan.
- Menandai `Selesai` sebelum di-merge atau sebelum Yeski/Raafi menyatakan
  sesuai.
- Menulis nama customer lengkap di judul/deskripsi; pakai kode atau nama PT.
- Menaruh hash commit di judul/deskripsi (taruh di komentar).
- Membuat kartu untuk pekerjaan internal murni (`chore`, `docs`, `ci`),
  kecuali menyentuh aturan kerja tim atau diminta user.
