# Backlog Tugas Agent

Format: `T-xx` · model disarankan · kriteria terima. Kerjakan berurutan per milestone; jangan lompat milestone.

## M0 — Fondasi
- [x] **T-01** · Carbon · Install Breeze (Blade), Spatie Permission, Pest; login pakai `username` bukan email. *Terima:* login 5 peran berhasil dan diarahkan ke `/` atau `/admin` sesuai peran.
- [x] **T-02** · Carbon · Migrasi + model + factory: `categories`, `aspirations`, `aspiration_logs`, `attachments`, `sla_policies`, `kpi_targets`, `holidays`. Support class `TicketCode` (ASP-YYYY-NNNNN) dan `WorkingDays`. *Terima:* `migrate:fresh --seed` sukses, factory punya state per status, tes `WorkingDays` melompati akhir pekan & libur.
- [ ] **T-02b** · Hydrogen · Pasang Laravel Boost (`composer require laravel/boost --dev`, `php artisan boost:install`, pilih Gemini CLI). *Terima:* `/mcp` di Gemini CLI menampilkan `laravel-boost`, dan `PORTAL.md` tidak berubah.
- [x] **T-03** · Neon · Seeder: RoleSeeder, CategorySeeder (kategori per peran), SlaPolicySeeder (3/7/14), KpiTargetSeeder (DECISIONS D-07), HolidaySeeder (2026), DemoSeeder **persis sesuai `docs/agents/demo-data.md`**. *Terima:* `DemoDataTest` lolos dengan semua angka di tabel tersebut.
- [x] **T-04** · Hydrogen · Layout `pengirim` (mobile, bottom nav) dan `admin` (desktop, sidebar menu per peran) + komponen `<x-status-badge>`, `<x-ticket-card>`.

## M1 — Autentikasi & akun
- [x] **T-05** · Neon · Reset password sebagai aktivasi akun: `belum_aktif` → `menunggu_aktivasi` (DECISIONS D-11). *Terima:* hanya akun `aktif` yang bisa login; WV-01 lolos.
- [x] **T-06** · Neon · Manajemen akun (PJ): daftar pengguna, impor email (CSV), kirim kode aktivasi (Mail), tombol **Aktifkan** (satuan & massal), 3 status aktivasi, kartu **Tingkat aktivasi** vs target 75%.

## M2 — POV Pengirim
- [x] **T-07** · Neon · Homepage: header, kartu memo (template, label Respon 3×24 jam), riwayat kendala + filter status, bottom nav.
- [x] **T-08** · Carbon · Form aspirasi + `SubmitAspiration`: kategori tersaring per peran, `?focus=memo` → autofocus, memo 20–2000 karakter + rule `NoProfanity`, unggah ≤ 3 MB ke disk `private`, ticket_code `ASP-YYYY-NNNNN`, event `AspirationSubmitted`. *Terima:* WV-03, WV-04, WV-05 lolos.
- [x] **T-09** · Carbon · Kontrak `SentimentClassifier` (label + urgensi) + `FakeClassifier` + job `ClassifySentiment` (queue) yang mengisi `sentiment` dan `priority_suggested`. Driver IndoBERT via HTTP menyusul (T-20).
- [x] **T-10** · Neon · Riwayat aspirasi + Detail riwayat (timeline dari `aspiration_logs`, alasan penolakan, catatan & bukti penyelesaian). `AttachmentController` + signed URL 10 menit + Policy kepemilikan. Rejected tampil di grup "Selesai" dengan badge "Ditolak" (D-10).

## M3 — POV Admin: alur tiket
- [x] **T-11** · Neon · Beranda admin: ringkasan tugas (cek ulang [PJ], validasi [KS], mendekati/lewat SLA).
- [x] **T-12** · Neon · Antrean aspirasi: tabel, search, filter status·kategori·prioritas, kolom sentimen·prioritas (final/saran)·sisa SLA, urutan default prioritas lalu tertua.
- [x] **T-13** · Carbon · Detail aspirasi + Actions `CorrectSentiment`, `CorrectCategory`, `SetPriority`, `ForwardToPrincipal` (PJ; prioritas final wajib), `ApproveAspiration`, `RejectAspiration` (KS; kode alasan + catatan wajib, surat opsional; hanya jika sudah diteruskan). *Terima:* WV-02, WV-06, WV-07, WV-08 lolos; semua transisi ilegal ditolak.
- [x] **T-14** · Carbon · `RecordFollowUp` dan `ResolveWithEvidence` (bukti wajib), hitung `sla_due_at` dari `sla_policies` + `WorkingDays` (termasuk libur). *Terima:* WV-09 s.d. WV-12 lolos.

## M4 — Dashboard KPI
- [x] **T-15** · Carbon · `KpiFilter` + Query KPI-01 s.d. KPI-04 (Aspirasi masuk). *Terima:* angka cocok dengan `demo-data.md`.
- [x] **T-16** · Carbon · Query KPI-05 s.d. KPI-09 (Sentimen & Penanganan, termasuk rata-rata hari tunggu & respons awal KPI-07 serta backlog per kategori KPI-09 sesuai SOP Tabel 7.4). *Terima:* angka cocok dengan `demo-data.md`.
- [x] **T-17** · Carbon · Query KPI-10 s.d. KPI-13 (Hasil penanganan, termasuk target KPI-11 85% & KPI-13 95% sesuai SOP Tabel 7.4). *Terima:* angka cocok dengan `demo-data.md`.
- [x] **T-18** · Neon · Halaman Dashboard: 4 kelompok A–D, Chart.js sesuai SOP Tabel 7.4 (KPI-03/05/08/13 donat, KPI-06 area, KPI-09 batang bertumpuk per kategori + backlog tertua → Detail aspirasi, KPI-10 funnel, KPI-11 gauge + batang per kategori target 85% + tabel SLA, KPI-12 batang per alasan), klik kategori = filter, tanpa nama pengirim. *Terima:* WV-12, WV-14 lolos.
- [x] **T-19** · Neon · Ekspor PDF (DomPDF) dan CSV (Laravel Excel) sesuai filter aktif.

## M5 — Pengaturan & integrasi
- [x] **T-20** · Carbon · `IndoBertClassifier` sesuai `docs/agents/sentiment-api.md` (label + urgensi, API key, timeout 5 dtk, retry 3×, fallback `null`) + perintah `aspirasi:sentiment-check`. Tes memakai `Http::fake()`.
- [ ] **T-21** · Neon · Pengaturan (KS): kategori per peran, kebijakan SLA, target KPI, daftar hari libur.
- [ ] **T-22** · Neon · Notifikasi (database + email): tiket diterima, ditolak, selesai.

## M6 — Kualitas
- [ ] **T-23** · Neon · Dusk: alur ujung ke ujung jalur ditolak & jalur selesai berbukti (WV-13) + versi browser WV-03, 05, 08, 11. Semua nama tes diawali kode WV (`docs/agents/test-scenarios.md`). *Terima:* `php artisan test --filter=WV` dan `php artisan dusk` hijau.
- [ ] **T-24** · Neon · Review keamanan: policy tiap route, validasi unggahan, rate limit login, lampiran tidak bisa diakses tanpa signed URL, tidak ada data pribadi di log/ekspor.

## Ditunda (menunggu keputusan TERBUKA)
- [ ] **T-25** · Rating kepuasan 1–5 di Detail riwayat + KPI-14 — **menunggu DECISIONS D-08** (SOP Tabel 7.3: cara pengukuran ditetapkan bersama sekolah).
- [ ] **T-26** · Penyesuaian rumus KPI-13 — **menunggu DECISIONS D-09** (saat ini pakai rumus & target 95% SOP Tabel 7.4).
- [x] ~~**T-27** · Ringkasan KPI untuk pengirim (SOP Bab 3)~~ — **ditutup/tidak diperlukan (DECISIONS D-15 SELARAS dengan SOP Nov 2026 Tabel 3.1).**
- [x] **T-28** · Jalur cepat "Catat sebagai Apresiasi" untuk aspirasi `Positif` murni oleh PJ (tanpa validasi KS & tanpa wajib bukti fisik, plus pengecualian di KPI-09/11/13) — **FINAL (DECISIONS D-18)**.
