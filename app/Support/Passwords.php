<?php

namespace App\Support;

/** Random, easy-to-read passwords (no 0/O/1/l/I). One per person, shown once to the manager. */
class Passwords
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';

    public static function generate(int $length = 10): string
    {
        $out = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) $out .= self::ALPHABET[random_int(0, $max)];

        return $out;
    }
}
