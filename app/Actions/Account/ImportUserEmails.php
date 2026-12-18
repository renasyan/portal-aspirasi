<?php

declare(strict_types=1);

namespace App\Actions\Account;

use App\Enums\Role;
use App\Models\User;
use App\Support\SubmitterIdentifier;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ImportUserEmails
{
    /**
     * Accepted header names per field (template first, legacy/English aliases after).
     */
    private const HEADER_ALIASES = [
        'role' => ['peran', 'role'],
        'identifier' => ['nisn_nip', 'nisn/nip', 'nisn', 'nip'],
        'username' => ['username', 'kode_akun'],
        'name' => ['nama', 'name', 'nama_lengkap'],
        'email' => ['email', 'e-mail', 'alamat_email'],
        'class_name' => ['kelas', 'class_name'],
    ];

    /**
     * Accepted values in the "peran" column.
     */
    private const ROLE_ALIASES = [
        'siswa' => Role::Siswa,
        'ortu' => Role::Ortu,
        'orang tua' => Role::Ortu,
        'orangtua' => Role::Ortu,
        'wali' => Role::Ortu,
        'guru' => Role::Guru,
    ];

    /**
     * Import or update submitter accounts from a CSV file.
     *
     * Template header: peran,nisn_nip,nama,email,kelas (comma or semicolon separated).
     * Legacy header: username,email (optional: name, role, class_name).
     * Existing accounts only get their email updated; unknown ones are created as belum_aktif.
     *
     * @return array{updated: int, created: int, skipped: int, errors: list<string>}
     */
    public function handle(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return $this->result(errors: [__('accounts.import_unreadable')]);
        }

        [$firstLine, $headerLine] = $this->readFirstMeaningfulLine($handle);

        if ($firstLine === null) {
            fclose($handle);

            return $this->result(errors: [__('accounts.import_empty')]);
        }

        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        $columns = $this->mapColumns(str_getcsv($firstLine, $delimiter, '"', ''));

        $hasIdentity = isset($columns['username']) || (isset($columns['role'], $columns['identifier']));

        if (! $hasIdentity || ! isset($columns['email'])) {
            fclose($handle);

            return $this->result(errors: [__('accounts.import_bad_header')]);
        }

        $updated = 0;
        $created = 0;
        $skipped = 0;
        $errors = [];
        $lineNumber = $headerLine;
        $seenUsernames = [];
        $seenEmails = [];
        $createAccount = app(CreateSubmitterAccount::class);

        DB::transaction(function () use (
            $handle, $delimiter, $columns, $createAccount,
            &$updated, &$created, &$skipped, &$errors, &$lineNumber, &$seenUsernames, &$seenEmails
        ): void {
            while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $lineNumber++;

                if (count(array_filter($row, fn (?string $v): bool => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $cell = fn (string $field): string => isset($columns[$field]) ? trim((string) ($row[$columns[$field]] ?? '')) : '';
                $skip = function (string $message) use (&$skipped, &$errors, $lineNumber): void {
                    $skipped++;
                    $errors[] = __('accounts.import_row', ['line' => $lineNumber, 'message' => $message]);
                };

                $roleText = strtolower($cell('role'));
                $role = self::ROLE_ALIASES[$roleText] ?? null;

                if ($roleText !== '' && $role === null) {
                    $skip(__('accounts.import_bad_role', ['role' => $cell('role')]));

                    continue;
                }

                // Identity: the template's peran + nisn_nip, or a legacy full username.
                $username = $cell('username');
                if ($username === '') {
                    if ($role === null) {
                        $skip(__('accounts.import_role_required'));

                        continue;
                    }

                    $identifier = SubmitterIdentifier::normalize($role, $cell('identifier'));
                    if ($identifier['error'] !== null) {
                        $skip($identifier['error']);

                        continue;
                    }

                    $username = $role->usernameFor($identifier['value']);
                }

                $email = strtolower($cell('email'));
                if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skip(__('accounts.import_bad_email', ['email' => $cell('email') !== '' ? $cell('email') : '-']));

                    continue;
                }

                if (isset($seenUsernames[$username])) {
                    $skip(__('accounts.import_duplicate_identity', ['first' => $seenUsernames[$username]]));

                    continue;
                }

                if (isset($seenEmails[$email])) {
                    $skip(__('accounts.import_duplicate_email', ['email' => $email, 'first' => $seenEmails[$email]]));

                    continue;
                }

                $user = User::query()->where('username', $username)->first();

                $emailTaken = User::query()
                    ->where('email', $email)
                    ->when($user !== null, fn ($query) => $query->whereKeyNot($user->id))
                    ->exists();

                if ($emailTaken) {
                    $skip(__('accounts.import_email_taken', ['email' => $email]));

                    continue;
                }

                if ($user !== null) {
                    if (! ($user->primaryRole()?->isSubmitter() ?? false)) {
                        $skip(__('accounts.import_not_submitter', ['username' => $username]));

                        continue;
                    }

                    if ($role !== null && $user->primaryRole() !== $role) {
                        $skip(__('accounts.import_role_mismatch', ['username' => $username, 'role' => $user->primaryRole()?->label()]));

                        continue;
                    }

                    if ($user->email !== $email) {
                        $user->forceFill(['email' => $email])->save();
                        $updated++;
                    }

                    $seenUsernames[$username] = $lineNumber;
                    $seenEmails[$email] = $lineNumber;

                    continue;
                }

                $name = $cell('name');
                if ($name === '' || $role === null) {
                    $skip(__('accounts.import_new_needs_name', ['username' => $username]));

                    continue;
                }

                $createAccount->handle($role, $username, $name, $email, $cell('class_name'));
                $created++;
                $seenUsernames[$username] = $lineNumber;
                $seenEmails[$email] = $lineNumber;
            }
        });

        fclose($handle);

        return $this->result($updated, $created, $skipped, $errors);
    }

    /**
     * Skip blank lines and the "sep=," hint line Excel understands; strip a UTF-8 BOM.
     *
     * @param  resource  $handle
     * @return array{0: ?string, 1: int} [header line, its 1-based line number]
     */
    private function readFirstMeaningfulLine($handle): array
    {
        $lineNumber = 0;

        while (($line = fgets($handle)) !== false) {
            $lineNumber++;
            $line = trim(ltrim($line, "\xEF\xBB\xBF"));

            if ($line === '' || preg_match('/^"?sep=.?"?$/i', $line) === 1) {
                continue;
            }

            return [$line, $lineNumber];
        }

        return [null, $lineNumber];
    }

    /**
     * @param  list<string|null>  $header
     * @return array<string, int>
     */
    private function mapColumns(array $header): array
    {
        $normalized = array_map(
            fn (?string $column): string => (string) preg_replace('/\s+/', '_', strtolower(trim((string) $column))),
            $header
        );

        $columns = [];
        foreach (self::HEADER_ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                $index = array_search(str_replace(' ', '_', $alias), $normalized, true);
                if ($index !== false) {
                    $columns[$field] = (int) $index;

                    break;
                }
            }
        }

        return $columns;
    }

    /**
     * @param  list<string>  $errors
     * @return array{updated: int, created: int, skipped: int, errors: list<string>}
     */
    private function result(int $updated = 0, int $created = 0, int $skipped = 0, array $errors = []): array
    {
        return compact('updated', 'created', 'skipped', 'errors');
    }
}
