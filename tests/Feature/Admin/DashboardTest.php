<?php

declare(strict_types=1);

use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
    $this->category = Category::factory()->create();
});

it('menampilkan ringkasan cek ulang dan batas SLA pada beranda PJ', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'Asia/Jakarta'));

    $pj = User::factory()->pj()->create();

    // 1 pending belum diteruskan (cek ulang)
    $reviewTicket = Aspiration::factory()->pending()->create([
        'category_id' => $this->category->id,
        'memo' => 'Lampu koridor lantai 2 sangat redup saat sore hari.',
        'created_at' => now()->subHours(2),
    ]);

    // 1 pending sudah diteruskan (validasi KS)
    Aspiration::factory()->forwarded()->create([
        'category_id' => $this->category->id,
        'memo' => 'Jadwal praktik lab RPL bentrok dengan pelajaran lain.',
        'forwarded_at' => now()->subHours(2),
    ]);

    // 1 in_progress lewat SLA
    $overdueTicket = Aspiration::factory()->inProgress()->tinggi()->create([
        'category_id' => $this->category->id,
        'memo' => 'Jaringan internet Lab RPL 1 sering putus saat praktik.',
        'sla_due_at' => now()->subDays(2),
    ]);

    $this->actingAs($pj)
        ->get(route('admin.beranda'))
        ->assertOk()
        ->assertSee('Menunggu cek ulang')
        ->assertSee('Lewat SLA')
        ->assertSee($overdueTicket->ticket_code)
        ->assertSee($reviewTicket->ticket_code);

    Carbon::setTestNow();
});

it('menampilkan kartu menunggu validasi pada beranda KS', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'Asia/Jakarta'));

    $ks = User::factory()->ks()->create();

    Aspiration::factory()->forwarded()->count(2)->create([
        'category_id' => $this->category->id,
        'forwarded_at' => now()->subHours(3),
    ]);

    $this->actingAs($ks)
        ->get(route('admin.beranda'))
        ->assertOk()
        ->assertSee('Menunggu validasi')
        ->assertSee('Batas keputusan kepala sekolah 48 jam kerja')
        ->assertSee('2 aspirasi dari Unit PJ menunggu persetujuan Anda hari ini.');

    Carbon::setTestNow();
});

it('menyaring daftar prioritas beranda sesuai filter yang dipilih', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'Asia/Jakarta'));

    $pj = User::factory()->pj()->create();

    $reviewTicket = Aspiration::factory()->pending()->create([
        'category_id' => $this->category->id,
        'memo' => 'Tiket khusus cek ulang PJ.',
        'created_at' => now()->subHour(),
    ]);

    $validationTicket = Aspiration::factory()->forwarded()->create([
        'category_id' => $this->category->id,
        'memo' => 'Tiket khusus validasi KS.',
        'forwarded_at' => now()->subHour(),
    ]);

    $this->actingAs($pj)
        ->get(route('admin.beranda', ['filter' => 'validation']))
        ->assertOk()
        ->assertSee($validationTicket->ticket_code)
        ->assertDontSee($reviewTicket->ticket_code);

    $this->actingAs($pj)
        ->get(route('admin.beranda', ['filter' => 'review']))
        ->assertOk()
        ->assertSee($reviewTicket->ticket_code)
        ->assertDontSee($validationTicket->ticket_code);

    Carbon::setTestNow();
});

it('menolak akses beranda admin untuk peran pengirim', function (): void {
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($siswa)
        ->get(route('admin.beranda'))
        ->assertForbidden();
});
