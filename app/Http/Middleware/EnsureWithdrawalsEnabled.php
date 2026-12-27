<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWithdrawalsEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('wallet.withdrawals_enabled')) {
            if ($request->expectsJson()) {
                abort(404);
            }

            return redirect()->route('dashboard.wallet');
        }

        return $next($request);
    }
}
