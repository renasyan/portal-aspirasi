<?php

declare(strict_types=1);

use App\Models\Aspiration;
use App\Models\Attachment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('mengizinkan pemilik tiket dan admin membuka lampiran disk private lewat signed URL 10 menit', function (): void {
    Storage::fake('private');

    $owner = User::factory()->siswa()->create();
    $pj = User::factory()->pj()->create();
    $ks = User::factory()->ks()->create();
    $aspiration = Aspiration::factory()->resolved()->create(['user_id' => $owner->id]);

    $path = 'aspirasi/2026/'.$aspiration->ticket_code.'/bukti-uuid.pdf';
    Storage::disk('private')->put($path, '%PDF-1.4 fake content');

    $attachment = Attachment::factory()->create([
        'aspiration_id' => $aspiration->id,
        'type' => Attachment::TYPE_EVIDENCE_RESOLUTION,
        'disk' => 'private',
        'path' => $path,
        'original_name' => 'berita-acara.pdf',
        'mime' => 'application/pdf',
        'size' => 1024,
    ]);

    $signedUrl = $attachment->signedUrl();

    $this->actingAs($owner)->get($signedUrl)->assertOk();
    $this->actingAs($pj)->get($signedUrl)->assertOk();
    $this->actingAs($ks)->get($signedUrl)->assertOk();
});

it('menolak akses lampiran tanpa signed URL, milik pengguna lain, atau setelah kedaluwarsa 10 menit', function (): void {
    Storage::fake('private');

    $owner = User::factory()->siswa()->create();
    $other = User::factory()->siswa()->create();
    $aspiration = Aspiration::factory()->resolved()->create(['user_id' => $owner->id]);

    $path = 'aspirasi/2026/'.$aspiration->ticket_code.'/rahasia-uuid.jpg';
    Storage::disk('private')->put($path, 'fake-image-bytes');

    $attachment = Attachment::factory()->create([
        'aspiration_id' => $aspiration->id,
        'type' => Attachment::TYPE_EVIDENCE_SUBMITTER,
        'disk' => 'private',
        'path' => $path,
        'original_name' => 'rahasia.jpg',
        'mime' => 'image/jpeg',
        'size' => 512,
    ]);

    // Tanpa tanda tangan -> 403
    $unsignedUrl = route('attachments.show', ['attachment' => $attachment->id]);
    $this->actingAs($owner)->get($unsignedUrl)->assertForbidden();

    // Pengguna lain meski memegang signed URL -> 403 via AspirationPolicy
    $signedUrl = $attachment->signedUrl();
    $this->actingAs($other)->get($signedUrl)->assertForbidden();

    // Kedaluwarsa setelah 10 menit -> 403
    $this->travel(11)->minutes();
    $this->actingAs($owner)->get($signedUrl)->assertForbidden();
});
