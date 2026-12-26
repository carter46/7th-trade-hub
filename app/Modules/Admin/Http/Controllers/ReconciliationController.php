<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PaymentWebhook;
use App\Models\WalletFunding;
use App\Modules\Wallet\Payments\Kora\KoraCheckout;
use App\Modules\Wallet\Services\DepositCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReconciliationController extends Controller
{
    public function __construct(
        private KoraCheckout $kora,
        private DepositCheckoutService $deposits,
    ) {}

    public function index(Request $request): View
    {
        $fundings = WalletFunding::query()
            ->with('user')
            ->where('amount', '>', 0)
            ->where('provider', 'korapay')
            ->where(function ($q) {
                $q->whereIn('status', ['processing', 'pending'])
                    ->orWhereIn('internal_status', ['processing', 'pending']);
            })
            ->whereNotNull('provider_payment_reference')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        $webhookByRef = $this->webhooksIndexedByReference(
            $fundings->pluck('provider_payment_reference')
        );

        $fundingRows = $fundings->map(function (WalletFunding $f) use ($webhookByRef) {
            $ref = (string) ($f->provider_payment_reference ?: '');
            $webhook = $ref !== '' ? ($webhookByRef[$ref] ?? null) : null;

            return [
                'type' => 'funding',
                'model' => $f,
                'reference' => $f->provider_payment_reference ?: $f->reference,
                'user' => \App\Models\User::labelFor($f->user),
                'amount' => $f->amount,
                'provider_status' => $f->provider_status,
                'ledger_status' => $f->internal_status ?: $f->status,
                'webhook' => $webhook?->status,
                'difference' => $this->fundingDifference($f, $webhook),
            ];
        });

        return view('dashboard.admin.reconciliation', [
            'rows' => $fundingRows->values(),
            'koraEnabled' => $this->kora->isConfigured(),
        ]);
    }

    public function fixFunding(WalletFunding $funding): RedirectResponse
    {
        if ($funding->provider !== 'korapay' || ! $funding->provider_payment_reference || ! $this->kora->isConfigured()) {
            return back()->with('error', __('Cannot verify this funding.'));
        }

        try {
            $funding = $this->deposits->completeFromReturn($funding->provider_payment_reference);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($funding->status !== 'approved' && $funding->internal_status !== 'completed') {
            return back()->with('error', __('Kora Pay has not confirmed this funding yet.'));
        }

        return back()->with('status', __('Funding reconciled.'));
    }

    /**
     * @param  Collection<int, mixed>  $references
     * @return array<string, PaymentWebhook>
     */
    private function webhooksIndexedByReference(Collection $references): array
    {
        $refs = $references
            ->filter(fn ($r) => filled($r))
            ->map(fn ($r) => (string) $r)
            ->unique()
            ->values();

        if ($refs->isEmpty()) {
            return [];
        }

        $webhooks = PaymentWebhook::query()
            ->where('provider', 'korapay')
            ->where(function ($q) use ($refs) {
                foreach ($refs as $ref) {
                    $q->orWhere('idempotency_key', 'like', '%'.$ref.'%');
                }
            })
            ->orderByDesc('id')
            ->get();

        $map = [];
        foreach ($refs as $ref) {
            $match = $webhooks->first(
                fn (PaymentWebhook $w) => str_contains((string) $w->idempotency_key, $ref)
            );
            if ($match) {
                $map[$ref] = $match;
            }
        }

        return $map;
    }

    private function fundingDifference(WalletFunding $f, ?PaymentWebhook $webhook): string
    {
        $paid = in_array(strtolower((string) $f->provider_status), ['success', 'paid', 'completed'], true);
        $credited = $f->status === 'approved' || $f->internal_status === 'completed';

        if ($paid && ! $credited) {
            return 'Paid / Not Credited';
        }
        if ($credited && ! $webhook) {
            return 'Credited / Webhook Missing';
        }
        if ($f->status === 'processing') {
            return 'Stuck processing';
        }

        return 'OK';
    }
}
