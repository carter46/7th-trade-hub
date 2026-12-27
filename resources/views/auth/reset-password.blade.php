<x-layouts.auth title="Reset password" wide>
    <x-auth.heading title="Choose a new password" icon="lock">
        Create a new password to get back into your account.
    </x-auth.heading>

    <form class="space-y-5" action="{{ route('password.store') }}" method="POST" x-data="authForm" @submit="submit()">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-auth.field
            label="Email"
            name="email"
            type="email"
            id="email"
            icon="mail"
            :value="old('email', $request->email)"
            placeholder="you@example.com"
            autocomplete="username"
            required
        />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-auth.field
                label="New password"
                name="password"
                type="password"
                id="password"
                icon="lock"
                placeholder="At least 8 characters"
                autocomplete="new-password"
                minlength="8"
                hint="Use at least 8 characters."
                required
                autofocus
            />
            <x-auth.field
                label="Confirm new password"
                name="password_confirmation"
                type="password"
                id="password_confirmation"
                icon="lock"
                placeholder="Repeat your new password"
                autocomplete="new-password"
                required
            />
        </div>

        <x-auth.button class="w-full" icon="arrow-right" loading="submitting">Reset password</x-auth.button>
    </form>

    <div class="mt-8 text-center">
        <a class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 transition-colors hover:text-primary" href="{{ route('login') }}">
            <x-ui.icon name="chevron-right" class="w-4 h-4 rotate-180" />
            Back to log in
        </a>
    </div>
</x-layouts.auth>
