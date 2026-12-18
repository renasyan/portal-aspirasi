<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\Role;

/**
 * Cleans a NISN/NIP typed by hand or exported from a spreadsheet.
 *
 * Spreadsheets commonly mangle these numbers: Excel drops leading zeros
 * (0012345678 → 12345678), appends ".0", keeps a leading apostrophe, or turns
 * long NIPs into scientific notation (1,98501E+17), which cannot be recovered.
 */
final class SubmitterIdentifier
{
    public const NISN_LENGTH = 10;

    public const NIP_MAX_LENGTH = 30;

    /**
     * @return array{value: ?string, error: ?string}
     */
    public static function normalize(Role $role, string $raw): array
    {
        $value = trim($raw);
        $value = ltrim($value, "'");
        $value = (string) preg_replace('/\s+/', '', $value);

        if ($value === '') {
            return self::fail(__('accounts.identifier_required', ['label' => $role->identifierLabel()]));
        }

        if (preg_match('/^\d+([.,]\d+)?e\+?\d+$/i', $value) === 1) {
            return self::fail(__('accounts.identifier_scientific', ['label' => $role->identifierLabel()]));
        }

        $value = (string) preg_replace('/[.,]0+$/', '', $value);

        if (preg_match('/^\d+$/', $value) !== 1) {
            return self::fail(__('accounts.identifier_numeric', ['label' => $role->identifierLabel()]));
        }

        if ($role->usesNisn()) {
            if (strlen($value) > self::NISN_LENGTH) {
                return self::fail(__('accounts.identifier_nisn_length'));
            }

            return ['value' => str_pad($value, self::NISN_LENGTH, '0', STR_PAD_LEFT), 'error' => null];
        }

        if (strlen($value) > self::NIP_MAX_LENGTH) {
            return self::fail(__('accounts.identifier_nip_length', ['max' => self::NIP_MAX_LENGTH]));
        }

        return ['value' => $value, 'error' => null];
    }

    /**
     * @return array{value: null, error: string}
     */
    private static function fail(string $message): array
    {
        return ['value' => null, 'error' => $message];
    }
}
