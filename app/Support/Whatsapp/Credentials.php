<?php

namespace App\Support\Whatsapp;

use App\Models\User;
use App\Support\Owner\Billing;

/** Builds the one-time credentials box data + the WhatsApp message. The password is never logged or stored in plain text. */
class Credentials
{
    public static function username(string $phone): string
    {
        return str_starts_with($phone, '62') ? '0' . substr($phone, 2) : $phone;
    }

    public static function make(User $user, string $plain, string $propertyName, bool $reset): array
    {
        $username = self::username((string) $user->phone);
        $msg = "Halo {$user->name}, akun penghuni Anda di {$propertyName} sudah siap.\n"
            . 'Alamat: ' . route('login') . "\n"
            . "Nama pengguna: {$username}\n"
            . "Kata sandi: {$plain}\n"
            . 'Silakan masuk, lalu ganti kata sandi di menu Profil. Jangan bagikan kata sandi ini kepada siapa pun.';

        return ['name' => $user->name, 'username' => $username, 'password' => $plain, 'reset' => $reset,
            'wa' => 'https://wa.me/' . Billing::phone((string) $user->phone) . '?text=' . rawurlencode($msg)];
    }
}
