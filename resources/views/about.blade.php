@component('layouts.app', ['title' => __('How it works') . ' / Gavelisten'])
<div class="min-h-screen bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] flex flex-col justify-between">
    <div>
        {{-- Compact Header --}}
        <header class="border-b border-neutral-200 dark:border-neutral-800 sticky top-0 z-30 relative">
            <div class="absolute inset-0 bg-white/70 dark:bg-neutral-900/70 backdrop-blur-md -z-10"></div>
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <x-app-logo size="sm" />

                <div class="flex items-center gap-3">
                    @auth
                        <a
                            href="{{ route('wishlist') }}"
                            class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium text-sm hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 transition shadow-xs"
                        >
                            <span>{{ __('My Wishlist') }}</span>
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium text-sm hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 transition shadow-xs"
                        >
                            <span>{{ __('Log In') }}</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-16 flex flex-col gap-16 sm:gap-20">
            {{-- Hero --}}
            <section class="text-center max-w-2xl mx-auto flex flex-col items-center gap-5">
                <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100 leading-tight">
                    {{ __('Share your wishlist — no account needed to view it.') }}
                </h1>

                <p class="text-base sm:text-lg text-neutral-600 dark:text-neutral-400 leading-relaxed">
                    {{ __('Keep all your wishes in one clean list, paste a shop link to auto-fill title and price, and send one link to friends and family. Free and ad-free.') }}
                </p>

                <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                    @auth
                        <a
                            href="{{ route('wishlist') }}"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium text-sm sm:text-base hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 transition shadow-xs"
                        >
                            <span>{{ __('Go to my wishlist') }}</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium text-sm sm:text-base hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 transition shadow-xs"
                        >
                            <span>{{ __('Create your wishlist') }}</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    @endauth

                    <a
                        href="#how-it-works"
                        class="inline-flex items-center gap-2 px-5 py-3 rounded-xl border border-neutral-200 dark:border-neutral-800 bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-300 font-medium text-sm sm:text-base hover:border-neutral-300 dark:hover:border-neutral-700 hover:text-neutral-900 dark:hover:text-white transition"
                    >
                        <span>{{ __('See how it works') }}</span>
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </a>
                </div>
            </section>

            {{-- Built-in UI Preview --}}
            <section aria-labelledby="preview-heading" class="flex flex-col gap-3">
                <h2 id="preview-heading" class="sr-only">{{ __('Example wishlist') }}</h2>

                <div class="rounded-3xl border border-neutral-200 dark:border-neutral-800 bg-neutral-50/70 dark:bg-neutral-950/60 p-4 sm:p-6 shadow-xs flex flex-col gap-5">
                    <div class="flex items-start sm:items-center justify-between gap-3 flex-wrap">
                        <div class="flex flex-col gap-1">
                            <span class="text-xs font-medium text-neutral-500 dark:text-neutral-400">
                                {{ __('Sofie') }}
                            </span>
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <p class="text-xl sm:text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                                    {{ __("Sofie's Wishlist") }}
                                </p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-neutral-200/70 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300">
                                    {{ trans_choice(':count wish|:count wishes', 3) }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2" aria-hidden="true">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-xs font-medium text-neutral-700 dark:text-neutral-300">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                </svg>
                                <span>{{ __('Add friend') }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-xs font-medium text-blue-700 dark:text-blue-300">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                </svg>
                                <span>{{ __('Share') }}</span>
                            </span>
                        </div>
                    </div>

                    @php
                        $sampleWishes = [
                            [
                                'title' => __('Espresso Tamper 58mm'),
                                'price' => '299 ' . __('kr'),
                                'description' => __('Stainless steel with a walnut handle.'),
                            ],
                            [
                                'title' => __('Wool Throw Blanket — Sand'),
                                'price' => '650 ' . __('kr'),
                                'description' => __('Soft merino wool for the couch.'),
                            ],
                            [
                                'title' => __('Running Socks (Size 40–42)'),
                                'price' => '149 ' . __('kr'),
                                'description' => null,
                            ],
                        ];
                    @endphp

                    <div class="flex flex-col gap-3">
                        @foreach ($sampleWishes as $wish)
                            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col gap-2">
                                <div class="flex items-start justify-between gap-3">
                                    <p class="text-base sm:text-lg font-bold text-neutral-900 dark:text-neutral-100 leading-snug">
                                        {{ $wish['title'] }}
                                    </p>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-xl text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/80 text-emerald-700 dark:text-emerald-300">
                                            {{ $wish['price'] }}
                                        </span>
                                        <span
                                            class="inline-flex items-center justify-center p-1.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200/80 dark:border-blue-800/80 text-blue-700 dark:text-blue-300"
                                            aria-hidden="true"
                                        >
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                            </svg>
                                        </span>
                                    </div>
                                </div>

                                @if ($wish['description'])
                                    <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                                        {{ $wish['description'] }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="text-xs sm:text-sm text-center text-neutral-500 dark:text-neutral-400">
                    {{ __('This is what your list looks like when you share it — clean, fast, and easy to read on mobile.') }}
                </p>
            </section>

            {{-- How It Works --}}
            <section id="how-it-works" class="scroll-mt-24 flex flex-col gap-6">
                <div class="text-center flex flex-col gap-2">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                        {{ __('How it works') }}
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
                    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col gap-3">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-semibold text-sm flex items-center justify-center">
                            1
                        </div>
                        <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">
                            {{ __('Add your wishes') }}
                        </h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            {{ __('Type a wish by hand or paste a product link to pull in the title and price automatically. Drag wishes up or down to put favorites first.') }}
                        </p>
                    </div>

                    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col gap-3">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-semibold text-sm flex items-center justify-center">
                            2
                        </div>
                        <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">
                            {{ __('Send one link') }}
                        </h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            {{ __('Share your whole list or just a single wish in a text or chat. Anyone with the link can see it right away — no login required.') }}
                        </p>
                    </div>

                    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col gap-3">
                        <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-semibold text-sm flex items-center justify-center">
                            3
                        </div>
                        <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">
                            {{ __('Keep friends close') }}
                        </h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            {{ __('Save friends and family to your friends list, so you always know where their wishlists are when birthdays or Christmas roll around.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Good to Know --}}
            <section class="flex flex-col gap-6">
                <div class="text-center flex flex-col gap-2">
                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                        {{ __('Good to know') }}
                    </h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5">
                    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 flex flex-col gap-2">
                        <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">
                            {{ __('Free and ad-free') }}
                        </h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            {{ __('No subscriptions, no pop-ups, and no clutter — just your wishes.') }}
                        </p>
                    </div>

                    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 flex flex-col gap-2">
                        <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">
                            {{ __('Quick sign-in') }}
                        </h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            {{ __('Sign in with a quick SMS code, email, or Google — whatever you prefer.') }}
                        </p>
                    </div>

                    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 flex flex-col gap-2">
                        <h3 class="text-base font-semibold text-neutral-900 dark:text-neutral-100">
                            {{ __('Made for every screen') }}
                        </h3>
                        <p class="text-sm text-neutral-600 dark:text-neutral-400 leading-relaxed">
                            {{ __('Fast on both phone and computer, with automatic light and dark mode.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Bottom CTA --}}
            <section class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-3xl p-8 sm:p-10 text-center shadow-xs flex flex-col items-center gap-4">
                <h2 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100">
                    {{ __('Ready to start your wishlist?') }}
                </h2>
                <p class="text-sm sm:text-base text-neutral-600 dark:text-neutral-400 max-w-md">
                    {{ __('It takes less than a minute to get going.') }}
                </p>

                <div class="pt-1">
                    @auth
                        <a
                            href="{{ route('wishlist') }}"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium text-sm sm:text-base hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 transition shadow-xs"
                        >
                            <span>{{ __('Go to my wishlist') }}</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 font-medium text-sm sm:text-base hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 transition shadow-xs"
                        >
                            <span>{{ __('Get started for free') }}</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    @endauth
                </div>
            </section>
        </main>
    </div>

    <footer class="mt-16 border-t border-neutral-200 dark:border-neutral-800 py-8 bg-neutral-50/50 dark:bg-neutral-950/50">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-neutral-500 dark:text-neutral-400">
            <p>
                <a href="{{ route('home') }}" class="font-semibold hover:text-neutral-900 dark:hover:text-white transition">Gavelisten</a> — {{ __('Easy wishlist sharing for every occasion.') }}
            </p>
            <p>
                @auth
                    <a href="{{ route('wishlist') }}" class="underline hover:text-neutral-900 dark:hover:text-white transition">{{ __('My Wishlist') }}</a>
                @else
                    <a href="{{ route('login') }}" class="underline hover:text-neutral-900 dark:hover:text-white transition">{{ __('Create your own wishlist for free') }}</a>
                @endauth
            </p>
        </div>
    </footer>
</div>
@endcomponent
