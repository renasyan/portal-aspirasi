<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use App\Queries\Kpi\Kpi01TotalAspirations;
use App\Queries\Kpi\Kpi05SentimentCount;
use App\Queries\Kpi\Kpi09Backlog;
use App\Queries\Kpi\Kpi11SlaAchievement;
use App\Queries\Kpi\Kpi13ResolvedWithEvidence;
use App\Queries\Kpi\KpiFilter;
use Database\Seeders\KpiTargetSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function (): void {
    $this->seed([RoleSeeder::class, KpiTargetSeeder::class]);
    $this->category = Category::factory()->create();
});

it('mengizinkan PJ mencatat aspirasi positif pending sebagai apresiasi tanpa validasi KS dan bukti fisik', function (): void {
    $pj = User::factory()->pj()->create();
    $siswa = User::factory()->siswa()->create();

    $aspiration = Aspiration::factory()->pending()->create([
        'user_id' => $siswa->id,
        'category_id' => $this->category->id,
        'sentiment' => Sentiment::Positif,
        'memo' => 'Terima kasih banyak, AC di Lab RPL 1 sudah dingin dan sangat nyaman.',
        'forwarded_at' => null,
    ]);

    $this->actingAs($pj)
        ->get(route('admin.aspirations.show', $aspiration))
        ->assertOk()
        ->assertSee(__('admin.appreciation_button'));

    $reply = 'Terima kasih atas apresiasi dan dukungan Anda kepada SMK IT Baitul Aziz.';

    $this->actingAs($pj)
        ->post(route('admin.aspirations.appreciate', $aspiration), [
            'note' => $reply,
        ])
        ->assertRedirect();

    $aspiration->refresh();

    expect($aspiration->status)->toBe(AspirationStatus::Resolved)
        ->and($aspiration->is_appreciation)->toBeTrue()
        ->and($aspiration->resolved_at)->not->toBeNull()
        ->and($aspiration->sla_due_at)->toBeNull()
        ->and($aspiration->logs()->where('to_status', AspirationStatus::Resolved->value)->first()?->note)->toBe($reply);

    $this->actingAs($siswa)
        ->get(route('pengirim.history.show', $aspiration))
        ->assertOk()
        ->assertSee('Apresiasi diterima')
        ->assertSee($reply);
});

it('menolak jalur apresiasi jika sentimen aspirasi bukan positif atau diakses oleh KS', function (): void {
    $pj = User::factory()->pj()->create();
    $ks = User::factory()->ks()->create();

    $negative = Aspiration::factory()->pending()->create([
        'category_id' => $this->category->id,
        'sentiment' => Sentiment::Negatif,
        'forwarded_at' => null,
    ]);

    $this->actingAs($pj)
        ->post(route('admin.aspirations.appreciate', $negative), [
            'note' => 'Terima kasih atas masukannya.',
        ])
        ->assertSessionHasErrors('sentiment');

    expect($negative->refresh()->status)->toBe(AspirationStatus::Pending)
        ->and($negative->is_appreciation)->toBeFalse();

    $positive = Aspiration::factory()->pending()->create([
        'category_id' => $this->category->id,
        'sentiment' => Sentiment::Positif,
        'forwarded_at' => null,
    ]);

    $this->actingAs($ks)
        ->post(route('admin.aspirations.appreciate', $positive), [
            'note' => 'Terima kasih atas apresiasinya.',
        ])
        ->assertForbidden();
});

it('menghitung apresiasi di KPI-01 dan KPI-05 namun mengecualikannya dari Backlog, KPI-11 SLA, dan KPI-13 Selesai Berbukti', function (): void {
    $pj = User::factory()->pj()->create();

    $appreciation = Aspiration::factory()->pending()->create([
        'category_id' => $this->category->id,
        'sentiment' => Sentiment::Positif,
        'forwarded_at' => null,
    ]);

    $this->actingAs($pj)
        ->post(route('admin.aspirations.appreciate', $appreciation), [
            'note' => 'Terima kasih atas apresiasinya.',
        ])
        ->assertRedirect();

    $filter = KpiFilter::between(now()->subDay(), now()->addDay());

    $positifCount = collect(app(Kpi05SentimentCount::class)->get($filter)['items'])
        ->firstWhere('sentiment', Sentiment::Positif)['count'];

    expect(app(Kpi01TotalAspirations::class)->get($filter)['total'])->toBe(1)
        ->and($positifCount)->toBe(1)
        ->and(app(Kpi09Backlog::class)->get($filter)['total'])->toBe(0)
        ->and(app(Kpi11SlaAchievement::class)->get($filter)['resolved'])->toBe(0)
        ->and(app(Kpi13ResolvedWithEvidence::class)->get($filter)['resolved'])->toBe(0);
});
