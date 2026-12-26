@extends('layouts.dashboard-user')

@section('title', 'Withdrawals')

@section('content')
<x-layout.page
    title="Withdrawal History"
    width="full"
    :breadcrumb="[
        ['Dashboard', route('dashboard')],
        ['Withdraw', null],
    ]"
>
    <x-dashboard.alert type="warning" class="mb-4">
        Withdrawals are temporarily unavailable.
    </x-dashboard.alert>

    <x-dashboard.table
        :empty="$withdrawals->isEmpty()"
        empty-title="No withdrawals yet"
        empty-description="Withdrawals are temporarily unavailable."
        empty-icon="withdraw"
        striped
    >
        <x-slot:head>
            <x-dashboard.th>Reference</x-dashboard.th>
            <x-dashboard.th>Amount</x-dashboard.th>
            <x-dashboard.th>Status</x-dashboard.th>
        </x-slot:head>
        @foreach ($withdrawals as $w)
            <tr class="hover:bg-muted/50">
                <x-dashboard.td class="font-medium">
                    <a href="{{ route('dashboard.withdrawal.show', $w) }}" class="underline">{{ $w->reference }}</a>
                </x-dashboard.td>
                <x-dashboard.td>₦{{ number_format($w->amount, 2) }}</x-dashboard.td>
                <x-dashboard.td><x-dashboard.badge :status="$w->status" /></x-dashboard.td>
            </tr>
        @endforeach
    </x-dashboard.table>

    <x-slot:pagination>
        <x-dashboard.pagination :paginator="$withdrawals" />
    </x-slot:pagination>
</x-layout.page>
@endsection
