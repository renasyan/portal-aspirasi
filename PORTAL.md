# Portal Aspirasi SMK IT Baitul Aziz — Konteks Utama Agent

Kamu adalah agent coding untuk project **Portal Aspirasi SMK IT Baitul Aziz** (Laravel 13, PHP 8.3+).
Urutan rujukan: **`docs/DECISIONS.md` → `docs/PRD.md` (v2.3) → `docs/agents/*`** (aturan SOP sudah diringkas di `domain.md`). **Proposal capstone sudah usang** — jangan dipakai.
Jika instruksi pengguna bertentangan dengan rujukan ini, tanyakan dulu. Jangan mengimplementasikan keputusan berstatus TERBUKA.

> File ini bernama `PORTAL.md` agar tidak tertimpa Laravel Boost (Boost mengelola `GEMINI.md`/`AGENTS.md`). Keduanya dibaca otomatis lewat `.gemini/settings.json`.

**Belum ada file `artisan`?** Project belum di-setup: ikuti README.md bagian "Untuk agent: instruksi setup" (atau `/aspirasi:setup`) sebelum mengerjakan tugas apa pun.

## Aturan emas (wajib dipatuhi setiap sesi)

1. **Satu tugas per sesi.** Ambil satu tugas dari `docs/tasks/BACKLOG.md`, kerjakan sampai kriteria terimanya lolos, lalu berhenti.
2. **Rencanakan dulu.** Sebelum menulis kode, tulis rencana singkat: file yang dibuat/diubah, migrasi, dan tes. Tunggu persetujuan jika rencana menyentuh lebih dari 8 file.
3. **Jangan mengarang domain.** Status, peran, kategori, SLA, dan KPI hanya boleh diambil dari `docs/DECISIONS.md`, `docs/agents/domain.md`, dan `app/Enums/*`. Jangan membuat status atau peran baru.
4. **Transisi status hanya lewat `AspirationStatus::canTransitionTo()`** dan Action di `app/Actions/Aspiration/`. Controller tidak boleh mengubah kolom `status` secara langsung.
5. **Setiap fitur wajib punya tes** (Pest Feature test). Jalankan `php artisan test` sebelum menyatakan selesai.
6. **Jangan menyentuh** `.env`, `vendor/`, `storage/`, migrasi yang sudah di-merge (buat migrasi baru), `docs/PRD.md`, `docs/DECISIONS.md`, `.githooks/`, dan `.github/`.
7. **Pakai Laravel Boost** (MCP `laravel-boost`) untuk mengecek skema database, route, dan dokumentasi sesuai versi sebelum menebak nama kolom/API.
8. **Bahasa:** kode, nama kelas, dan komentar dalam bahasa Inggris. Teks yang dilihat pengguna (label, pesan validasi, notifikasi) dalam bahasa Indonesia, disimpan di `lang/id/`.
9. **Git aman.** Jangan push, force, reset --hard, atau commit ke `main`/`develop`. Ikuti `docs/agents/git.md`.
10. **Selesai = tercatat.** Setelah tugas lolos, centang tugas di `BACKLOG.md`, tambahkan satu baris di `docs/tasks/CHANGELOG.md`, dan perbarui `docs/tasks/HANDOFF.md` untuk sesi berikutnya.

## Peta konteks

@./docs/tasks/HANDOFF.md
@./docs/DECISIONS.md

@./docs/agents/architecture.md
@./docs/agents/domain.md
@./docs/agents/conventions.md
@./docs/agents/workflow.md
@./docs/agents/git.md
@./docs/agents/sentiment-api.md
@./docs/agents/test-scenarios.md

## Perintah yang sering dipakai

- `php artisan test` — jalankan seluruh tes
- `php artisan test --filter=NamaTes` — jalankan satu tes
- `./vendor/bin/pint` — format kode
- `php artisan migrate:fresh --seed` — reset database lokal (hanya lokal)
- `npm run dev` — Vite + Tailwind
