<?php

declare(strict_types=1);

it('menonaktifkan pendaftaran publik karena akun dikelola oleh PJ', function (): void {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();
});
