@extends('layouts.dashboard-admin')

@section('title', 'Withdrawal '.$withdrawal->reference)

@section('content')
<x-layout.page
    :title="'Withdrawal '.$withdrawal->reference"
    subtitle="Withdrawals are disabled. Reject an open request to return locked funds."
    width="full"
    :breadcrumb="[
        ['Admin', route('admin')],
        ['Withdrawals', route('admin.withdrawals')],
        [$withdrawal->reference, null],
    ]"
>
    @if ($errors->any())
        <x-dashboard.alert type="danger">{{ $errors->first() }}</x-dashboard.alert>
    @endif
    @if (session('status'))
        <x-dashboard.alert type="success">{{ session('status') }}</x-dashboard.alert>
    @endif
    @if (session('error'))
        <x-dashboard.alert type="danger">{{ session('error') }}</x-dashboard.alert>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <x-dashboard.card class="space-y-3 text-sm">
            <h2 class="text-lg font-semibold text-text-primary">Withdrawal</h2>
            <dl class="space-y-2">
                <div class="flex justify-between gap-4"><dt class="text-text-muted">User</dt><dd>{{ \App\Models\User::labelFor($withdrawal->user) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-text-muted">Amount</dt><dd class="font-semibold">₦{{ number_format($withdrawal->amount, 2) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-text-muted">Bank</dt><dd>{{ $withdrawal->bank_name }} · {{ $withdrawal->maskedAccountNumber() }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-text-muted">Account name</dt><dd>{{ $withdrawal->account_name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-text-muted">Status</dt><dd><x-dashboard.badge :status="$withdrawal->status" /></dd></div>
                @if ($withdrawal->internal_status)
                    <div class="flex justify-between gap-4"><dt class="text-text-muted">Internal</dt><dd>{{ $withdrawal->internal_status }}</dd></div>
                @endif
            </dl>

            @if (! $withdrawal->isTerminal())
                <form method="POST" action="{{ route('admin.withdrawals.reject', $withdrawal) }}" class="pt-2" onsubmit="return confirm('Reject this withdrawal and return the locked funds to the user?');">
                    @csrf
                    <x-dashboard.button type="submit" size="sm" variant="danger">Reject &amp; unlock funds</x-dashboard.button>
                </form>
            @endif
        </x-dashboard.card>

        <x-dashboard.card class="space-y-3 text-sm">
            <h2 class="text-lg font-semibold text-text-primary">Payment provider</h2>
            <dl class="space-y-2">
                <div class="flex justify-between gap-4"><dt class="text-text-muted">Provider</dt><dd>{{ $withdrawal->provider ?? 'N/A' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-text-muted">Payout reference</dt><dd class="font-mono text-xs break-all">{{ $withdrawal->provider_payout_reference ?? 'N/A' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-text-muted">Provider status</dt><dd>{{ $withdrawal->provider_status ?? 'N/A' }}</dd></div>
            </dl>
        </x-dashboard.card>
    </div>

    <x-dashboard.card class="mt-6">
        <h2 class="mb-3 text-lg font-semibold text-text-primary">Timeline</h2>
        <ul class="space-y-2 text-sm">
            @forelse ($withdrawal->timelineEvents as $event)
                <li class="flex flex-wrap justify-between gap-2 border-b border-border-subtle pb-2">
                    <span>{{ $event->label }}</span>
                    <span class="text-text-muted">{{ $event->occurred_at?->toDayDateTimeString() }}</span>
                </li>
            @empty
                <li class="text-text-muted">No timeline events yet.</li>
            @endforelse
        </ul>
    </x-dashboard.card>
</x-layout.page>
@endsection
