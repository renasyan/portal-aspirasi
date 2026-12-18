<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Models\Aspiration;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;

beforeEach(function (): void {
    $this->seed([RoleSeeder::class, SlaPolicySeeder::class]);
});

/*
 * Regresi: Detail aspirasi tahap cek ulang PJ (Pending, belum diteruskan) sempat error
 * "Cannot access offset of type App\Enums\Priority on array" karena enum dipakai sebagai kunci array
 * pada pilihan prioritas. Semua aspirasi baru dari form berada di tahap ini.
 */

it('PJ bisa membuka detail aspirasi baru yang belum diteruskan beserta tiga pilihan prioritas', function (): void {
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->pending()->negatif()->create([
        'priority' => null,
        'priority_suggested' => Priority::Tinggi,
    ]);

    $this->actingAs($pj)
        ->get(route('admin.aspirations.show', $aspiration))
        ->assertOk()
        ->assertSee('name="priority"', false)
        ->assertSee('value="tinggi"', false)
        ->assertSee('value="sedang"', false)
        ->assertSee('value="rendah"', false)
        ->assertSee('Mengganggu KBM langsung (3 hari kerja)')
        ->assertSee('Perlu tindak lanjut terjadwal (7 hari kerja)')
        ->assertSee('Usulan perbaikan berkala (14 hari kerja)');
});

it('PJ bisa membuka detail aspirasi dari IndoBERT yang tidak punya saran urgensi', function (): void {
    $pj = User::factory()->pj()->create();
    $aspiration = Aspiration::factory()->pending()->create([
        'sentiment' => 'netral',
        'sentiment_model' => 'indobert-base-finetuned-aspirasi-v1',
        'priority' => null,
        'priority_suggested' => null,
    ]);

    $this->actingAs($pj)
        ->get(route('admin.aspirations.show', $aspiration))
        ->assertOk()
        ->assertSee('value="sedang"', false);
});
