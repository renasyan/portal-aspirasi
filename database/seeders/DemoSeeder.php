<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ActivationStatus;
use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Models\User;
use App\Support\TicketCode;
use App\Support\WorkingDays;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    private const TIMEZONE = 'Asia/Jakarta';

    private const CAT_AKADEMIK = 'Akademik dan Pembelajaran';

    private const CAT_FASILITAS = 'Fasilitas dan Infrastruktur';

    private const CAT_KESISWAAN = 'Kesiswaan dan Kedisiplinan';

    private const CAT_LINGKUNGAN = 'Lingkungan dan Kebersihan';

    private const CAT_KEAMANAN = 'Keamanan dan Kenyamanan';

    private const CAT_PELAYANAN = 'Pelayanan dan Informasi Sekolah';

    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CategorySeeder::class,
            SlaPolicySeeder::class,
            KpiTargetSeeder::class,
            HolidaySeeder::class,
        ]);

        if (User::query()->where('username', 'pj.demo')->exists()) {
            return;
        }

        mt_srand(2026);

        $passwordHash = Hash::make('password');

        [$pj, $ks] = $this->seedAdmins($passwordHash);
        $activeSubmitters = $this->seedSubmitters($pj, $passwordHash);

        $categories = Category::query()->pluck('id', 'name')->all();
        $slaDaysByPriority = [
            Priority::Tinggi->value => SlaPolicy::daysFor(Priority::Tinggi),
            Priority::Sedang->value => SlaPolicy::daysFor(Priority::Sedang),
            Priority::Rendah->value => SlaPolicy::daysFor(Priority::Rendah),
        ];

        $blueprints = $this->buildAspirationBlueprints();
        $this->assignSubmittersToBlueprints($blueprints, $activeSubmitters);

        usort(
            $blueprints,
            fn (array $a, array $b): int => $a['created_at']->getTimestamp() <=> $b['created_at']->getTimestamp()
        );

        $memoCounters = [];

        foreach ($blueprints as $index => $spec) {
            $categoryName = $spec['category'];
            $targetSentiment = $spec['sentiment'];
            $memoKey = $categoryName.'|'.$targetSentiment->value;
            $memoIndex = $memoCounters[$memoKey] ?? 0;
            $memoCounters[$memoKey] = $memoIndex + 1;

            $memo = $this->memoFor($categoryName, $targetSentiment, $memoIndex);
            $location = $this->locationFor($categoryName, $index);
            $classification = $this->classifyMemo($memo);

            $createdAt = $spec['created_at'];
            $ticketCode = TicketCode::generate($createdAt);
            $status = $spec['status'];
            $priority = $spec['priority'];
            $submitter = $spec['submitter'];

            $forwardedAt = null;
            $decidedAt = null;
            $decidedBy = null;
            $rejectionReason = null;
            $rejectionNote = null;
            $slaDueAt = null;
            $inProgressAt = null;
            $resolvedAt = null;
            $lastEventAt = $createdAt;

            if ($spec['forwarded']) {
                $forwardedAt = $this->nextWorkingTimestamp($createdAt, 1, 9, 12);
                $lastEventAt = $forwardedAt;
            }

            if ($status === AspirationStatus::Rejected) {
                $decidedAt = $this->nextWorkingTimestamp($forwardedAt, $spec['ks_days'], 10, 15);
                $decidedBy = $ks->id;
                $rejectionReason = $spec['rejection_reason'];
                $rejectionNote = $this->rejectionNoteFor($rejectionReason);
                $lastEventAt = $decidedAt;
            } elseif (in_array($status, [AspirationStatus::Approved, AspirationStatus::InProgress, AspirationStatus::Resolved], true)) {
                $decidedAt = $this->nextWorkingTimestamp($forwardedAt, $spec['ks_days'], 10, 14);
                $decidedBy = $ks->id;
                $slaDays = $slaDaysByPriority[$priority->value];
                $slaDueAt = WorkingDays::addWorkingDays($decidedAt, $slaDays);
                $lastEventAt = $decidedAt;

                if (in_array($status, [AspirationStatus::InProgress, AspirationStatus::Resolved], true)) {
                    $inProgressAt = $this->nextWorkingTimestamp($decidedAt, 1, 9, 14);
                    $lastEventAt = $inProgressAt;
                }

                if ($status === AspirationStatus::Resolved) {
                    $resolvedAt = $spec['on_time']
                        ? $this->nextWorkingTimestamp($decidedAt, max(1, $slaDays - 1), 11, 15)
                        : $this->nextWorkingTimestamp($slaDueAt, 2, 10, 15);
                    $lastEventAt = $resolvedAt;
                }
            }

            $aspiration = new Aspiration([
                'ticket_code' => $ticketCode,
                'user_id' => $submitter->id,
                'category_id' => $categories[$categoryName],
                'memo' => $memo,
                'location' => $location,
                'status' => $status,
                'sentiment' => $classification['sentiment'],
                'sentiment_confidence' => $classification['confidence'],
                'sentiment_model' => 'fake',
                'sentiment_corrected' => null,
                'priority_suggested' => $classification['urgency'],
                'priority' => $priority,
                'forwarded_at' => $forwardedAt,
                'decided_at' => $decidedAt,
                'decided_by' => $decidedBy,
                'rejection_reason' => $rejectionReason,
                'rejection_note' => $rejectionNote,
                'sla_due_at' => $slaDueAt,
                'resolved_at' => $resolvedAt,
            ]);
            $aspiration->created_at = $createdAt;
            $aspiration->updated_at = $lastEventAt;
            $aspiration->timestamps = false;
            $aspiration->save();

            $this->seedLogsForAspiration(
                aspiration: $aspiration,
                submitter: $submitter,
                pj: $pj,
                ks: $ks,
                createdAt: $createdAt,
                forwardedAt: $forwardedAt,
                decidedAt: $decidedAt,
                inProgressAt: $inProgressAt,
                resolvedAt: $resolvedAt,
                rejectionNote: $rejectionNote,
            );

            if ($status === AspirationStatus::Resolved) {
                $attachment = new Attachment([
                    'aspiration_id' => $aspiration->id,
                    'type' => Attachment::TYPE_EVIDENCE_RESOLUTION,
                    'disk' => (string) config('aspirasi.upload.disk', 'private'),
                    'path' => sprintf('aspirasi/2026/%s/bukti-%02d.jpg', $ticketCode, $index + 1),
                    'original_name' => sprintf('bukti-penyelesaian-%s.jpg', strtolower($ticketCode)),
                    'mime' => 'image/jpeg',
                    'size' => 145_000 + (($index + 1) * 1_250),
                ]);
                $attachment->created_at = $resolvedAt;
                $attachment->updated_at = $resolvedAt;
                $attachment->timestamps = false;
                $attachment->save();
            }
        }
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function seedAdmins(string $passwordHash): array
    {
        $baseTimestamp = CarbonImmutable::create(2026, 6, 15, 8, 0, 0, self::TIMEZONE);

        $pj = $this->createUser(
            username: 'pj.demo',
            name: 'Budi Santoso, S.Kom.',
            email: 'pj.demo@smkitbaitulaziz.sch.id',
            className: null,
            role: Role::Pj,
            status: ActivationStatus::Aktif,
            passwordHash: $passwordHash,
            createdAt: $baseTimestamp,
            activatedAt: $baseTimestamp,
            activatedBy: null,
        );

        $ks = $this->createUser(
            username: 'ks.demo',
            name: 'Drs. H. Ahmad Fauzi, M.Pd.',
            email: 'ks.demo@smkitbaitulaziz.sch.id',
            className: null,
            role: Role::Ks,
            status: ActivationStatus::Aktif,
            passwordHash: $passwordHash,
            createdAt: $baseTimestamp,
            activatedAt: $baseTimestamp,
            activatedBy: null,
        );

        return [$pj, $ks];
    }

    /**
     * Seeds 85 submitters: 60 active (40 siswa, 12 ortu, 8 guru), 20 belum_aktif, 5 menunggu_aktivasi.
     *
     * @return array{siswa: list<User>, ortu: list<User>, guru: list<User>}
     */
    private function seedSubmitters(User $pj, string $passwordHash): array
    {
        $classes = ['X RPL 1', 'X RPL 2', 'XI RPL 1', 'XI TKJ 1', 'XII RPL 1', 'XII TKJ 1'];
        $baseCreated = CarbonImmutable::create(2026, 6, 18, 9, 0, 0, self::TIMEZONE);
        $baseActivated = CarbonImmutable::create(2026, 6, 22, 10, 0, 0, self::TIMEZONE);

        $active = [
            Role::Siswa->value => [],
            Role::Ortu->value => [],
            Role::Guru->value => [],
        ];

        for ($i = 1; $i <= 40; $i++) {
            $active[Role::Siswa->value][] = $this->createUser(
                username: sprintf('001202600%04d', $i),
                name: sprintf('Siswa Demo %02d', $i),
                email: sprintf('siswa.demo.%02d@smkitbaitulaziz.sch.id', $i),
                className: $classes[($i - 1) % count($classes)],
                role: Role::Siswa,
                status: ActivationStatus::Aktif,
                passwordHash: $passwordHash,
                createdAt: $baseCreated,
                activatedAt: $baseActivated,
                activatedBy: $pj->id,
            );
        }

        for ($i = 1; $i <= 12; $i++) {
            $active[Role::Ortu->value][] = $this->createUser(
                username: sprintf('002202600%04d', $i),
                name: sprintf('Orang Tua Demo %02d', $i),
                email: sprintf('ortu.demo.%02d@smkitbaitulaziz.sch.id', $i),
                className: null,
                role: Role::Ortu,
                status: ActivationStatus::Aktif,
                passwordHash: $passwordHash,
                createdAt: $baseCreated,
                activatedAt: $baseActivated,
                activatedBy: $pj->id,
            );
        }

        for ($i = 1; $i <= 8; $i++) {
            $active[Role::Guru->value][] = $this->createUser(
                username: sprintf('198501012010011%03d', $i),
                name: sprintf('Guru Demo %02d, S.Pd.', $i),
                email: sprintf('guru.demo.%02d@smkitbaitulaziz.sch.id', $i),
                className: null,
                role: Role::Guru,
                status: ActivationStatus::Aktif,
                passwordHash: $passwordHash,
                createdAt: $baseCreated,
                activatedAt: $baseActivated,
                activatedBy: $pj->id,
            );
        }

        // 20 belum_aktif submitters (14 siswa, 4 ortu, 2 guru)
        for ($i = 41; $i <= 54; $i++) {
            $this->createUser(
                username: sprintf('001202600%04d', $i),
                name: sprintf('Siswa Belum Aktif %02d', $i - 40),
                email: sprintf('siswa.belumaktif.%02d@smkitbaitulaziz.sch.id', $i - 40),
                className: $classes[($i - 1) % count($classes)],
                role: Role::Siswa,
                status: ActivationStatus::BelumAktif,
                passwordHash: $passwordHash,
                createdAt: $baseCreated,
                activatedAt: null,
                activatedBy: null,
            );
        }

        for ($i = 13; $i <= 16; $i++) {
            $this->createUser(
                username: sprintf('002202600%04d', $i),
                name: sprintf('Orang Tua Belum Aktif %02d', $i - 12),
                email: sprintf('ortu.belumaktif.%02d@smkitbaitulaziz.sch.id', $i - 12),
                className: null,
                role: Role::Ortu,
                status: ActivationStatus::BelumAktif,
                passwordHash: $passwordHash,
                createdAt: $baseCreated,
                activatedAt: null,
                activatedBy: null,
            );
        }

        for ($i = 9; $i <= 10; $i++) {
            $this->createUser(
                username: sprintf('198501012010011%03d', $i),
                name: sprintf('Guru Belum Aktif %02d, S.Pd.', $i - 8),
                email: sprintf('guru.belumaktif.%02d@smkitbaitulaziz.sch.id', $i - 8),
                className: null,
                role: Role::Guru,
                status: ActivationStatus::BelumAktif,
                passwordHash: $passwordHash,
                createdAt: $baseCreated,
                activatedAt: null,
                activatedBy: null,
            );
        }

        // 5 menunggu_aktivasi submitters (3 siswa, 1 ortu, 1 guru)
        for ($i = 55; $i <= 57; $i++) {
            $this->createUser(
                username: sprintf('001202600%04d', $i),
                name: sprintf('Siswa Menunggu Aktivasi %02d', $i - 54),
                email: sprintf('siswa.menunggu.%02d@smkitbaitulaziz.sch.id', $i - 54),
                className: $classes[($i - 1) % count($classes)],
                role: Role::Siswa,
                status: ActivationStatus::MenungguAktivasi,
                passwordHash: $passwordHash,
                createdAt: $baseCreated,
                activatedAt: null,
                activatedBy: null,
            );
        }

        $this->createUser(
            username: '0022026000017',
            name: 'Orang Tua Menunggu Aktivasi 01',
            email: 'ortu.menunggu.01@smkitbaitulaziz.sch.id',
            className: null,
            role: Role::Ortu,
            status: ActivationStatus::MenungguAktivasi,
            passwordHash: $passwordHash,
            createdAt: $baseCreated,
            activatedAt: null,
            activatedBy: null,
        );

        $this->createUser(
            username: '198501012010011011',
            name: 'Guru Menunggu Aktivasi 01, S.Pd.',
            email: 'guru.menunggu.01@smkitbaitulaziz.sch.id',
            className: null,
            role: Role::Guru,
            status: ActivationStatus::MenungguAktivasi,
            passwordHash: $passwordHash,
            createdAt: $baseCreated,
            activatedAt: null,
            activatedBy: null,
        );

        return $active;
    }

    private function createUser(
        string $username,
        string $name,
        string $email,
        ?string $className,
        Role $role,
        ActivationStatus $status,
        string $passwordHash,
        CarbonImmutable $createdAt,
        ?CarbonImmutable $activatedAt,
        ?int $activatedBy,
    ): User {
        $user = new User([
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'class_name' => $className,
            'password' => $passwordHash,
            'activation_status' => $status,
            'activated_at' => $activatedAt,
            'activated_by' => $activatedBy,
        ]);
        $user->email_verified_at = $status === ActivationStatus::Aktif ? $createdAt : null;
        $user->created_at = $createdAt;
        $user->updated_at = $activatedAt ?? $createdAt;
        $user->timestamps = false;
        $user->save();
        $user->assignRole($role->value);

        return $user;
    }

    /**
     * Exact 60-ticket blueprint matching every dimension in docs/agents/demo-data.md:
     * - Months: Jul 6, Agu 12, Sep 10, Okt 12, Nov 12, Des 8
     * - Status: Resolved 30 (24 on-time), InProgress 6, Approved 4, Pending 12 (8 forwarded, 4 unforwarded), Rejected 8
     * - Categories: Akademik 18, Fasilitas 20, Kesiswaan 6, Lingkungan 6, Keamanan 5, Pelayanan 5
     * - Sentiments: Negatif 30, Netral 20, Positif 10
     * - Priorities (56 checked): Tinggi 13, Sedang 27, Rendah 16 (+ 4 null unforwarded Pending)
     * - Rejections (8): luar_wewenang 3, duplikat 3, tidak_jelas 2
     * - Backlog (22): all Okt-Des, exactly 3 Tinggi overdue on 2026-12-31
     *
     * @return list<array{
     *     created_at: CarbonImmutable,
     *     status: AspirationStatus,
     *     forwarded: bool,
     *     category: string,
     *     sentiment: Sentiment,
     *     priority: ?Priority,
     *     on_time: ?bool,
     *     rejection_reason: ?RejectionReason,
     *     ks_days: int,
     *     submitter?: User
     * }>
     */
    private function buildAspirationBlueprints(): array
    {
        $rows = [
            // === JULI 2026 (6: 5 Resolved, 1 Rejected) ===
            ['2026-07-02', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Tinggi, true, null, 1],
            ['2026-07-07', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Tinggi, false, null, 1],
            ['2026-07-13', AspirationStatus::Resolved, true, self::CAT_KESISWAAN, Sentiment::Netral, Priority::Sedang, true, null, 2],
            ['2026-07-17', AspirationStatus::Resolved, true, self::CAT_LINGKUNGAN, Sentiment::Negatif, Priority::Sedang, true, null, 1],
            ['2026-07-22', AspirationStatus::Resolved, true, self::CAT_KEAMANAN, Sentiment::Positif, Priority::Rendah, true, null, 2],
            ['2026-07-28', AspirationStatus::Rejected, true, self::CAT_PELAYANAN, Sentiment::Netral, Priority::Rendah, null, RejectionReason::LuarWewenang, 1],

            // === AGUSTUS 2026 (12: 10 Resolved, 2 Rejected) ===
            ['2026-08-03', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Tinggi, true, null, 1],
            ['2026-08-05', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Netral, Priority::Sedang, true, null, 2],
            ['2026-08-07', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Tinggi, true, null, 1],
            ['2026-08-10', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Sedang, false, null, 2],
            ['2026-08-12', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Netral, Priority::Sedang, true, null, 1],
            ['2026-08-14', AspirationStatus::Resolved, true, self::CAT_KESISWAAN, Sentiment::Positif, Priority::Rendah, true, null, 2],
            ['2026-08-19', AspirationStatus::Resolved, true, self::CAT_LINGKUNGAN, Sentiment::Negatif, Priority::Sedang, false, null, 1],
            ['2026-08-21', AspirationStatus::Resolved, true, self::CAT_KEAMANAN, Sentiment::Negatif, Priority::Tinggi, false, null, 1],
            ['2026-08-26', AspirationStatus::Resolved, true, self::CAT_PELAYANAN, Sentiment::Netral, Priority::Rendah, true, null, 2],
            ['2026-08-28', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Positif, Priority::Rendah, true, null, 1],
            ['2026-08-20', AspirationStatus::Rejected, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Tinggi, null, RejectionReason::Duplikat, 1],
            ['2026-08-31', AspirationStatus::Rejected, true, self::CAT_FASILITAS, Sentiment::Netral, Priority::Sedang, null, RejectionReason::TidakJelas, 2],

            // === SEPTEMBER 2026 (10: 8 Resolved, 2 Rejected) ===
            ['2026-09-02', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Sedang, false, null, 1],
            ['2026-09-04', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Netral, Priority::Sedang, true, null, 2],
            ['2026-09-08', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Tinggi, true, null, 1],
            ['2026-09-11', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Sedang, false, null, 1],
            ['2026-09-15', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Positif, Priority::Rendah, true, null, 2],
            ['2026-09-18', AspirationStatus::Resolved, true, self::CAT_KESISWAAN, Sentiment::Netral, Priority::Sedang, true, null, 1],
            ['2026-09-22', AspirationStatus::Resolved, true, self::CAT_KEAMANAN, Sentiment::Negatif, Priority::Sedang, true, null, 2],
            ['2026-09-25', AspirationStatus::Resolved, true, self::CAT_PELAYANAN, Sentiment::Positif, Priority::Rendah, true, null, 1],
            ['2026-09-14', AspirationStatus::Rejected, true, self::CAT_KESISWAAN, Sentiment::Negatif, Priority::Sedang, null, RejectionReason::LuarWewenang, 1],
            ['2026-09-29', AspirationStatus::Rejected, true, self::CAT_LINGKUNGAN, Sentiment::Netral, Priority::Rendah, null, RejectionReason::Duplikat, 2],

            // === OKTOBER 2026 (12: 5 Resolved, 2 Rejected, 5 Pending forwarded) ===
            ['2026-10-02', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Tinggi, true, null, 1],
            ['2026-10-06', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Netral, Priority::Sedang, true, null, 2],
            ['2026-10-09', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Sedang, true, null, 1],
            ['2026-10-13', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Netral, Priority::Rendah, true, null, 2],
            ['2026-10-16', AspirationStatus::Resolved, true, self::CAT_LINGKUNGAN, Sentiment::Netral, Priority::Sedang, true, null, 1],
            ['2026-10-12', AspirationStatus::Rejected, true, self::CAT_KEAMANAN, Sentiment::Negatif, Priority::Sedang, null, RejectionReason::Duplikat, 1],
            ['2026-10-19', AspirationStatus::Rejected, true, self::CAT_AKADEMIK, Sentiment::Positif, Priority::Rendah, null, RejectionReason::TidakJelas, 2],
            ['2026-10-21', AspirationStatus::Pending, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Tinggi, null, null, 1],
            ['2026-10-23', AspirationStatus::Pending, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Tinggi, null, null, 1],
            ['2026-10-26', AspirationStatus::Pending, true, self::CAT_FASILITAS, Sentiment::Netral, Priority::Sedang, null, null, 1],
            ['2026-10-28', AspirationStatus::Pending, true, self::CAT_KESISWAAN, Sentiment::Negatif, Priority::Sedang, null, null, 1],
            ['2026-10-30', AspirationStatus::Pending, true, self::CAT_PELAYANAN, Sentiment::Positif, Priority::Rendah, null, null, 1],

            // === NOVEMBER 2026 (12: 2 Resolved, 1 Rejected, 3 Pending forwarded, 3 Pending unforwarded, 1 Approved overdue, 2 InProgress overdue) ===
            ['2026-11-02', AspirationStatus::Resolved, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Rendah, true, null, 1],
            ['2026-11-04', AspirationStatus::Resolved, true, self::CAT_FASILITAS, Sentiment::Netral, Priority::Sedang, true, null, 2],
            ['2026-11-06', AspirationStatus::Rejected, true, self::CAT_FASILITAS, Sentiment::Netral, Priority::Sedang, null, RejectionReason::LuarWewenang, 1],
            ['2026-11-09', AspirationStatus::Pending, true, self::CAT_AKADEMIK, Sentiment::Netral, Priority::Sedang, null, null, 1],
            ['2026-11-11', AspirationStatus::Pending, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Sedang, null, null, 1],
            ['2026-11-13', AspirationStatus::Pending, true, self::CAT_LINGKUNGAN, Sentiment::Positif, Priority::Rendah, null, null, 1],
            ['2026-11-16', AspirationStatus::Pending, false, self::CAT_AKADEMIK, Sentiment::Negatif, null, null, null, 1],
            ['2026-11-19', AspirationStatus::Pending, false, self::CAT_FASILITAS, Sentiment::Netral, null, null, null, 1],
            ['2026-11-24', AspirationStatus::Pending, false, self::CAT_KESISWAAN, Sentiment::Positif, null, null, null, 1],
            // 3 High-priority backlog tickets overdue on 2026-12-31
            ['2026-11-18', AspirationStatus::Approved, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Tinggi, null, null, 1],
            ['2026-11-23', AspirationStatus::InProgress, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Tinggi, null, null, 1],
            ['2026-11-26', AspirationStatus::InProgress, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Tinggi, null, null, 1],

            // === DESEMBER 2026 (8: 1 Pending unforwarded, 3 Approved on-track, 4 InProgress on-track) ===
            ['2026-12-09', AspirationStatus::InProgress, true, self::CAT_AKADEMIK, Sentiment::Positif, Priority::Rendah, null, null, 1],
            ['2026-12-11', AspirationStatus::Approved, true, self::CAT_KEAMANAN, Sentiment::Netral, Priority::Rendah, null, null, 1],
            ['2026-12-15', AspirationStatus::InProgress, true, self::CAT_FASILITAS, Sentiment::Netral, Priority::Rendah, null, null, 1],
            ['2026-12-17', AspirationStatus::InProgress, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Sedang, null, null, 1],
            ['2026-12-18', AspirationStatus::Approved, true, self::CAT_AKADEMIK, Sentiment::Negatif, Priority::Sedang, null, null, 1],
            ['2026-12-21', AspirationStatus::InProgress, true, self::CAT_FASILITAS, Sentiment::Negatif, Priority::Sedang, null, null, 1],
            ['2026-12-22', AspirationStatus::Approved, true, self::CAT_LINGKUNGAN, Sentiment::Netral, Priority::Sedang, null, null, 1],
            ['2026-12-30', AspirationStatus::Pending, false, self::CAT_PELAYANAN, Sentiment::Negatif, null, null, null, 1],
        ];

        $blueprints = [];

        foreach ($rows as $row) {
            [$dateString, $status, $forwarded, $category, $sentiment, $priority, $onTime, $rejectionReason, $ksDays] = $row;

            $hour = mt_rand(8, 15);
            $minute = mt_rand(0, 59);
            $createdAt = CarbonImmutable::parse($dateString, self::TIMEZONE)->setTime($hour, $minute, 0);

            $blueprints[] = [
                'created_at' => $createdAt,
                'status' => $status,
                'forwarded' => $forwarded,
                'category' => $category,
                'sentiment' => $sentiment,
                'priority' => $priority,
                'on_time' => $onTime,
                'rejection_reason' => $rejectionReason,
                'ks_days' => $ksDays,
            ];
        }

        return $blueprints;
    }

    /**
     * Assigns each of the 60 active submitters to exactly one blueprint while strictly honoring role-category rules:
     * - Guru (8): 4 Akademik + 4 Fasilitas
     * - Ortu (12): 4 Akademik + 4 Fasilitas + 2 Keamanan + 2 Pelayanan
     * - Siswa (40): remaining 10 Akademik + 12 Fasilitas + 6 Kesiswaan + 6 Lingkungan + 3 Keamanan + 3 Pelayanan
     *
     * @param  list<array<string, mixed>>  $blueprints
     * @param  array{siswa: list<User>, ortu: list<User>, guru: list<User>}  $activeSubmitters
     */
    private function assignSubmittersToBlueprints(array &$blueprints, array $activeSubmitters): void
    {
        $guruQueue = $activeSubmitters[Role::Guru->value];
        $ortuQueue = $activeSubmitters[Role::Ortu->value];
        $siswaQueue = $activeSubmitters[Role::Siswa->value];

        $guruQuotas = [
            self::CAT_AKADEMIK => 4,
            self::CAT_FASILITAS => 4,
        ];

        $ortuQuotas = [
            self::CAT_AKADEMIK => 4,
            self::CAT_FASILITAS => 4,
            self::CAT_KEAMANAN => 2,
            self::CAT_PELAYANAN => 2,
        ];

        foreach ($blueprints as &$blueprint) {
            $category = $blueprint['category'];

            if (($guruQuotas[$category] ?? 0) > 0) {
                $blueprint['submitter'] = array_shift($guruQueue);
                $guruQuotas[$category]--;
            } elseif (($ortuQuotas[$category] ?? 0) > 0) {
                $blueprint['submitter'] = array_shift($ortuQueue);
                $ortuQuotas[$category]--;
            } else {
                $blueprint['submitter'] = array_shift($siswaQueue);
            }
        }
        unset($blueprint);
    }

    /**
     * Deterministic classifier matching FakeClassifier specification in docs/agents/sentiment-api.md.
     *
     * @return array{sentiment: Sentiment, urgency: Priority, confidence: float}
     */
    private function classifyMemo(string $memo): array
    {
        $normalized = mb_strtolower($memo);

        foreach (['rusak', 'mati', 'terganggu'] as $keyword) {
            if (str_contains($normalized, $keyword)) {
                return [
                    'sentiment' => Sentiment::Negatif,
                    'urgency' => Priority::Tinggi,
                    'confidence' => round(0.86 + (mt_rand(0, 9) / 100), 4),
                ];
            }
        }

        foreach (['terima kasih', 'bagus'] as $keyword) {
            if (str_contains($normalized, $keyword)) {
                return [
                    'sentiment' => Sentiment::Positif,
                    'urgency' => Priority::Rendah,
                    'confidence' => round(0.85 + (mt_rand(0, 9) / 100), 4),
                ];
            }
        }

        return [
            'sentiment' => Sentiment::Netral,
            'urgency' => Priority::Sedang,
            'confidence' => round(0.78 + (mt_rand(0, 10) / 100), 4),
        ];
    }

    private function nextWorkingTimestamp(CarbonImmutable $start, int $workingDays, int $minHour, int $maxHour): CarbonImmutable
    {
        $date = WorkingDays::addWorkingDays($start, $workingDays);

        return $date->setTime(mt_rand($minHour, $maxHour), mt_rand(0, 59), 0);
    }

    private function seedLogsForAspiration(
        Aspiration $aspiration,
        User $submitter,
        User $pj,
        User $ks,
        CarbonImmutable $createdAt,
        ?CarbonImmutable $forwardedAt,
        ?CarbonImmutable $decidedAt,
        ?CarbonImmutable $inProgressAt,
        ?CarbonImmutable $resolvedAt,
        ?string $rejectionNote,
    ): void {
        $this->createLog($aspiration, null, AspirationStatus::Pending, $submitter->id, 'Aspirasi dikirim oleh pengirim.', $createdAt);

        if ($forwardedAt !== null) {
            $this->createLog(
                $aspiration,
                AspirationStatus::Pending,
                AspirationStatus::Pending,
                $pj->id,
                'Dicek ulang PJ, prioritas ditetapkan, dan diteruskan ke Kepala Sekolah.',
                $forwardedAt
            );
        }

        if ($aspiration->status === AspirationStatus::Rejected && $decidedAt !== null) {
            $this->createLog(
                $aspiration,
                AspirationStatus::Pending,
                AspirationStatus::Rejected,
                $ks->id,
                $rejectionNote ?? 'Aspirasi ditolak oleh Kepala Sekolah.',
                $decidedAt
            );

            return;
        }

        if ($decidedAt !== null && in_array($aspiration->status, [AspirationStatus::Approved, AspirationStatus::InProgress, AspirationStatus::Resolved], true)) {
            $this->createLog(
                $aspiration,
                AspirationStatus::Pending,
                AspirationStatus::Approved,
                $ks->id,
                'Aspirasi disetujui Kepala Sekolah untuk ditindaklanjuti.',
                $decidedAt
            );
        }

        if ($inProgressAt !== null && in_array($aspiration->status, [AspirationStatus::InProgress, AspirationStatus::Resolved], true)) {
            $this->createLog(
                $aspiration,
                AspirationStatus::Approved,
                AspirationStatus::InProgress,
                $pj->id,
                'Tindak lanjut lapangan sedang dilaksanakan oleh Unit PJ.',
                $inProgressAt
            );
        }

        if ($resolvedAt !== null && $aspiration->status === AspirationStatus::Resolved) {
            $this->createLog(
                $aspiration,
                AspirationStatus::InProgress,
                AspirationStatus::Resolved,
                $pj->id,
                'Penanganan selesai dilaksanakan dan bukti penyelesaian telah diunggah.',
                $resolvedAt
            );
        }
    }

    private function createLog(
        Aspiration $aspiration,
        ?AspirationStatus $fromStatus,
        AspirationStatus $toStatus,
        int $actorId,
        string $note,
        CarbonImmutable $createdAt,
    ): void {
        $log = new AspirationLog([
            'aspiration_id' => $aspiration->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actorId,
            'note' => $note,
            'created_at' => $createdAt,
        ]);
        $log->timestamps = false;
        $log->save();
    }

    private function memoFor(string $category, Sentiment $sentiment, int $index): string
    {
        $catalog = [
            self::CAT_AKADEMIK => [
                Sentiment::Negatif->value => [
                    'Mau praktik pemrograman web di Lab RPL 1, tapi jaringan lokal mati sehingga kegiatan KBM terganggu.',
                    'Mau menyimak materi basis data, tapi proyektor kelas rusak dan tampilan kode tidak terbaca.',
                    'Mau ujian praktik jaringan, tapi komputer meja belakang mati mendadak sehingga siswa terganggu.',
                    'Mau mengikuti pelajaran produktif, tapi modul digital gagal diakses dan praktikum terganggu.',
                ],
                Sentiment::Netral->value => [
                    'Mohon penyesuaian jadwal praktikum bengkel RPL agar pembagian sesi kelas XI lebih merata.',
                    'Usulan penambahan buku referensi pemrograman Laravel terbaru di perpustakaan sekolah untuk semester depan.',
                    'Mohon informasi jadwal bimbingan persiapan uji kompetensi keahlian bagi kelas XII bulan ini.',
                ],
                Sentiment::Positif->value => [
                    'Terima kasih kepada guru produktif atas bimbingan proyek aplikasi yang sangat membantu pemahaman siswa.',
                    'Metode praktik langsung di laboratorium sangat bagus dan membuat materi jaringan lebih mudah dipahami.',
                ],
            ],
            self::CAT_FASILITAS => [
                Sentiment::Negatif->value => [
                    'Mau belajar di ruang XII RPL 1, tapi pendingin ruangan rusak sehingga suhu kelas panas dan fokus terganggu.',
                    'Mau praktik perakitan jaringan, tapi sakelar lampu Lab TKJ mati sehingga ruangan gelap dan terganggu.',
                    'Mau menggunakan kamar mandi lantai dua, tapi keran air rusak dan lantai licin sehingga siswa terganggu.',
                    'Mau mengerjakan tugas di perpustakaan, tapi stopkontak meja baca rusak dan aliran listrik mati.',
                ],
                Sentiment::Netral->value => [
                    'Mohon penambahan rak penyimpanan alat praktik di Lab TKJ 2 untuk menata kabel dan perangkat uji.',
                    'Usulan pemasangan papan penunjuk arah ruang kelas baru di gedung timur bagi tamu dan siswa baru.',
                    'Mohon pengecekan berkala ketersediaan kursi cadangan pada ruang kelas XI sebelum pekan evaluasi.',
                ],
                Sentiment::Positif->value => [
                    'Terima kasih atas pembaruan kursi dan meja baru di laboratorium komputer yang kini jauh lebih nyaman.',
                    'Penataan ruang praktik jaringan baru sangat bagus dan rapi untuk mendukung kegiatan belajar harian.',
                ],
            ],
            self::CAT_KESISWAAN => [
                Sentiment::Negatif->value => [
                    'Mau mengikuti latihan ekstrakurikuler robotika, tapi jadwal pemakaian aula bentrok sehingga latihan terganggu.',
                    'Mau koordinasi kegiatan OSIS sepulang sekolah, tapi pengeras suara lapangan rusak sehingga pengumuman tidak jelas.',
                ],
                Sentiment::Netral->value => [
                    'Mohon penyelarasan jadwal kegiatan ekstrakurikuler olahraga agar tidak bersamaan dengan jadwal piket kelas.',
                    'Usulan sosialisasi tata tertib seragam praktik pada awal semester agar seluruh siswa memiliki acuan jelas.',
                ],
                Sentiment::Positif->value => [
                    'Terima kasih kepada pembina kesiswaan atas pendampingan lomba keterampilan siswa tingkat kabupaten.',
                    'Program pembinaan kedisiplinan pagi di gerbang sekolah sangat bagus dan menumbuhkan kebiasaan tepat waktu.',
                ],
            ],
            self::CAT_LINGKUNGAN => [
                Sentiment::Negatif->value => [
                    'Mau beristirahat di taman tengah, tapi saluran air tersumbat dan bau sehingga kenyamanan kelas terganggu.',
                    'Mau membuang sampah terpilah di koridor, tapi tempat sampah organik rusak dan tidak bertutup.',
                ],
                Sentiment::Netral->value => [
                    'Mohon penambahan titik tempat sampah terpilah di dekat kantin dan lapangan upacara sekolah.',
                    'Usulan jadwal kerja bakti penghijauan taman depan kelas setiap Jumat pekan kedua.',
                ],
                Sentiment::Positif->value => [
                    'Terima kasih kepada petugas kebersihan yang menjaga halaman dan koridor sekolah selalu bersih setiap pagi.',
                ],
            ],
            self::CAT_KEAMANAN => [
                Sentiment::Negatif->value => [
                    'Mau memarkir kendaraan siswa saat sore hari, tapi lampu penerangan area parkir mati sehingga keamanan terganggu.',
                    'Mau melintas di gerbang belakang, tapi kunci pagar rusak dan membuat pengawasan area parkir terganggu.',
                ],
                Sentiment::Netral->value => [
                    'Mohon penataan ulang jalur antar-jemput orang tua di depan gerbang agar arus keluar masuk lebih tertib.',
                    'Usulan penambahan rambu batas kecepatan kendaraan di area halaman depan sekolah saat jam pulang.',
                ],
                Sentiment::Positif->value => [
                    'Terima kasih kepada petugas keamanan sekolah yang sigap membantu penyeberangan siswa setiap pagi dan sore.',
                ],
            ],
            self::CAT_PELAYANAN => [
                Sentiment::Negatif->value => [
                    'Mau mengurus surat keterangan aktif belajar di tata usaha, tapi printer loket rusak sehingga layanan terganggu.',
                ],
                Sentiment::Netral->value => [
                    'Mohon penyediaan jadwal layanan loket administrasi siswa yang jelas pada papan pengumuman utama.',
                    'Usulan pembaruan kalender kegiatan akademik semester ganjil agar orang tua dapat memantau agenda sekolah.',
                ],
                Sentiment::Positif->value => [
                    'Terima kasih kepada staf tata usaha yang melayani permintaan legalisir berkas siswa dengan cepat dan ramah.',
                    'Penyampaian pengumuman kegiatan sekolah melalui wali kelas sangat bagus dan mudah diikuti orang tua.',
                ],
            ],
        ];

        $options = $catalog[$category][$sentiment->value];

        return $options[$index % count($options)];
    }

    private function locationFor(string $category, int $index): string
    {
        $locations = [
            self::CAT_AKADEMIK => ['Lab RPL 1', 'Lab TKJ 2', 'Ruang XII RPL 1', 'Perpustakaan Sekolah'],
            self::CAT_FASILITAS => ['Gedung A Lantai 2', 'Lab TKJ 1', 'Ruang XI RPL 1', 'Kamar Mandi Timur'],
            self::CAT_KESISWAAN => ['Aula Sekolah', 'Lapangan Upacara', 'Ruang OSIS'],
            self::CAT_LINGKUNGAN => ['Taman Tengah', 'Koridor Gedung B', 'Area Kantin'],
            self::CAT_KEAMANAN => ['Area Parkir Siswa', 'Gerbang Utama', 'Gerbang Belakang'],
            self::CAT_PELAYANAN => ['Ruang Tata Usaha', 'Lobi Administrasi'],
        ];

        $options = $locations[$category];

        return $options[$index % count($options)];
    }

    private function rejectionNoteFor(RejectionReason $reason): string
    {
        return match ($reason) {
            RejectionReason::LuarWewenang => 'Aspirasi menyangkut kewenangan instansi di luar pengelolaan SMK IT Baitul Aziz.',
            RejectionReason::Duplikat => 'Keluhan yang sama telah tercatat dan sedang ditangani pada tiket sebelumnya.',
            RejectionReason::TidakJelas => 'Uraian lokasi dan kendala belum cukup rinci untuk ditindaklanjuti; silakan ajukan kembali dengan detail lengkap.',
            RejectionReason::TidakRelevan => 'Aspirasi tidak berkaitan dengan kegiatan belajar mengajar, fasilitas, atau layanan sekolah.',
            RejectionReason::TidakPantas => 'Isi aspirasi melanggar ketentuan etika penyampaian aspirasi sekolah.',
        };
    }
}
