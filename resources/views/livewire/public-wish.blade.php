<div class="min-h-screen bg-[#FDFDFC] dark:bg-[#0a0a0a] text-[#1b1b18] dark:text-[#EDEDEC] flex flex-col justify-between">
    <div>
        @include('livewire.public-wishlist.navigation')

        <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">
            @php
                $ownerName = $this->wishlist->user?->name;
            @endphp

            <div class="flex items-center justify-between gap-3 mb-6">
                <a
                    href="{{ route('wishlist.public', $this->wishlist->share_token) }}"
                    class="inline-flex items-center gap-2 text-sm font-medium text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-white transition min-w-0"
                    title="{{ __('Back to wishlist') }}"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span class="truncate">{{ $this->wishlist->title }}</span>
                </a>

                <div x-data="{ copied: false, shareUrl: window.location.href }" class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="navigator.clipboard.writeText(shareUrl); copied = true; setTimeout(() => copied = false, 2500)"
                        class="inline-flex items-center justify-center gap-2 px-3.5 sm:px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-200 text-sm font-medium transition cursor-pointer shadow-xs"
                        title="{{ __('Share') }}"
                        aria-label="{{ __('Share') }}"
                        :title="copied ? '{{ __('Link Copied!') }}' : '{{ __('Share') }}'"
                        :aria-label="copied ? '{{ __('Link Copied!') }}' : '{{ __('Share') }}'"
                    >
                        <svg x-show="!copied" class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                        </svg>
                        <svg x-show="copied" style="display: none;" class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span x-text="copied ? '{{ __('Link Copied!') }}' : '{{ __('Share') }}'">{{ __('Share') }}</span>
                    </button>
                </div>
            </div>

            <article
                wire:key="public-single-wish-{{ $this->wish->id }}"
                class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl sm:rounded-3xl p-6 sm:p-8 shadow-xs"
            >
                <div class="space-y-4 sm:space-y-5">
                    @if ($ownerName)
                        <p class="text-sm font-medium text-neutral-500 dark:text-neutral-400">
                            {{ $ownerName }}
                        </p>
                    @endif

                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-neutral-900 dark:text-neutral-100 leading-snug">
                            {{ $this->wish->title }}
                        </h1>

                        @if ($this->wish->formatted_price)
                            <span class="inline-flex items-center px-3 py-1 rounded-xl text-sm font-semibold bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800/80 text-emerald-700 dark:text-emerald-300 shrink-0">
                                {{ $this->wish->formatted_price }}
                            </span>
                        @endif
                    </div>

                    @if ($this->wish->description)
                        <p class="text-base text-neutral-600 dark:text-neutral-400 whitespace-pre-line leading-relaxed">{{ $this->wish->description }}</p>
                    @endif

                    @if ($this->wish->url)
                        <div class="pt-1">
                            <a
                                href="{{ $this->wish->url }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200/80 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 text-sm font-medium transition shadow-xs group/link"
                            >
                                <span>{{ __('See Product') }}</span>
                                @if ($this->wish->url_domain)
                                    <span class="text-xs opacity-75">({{ $this->wish->url_domain }})</span>
                                @endif
                                <svg class="w-4 h-4 shrink-0 transition-transform group-hover/link:translate-x-0.5 group-hover/link:-translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        </div>
                    @endif
                </div>
            </article>
        </main>
    </div>

    @include('livewire.public-wishlist.footer')
</div>
