<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

class HolidaySeeder extends Seeder
{
    /**
     * Indonesian national holidays and joint leave days for 2026 (SKB 3 Menteri).
     *
     * @return list<array{date: string, description: string}>
     */
    public static function definitions(): array
    {
        return [
            ['date' => '2026-01-01', 'description' => 'Tahun Baru 2026 Masehi'],
            ['date' => '2026-01-16', 'description' => 'Isra Mikraj Nabi Muhammad SAW'],
            ['date' => '2026-02-16', 'description' => 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili'],
            ['date' => '2026-02-17', 'description' => 'Tahun Baru Imlek 2577 Kongzili'],
            ['date' => '2026-03-18', 'description' => 'Cuti Bersama Hari Suci Nyepi (Tahun Baru Saka 1948)'],
            ['date' => '2026-03-19', 'description' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)'],
            ['date' => '2026-03-20', 'description' => 'Cuti Bersama Hari Raya Idulfitri 1447 Hijriah'],
            ['date' => '2026-03-21', 'description' => 'Hari Raya Idulfitri 1447 Hijriah (Hari 1)'],
            ['date' => '2026-03-22', 'description' => 'Hari Raya Idulfitri 1447 Hijriah (Hari 2)'],
            ['date' => '2026-03-23', 'description' => 'Cuti Bersama Hari Raya Idulfitri 1447 Hijriah'],
            ['date' => '2026-03-24', 'description' => 'Cuti Bersama Hari Raya Idulfitri 1447 Hijriah'],
            ['date' => '2026-04-03', 'description' => 'Wafat Yesus Kristus'],
            ['date' => '2026-04-05', 'description' => 'Kebangkitan Yesus Kristus (Paskah)'],
            ['date' => '2026-05-01', 'description' => 'Hari Buruh Internasional'],
            ['date' => '2026-05-14', 'description' => 'Kenaikan Yesus Kristus'],
            ['date' => '2026-05-15', 'description' => 'Cuti Bersama Kenaikan Yesus Kristus'],
            ['date' => '2026-05-27', 'description' => 'Hari Raya Iduladha 1447 Hijriah'],
            ['date' => '2026-05-28', 'description' => 'Cuti Bersama Hari Raya Iduladha 1447 Hijriah'],
            ['date' => '2026-05-31', 'description' => 'Hari Raya Waisak 2570 BE'],
            ['date' => '2026-06-01', 'description' => 'Hari Lahir Pancasila'],
            ['date' => '2026-06-16', 'description' => '1 Muharam Tahun Baru Islam 1448 Hijriah'],
            ['date' => '2026-08-17', 'description' => 'Proklamasi Kemerdekaan Republik Indonesia'],
            ['date' => '2026-08-25', 'description' => 'Maulid Nabi Muhammad SAW'],
            ['date' => '2026-12-24', 'description' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)'],
            ['date' => '2026-12-25', 'description' => 'Kelahiran Yesus Kristus (Natal)'],
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $definition) {
            $holiday = Holiday::query()
                ->whereDate('date', $definition['date'])
                ->first();

            if ($holiday !== null) {
                $holiday->update(['description' => $definition['description']]);
            } else {
                Holiday::query()->create($definition);
            }
        }
    }
}
