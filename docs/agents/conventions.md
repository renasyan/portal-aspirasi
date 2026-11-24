# Konvensi Kode

## PHP / Laravel
- PSR-12, dirapikan dengan `./vendor/bin/pint`. `declare(strict_types=1);` di file baru.
- Gunakan Enum PHP, bukan string literal, untuk status/peran/prioritas/sentimen.
- Validasi selalu di FormRequest, otorisasi di Policy (`$this->authorize()` / `can:` middleware).
- Query berat (KPI) wajib eager loading atau agregasi SQL; dilarang N+1. Tambah index untuk kolom filter (`status`, `category_id`, `created_at`, `priority`).
- Transaksi DB (`DB::transaction`) untuk setiap Action yang mengubah status + menulis log.
- Waktu memakai `now()` dan zona `Asia/Jakarta`.

## Blade / UI
- POV Pengirim: mobile-first (lebar acuan 390 px), bottom nav 3 menu (Beranda, Tambah +, Riwayat).
- POV Admin: desktop-first, sidebar menu sesuai peran.
- Komponen Blade dipakai ulang: `<x-status-badge>`, `<x-ticket-card>`, `<x-kpi-card>`, `<x-sla-chip>`.
- Form aspirasi: kolom `memo` punya `autofocus` bila datang dari tombol "Buka Form" (`?focus=memo`).
- Semua teks UI dari `lang/id/*.php`.

## Tes
- Pest. Satu file tes per Action/Controller. Nama tes dalam bahasa Indonesia boleh: `it('menolak resolve tanpa bukti')`.
- Factory wajib punya state per status: `->pending()`, `->approved()`, `->resolved()`, dll.
- Sentimen di tes memakai `FakeClassifier`.

## Git
Lihat `docs/agents/git.md`.
