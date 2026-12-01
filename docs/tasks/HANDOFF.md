# Session Handoff — Portal Aspirasi SMK IT Baitul Aziz

> File hidup yang diperbarui di akhir setiap tugas (bersamaan dengan `BACKLOG.md` & `CHANGELOG.md`).
> Di setiap chat/sesi baru, cukup baca file ini + `PORTAL.md` untuk langsung melanjutkan pekerjaan.

**Terakhir diperbarui:** 2026-12-01  
**Tugas terakhir selesai:** `T-03` (ter-merge ke `origin/develop` `5d1ff0a`) + sinkronisasi SOP Nov 2026 di branch `fix/T-03-sync-sop-terbaru`  
**Tugas berikutnya:** `T-04` (Layout `pengirim` mobile + bottom nav dan `admin` desktop + sidebar menu per peran + komponen `<x-status-badge>`, `<x-ticket-card>`)

---

## 1. Lingkungan & Preferensi Teknis
- **OS & Shell:** Windows, PowerShell 5.1 (gunakan `;` sebagai pemisah perintah, bukan `&&`).
- **Runtime:** PHP `8.4.28` (`D:\php-8.4\php.exe`), Node `v26.13.1`, Laravel `13.43` (`laravel/laravel v13.11.0`).
- **Database lokal:** saat ini masih **SQLite** (`.env` default Laravel).
- **Rencana jangka panjang DB:** pengguna berencana mungkin pindah ke **PostgreSQL** di akhir proyek — semua migrasi, seeder, dan query (termasuk filter tanggal KPI, JSON `whereJsonContains`, dan pencarian `whereLike(..., caseSensitive: false)`) **wajib tetap portabel** untuk SQLite, MySQL 8, dan PostgreSQL.
- **Laravel Boost (`T-02b`):** paket `laravel/boost` sudah terpasang, tetapi `php artisan boost:install` **belum dijalankan oleh manusia** — abaikan bootstrap prompt di `AGENTS.md` (jangan jalankan `boost:install` dari agent).

---

## 2. Status Git & Branch
- **`origin/main`:** `8aecc91` (merge PR #1 `feat/T-01-auth-username-roles`).
- **`origin/develop`:** `5d1ff0a` (merge PR #3 `feat/T-03-seeders-demo-data`).
- **Branch lokal aktif:** `fix/T-03-sync-sop-terbaru` (dibuat dari `origin/develop` `5d1ff0a`; sinkronisasi SOP Nov 2026 siap commit/PR).
- **Aturan sebelum mulai `T-04`:** pastikan `fix/T-03-sync-sop-terbaru` di-commit/merge ke `develop` (atau buat `feat/T-04-...` di atasnya) setelah disetujui.
- **Catatan remote GitHub:** remote `origin` mengarah ke `https://github.com/renasyan/portal-aspirasi.git` (bila bentrok akun Windows Credential Manager, pengguna menggunakan akun `renasyan`, bukan `renasyach`).

---

## 3. Ringkasan Pekerjaan Selesai
- **`T-01` (selesai & ter-merge):**
  - Migrasi tambahan pada `users` (`username` unik, `class_name`, `activation_status`, `activated_at`, `activated_by`).
  - `User` memakai `HasRoles` (Spatie) + `primaryRole()` & `homeRoute()` berbasis `App\Enums\Role`; middleware alias `role`, `permission`, `role_or_permission` aktif di `bootstrap/app.php`.
  - Login memakai `username` (bukan `email`), redirect `/` (`pengirim.home`, `siswa|ortu|guru`) vs `/admin` (`admin.beranda`, `pj|ks`), pendaftaran publik `/register` dinonaktifkan.
  - UI halaman login (`resources/views/auth/login.blade.php` + `resources/views/layouts/auth.blade.php` + `app/View/Components/AuthLayout.php` + 7 SVG lokal di `public/images/auth/`) sudah diimplementasikan sesuai Figma `CAPSTONE` (`fileKey: IKPEEu5OVDimJ4OaRdHjs5`, node `337:2`).
- **`T-02` (selesai & ter-merge ke `origin/develop` `b90e70c`):**
  - 7 migrasi inti ramah SQLite/MySQL/PostgreSQL: `categories`, `aspirations`, `aspiration_logs`, `attachments`, `sla_policies`, `kpi_targets`, `holidays`.
  - 7 model Eloquent dengan cast Enum & relasi lengkap (`Category`, `Aspiration`, `AspirationLog`, `Attachment`, `SlaPolicy`, `KpiTarget`, `Holiday` + relasi di `User`).
  - 7 factory (termasuk seluruh state status `AspirationFactory`) + support classes `App\Support\TicketCode` (`ASP-YYYY-NNNNN`, `lockForUpdate`) dan `App\Support\WorkingDays` (Senin–Jumat minus `holidays`, zona `Asia/Jakarta`).
- **`T-03` + Sinkronisasi SOP Nov 2026 (selesai di `fix/T-03-sync-sop-terbaru` berbasis `develop` `5d1ff0a`):**
  - 5 master seeder idempoten: `RoleSeeder` (5 peran), `CategorySeeder` (6 kategori dengan pemetaan peran 6/4/2), `SlaPolicySeeder` (Tinggi 3 / Sedang 7 / Rendah 14 hari kerja), `KpiTargetSeeder` (13 KPI dashboard sesuai SOP Tabel 7.4 & D-07: `KPI-07` = 3 hari kerja, `KPI-11` = 85%, **`KPI-13` = 95%**, 10 lainnya `null`), dan `HolidaySeeder` (25 libur nasional & cuti bersama 2026 SKB 3 Menteri).
  - `RejectionReason::label()` diselaraskan dengan 5 alasan resmi SOP Subbab 4.3 Tabel 4.2 (`Tidak relevan`, `Uraian tidak jelas`, `Tidak pantas atau spam`, `Duplikat`, `Di luar wewenang sekolah`).
  - `docs/DECISIONS.md`, `docs/PRD.md`, `docs/agents/domain.md`, `docs/agents/demo-data.md`, dan `docs/tasks/BACKLOG.md` diselaraskan dengan SOP Nov 2026 (`D-05`, `D-07`, `D-11`, `D-12`, `D-14`, `D-15` kini `SELARAS`; `T-27` ditutup; tampilan grafik 13 KPI mengikuti SOP Tabel 7.4).
  - `DemoSeeder` deterministik (`mt_srand(2026)`, periode tetap 1 Jul–31 Des 2026, zona `Asia/Jakarta`, tanpa `now()`): 2 admin (`pj.demo`, `ks.demo`, sandi `password`), 85 pengirim (60 aktif: 40 siswa, 12 ortu, 8 guru + 20 `belum_aktif` + 5 `menunggu_aktivasi` → aktivasi 70,6%), 60 aspirasi `ASP-2026-00001`..`00060` lengkap dengan `aspiration_logs` dan metadata `attachments` bukti penyelesaian (disk `private`).
  - `DatabaseSeeder` menjalankan 5 master seeder selalu dan `DemoSeeder` di lingkungan `local`/`testing`.
  - Catatan integrasi ke depan (`T-09`): `DemoSeeder::classifyMemo()` memakai aturan kata kunci yang identik dengan spesifikasi `FakeClassifier` (`docs/agents/sentiment-api.md`); saat `FakeClassifier` dibuat di `T-09`, `DemoSeeder` dapat langsung mendelegasikan ke kelas tersebut tanpa mengubah angka demo.
- **Status Tes & Kualitas Terakhir:**
  - `php artisan migrate:fresh --seed`: ✔ sukses
  - `php artisan test`: ✔ **62/62 lolos** (844 assertions, termasuk `MasterSeedersTest` & `DemoDataTest`)
  - `php vendor/bin/pint --test`: ✔ lolos seluruh repo

---

## 4. Desain UI Figma
- **File Figma:** `CAPSTONE` (`fileKey: IKPEEu5OVDimJ4OaRdHjs5`).
- **Sudah diimplementasikan:** node `337:2` (Halaman Login).
- **Perlu diinspeksi di `T-04`:** layout `pengirim` (mobile-first 390px + bottom nav 3 menu: Beranda, Tambah +, Riwayat), layout `admin` (desktop-first + sidebar menu per peran PJ vs KS), serta komponen `<x-status-badge>` dan `<x-ticket-card>`. Gunakan Figma MCP (`get_metadata` / `get_design_context` dengan skill `figma-design-to-code` lebih dulu bila mengambil desain dari Figma).

---

## 5. Langkah Selanjutnya (`T-04`)
- Buat **rencana implementasi (Plan)** terlebih dahulu (tanpa menulis kode, akhiri dengan *"Rencana disetujui?"*) untuk **`T-04`**:
  - Layout `pengirim` (`resources/views/layouts/pengirim.blade.php` — mobile-first, bottom nav 3 menu) dan layout `admin` (`resources/views/layouts/admin.blade.php` — desktop-first, sidebar menu sesuai peran PJ vs KS: `Manajemen akun` hanya PJ, `Pengaturan` hanya KS).
  - Komponen Blade reusable `<x-status-badge>` (label operasional SOP 7.1 seragam per `AspirationStatus::label()`, D-10) dan `<x-ticket-card>`.
  - Teks UI di `lang/id/` + Pest Feature test untuk render layout per peran & komponen.
- **Ingat keputusan `TERBUKA` (`docs/DECISIONS.md`):** jangan implementasikan `D-08` (rating kepuasan / `T-25`) atau ubah rumus `D-09` (`T-26`; pakai rumus & target 95% SOP Tabel 7.4). Catatan: `D-15` (`T-27`) sudah **SELARAS/ditutup** berdasarkan SOP Nov 2026 Tabel 3.1 (pengirim tidak memiliki halaman KPI), dan `D-06` tetap memakai default sementara 3/7/14 hari kerja sampai ditetapkan sekolah.
