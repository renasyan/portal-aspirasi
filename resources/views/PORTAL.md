# Konteks folder resources/views/

- `pengirim/*` memakai `layouts.pengirim` (mobile-first, bottom nav: Beranda, Tambah +, Riwayat). Uji tampilan di lebar 390 px.
- `admin/*` memakai `layouts.admin` (desktop, sidebar). Menu "Manajemen akun" hanya untuk `pj`, "Pengaturan" hanya untuk `ks` (pakai `@role`).
- Jangan menulis logika query di Blade; data harus sudah disiapkan Controller/Query.
- Warna status konsisten lewat `<x-status-badge :status="$aspiration->status" />`.
- Grafik dashboard memakai Chart.js; data dikirim lewat `@json($chartData)`.
