<?php

declare(strict_types=1);

return [
    'page_title' => 'Manajemen Akun',
    'heading_prefix' => 'Manajemen',
    'heading_accent' => 'akun',
    'subtitle' => 'Kelola email aktif dari data induk NISN dan NIP, lalu kirim kode aktivasi ke warga sekolah.',
    'breadcrumb_home' => 'Beranda',
    'breadcrumb_current' => 'Manajemen akun',

    // Summary card
    'summary_title' => 'Tingkat aktivasi akun',
    'target_met' => 'Capai target :target%',
    'target_unmet' => 'Belum capai target :target%',
    'summary_caption' => ':active dari :total akun warga sekolah telah aktif.',
    'status_all' => 'Semua',
    'status_belum_aktif' => 'Belum aktif',
    'status_menunggu_aktivasi' => 'Menunggu aktivasi',
    'status_aktif' => 'Aktif',

    // Filters & search
    'search_placeholder' => 'cth. Ahmad Fauzi atau 00120231001',
    'search_label' => 'Cari nama, kode akun, kelas, atau email',
    'filter_role_label' => 'Peran:',
    'filter_role_all' => 'Semua',
    'filter_submit' => 'Cari',
    'filter_reset' => 'Reset',

    // Top actions & bulk bar
    'btn_import_email' => 'Tambah atau impor email',
    'btn_send_all_codes' => 'Kirim kode aktivasi (:count)',
    'btn_activate_selected' => 'Aktifkan terpilih (:count)',
    'btn_activate_all_pending' => 'Aktifkan semua menunggu (:count)',
    'select_all_page' => 'Pilih semua yang belum aktif di halaman ini',
    'selected_count' => ':count akun dipilih',

    // Card fields & actions
    'field_username' => 'Kode akun',
    'field_email' => 'Email',
    'email_empty' => 'Belum diisi',
    'btn_send_code' => 'Kirim kode',
    'btn_resend_code' => 'Kirim ulang',
    'btn_activate' => 'Aktifkan',
    'btn_edit_email' => 'Ubah email',
    'btn_complete_email' => 'Lengkapi email',
    'already_active' => 'Sudah aktif',
    'empty_list' => 'Tidak ada akun yang cocok dengan filter saat ini.',

    // Modals
    'import_modal_title' => 'Tambah atau impor email CSV',
    'import_modal_desc' => 'Unggah berkas CSV berisi kolom username dan email (opsional: name, role, class_name untuk akun baru).',
    'import_file_label' => 'Berkas CSV',
    'import_format_hint' => 'Contoh header: username,email atau username,name,email,role,class_name',
    'import_submit' => 'Impor email',
    'edit_email_modal_title' => 'Perbarui email pengguna',
    'edit_email_submit' => 'Simpan email',
    'cancel' => 'Batal',

    // Pagination
    'pagination_summary' => 'Menampilkan :from-:to dari :filtered data tampilan (total :total akun sekolah)',
    'pagination_prev' => 'Sebelumnya',
    'pagination_next' => 'Berikutnya',

    // Flash feedback
    'flash_imported' => 'Impor selesai: :updated email diperbarui, :created akun baru ditambahkan, :skipped baris dilewati.',
    'flash_email_updated' => 'Email untuk :name (:username) berhasil diperbarui.',
    'flash_codes_sent' => 'Kode aktivasi berhasil dikirim ke :count akun.',
    'flash_codes_none' => 'Tidak ada akun eligible untuk dikirimi kode aktivasi.',
    'flash_activated' => ':count akun berhasil diaktifkan dan kini dapat masuk ke portal.',
    'flash_activated_none' => 'Tidak ada akun yang perlu diaktifkan.',

    // Mail
    'mail_subject' => 'Kode Aktivasi Akun Portal Aspirasi SMK IT Baitul Aziz',
    'mail_greeting' => 'Halo :name,',
    'mail_intro' => 'Akun Portal Aspirasi SMK IT Baitul Aziz Anda telah didata. Gunakan kode akun di bawah ini dan atur kata sandi baru Anda untuk mengajukan aktivasi akun.',
    'mail_username_label' => 'Kode akun (Username)',
    'mail_role_label' => 'Peran',
    'mail_cta' => 'Atur Kata Sandi & Ajukan Aktivasi',
    'mail_after_note' => 'Setelah Anda menyimpan kata sandi baru, status akun menjadi Menunggu Aktivasi hingga petugas sekolah mengaktifkannya.',
    'mail_closing' => 'Salam hangat, Unit Penanggung Jawab Portal Aspirasi SMK IT Baitul Aziz',
];
