<?php

declare(strict_types=1);

use App\Enums\AspirationStatus;
use App\Enums\Role;
use App\Models\Aspiration;
use App\Models\AspirationLog;
use App\Models\Category;
use App\Models\User;
use Carbon\CarbonImmutable;

it('merender layout pengirim mobile dengan identitas pengguna dan bottom nav 3 menu untuk semua peran pengirim', function (Role $role, ?string $className): void {
    $user = User::factory()->withRole($role)->create([
        'name' => 'Pengguna Uji',
        'class_name' => $className,
    ]);

    $response = $this->actingAs($user)->get('/');

    $response
        ->assertOk()
        ->assertSee(__('portal.submitter_heading_prefix'))
        ->assertSee(__('portal.submitter_heading_accent'))
        ->assertSee('Pengguna Uji')
        ->assertSee($user->username)
        ->assertSee(__('portal.nav_home'))
        ->assertSee(__('portal.nav_add'))
        ->assertSee(__('portal.nav_history'))
        ->assertSee(__('portal.logout'))
        ->assertSee(route('logout'), false)
        ->assertSee('aria-current="page"', false)
        ->assertSee('<svg', false)
        ->assertDontSee('figma.com/api/mcp/asset', false);

    if ($className !== null) {
        $response->assertSee($className);
    }
})->with([
    'siswa' => [Role::Siswa, 'XII RPL 1'],
    'ortu' => [Role::Ortu, null],
    'guru' => [Role::Guru, null],
]);

it('merender layout admin untuk PJ dengan menu Manajemen akun tanpa menu Pengaturan', function (): void {
    $pj = User::factory()->pj()->create(['name' => 'Budi Santoso']);
    Aspiration::factory()->pending()->count(3)->create();

    $response = $this->actingAs($pj)->get('/admin');

    $response
        ->assertOk()
        ->assertSee(__('portal.school_name'))
        ->assertSee(__('portal.nav_admin_home'))
        ->assertSee(__('portal.nav_admin_queue'))
        ->assertSee(__('portal.nav_admin_kpi'))
        ->assertSee(__('portal.menu_management'))
        ->assertSee(__('portal.nav_admin_accounts'))
        ->assertSee('Budi Santoso')
        ->assertSee(__('portal.role_pj'))
        ->assertSeeText('PJ')
        ->assertSeeText('3')
        ->assertSee(__('portal.logout'))
        ->assertSee('<svg', false)
        ->assertDontSee(__('portal.nav_admin_settings'))
        ->assertDontSee(__('portal.menu_policy'))
        ->assertDontSee('figma.com/api/mcp/asset', false);
});

it('merender layout admin untuk KS tanpa menu Manajemen akun maupun Pengaturan', function (): void {
    $ks = User::factory()->ks()->create(['name' => 'Drs. Ahmad Fauzi']);

    $response = $this->actingAs($ks)->get('/admin');

    $response
        ->assertOk()
        ->assertSee(__('portal.school_name'))
        ->assertSee(__('portal.nav_admin_home'))
        ->assertSee(__('portal.nav_admin_queue'))
        ->assertSee(__('portal.nav_admin_kpi'))
        ->assertSee('Drs. Ahmad Fauzi')
        ->assertSee(__('portal.role_ks'))
        ->assertSeeText('KS')
        ->assertSee(__('portal.logout'))
        ->assertDontSee(__('portal.nav_admin_accounts'))
        ->assertDontSee(__('portal.menu_management'))
        ->assertDontSee(__('portal.menu_policy'))
        ->assertDontSee(__('portal.nav_admin_settings'))
        ->assertDontSee('figma.com/api/mcp/asset', false);
});

it('merender komponen status-badge dengan label SOP 7.1 dan palet warna untuk seluruh 5 status', function (
    AspirationStatus $status,
    string $expectedLabel,
    string $expectedBgClass,
    string $expectedTextClass,
): void {
    $fromEnum = $this->blade('<x-status-badge :status="$status" />', ['status' => $status]);
    $fromString = $this->blade('<x-status-badge :status="$status" />', ['status' => $status->value]);

    $fromEnum
        ->assertSee($expectedLabel)
        ->assertSee($expectedBgClass, false)
        ->assertSee($expectedTextClass, false);

    $fromString->assertSee($expectedLabel);
})->with([
    'pending' => [AspirationStatus::Pending, 'Diterima', 'bg-[#f1f5f9]', 'text-[#334155]'],
    'approved' => [AspirationStatus::Approved, 'Disetujui', 'bg-[#f0f9ff]', 'text-[#075985]'],
    'in_progress' => [AspirationStatus::InProgress, 'Sedang Diproses', 'bg-[#fff7ed]', 'text-[#9a3412]'],
    'resolved' => [AspirationStatus::Resolved, 'Selesai Dieksekusi', 'bg-[#ecfdf5]', 'text-[#065f46]'],
    'rejected' => [AspirationStatus::Rejected, 'Ditolak', 'bg-[#fff1f2]', 'text-[#9f1239]'],
]);

it('merender komponen ticket-card dalam mode tautan dan statis lengkap dengan badge status, metadata, dan ringkasan', function (): void {
    $category = Category::factory()->create(['name' => 'Fasilitas dan Infrastruktur']);
    $aspiration = Aspiration::factory()->resolved()->create([
        'ticket_code' => 'ASP-2026-00042',
        'category_id' => $category->id,
        'memo' => 'AC ruang praktik Lab RPL 2 mati saat sesi pemrograman berlangsung.',
        'location' => 'Lab RPL 2',
    ]);
    $aspiration->created_at = CarbonImmutable::create(2026, 11, 22, 10, 0, 0, 'Asia/Jakarta');
    $aspiration->timestamps = false;
    $aspiration->save();

    AspirationLog::factory()->create([
        'aspiration_id' => $aspiration->id,
        'from_status' => AspirationStatus::InProgress,
        'to_status' => AspirationStatus::Resolved,
        'note' => 'Foto perbaikan unit AC sudah diunggah oleh teknisi.',
        'created_at' => CarbonImmutable::create(2026, 11, 24, 14, 0, 0, 'Asia/Jakarta'),
    ]);

    $aspiration->load(['category', 'logs']);

    $asLink = $this->blade(
        '<x-ticket-card :aspiration="$aspiration" href="/riwayat/42" />',
        ['aspiration' => $aspiration]
    );

    $asLink
        ->assertSee('<a', false)
        ->assertSee('href="/riwayat/42"', false)
        ->assertSee('#ASP-2026-00042')
        ->assertSee('22 Nov 2026')
        ->assertSee('Selesai Dieksekusi')
        ->assertSee('AC ruang praktik Lab RPL 2 mati saat sesi pemrograman berlangsung.')
        ->assertSee('Fasilitas dan Infrastruktur · Lab RPL 2')
        ->assertSee('Foto perbaikan unit AC sudah diunggah oleh teknisi.');

    $asArticle = $this->blade(
        '<x-ticket-card :aspiration="$aspiration" summary="Ringkasan khusus kartu." />',
        ['aspiration' => $aspiration]
    );

    $asArticle
        ->assertSee('<article', false)
        ->assertSee('Ringkasan khusus kartu.')
        ->assertDontSee('href="/riwayat/42"', false);
});
