<?php

namespace Tests\Unit\Wallet;

use App\Modules\Wallet\Services\BankCatalogService;
use Tests\TestCase;

class BankCatalogServiceTest extends TestCase
{
    public function test_bank_list_is_empty_while_withdrawals_are_disabled(): void
    {
        $service = app(BankCatalogService::class);

        $this->assertSame([], $service->allowedBanks());
        $this->assertSame([], $service->filterAllowed([
            ['name' => 'Access Bank', 'code' => '044'],
            ['name' => 'Heritage Bank', 'code' => '030'],
            ['name' => 'Guaranty Trust Bank', 'code' => '058'],
        ]));
    }
}
