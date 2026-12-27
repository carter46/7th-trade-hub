<x-layouts.auth title="Confirm password">
    <x-auth.heading title="Confirm your password" icon="verified">
        This is a secure area. Please confirm your password before continuing.
    </x-auth.heading>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5" x-data="authForm" @submit="submit()">
        @csrf
        <x-auth.field
            label="Password"
            name="password"
            type="password"
            id="password"
            icon="lock"
            placeholder="Enter your password"
            autocomplete="current-password"
            required
            autofocus
        />
        <x-auth.button class="w-full" loading="submitting">Confirm</x-auth.button>
    </form>
</x-layouts.auth>
