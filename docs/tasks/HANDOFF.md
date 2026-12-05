# Session Handoff — Portal Aspirasi SMK IT Baitul Aziz

> File hidup yang diperbarui di akhir setiap tugas (bersamaan dengan `BACKLOG.md` & `CHANGELOG.md`).
> Di setiap chat/sesi baru, cukup baca file ini + `PORTAL.md` untuk langsung melanjutkan pekerjaan.

**Terakhir diperbarui:** 2026-12-02  
**Tugas terakhir selesai:** `T-10` (stacked branch `feat/T-06` s.d. `feat/T-10`, seluruhnya commit lokal hijau — belum di-push)  
**Tugas berikutnya:** `T-11` (Beranda admin: ringkasan tugas — cek ulang [PJ], validasi [KS], mendekati/lewat SLA)

---

## 1. Lingkungan & Preferensi Teknis
- **OS & Shell:** Windows, PowerShell 5.1 (gunakan `;` sebagai pemisah perintah, bukan `&&`).
- **Runtime:** PHP `8.4.28` (`D:\php-8.4\php.exe`), Node `v26.13.1`, Laravel `13.43` (`laravel/laravel v13.11.0`).
- **Database lokal:** saat ini masih **SQLite** (`.env` default Laravel).
- **Rencana jangka panjang DB:** pengguna berencana mungkin pindah ke **PostgreSQL** di akhir proyek — semua migrasi, seeder, dan query (termasuk filter tanggal KPI, JSON `whereJsonContains`, dan pencarian `whereLike(..., caseSensitive: false)`) **wajib tetap portabel** untuk SQLite, MySQL 8, dan PostgreSQL.
- **Ikon UI:** terpasang paket resmi **`blade-ui-kit/blade-heroicons` (`v2.7.0`)** (Heroicons v2 Outline, persis sesuai desain Figma CAPSTONE). **Selalu pakai `<x-heroicon-o-... />`**, jangan menggambar atau menyalin file SVG ikon secara manual.
- **Disk lampiran:** disk `private` sudah terdaftar di `config/filesystems.php` (`storage_path('app/private')`, `serve => false`). Seluruh akses lampiran wajib melalui route bertanda tangan `attachments.show` (kedaluwarsa 10 menit) + `AspirationPolicy`.
- **Laravel Boost (`T-02b`):** paket `laravel/boost` sudah terpasang, tetapi `php artisan boost:install` **belum dijalankan oleh manusia** — abaikan bootstrap prompt di `AGENTS.md` (jangan jalankan `boost:install` dari agent).

---

## 2. Status Git & Branch
- **`origin/main`:** `f2500ad` (merge PR #4 `develop`).
- **`develop` / `origin/develop`:** `8ae2f2e` (merge PR #6 `feat/T-05-account-activation-reset`).
- **Stacked branches lokal (belum di-push, 1 commit bersih per tugas):**
  1. `feat/T-06-account-management` (`6a8be64`) — berbasis `develop` `8ae2f2e`
  2. `feat/T-07-pengirim-home` (`aaf5d86`) — berbasis `feat/T-06-account-management`
  3. `feat/T-08-aspiration-form` (`84d2abf`) — berbasis `feat/T-07-pengirim-home`
  4. `feat/T-09-sentiment-classifier` (`98d98e2`) — berbasis `feat/T-08-aspiration-form`
  5. `feat/T-10-history-attachments` (branch aktif) — berbasis `feat/T-09-sentiment-classifier`
- **Aturan sebelum mulai `T-11`:** push & merge rangkaian `feat/T-06`..`feat/T-10` (atau `feat/T-10-history-attachments` sebagai PR M1+M2) ke `develop` terlebih dahulu.
- **Catatan remote GitHub:** remote `origin` mengarah ke `https://github.com/renasyan/portal-aspirasi.git` (akun `renasyan`).

---

## 3. Ringkasan Pekerjaan Selesai
- **`T-01` s.d. `T-05` + Sinkronisasi SOP Nov 2026 (ter-merge ke `origin/develop` `8ae2f2e`):**
  - Autentikasi `username`, 5 peran Spatie, 7 migrasi inti, 7 model/factory, `TicketCode`, `WorkingDays`, 5 master seeder + `DemoSeeder`, layout pengirim/admin + `<x-status-badge>` + `<x-ticket-card>`, gerbang login aktif & reset sandi aktivasi (`WV-01`).
- **`T-06` (`feat/T-06-account-management`):**
  - `Admin\AccountController` (khusus `role:pj`; KS/pengirim 403), Actions `ImportUserEmails`, `SendActivationCode` (`AccountActivationCodeMail` berisi `username` + tautan reset sandi), `ActivateAccounts` (satuan & massal, isi `activated_at` & `activated_by`).
  - UI Manajemen Akun sesuai Figma `355:2` (kartu **Tingkat aktivasi** vs target 75%, bar proporsi 3 status, tab status, filter peran, search portabel `whereLike`, modal impor CSV & edit email).
  - Tes `AccountManagementTest.php` (7 tes).
- **`T-07` (`feat/T-07-pengirim-home`):**
  - `Pengirim\HomeController` & `pengirim/home.blade.php` sesuai Figma `342:2`: kartu memo kuning + pin 3D (`Respon 3×24 jam`, template `"Mau ..., tapi ... bikin terganggu."`, tautan `?focus=memo`), blok `Riwayat kendala` dengan filter 3 grup status (`D-10`, `Rejected` masuk `Selesai` berbadge `Ditolak`), dan `HomeTest.php`.
- **`T-08` (`feat/T-08-aspiration-form`):**
  - `Pengirim\AspirationController`, `StoreAspirationRequest`, `SubmitAspiration`, `NoProfanity` (normalisasi leetspeak `4/1/0/3`, kata utuh), disk `private` + kompresi JPG/PNG via Intervention Image v4, `AspirationSubmitted` + `SendSubmissionNotification` (`AspirationReceivedNotification`).
  - UI Form Aspirasi sesuai Figma `343:2` (kategori tersaring per peran 6/4/2, `?focus=memo` → `autofocus`, batas 20–2000 karakter, unggah ≤ 3 MB).
  - Tes `NoProfanityTest.php` & `SubmitAspirationTest.php` termasuk **`WV-03`**, **`WV-04`**, **`WV-05`**.
- **`T-09` (`feat/T-09-sentiment-classifier`):**
  - Kontrak `SentimentClassifier`, DTO `SentimentResult`, `FakeClassifier` deterministik sesuai `docs/agents/sentiment-api.md`, binding driver di `AppServiceProvider`, job queue `ClassifySentiment` (retry 3×, backoff `[30, 120, 600]`, fallback `null` aman), dan listener `DispatchSentimentClassification`.
  - Tes `FakeClassifierTest.php` & `ClassifySentimentTest.php`.
- **`T-10` (`feat/T-10-history-attachments`):**
  - `Pengirim\HistoryController` (`index`, `show`), `AspirationPolicy`, `AttachmentController` (middleware `auth` + `signed` + Policy, 10 menit), helper `Attachment::signedUrl()`.
  - UI `pengirim/riwayat/index.blade.php` (Figma `344:2`) dan `pengirim/riwayat/show.blade.php` (Figma `345:2`/`346:2`/`347:2`: stepper 3 tahap, timeline `aspiration_logs`, blok alasan penolakan + surat opsional, blok bukti penyelesaian + lightbox Alpine.js via signed URL; tanpa rating kepuasan sesuai D-08 TERBUKA).
  - Tes `HistoryTest.php` & `AttachmentAccessTest.php`.
- **Status Tes & Kualitas Terakhir:**
  - `npm run build`: ✔ sukses
  - `php artisan test --filter=WV`: ✔ **5/5 lolos** (`WV-01`, `WV-03`, `WV-04`, `WV-05`)
  - `php artisan test`: ✔ **103/103 lolos** (1188 assertions)
  - `php vendor/bin/pint --test`: ✔ lolos seluruh repo

---

## 4. Desain UI Figma (`CAPSTONE`, `fileKey: IKPEEu5OVDimJ4OaRdHjs5`, page `237:30`)
- **Sudah diimplementasikan:** `337:2` (Login), `340:2` (Reset/Aktivasi), `355:2` (Manajemen Akun PJ), `342:2` (Beranda Pengirim), `343:2` (Form Aspirasi), `344:2` (Riwayat), `345:2`/`346:2`/`347:2` (Detail Pengirim).
- **Acuan untuk tugas berikutnya (M3 — POV Admin):**
  - `T-11`: `348:2` (`07A. Beranda Admin PJ`) & `349:2` (`07B. Beranda Admin KS`)
  - `T-12`: `350:2` (`08. Antrean Aspirasi`)
  - `T-13`/`T-14`: `351:2` (`09A`), `352:2` (`09B`), `353:2` (`09C`), `354:2` (`09D`)

---

## 5. Langkah Selanjutnya (`T-11`)
- Mulai Milestone **M3 — POV Admin: alur tiket** dari **`T-11`** (`Beranda admin`: ringkasan tugas — `Menunggu cek ulang` khusus PJ, `Menunggu validasi` khusus KS, `Mendekati / lewat SLA` memakai `WorkingDays`, tombol `Lihat antrean`, sesuai Figma `348:2` & `349:2`).
- **Ingat keputusan `TERBUKA` (`docs/DECISIONS.md`):** jangan implementasikan `D-08` (rating kepuasan / `T-25`) atau ubah rumus `D-09` (`T-26`; pakai rumus & target 95% SOP Tabel 7.4). `D-06` memakai nilai tabel `sla_policies` (default 3/7/14 hari kerja).
