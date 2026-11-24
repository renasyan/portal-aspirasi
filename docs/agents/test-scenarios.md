# Skenario Uji Kepatuhan Alur (WV) ↔ Tes Otomatis

PRD Bab 8 menetapkan **Laravel Dusk** untuk black-box testing (ISO/IEC 25010). Skenario WV berikut berasal dari Bab IV.3.4 laporan. Setiap skenario wajib punya tes dengan nama yang diawali kodenya, supaya hasil tes bisa langsung dikutip di laporan.

Konvensi nama: `it('WV-07 menolak penolakan tanpa alasan', ...)` (Pest) atau `test_wv07_...` (Dusk).
Rekap hasil: `php artisan test --filter=WV` → salin ke tabel Bab IV.3.4 kolom Status.

| Kode | Skenario | Hasil yang diharapkan | Jenis tes | Tugas |
| --- | --- | --- | --- | --- |
| WV-01 | Pengguna `belum_aktif`/`menunggu_aktivasi` mencoba login | Ditolak dengan pesan "Akun sedang diproses sekolah" | Feature | T-05 |
| WV-02 | Siswa membuka halaman validasi KS (`/admin/...`) | 403 | Feature | T-13 |
| WV-03 | Kirim formulir tanpa kategori | Pesan "kategori wajib dipilih" | Feature + Dusk | T-08 |
| WV-04 | Unggah lampiran 5 MB | Ditolak, pesan batas 3 MB | Feature | T-08 |
| WV-05 | Kirim aspirasi lengkap | Tiket `ASP-YYYY-NNNNN`, status Pending, notifikasi terkirim | Feature + Dusk | T-08 |
| WV-06 | PJ mengoreksi label sentimen | `sentiment_corrected` terisi, log tercatat | Feature | T-13 |
| WV-07 | KS menolak tanpa kode alasan/catatan | Tidak tersimpan, status tetap Pending | Feature | T-13 |
| WV-08 | KS menolak dengan alasan | Rejected, alasan tampil di Detail riwayat pengirim | Feature + Dusk | T-13 |
| WV-09 | KS menyetujui aspirasi prioritas Tinggi | Approved, `sla_due_at` = +3 hari kerja | Feature | T-14 |
| WV-10 | PJ menutup tiket tanpa bukti | Ditolak, status tetap In Progress | Feature | T-14 |
| WV-11 | PJ menutup tiket dengan bukti | Resolved, bukti tampil ke pengirim lewat signed URL | Feature + Dusk | T-14 |
| WV-12 | Tiket Tinggi belum selesai setelah 4 hari kerja | Tanda "Lewat SLA" di antrean & backlog | Feature (`travelTo`) | T-14, T-18 |
| WV-13 | Satu tiket dari kirim sampai Resolved | Riwayat proses lengkap (waktu, petugas) | Dusk | T-23 |
| WV-14 | Pimpinan membuka dashboard | Nama pengirim tidak tampil | Feature | T-18 |

Tambahan di luar WV: PJ tidak bisa meneruskan tanpa prioritas final; badge status pengirim memakai label SOP (Diterima, Disetujui, ...). Keamanan: KS tidak bisa memutuskan tiket yang belum diteruskan PJ; PJ tidak bisa Setujui/Tolak; pengirim tidak bisa membuka tiket milik orang lain; URL bukti kedaluwarsa setelah 10 menit.
