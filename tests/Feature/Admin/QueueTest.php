<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(RoleSeeder::class);
});

it('mengurutkan antrean default berdasarkan prioritas efektif lalu tiket tertua', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'Asia/Jakarta'));

    $pj = User::factory()->pj()->create();
    $category = Category::factory()->create();

    $rendah = Aspiration::factory()->approved()->rendah()->create([
        'category_id' => $category->id,
        'created_at' => now()->subDays(5),
        'memo' => 'Tiket rendah paling lama.',
    ]);

    $tinggiBaru = Aspiration::factory()->approved()->tinggi()->create([
        'category_id' => $category->id,
        'created_at' => now()->subDay(),
        'memo' => 'Tiket tinggi lebih baru.',
    ]);

    $tinggiLama = Aspiration::factory()->pending()->create([
        'category_id' => $category->id,
        'priority' => null,
        'priority_suggested' => Priority::Tinggi,
        'created_at' => now()->subDays(3),
        'memo' => 'Tiket saran tinggi lebih lama.',
    ]);

    $sedang = Aspiration::factory()->approved()->sedang()->create([
        'category_id' => $category->id,
        'created_at' => now()->subDays(4),
        'memo' => 'Tiket sedang.',
    ]);

    $this->actingAs($pj)
        ->get(route('admin.queue.index'))
        ->assertOk()
        ->assertSeeInOrder([
            $tinggiLama->ticket_code,
            $tinggiBaru->ticket_code,
            $sedang->ticket_code,
            $rendah->ticket_code,
        ])
        ->assertSee('Saran: Tinggi');

    Carbon::setTestNow();
});

it('mendukung filter status, kategori, prioritas, fokus SLA, dan pencarian portabel', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'Asia/Jakarta'));

    $ks = User::factory()->ks()->create();
    $catFasilitas = Category::factory()->create(['name' => 'Fasilitas dan Infrastruktur']);
    $catAkademik = Category::factory()->create(['name' => 'Akademik dan Pembelajaran']);

    $target = Aspiration::factory()->inProgress()->tinggi()->create([
        'category_id' => $catFasilitas->id,
        'memo' => 'Proyektor Lab RPL 2 mati total saat praktik.',
        'location' => 'Lab RPL 2',
        'sla_due_at' => now()->subDay(),
    ]);

    $other = Aspiration::factory()->resolved()->rendah()->create([
        'category_id' => $catAkademik->id,
        'memo' => 'Jadwal bimbingan olimpiade matematika.',
        'location' => 'Ruang Guru',
    ]);

    // Filter status + category + priority
    $this->actingAs($ks)
        ->get(route('admin.queue.index', [
            'status' => 'in_progress',
            'category' => $catFasilitas->id,
            'priority' => 'tinggi',
        ]))
        ->assertOk()
        ->assertSee($target->ticket_code)
        ->assertSee('Lewat SLA')
        ->assertDontSee($other->ticket_code);

    // Case-insensitive search
    $this->actingAs($ks)
        ->get(route('admin.queue.index', ['q' => 'lab rpl 2']))
        ->assertOk()
        ->assertSee($target->ticket_code)
        ->assertDontSee($other->ticket_code);

    // Fokus SLA
    $this->actingAs($ks)
        ->get(route('admin.queue.index', ['sla' => 'attention']))
        ->assertOk()
        ->assertSee($target->ticket_code)
        ->assertDontSee($other->ticket_code);

    Carbon::setTestNow();
});

it('memisahkan tab Keluhan & Saran dan tab Apresiasi di antrean admin', function (): void {
    $pj = User::factory()->pj()->create();
    $category = Category::factory()->create();

    $keluhan = Aspiration::factory()->pending()->create([
        'category_id' => $category->id,
        'sentiment' => Sentiment::Negatif,
        'memo' => 'AC kelas XII RPL 1 mati saat jam pelajaran.',
    ]);

    $apresiasi = Aspiration::factory()->pending()->create([
        'category_id' => $category->id,
        'sentiment' => Sentiment::Positif,
        'memo' => 'Terima kasih perpustakaan sekolah makin nyaman.',
    ]);

    $this->actingAs($pj)
        ->get(route('admin.queue.index', ['type' => 'keluhan']))
        ->assertOk()
        ->assertSee($keluhan->ticket_code)
        ->assertDontSee($apresiasi->ticket_code);

    $this->actingAs($pj)
        ->get(route('admin.queue.index', ['type' => 'apresiasi']))
        ->assertOk()
        ->assertSee($apresiasi->ticket_code)
        ->assertDontSee($keluhan->ticket_code);
});

it('mendukung filter cepat kartu ringkasan SOP, aksi massal, simpan posisi, dan ekspor CSV', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-10 10:00:00', 'Asia/Jakarta'));

    $pj = User::factory()->pj()->create(['name' => 'Budi Santoso']);
    $siswa = User::factory()->siswa()->create(['name' => 'Rahasia Pengirim Uji']);
    $category = Category::factory()->create(['name' => 'Fasilitas dan Infrastruktur']);

    $reviewTicket = Aspiration::factory()->pending()->create([
        'user_id' => $siswa->id,
        'category_id' => $category->id,
        'forwarded_at' => null,
        'created_at' => now()->subHours(2),
        'memo' => 'Kursi ruang kelas perlu diperbaiki.',
    ]);

    $validationTicket = Aspiration::factory()->forwarded()->create([
        'category_id' => $category->id,
        'forwarded_at' => now()->subHours(2),
        'memo' => 'AC Lab RPL 1 perlu validasi Kepala Sekolah.',
    ]);

    // Filter cepat SOP: Menunggu cek ulang & Menunggu validasi
    $this->actingAs($pj)
        ->get(route('admin.queue.index', ['quick' => 'review']))
        ->assertOk()
        ->assertSee($reviewTicket->ticket_code)
        ->assertDontSee($validationTicket->ticket_code);

    $this->actingAs($pj)
        ->get(route('admin.queue.index', ['quick' => 'validation']))
        ->assertOk()
        ->assertSee($validationTicket->ticket_code)
        ->assertDontSee($reviewTicket->ticket_code);

    // Posisi filter tersimpan saat kembali dari detail
    $this->actingAs($pj)
        ->get(route('admin.aspirations.show', $validationTicket))
        ->assertOk()
        ->assertSee('quick=validation', false);

    // Aksi massal tetapkan prioritas (khusus PJ)
    $this->actingAs($pj)
        ->post(route('admin.queue.bulk'), [
            'ids' => [$reviewTicket->id],
            'action' => 'priority',
            'priority' => Priority::Tinggi->value,
        ])
        ->assertRedirect();

    expect($reviewTicket->refresh()->priority)->toBe(Priority::Tinggi);

    // Ekspor CSV
    $export = $this->actingAs($pj)
        ->get(route('admin.queue.export', ['quick' => 'review']));

    $export->assertOk();
    expect($export->headers->get('content-disposition'))->toContain('antrean-aspirasi-');

    Carbon::setTestNow();
});

it('menampilkan kolom tanggal masuk dan mendukung pengurutan terbaru di antrean admin', function (): void {
    Carbon::setTestNow(Carbon::parse('2026-11-10 14:00:00', 'Asia/Jakarta'));

    $pj = User::factory()->pj()->create();
    $category = Category::factory()->create();

    $older = Aspiration::factory()->pending()->create([
        'category_id' => $category->id,
        'created_at' => Carbon::parse('2026-11-08 09:15:00', 'Asia/Jakarta')->utc(),
        'memo' => 'Aspirasi lebih lama.',
    ]);

    $newer = Aspiration::factory()->pending()->create([
        'category_id' => $category->id,
        'created_at' => Carbon::parse('2026-11-10 13:45:00', 'Asia/Jakarta')->utc(),
        'memo' => 'Aspirasi lebih baru.',
    ]);

    $this->actingAs($pj)
        ->get(route('admin.queue.index', ['sort' => 'date', 'dir' => 'desc']))
        ->assertOk()
        ->assertSee('Tanggal masuk')
        ->assertSee('10 Nov 2026')
        ->assertSee('13.45 WIB')
        ->assertSeeInOrder([
            $newer->ticket_code,
            $older->ticket_code,
        ]);

    Carbon::setTestNow();
});

it('menolak akses antrean admin untuk pengirim', function (): void {
    $siswa = User::factory()->siswa()->create();

    $this->actingAs($siswa)
        ->get(route('admin.queue.index'))
        ->assertForbidden();
});
