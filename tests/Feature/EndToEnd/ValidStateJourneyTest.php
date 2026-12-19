<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Sentiment;
use App\Jobs\ClassifySentiment;
use App\Mail\AccountActivationMail;
use App\Models\Aspiration;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\User;
use App\Support\SlaStatus;
use Carbon\CarbonImmutable;
use Database\Seeders\CategorySeeder;
use Database\Seeders\KpiTargetSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
 * Skenario end-to-end "semua state sah" (happy path): setiap state dan transisi sah di SM-1 sampai SM-6
 * dilewati minimal sekali, TANPA percobaan error atau akses ilegal. Percobaan yang harus ditolak
 * ada di AspirationJourneyTest (E2E-01..08) dan AspirationTransitionMatrixTest.
 * Rancangan & peta cakupan: docs/testing/state-transition-test-design.md Bagian 8.7.
 */

const VS_INDOBERT = 'http://indobert.test:8001/predict';

beforeEach(function (): void {
    app()->setLocale('id');
    $this->seed([RoleSeeder::class, CategorySeeder::class, SlaPolicySeeder::class, KpiTargetSeeder::class]);
    Storage::fake('private');
    Notification::fake();
    Mail::fake();
    Http::preventStrayRequests();

    config([
        'aspirasi.sentiment.driver' => 'indobert',
        'aspirasi.sentiment.indobert_url' => VS_INDOBERT,
        'aspirasi.sentiment.api_key' => 'kunci-vs',
    ]);

    // Stand-in for the IndoBERT service (contract docs/agents/sentiment-api.md), labelling by keyword.
    Http::fake([VS_INDOBERT => function (HttpRequest $request) {
        $text = mb_strtolower((string) $request['text']);
        [$label, $score] = match (true) {
            str_contains($text, 'terima kasih'), str_contains($text, 'senang') => ['positif', 0.96],
            str_contains($text, 'mati'), str_contains($text, 'rusak') => ['negatif', 0.94],
            default => ['netral', 0.88],
        };
        $others = (1 - $score) / 2;

        return Http::response([
            'version' => '1', 'id' => $request['id'], 'label' => $label,
            'scores' => array_merge(['positif' => $others, 'netral' => $others, 'negatif' => $others], [$label => $score]),
            'urgency' => null, 'model' => 'indobert-vs',
        ]);
    }]);

    $this->pj = User::factory()->pj()->create(['name' => 'Pak PJ']);
    $this->ks = User::factory()->ks()->create(['name' => 'Bu Kepsek']);
    $this->category = fn (string $name): int => Category::query()->where('name', $name)->value('id');
    $this->at = fn (string $wib) => $this->travelTo(CarbonImmutable::parse($wib, 'Asia/Jakarta'));
    $this->sla = fn (Aspiration $a): string => SlaStatus::for($a->refresh())->state;
});

/**
 * @param  array<string, mixed>  $fields
 */
function vsSubmit(object $test, User $submitter, array $fields): Aspiration
{
    $test->actingAs($submitter)->get(route('pengirim.aspirations.create'))->assertOk();
    $response = $test->actingAs($submitter)->post(route('pengirim.aspirations.store'), $fields);

    $aspiration = Aspiration::query()->latest('id')->firstOrFail();
    $response->assertRedirect(route('pengirim.history.show', $aspiration));

    return $aspiration;
}

/**
 * Register through the public form; returns the activation link e-mailed to $email.
 */
function vsRegister(object $test, string $accountType, string $identifier, string $email): string
{
    $test->post(route('register'), ['account_type' => $accountType, 'identifier' => $identifier])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    $url = null;
    Mail::assertSent(AccountActivationMail::class, function (AccountActivationMail $mail) use ($email, &$url): bool {
        if (! $mail->hasTo($email)) {
            return false;
        }
        $url = $mail->activationUrl;

        return true;
    });

    return (string) $url;
}

function vsSetPassword(object $test, string $link, string $email, string $password): TestResponse
{
    preg_match('#reset-password/([^?]+)#', $link, $token);
    $test->get($link)->assertOk();

    return $test->post(route('password.store'), [
        'token' => $token[1], 'email' => $email,
        'password' => $password, 'password_confirmation' => $password,
    ]);
}

function vsLogin(object $test, string $username, string $password, string $home): void
{
    auth()->logout();
    $test->post(route('login'), ['username' => $username, 'password' => $password])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route($home));
}

/**
 * @return array<string, mixed>
 */
function vsKpi(object $test, User $viewer): array
{
    return $test->actingAs($viewer)
        ->get(route('admin.kpi.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
        ->assertOk()
        ->viewData('kpi');
}

it('VS-01 akun: A0 → A1 (form & CSV) → ubah email → registrasi → A3 → login/logout → lupa sandi tetap A3', function (): void {
    ($this->at)('2026-11-02 07:30');
    vsLogin($this, (string) $this->pj->username, 'password', 'admin.beranda');            // SM-5 G → AP

    // U1a: PJ menambah siswa lewat form Tambah akun.
    $this->post(route('admin.accounts.store'), [
        'role' => 'siswa', 'identifier' => '0026101001', 'name' => 'Nayla Putri',
        'email' => 'nayla.putri@gmail.com', 'class_name' => 'X RPL 1',
    ])->assertSessionHasNoErrors();

    // U1b: PJ mengimpor orang tua Nayla dan seorang guru dari template CSV.
    $this->get(route('admin.accounts.template'))->assertOk();
    $csv = "peran,nisn_nip,nama,email,kelas\n"
        ."ortu,0026101001,Rudi Hartono,rudi.hartono@gmail.com,\n"
        ."guru,198905122019031004,Anisa Rahma,anisa.rahma@gmail.com,\n";
    $this->post(route('admin.accounts.import'), ['file' => UploadedFile::fake()->createWithContent('akun.csv', $csv)])
        ->assertSessionHas('status', fn (string $s): bool => str_contains($s, '2 akun baru'))
        ->assertSessionHas('import_errors', []);

    $nayla = User::query()->where('username', '0010026101001')->firstOrFail();
    $rudi = User::query()->where('username', '0020026101001')->firstOrFail();
    $anisa = User::query()->where('username', '198905122019031004')->firstOrFail();
    foreach ([$nayla, $rudi, $anisa] as $u) {
        expect($u->activation_status)->toBe(ActivationStatus::BelumAktif);              // A1
    }

    // A1 → A1: PJ memperbarui email Rudi (orang tua mengganti alamat).
    $this->patch(route('admin.accounts.email', $rudi), ['email' => 'rudi.hartono.baru@gmail.com'])
        ->assertSessionHasNoErrors();
    expect($rudi->refresh()->email)->toBe('rudi.hartono.baru@gmail.com');
    $this->get(route('admin.beranda'))->assertSee('0 dari 3 akun aktif');
    $this->post(route('logout'))->assertRedirect();                                      // SM-5 AP → G
    $this->assertGuest();

    // Registrasi (A1, kirim tautan) → U2 simpan sandi (A1 → A3) untuk tiga peran.
    ($this->at)('2026-11-02 19:00');
    $accounts = [
        ['siswa', '0026101001', 'nayla.putri@gmail.com', 'NaylaRPL2026!', $nayla],
        ['ortu', '0026101001', 'rudi.hartono.baru@gmail.com', 'AyahNayla2026!', $rudi],
        ['guru', '198905122019031004', 'anisa.rahma@gmail.com', 'BuAnisa2026!', $anisa],
    ];
    foreach ($accounts as [$type, $id, $email, $password, $user]) {
        $link = vsRegister($this, $type, $id, $email);
        vsSetPassword($this, $link, $email, $password)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('register.activated'));
        expect($user->refresh()->activation_status)->toBe(ActivationStatus::Aktif)    // A3
            ->and($user->activated_at)->not->toBeNull()
            ->and($user->activated_by)->toBeNull();

        vsLogin($this, (string) $user->username, $password, 'pengirim.home');           // SM-5 G → P
        $this->assertAuthenticatedAs($user);
        $this->get(route('pengirim.home'))->assertOk();
        $this->post(route('logout'))->assertRedirect();                                  // SM-5 P → G
    }

    // U5: Nayla lupa sandi → atur ulang → tetap A3, activated_at tidak berubah.
    ($this->at)('2026-11-20 06:45');
    $activatedAt = $nayla->refresh()->activated_at->toIso8601String();
    $this->post(route('password.email'), ['email' => 'nayla.putri@gmail.com'])->assertSessionHasNoErrors();
    $token = null;
    Notification::assertSentTo($nayla, ResetPassword::class, function (ResetPassword $n) use (&$token): bool {
        $token = $n->token;

        return true;
    });
    $this->get(route('password.reset', ['token' => $token, 'email' => 'nayla.putri@gmail.com']))->assertOk();
    $this->post(route('password.store'), [
        'token' => $token, 'email' => 'nayla.putri@gmail.com',
        'password' => 'NaylaBaru2026!', 'password_confirmation' => 'NaylaBaru2026!',
    ])->assertSessionHasNoErrors();
    expect($nayla->refresh()->activation_status)->toBe(ActivationStatus::Aktif)
        ->and($nayla->activated_at->toIso8601String())->toBe($activatedAt);
    vsLogin($this, '0010026101001', 'NaylaBaru2026!', 'pengirim.home');

    $this->actingAs($this->pj)->get(route('admin.beranda'))->assertSee('3 dari 3 akun aktif');
});

it('VS-02 keluhan jalur lengkap: S0→S1→S2→S3→S4→S4→S5 · N0→N1→N2 · Q0→Q1→Q2→Q4 · lampiran L1', function (): void {
    $siswa = User::factory()->siswa()->create(['name' => 'Fikri Siswa']);

    // T1 (S0 → S1). Antrean belum jalan → N0 "belum terklasifikasi".
    ($this->at)('2026-11-02 08:00');
    Queue::fake([ClassifySentiment::class]);
    $a = vsSubmit($this, $siswa, [
        'category_id' => ($this->category)('Lingkungan dan Kebersihan'),
        'memo' => 'Wifi di perpustakaan sering putus saat jam istirahat, jadi susah cari materi.',
        'location' => 'Perpustakaan',
        'attachment' => UploadedFile::fake()->image('wifi.jpg', 800, 600),
    ]);
    Queue::assertPushed(ClassifySentiment::class);
    expect($a->status)->toBe(AspirationStatus::Pending)->and($a->forwarded_at)->toBeNull()   // S1
        ->and($a->sentiment)->toBeNull()->and($a->sentiment_corrected)->toBeNull()          // N0
        ->and($a->sla_due_at)->toBeNull();                                                   // Q0
    expect(vsKpi($this, $this->pj)['kpi05']['unclassified']['count'])->toBe(1);

    // C1 (N0 → N1): worker memproses job yang tadi masuk antrean, IndoBERT memberi label.
    Queue::pushed(ClassifySentiment::class)->each(fn (ClassifySentiment $job) => app()->call([$job, 'handle']));
    expect($a->refresh()->sentiment)->toBe(Sentiment::Netral)->and($a->sentiment_model)->toBe('indobert-vs');

    // Pengirim melihat tiketnya "Diterima" dan membuka fotonya sendiri lewat signed URL (SM-6 L1).
    $this->actingAs($siswa)->get(route('pengirim.history.show', $a))->assertOk()->assertSee('Diterima');
    $this->actingAs($siswa)->get($a->attachments()->firstOrFail()->signedUrl())->assertOk();

    // PJ cek ulang di S1: L1 koreksi sentimen (N1 → N2), L2 koreksi kategori, L3 prioritas.
    ($this->at)('2026-11-02 10:00');
    vsLogin($this, (string) $this->pj->username, 'password', 'admin.beranda');
    $this->get(route('admin.beranda'))->assertSee('1 masuk hari ini')->assertSee($a->ticket_code);
    $this->get(route('admin.queue.index'))->assertOk()->assertSee($a->ticket_code);
    $this->get(route('admin.aspirations.show', $a))->assertOk();
    $this->get($a->attachments()->firstOrFail()->signedUrl())->assertOk();                  // admin juga boleh
    $this->patch(route('admin.aspirations.sentiment', $a), ['sentiment' => Sentiment::Negatif->value])->assertSessionHasNoErrors();
    $this->patch(route('admin.aspirations.category', $a), ['category_id' => ($this->category)('Fasilitas dan Infrastruktur')])->assertSessionHasNoErrors();
    $this->patch(route('admin.aspirations.priority', $a), ['priority' => Priority::Sedang->value])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->sentiment)->toBe(Sentiment::Netral)                                         // label asli tetap
        ->and($a->sentiment_corrected)->toBe(Sentiment::Negatif)                           // N2
        ->and($a->category->name)->toBe('Fasilitas dan Infrastruktur')
        ->and($a->priority)->toBe(Priority::Sedang)
        ->and($a->status)->toBe(AspirationStatus::Pending);

    // T2 (S1 → S2).
    ($this->at)('2026-11-02 13:00');
    $this->post(route('admin.aspirations.forward', $a))->assertSessionHasNoErrors();
    expect($a->refresh()->forwarded_at)->not->toBeNull()->and($a->status)->toBe(AspirationStatus::Pending);

    // Self-loop di S2: PJ menaikkan prioritas (L3) dan mengoreksi lagi sentimen (C5: N2 → N2) sebelum KS memutuskan.
    ($this->at)('2026-11-03 07:30');
    $this->patch(route('admin.aspirations.priority', $a), ['priority' => Priority::Tinggi->value])->assertSessionHasNoErrors();
    $this->patch(route('admin.aspirations.sentiment', $a), ['sentiment' => Sentiment::Netral->value])->assertSessionHasNoErrors();
    $this->patch(route('admin.aspirations.sentiment', $a), ['sentiment' => Sentiment::Negatif->value])->assertSessionHasNoErrors();
    expect($a->refresh()->priority)->toBe(Priority::Tinggi)->and($a->sentiment_corrected)->toBe(Sentiment::Negatif);

    // T4 (S2 → S3), oleh KS. Q0 → Q1: Tinggi = 3 hari kerja → Jumat 6 Nov 09.00.
    ($this->at)('2026-11-03 09:00');
    vsLogin($this, (string) $this->ks->username, 'password', 'admin.beranda');             // SM-5 G → AK
    $this->get(route('admin.aspirations.show', $a))->assertOk();
    $this->post(route('admin.aspirations.approve', $a), ['note' => 'Segera ganti access point.'])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Approved)                                   // S3
        ->and($a->sla_due_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2026-11-06 09:00')
        ->and(($this->sla)($a))->toBe('ok');                                               // Q1
    $this->actingAs($siswa)->get(route('pengirim.history.show', $a))->assertSee('Disetujui');

    // T6 (S3 → S4), lalu L4 (S4 → S4). Kamis: sisa 1 hari kerja → Q2.
    ($this->at)('2026-11-04 09:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.follow-up', $a), ['note' => 'Teknisi sudah memesan access point baru.'])->assertSessionHasNoErrors();
    expect($a->refresh()->status)->toBe(AspirationStatus::InProgress)->and(($this->sla)($a))->toBe('ok'); // S4, Q1
    $this->actingAs($siswa)->get(route('pengirim.history.show', $a))->assertSee('Sedang Diproses');

    ($this->at)('2026-11-05 10:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.follow-up', $a), ['note' => 'Access point datang, pemasangan sore ini.'])->assertSessionHasNoErrors();
    expect($a->refresh()->status)->toBe(AspirationStatus::InProgress)                       // S4 (L4)
        ->and(($this->sla)($a))->toBe('warning');                                           // Q2
    $this->actingAs($this->pj)->get(route('admin.beranda'))->assertOk();

    // T7 (S4 → S5) dengan bukti; Q2 → Q4 selesai tepat waktu.
    ($this->at)('2026-11-05 15:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.resolve', $a), [
        'evidence' => UploadedFile::fake()->image('ap-baru.jpg'), 'note' => 'Access point baru terpasang, sinyal stabil.',
    ])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Resolved)->and($a->is_appreciation)->toBeFalse() // S5
        ->and(($this->sla)($a))->toBe('on_time');                                           // Q4

    // Pengirim melihat bukti dan seluruh riwayat, lalu membuka bukti penyelesaian (SM-6 L1).
    $logs = $a->logs()->count();
    $evidence = $a->attachments()->where('type', Attachment::TYPE_EVIDENCE_RESOLUTION)->firstOrFail();
    $this->actingAs($siswa)->get(route('pengirim.history.show', $a))->assertOk()
        ->assertSee(AspirationStatus::Resolved->label())
        ->assertSee(__('portal.detail_resolution_title'))
        ->assertSee(__('portal.detail_timeline_count', ['count' => $logs]))
        ->assertSee('Access point baru terpasang, sinyal stabil.');
    $this->actingAs($siswa)->get($evidence->signedUrl())->assertOk();
    $this->actingAs($siswa)->get(route('pengirim.history.index'))->assertOk()->assertSee($a->ticket_code);

    // Dashboard PJ & KS.
    foreach ([$this->pj, $this->ks] as $viewer) {
        $k = vsKpi($this, $viewer);
        expect($k['kpi01']['total'])->toBe(1)
            ->and($k['kpi05']['unclassified']['count'])->toBe(0)
            ->and(collect($k['kpi05']['items'])->firstWhere('sentiment', Sentiment::Negatif)['count'])->toBe(1) // label PJ
            ->and($k['kpi09']['total'])->toBe(0)
            ->and($k['kpi11']['on_time'])->toBe(1)->and($k['kpi11']['meets_target'])->toBeTrue()
            ->and($k['kpi13']['rate'])->toBe(100.0);
    }
});

it('VS-03 ditolak: S0→S1→S2→S7 · Q0 tetap tanpa SLA · surat penjelasan dibaca orang tua', function (): void {
    $ortu = User::factory()->ortu()->create();

    ($this->at)('2026-11-09 08:30');
    $a = vsSubmit($this, $ortu, [
        'category_id' => ($this->category)('Keamanan dan Kenyamanan'),
        'memo' => 'Mohon jam pulang sekolah dimajukan karena jalan depan sekolah gelap saat magrib.',
    ]);
    expect($a->refresh()->sentiment)->toBe(Sentiment::Netral);                              // N1

    ($this->at)('2026-11-09 10:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $a), ['priority' => Priority::Rendah->value])->assertSessionHasNoErrors();
    expect(($this->sla)($a))->not->toBe('overdue');

    ($this->at)('2026-11-10 09:00');
    $this->actingAs($this->ks)->post(route('admin.aspirations.reject', $a), [
        'rejection_reason' => RejectionReason::cases()[0]->value,
        'rejection_note' => 'Jam pulang mengikuti kalender dinas; sekolah menambah lampu jalan di depan gerbang.',
        'rejection_letter' => UploadedFile::fake()->create('surat-penjelasan.pdf', 120, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Rejected)                                   // S7
        ->and($a->sla_due_at)->toBeNull()
        ->and(($this->sla)($a))->toBe('none')
        ->and($a->decided_by)->toBe($this->ks->id);

    $letter = $a->attachments()->where('type', Attachment::TYPE_REJECTION_LETTER)->firstOrFail();
    $this->actingAs($ortu)->get(route('pengirim.history.show', $a))->assertOk()
        ->assertSee(AspirationStatus::Rejected->label())
        ->assertSee(__('portal.detail_rejection_title'))
        ->assertSee(RejectionReason::cases()[0]->label())
        ->assertSee('sekolah menambah lampu jalan di depan gerbang');
    $this->actingAs($ortu)->get($letter->signedUrl())->assertOk();

    $k = vsKpi($this, $this->ks);
    expect($k['kpi12']['rejected'])->toBe(1)->and($k['kpi09']['total'])->toBe(0);
});

it('VS-04 apresiasi satuan: S0→S1→S6 · tanpa KS & tanpa SLA', function (): void {
    $guru = User::factory()->guru()->create();

    ($this->at)('2026-11-11 10:00');
    $a = vsSubmit($this, $guru, [
        'category_id' => ($this->category)('Akademik dan Pembelajaran'),
        'memo' => 'Terima kasih untuk tim kurikulum, jadwal ujian tahun ini rapi dan jelas sekali.',
    ]);
    expect($a->refresh()->sentiment)->toBe(Sentiment::Positif);

    ($this->at)('2026-11-11 13:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.appreciate', $a), [
        'note' => 'Terima kasih atas apresiasinya, akan kami sampaikan ke tim kurikulum.',
    ])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Resolved)->and($a->is_appreciation)->toBeTrue()    // S6
        ->and($a->forwarded_at)->toBeNull()->and($a->sla_due_at)->toBeNull()
        ->and($a->decided_by)->toBe($this->pj->id);

    $this->actingAs($guru)->get(route('pengirim.history.show', $a))->assertOk()
        ->assertSee('Apresiasi diterima')
        ->assertSee('akan kami sampaikan ke tim kurikulum');

    $k = vsKpi($this, $this->pj);
    expect($k['kpi11']['resolved'])->toBe(0)->and($k['kpi13']['resolved'])->toBe(0);
});

it('VS-05 aksi massal di antrean: L5 prioritas massal (S1 & S2) → apresiasi massal (S1 → S6)', function (): void {
    $siswa = User::factory()->siswa()->create();
    $guru = User::factory()->guru()->create();

    ($this->at)('2026-11-12 08:00');
    $puji1 = vsSubmit($this, $siswa, [
        'category_id' => ($this->category)('Akademik dan Pembelajaran'),
        'memo' => 'Senang sekali ada kelas tambahan persiapan uji kompetensi tiap Sabtu.',
    ]);
    $puji2 = vsSubmit($this, $guru, [
        'category_id' => ($this->category)('Akademik dan Pembelajaran'),
        'memo' => 'Terima kasih, ruang guru sekarang lebih nyaman setelah ditata ulang.',
    ]);
    $keluhan = vsSubmit($this, $siswa, [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'memo' => 'Keran wastafel di dekat kantin rusak dan airnya terus mengalir.',
    ]);
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $keluhan), ['priority' => Priority::Sedang->value])->assertSessionHasNoErrors();

    // L5: prioritas massal berlaku untuk S1 maupun S2.
    ($this->at)('2026-11-12 09:00');
    $ids = [$puji1->id, $puji2->id, $keluhan->id];
    $this->actingAs($this->pj)->post(route('admin.queue.bulk'), ['ids' => $ids, 'action' => 'priority', 'priority' => Priority::Rendah->value])
        ->assertSessionHasNoErrors();
    foreach ([$puji1, $puji2, $keluhan] as $a) {
        expect($a->refresh()->priority)->toBe(Priority::Rendah)->and($a->status)->toBe(AspirationStatus::Pending);
    }

    // Apresiasi massal: kedua pujian (S1, positif) menjadi S6.
    $this->actingAs($this->pj)->post(route('admin.queue.bulk'), ['ids' => [$puji1->id, $puji2->id], 'action' => 'appreciate'])
        ->assertSessionHasNoErrors();
    foreach ([$puji1, $puji2] as $a) {
        expect($a->refresh()->status)->toBe(AspirationStatus::Resolved)->and($a->is_appreciation)->toBeTrue();
    }
    expect($keluhan->refresh()->status)->toBe(AspirationStatus::Pending)->and($keluhan->forwarded_at)->not->toBeNull(); // tetap S2

    $this->actingAs($guru)->get(route('pengirim.history.show', $puji2))->assertOk()->assertSee('Apresiasi diterima');
});

it('VS-06 SLA lengkap: Q1 → Q2 → Q3 (lewat SLA) → selesai terlambat Q5', function (): void {
    $siswa = User::factory()->siswa()->create();

    ($this->at)('2026-11-16 08:00'); // Senin
    $a = vsSubmit($this, $siswa, [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'memo' => 'Proyektor kelas XII RPL 1 mati total sejak pagi, tidak bisa presentasi.',
    ]);
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $a), ['priority' => Priority::Tinggi->value])->assertSessionHasNoErrors();

    ($this->at)('2026-11-16 11:00');
    $this->actingAs($this->ks)->post(route('admin.aspirations.approve', $a))->assertSessionHasNoErrors();
    expect($a->refresh()->sla_due_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2026-11-19 11:00')
        ->and(($this->sla)($a))->toBe('ok');                                                    // Q1

    ($this->at)('2026-11-17 09:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.follow-up', $a), ['note' => 'Menunggu suku cadang lampu proyektor.'])->assertSessionHasNoErrors();

    ($this->at)('2026-11-18 12:00');
    expect(($this->sla)($a))->toBe('warning');                                                  // Q2
    expect(vsKpi($this, $this->pj)['kpi09']['oldest'][0]['is_near_due'])->toBeTrue();

    ($this->at)('2026-11-23 09:00');
    expect(($this->sla)($a))->toBe('overdue');                                                  // Q3
    $home = $this->actingAs($this->pj)->get(route('admin.beranda'))->assertOk()->assertSee('Prioritas lewat SLA');
    expect($home->viewData('overdueSlaCount'))->toBe(1);
    $this->actingAs($this->pj)->get(route('admin.queue.index'))->assertSee(__('admin.sla_overdue'));

    $this->actingAs($this->pj)->post(route('admin.aspirations.resolve', $a), ['evidence' => UploadedFile::fake()->image('lampu.jpg')])->assertSessionHasNoErrors();
    expect($a->refresh()->status)->toBe(AspirationStatus::Resolved)
        ->and(($this->sla)($a))->toBe('late');                                                  // Q5

    $k = vsKpi($this, $this->ks);
    expect($k['kpi11']['resolved'])->toBe(1)->and($k['kpi11']['on_time'])->toBe(0)->and($k['kpi09']['total'])->toBe(0);
});
