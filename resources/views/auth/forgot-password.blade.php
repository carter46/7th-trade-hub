<x-layouts.auth title="Forgot password">
    <x-auth.heading title="Forgot your password?" icon="lock">
        Enter the email linked to your account and we'll send you a link to reset it.
    </x-auth.heading>

    <form class="space-y-5" action="{{ route('password.email') }}" method="POST" x-data="authForm" @submit="submit()">
        @csrf
        <x-auth.field
            label="Email address"
            name="email"
            type="email"
            id="email"
            icon="mail"
            placeholder="you@example.com"
            :value="old('email')"
            autocomplete="email"
            required
            autofocus
        />
        <x-auth.button class="w-full" icon="arrow-right" loading="submitting">Send reset link</x-auth.button>
    </form>

    <div class="mt-8 text-center">
        <a class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 transition-colors hover:text-primary" href="{{ route('login') }}">
            <x-ui.icon name="chevron-right" class="w-4 h-4 rotate-180" />
            Back to log in
        </a>
    </div>
</x-layouts.auth>
