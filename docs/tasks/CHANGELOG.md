# Changelog Agent

| Tanggal | Tugas | Ringkasan | Model |
| --- | --- | --- | --- |
| 2026-11-28 | T-01 | Login memakai username dengan 5 peran Spatie Permission, tampilan login Figma, dan redirect ke `/` atau `/admin` sesuai peran | Gemini 4 Neon |
| 2026-11-28 | T-02 | Tambah 7 migrasi inti, 7 model Eloquent, 7 factory (state per status), serta support class TicketCode dan WorkingDays | Gemini 4 Neon |
| 2026-12-01 | T-03 | Tambah 5 master seeder (Role, Category 6/4/2, SlaPolicy 3/7/14, KpiTarget D-07, Holiday 2026), DemoSeeder deterministik 60 aspirasi, serta MasterSeedersTest dan DemoDataTest | Gemini 4 Neon |
| 2026-12-01 | T-03 | Sinkronisasi SOP terbaru (Nov 2026): selaraskan DECISIONS, PRD, domain, demo-data, BACKLOG (tutup D-15/T-27), target KPI-13 95%, dan 5 label RejectionReason | Gemini 4 Neon |
| 2026-12-02 | T-04 | Tambah layout pengirim (mobile + bottom nav), layout admin (desktop + sidebar per peran PJ/KS), komponen status-badge & ticket-card, paket blade-heroicons, dan LayoutsAndComponentsTest | Gemini 4 Neon |
| 2026-12-02 | T-05 | Implementasi reset password aktivasi (belum_aktif ke menunggu_aktivasi), gerbang login khusus akun aktif (WV-01), dan UI atur ulang sandi sesuai Figma 340:2 | Gemini 4 Neon |
| 2026-12-02 | T-06 | Tambah Manajemen Akun khusus PJ: daftar pengguna + filter/search portabel, impor email CSV, kirim kode aktivasi via Mail, aktivasi satuan & massal, kartu Tingkat aktivasi vs target 75% sesuai Figma 355:2 | Gemini 4 Neon |
| 2026-12-02 | T-07 | Tambah Homepage pengirim mobile-first sesuai Figma 342:2: kartu memo kuning + pin 3D, label Respon 3x24 jam, template memo, riwayat kendala + filter 3 grup status (D-10), dan HomeTest | Gemini 4 Neon |
| 2026-12-02 | T-08 | Tambah Form aspirasi (Figma 343:2), SubmitAspiration, NoProfanity, kompresi gambar ke disk private, AspirationSubmitted + notifikasi terima, serta tes WV-03, WV-04, dan WV-05 | Gemini 4 Neon |
| 2026-12-02 | T-09 | Tambah kontrak SentimentClassifier, DTO SentimentResult, FakeClassifier deterministik, job queue ClassifySentiment (retry 3x + fallback null), dan listener DispatchSentimentClassification | Gemini 4 Neon |
| 2026-12-02 | T-10 | Tambah Riwayat aspirasi + Detail riwayat (Figma 344:2–347:2: timeline aspiration_logs, alasan penolakan, catatan & lightbox bukti penyelesaian), AspirationPolicy, dan AttachmentController signed URL 10 menit | Gemini 4 Neon |
