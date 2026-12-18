<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use App\Services\DataQuality\AspirationQualityChecker;
use App\Services\DataQuality\SpreadsheetQualityChecker;
use Carbon\CarbonImmutable;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;

beforeEach(function (): void {
    app()->setLocale('id');
});

/**
 * @param  array{results: list<array{code: string, count: int, examples: list<string>}>}  $report
 * @return array<string, array{count: int, examples: list<string>}>
 */
function qualityByCode(array $report): array
{
    return collect($report['results'])->keyBy('code')->map(fn (array $r): array => ['count' => $r['count'], 'examples' => $r['examples']])->all();
}

/**
 * @param  list<list<string>>  $rows
 */
function qualityCsv(array $rows): string
{
    $path = tempnam(sys_get_temp_dir(), 'dq').'.csv';
    $handle = fopen($path, 'w');
    foreach ($rows as $row) {
        fputcsv($handle, $row);
    }
    fclose($handle);

    return $path;
}

describe('tabel aspirations', function (): void {
    it('data demo tidak punya galat', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
        $this->seed(DatabaseSeeder::class);

        $report = (new AspirationQualityChecker)->check();
        $errors = collect($report['results'])->where('severity', 'error')->where('count', '>', 0);

        expect($report['total'])->toBe(60)
            ->and($errors->pluck('code')->all())->toBe([]);
    });

    it('setiap aturan mendeteksi pelanggarannya', function (): void {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
        $t = fn (string $s): CarbonImmutable => CarbonImmutable::parse($s, 'Asia/Jakarta');
        $siswaCategory = Category::query()->where('name', 'Kesiswaan dan Kedisiplinan')->firstOrFail();

        $make = function (string $code, array $attributes, ?callable $state = null): Aspiration {
            $factory = Aspiration::factory();
            $factory = $state ? $state($factory) : $factory;
            // Unique memo per row, so only the intended pair is reported as duplicate (DQ-07).
            $aspiration = $factory->create(['ticket_code' => $code, 'memo' => "Memo uji untuk tiket {$code} yang cukup panjang.", ...$attributes]);
            $aspiration->created_at = CarbonImmutable::parse('2026-11-02 09:00', 'Asia/Jakarta');
            $aspiration->save();

            return $aspiration;
        };

        $make('DQ01-WAKTU', ['forwarded_at' => $t('2026-11-01 09:00')], fn ($f) => $f->forwarded());                 // diteruskan sebelum dikirim
        $make('DQ02-STATUS', ['resolved_at' => $t('2026-11-05 09:00')], fn ($f) => $f->approved());                 // Disetujui tapi ada waktu selesai
        $make('DQ03-TANPA-TERUS', ['forwarded_at' => null, 'priority' => Priority::Sedang], fn ($f) => $f->approved()); // diputuskan tanpa diteruskan
        $make('DQ04-TANPA-BUKTI', [], fn ($f) => $f->resolved());                                                    // selesai tanpa bukti
        $make('DQ05-KATEGORI', ['user_id' => User::factory()->guru(), 'category_id' => $siswaCategory->id]);          // guru memakai kategori siswa
        $make('DQ06-PENDEK', ['memo' => 'AC rusak.']);                                                               // memo terlalu pendek
        $make('DQ07-KEMBAR-1', ['memo' => 'Proyektor kelas XI RPL 2 mati total sejak Senin.']);
        $make('DQ07-KEMBAR-2', ['memo' => '  proyektor kelas XI RPL 2   mati total sejak senin. ']);                // sama setelah dinormalisasi
        $make('DQ08-LABEL', ['sentiment' => Sentiment::Negatif, 'sentiment_model' => null, 'sentiment_confidence' => 1.7]);
        $make('DQ09-PRIORITAS', ['priority' => null], fn ($f) => $f->forwarded());                                  // diteruskan tanpa prioritas
        $make('DQ10-BELUM-LABEL', ['sentiment' => null]);
        $make('DQ11-SLA', ['sla_due_at' => $t('2026-11-03 09:00'), 'decided_at' => $t('2026-11-04 09:00'), 'forwarded_at' => $t('2026-11-03 08:00')], fn ($f) => $f->approved());

        $found = qualityByCode((new AspirationQualityChecker)->check());

        foreach ([
            'DQ-01' => 'DQ01-WAKTU', 'DQ-02' => 'DQ02-STATUS', 'DQ-03' => 'DQ03-TANPA-TERUS', 'DQ-04' => 'DQ04-TANPA-BUKTI',
            'DQ-05' => 'DQ05-KATEGORI', 'DQ-06' => 'DQ06-PENDEK', 'DQ-07' => 'DQ07-KEMBAR-1', 'DQ-08' => 'DQ08-LABEL',
            'DQ-09' => 'DQ09-PRIORITAS', 'DQ-10' => 'DQ10-BELUM-LABEL', 'DQ-11' => 'DQ11-SLA',
        ] as $rule => $ticket) {
            expect($found[$rule]['count'])->toBeGreaterThan(0, $rule)
                ->and($found[$rule]['examples'])->toContain($ticket);
        }
        expect($found['DQ-07']['examples'])->toContain('DQ07-KEMBAR-2');
    });

    it('perintah aspirasi:data-quality berhasil untuk data bersih dan gagal untuk data bermasalah', function (): void {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 17:00:00', 'Asia/Jakarta'));
        $this->seed(DatabaseSeeder::class);

        $this->artisan('aspirasi:data-quality')
            ->expectsOutputToContain(__('quality.command.ok'))
            ->assertSuccessful();

        Aspiration::factory()->resolved()->create(['ticket_code' => 'TANPA-BUKTI']);

        $this->artisan('aspirasi:data-quality')
            ->expectsOutputToContain('TANPA-BUKTI')
            ->expectsOutputToContain(__('quality.command.fail'))
            ->assertFailed();
    });
});

describe('file spreadsheet', function (): void {
    beforeEach(function (): void {
        $this->seed([RoleSeeder::class, CategorySeeder::class]);
    });

    it('setiap aturan mendeteksi pelanggarannya', function (): void {
        $header = ['aspiration_id', 'peran', 'kategori', 'prioritas', 'isi', 'submitted_at', 'closed_at', 'status', 'punya_bukti', 'label_sentimen'];
        $ok = fn (string $id, array $over = []): array => array_values(array_merge(array_combine($header, [
            $id, 'Siswa', 'Fasilitas dan Infrastruktur', 'Sedang', "Proyektor kelas {$id} mati sejak pagi, mohon diperbaiki.",
            '2026-11-02 09:00', '2026-11-05 09:00', 'Selesai', '1', 'negatif',
        ]), $over));

        $path = qualityCsv([
            $header,
            $ok('BAIK-1'),
            $ok('XL02', ['peran' => 'Karyawan']),
            $ok('XL14', ['peran' => 'SISWA']),
            $ok('XL03', ['kategori' => 'Kantin']),
            $ok('XL04', ['peran' => 'Guru', 'kategori' => 'Kesiswaan dan Kedisiplinan']),
            $ok('XL05', ['status' => 'Hilang']),
            $ok('XL06', ['punya_bukti' => '0']),
            $ok('XL07', ['isi' => 'AC rusak']),
            $ok('XL08-A', ['isi' => 'Wifi lab lambat sekali saat praktik jaringan.']),
            $ok('XL08-B', ['isi' => 'Wifi lab lambat sekali saat praktik jaringan.']),
            $ok('XL09', ['closed_at' => '2026-11-01 09:00']),
            $ok('XL10', ['prioritas' => 'Darurat']),
            $ok('XL11', ['label_sentimen' => 'marah']),
            $ok('XL15-A', ['isi' => 'Kursi kelas X RPL banyak yang patah dan goyang.', 'label_sentimen' => 'negatif']),
            $ok('XL15-B', ['isi' => 'Kursi kelas X RPL banyak yang patah dan goyang.', 'label_sentimen' => 'netral']),
        ]);

        $report = (new SpreadsheetQualityChecker)->check($path);
        $found = qualityByCode($report);

        expect($report['total'])->toBe(15)
            ->and($found['XL-01']['count'])->toBe(0)
            ->and($found['XL-12']['count'])->toBe(0);

        foreach ([
            'XL-02' => 'XL02', 'XL-14' => 'XL14', 'XL-03' => 'XL03', 'XL-04' => 'XL04', 'XL-05' => 'XL05',
            'XL-06' => 'XL06', 'XL-07' => 'XL07', 'XL-08' => 'XL08-A', 'XL-09' => 'XL09', 'XL-10' => 'XL10',
            'XL-11' => 'XL11', 'XL-15' => 'XL15-A',
        ] as $rule => $id) {
            expect($found[$rule]['examples'])->toContain($id);
        }

        // Baris yang baik tidak pernah disebut sebagai pelanggaran galat.
        foreach (collect($report['results'])->where('severity', 'error') as $result) {
            expect($result['examples'])->not->toContain('BAIK-1');
        }
        // Hanya status Selesai yang muncul (selain "Hilang"), jadi 4 status sistem lain dilaporkan tidak ada.
        expect($found['XL-13']['count'])->toBe(4);
    });

    it('melaporkan kolom wajib yang hilang dan ketiadaan label sentimen', function (): void {
        $path = qualityCsv([
            ['kode', 'kategori', 'catatan'],
            ['A-1', 'Fasilitas dan Infrastruktur', 'tidak ada kolom isi dan peran'],
        ]);

        $found = qualityByCode((new SpreadsheetQualityChecker)->check($path));

        expect($found['XL-01']['examples'])->toBe(['role', 'text'])
            ->and($found['XL-12']['count'])->toBe(1);
    });

    it('perintah --file gagal untuk file yang tidak ada', function (): void {
        $this->artisan('aspirasi:data-quality', ['--file' => 'D:/tidak/ada.csv'])->assertFailed();
    });
});
