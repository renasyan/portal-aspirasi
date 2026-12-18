<?php

declare(strict_types=1);

return [
    'severity' => [
        'error' => 'Galat',
        'warning' => 'Peringatan',
    ],

    // Aturan untuk tabel aspirations (database aplikasi)
    'rules' => [
        'DQ-01' => 'Urutan waktu tidak masuk akal (kirim > diteruskan > diputuskan > selesai)',
        'DQ-02' => 'Kolom tidak sesuai dengan statusnya',
        'DQ-03' => 'Diputuskan Kepala Sekolah tanpa diteruskan PJ',
        'DQ-04' => 'Berstatus Selesai tanpa bukti penyelesaian',
        'DQ-05' => 'Kategori tidak berlaku untuk peran pengirim',
        'DQ-06' => 'Panjang memo di luar batas :min–:max karakter',
        'DQ-07' => 'Memo kembar (isi sama persis)',
        'DQ-08' => 'Label sentimen tidak lengkap (model/skor kosong atau skor di luar 0–1)',
        'DQ-09' => 'Sudah diteruskan tetapi prioritas final belum ditetapkan',
        'DQ-10' => 'Belum terklasifikasi (label sentimen kosong)',
        'DQ-11' => 'Batas SLA lebih awal dari waktu disetujui',
    ],

    // Aturan untuk file spreadsheet (mis. data contoh sebelum diimpor)
    'sheet_rules' => [
        'XL-01' => 'Kolom wajib tidak ada',
        'XL-02' => 'Peran tidak dikenal (hanya Siswa, Orang tua, Guru)',
        'XL-03' => 'Kategori tidak ada di daftar kategori sistem',
        'XL-04' => 'Kategori tidak berlaku untuk peran pengirim',
        'XL-05' => 'Status tidak dikenal',
        'XL-06' => 'Berstatus Selesai tanpa bukti penyelesaian',
        'XL-07' => 'Panjang isi di luar batas :min–:max karakter',
        'XL-08' => 'Isi kembar (sama persis)',
        'XL-09' => 'Waktu selesai lebih awal dari waktu kirim',
        'XL-10' => 'Prioritas tidak dikenal (hanya Tinggi, Sedang, Rendah)',
        'XL-11' => 'Label sentimen tidak dikenal (hanya positif, netral, negatif)',
        'XL-12' => 'Tidak ada kolom label sentimen, sehingga data tidak bisa dipakai untuk mengevaluasi model',
        'XL-13' => 'Status sistem yang tidak muncul sama sekali di data',
        'XL-14' => 'Penulisan peran tidak baku (perlu dinormalisasi, mis. "SISWA", "Siswi", "wali murid")',
        'XL-15' => 'Isi sama persis tetapi label sentimennya berbeda',
    ],

    'command' => [
        'title_db' => 'Pemeriksaan kualitas data: tabel aspirations (:count baris)',
        'title_sheet' => 'Pemeriksaan kualitas data: :file (:count baris)',
        'col_code' => 'Kode',
        'col_severity' => 'Tingkat',
        'col_rule' => 'Aturan',
        'col_count' => 'Pelanggaran',
        'col_examples' => 'Contoh',
        'summary' => 'Ringkasan: :errors aturan galat, :warnings aturan peringatan, dari :rules aturan.',
        'ok' => 'OK: Tidak ada galat. Data layak dipakai.',
        'fail' => 'GAGAL: Ada galat. Perbaiki data sebelum dipakai untuk KPI atau evaluasi model.',
        'file_missing' => 'File tidak ditemukan: :file',
    ],
];
