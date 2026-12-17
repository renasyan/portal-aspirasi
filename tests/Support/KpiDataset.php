<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Builds a random but internally consistent set of aspirations for KPI tests.
 * The same seed always produces the same data, so a failing seed can be replayed.
 *
 * Requires RoleSeeder and CategorySeeder to have run.
 */
final class KpiDataset
{
    public const FROM = '2026-07-01';

    public const TO = '2026-12-31';

    /**
     * @return list<Aspiration>
     */
    public static function make(int $seed, int $count = 120): array
    {
        mt_srand($seed);

        $tz = 'Asia/Jakarta';
        $start = CarbonImmutable::parse(self::FROM.' 00:00:00', $tz);
        $categories = Category::query()->get();
        $submitters = [
            Role::Siswa->value => User::factory()->count(4)->siswa()->create()->all(),
            Role::Ortu->value => User::factory()->count(2)->ortu()->create()->all(),
            Role::Guru->value => User::factory()->count(2)->guru()->create()->all(),
        ];
        $statuses = AspirationStatus::cases();
        $sentiments = Sentiment::cases();
        $priorities = Priority::cases();
        $reasons = RejectionReason::cases();

        $created = [];
        for ($i = 0; $i < $count; $i++) {
            $roleValue = array_keys($submitters)[mt_rand(0, 2)];
            $user = $submitters[$roleValue][mt_rand(0, count($submitters[$roleValue]) - 1)];
            $allowed = $categories->filter(fn (Category $c): bool => $c->supportsRole(Role::from($roleValue)))->values();
            $category = $allowed[mt_rand(0, $allowed->count() - 1)];

            $submittedAt = $start->addDays(mt_rand(0, 183))->setTime(mt_rand(6, 21), mt_rand(0, 59), mt_rand(0, 59));
            $status = $statuses[mt_rand(0, count($statuses) - 1)];
            $forwarded = $status !== AspirationStatus::Pending || mt_rand(0, 1) === 1;

            $sentiment = mt_rand(1, 10) === 1 ? null : $sentiments[mt_rand(0, 2)];
            $corrected = $sentiment !== null && mt_rand(1, 6) === 1 ? $sentiments[mt_rand(0, 2)] : null;

            $forwardedAt = $forwarded ? $submittedAt->addHours(mt_rand(1, 48)) : null;
            $decidedAt = $status === AspirationStatus::Pending ? null : $forwardedAt->addHours(mt_rand(1, 72));
            $hasSla = in_array($status, [AspirationStatus::Approved, AspirationStatus::InProgress, AspirationStatus::Resolved], true);
            $slaDueAt = $hasSla ? $decidedAt->addDays(mt_rand(2, 12)) : null;
            $resolvedAt = $status === AspirationStatus::Resolved ? $decidedAt->addDays(mt_rand(1, 16)) : null;

            $aspiration = Aspiration::factory()->create([
                'user_id' => $user->id,
                'category_id' => $category->id,
                'memo' => "Aspirasi uji nomor {$i} tentang kondisi kelas dan fasilitas sekolah.",
                'status' => $status,
                'sentiment' => $sentiment,
                'sentiment_confidence' => $sentiment ? round(mt_rand(50, 100) / 100, 4) : null,
                'sentiment_model' => $sentiment ? 'uji' : null,
                'sentiment_corrected' => $corrected,
                'priority_suggested' => mt_rand(0, 3) === 0 ? null : $priorities[mt_rand(0, 2)],
                'priority' => $forwarded ? $priorities[mt_rand(0, 2)] : null,
                'forwarded_at' => $forwardedAt,
                'decided_at' => $decidedAt,
                'rejection_reason' => $status === AspirationStatus::Rejected ? $reasons[mt_rand(0, count($reasons) - 1)] : null,
                'rejection_note' => $status === AspirationStatus::Rejected ? 'Catatan penolakan uji.' : null,
                'sla_due_at' => $slaDueAt,
                'resolved_at' => $resolvedAt,
            ]);
            $aspiration->created_at = $submittedAt;
            $aspiration->save();

            // Most resolved tickets carry evidence; a few do not, so KPI-13 is not always 100%.
            if ($status === AspirationStatus::Resolved && mt_rand(1, 5) !== 1) {
                Attachment::factory()->resolutionEvidence()->for($aspiration)->create();
            }

            $created[] = $aspiration;
        }

        return $created;
    }
}
