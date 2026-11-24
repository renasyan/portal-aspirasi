# Aturan Domain (ringkasan SOP revisi + PRD v2.3 + docs/DECISIONS.md)

Proposal capstone sudah usang; jangan dipakai. Nomor "SOP no. x" merujuk tabel prosedur mutu baku SOP Bab 6.

## Peran

| Role (Spatie) | POV | Username | Catatan |
| --- | --- | --- | --- |
| `siswa` | Pengirim | `001` + NISN | 6 kategori |
| `ortu` | Pengirim | `002` + NISN siswa | 4 kategori |
| `guru` | Pengirim | NIP | 2 kategori |
| `pj` | Admin | kredensial admin | Unit Penanggung Jawab |
| `ks` | Admin | kredensial kepsek | Kepala Sekolah |

Setelah login: `siswa|ortu|guru` → `/` (Homepage). `pj|ks` → `/admin` (Beranda admin). Pengirim **tidak** punya halaman KPI (D-15 TERBUKA).

## Aktivasi akun (SOP no. 1–4, D-11) — `app/Enums/ActivationStatus.php`

1. PJ mendata/impor email pengguna → status `belum_aktif`.
2. PJ menekan "Kirim kode aktivasi" → email berisi kode akun (001+NISN / 002+NISN / NIP) + tautan reset password.
3. Pengguna mengatur kata sandi → `menunggu_aktivasi`.
4. PJ menekan "Aktifkan" (bisa massal) → `aktif`. Hanya `aktif` yang bisa login; lainnya mendapat pesan "Akun sedang diproses sekolah".
5. Manajemen akun menampilkan **Tingkat aktivasi** = akun aktif ÷ seluruh akun pengirim × 100% (target SOP ≥ 75% per semester).

## Kategori per peran (dikelola KS di Pengaturan, seed awal)

- **Siswa:** Akademik dan Pembelajaran · Fasilitas dan Infrastruktur · Kesiswaan dan Kedisiplinan · Lingkungan dan Kebersihan · Keamanan dan Kenyamanan · Pelayanan dan Informasi Sekolah
- **Orang tua:** Akademik dan Pembelajaran · Fasilitas dan Infrastruktur · Keamanan dan Kenyamanan · Pelayanan dan Informasi Sekolah
- **Guru:** Akademik dan Pembelajaran · Fasilitas dan Infrastruktur

## Status tiket (state machine) — sumber: `app/Enums/AspirationStatus.php`

```
[kirim] → Pending ─(sistem: sentimen + saran urgensi)─> Pending (sentiment, priority_suggested)
Pending ──(PJ: koreksi sentimen/kategori, tetapkan prioritas, Teruskan ke Kepsek)──> Pending (forwarded_at terisi)
Pending ──(KS: Setujui)──> Approved      (SLA mulai dihitung → sla_due_at)
Pending ──(KS: Tolak + kode alasan + catatan wajib, surat opsional)──> Rejected  [akhir]
Approved ──(PJ: Catatan tindak lanjut)──> InProgress
InProgress ──(PJ: Unggah bukti & selesai, bukti wajib)──> Resolved  [akhir]
```

- KS hanya boleh Setujui/Tolak jika `forwarded_at` terisi.
- **Urgensi (D-12):** layanan sentimen mengisi `priority_suggested`. PJ wajib mengonfirmasi/mengubah menjadi `priority` sebelum meneruskan. SLA hanya memakai `priority`.
- **Koreksi oleh PJ (D-13):** label sentimen → `sentiment_corrected` (asli tetap disimpan); kategori boleh diganti ke kategori yang berlaku untuk peran pengirim, nilai lama dicatat di log.
- **Penolakan (D-14):** `rejection_reason` (enum `RejectionReason`) + `rejection_note` wajib; lampiran `rejection_letter` opsional. Alasan dan catatan tampil di Detail riwayat pengirim.
- `Resolved` **tidak boleh** tanpa minimal satu attachment `evidence_resolution`.
- Setiap transisi wajib membuat baris `aspiration_logs`.

Label status (SOP 7.1) **sama** di pengirim dan admin: Diterima (Pending) · Disetujui (Approved) · Ditolak (Rejected) · Sedang Diproses (InProgress) · Selesai Dieksekusi (Resolved).
Grup filter di POV Pengirim (PRD, D-10): `Menunggu` = Pending · `Diproses` = Approved + InProgress · `Selesai` = Resolved + Rejected.
Istilah KPI: `Menunggu Verifikasi` = Pending · `Sedang Ditindaklanjuti` = Approved + InProgress.

## SLA

- Respons awal: PJ teruskan ≤ 1 hari kerja, KS putuskan ≤ 2 hari kerja (total ≤ 3×24 jam kerja).
- Penyelesaian per prioritas: **angka belum ditetapkan SOP/PRD (D-06 TERBUKA)**. Nilai awal seeder Tinggi 3, Sedang 7, Rendah 14 hari kerja sejak `Approved`, selalu dibaca dari tabel `sla_policies` (diubah KS), jangan di-hardcode.
- Antrean admin diurutkan: prioritas (final, atau saran jika belum dicek) lalu tiket tertua (SOP no. 7).
- "Mendekati SLA" = sisa ≤ 1 hari kerja. Hari kerja = Senin–Jumat (libur nasional: tabel opsional, tugas lanjutan).

## Kode tiket

Format `ASP-{tahun}-{urut 5 digit}`, contoh `ASP-2026-00042`. Nomor urut reset tiap tahun, dibuat di dalam transaksi dengan `lockForUpdate` agar tidak dobel.

## Hari kerja & libur

Hari kerja = Senin–Jumat dikurangi tanggal di tabel `holidays` (libur nasional & cuti bersama dari SKB 3 Menteri, plus libur sekolah). Diisi KS/PJ lewat seeder atau Pengaturan. Semua perhitungan SLA memakai `App\Support\WorkingDays`.

## Berkas & privasi

- JPG/PNG/PDF, maks. 3 MB, foto dikompres di server (Intervention Image). Bukti pengirim opsional; bukti penyelesaian wajib.
- Semua lampiran disimpan di disk **`private`** (`storage/app/private/aspirasi/{tahun}/{ticket}`), **tidak** di `public`.
- Akses lampiran hanya lewat route ber-Policy yang menghasilkan **signed URL** berlaku 10 menit. Pengirim hanya bisa membuka lampiran tiketnya sendiri.
- Nama file diganti UUID; nama asli disimpan di kolom `original_name`.
- Dashboard dan ekspor tidak menampilkan nama/username pengirim (WV-14).

## Filter memo

- Panjang memo 20–2000 karakter (`config/aspirasi.php`, D-16).
- Kata tidak pantas dicek terhadap `resources/data/kata-terlarang.txt` (satu kata/frasa per baris, huruf kecil). Pencocokan per kata utuh, tidak peka huruf besar, abaikan angka pengganti huruf sederhana (`4`→`a`, `1`→`i`, `0`→`o`, `3`→`e`).
- Jika terdeteksi: tolak pengiriman dengan pesan sopan, jangan menampilkan kata yang terdeteksi.

## KPI Dashboard (13 KPI)

| Kode | Nama | Rumus | CIPO | PDCA |
| --- | --- | --- | --- | --- |
| KPI-01 | Total aspirasi masuk | count(aspirasi dalam periode) | Input | Plan |
| KPI-02 | Tren aspirasi masuk | count per jam/hari/minggu/bulan + rata-rata bergerak | Input | Plan |
| KPI-03 | Aspirasi per kategori | count & % per kategori (klik = filter seluruh dashboard) | Input | Plan |
| KPI-04 | Pola waktu pengiriman | count per hari × jam (heatmap) | Input | Do |
| KPI-05 | Jumlah sentimen | count & % Positif/Netral/Negatif | Context | Check |
| KPI-06 | Tren sentimen negatif | count Negatif per satuan waktu | Context | Act |
| KPI-07 | Menunggu verifikasi | count Pending + rata-rata hari kerja kirim→keputusan KS (target ≤ 3, SOP KPI-02) | Process | Do |
| KPI-08 | Sebaran prioritas | count & % Tinggi/Sedang/Rendah | Process | Do |
| KPI-09 | Backlog | count Pending + Approved + InProgress; daftar tertua → Detail aspirasi | Process | Do/Act |
| KPI-10 | Rasio penyelesaian | Resolved ÷ masuk × 100%, + funnel per tahap status | Output | Check |
| KPI-11 | Ketercapaian SLA | Resolved ≤ sla_due_at ÷ Resolved × 100%, total & per kategori, + daftar tidak tepat SLA (target ≥ 85%, SOP KPI-03) | Output | Check/Act |
| KPI-12 | Rasio penolakan | Rejected ÷ masuk × 100%, + jumlah per `RejectionReason` | Output | Check |
| KPI-13 | Selesai berbukti | Resolved dengan bukti ÷ Resolved × 100% | Output | Act |

Semua KPI memakai `KpiFilter` (periode, kategori). Target diambil dari tabel `kpi_targets` (nilai default: DECISIONS D-07).
Jangan membuat KPI rating/kepuasan (D-08 masih TERBUKA).
