<?php

declare(strict_types=1);

use App\Enums\ActivationStatus;
use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Sentiment;
use App\Mail\AccountActivationCodeMail;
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

it('E2E-01 akun baru: PJ impor → kirim kode → siswa atur sandi → ditolak login → PJ aktifkan → siswa login & kirim', function (): void {
    Mail::fake();
    ($this->indobertUp)();
    ($this->at)('2026-11-02 08:00');

    // PJ mengimpor akun baru dari CSV.
    $csv = UploadedFile::fake()->createWithContent('akun.csv', "username,email,name,role,class_name\n0012026009001,rani@contoh.sch.id,Rani,siswa,X RPL 1\n");
    $this->actingAs($this->pj)->post(route('admin.accounts.import'), ['file' => $csv])->assertSessionHasNoErrors();
    $rani = User::query()->where('username', '0012026009001')->firstOrFail();
    expect($rani->activation_status)->toBe(ActivationStatus::BelumAktif);

    // PJ mengirim kode aktivasi; email berisi tautan atur sandi.
    $this->actingAs($this->pj)->post(route('admin.accounts.send-code'), ['user_ids' => [$rani->id]])->assertSessionHasNoErrors();
    $resetUrl = null;
    Mail::assertSent(AccountActivationCodeMail::class, function (AccountActivationCodeMail $mail) use ($rani, &$resetUrl): bool {
        $resetUrl = $mail->resetUrl;

        return $mail->user->is($rani);
    });
    preg_match('#reset-password/([^?]+)#', (string) $resetUrl, $token);

    // Rani (tamu) mengatur kata sandi → menunggu aktivasi.
    auth()->logout();
    $this->post(route('password.store'), [
        'token' => $token[1], 'email' => 'rani@contoh.sch.id',
        'password' => 'RaniBelajar2026!', 'password_confirmation' => 'RaniBelajar2026!',
    ])->assertSessionHasNoErrors();
    expect($rani->refresh()->activation_status)->toBe(ActivationStatus::MenungguAktivasi);

    // Login masih ditolak sebelum PJ mengaktifkan.
    $this->post(route('login'), ['username' => '0012026009001', 'password' => 'RaniBelajar2026!'])
        ->assertSessionHasErrors(['username' => __('auth.account_pending')]);
    $this->assertGuest();

    // PJ mengaktifkan, lalu Rani berhasil login dan mengirim aspirasi pertamanya.
    $this->actingAs($this->pj)->post(route('admin.accounts.activate'), ['user_ids' => [$rani->id]])->assertSessionHasNoErrors();
    expect($rani->refresh()->activation_status)->toBe(ActivationStatus::Aktif)
        ->and($rani->activated_by)->toBe($this->pj->id);

    auth()->logout();
    $this->post(route('login'), ['username' => '0012026009001', 'password' => 'RaniBelajar2026!'])
        ->assertRedirect(route('pengirim.home'));
    $this->assertAuthenticatedAs($rani);

    $this->post(route('pengirim.aspirations.store'), [
        'category_id' => ($this->category)('Fasilitas dan Infrastruktur'),
        'memo' => 'Kipas angin kelas X RPL 1 mati sejak Senin sehingga ruangan panas.',
    ])->assertRedirect();
    expect(Aspiration::query()->where('user_id', $rani->id)->count())->toBe(1);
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

    $this->actingAs($this->pj)->post(route('admin.aspirations.resolve', $a), ['evidence' => UploadedFile::fake()->image('lampu.jpg')])->assertSessionHasNoErrors();

    $k = e2eDashboard($this, $this->ks);
    expect($k['kpi11']['resolved'])->toBe(1)
        ->and($k['kpi11']['on_time'])->toBe(0)
        ->and($k['kpi11']['meets_target'])->toBeFalse()
        ->and($k['kpi11']['items'][0]['late_working_days'])->toBeGreaterThan(0)
        ->and($k['kpi09']['total'])->toBe(0);
});

it('E2E-07 pagar keamanan sepanjang perjalanan: kepemilikan riwayat, lampiran, pemisahan wewenang PJ/KS, dan akses dashboard', function (): void {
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

    // Tamu diarahkan ke login dari mana pun.
    auth()->logout();
    foreach ([route('pengirim.home'), route('admin.beranda'), route('admin.kpi.index')] as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    expect($a->refresh()->status)->toBe(AspirationStatus::Pending)->and($a->forwarded_at)->not->toBeNull();
});
