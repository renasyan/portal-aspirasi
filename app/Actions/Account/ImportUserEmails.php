<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\ActivationStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role as SpatieRole;

class ImportUserEmails
{
    /**
     * Import or update submitter emails from a CSV file.
     *
     * Supported headers: username, email (optional: name, role, class_name).
     *
     * @return array{updated: int, created: int, skipped: int, errors: list<string>}
     */
    public function handle(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return ['updated' => 0, 'created' => 0, 'skipped' => 0, 'errors' => ['Berkas CSV tidak dapat dibaca.']];
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return ['updated' => 0, 'created' => 0, 'skipped' => 0, 'errors' => ['Berkas CSV kosong.']];
        }

        $columns = array_map(
            fn (?string $col): string => strtolower(trim(ltrim((string) $col, "\xEF\xBB\xBF"))),
            $header
        );

        $usernameIdx = array_search('username', $columns, true);
        $emailIdx = array_search('email', $columns, true);
        $nameIdx = array_search('name', $columns, true);
        $roleIdx = array_search('role', $columns, true);
        $classIdx = array_search('class_name', $columns, true);

        if ($usernameIdx === false || $emailIdx === false) {
            fclose($handle);

            return [
                'updated' => 0,
                'created' => 0,
                'skipped' => 0,
                'errors' => ['Header CSV wajib memuat kolom username dan email.'],
            ];
        }

        $updated = 0;
        $created = 0;
        $skipped = 0;
        $errors = [];
        $lineNumber = 1;
        $submitterRoles = Role::submitterValues();

        DB::transaction(function () use (
            $handle,
            $usernameIdx,
            $emailIdx,
            $nameIdx,
            $roleIdx,
            $classIdx,
            $submitterRoles,
            &$updated,
            &$created,
            &$skipped,
            &$errors,
            &$lineNumber
        ): void {
            while (($row = fgetcsv($handle)) !== false) {
                $lineNumber++;

                if ($row === [null] || count(array_filter($row, fn (?string $v): bool => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $username = trim((string) ($row[$usernameIdx] ?? ''));
                $email = strtolower(trim((string) ($row[$emailIdx] ?? '')));

                if ($username === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped++;
                    $errors[] = "Baris {$lineNumber}: username atau format email tidak valid.";

                    continue;
                }

                $user = User::query()->where('username', $username)->first();

                $emailConflict = User::query()
                    ->where('email', $email)
                    ->when($user !== null, fn ($q) => $q->whereKeyNot($user->id))
                    ->exists();

                if ($emailConflict) {
                    $skipped++;
                    $errors[] = "Baris {$lineNumber}: email {$email} sudah digunakan akun lain.";

                    continue;
                }

                if ($user !== null) {
                    $primaryRole = $user->primaryRole();
                    if ($primaryRole === null || ! $primaryRole->isSubmitter()) {
                        $skipped++;
                        $errors[] = "Baris {$lineNumber}: akun {$username} bukan akun pengirim.";

                        continue;
                    }

                    $user->forceFill([
                        'email' => $email,
                    ])->save();

                    $updated++;

                    continue;
                }

                $name = $nameIdx !== false ? trim((string) ($row[$nameIdx] ?? '')) : '';
                $roleValue = $roleIdx !== false ? strtolower(trim((string) ($row[$roleIdx] ?? ''))) : '';
                $className = $classIdx !== false ? trim((string) ($row[$classIdx] ?? '')) : '';

                if ($name === '' || ! in_array($roleValue, $submitterRoles, true)) {
                    $skipped++;
                    $errors[] = "Baris {$lineNumber}: username {$username} tidak ditemukan (lengkapi kolom name & role untuk akun baru).";

                    continue;
                }

                $newUser = User::query()->create([
                    'username' => $username,
                    'name' => $name,
                    'email' => $email,
                    'class_name' => $className !== '' ? $className : null,
                    'password' => Hash::make(Str::random(32)),
                    'activation_status' => ActivationStatus::BelumAktif,
                    'activated_at' => null,
                    'activated_by' => null,
                ]);

                SpatieRole::findOrCreate($roleValue, 'web');
                $newUser->assignRole($roleValue);
                $created++;
            }
        });

        fclose($handle);

        return [
            'updated' => $updated,
            'created' => $created,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }
}
