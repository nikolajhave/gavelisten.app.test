<div class="min-h-screen flex flex-col items-center justify-center p-6 sm:p-8">
    <div class="w-full max-w-md">
        <div class="flex flex-col items-center gap-2 mb-8">
            <x-app-logo size="lg" />
            @if ($step === 'phone')
                <p class="text-sm text-neutral-500 dark:text-neutral-400 text-center">
                    {{ __('Simple wishlists you can share with anyone.') }}
                </p>
            @endif
        </div>

        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-6 sm:p-8 shadow-sm">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 dark:text-neutral-100">
                    @if ($step === 'phone')
                        {{ __('Log in or Sign up') }}
                    @elseif ($step === 'confirm_phone_register' || $step === 'confirm_google_register')
                        {{ __('Create Account') }}
                    @elseif ($step === 'otp')
                        {{ __('Verify Your Phone') }}
                    @elseif ($step === 'email_password')
                        {{ __('Log In') }}
                    @elseif ($step === 'email_register')
                        {{ __('Create Account') }}
                    @else
                        {{ __('What should we call you?') }}
                    @endif
                </h1>
                @if ($step !== 'phone')
                    <p class="text-sm text-neutral-600 dark:text-neutral-400 mt-2">
                        @if ($step === 'confirm_phone_register')
                            {{ __('No account found with this phone number.') }}
                        @elseif ($step === 'confirm_google_register')
                            {{ __('No account found with this Google account.') }}
                        @elseif ($step === 'otp')
                            {{ __('Enter the 6-digit verification code sent to your phone.') }}
                        @elseif ($step === 'email_password')
                            {{ __('Enter your password to log in.') }}
                        @elseif ($step === 'email_register')
                            {{ __('Create a password for your account.') }}
                        @else
                            {{ __('Enter your name so friends and family can recognize your wishlist when sharing.') }}
                        @endif
                    </p>
                @endif
            </div>

            @if (session('error'))
                <div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-red-700 dark:text-red-300 text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if ($statusMessage)
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm">
                    {{ $statusMessage }}
                </div>
            @endif

            @if ($step === 'phone')
                <div class="grid grid-cols-2 gap-1 p-1 bg-neutral-100 dark:bg-neutral-800 rounded-xl mb-4">
                    <button
                            type="button"
                            wire:click="setAuthMode('phone')"
                            class="py-2.5 text-sm font-medium rounded-lg transition cursor-pointer {{ $authMode === 'phone' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 shadow-xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-neutral-200' }}"
                    >
                        {{ __('Phone') }}
                    </button>
                    <button
                            type="button"
                            wire:click="setAuthMode('email')"
                            class="py-2.5 text-sm font-medium rounded-lg transition cursor-pointer {{ $authMode === 'email' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 shadow-xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-neutral-200' }}"
                    >
                        {{ __('Email') }}
                    </button>
                </div>

                <p class="text-sm text-neutral-600 dark:text-neutral-400 text-center mb-6">
                    @if ($authMode === 'email')
                        {{ __('Enter your email to continue.') }}
                    @else
                        {{ __('Enter your mobile phone number to receive a one-time login code.') }}
                    @endif
                </p>

                @if ($authMode === 'phone')
                    <form wire:submit="sendOtp" class="space-y-5">
                        <div>
                            <label for="phone"
                                   class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">
                                {{ __('Phone Number') }}
                            </label>
                            <input
                                    type="tel"
                                    id="phone"
                                    name="tel"
                                    autocomplete="tel"
                                    inputmode="tel"
                                    wire:model="phone"
                                    placeholder="12 34 56 78"
                                    class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base"
                                    autofocus
                            >
                            @error('phone')
                            <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="sendOtp">{{ __('Continue with Phone') }}</span>
                            <span wire:loading wire:target="sendOtp">{{ __('Sending code...') }}</span>
                        </button>
                    </form>
                @else
                    <form wire:submit="continueWithEmail" class="space-y-5">
                        <div>
                            <label for="email"
                                   class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">
                                {{ __('Email') }}
                            </label>
                            <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    autocomplete="username"
                                    inputmode="email"
                                    wire:model="email"
                                    placeholder="navn@eksempel.dk"
                                    class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base"
                                    autofocus
                            >
                            @error('email')
                            <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="continueWithEmail">{{ __('Continue with Email') }}</span>
                            <span wire:loading wire:target="continueWithEmail">{{ __('Checking email...') }}</span>
                        </button>
                    </form>
                @endif

                <div class="relative my-8">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-neutral-200 dark:border-neutral-800"></div>
                    </div>
                    <div class="relative flex justify-center text-xs uppercase">
                        <span class="bg-white dark:bg-neutral-900 px-3 text-neutral-500 dark:text-neutral-400">
                            {{ __('Or continue with') }}
                        </span>
                    </div>
                </div>

                <div>
                    <a
                            href="{{ route('auth.google.redirect') }}"
                            class="w-full flex items-center justify-center gap-3 py-3 px-4 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 font-medium text-neutral-800 dark:text-neutral-200 transition"
                    >
                        <svg class="w-5 h-5" viewBox="0 0 24 24">
                            <path fill="#4285F4"
                                  d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853"
                                  d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05"
                                  d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335"
                                  d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        {{ __('Continue with Google') }}
                    </a>
                </div>
            @elseif ($step === 'email_password')
                <form wire:submit="loginWithEmail" class="space-y-5">
                    <input type="hidden" name="username" value="{{ $email }}" autocomplete="username">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="password"
                                   class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                {{ __('Password') }}
                            </label>
                            <button
                                    type="button"
                                    wire:click="editEmail"
                                    class="text-xs font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white underline cursor-pointer"
                            >
                                {{ __('Change email') }}
                            </button>
                        </div>
                        <input
                                type="password"
                                id="password"
                                name="password"
                                autocomplete="current-password"
                                wire:model="password"
                                class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base"
                                autofocus
                        >
                        <div class="flex justify-end mt-2">
                            <button
                                    type="button"
                                    wire:click="sendPasswordResetLink"
                                    wire:loading.attr="disabled"
                                    class="text-xs font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white underline cursor-pointer disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="sendPasswordResetLink">{{ __('Forgot password?') }}</span>
                                <span wire:loading wire:target="sendPasswordResetLink">{{ __('Sending link...') }}</span>
                            </button>
                        </div>
                        @error('password')
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                        @error('email')
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="loginWithEmail">{{ __('Log In') }}</span>
                        <span wire:loading wire:target="loginWithEmail">{{ __('Logging in...') }}</span>
                    </button>
                </form>
            @elseif ($step === 'email_register')
                @if ($isNewEmail)
                    <div class="mb-5 p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-neutral-800 dark:text-neutral-200">
                        <div class="flex items-start gap-3">
                            <div class="shrink-0 p-2 rounded-lg bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="text-sm">
                                <p class="font-medium text-neutral-900 dark:text-neutral-100">
                                    {{ __('No account found with :email.', ['email' => $email]) }}
                                </p>
                                <p class="text-neutral-600 dark:text-neutral-400 mt-1">
                                    {{ __('Would you like to create a profile with this email? Choose a password below to create your account.') }}
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                <form wire:submit="registerWithEmail" class="space-y-5">
                    <input type="hidden" name="username" value="{{ $email }}" autocomplete="username">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="password"
                                   class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                {{ __('Password') }}
                            </label>
                            <button
                                    type="button"
                                    wire:click="editEmail"
                                    class="text-xs font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white underline cursor-pointer"
                            >
                                {{ __('Change email') }}
                            </button>
                        </div>
                        <input
                                type="password"
                                id="password"
                                name="password"
                                autocomplete="new-password"
                                wire:model="password"
                                class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base"
                                autofocus
                        >
                        @error('password')
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                        @error('email')
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="registerWithEmail">{{ __('Create Account & Continue') }}</span>
                        <span wire:loading wire:target="registerWithEmail">{{ __('Creating account...') }}</span>
                    </button>
                </form>
            @elseif ($step === 'confirm_phone_register')
                <div class="space-y-6">
                    <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-neutral-800 dark:text-neutral-200">
                        <div class="flex items-start gap-3">
                            <div class="shrink-0 p-2 rounded-lg bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="text-sm">
                                <p class="font-medium text-neutral-900 dark:text-neutral-100">
                                    {{ __('No account found with :phone.', ['phone' => $phone]) }}
                                </p>
                                <p class="text-neutral-700 dark:text-neutral-300 mt-1">
                                    {{ __('Would you like to create a profile with this phone number?') }}
                                </p>
                                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-2">
                                    {{ __('We will send a 6-digit verification code via SMS to verify your number.') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <button
                                type="button"
                                wire:click="confirmRegisterWithPhone"
                                wire:loading.attr="disabled"
                                class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="confirmRegisterWithPhone">{{ __('Yes, send code and create profile') }}</span>
                            <span wire:loading wire:target="confirmRegisterWithPhone">{{ __('Sending code...') }}</span>
                        </button>

                        <div class="text-center">
                            <button
                                    type="button"
                                    wire:click="editPhone"
                                    class="text-sm font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white underline cursor-pointer"
                            >
                                {{ __('Edit phone number') }}
                            </button>
                        </div>
                    </div>
                </div>
            @elseif ($step === 'confirm_google_register')
                <div class="space-y-6">
                    <div class="p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800/60 text-neutral-800 dark:text-neutral-200">
                        <div class="flex items-start gap-3">
                            <div class="shrink-0 p-2 rounded-lg bg-blue-100 dark:bg-blue-900/60 text-blue-700 dark:text-blue-300">
                                <svg class="w-5 h-5" viewBox="0 0 24 24">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                </svg>
                            </div>
                            <div class="text-sm">
                                <p class="font-medium text-neutral-900 dark:text-neutral-100">
                                    {{ __('No account found with :email.', ['email' => $googlePendingData['email'] ?? '']) }}
                                </p>
                                <p class="text-neutral-700 dark:text-neutral-300 mt-1">
                                    {{ __('Would you like to create a profile with this Google account?') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <button
                                type="button"
                                wire:click="confirmRegisterWithGoogle"
                                wire:loading.attr="disabled"
                                class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                        >
                            <span wire:loading.remove wire:target="confirmRegisterWithGoogle">{{ __('Yes, create profile') }}</span>
                            <span wire:loading wire:target="confirmRegisterWithGoogle">{{ __('Creating account...') }}</span>
                        </button>

                        <div class="text-center">
                            <button
                                    type="button"
                                    wire:click="cancelGoogleRegister"
                                    class="text-sm font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white underline cursor-pointer"
                            >
                                {{ __('Cancel') }}
                            </button>
                        </div>
                    </div>
                </div>
            @elseif ($step === 'otp')
                <form wire:submit="verifyOtp" class="space-y-5">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="code" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300">
                                {{ __('Verification Code') }}
                            </label>
                            <button
                                    type="button"
                                    wire:click="editPhone"
                                    class="text-xs font-medium text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white underline cursor-pointer"
                            >
                                {{ __('Change phone') }}
                            </button>
                        </div>
                        <input
                                type="text"
                                id="code"
                                name="code"
                                wire:model="code"
                                placeholder="123456"
                                maxlength="6"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                class="w-full px-4 py-3 text-center text-xl tracking-widest font-mono rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition"
                                autofocus
                        >
                        @error('code')
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="verifyOtp">{{ __('Verify and Continue') }}</span>
                        <span wire:loading wire:target="verifyOtp">{{ __('Verifying...') }}</span>
                    </button>

                    <div class="text-center pt-2">
                        <button
                                type="button"
                                wire:click="resendOtp"
                                wire:loading.attr="disabled"
                                class="text-sm text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-white cursor-pointer"
                        >
                            <span wire:loading.remove
                                  wire:target="resendOtp">{{ __("Didn't receive code? Resend") }}</span>
                            <span wire:loading wire:target="resendOtp">{{ __('Sending new code...') }}</span>
                        </button>
                    </div>
                </form>
            @elseif ($step === 'name')
                <form wire:submit="saveName" class="space-y-5">
                    <div>
                        <label for="name" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-2">
                            {{ __('Your Name') }}
                        </label>
                        <input
                                type="text"
                                id="name"
                                name="name"
                                wire:model="name"
                                placeholder="{{ __('e.g. Nikolaj') }}"
                                autocomplete="name"
                                class="w-full px-4 py-3 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base"
                                autofocus
                        >
                        @error('name')
                        <p class="text-sm text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="w-full py-3 px-4 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="saveName">{{ __('Get Started') }}</span>
                        <span wire:loading wire:target="saveName">{{ __('Saving...') }}</span>
                    </button>
                </form>
            @endif
        </div>

        @if ($step === 'phone')
            <p class="mt-6 text-center text-sm text-neutral-500 dark:text-neutral-400">
                <a
                    href="{{ route('about') }}"
                    class="inline-flex items-center gap-1 hover:text-neutral-900 dark:hover:text-white transition underline underline-offset-4 decoration-neutral-300 dark:decoration-neutral-700"
                >
                    <span>{{ __('New here? See how Gavelisten works') }}</span>
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </p>
        @endif
    </div>
</div>
