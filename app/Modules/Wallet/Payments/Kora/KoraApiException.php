<?php

namespace App\Modules\Wallet\Payments\Kora;

use RuntimeException;

class KoraApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
    ) {
        parent::__construct($message);
    }

    public function notFound(): bool
    {
        return $this->status === 404;
    }

    public function unauthorized(): bool
    {
        return in_array($this->status, [401, 403], true);
    }
}
