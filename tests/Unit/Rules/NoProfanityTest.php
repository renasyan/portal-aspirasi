<?php

declare(strict_types=1);

use App\Rules\NoProfanity;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

uses(TestCase::class);

function makeTempProfanityList(string $content): string
{
    $path = tempnam(sys_get_temp_dir(), 'profanity_');
    file_put_contents($path, $content);

    return $path;
}

it('meloloskan teks sopan dan menolak kata terlarang termasuk variasi huruf besar dan leetspeak', function (): void {
    $listPath = makeTempProfanityList("# komentar\nbodoh\nfrasa kasar\n");

    try {
        $rule = new NoProfanity($listPath);

        // Teks sopan lolos
        expect(Validator::make(
            ['memo' => 'AC di Lab RPL 2 mati sejak pagi sehingga kelas menjadi panas.'],
            ['memo' => [$rule]]
        )->passes())->toBeTrue();

        // Tidak memicu false-positive pada potongan substring di dalam kata lain
        expect(Validator::make(
            ['memo' => 'Kami butuh pembodohan yang dihindari dengan materi praktikum baru.'],
            ['memo' => [$rule]]
        )->passes())->toBeTrue();

        // Kata kasar langsung ditolak tanpa membocorkan katanya
        $direct = Validator::make(
            ['memo' => 'Pengurusnya terlalu BODOH mengurus jadwal kelas kami.'],
            ['memo' => [$rule]]
        );
        expect($direct->fails())->toBeTrue()
            ->and(strtolower($direct->errors()->first('memo')))->not->toContain('bodoh');

        // Variasi leetspeak (0->o, 4->a, 3->e, 1->i) ditolak
        $leet = Validator::make(
            ['memo' => 'Sistem ini b0d0h sekali dan tidak membantu siswa belajar.'],
            ['memo' => [$rule]]
        );
        expect($leet->fails())->toBeTrue();

        // Frasa utuh ditolak
        $phrase = Validator::make(
            ['memo' => 'Ini adalah fr4s4 k4s4r yang tidak pantas ditulis di portal.'],
            ['memo' => [$rule]]
        );
        expect($phrase->fails())->toBeTrue();
    } finally {
        @unlink($listPath);
    }
});
