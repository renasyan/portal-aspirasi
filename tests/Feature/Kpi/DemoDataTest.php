<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Attachment;
use App\Models\User;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
    $this->seed(DatabaseSeeder::class);
});

it('menyiapkan 2 akun admin dan 85 akun pengirim dengan tingkat aktivasi 70,6 persen', function (): void {
    $pj = User::query()->where('username', 'pj.demo')->first();
    $ks = User::query()->where('username', 'ks.demo')->first();

    expect($pj)->not->toBeNull()
        ->and($pj->primaryRole())->toBe(Role::Pj)
        ->and($pj->activation_status)->toBe(ActivationStatus::Aktif)
        ->and(Hash::check('password', $pj->password))->toBeTrue()
        ->and($ks)->not->toBeNull()
        ->and($ks->primaryRole())->toBe(Role::Ks)
        ->and($ks->activation_status)->toBe(ActivationStatus::Aktif)
        ->and(Hash::check('password', $ks->password))->toBeTrue();

    $submitterRoles = [Role::Siswa->value, Role::Ortu->value, Role::Guru->value];
    $submitters = User::query()->role($submitterRoles)->withCount('aspirations')->get();

    $activeSubmitters = $submitters->where('activation_status', ActivationStatus::Aktif);
    $belumAktif = $submitters->where('activation_status', ActivationStatus::BelumAktif);
    $menungguAktivasi = $submitters->where('activation_status', ActivationStatus::MenungguAktivasi);

    expect($submitters)->toHaveCount(85)
        ->and($activeSubmitters)->toHaveCount(60)
        ->and($belumAktif)->toHaveCount(20)
        ->and($menungguAktivasi)->toHaveCount(5)
        ->and(round(($activeSubmitters->count() / $submitters->count()) * 100, 1))->toBe(70.6);

    expect(User::query()->role(Role::Siswa->value)->where('activation_status', ActivationStatus::Aktif)->count())->toBe(40)
        ->and(User::query()->role(Role::Ortu->value)->where('activation_status', ActivationStatus::Aktif)->count())->toBe(12)
        ->and(User::query()->role(Role::Guru->value)->where('activation_status', ActivationStatus::Aktif)->count())->toBe(8);

    // Setiap pengirim aktif mengirim tepat 1 aspirasi, akun non-aktif mengirim 0 aspirasi
    expect($activeSubmitters->every(fn (User $user): bool => $user->aspirations_count === 1))->toBeTrue()
        ->and($belumAktif->every(fn (User $user): bool => $user->aspirations_count === 0))->toBeTrue()
        ->and($menungguAktivasi->every(fn (User $user): bool => $user->aspirations_count === 0))->toBeTrue();
});

it('memenuhi KPI-01 dan komposisi bulan masuk serta kode tiket kronologis periode 1 Jul sampai 31 Des 2026', function (): void {
    $aspirations = Aspiration::query()->orderBy('ticket_code')->get();

    expect($aspirations)->toHaveCount(60);

    $start = CarbonImmutable::parse('2026-07-01 00:00:00', 'Asia/Jakarta');
    $end = CarbonImmutable::parse('2026-12-31 23:59:59', 'Asia/Jakarta');

    expect($aspirations->first()->ticket_code)->toBe('ASP-2026-00001')
        ->and($aspirations->last()->ticket_code)->toBe('ASP-2026-00060');

    foreach ($aspirations as $aspiration) {
        expect($aspiration->created_at->betweenIncluded($start, $end))->toBeTrue()
            ->and(mb_strlen($aspiration->memo))->toBeGreaterThanOrEqual(20)
            ->and(mb_strlen($aspiration->memo))->toBeLessThanOrEqual(2000);
    }

    $byMonth = $aspirations
        ->groupBy(fn (Aspiration $aspiration): string => $aspiration->created_at->format('Y-m'))
        ->map->count()
        ->all();

    expect($byMonth)->toBe([
        '2026-07' => 6,
        '2026-08' => 12,
        '2026-09' => 10,
        '2026-10' => 12,
        '2026-11' => 12,
        '2026-12' => 8,
    ]);
});

it('memenuhi KPI-03 distribusi kategori dan batasan konsistensi kategori per peran pengirim', function (): void {
    $aspirations = Aspiration::query()->with(['category', 'user.roles'])->get();

    $byCategory = $aspirations
        ->groupBy(fn (Aspiration $aspiration): string => $aspiration->category->name)
        ->map->count()
        ->all();

    expect($byCategory)->toEqualCanonicalizing([
        'Akademik dan Pembelajaran' => 18,
        'Fasilitas dan Infrastruktur' => 20,
        'Kesiswaan dan Kedisiplinan' => 6,
        'Lingkungan dan Kebersihan' => 6,
        'Keamanan dan Kenyamanan' => 5,
        'Pelayanan dan Informasi Sekolah' => 5,
    ]);

    $topCategoryCount = max($byCategory);
    expect($byCategory['Fasilitas dan Infrastruktur'])->toBe(20)
        ->and($topCategoryCount)->toBe(20)
        ->and(round(($topCategoryCount / 60) * 100, 1))->toBe(33.3);

    foreach ($aspirations as $aspiration) {
        $role = $aspiration->user->primaryRole();

        expect($role)->not->toBeNull()
            ->and($aspiration->category->supportsRole($role))->toBeTrue();

        if ($role === Role::Guru) {
            expect($aspiration->category->name)->toBeIn([
                'Akademik dan Pembelajaran',
                'Fasilitas dan Infrastruktur',
            ]);
        }

        if ($role === Role::Ortu) {
            expect($aspiration->category->name)->not->toBeIn([
                'Kesiswaan dan Kedisiplinan',
                'Lingkungan dan Kebersihan',
            ]);
        }
    }
});

it('memenuhi KPI-05 sentimen, KPI-07 menunggu verifikasi, dan KPI-08 sebaran prioritas', function (): void {
    $aspirations = Aspiration::query()->get();

    // KPI-05 Sentimen: Negatif 30 (50.0%), Netral 20 (33.3%), Positif 10 (16.7%)
    $negatif = $aspirations->filter(fn (Aspiration $a): bool => $a->effectiveSentiment() === Sentiment::Negatif)->count();
    $netral = $aspirations->filter(fn (Aspiration $a): bool => $a->effectiveSentiment() === Sentiment::Netral)->count();
    $positif = $aspirations->filter(fn (Aspiration $a): bool => $a->effectiveSentiment() === Sentiment::Positif)->count();

    expect($negatif)->toBe(30)
        ->and(round(($negatif / 60) * 100, 1))->toBe(50.0)
        ->and($netral)->toBe(20)
        ->and(round(($netral / 60) * 100, 1))->toBe(33.3)
        ->and($positif)->toBe(10)
        ->and(round(($positif / 60) * 100, 1))->toBe(16.7);

    // KPI-07 Menunggu verifikasi: 12 Pending (8 sudah diteruskan PJ, 4 belum)
    $pending = $aspirations->where('status', AspirationStatus::Pending);
    $pendingForwarded = $pending->filter(fn (Aspiration $a): bool => $a->isForwarded());
    $pendingUnforwarded = $pending->reject(fn (Aspiration $a): bool => $a->isForwarded());

    expect($pending)->toHaveCount(12)
        ->and($pendingForwarded)->toHaveCount(8)
        ->and($pendingUnforwarded)->toHaveCount(4);

    // Rata-rata hari kerja kirim -> keputusan KS (target SOP <= 3 hari kerja)
    $decided = $aspirations->whereNotNull('decided_at');
    $avgFirstResponseDays = $decided
        ->map(fn (Aspiration $a): int => WorkingDays::workingDaysBetween($a->created_at, $a->decided_at))
        ->avg();

    expect($decided)->toHaveCount(48)
        ->and($avgFirstResponseDays)->toBeLessThanOrEqual(3.0);

    // KPI-08 Sebaran prioritas (56 yang sudah dicek PJ; 4 pending belum diteruskan bernilai null)
    $checkedByPj = $aspirations->whereNotNull('priority');
    $unchecked = $aspirations->whereNull('priority');

    $tinggi = $checkedByPj->where('priority', Priority::Tinggi)->count();
    $sedang = $checkedByPj->where('priority', Priority::Sedang)->count();
    $rendah = $checkedByPj->where('priority', Priority::Rendah)->count();

    expect($checkedByPj)->toHaveCount(56)
        ->and($unchecked)->toHaveCount(4)
        ->and($unchecked->every(fn (Aspiration $a): bool => $a->status === AspirationStatus::Pending && ! $a->isForwarded()))->toBeTrue()
        ->and($tinggi)->toBe(13)
        ->and(round(($tinggi / 56) * 100, 1))->toBe(23.2)
        ->and($sedang)->toBe(27)
        ->and(round(($sedang / 56) * 100, 1))->toBe(48.2)
        ->and($rendah)->toBe(16)
        ->and(round(($rendah / 56) * 100, 1))->toBe(28.6);
});

it('memenuhi KPI-09 backlog Okt-Des dengan tepat 3 tiket Tinggi lewat SLA pada 31 Des 2026', function (): void {
    $today = CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta');
    $octStart = CarbonImmutable::parse('2026-10-01 00:00:00', 'Asia/Jakarta');

    $backlog = Aspiration::query()
        ->whereIn('status', [
            AspirationStatus::Pending->value,
            AspirationStatus::Approved->value,
            AspirationStatus::InProgress->value,
        ])
        ->get();

    expect($backlog)->toHaveCount(22)
        ->and($backlog->where('status', AspirationStatus::Pending))->toHaveCount(12)
        ->and($backlog->where('status', AspirationStatus::Approved))->toHaveCount(4)
        ->and($backlog->where('status', AspirationStatus::InProgress))->toHaveCount(6)
        ->and($backlog->every(fn (Aspiration $a): bool => $a->created_at->greaterThanOrEqualTo($octStart)))->toBeTrue();

    $overdueBacklog = $backlog->filter(
        fn (Aspiration $a): bool => $a->sla_due_at !== null && $a->sla_due_at->lessThan($today)
    );

    expect($overdueBacklog)->toHaveCount(3)
        ->and($overdueBacklog->every(fn (Aspiration $a): bool => $a->priority === Priority::Tinggi))->toBeTrue();
});

it('memenuhi KPI-10 penyelesaian, KPI-11 ketercapaian SLA, KPI-12 penolakan, dan KPI-13 selesai berbukti', function (): void {
    $aspirations = Aspiration::query()->with('resolutionAttachments')->get();

    // KPI-10 Rasio penyelesaian: 50.0% (30/60)
    $resolved = $aspirations->where('status', AspirationStatus::Resolved);
    expect($resolved)->toHaveCount(30)
        ->and(round(($resolved->count() / 60) * 100, 1))->toBe(50.0);

    // KPI-11 Ketercapaian SLA: 80.0% (24/30)
    $onTime = $resolved->filter(
        fn (Aspiration $a): bool => $a->resolved_at !== null
            && $a->sla_due_at !== null
            && $a->resolved_at->lessThanOrEqualTo($a->sla_due_at)
    );

    expect($onTime)->toHaveCount(24)
        ->and(round(($onTime->count() / $resolved->count()) * 100, 1))->toBe(80.0);

    // KPI-12 Rasio penolakan: 13.3% (8/60) dengan rincian luar_wewenang 3, duplikat 3, tidak_jelas 2
    $rejected = $aspirations->where('status', AspirationStatus::Rejected);
    $reasons = $rejected
        ->groupBy(fn (Aspiration $a): string => $a->rejection_reason->value)
        ->map->count()
        ->all();

    expect($rejected)->toHaveCount(8)
        ->and(round(($rejected->count() / 60) * 100, 1))->toBe(13.3)
        ->and($reasons)->toEqualCanonicalizing([
            RejectionReason::LuarWewenang->value => 3,
            RejectionReason::Duplikat->value => 3,
            RejectionReason::TidakJelas->value => 2,
        ])
        ->and($rejected->every(fn (Aspiration $a): bool => filled($a->rejection_note)))->toBeTrue();

    // KPI-13 Selesai berbukti: 100% (30/30), memenuhi target SOP Tabel 7.4 (95%)
    $resolvedWithEvidence = $resolved->filter(
        fn (Aspiration $a): bool => $a->resolutionAttachments->isNotEmpty()
            && $a->resolutionAttachments->every(
                fn (Attachment $att): bool => $att->disk === (string) config('aspirasi.upload.disk', 'private')
            )
    );

    $kpi13Rate = round(($resolvedWithEvidence->count() / $resolved->count()) * 100, 1);

    expect($resolvedWithEvidence)->toHaveCount(30)
        ->and($kpi13Rate)->toBe(100.0)
        ->and($kpi13Rate)->toBeGreaterThanOrEqual(95.0);
});

it('mencatat riwayat proses aspiration_logs sesuai status dan bersifat deterministik serta idempoten', function (): void {
    $aspirations = Aspiration::query()->with('logs')->get();

    foreach ($aspirations as $aspiration) {
        $expectedLogCount = match ($aspiration->status) {
            AspirationStatus::Pending => $aspiration->isForwarded() ? 2 : 1,
            AspirationStatus::Rejected, AspirationStatus::Approved => 3,
            AspirationStatus::InProgress => 4,
            AspirationStatus::Resolved => 5,
        };

        expect($aspiration->logs)->toHaveCount($expectedLogCount)
            ->and($aspiration->logs->last()->to_status)->toBe($aspiration->status);
    }

    $snapshotBefore = Aspiration::query()
        ->orderBy('ticket_code')
        ->get(['ticket_code', 'status', 'sentiment', 'priority', 'created_at', 'sla_due_at', 'resolved_at'])
        ->toArray();

    // Menjalankan ulang DemoSeeder tidak boleh menduplikasi data
    $this->seed(DemoSeeder::class);

    expect(Aspiration::query()->count())->toBe(60)
        ->and(User::query()->count())->toBe(87);

    // Seed ulang dari database kosong menghasilkan data yang identik persis (mt_srand(2026))
    Aspiration::query()->delete();
    User::query()->delete();

    $this->seed(DemoSeeder::class);

    $snapshotAfter = Aspiration::query()
        ->orderBy('ticket_code')
        ->get(['ticket_code', 'status', 'sentiment', 'priority', 'created_at', 'sla_due_at', 'resolved_at'])
        ->toArray();

    expect($snapshotAfter)->toBe($snapshotBefore);
});
