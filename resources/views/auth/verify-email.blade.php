<x-layouts.auth title="Verify your email">
    <x-auth.heading title="Check your email" icon="mail">
        We sent a 6-digit code to <span class="font-semibold text-slate-800 break-all">{{ auth()->user()?->email }}</span>. Enter it below to activate your account.
    </x-auth.heading>

    <form action="{{ route('verification.verify') }}" method="POST" class="space-y-6" id="otp-form" x-data="authForm" @submit="submit()">
        @csrf
        <div>
            <div class="grid grid-cols-6 gap-2 sm:gap-3" id="otp-inputs">
                @php $oldOtp = str_split(old('otp', '')); @endphp
                @for ($i = 0; $i < 6; $i++)
                    <input
                        inputmode="numeric"
                        autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                        class="h-14 w-full rounded-xl border bg-slate-50 p-0 text-center text-2xl font-bold text-slate-900 transition-colors focus:bg-white focus:outline-none focus:ring-4 {{ $errors->has('otp') ? 'border-danger focus:border-danger focus:ring-danger/10' : 'border-slate-200 focus:border-primary focus:ring-primary/10' }}"
                        maxlength="1"
                        type="text"
                        value="{{ $oldOtp[$i] ?? '' }}"
                        data-index="{{ $i }}"
                        aria-label="Digit {{ $i + 1 }}"
                        @if($i === 0) autofocus @endif
                    />
                @endfor
            </div>
            <input type="hidden" name="otp" id="otp-combined" value="{{ old('otp') }}" />
            @error('otp')
                <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-auth.button class="w-full" icon="arrow-right" loading="submitting">Verify email</x-auth.button>
    </form>

    <form action="{{ route('verification.send') }}" method="POST" class="mt-6 text-center text-sm text-slate-500">
        @csrf
        Didn't receive a code?
        <button type="submit" class="font-semibold text-primary hover:underline">Resend code</button>
    </form>

    <form action="{{ route('logout') }}" method="POST" class="mt-8 border-t border-slate-100 pt-6 text-center">
        @csrf
        <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition-colors hover:text-slate-800">
            <x-ui.icon name="logout" class="w-4 h-4" />
            Log out
        </button>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('otp-form');
            const inputs = form.querySelectorAll('#otp-inputs input');
            const combined = document.getElementById('otp-combined');

            function updateCombined() {
                combined.value = Array.from(inputs).map(i => i.value).join('');
            }

            updateCombined();
            inputs.forEach((input, i) => {
                input.addEventListener('input', function() {
                    const v = this.value.replace(/\D/g, '');
                    this.value = v.slice(-1);
                    updateCombined();
                    if (v && i < inputs.length - 1) inputs[i + 1].focus();
                });
                input.addEventListener('keydown', function(e) {
                    if (e.key === 'Backspace' && !this.value && i > 0) {
                        inputs[i - 1].focus();
                    }
                });
                input.addEventListener('paste', function(e) {
                    e.preventDefault();
                    const pasted = (e.clipboardData?.getData('text') || '').replace(/\D/g, '').slice(0, 6);
                    pasted.split('').forEach((char, j) => {
                        if (inputs[j]) inputs[j].value = char;
                    });
                    updateCombined();
                    if (inputs[Math.min(pasted.length, inputs.length) - 1]) {
                        inputs[Math.min(pasted.length, inputs.length) - 1].focus();
                    }
                });
            });

            form.addEventListener('submit', function() {
                updateCombined();
            });
        });
    </script>
</x-layouts.auth>
