<?php

namespace App\Modules\Wallet\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BankAccountController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        return view('dashboard.user.banks.index', [
            'bank' => $user->activeBankAccount,
            'canReplace' => false,
        ]);
    }

    public function replaceForm(): RedirectResponse
    {
        return $this->bankChangesDisabled();
    }

    public function sendOtp(Request $request): RedirectResponse
    {
        return $this->bankChangesDisabled();
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        return $this->bankChangesDisabled();
    }

    public function resolve(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Bank account changes are unavailable while withdrawals are disabled.'], 422);
        }

        return $this->bankChangesDisabled();
    }

    public function confirm(Request $request): RedirectResponse
    {
        return $this->bankChangesDisabled();
    }

    private function bankChangesDisabled(): RedirectResponse
    {
        return redirect()->route('dashboard.banks.index')
            ->with('error', __('Bank account changes are unavailable while withdrawals are disabled.'));
    }
}
