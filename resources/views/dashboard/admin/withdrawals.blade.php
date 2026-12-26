@extends('layouts.dashboard-admin')

@section('title', 'Withdrawals')

@section('content')
<x-layout.page
    title="Withdrawals"
    subtitle="Withdrawals are disabled. Open requests can be rejected so locked funds return to the user."
    width="full"
    :breadcrumb="[
        ['Admin', route('admin')],
        ['Withdrawals', null],
    ]"
>
    @if ($errors->any())
        <x-dashboard.alert type="danger">
            {{ $errors->first() }}
        </x-dashboard.alert>
    @endif
    @if (session('status'))
        <x-dashboard.alert type="success">{{ session('status') }}</x-dashboard.alert>
    @endif
    @if (session('error'))
        <x-dashboard.alert type="danger">{{ session('error') }}</x-dashboard.alert>
    @endif

    <x-dashboard.alert type="warning" class="mb-4">
        New withdrawals are disabled. Reject an open request to return locked wallet funds.
    </x-dashboard.alert>

    <x-dashboard.table :empty="$withdrawals->isEmpty()" empty-title="No withdrawals" empty-description="Past withdrawal requests will appear here." empty-icon="withdraw" striped :min-height="false">
        <x-slot:head>
            <x-dashboard.th>User</x-dashboard.th>
            <x-dashboard.th>Amount</x-dashboard.th>
            <x-dashboard.th class="hidden sm:table-cell">Bank (snapshot)</x-dashboard.th>
            <x-dashboard.th>Status</x-dashboard.th>
            <x-dashboard.th>Actions</x-dashboard.th>
        </x-slot:head>
        @foreach ($withdrawals as $w)
            <tr>
                <x-dashboard.td class="min-w-0 max-w-[9rem] sm:max-w-none">
                    <div class="font-medium text-text-primary">{{ \App\Models\User::labelFor($w->user) }}</div>
                    <div class="mt-0.5 font-mono text-[10px] leading-snug text-text-muted break-all">
                        <a href="{{ route('admin.withdrawals.show', $w) }}" class="underline">{{ $w->reference }}</a>
                    </div>
                </x-dashboard.td>
                <x-dashboard.td class="whitespace-nowrap">₦{{ number_format($w->amount, 2) }}</x-dashboard.td>
                <x-dashboard.td class="hidden text-sm sm:table-cell">
                    {{ $w->bank_name }} · {{ $w->maskedAccountNumber() }}<br>
                    <span class="text-text-muted">{{ $w->account_name }}</span>
                </x-dashboard.td>
                <x-dashboard.td>
                    <x-dashboard.badge :status="$w->status" />
                    @if ($w->internal_status)
                        <div class="text-xs text-text-muted mt-1">{{ $w->internal_status }}</div>
                    @endif
                </x-dashboard.td>
                <x-dashboard.td>
                    @if (! $w->isTerminal())
                        <form method="POST" action="{{ route('admin.withdrawals.reject', $w) }}">
                            @csrf
                            <x-dashboard.button type="submit" size="sm" variant="danger">Reject</x-dashboard.button>
                        </form>
                    @endif
                </x-dashboard.td>
            </tr>
        @endforeach
    </x-dashboard.table>

    <x-slot:pagination>
        <x-dashboard.pagination :paginator="$withdrawals" />
    </x-slot:pagination>
</x-layout.page>
@endsection
