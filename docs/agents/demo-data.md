# Spesifikasi Data Demo (DemoSeeder) & Nilai KPI yang Diharapkan

Tujuan: angka dashboard saat demo/sidang **selalu sama** dan bisa dicocokkan dengan hitungan manual di laporan.
Aturan: seeder memakai tanggal tetap (bukan `now()`), `mt_srand(2026)`, dan `FakeClassifier`. Tes `tests/Feature/Kpi/DemoDataTest.php` memeriksa semua angka di bawah.

**Periode data:** 1 Juli – 31 Desember 2026 (semester ganjil). **Tanggal "hari ini" demo:** 31 Desember 2026 (`travelTo`).

## Pengguna
- 40 siswa, 12 orang tua, 8 guru (masing-masing mengirim tepat 1 aspirasi) → 60 aspirasi. Semua akun pengirim berstatus `aktif`, ditambah 20 akun `belum_aktif` dan 5 `menunggu_aktivasi` → Tingkat aktivasi 70,6% (60/85), sengaja di bawah target 75%.
- 1 akun PJ (`pj.demo`), 1 akun KS (`ks.demo`). Kata sandi semua akun demo: `password` (hanya lokal).

## Komposisi aspirasi (60)

| Dimensi | Rincian |
| --- | --- |
| Bulan masuk | Jul 6 · Agu 12 · Sep 10 · Okt 12 · Nov 12 · Des 8 |
| Status | Resolved 30 · In Progress 6 · Approved 4 · Pending 12 (8 sudah diteruskan PJ, 4 belum) · Rejected 8 |
| Kategori | Akademik 18 · Fasilitas 20 · Kesiswaan 6 · Lingkungan 6 · Keamanan 5 · Pelayanan 5 |
| Sentimen | Negatif 30 · Netral 20 · Positif 10 |
| Prioritas (56 yang sudah dicek PJ = semua kecuali 4 Pending yang belum diteruskan) | Tinggi 13 · Sedang 27 · Rendah 16 |
| Alasan penolakan (8) | `luar_wewenang` 3 · `duplikat` 3 · `tidak_jelas` 2 |
| Resolved tepat SLA | 24 dari 30 |

Batasan konsistensi: guru hanya kategori Akademik/Fasilitas; orang tua tidak memakai Kesiswaan/Lingkungan; semua Resolved punya bukti; seluruh backlog (22) berasal dari Oktober–Desember, dengan 3 tiket Tinggi sudah lewat SLA agar tanda "Lewat SLA" terlihat.

## Nilai KPI yang diharapkan (filter: seluruh periode, semua kategori)

| KPI | Nilai |
| --- | --- |
| KPI-01 Total aspirasi masuk | 60 |
| KPI-03 Kategori terbanyak | Fasilitas 20 (33,3%) |
| KPI-05 Sentimen | Negatif 50,0% · Netral 33,3% · Positif 16,7% |
| KPI-07 Menunggu verifikasi | 12 (rata-rata respons awal kirim→keputusan KS: 2,31 hari kerja ≤ target 3 hari kerja) |
| KPI-08 Sebaran prioritas | Tinggi 23,2% · Sedang 48,2% · Rendah 28,6% (dari 56) |
| KPI-09 Backlog | 22 (Pending 12 + Approved 4 + In Progress 6) |
| KPI-10 Rasio penyelesaian | 50,0% (30/60) |
| KPI-11 Ketercapaian SLA | 80,0% (24/30) — di bawah target 85% |
| KPI-12 Rasio penolakan | 13,3% (8/60) |
| KPI-13 Selesai berbukti | 100% (30/30) — memenuhi target 95% (SOP Tabel 7.4) |

KPI-02, KPI-04, KPI-06, dan KPI-11 per kategori: nilai dibekukan setelah seeder pertama kali disetujui tim, lalu ditambahkan ke tabel ini dan ke tes.
