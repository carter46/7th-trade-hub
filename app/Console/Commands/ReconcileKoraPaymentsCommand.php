<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\WalletFunding;
use App\Modules\Catalog\Services\PlatformCheckoutService;
use App\Modules\Wallet\Payments\Kora\KoraCheckout;
use App\Modules\Wallet\Services\DepositCheckoutService;
use Illuminate\Console\Command;

class ReconcileKoraPaymentsCommand extends Command
{
    protected $signature = 'korapay:reconcile {--minutes=15 : Age threshold for stuck records}';

    protected $description = 'Verify stuck Kora Pay catalog orders and wallet fundings';

    public function handle(
        KoraCheckout $kora,
        PlatformCheckoutService $checkout,
        DepositCheckoutService $deposits,
    ): int {
        if (! $kora->isConfigured()) {
            $this->warn('Kora Pay is not configured.');

            return self::SUCCESS;
        }

        $cutoff = now()->subMinutes((int) $this->option('minutes'));

        $orders = Order::query()
            ->where('source', 'platform')
            ->where('payment_method', 'gateway')
            ->where('payment_provider', 'korapay')
            ->whereIn('status', ['pending', 'processing'])
            ->whereNotNull('provider_payment_reference')
            ->where('updated_at', '<', $cutoff)
            ->limit(50)
            ->get();

        foreach ($orders as $order) {
            try {
                $checkout->settleGatewayOrder($order);
                $this->line('Order '.$order->reference.' checked');
            } catch (\Throwable $e) {
                $this->error('Order '.$order->id.': '.$e->getMessage());
            }
        }

        $fundings = WalletFunding::query()
            ->where('provider', 'korapay')
            ->whereNotNull('provider_payment_reference')
            ->whereIn('status', ['pending', 'processing'])
            ->where('created_at', '<', $cutoff)
            ->limit(50)
            ->get();

        foreach ($fundings as $funding) {
            try {
                $deposits->completeFromReturn((string) $funding->provider_payment_reference);
                $this->line('Funding '.$funding->reference.' checked');
            } catch (\Throwable $e) {
                $this->error('Funding '.$funding->id.': '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
