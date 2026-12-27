<?php

namespace App\Actions;

use LengthException;

/** QR version 6-L in byte mode, mask 0. Larabikes setup URIs are at most 112 ASCII bytes. */
class AuthenticatorQrCode
{
    public static function image(string $uri): string
    {
        if (strlen($uri) > 134) {
            throw new LengthException('Authenticator URI exceeds QR capacity.');
        }

        $data = hex2bin(sprintf('4%02x%s0', strlen($uri), bin2hex($uri)));
        [$first, $second] = str_split(str_pad($data, 136, "\xec\x11"), 68);
        $first = self::withParity($first);
        $second = self::withParity($second);
        $bits = '';
        for ($i = 0; $i < 86; $i++) {
            $bits .= sprintf('%08b%08b', ord($first[$i]), ord($second[$i]));
        }

        $grid = array_fill(0, 41, array_fill(0, 41, null));
        for ($i = 8; $i < 33; $i++) {
            $grid[6][$i] = $grid[$i][6] = $i % 2 === 0;
        }

        // Three finder patterns with quiet borders and the single alignment pattern.
        foreach ([[3, 3], [37, 3], [3, 37], [34, 34]] as [$x, $y]) {
            $alignment = $x === 34;
            $radius = $alignment ? 2 : 4;
            for ($row = max(0, $y - $radius); $row <= min(40, $y + $radius); $row++) {
                for ($col = max(0, $x - $radius); $col <= min(40, $x + $radius); $col++) {
                    $distance = max(abs($row - $y), abs($col - $x));
                    $grid[$row][$col] = $alignment ? $distance !== 1 : $distance !== 2 && $distance !== 4;
                }
            }
        }

        // Both copies of the format word for level L, mask 0, skip timing row/column 6.
        foreach ([0, 1, 2, 3, 4, 5, 7, 8, 7, 5, 4, 3, 2, 1, 0] as $i => $offset) {
            $bit = (0x77C4 >> $i) & 1;
            if ($i < 8) {
                $grid[$offset][8] = $grid[8][40 - $i] = $bit;
            } else {
                $grid[8][$offset] = $grid[26 + $i][8] = $bit;
            }
        }
        $grid[33][8] = true;

        $index = 0;
        $up = true;
        for ($right = 40; $right > 0; $right -= 2) {
            if ($right === 6) {
                $right--;
            }
            for ($i = 0; $i < 41; $i++) {
                $y = $up ? 40 - $i : $i;
                foreach ([$right, $right - 1] as $x) {
                    if ($grid[$y][$x] === null) {
                        $grid[$y][$x] = (int) ($bits[$index++] ?? 0) ^ (int) (($x + $y) % 2 === 0);
                    }
                }
            }
            $up = ! $up;
        }

        $image = imagecreate(490, 490);
        imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocate($image, 0, 0, 0);
        foreach ($grid as $y => $row) {
            foreach ($row as $x => $black) {
                if ($black) {
                    imagefilledrectangle($image, 40 + 10 * $x, 40 + 10 * $y, 49 + 10 * $x, 49 + 10 * $y, $ink);
                }
            }
        }
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,'.base64_encode(ob_get_clean());
    }

    /** Append the 18 Reed-Solomon error correction bytes for one 68-byte block. */
    private static function withParity(string $block): string
    {
        $generator = [239, 251, 183, 113, 149, 175, 199, 215, 240, 220, 73, 82, 173, 75, 32, 67, 217, 146];
        $parity = array_fill(0, 18, 0);
        foreach (str_split($block) as $byte) {
            $factor = ord($byte) ^ array_shift($parity);
            $parity[] = 0;
            foreach ($generator as $i => $coefficient) {
                $product = 0;
                for ($bit = 7; $bit >= 0; $bit--) {
                    $product = ($product << 1) ^ (($product >> 7) * 0x11D);
                    if (($coefficient >> $bit) & 1) {
                        $product ^= $factor;
                    }
                }
                $parity[$i] ^= $product;
            }
        }

        return $block.pack('C*', ...$parity);
    }
}
