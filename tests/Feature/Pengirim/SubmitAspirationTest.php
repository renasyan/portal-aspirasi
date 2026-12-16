<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Events\AspirationSubmitted;
use App\Models\Aspiration;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\User;
use App\Notifications\AspirationReceivedNotification;
use Database\Seeders\CategorySeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

it('menyaring kategori formulir sesuai peran pengirim (6 siswa, 4 ortu, 2 guru) dan mendukung focus memo', function (): void {
    $this->seed(CategorySeeder::class);

    $siswa = User::factory()->siswa()->create();
    $ortu = User::factory()->ortu()->create();
    $guru = User::factory()->guru()->create();

    $this->actingAs($siswa)
        ->get(route('pengirim.aspirations.create', ['focus' => 'memo']))
        ->assertOk()
        ->assertSee('autofocus', false)
        ->assertSee('novalidate', false)
        ->assertSee('role="listbox"', false)
        ->assertSee(__('portal.form_memo_sticky_label'))
        ->assertSee(__('portal.form_attachment_title'))
        ->assertDontSee('name="location"', false)
        ->assertSee('Kesiswaan dan Kedisiplinan')
        ->assertSee('Lingkungan dan Kebersihan')
        ->assertViewHas('categories', fn ($cats) => $cats->count() === 6);

    $this->actingAs($ortu)
        ->get(route('pengirim.aspirations.create'))
        ->assertOk()
        ->assertSee('Keamanan dan Kenyamanan')
        ->assertDontSee('Kesiswaan dan Kedisiplinan')
        ->assertViewHas('categories', fn ($cats) => $cats->count() === 4);

    $this->actingAs($guru)
        ->get(route('pengirim.aspirations.create'))
        ->assertOk()
        ->assertSee('Akademik dan Pembelajaran')
        ->assertSee('Fasilitas dan Infrastruktur')
        ->assertDontSee('Pelayanan dan Informasi Sekolah')
        ->assertViewHas('categories', fn ($cats) => $cats->count() === 2);
});

it('WV-03 menolak pengiriman formulir tanpa kategori dengan pesan kategori wajib dipilih', function (): void {
    $siswa = User::factory()->siswa()->create();

    $response = $this->actingAs($siswa)
        ->from(route('pengirim.aspirations.create'))
        ->post(route('pengirim.aspirations.store'), [
            'memo' => 'Mau belajar praktik jaringan, tapi switch di Lab RPL 2 mati bikin terganggu.',
        ]);

    $response->assertRedirect(route('pengirim.aspirations.create'))
        ->assertSessionHasErrors('category_id');

    $error = session('errors')->first('category_id');
    expect(mb_strtolower((string) $error))->toContain('kategori wajib dipilih');
    expect(Aspiration::query()->count())->toBe(0);
});

it('WV-04 menolak unggahan lampiran 5 MB dengan pesan batas 3 MB', function (): void {
    $this->seed(CategorySeeder::class);

    $siswa = User::factory()->siswa()->create();
    $category = Category::query()->firstOrFail();
    $oversized = UploadedFile::fake()->create('bukti-besar.pdf', 5120, 'application/pdf');

    $response = $this->actingAs($siswa)
        ->from(route('pengirim.aspirations.create'))
        ->post(route('pengirim.aspirations.store'), [
            'category_id' => $category->id,
            'memo' => 'Mau praktik jaringan di Lab RPL 2, tapi kabel switch rusak bikin terganggu.',
            'attachment' => $oversized,
        ]);

    $response->assertRedirect(route('pengirim.aspirations.create'))
        ->assertSessionHasErrors('attachment');

    $error = session('errors')->first('attachment');
    expect((string) $error)->toContain('3 MB');
    expect(Aspiration::query()->count())->toBe(0);
});

it('WV-05 menyimpan aspirasi lengkap dengan kode tiket ASP-YYYY-NNNNN, status Pending, lampiran disk private, dan notifikasi terkirim', function (): void {
    Storage::fake('private');
    Notification::fake();

    $this->seed(CategorySeeder::class);

    $siswa = User::factory()->siswa()->create();
    $category = Category::query()->where('name', 'Fasilitas dan Infrastruktur')->firstOrFail();
    $photo = UploadedFile::fake()->image('foto-ac-rusak.jpg', 1800, 1200);

    $response = $this->actingAs($siswa)->post(route('pengirim.aspirations.store'), [
        'category_id' => $category->id,
        'memo' => 'Mau belajar praktik pemrograman, tapi AC di Lab RPL 2 mati bikin terganggu.',
        'location' => 'Lab Komputer RPL 2 · Gedung B',
        'attachment' => $photo,
    ]);

    $response->assertRedirect();

    $aspiration = Aspiration::query()->with(['attachments', 'logs'])->first();

    expect($aspiration)->not->toBeNull()
        ->and($aspiration->ticket_code)->toMatch('/^ASP-\d{4}-\d{5}$/')
        ->and($aspiration->status)->toBe(AspirationStatus::Pending)
        ->and($aspiration->user_id)->toBe($siswa->id)
        ->and($aspiration->category_id)->toBe($category->id)
        ->and($aspiration->location)->toBe('Lab Komputer RPL 2 · Gedung B')
        ->and($aspiration->logs)->toHaveCount(1)
        ->and($aspiration->logs->first()->to_status)->toBe(AspirationStatus::Pending);

    $attachment = $aspiration->attachments->first();
    expect($attachment)->not->toBeNull()
        ->and($attachment->type)->toBe(Attachment::TYPE_EVIDENCE_SUBMITTER)
        ->and($attachment->disk)->toBe('private')
        ->and($attachment->original_name)->toBe('foto-ac-rusak.jpg')
        ->and($attachment->path)->not->toContain('foto-ac-rusak.jpg');

    Storage::disk('private')->assertExists($attachment->path);

    Notification::assertSentTo($siswa, AspirationReceivedNotification::class, function (AspirationReceivedNotification $notification) use ($aspiration): bool {
        return $notification->aspiration->is($aspiration);
    });
});

it('memicu event AspirationSubmitted saat aspirasi berhasil dikirim', function (): void {
    Event::fake([AspirationSubmitted::class]);
    $this->seed(CategorySeeder::class);

    $guru = User::factory()->guru()->create();
    $category = Category::query()->where('name', 'Akademik dan Pembelajaran')->firstOrFail();

    $this->actingAs($guru)
        ->post(route('pengirim.aspirations.store'), [
            'category_id' => $category->id,
            'memo' => 'Mohon penyesuaian jadwal praktikum basis data agar tidak bentrok dengan ujian.',
        ])
        ->assertRedirect();

    Event::assertDispatched(AspirationSubmitted::class);
});

it('menolak kategori di luar peran pengirim dan memo terlalu pendek', function (): void {
    $this->seed(CategorySeeder::class);

    $guru = User::factory()->guru()->create();
    $siswaOnlyCategory = Category::query()->where('name', 'Kesiswaan dan Kedisiplinan')->firstOrFail();

    $this->actingAs($guru)
        ->post(route('pengirim.aspirations.store'), [
            'category_id' => $siswaOnlyCategory->id,
            'memo' => 'Terlalu pendek',
        ])
        ->assertSessionHasErrors(['category_id', 'memo']);

    expect(Aspiration::query()->count())->toBe(0);
});
