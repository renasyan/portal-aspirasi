<?php

declare(strict_types=1);

it('mengarahkan tamu dari root ke halaman login', function (): void {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
});
