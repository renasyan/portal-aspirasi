<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Default aspiration categories mapped to submitter roles (6/4/2 per DECISIONS D-01).
     *
     * @return list<array{name: string, roles: list<string>}>
     */
    public static function definitions(): array
    {
        return [
            [
                'name' => 'Akademik dan Pembelajaran',
                'roles' => [Role::Siswa->value, Role::Ortu->value, Role::Guru->value],
            ],
            [
                'name' => 'Fasilitas dan Infrastruktur',
                'roles' => [Role::Siswa->value, Role::Ortu->value, Role::Guru->value],
            ],
            [
                'name' => 'Kesiswaan dan Kedisiplinan',
                'roles' => [Role::Siswa->value],
            ],
            [
                'name' => 'Lingkungan dan Kebersihan',
                'roles' => [Role::Siswa->value],
            ],
            [
                'name' => 'Keamanan dan Kenyamanan',
                'roles' => [Role::Siswa->value, Role::Ortu->value],
            ],
            [
                'name' => 'Pelayanan dan Informasi Sekolah',
                'roles' => [Role::Siswa->value, Role::Ortu->value],
            ],
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $definition) {
            Category::query()->updateOrCreate(
                ['name' => $definition['name']],
                [
                    'roles' => $definition['roles'],
                    'is_active' => true,
                ]
            );
        }
    }
}
