<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
 * Matriks state × event untuk siklus hidup aspirasi (docs/testing/state-transition-test-design.md, TC-M).
 * Setiap sel mengirim request HTTP sungguhan sebagai peran yang berwenang, lalu memeriksa:
 * - transisi sah  → status/flag sesuai harapan dan tercatat di aspiration_logs;
 * - transisi tidak sah → ditolak dengan error validasi, status dan flag tidak berubah, tidak ada log baru.
 */

beforeEach(function (): void {
    $this->seed([RoleSeeder::class, CategorySeeder::class, SlaPolicySeeder::class]);
    Storage::fake('private');
    $this->pj = User::factory()->pj()->create();
    $this->ks = User::factory()->ks()->create();
});

/**
 * Build one aspiration in the requested state. All states share a submitter (siswa) and a category
 * valid for that role, so only the state differs between cells.
 */
function matrixState(string $state): Aspiration
{
    $base = [
        'user_id' => User::factory()->siswa(),
        'category_id' => Category::query()->where('name', 'Akademik dan Pembelajaran')->value('id'),
    ];

    return match ($state) {
        'S1' => Aspiration::factory()->pending()->positif()->create($base + ['priority' => Priority::Sedang]),
        'S2' => Aspiration::factory()->forwarded()->create($base),
        'S3' => Aspiration::factory()->approved()->create($base),
        'S4' => Aspiration::factory()->inProgress()->create($base),
        'S5' => Aspiration::factory()->resolved()->withResolutionEvidence()->create($base),
        'S6' => Aspiration::factory()->resolved()->positif()->create($base + [
            'is_appreciation' => true, 'forwarded_at' => null, 'sla_due_at' => null,
        ]),
        'S7' => Aspiration::factory()->rejected()->create($base),
    };
}

/**
 * @return array{0: string, 1: string, 2: string, 3: array<string, mixed>} [actor, method, route, payload]
 */
function matrixEvent(string $event): array
{
    $fasilitas = fn (): int => Category::query()->where('name', 'Fasilitas dan Infrastruktur')->value('id');

    return match ($event) {
        'E3' => ['pj', 'patch', 'admin.aspirations.sentiment', ['sentiment' => Sentiment::Negatif->value]],
        'E4' => ['pj', 'patch', 'admin.aspirations.category', ['category_id' => $fasilitas()]],
        'E5' => ['pj', 'patch', 'admin.aspirations.priority', ['priority' => Priority::Tinggi->value]],
        'E6' => ['pj', 'post', 'admin.aspirations.forward', ['priority' => Priority::Tinggi->value]],
        'E7' => ['pj', 'post', 'admin.aspirations.appreciate', ['note' => 'Terima kasih atas apresiasinya.']],
        'E8' => ['ks', 'post', 'admin.aspirations.approve', []],
        'E9' => ['ks', 'post', 'admin.aspirations.reject', [
            'rejection_reason' => RejectionReason::Duplikat->value, 'rejection_note' => 'Sudah pernah dilaporkan sebelumnya.',
        ]],
        'E10' => ['pj', 'post', 'admin.aspirations.follow-up', ['note' => 'Teknisi dijadwalkan besok pagi.']],
        'E11' => ['pj', 'post', 'admin.aspirations.resolve', ['evidence' => UploadedFile::fake()->image('bukti.jpg')]],
    };
}

/*
 * Expected outcome per cell: 'stay' = valid self-loop (status unchanged, log written),
 * a state id = valid transition to that state, 'x' = rejected.
 */
dataset('matrix', function (): array {
    $expected = [
        //        S1     S2     S3    S4    S5   S6   S7
        'E3' => ['stay', 'stay', 'x', 'x', 'x', 'x', 'x'],   // koreksi sentimen
        'E4' => ['stay', 'stay', 'x', 'x', 'x', 'x', 'x'],   // koreksi kategori
        'E5' => ['stay', 'stay', 'x', 'x', 'x', 'x', 'x'],   // tetapkan prioritas
        'E6' => ['S2',   'x',    'x', 'x', 'x', 'x', 'x'],   // teruskan ke KS
        'E7' => ['S6',   'x',    'x', 'x', 'x', 'x', 'x'],   // catat sebagai apresiasi
        'E8' => ['x',    'S3',   'x', 'x', 'x', 'x', 'x'],   // KS setujui
        'E9' => ['x',    'S7',   'x', 'x', 'x', 'x', 'x'],   // KS tolak
        'E10' => ['x',   'x',    'S4', 'stay', 'x', 'x', 'x'], // tindak lanjut
        'E11' => ['x',   'x',    'x', 'S5', 'x', 'x', 'x'],  // unggah bukti & selesai
    ];

    $cells = [];
    foreach ($expected as $event => $row) {
        foreach (['S1', 'S2', 'S3', 'S4', 'S5', 'S6', 'S7'] as $i => $state) {
            $cells["{$event} di {$state} → {$row[$i]}"] = [$event, $state, $row[$i]];
        }
    }

    return $cells;
});

/**
 * Identify the state of an aspiration the same way the matrix does.
 */
function matrixStateOf(Aspiration $a): string
{
    return match ($a->status) {
        AspirationStatus::Pending => $a->forwarded_at === null ? 'S1' : 'S2',
        AspirationStatus::Approved => 'S3',
        AspirationStatus::InProgress => 'S4',
        AspirationStatus::Resolved => $a->is_appreciation ? 'S6' : 'S5',
        AspirationStatus::Rejected => 'S7',
    };
}

it('menerapkan matriks state × event', function (string $event, string $state, string $expected): void {
    $aspiration = matrixState($state);
    [$actor, $method, $route, $payload] = matrixEvent($event);
    $logsBefore = AspirationLog::query()->where('aspiration_id', $aspiration->id)->count();
    $before = $aspiration->only(['status', 'forwarded_at', 'decided_at', 'resolved_at', 'is_appreciation', 'priority', 'sentiment_corrected', 'category_id']);

    $response = $this->actingAs($this->{$actor})->{$method}(route($route, $aspiration), $payload);

    $aspiration->refresh();
    $logsAfter = AspirationLog::query()->where('aspiration_id', $aspiration->id)->count();

    if ($expected === 'x') {
        $response->assertSessionHasErrors();
        expect($aspiration->only(array_keys($before)))->toEqual($before)
            ->and($logsAfter)->toBe($logsBefore);

        return;
    }

    $response->assertSessionHasNoErrors();
    expect(matrixStateOf($aspiration))->toBe($expected === 'stay' ? $state : $expected)
        ->and($logsAfter)->toBeGreaterThan($logsBefore);
})->with('matrix');

it('menolak peran yang tidak berwenang untuk setiap event admin', function (string $event, string $role): void {
    // Use a state where the event is valid, so a 403 can only come from authorisation.
    $state = ['E3' => 'S1', 'E4' => 'S1', 'E5' => 'S1', 'E6' => 'S1', 'E7' => 'S1', 'E8' => 'S2', 'E9' => 'S2', 'E10' => 'S3', 'E11' => 'S4'][$event];
    $aspiration = matrixState($state);
    [, $method, $route, $payload] = matrixEvent($event);
    $user = User::factory()->{$role}()->create();

    $this->actingAs($user)->{$method}(route($route, $aspiration), $payload)->assertForbidden();

    expect(matrixStateOf($aspiration->refresh()))->toBe($state);
})->with(function (): array {
    $cells = [];
    $authorised = ['E3' => 'pj', 'E4' => 'pj', 'E5' => 'pj', 'E6' => 'pj', 'E7' => 'pj', 'E8' => 'ks', 'E9' => 'ks', 'E10' => 'pj', 'E11' => 'pj'];
    foreach ($authorised as $event => $owner) {
        foreach (['pj', 'ks', 'siswa', 'ortu', 'guru'] as $role) {
            if ($role !== $owner) {
                $cells["{$event} oleh {$role}"] = [$event, $role];
            }
        }
    }

    return $cells;
});
