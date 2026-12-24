<?php

declare(strict_types=1);

return [
    'page_title' => 'Manajemen Akun',
    'heading_prefix' => 'Manajemen',
    'heading_accent' => 'akun',
    'subtitle' => 'Kelola data akun dari data induk NISN dan NIP. Warga sekolah mengaktifkan akun sendiri lewat registrasi; perbaiki email di sini jika salah ketik.',
    'breadcrumb_home' => 'Beranda',
    'breadcrumb_current' => 'Manajemen akun',

    // Summary card
    'summary_title' => 'Tingkat aktivasi akun',
    'target_met' => 'Capai target :target%',
    'target_unmet' => 'Belum capai target :target%',
    'summary_caption' => ':active dari :total akun warga sekolah telah aktif.',
    'status_all' => 'Semua',
    'status_belum_aktif' => 'Belum aktif',
    'status_aktif' => 'Aktif',

    // Filters & search
    'search_placeholder' => 'cth. Ahmad Fauzi atau 00120231001',
    'search_label' => 'Cari nama, kode akun, kelas, atau email',
    'filter_role_label' => 'Peran:',
    'filter_role_all' => 'Semua',
    'filter_submit' => 'Cari',
    'filter_reset' => 'Reset',

    // Top actions & bulk bar
    'btn_add_account' => 'Tambah akun',
    'btn_import_csv' => 'Impor CSV',

    // Card fields & actions
    'field_username' => 'Kode akun',
    'field_email' => 'Email',
    'email_empty' => 'Belum diisi',
    'btn_edit_email' => 'Ubah email',
    'btn_complete_email' => 'Lengkapi email',
    'already_active' => 'Sudah aktif',
    'awaiting_registration' => 'Menunggu registrasi pengguna',
    'empty_list' => 'Tidak ada akun yang cocok dengan filter saat ini.',

    // Modals
    'import_modal_title' => 'Impor akun dari CSV',
    'import_file_label' => 'Berkas CSV',
    'import_modal_desc' => 'Isi template, simpan sebagai CSV, lalu unggah di sini. Akun yang sudah ada hanya diperbarui emailnya; akun baru dibuat dengan status Belum aktif.',
    'import_template_title' => 'Belum punya berkasnya?',
    'import_template_desc' => 'Unduh template berisi kolom peran, nisn_nip, nama, email, dan kelas beserta 3 baris contoh. Hapus baris contoh sebelum diunggah.',
    'import_template_button' => 'Unduh template CSV',
    'import_rules_title' => 'Aturan pengisian',
    'import_rule_role' => 'peran: siswa, ortu, atau guru.',
    'import_rule_identifier' => 'nisn_nip: NISN 10 digit untuk siswa dan orang tua (pakai NISN anak), NIP untuk guru. Nol di depan NISN yang hilang karena Excel ditambahkan otomatis.',
    'import_rule_nip' => 'NIP panjang: format kolom sebagai Teks di Excel agar tidak berubah jadi 1,98501E+17.',
    'import_rule_email' => 'email: alamat yang aktif, karena tautan aktivasi dikirim ke sini.',
    'import_rule_class' => 'kelas: boleh dikosongkan untuk orang tua dan guru.',
    'import_submit' => 'Unggah & impor',

    'create_modal_title' => 'Tambah akun satuan',
    'create_modal_desc' => 'Akun dibuat dengan status Belum aktif. Pemilik akun mengaktifkannya sendiri lewat Registrasi di halaman login.',
    'create_role_label' => 'Peran',
    'create_identifier_label_nisn' => 'NISN (10 digit)',
    'create_identifier_label_nip' => 'NIP',
    'create_identifier_hint_ortu' => 'Pakai NISN anak. Kode akun orang tua: 002 + NISN.',
    'create_identifier_hint_siswa' => 'Kode akun siswa: 001 + NISN.',
    'create_identifier_hint_guru' => 'Kode akun guru: NIP tanpa awalan.',
    'create_name_label' => 'Nama lengkap',
    'create_email_label' => 'Email',
    'create_class_label' => 'Kelas (opsional)',
    'create_submit' => 'Simpan akun',
    'create_identity_taken' => 'Akun dengan :label ini sudah ada. Gunakan "Ubah email" pada kartunya jika perlu.',
    'create_email_taken' => 'Email ini sudah dipakai akun lain.',

    'edit_email_modal_title' => 'Perbarui email pengguna',
    'edit_email_submit' => 'Simpan email',
    'cancel' => 'Batal',

    // Pagination
    'pagination_summary' => 'Menampilkan :from-:to dari :filtered data tampilan (total :total akun sekolah)',
    'pagination_prev' => 'Sebelumnya',
    'pagination_next' => 'Berikutnya',

    // Flash feedback
    'flash_imported' => 'Impor selesai: :updated email diperbarui, :created akun baru ditambahkan, :skipped baris dilewati.',
    'flash_created' => 'Akun :name (:username) berhasil ditambahkan dengan status Belum aktif.',
    'flash_email_updated' => 'Email untuk :name (:username) berhasil diperbarui.',

    // Impor CSV: pesan per baris
    'import_unreadable' => 'Berkas CSV tidak dapat dibaca.',
    'import_empty' => 'Berkas CSV kosong.',
    'import_bad_header' => 'Header CSV tidak dikenali. Pakai template (peran,nisn_nip,nama,email,kelas) atau format lama (username,email).',
    'import_row' => 'Baris :line: :message',
    'import_bad_role' => 'peran ":role" tidak dikenal (pakai siswa, ortu, atau guru).',
    'import_role_required' => 'kolom peran wajib diisi.',
    'import_bad_email' => 'email ":email" tidak valid.',
    'import_duplicate_identity' => 'NISN/NIP sama dengan baris :first.',
    'import_duplicate_email' => 'email :email sama dengan baris :first.',
    'import_email_taken' => 'email :email sudah dipakai akun lain.',
    'import_not_submitter' => 'akun :username bukan akun pengirim.',
    'import_role_mismatch' => 'akun :username sudah terdaftar sebagai :role.',
    'import_new_needs_name' => 'akun :username belum ada; lengkapi kolom nama dan peran untuk membuatnya.',
    'identifier_required' => ':label wajib diisi.',
    'identifier_numeric' => ':label hanya boleh berisi angka.',
    'identifier_scientific' => ':label terbaca sebagai notasi ilmiah (mis. 1,98501E+17). Format kolom sebagai Teks di Excel lalu ketik ulang.',
    'identifier_nisn_length' => 'NISN lebih dari 10 digit.',
    'identifier_nip_length' => 'NIP lebih dari :max digit.',
];
