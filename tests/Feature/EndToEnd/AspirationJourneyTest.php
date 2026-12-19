<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Sentiment;
use App\Mail\AccountActivationMail;
use App\Models\Aspiration;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\User;
use App\Notifications\AspirationReceivedNotification;
use Carbon\CarbonImmutable;
use Database\Seeders\CategorySeeder;
use Database\Seeders\KpiTargetSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SlaPolicySeeder;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

/*
 * Skenario end-to-end: satu cerita penuh per tes, lewat request HTTP sungguhan dan berganti peran
 * (pengirim → layanan IndoBERT → PJ → Kepala Sekolah → pengirim → dashboard KPI).
 * Antrean berjalan sinkron di tes, jadi job ClassifySentiment langsung memanggil "layanan IndoBERT"
 * yang di sini dipalsukan dengan Http::fake (kontrak docs/agents/sentiment-api.md).
 * Rancangan lengkap: docs/testing/state-transition-test-design.md (Bagian 8, jalur 1-switch).
 */

const E2E_INDOBERT = 'http://indobert.test:8001/predict';

beforeEach(function (): void {
    app()->setLocale('id');
    $this->seed([RoleSeeder::class, CategorySeeder::class, SlaPolicySeeder::class, KpiTargetSeeder::class]);
    Storage::fake('private');
    Notification::fake();
    Http::preventStrayRequests();

    config([
        'aspirasi.sentiment.driver' => 'indobert',
        'aspirasi.sentiment.indobert_url' => E2E_INDOBERT,
        'aspirasi.sentiment.api_key' => 'kunci-e2e',
    ]);

    // Stand-in for the Python service: answers by keyword, like the real model would label these memos.
    $this->indobertUp = function (): void {
        Http::fake([E2E_INDOBERT => function (HttpRequest $request) {
            $text = mb_strtolower((string) $request['text']);
            [$label, $score] = match (true) {
                str_contains($text, 'terima kasih bu') => ['positif', 0.97],
                str_contains($text, 'mati'), str_contains($text, 'rusak'), str_contains($text, 'bocor') => ['negatif', 0.95],
                default => ['netral', 0.90],
            };
            $others = (1 - $score) / 2;

            return Http::response([
                'version' => '1', 'id' => $request['id'], 'label' => $label,
                'scores' => array_merge(['positif' => $others, 'netral' => $others, 'negatif' => $others], [$label => $score]),
                'urgency' => null, 'model' => 'indobert-e2e',
            ]);
        }]);
    };

    $this->pj = User::factory()->pj()->create(['name' => 'Pak PJ']);
    $this->ks = User::factory()->ks()->create(['name' => 'Bu Kepsek']);
    $this->category = fn (string $name): int => Category::query()->where('name', $name)->value('id');
    $this->at = fn (string $wib) => $this->travelTo(CarbonImmutable::parse($wib, 'Asia/Jakarta'));
});

/**
 * Submit through the real form as the given submitter and return the new aspiration.
 *
 * @param  array<string, mixed>  $fields
 */
function e2eSubmit(object $test, User $submitter, array $fields): Aspiration
{
    $test->actingAs($submitter)->get(route('pengirim.aspirations.create'))->assertOk();
    $response = $test->actingAs($submitter)->post(route('pengirim.aspirations.store'), $fields);

    $aspiration = Aspiration::query()->latest('id')->firstOrFail();
    $response->assertRedirect(route('pengirim.history.show', $aspiration));

    return $aspiration;
}

/**
 * KPI numbers exactly as PJ/KS see them on /admin/kpi for November 2026.
 *
 * @return array<string, mixed>
 */
function e2eDashboard(object $test, User $viewer): array
{
    return $test->actingAs($viewer)
        ->get(route('admin.kpi.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
        ->assertOk()
        ->viewData('kpi');
}

/**
 * Register through the public form and return the activation link from the e-mail that was sent to $email.
 */
function e2eRegister(object $test, string $accountType, string $identifier, string $email): string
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

/**
 * Open the activation link and set a password, as the user would from their inbox.
 */
function e2eActivate(object $test, string $activationUrl, string $email, string $password, bool $expectActivationPage = true): TestResponse
{
    preg_match('#reset-password/([^?]+)#', $activationUrl, $token);
    $page = $test->get($activationUrl)->assertOk();
    $expectActivationPage
        ? $page->assertSee(__('register.activate_button'))
        : $page->assertDontSee(__('register.activate_button'));

    return $test->post(route('password.store'), [
        'token' => $token[1], 'email' => $email,
        'password' => $password, 'password_confirmation' => $password,
    ]);
}

it('E2E-01 akun baru: PJ tambah akun (email salah ketik) → registrasi → PJ betulkan email → registrasi ulang → aktivasi → login & kirim → muncul di beranda PJ', function (): void {
    Mail::fake();
    ($this->indobertUp)();
    ($this->at)('2026-11-02 08:00');

    // PJ menambah satu akun lewat form "Tambah akun"; email dari data induk salah ketik (gmial).
    $this->actingAs($this->pj)->post(route('admin.accounts.store'), [
        'role' => 'siswa', 'identifier' => '0026009001', 'name' => 'Rani Lestari',
        'email' => 'rani.lestari@gmial.com', 'class_name' => 'X RPL 1',
    ])->assertSessionHasNoErrors()->assertSessionHas('status');
    $rani = User::query()->where('username', '0010026009001')->firstOrFail();
    expect($rani->activation_status)->toBe(ActivationStatus::BelumAktif)
        ->and($rani->hasRole('siswa'))->toBeTrue();
    $this->actingAs($this->pj)->get(route('admin.beranda'))->assertOk()->assertSee('0 dari 1 akun aktif');

    // Sebelum registrasi, login ditolak (sandi acak dari sistem tidak pernah diberikan ke siapa pun).
    auth()->logout();
    $this->post(route('login'), ['username' => '0010026009001', 'password' => 'password'])
        ->assertSessionHasErrors('username');
    $this->assertGuest();

    // Rani registrasi (peran + NISN). Tautan terkirim ke alamat yang salah ketik → Rani tidak menerimanya.
    $wrongLink = e2eRegister($this, 'siswa', '0026009001', 'rani.lestari@gmial.com');
    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '0026009001'])
        ->assertSessionHasErrors('identifier'); // kirim ulang < 60 detik ditahan

    // Rani melapor; PJ membetulkan email di Manajemen akun.
    ($this->at)('2026-11-02 09:00');
    $this->actingAs($this->pj)->patch(route('admin.accounts.email', $rani), ['email' => 'rani.lestari@gmail.com'])
        ->assertSessionHasNoErrors()->assertSessionHas('status');
    auth()->logout();

    // Tautan lama (ke alamat salah ketik) tidak lagi dikenali sebagai aktivasi dan tidak bisa mengaktifkan akun.
    e2eActivate($this, $wrongLink, 'rani.lestari@gmial.com', 'Penyusup2026!', expectActivationPage: false)
        ->assertSessionHasErrors('email');
    expect($rani->refresh()->activation_status)->toBe(ActivationStatus::BelumAktif);

    // Registrasi ulang → tautan ke email yang benar → atur sandi → langsung aktif (tanpa PJ).
    $link = e2eRegister($this, 'siswa', '0026009001', 'rani.lestari@gmail.com');
    e2eActivate($this, $link, 'rani.lestari@gmail.com', 'RaniBelajar2026!')
        ->assertSessionHasNoErrors()->assertSessionHas('status', __('register.activated'));
    expect($rani->refresh()->activation_status)->toBe(ActivationStatus::Aktif)
        ->and($rani->activated_at)->not->toBeNull()
        ->and($rani->activated_by)->toBeNull();

    // Akun aktif tidak bisa registrasi lagi.
    $this->post(route('register'), ['account_type' => 'siswa', 'identifier' => '0026009001'])
        ->assertSessionHasErrors(['identifier' => __('register.already_active')]);

    auth()->logout();
    $this->post(route('login'), ['username' => '0010026009001', 'password' => 'RaniBelajar2026!'])
        ->assertRedirect(route('pengirim.home'));
    $this->assertAuthenticatedAs($rani);

    ($this->at)('2026-11-02 10:15');
    $a = e2eSubmit($this, $rani, [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'memo' => 'Kipas angin kelas X RPL 1 mati sejak Senin sehingga ruangan panas.',
    ]);
    expect($a->user_id)->toBe($rani->id);

    // Beranda PJ: akun terhitung aktif, aspirasi muncul di "Aspirasi terbaru" dan hitungan hari ini.
    $this->actingAs($this->pj)->get(route('admin.beranda'))->assertOk()
        ->assertSee('1 dari 1 akun aktif')
        ->assertSee('1 masuk hari ini')
        ->assertSee($a->ticket_code);
});

it('E2E-02 keluhan sampai selesai tepat waktu: siswa → IndoBERT → PJ koreksi & teruskan → KS setujui → PJ tindak lanjut & bukti → siswa lihat bukti → dashboard', function (): void {
    ($this->indobertUp)();
    $siswa = User::factory()->siswa()->create(['name' => 'Bima Siswa']);

    // Senin 09.00 — siswa mengirim keluhan (salah pilih kategori) dengan foto.
    ($this->at)('2026-11-02 09:00');
    $a = e2eSubmit($this, $siswa, [
        'category_id' => ($this->category)('Lingkungan dan Kebersihan'),
        'memo' => 'Mau praktik jaringan, tapi switch di Lab RPL 2 mati sejak kemarin bikin terganggu.',
        'location' => 'Lab RPL 2',
        'attachment' => UploadedFile::fake()->image('switch.jpg', 800, 600),
    ]);

    expect($a->ticket_code)->toMatch('/^ASP-2026-\d{5}$/')
        ->and($a->status)->toBe(AspirationStatus::Pending)
        ->and($a->sentiment)->toBe(Sentiment::Negatif)             // dilabeli IndoBERT otomatis
        ->and($a->sentiment_model)->toBe('indobert-e2e')
        ->and($a->attachments()->where('type', Attachment::TYPE_EVIDENCE_SUBMITTER)->count())->toBe(1);
    Notification::assertSentTo($siswa, AspirationReceivedNotification::class);
    Http::assertSent(fn (HttpRequest $r): bool => $r->hasHeader('X-Api-Key', 'kunci-e2e')
        && $r['id'] === $a->ticket_code
        && ! str_contains(json_encode($r->data()), 'Bima'));        // nama pengirim tidak ikut dikirim

    // Siswa melihat status "Diterima" di riwayatnya.
    $this->actingAs($siswa)->get(route('pengirim.history.show', $a))->assertOk()->assertSee($a->ticket_code)->assertSee('Diterima');

    // Senin 13.00 — PJ membuka antrean & detail, mengoreksi kategori, menetapkan prioritas Tinggi, meneruskan ke KS.
    ($this->at)('2026-11-02 13:00');
    $this->actingAs($this->pj)->get(route('admin.queue.index'))->assertOk()->assertSee($a->ticket_code);
    $this->actingAs($this->pj)->get(route('admin.aspirations.show', $a))->assertOk();
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $a), [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'priority' => Priority::Tinggi->value,
    ])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->forwarded_at)->not->toBeNull()->and($a->priority)->toBe(Priority::Tinggi)
        ->and($a->category->name)->toBe('Fasilitas dan Infrastruktur');

    // Selasa 09.00 — KS menyetujui; SLA Tinggi = 3 hari kerja → Jumat.
    ($this->at)('2026-11-03 09:00');
    $this->actingAs($this->ks)->post(route('admin.aspirations.approve', $a))->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Approved)
        ->and($a->sla_due_at->setTimezone('Asia/Jakarta')->toDateString())->toBe('2026-11-06');

    // Selasa 14.00 — PJ mencatat tindak lanjut; Rabu 10.00 — PJ mengunggah bukti dan menutup tiket.
    ($this->at)('2026-11-03 14:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.follow-up', $a), ['note' => 'Teknisi mengganti switch cadangan.'])->assertSessionHasNoErrors();
    ($this->at)('2026-11-04 10:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.resolve', $a), [
        'evidence' => UploadedFile::fake()->image('switch-baru.jpg'), 'note' => 'Switch baru terpasang.',
    ])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Resolved)
        ->and($a->logs()->count())->toBe(7); // kirim, kategori, prioritas, teruskan, setujui, tindak lanjut, selesai

    // Siswa melihat bukti penyelesaian dan seluruh riwayat proses, lalu membuka foto buktinya.
    $evidence = $a->attachments()->where('type', Attachment::TYPE_EVIDENCE_RESOLUTION)->firstOrFail();
    $this->actingAs($siswa)->get(route('pengirim.history.show', $a))->assertOk()
        ->assertSee(__('portal.detail_resolution_title'))
        ->assertSee(__('portal.detail_timeline_count', ['count' => 7]))
        ->assertSee('Switch baru terpasang.');
    $this->actingAs($siswa)->get($evidence->signedUrl())->assertOk();

    // Dashboard PJ & KS mencerminkan perjalanan tiket ini.
    foreach ([$this->pj, $this->ks] as $viewer) {
        $k = e2eDashboard($this, $viewer);
        expect($k['kpi01']['total'])->toBe(1)
            ->and($k['kpi03']['items'][0]['name'])->toBe('Fasilitas dan Infrastruktur')   // kategori hasil koreksi
            ->and(collect($k['kpi05']['items'])->firstWhere('sentiment', Sentiment::Negatif)['count'])->toBe(1)
            ->and($k['kpi08']['items'][0]['count'])->toBe(1)                              // Tinggi
            ->and($k['kpi09']['total'])->toBe(0)
            ->and($k['kpi10']['rate'])->toBe(100.0)
            ->and($k['kpi11']['rate'])->toBe(100.0)->and($k['kpi11']['meets_target'])->toBeTrue()
            ->and($k['kpi13']['rate'])->toBe(100.0);
    }
    $this->actingAs($this->pj)->get(route('admin.kpi.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
        ->assertDontSee('Bima Siswa');                                                    // WV-14
});

it('E2E-03 keluhan ditolak: ortu kirim → PJ teruskan → KS tolak dengan alasan & surat → ortu membaca alasan → dashboard', function (): void {
    ($this->indobertUp)();
    $ortu = User::factory()->ortu()->create();

    ($this->at)('2026-11-09 08:30');
    $a = e2eSubmit($this, $ortu, [
        'category_id' => ($this->category)('Keamanan dan Kenyamanan'),
        'memo' => 'Pagar belakang sekolah rusak dan sering dipakai orang luar untuk masuk.',
    ]);

    ($this->at)('2026-11-09 10:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $a), ['priority' => Priority::Sedang->value])->assertSessionHasNoErrors();

    // KS mencoba menolak tanpa catatan yang cukup → ditolak validasi, status tetap.
    ($this->at)('2026-11-10 09:00');
    $this->actingAs($this->ks)->post(route('admin.aspirations.reject', $a), [
        'rejection_reason' => RejectionReason::Duplikat->value, 'rejection_note' => 'Duplikat',
    ])->assertSessionHasErrors('rejection_note');
    expect($a->refresh()->status)->toBe(AspirationStatus::Pending);

    $this->actingAs($this->ks)->post(route('admin.aspirations.reject', $a), [
        'rejection_reason' => RejectionReason::Duplikat->value,
        'rejection_note' => 'Laporan yang sama sudah diproses lewat tiket sebelumnya.',
        'rejection_letter' => UploadedFile::fake()->create('surat-penjelasan.pdf', 120, 'application/pdf'),
    ])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Rejected)
        ->and($a->sla_due_at)->toBeNull()
        ->and($a->attachments()->where('type', Attachment::TYPE_REJECTION_LETTER)->count())->toBe(1);

    // Tiket final: PJ tidak bisa lagi menindaklanjuti.
    $this->actingAs($this->pj)->post(route('admin.aspirations.follow-up', $a), ['note' => 'Coba tindak lanjut.'])->assertSessionHasErrors('status');

    $this->actingAs($ortu)->get(route('pengirim.history.show', $a))->assertOk()
        ->assertSee(__('portal.detail_rejection_title'))
        ->assertSee(RejectionReason::Duplikat->label())
        ->assertSee('Laporan yang sama sudah diproses lewat tiket sebelumnya.');

    $k = e2eDashboard($this, $this->ks);
    expect($k['kpi12']['rejected'])->toBe(1)->and($k['kpi12']['rate'])->toBe(100.0)
        ->and($k['kpi12']['top_reason'])->toBe(RejectionReason::Duplikat)
        ->and($k['kpi10']['funnel'][1]['count'])->toBe(0)    // tidak pernah disetujui
        ->and($k['kpi09']['total'])->toBe(0);
});

it('E2E-04 apresiasi: guru memuji → IndoBERT positif → PJ catat sebagai apresiasi tanpa KS → guru membaca balasan → dashboard', function (): void {
    ($this->indobertUp)();
    $guru = User::factory()->guru()->create();

    ($this->at)('2026-11-11 10:00');
    $a = e2eSubmit($this, $guru, [
        'category_id' => ($this->category)('Akademik dan Pembelajaran'),
        'memo' => 'Terima kasih bu kepala sekolah, pelatihan kurikulum minggu lalu sangat membantu kami.',
    ]);
    expect($a->sentiment)->toBe(Sentiment::Positif);

    ($this->at)('2026-11-11 13:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.appreciate', $a), [
        'note' => 'Terima kasih atas apresiasinya, Bapak/Ibu.',
    ])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->status)->toBe(AspirationStatus::Resolved)
        ->and($a->is_appreciation)->toBeTrue()
        ->and($a->forwarded_at)->toBeNull()
        ->and($a->sla_due_at)->toBeNull();

    // KS tidak perlu (dan tidak bisa) memutuskan tiket ini.
    $this->actingAs($this->ks)->post(route('admin.aspirations.approve', $a))->assertSessionHasErrors();

    $this->actingAs($guru)->get(route('pengirim.history.show', $a))->assertOk()
        ->assertSee('Apresiasi diterima')
        ->assertSee('Terima kasih atas apresiasinya, Bapak/Ibu.');

    $k = e2eDashboard($this, $this->pj);
    expect($k['kpi01']['total'])->toBe(1)
        ->and(collect($k['kpi05']['items'])->firstWhere('sentiment', Sentiment::Positif)['count'])->toBe(1)
        ->and($k['kpi09']['total'])->toBe(0)
        ->and($k['kpi11']['resolved'])->toBe(0)     // apresiasi tidak dihitung SLA
        ->and($k['kpi13']['resolved'])->toBe(0);    // dan tidak wajib berbukti
});

it('E2E-05 layanan IndoBERT mati: aspirasi tetap tersimpan → "belum terklasifikasi" → PJ melabeli manual → dashboard memakai label PJ', function (): void {
    Http::fake([E2E_INDOBERT => Http::response(['detail' => 'model belum dimuat'], 503)]);
    $siswa = User::factory()->siswa()->create();

    ($this->at)('2026-11-12 09:00');
    // Dengan antrean sinkron, kegagalan job terlihat sebagai exception; aspirasi harus sudah tersimpan sebelum itu.
    try {
        e2eSubmit($this, $siswa, [
            'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
            'memo' => 'Atap kelas XI RPL 2 bocor setiap hujan deras dan membasahi meja.',
        ]);
    } catch (Throwable) {
        // the job's failure is handled by its retry/failed() path in production
    }

    $a = Aspiration::query()->latest('id')->firstOrFail();
    expect($a->status)->toBe(AspirationStatus::Pending)
        ->and($a->sentiment)->toBeNull();

    $k = e2eDashboard($this, $this->pj);
    expect($k['kpi05']['unclassified']['count'])->toBe(1);

    // PJ melabeli manual saat cek ulang lalu meneruskan.
    $this->actingAs($this->pj)->patch(route('admin.aspirations.sentiment', $a), ['sentiment' => Sentiment::Negatif->value])->assertSessionHasNoErrors();
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $a), ['priority' => Priority::Sedang->value])->assertSessionHasNoErrors();
    $a->refresh();
    expect($a->sentiment)->toBeNull()                       // label model tetap kosong (bukti kegagalan)
        ->and($a->sentiment_corrected)->toBe(Sentiment::Negatif)
        ->and($a->effectiveSentiment())->toBe(Sentiment::Negatif);

    $k = e2eDashboard($this, $this->pj);
    expect($k['kpi05']['unclassified']['count'])->toBe(0)
        ->and(collect($k['kpi05']['items'])->firstWhere('sentiment', Sentiment::Negatif)['count'])->toBe(1)
        ->and($k['kpi06']['total'])->toBe(1);
});

it('E2E-06 lewat SLA: disetujui prioritas Tinggi → tidak selesai 3 hari kerja → tanda Lewat SLA → selesai terlambat → KPI-11 di bawah target', function (): void {
    ($this->indobertUp)();
    $siswa = User::factory()->siswa()->create();

    ($this->at)('2026-11-16 09:00'); // Senin
    $a = e2eSubmit($this, $siswa, [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'memo' => 'Proyektor kelas XII RPL 1 mati total sejak pagi, tidak bisa presentasi.',
    ]);
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $a), ['priority' => Priority::Tinggi->value]);
    ($this->at)('2026-11-16 11:00');
    $this->actingAs($this->ks)->post(route('admin.aspirations.approve', $a))->assertSessionHasNoErrors();
    ($this->at)('2026-11-17 09:00');
    $this->actingAs($this->pj)->post(route('admin.aspirations.follow-up', $a), ['note' => 'Menunggu suku cadang lampu.']);

    // Batas SLA: disetujui Senin 11.00 + 3 hari kerja = Kamis 19 Nov 11.00.
    expect($a->refresh()->sla_due_at->setTimezone('Asia/Jakarta')->format('Y-m-d H:i'))->toBe('2026-11-19 11:00');

    // Rabu: sisa 1 hari kerja → Mendekati SLA.
    ($this->at)('2026-11-18 12:00');
    $k = e2eDashboard($this, $this->pj);
    expect($k['kpi09']['oldest'][0]['is_near_due'])->toBeTrue()->and($k['kpi09']['overdue'])->toBe(0);

    // Senin berikutnya: sudah lewat batas Kamis → Lewat SLA di dashboard dan antrean.
    ($this->at)('2026-11-23 09:00');
    $k = e2eDashboard($this, $this->pj);
    expect($k['kpi09']['overdue'])->toBe(1)->and($k['kpi09']['oldest'][0]['is_overdue'])->toBeTrue();
    $this->actingAs($this->pj)->get(route('admin.kpi.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))->assertSee(__('kpi.sla_overdue'));
    $this->actingAs($this->pj)->get(route('admin.queue.index'))->assertSee(__('admin.sla_overdue'));
    $this->actingAs($this->pj)->get(route('admin.queue.index', ['sort' => 'date', 'dir' => 'desc']))
        ->assertSee('Tanggal masuk')->assertSee('16 Nov 2026')->assertSee('09.00 WIB');

    // Beranda PJ & KS: tiket masuk daftar "Prioritas lewat SLA".
    foreach ([$this->pj, $this->ks] as $viewer) {
        $home = $this->actingAs($viewer)->get(route('admin.beranda'))->assertOk()->assertSee('Prioritas lewat SLA');
        expect($home->viewData('overdueSlaCount'))->toBe(1)
            ->and($home->viewData('urgentSlaItems')->first()['aspiration']->is($a))->toBeTrue();
    }

    $this->actingAs($this->pj)->post(route('admin.aspirations.resolve', $a), ['evidence' => UploadedFile::fake()->image('lampu.jpg')])->assertSessionHasNoErrors();

    $k = e2eDashboard($this, $this->ks);
    expect($k['kpi11']['resolved'])->toBe(1)
        ->and($k['kpi11']['on_time'])->toBe(0)
        ->and($k['kpi11']['meets_target'])->toBeFalse()
        ->and($k['kpi11']['items'][0]['late_working_days'])->toBeGreaterThan(0)
        ->and($k['kpi09']['total'])->toBe(0);
});

it('E2E-07 pagar keamanan sepanjang perjalanan: kepemilikan riwayat, lampiran, pemisahan wewenang PJ/KS, Manajemen akun, registrasi, dan akses dashboard', function (): void {
    ($this->indobertUp)();
    ($this->at)('2026-11-24 09:00');
    $pemilik = User::factory()->siswa()->create();
    $lain = User::factory()->siswa()->create();

    $a = e2eSubmit($this, $pemilik, [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'memo' => 'Kursi di kelas X RPL 2 banyak yang rusak dan patah kakinya.',
        'attachment' => UploadedFile::fake()->image('kursi.jpg'),
    ]);
    $photo = $a->attachments()->firstOrFail();

    // Pengirim lain tidak bisa melihat riwayat atau lampiran milik orang lain.
    $this->actingAs($lain)->get(route('pengirim.history.show', $a))->assertForbidden();
    $this->actingAs($lain)->get($photo->signedUrl())->assertForbidden();
    $this->actingAs($pemilik)->get($photo->signedUrl())->assertOk();

    // Pengirim tidak bisa masuk area admin; KS tidak bisa melakukan aksi PJ; PJ tidak bisa memutuskan.
    $this->actingAs($pemilik)->get(route('admin.kpi.index'))->assertForbidden();
    $this->actingAs($pemilik)->get(route('admin.aspirations.show', $a))->assertForbidden();
    $this->actingAs($this->ks)->patch(route('admin.aspirations.sentiment', $a), ['sentiment' => 'positif'])->assertForbidden();
    $this->actingAs($this->ks)->post(route('admin.aspirations.forward', $a), ['priority' => 'sedang'])->assertForbidden();
    $this->actingAs($this->pj)->post(route('admin.aspirations.forward', $a), ['priority' => 'sedang'])->assertSessionHasNoErrors();
    $this->actingAs($this->pj)->post(route('admin.aspirations.approve', $a))->assertForbidden();
    $this->actingAs($this->ks)->get(route('admin.accounts.index'))->assertForbidden();

    // Manajemen akun hanya untuk PJ: KS dan pengirim tidak bisa menambah, mengimpor, mengunduh template, atau mengubah email.
    $csv = fn () => UploadedFile::fake()->createWithContent('akun.csv', "peran,nisn_nip,nama,email,kelas\nsiswa,0026009999,Penyusup,penyusup@gmail.com,X\n");
    foreach ([$this->ks, $pemilik] as $actor) {
        $this->actingAs($actor)->post(route('admin.accounts.store'), [
            'role' => 'siswa', 'identifier' => '0026009999', 'name' => 'Penyusup', 'email' => 'penyusup@gmail.com',
        ])->assertForbidden();
        $this->actingAs($actor)->post(route('admin.accounts.import'), ['file' => $csv()])->assertForbidden();
        $this->actingAs($actor)->get(route('admin.accounts.template'))->assertForbidden();
        $this->actingAs($actor)->patch(route('admin.accounts.email', $lain), ['email' => 'dibajak@gmail.com'])->assertForbidden();
    }
    expect(User::query()->where('email', 'penyusup@gmail.com')->exists())->toBeFalse()
        ->and($lain->refresh()->email)->not->toBe('dibajak@gmail.com');

    // PJ pun tidak bisa mengubah email akun petugas lewat Manajemen akun.
    $this->actingAs($this->pj)->patch(route('admin.accounts.email', $this->ks), ['email' => 'kepsek.baru@gmail.com'])->assertNotFound();

    // Tamu diarahkan ke login dari mana pun.
    auth()->logout();
    foreach ([route('pengirim.home'), route('admin.beranda'), route('admin.kpi.index'), route('admin.accounts.index'), route('admin.accounts.template')] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    // Registrasi menolak peran yang tidak cocok: username siswa diketik sebagai NIP guru, atau NISN siswa sebagai ortu yang tidak terdata.
    Mail::fake();
    $this->post(route('register'), ['account_type' => 'guru', 'identifier' => (string) $pemilik->username])
        ->assertSessionHasErrors(['identifier' => __('register.not_found')]);
    $this->post(route('register'), ['account_type' => 'ortu', 'identifier' => substr((string) $pemilik->username, 3)])
        ->assertSessionHasErrors(['identifier' => __('register.not_found')]);
    Mail::assertNothingSent();

    expect($a->refresh()->status)->toBe(AspirationStatus::Pending)->and($a->forwarded_at)->not->toBeNull();
});

it('E2E-08 impor massal: PJ unduh template → isi di Excel (titik koma, nol depan hilang) → impor sebagian berhasil → ortu & siswa satu NISN, guru NIP → registrasi & aktivasi masing-masing', function (): void {
    Mail::fake();
    ($this->indobertUp)();
    ($this->at)('2026-11-09 08:00');

    // PJ mengunduh template; kolomnya sesuai yang dibaca importer.
    $template = $this->actingAs($this->pj)->get(route('admin.accounts.template'))->assertOk();
    expect($template->streamedContent())->toContain('peran,nisn_nip,nama,email,kelas');

    // Berkas hasil Excel (lokal Indonesia): BOM, pemisah titik koma, nol di depan NISN hilang.
    // Baris 5: NIP berubah jadi notasi ilmiah. Baris 6: email kembar dengan baris 2.
    $csv = "\u{FEFF}peran;nisn_nip;nama;email;kelas\r\n"
        ."siswa;26009002;Dimas Pratama;dimas.pratama@gmail.com;XI TKJ 1\r\n"
        ."Orang Tua;26009002;Hendra Pratama;hendra.pratama@gmail.com;\r\n"
        ."guru;198703152015041002;Wulan Sari, S.Kom.;wulan.sari@gmail.com;\r\n"
        ."guru;1,98703E+17;Joko Susilo;joko.susilo@gmail.com;\r\n"
        ."siswa;26009003;Sari Dewi;dimas.pratama@gmail.com;XI TKJ 1\r\n";
    $this->actingAs($this->pj)
        ->post(route('admin.accounts.import'), ['file' => UploadedFile::fake()->createWithContent('akun.csv', $csv)])
        ->assertRedirect()
        ->assertSessionHas('status', fn (string $s): bool => str_contains($s, '3 akun baru'));
    $errors = session('import_errors');
    expect($errors)->toHaveCount(2)
        ->and($errors[0])->toStartWith('Baris 5:')
        ->and($errors[1])->toStartWith('Baris 6:');

    $dimas = User::query()->where('username', '0010026009002')->firstOrFail();   // nol depan dipulihkan
    $hendra = User::query()->where('username', '0020026009002')->firstOrFail();  // ortu memakai NISN anak
    $wulan = User::query()->where('username', '198703152015041002')->firstOrFail();
    expect([$dimas->hasRole('siswa'), $hendra->hasRole('ortu'), $wulan->hasRole('guru')])->toBe([true, true, true])
        ->and($wulan->name)->toBe('Wulan Sari, S.Kom.')
        ->and(User::query()->where('email', 'joko.susilo@gmail.com')->exists())->toBeFalse()
        ->and(collect([$dimas, $hendra, $wulan])->every(fn (User $u): bool => $u->activation_status === ActivationStatus::BelumAktif))->toBeTrue();

    // Mengimpor ulang berkas yang sama tidak menggandakan akun.
    $this->actingAs($this->pj)
        ->post(route('admin.accounts.import'), ['file' => UploadedFile::fake()->createWithContent('akun.csv', $csv)])
        ->assertSessionHas('status', fn (string $s): bool => str_contains($s, '0 akun baru'));
    expect(User::query()->whereIn('username', ['0010026009002', '0020026009002', '198703152015041002'])->count())->toBe(3);
    auth()->logout();

    // NISN yang sama, peran berbeda → tautan ke email masing-masing. Peran yang tidak cocok ditolak.
    $this->post(route('register'), ['account_type' => 'guru', 'identifier' => '0026009002'])
        ->assertSessionHasErrors(['identifier' => __('register.not_found')]);
    $dimasLink = e2eRegister($this, 'siswa', '0026009002', 'dimas.pratama@gmail.com');
    $hendraLink = e2eRegister($this, 'ortu', '0026009002', 'hendra.pratama@gmail.com');
    $wulanLink = e2eRegister($this, 'guru', '198703152015041002', 'wulan.sari@gmail.com');
    expect($dimasLink)->not->toBe($hendraLink);

    e2eActivate($this, $dimasLink, 'dimas.pratama@gmail.com', 'DimasTKJ2026!')->assertSessionHasNoErrors();
    e2eActivate($this, $hendraLink, 'hendra.pratama@gmail.com', 'AyahDimas2026!')->assertSessionHasNoErrors();
    e2eActivate($this, $wulanLink, 'wulan.sari@gmail.com', 'BuWulan2026!')->assertSessionHasNoErrors();
    expect(collect([$dimas, $hendra, $wulan])->every(fn (User $u): bool => $u->refresh()->activation_status === ActivationStatus::Aktif))->toBeTrue();

    // Siswa mengirim aspirasi; akun ortu (NISN sama) tidak melihat riwayat anaknya.
    ($this->at)('2026-11-09 10:00');
    $this->post(route('login'), ['username' => '0010026009002', 'password' => 'DimasTKJ2026!'])->assertRedirect(route('pengirim.home'));
    $a = e2eSubmit($this, $dimas, [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'memo' => 'Komputer nomor 7 di Lab TKJ mati dan belum diperbaiki.',
    ]);
    auth()->logout();

    $this->post(route('login'), ['username' => '0020026009002', 'password' => 'AyahDimas2026!'])->assertRedirect(route('pengirim.home'));
    $this->assertAuthenticatedAs($hendra);
    $this->get(route('pengirim.history.index'))->assertOk()->assertDontSee($a->ticket_code);
    $this->get(route('pengirim.history.show', $a))->assertForbidden();
    auth()->logout();

    $this->post(route('login'), ['username' => '198703152015041002', 'password' => 'BuWulan2026!'])->assertRedirect(route('pengirim.home'));
    $this->assertAuthenticatedAs($wulan);

    // Beranda PJ: 3 dari 3 akun pengirim aktif.
    $this->actingAs($this->pj)->get(route('admin.beranda'))->assertOk()->assertSee('3 dari 3 akun aktif');
});
