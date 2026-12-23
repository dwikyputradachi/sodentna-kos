<?php

namespace App\Support\Whatsapp;

final class SendResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $error = null,
        public readonly bool $deferred = false,
        public readonly bool $uncertain = false,
    ) {
    }

    public function status(): string
    {
        return $this->ok ? 'sent' : ($this->uncertain ? 'uncertain' : 'failed');
    }
}
