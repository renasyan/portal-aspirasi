<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\Holiday;
use App\Models\KpiTarget;
use App\Models\SlaPolicy;
use App\Models\User;

it('menyaring kategori berdasarkan peran pengirim dan status aktif', function (): void {
    $akademik = Category::factory()->forRoles([Role::Siswa, Role::Ortu, Role::Guru])->create([
        'name' => 'Akademik dan Pembelajaran',
    ]);
    $kesiswaan = Category::factory()->forRoles([Role::Siswa])->create([
        'name' => 'Kesiswaan dan Kedisiplinan',
    ]);
    $nonaktif = Category::factory()->inactive()->forRoles([Role::Siswa, Role::Guru])->create([
        'name' => 'Kategori Arsip',
    ]);

    expect($akademik->supportsRole(Role::Guru))->toBeTrue()
        ->and($kesiswaan->supportsRole(Role::Guru))->toBeFalse();

    $forGuru = Category::query()->active()->forRole(Role::Guru)->pluck('id')->all();
    $forSiswa = Category::query()->active()->forRole(Role::Siswa)->pluck('id')->all();

    expect($forGuru)->toBe([$akademik->id])
        ->and($forSiswa)->toContain($akademik->id, $kesiswaan->id)
        ->and($forSiswa)->not->toContain($nonaktif->id);
});

it('memiliki factory state untuk setiap status aspirasi dengan cast enum yang tepat', function (): void {
    $pending = Aspiration::factory()->pending()->create();
    $forwarded = Aspiration::factory()->forwarded()->create();
    $approved = Aspiration::factory()->approved()->tinggi()->create();
    $inProgress = Aspiration::factory()->inProgress()->create();
    $resolved = Aspiration::factory()->resolved()->withResolutionEvidence()->create();
    $rejected = Aspiration::factory()->rejected(RejectionReason::Duplikat)->create();

    expect($pending->status)->toBe(AspirationStatus::Pending)
        ->and($pending->isForwarded())->toBeFalse()
        ->and($forwarded->status)->toBe(AspirationStatus::Pending)
        ->and($forwarded->isForwarded())->toBeTrue()
        ->and($forwarded->effectiveSentiment())->toBe(Sentiment::Negatif)
        ->and($forwarded->effectivePriority())->toBe(Priority::Sedang)
        ->and($approved->status)->toBe(AspirationStatus::Approved)
        ->and($approved->priority)->toBe(Priority::Tinggi)
        ->and($approved->sla_due_at)->not->toBeNull()
        ->and($approved->decider)->toBeInstanceOf(User::class)
        ->and($inProgress->status)->toBe(AspirationStatus::InProgress)
        ->and($resolved->status)->toBe(AspirationStatus::Resolved)
        ->and($resolved->resolved_at)->not->toBeNull()
        ->and($resolved->resolutionAttachments)->toHaveCount(1)
        ->and($rejected->status)->toBe(AspirationStatus::Rejected)
        ->and($rejected->rejection_reason)->toBe(RejectionReason::Duplikat)
        ->and($rejected->rejection_note)->not->toBeEmpty();
});

it('menghubungkan relasi aspiration, user, log, lampiran, sla policy, kpi target, dan holiday', function (): void {
    $siswa = User::factory()->siswa()->create();
    $ks = User::factory()->ks()->create();
    $aspiration = Aspiration::factory()->approved()->create([
        'user_id' => $siswa->id,
        'decided_by' => $ks->id,
    ]);

    AspirationLog::factory()->create([
        'aspiration_id' => $aspiration->id,
        'from_status' => AspirationStatus::Pending,
        'to_status' => AspirationStatus::Approved,
        'actor_id' => $ks->id,
    ]);

    Attachment::factory()->submitterEvidence()->for($aspiration)->create();
    Attachment::factory()->resolutionEvidence()->for($aspiration)->create();
    Attachment::factory()->rejectionLetter()->for($aspiration)->create();

    SlaPolicy::factory()->create(['priority' => Priority::Tinggi, 'days' => 5]);
    $kpi = KpiTarget::factory()->create(['kpi_code' => 'KPI-11', 'target_value' => 85.0, 'unit' => 'persen']);
    $holiday = Holiday::factory()->create(['date' => '2026-12-25', 'description' => 'Hari Raya Natal']);

    expect($siswa->aspirations)->toHaveCount(1)
        ->and($ks->decidedAspirations)->toHaveCount(1)
        ->and($aspiration->logs)->toHaveCount(1)
        ->and($aspiration->logs->first()->to_status)->toBe(AspirationStatus::Approved)
        ->and($aspiration->attachments)->toHaveCount(3)
        ->and($aspiration->submitterAttachments)->toHaveCount(1)
        ->and($aspiration->resolutionAttachments)->toHaveCount(1)
        ->and($aspiration->rejectionLetters)->toHaveCount(1)
        ->and(SlaPolicy::daysFor(Priority::Tinggi))->toBe(5)
        ->and(SlaPolicy::daysFor(Priority::Rendah))->toBe(14)
        ->and($kpi->target_value)->toBe(85.0)
        ->and($holiday->date->toDateString())->toBe('2026-12-25');
});
