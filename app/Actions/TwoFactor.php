<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use ParagonIE\ConstantTime\Base32;

class TwoFactor
{
    /** Verify RFC 6238 codes, allowing one step of clock drift in either direction. */
    public static function consume(User $user, string $code): void
    {
        if ($user->two_factor_secret && preg_match('/^[0-9]{6}$/D', $code)) {
            $secret = Base32::decodeUpper($user->two_factor_secret);
            $current = intdiv(now()->timestamp, 30);
            for ($step = $current - 1; $step <= $current + 1; $step++) {
                if ($step <= $user->two_factor_last_step) {
                    continue;
                }

                $mac = hash_hmac('sha1', pack('J', $step), $secret, true);
                $offset = ord($mac[19]) & 15;
                $number = unpack('N', $mac, $offset)[1] & 0x7FFFFFFF;
                if (hash_equals(sprintf('%06d', $number % 1000000), $code)) {
                    $user->two_factor_last_step = $step;

                    return;
                }
            }
        } elseif ($user->two_factor_secret) {
            $codes = $user->two_factor_recovery_codes ?? [];
            $index = array_search(hash('sha256', strtolower($code)), $codes, true);
            if ($index !== false) {
                unset($codes[$index]);
                $user->two_factor_recovery_codes = array_values($codes);

                return;
            }
        }

        throw ValidationException::withMessages(['code' => 'Invalid or already used code. Try a fresh code.']);
    }

    /** @return list<string> */
    public static function replaceRecoveryCodes(User $user): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = implode('-', str_split(bin2hex(random_bytes(10)), 5));
        }
        $user->two_factor_recovery_codes = array_map(fn (string $code): string => hash('sha256', $code), $codes);

        return $codes;
    }
}
