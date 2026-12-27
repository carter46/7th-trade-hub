@php
    $steps = [
        1 => ['label' => 'About you', 'title' => 'Tell us about yourself', 'fields' => ['name', 'phone']],
        2 => ['label' => 'Account', 'title' => 'Set up your account', 'fields' => ['email', 'username']],
        3 => ['label' => 'Security', 'title' => 'Secure your account', 'fields' => ['password', 'password_confirmation', 'terms']],
    ];
    $initialStep = collect($steps)->search(fn ($step) => $errors->hasAny($step['fields'])) ?: 1;
@endphp

<x-layouts.auth title="Create account" wide>
    <noscript>
        <style>
            body [data-step] { display: block !important; }
            body [data-register-submit] { display: inline-flex !important; }
            [data-step] { margin-bottom: 1.25rem; }
            [data-register-progress], [data-register-next], [data-register-back] { display: none !important; }
        </style>
    </noscript>

    <section data-purpose="signup-form-container" id="signup-section" x-data="registerSteps({{ (int) $initialStep }})">
        <x-auth.heading title="Create your account">
            Join in a few quick steps.
        </x-auth.heading>

        <ol class="mb-8 lg:mb-6 grid grid-cols-3 gap-2" data-register-progress aria-label="Registration progress">
            @foreach($steps as $number => $step)
                <li>
                    <button
                        type="button"
                        class="group w-full text-left focus-ring rounded-md disabled:cursor-default"
                        :disabled="step <= {{ $number }}"
                        :aria-current="step === {{ $number }} ? 'step' : null"
                        @click="jump({{ $number }})"
                    >
                        <span class="block h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <span
                                class="block h-full rounded-full bg-primary transition-all duration-300"
                                :style="{ width: step >= {{ $number }} ? '100%' : '0%' }"
                                style="width: {{ $initialStep >= $number ? '100%' : '0%' }}"
                            ></span>
                        </span>
                        <span
                            class="mt-2 flex items-center gap-1.5 text-xs font-semibold {{ $initialStep >= $number ? 'text-primary' : 'text-slate-400' }}"
                            :class="step >= {{ $number }} ? '!text-primary' : '!text-slate-400'"
                        >
                            <span
                                class="inline-flex size-5 items-center justify-center rounded-full text-[10px]"
                                :class="step >= {{ $number }} ? 'bg-primary text-white' : 'bg-slate-100 text-slate-500'"
                            >
                                <span x-show="step <= {{ $number }}">{{ $number }}</span>
                                <span x-show="step > {{ $number }}" x-cloak class="inline-flex">
                                    <x-ui.icon name="check" class="w-3 h-3" />
                                </span>
                            </span>
                            {{ $step['label'] }}
                        </span>
                    </button>
                </li>
            @endforeach
        </ol>

        <form action="{{ route('register') }}" method="POST" x-ref="form" @submit="submit($event)" @keydown.enter="onEnter($event)">
            @csrf

            <div data-step="1" class="auth-step space-y-4" :data-inactive="step !== 1" @if($initialStep !== 1) data-inactive @endif>
                <h2 class="text-base font-semibold text-slate-900">{{ $steps[1]['title'] }}</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.field
                        label="Full name"
                        name="name"
                        id="signup-name"
                        icon="user"
                        placeholder="John Doe"
                        :value="old('name')"
                        autocomplete="name"
                        maxlength="255"
                        required
                        :autofocus="$initialStep === 1"
                    />
                    <x-auth.field
                        label="Phone number"
                        name="phone"
                        type="tel"
                        id="signup-phone"
                        icon="phone"
                        placeholder="+2348012345678"
                        :value="old('phone')"
                        autocomplete="tel"
                        maxlength="30"
                        required
                    />
                </div>
            </div>

            <div data-step="2" class="auth-step space-y-4" :data-inactive="step !== 2" @if($initialStep !== 2) data-inactive @endif>
                <h2 class="text-base font-semibold text-slate-900">{{ $steps[2]['title'] }}</h2>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-auth.field
                        label="Email"
                        name="email"
                        type="email"
                        id="signup-email"
                        icon="mail"
                        placeholder="you@example.com"
                        :value="old('email')"
                        autocomplete="email"
                        maxlength="255"
                        hint="We'll send a verification code to this address."
                        required
                    />
                    <x-auth.field
                        label="Username"
                        name="username"
                        id="signup-username"
                        icon="person"
                        placeholder="johndoe7"
                        :value="old('username')"
                        autocomplete="username"
                        pattern="[\p{L}\p{M}\p{N}_\-]+"
                        title="Use only letters, numbers, dashes, and underscores."
                        maxlength="255"
                        hint="Letters, numbers, dashes, and underscores only."
                        required
                    />
                </div>
            </div>

            <div data-step="3" class="auth-step space-y-4" :data-inactive="step !== 3" @if($initialStep !== 3) data-inactive @endif>
                <h2 class="text-base font-semibold text-slate-900">{{ $steps[3]['title'] }}</h2>

                <div class="flex items-center gap-3 rounded-xl bg-primary/5 px-4 py-2.5" x-show="summary.name" x-cloak>
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold uppercase text-white" x-text="summary.name.charAt(0)"></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900" x-text="summary.name"></p>
                        <p class="truncate text-xs text-slate-500" x-text="'@' + summary.username + ' · ' + summary.email"></p>
                    </div>
                    <button type="button" class="text-xs font-semibold text-primary hover:underline" @click="jump(1)">Edit</button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="min-w-0">
                        <x-auth.field
                            label="Password"
                            name="password"
                            type="password"
                            id="signup-password"
                            icon="lock"
                            placeholder="At least 8 characters"
                            autocomplete="new-password"
                            minlength="8"
                            x-model="password"
                            required
                        />
                        <div class="mt-2 flex items-center gap-3" x-show="password" x-cloak>
                            <div class="grid flex-1 grid-cols-4 gap-1">
                                @for($i = 1; $i <= 4; $i++)
                                    <span class="h-1 rounded-full transition-colors" :class="strength >= {{ $i }} ? (password.length < 8 ? 'bg-red-400' : strength >= 3 ? 'bg-accent' : 'bg-amber-400') : 'bg-slate-100'"></span>
                                @endfor
                            </div>
                            <span class="text-xs font-medium text-slate-500" x-text="strengthLabel"></span>
                        </div>
                    </div>
                    <x-auth.field
                        label="Confirm password"
                        name="password_confirmation"
                        type="password"
                        id="signup-password_confirmation"
                        icon="lock"
                        placeholder="Repeat your password"
                        autocomplete="new-password"
                        x-model="confirmation"
                        required
                    />
                </div>

                <div>
                    <label class="flex items-start gap-3 cursor-pointer text-sm text-slate-600" for="terms">
                        <input class="mt-0.5 size-4 rounded border-slate-300 text-primary focus:ring-primary/30" id="terms" name="terms" type="checkbox" @checked(old('terms')) required/>
                        <span>
                            I agree to the <a class="font-medium text-primary hover:underline" href="{{ route('legal', ['doc' => 'terms']) }}" target="_blank" rel="noopener">Terms of Service</a> and <a class="font-medium text-primary hover:underline" href="{{ route('legal', ['doc' => 'privacy']) }}" target="_blank" rel="noopener">Privacy Policy</a>.
                        </span>
                    </label>
                    @error('terms')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-7 lg:mt-6 flex gap-3">
                <x-auth.button type="button" variant="secondary" data-register-back x-bind:data-inactive="step === 1" :data-inactive="$initialStep === 1" @click="back()">
                    Back
                </x-auth.button>
                <x-auth.button type="button" class="flex-1" icon="arrow-right" data-register-next x-bind:data-inactive="step === total" :data-inactive="$initialStep === 3" @click="next()">
                    Continue
                </x-auth.button>
                <x-auth.button class="flex-1" data-register-submit loading="submitting" x-bind:data-inactive="step !== total" :data-inactive="$initialStep !== 3">
                    Create account
                </x-auth.button>
            </div>
        </form>

        <div :data-inactive="step !== 1" @if($initialStep !== 1) data-inactive @endif>
            @include('partials.auth.google-gis', ['mode' => 'button', 'surface' => 'register', 'buttonText' => 'signup_with'])
        </div>

        <p class="mt-8 lg:mt-6 text-center text-sm text-slate-500">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-primary hover:underline">Log in</a>
        </p>

        @include('partials.auth.google-gis', ['mode' => 'one_tap', 'surface' => 'register'])
    </section>
</x-layouts.auth>
