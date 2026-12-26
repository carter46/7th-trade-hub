@extends('layouts.dashboard-user')

@section('title', 'My Bank')

@section('content')
<x-layout.page
    title="My Bank"
    width="full"
    :breadcrumb="[
        ['Dashboard', route('dashboard')],
        ['My Bank', null],
    ]"
>
    <x-dashboard.card>
        @if ($bank)
            <div class="space-y-2 text-sm">
                <p class="text-text-muted">Current bank</p>
                <p class="text-lg font-semibold text-text-primary">{{ $bank->bank_name }}</p>
                <p>{{ $bank->maskedAccountNumber() }}</p>
                <p class="text-text-secondary">{{ $bank->verified_name }}</p>
                <p class="text-xs text-text-muted">Verified {{ $bank->verified_at?->toDayDateTimeString() }} via {{ $bank->verified_by }}</p>
            </div>
            <x-dashboard.alert type="warning" class="mt-6">
                Bank account changes are unavailable while withdrawals are disabled.
            </x-dashboard.alert>
        @else
            <p class="text-sm text-text-secondary mb-4">No bank account on file.</p>
            <x-dashboard.alert type="warning">Withdrawals are temporarily unavailable, so bank setup is closed.</x-dashboard.alert>
        @endif
    </x-dashboard.card>
</x-layout.page>
@endsection
