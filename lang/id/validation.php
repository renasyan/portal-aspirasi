<?php

declare(strict_types=1);

return [
    'required' => 'Kolom :attribute wajib diisi.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'email' => 'Kolom :attribute harus berupa alamat email yang valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'current_password' => 'Kata sandi saat ini tidak sesuai.',
    'min' => [
        'string' => 'Kolom :attribute minimal :min karakter.',
    ],
    'max' => [
        'string' => 'Kolom :attribute maksimal :max karakter.',
    ],
    'unique' => ':attribute sudah terdaftar.',

    'attributes' => [
        'username' => 'username',
        'email' => 'email',
        'password' => 'kata sandi',
        'current_password' => 'kata sandi saat ini',
        'name' => 'nama',
    ],
];
