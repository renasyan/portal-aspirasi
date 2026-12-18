<?php

declare(strict_types=1);

return [
    'failed' => 'Username atau kata sandi tidak sesuai.',
    'password' => 'Kata sandi yang dimasukkan salah.',
    'throttle' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam :seconds detik.',
    'no_role' => 'Akun Anda belum memiliki peran yang terdaftar. Hubungi pihak sekolah.',
    'account_pending' => 'Akun belum aktif. Lakukan registrasi untuk menerima tautan aktivasi di email.',

    'header_title' => 'Masuk',
    'school_name' => 'SMK IT Baitul Aziz',
    'hero_title_prefix' => 'Masuk ke ruang',
    'hero_title_accent' => 'Aspirasi',
    'hero_subtitle' => 'Satu akun untuk siswa, orang tua, guru, dan petugas sekolah.',

    'username_label' => 'Identitas akun',
    'account_type_aria' => 'Pilih peran akun',
    'role_siswa' => 'Siswa',
    'role_ortu' => 'Orang Tua',
    'role_guru' => 'Guru',
    'role_petugas' => 'Petugas',
    'placeholder_nisn' => '10 digit NISN',
    'placeholder_nip' => 'Masukkan NIP',
    'placeholder_petugas' => 'Username petugas',

    'password_label' => 'Kata sandi',
    'placeholder_password' => 'Masukkan kata sandi',
    'toggle_password_show' => 'Tampilkan kata sandi',
    'toggle_password_hide' => 'Sembunyikan kata sandi',
    'remember_me' => 'Ingat saya',
    'forgot_password' => 'Lupa kata sandi?',
    'login_button' => 'Masuk',
    'logout_button' => 'Keluar',
    'footer_text' => 'Layanan aspirasi · SMK IT Baitul Aziz',

    // Atur ulang sandi & aktivasi (Figma 340:2)
    'reset_header_title' => 'Atur ulang sandi',
    'reset_back_aria' => 'Kembali ke halaman masuk',
    'reset_hero_prefix' => 'Buat kata sandi',
    'reset_hero_accent' => 'baru',
    'reset_hero_subtitle' => 'Buat kata sandi baru untuk akunmu.',
    'email_label' => 'Alamat email terdaftar',
    'placeholder_email' => 'nama@smkitbaitulaziz.sch.id',
    'new_password_label' => 'Kata sandi baru',
    'placeholder_new_password' => 'Minimal 8 karakter',
    'password_hint_min' => 'Min. 8 karakter',
    'password_hint_number' => 'Ada angka',
    'confirm_password_label' => 'Ulangi kata sandi baru',
    'placeholder_confirm_password' => 'Ketik ulang kata sandi',
    'toggle_new_password_aria' => 'Tampilkan kata sandi baru',
    'toggle_confirm_password_aria' => 'Tampilkan ulangi kata sandi',
    'relogin_link' => 'Masuk ulang',
    'save_password_button' => 'Simpan',
    'activation_help_footer' => 'Kendala aktivasi? Hubungi tata usaha sekolah.',

    // Permintaan tautan atur ulang sandi
    'forgot_header_title' => 'Lupa kata sandi',
    'forgot_hero_prefix' => 'Kirim tautan',
    'forgot_hero_accent' => 'sandi',
    'forgot_hero_subtitle' => 'Masukkan email terdaftar untuk menerima tautan atur ulang kata sandi.',
    'send_reset_link_button' => 'Kirim tautan',

    'submitter_home_title' => 'Aspirasi Saya',
    'admin_home_title' => 'Beranda Admin',

    // Validasi instan form autentikasi
    'validation_nisn_required' => 'NISN wajib diisi.',
    'validation_nisn_numeric' => 'NISN hanya boleh berisi angka.',
    'validation_nisn_length' => 'NISN harus terdiri dari 10 digit angka.',
    'validation_nip_required' => 'NIP wajib diisi.',
    'validation_nip_numeric' => 'NIP hanya boleh berisi angka.',
    'validation_petugas_required' => 'Username petugas wajib diisi.',
    'validation_password_required' => 'Kata sandi wajib diisi.',
    'validation_password_min' => 'Kata sandi minimal 8 karakter.',
    'validation_password_number' => 'Kata sandi harus mengandung minimal 1 angka.',
    'validation_password_confirm_required' => 'Konfirmasi kata sandi wajib diisi.',
    'validation_password_confirm_mismatch' => 'Konfirmasi kata sandi tidak cocok.',
    'validation_email_required' => 'Alamat email wajib diisi.',
    'validation_email_invalid' => 'Format alamat email tidak valid.',
];
