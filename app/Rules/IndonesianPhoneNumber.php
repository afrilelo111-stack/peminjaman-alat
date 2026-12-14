<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi nomor HP Indonesia.
 *
 * Aturan ini menerima variasi penulisan nomor HP Indonesia, yaitu:
 * - 08xxxxxxxxxx
 * - 628xxxxxxxxxx
 * - +628xxxxxxxxxx
 *
 * Spasi, tanda hubung, titik, dan tanda kurung diperbolehkan agar
 * pengguna dapat menuliskan nomor dengan format yang nyaman.
 */
class IndonesianPhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_scalar($value)) {
            $fail('Format nomor HP tidak valid.');

            return;
        }

        // Menghapus pemisah yang umum digunakan pada nomor telepon.
        $normalized = preg_replace('/[\s\-\.\(\)]+/', '', (string) $value);

        if (!preg_match('/^(?:\+62|62|0)8[1-9][0-9]{6,11}$/', $normalized)) {
            $fail('Format nomor HP tidak valid. Gunakan nomor HP Indonesia, misalnya 081234567890 atau +6281234567890.');
        }
    }
}
