<?php

namespace App\Modules\Wallet\Services;

class BankCatalogService
{
    /**
     * Bank list is unused while withdrawals are disabled.
     *
     * @return list<array{name: string, code: string}>
     */
    public function allowedBanks(): array
    {
        return [];
    }

    /**
     * @param  list<array{name: string, code: string}>  $banks
     * @return list<array{name: string, code: string}>
     */
    public function filterAllowed(array $banks): array
    {
        return [];
    }
}
