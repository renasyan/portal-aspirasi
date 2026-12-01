# Session Handoff — Portal Aspirasi SMK IT Baitul Aziz

> File hidup yang diperbarui di akhir setiap tugas (bersamaan dengan `BACKLOG.md` & `CHANGELOG.md`).
> Di setiap chat/sesi baru, cukup baca file ini + `PORTAL.md` untuk langsung melanjutkan pekerjaan.

**Terakhir diperbarui:** 2026-12-01  
**Tugas terakhir selesai:** `T-02` (commit lokal `08c8fe7` di branch `feat/T-02-schema-models-support`)  
**Tugas berikutnya:** `T-03` (Seeder + `DemoDataTest` sesuai `docs/agents/demo-data.md`)

---

## 1. Lingkungan & Preferensi Teknis
- **OS & Shell:** Windows, PowerShell 5.1 (gunakan `;` sebagai pemisah perintah, bukan `&&`).
- **Runtime:** PHP `8.4.28` (`D:\php-8.4\php.exe`), Node `v26.13.1`, Laravel `13.43` (`laravel/laravel v13.11.0`).
- **Database lokal:** saat ini masih **SQLite** (`.env` default Laravel).
- **Rencana jangka panjang DB:** pengguna berencana mungkin pindah ke **PostgreSQL** di akhir proyek — semua migrasi, seeder, dan query (termasuk filter tanggal KPI, JSON `whereJsonContains`, dan pencarian `whereLike(..., caseSensitive: false)`) **wajib tetap portabel** untuk SQLite, MySQL 8, dan PostgreSQL.
- **Laravel Boost (`T-02b`):** paket `laravel/boost` sudah terpasang, tetapi `php artisan boost:install` **belum dijalankan oleh manusia** — abaikan bootstrap prompt di `AGENTS.md` (jangan jalankan `boost:install` dari agent).

---

## 2. Status Git & Branch
- **`origin/main`:** `8aecc91` (berisi merge PR #1 `feat/T-01-auth-username-roles`).
- **`origin/develop`:** masih di `099d526` (`T-00`) — PR #1 sebelumnya ter-merge ke `main`.
- **Branch lokal aktif:** `feat/T-02-schema-models-support` (`08c8fe7`, ahead 1 dari `origin/main`, belum di-push/merge).
- **Aturan sebelum mulai `T-03`:** cek `git branch -a -v` dan `git fetch --all --prune` dulu untuk melihat apakah `T-02` sudah di-merge ke `main`/`develop` sebelum membuat branch `feat/T-03-...`.
- **Catatan remote GitHub:** remote `origin` mengarah ke `https://github.com/renasyan/portal-aspirasi.git` (bila bentrok akun Windows Credential Manager, pengguna menggunakan akun `renasyan`, bukan `renasyach`).

---

## 3. Ringkasan Pekerjaan Selesai
- **`T-01` (selesai & ter-merge di `origin/main`):**
  - Migrasi tambahan pada `users` (`username` unik, `class_name`, `activation_status`, `activated_at`, `activated_by`).
  - `User` memakai `HasRoles` (Spatie) + `primaryRole()` & `homeRoute()` berbasis `App\Enums\Role`; middleware alias `role`, `permission`, `role_or_permission` aktif di `bootstrap/app.php`.
  - Login memakai `username` (bukan `email`), redirect `/` (`pengirim.home`, `siswa|ortu|guru`) vs `/admin` (`admin.beranda`, `pj|ks`), pendaftaran publik `/register` dinonaktifkan.
  - UI halaman login (`resources/views/auth/login.blade.php` + `resources/views/layouts/auth.blade.php` + `app/View/Components/AuthLayout.php` + 7 SVG lokal di `public/images/auth/`) sudah diimplementasikan sesuai Figma `CAPSTONE` (`fileKey: IKPEEu5OVDimJ4OaRdHjs5`, node `337:2`), lengkap dengan dropdown peran Alpine.js (`Siswa` `001` / `Orang Tua` `002` / `Guru` NIP / `Petugas`) dan terjemahan `lang/id/auth.php`.
- **`T-02` (selesai & ter-commit di `feat/T-02-schema-models-support`):**
  - 7 migrasi inti ramah SQLite/MySQL/PostgreSQL: `categories`, `aspirations`, `aspiration_logs`, `attachments`, `sla_policies`, `kpi_targets`, `holidays`.
  - 7 model Eloquent dengan cast Enum & relasi lengkap (`Category`, `Aspiration`, `AspirationLog`, `Attachment`, `SlaPolicy`, `KpiTarget`, `Holiday` + relasi di `User`).
  - 7 factory (termasuk seluruh state status `AspirationFactory`: `pending`, `forwarded`, `approved`, `inProgress`, `resolved`, `rejected`, `withResolutionEvidence`).
  - Support classes `App\Support\TicketCode` (`ASP-YYYY-NNNNN`, `lockForUpdate`) dan `App\Support\WorkingDays` (Senin–Jumat minus `holidays`, zona `Asia/Jakarta`).
- **Status Tes & Kualitas Terakhir:**
  - `php artisan migrate:fresh --seed`: ✔ sukses
  - `php artisan test`: ✔ **49/49 lolos** (185 assertions)
  - `php vendor/bin/pint --test`: ✔ lolos seluruh repo (`tests/Pest.php` sudah dirapikan agar CI hijau)

---

## 4. Desain UI Figma
- **File Figma:** `CAPSTONE` (`fileKey: IKPEEu5OVDimJ4OaRdHjs5`).
- **Sudah diimplementasikan:** node `337:2` (Halaman Login).
- **Belum diinspeksi:** layar-layar lain (Homepage pengirim, Form aspirasi, Riwayat, Admin, Dashboard KPI, dll.) — baru dibutuhkan mulai **`T-04`** (layout `pengirim` & `admin` + komponen) dan fitur UI berikutnya.

---

## 5. Langkah Selanjutnya (`T-03`)
- Buat **rencana implementasi (Plan)** terlebih dahulu (tanpa menulis kode, akhiri dengan *"Rencana disetujui?"*) untuk **`T-03`**:
  - `RoleSeeder`, `CategorySeeder` (kategori per peran 6/4/2), `SlaPolicySeeder` (3/7/14), `KpiTargetSeeder` (`DECISIONS D-07`), `HolidaySeeder` (2026), dan `DemoSeeder` persis sesuai `docs/agents/demo-data.md` (`mt_srand(2026)`, tanggal tetap 1 Jul–31 Des 2026, `travelTo` 31 Des 2026).
  - Tes `tests/Feature/Kpi/DemoDataTest.php` memverifikasi seluruh angka komposisi & KPI di `docs/agents/demo-data.md`.
- **Ingat keputusan `TERBUKA` (`docs/DECISIONS.md`):** jangan implementasikan `D-08` (rating kepuasan / `T-25`), `D-09` (ubah rumus KPI-13 / `T-26`), atau `D-15` (KPI pengirim / `T-27`).
