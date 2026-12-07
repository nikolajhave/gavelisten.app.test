<div
    x-data="{
        show: $wire.entangle('showFormModal'),
        isEditing: @js((bool) $editingWishId),
        linkDetailsVisible: $wire.entangle('linkDetailsVisible'),
        linkFetched: $wire.entangle('linkFetched'),
        focusPrimaryInput() {
            this.$nextTick(() => {
                if (!this.isEditing && $wire.formTab === 'link') {
                    this.$refs.linkUrlInput?.focus();
                } else {
                    this.$refs.titleInput?.focus();
                }
            });
        },
        init() {
            this.$watch('show', value => {
                if (value) {
                    this.focusPrimaryInput();
                }
            });
        },
    }"
    @open-create-modal.window="
        isEditing = false;
        linkDetailsVisible = false;
        linkFetched = false;
        $wire.editingWishId = null;
        $wire.title = '';
        $wire.price = '';
        $wire.url = '';
        $wire.description = '';
        $wire.fetchNotice = null;
        $wire.formTab = $wire.preferredCreateTab;
        show = true;
        focusPrimaryInput();
    "
    @open-edit-modal.window="
        isEditing = true;
        linkFetched = false;
        $wire.editingWishId = $event.detail.id;
        $wire.title = $event.detail.title;
        $wire.price = $event.detail.price;
        $wire.url = $event.detail.url;
        $wire.description = $event.detail.description;
        $wire.fetchNotice = null;
        show = true;
        $nextTick(() => $refs.titleInput?.focus());
    "
    @wish-tab-changed.window="focusPrimaryInput()"
    @wish-link-fetched.window="$nextTick(() => {
        if (!$wire.title) {
            $refs.linkTitleInput?.focus();
        } else {
            $refs.linkDescriptionInput?.focus();
        }
    })"
    x-show="show"
    x-cloak
    style="display: none;"
    class="fixed inset-0 z-50 overflow-y-auto"
    role="dialog"
    aria-modal="true"
    @keydown.escape.window="if (show) { show = false; $wire.closeFormModal(); }"
>
    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        {{-- Backdrop --}}
        <div
            @click="show = false; $wire.closeFormModal()"
            x-show="show"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-neutral-900/60 backdrop-blur-xs transition-opacity cursor-pointer"
        ></div>

        {{-- Modal Dialog --}}
        <div
            x-show="show"
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="transform opacity-0 scale-95"
            x-transition:enter-end="transform opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="transform opacity-100 scale-100"
            x-transition:leave-end="transform opacity-0 scale-95"
            class="relative transform overflow-hidden rounded-3xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 text-left shadow-2xl transition-all w-full sm:my-8 sm:max-w-lg p-6 sm:p-8"
        >
            <div class="flex items-center justify-between pb-4 border-b border-neutral-200 dark:border-neutral-800">
                <h3
                    class="text-xl font-bold text-neutral-900 dark:text-neutral-100"
                    x-text="isEditing ? @js(__('Edit Wish')) : @js(__('Add a New Wish'))"
                >
                    {{ $editingWishId ? __('Edit Wish') : __('Add a New Wish') }}
                </h3>
                <button
                    type="button"
                    @click="show = false; $wire.closeFormModal()"
                    class="p-1 rounded-lg text-neutral-400 hover:text-neutral-600 dark:hover:text-neutral-200 transition cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Mode Tabs (Create only) --}}
            <div
                x-show="!isEditing"
                class="grid grid-cols-2 gap-1 p-1 bg-neutral-100 dark:bg-neutral-800 rounded-xl mt-5"
                role="tablist"
            >
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $formTab === 'manual' ? 'true' : 'false' }}"
                    wire:click="setFormTab('manual')"
                    class="py-2 px-3 text-sm font-medium rounded-lg transition cursor-pointer {{ $formTab === 'manual' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 shadow-xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-neutral-200' }}"
                >
                    {{ __('Enter new wish') }}
                </button>
                <button
                    type="button"
                    role="tab"
                    aria-selected="{{ $formTab === 'link' ? 'true' : 'false' }}"
                    wire:click="setFormTab('link')"
                    class="py-2 px-3 text-sm font-medium rounded-lg transition cursor-pointer {{ $formTab === 'link' ? 'bg-white dark:bg-neutral-900 text-neutral-900 dark:text-neutral-100 shadow-xs' : 'text-neutral-600 dark:text-neutral-400 hover:text-neutral-900 dark:hover:text-neutral-200' }}"
                >
                    {{ __('Fetch from link') }}
                </button>
            </div>

            <form wire:submit="saveWish" class="mt-5 space-y-4">
                @if (! $editingWishId && $formTab === 'link')
                    {{-- Link + Fetch Action --}}
                    <div>
                        <label for="wish-link-url" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                            {{ __('Link / URL') }}
                        </label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input
                                type="text"
                                inputmode="url"
                                id="wish-link-url"
                                x-ref="linkUrlInput"
                                wire:model="url"
                                @input="linkFetched = false"
                                @keydown.enter.prevent="$wire.fetchProductFromUrl()"
                                placeholder="https://..."
                                class="flex-1 min-w-0 px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm"
                            >
                            <button
                                type="button"
                                x-show="!isEditing"
                                wire:click="fetchProductFromUrl"
                                wire:loading.attr="disabled"
                                wire:target="fetchProductFromUrl"
                                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-medium transition cursor-pointer disabled:opacity-50 shrink-0"
                                :class="linkFetched
                                    ? 'bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/70 text-emerald-800 dark:text-emerald-200 hover:bg-emerald-100 dark:hover:bg-emerald-900/50'
                                    : (linkDetailsVisible
                                        ? 'border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800'
                                        : 'bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200')"
                            >
                                <svg
                                    wire:loading
                                    wire:target="fetchProductFromUrl"
                                    class="w-4 h-4 animate-spin"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span
                                    wire:loading.remove
                                    wire:target="fetchProductFromUrl"
                                    class="inline-flex items-center gap-1.5"
                                >
                                    <svg
                                        x-show="linkFetched"
                                        x-cloak
                                        style="display: none;"
                                        class="w-4 h-4 shrink-0"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span x-text="linkFetched ? @js(__('Fetched')) : @js(__('Fetch'))">{{ $linkFetched ? __('Fetched') : __('Fetch') }}</span>
                                </span>
                                <span wire:loading wire:target="fetchProductFromUrl">{{ __('Fetching...') }}</span>
                            </button>
                        </div>
                        @error('url')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                        <p
                            x-show="!linkDetailsVisible && !isEditing"
                            class="text-xs text-neutral-500 dark:text-neutral-400 mt-2"
                        >
                            {{ __('Paste a product link from a webshop and we will try to fetch the title and price automatically.') }}
                        </p>
                    </div>

                    {{-- Fetch Feedback Banner --}}
                    @if ($fetchNotice)
                        <div
                            x-show="!isEditing"
                            @class([
                                'p-3 rounded-xl border text-xs leading-relaxed',
                                'bg-amber-50 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/70 text-amber-800 dark:text-amber-200' => $fetchNoticeType === 'warning',
                                'bg-blue-50 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800/70 text-blue-800 dark:text-blue-200' => $fetchNoticeType === 'info',
                            ])
                        >
                            {{ $fetchNotice }}
                        </div>
                    @endif

                    {{-- Step 2: Revealed Details (Title, Description, Price) --}}
                    <div
                        x-show="linkDetailsVisible || isEditing"
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="space-y-4 pt-1"
                    >
                        {{-- Title --}}
                        <div>
                            <label for="wish-title" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                                {{ __('Title') }} <span class="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="wish-title"
                                x-ref="linkTitleInput"
                                wire:model="title"
                                placeholder="{{ __('e.g. Sony WH-1000XM5 Headphones') }}"
                                class="w-full px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm"
                            >
                            @error('title')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Description --}}
                        <div>
                            <label for="wish-description" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                                {{ __('Description / Notes') }}
                            </label>
                            <textarea
                                id="wish-description"
                                x-ref="linkDescriptionInput"
                                wire:model="description"
                                rows="3"
                                placeholder="{{ __('Add details like color, size, where to buy, or specific preferences...') }}"
                                class="w-full px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm resize-none"
                            ></textarea>
                            @error('description')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Price --}}
                        <div class="sm:max-w-44">
                            <label for="wish-price" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                                {{ __('Price (kr)') }}
                            </label>
                            <input
                                type="text"
                                id="wish-price"
                                inputmode="decimal"
                                wire:model="price"
                                placeholder="{{ __('e.g. 2499.00') }}"
                                class="w-full px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm"
                            >
                            @error('price')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-800">
                        <button
                            type="button"
                            @click="show = false; $wire.closeFormModal()"
                            class="px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium transition cursor-pointer"
                        >
                            {{ __('Cancel') }}
                        </button>
                        <button
                            type="submit"
                            x-show="linkDetailsVisible || isEditing"
                            wire:loading.attr="disabled"
                            wire:target="saveWish,fetchProductFromUrl"
                            class="px-5 py-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 text-sm font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer data-loading:opacity-75"
                        >
                            <span
                                wire:loading.remove
                                wire:target="saveWish"
                                x-text="isEditing ? @js(__('Update Wish')) : @js(__('Save Wish'))"
                            >
                                {{ $editingWishId ? __('Update Wish') : __('Save Wish') }}
                            </span>
                            <span wire:loading wire:target="saveWish">
                                {{ __('Saving...') }}
                            </span>
                        </button>
                    </div>
                @else
                    {{-- Manual Entry / Edit Mode --}}
                    {{-- Title --}}
                    <div>
                        <label for="wish-title" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                            {{ __('Title') }} <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="wish-title"
                            x-ref="titleInput"
                            wire:model="title"
                            placeholder="{{ __('e.g. Sony WH-1000XM5 Headphones') }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm"
                            autofocus
                        >
                        @error('title')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Description --}}
                    <div>
                        <label for="wish-description" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                            {{ __('Description / Notes') }}
                        </label>
                        <textarea
                            id="wish-description"
                            wire:model="description"
                            rows="3"
                            placeholder="{{ __('Add details like color, size, where to buy, or specific preferences...') }}"
                            class="w-full px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm resize-none"
                        ></textarea>
                        @error('description')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Price & Link Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                        <div class="sm:col-span-1">
                            <label for="wish-price" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                                {{ __('Price (kr)') }}
                            </label>
                            <input
                                type="text"
                                id="wish-price"
                                inputmode="decimal"
                                wire:model="price"
                                placeholder="{{ __('e.g. 2499.00') }}"
                                class="w-full px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm"
                            >
                            @error('price')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-3">
                            <label for="wish-url" class="block text-sm font-medium text-neutral-700 dark:text-neutral-300 mb-1.5">
                                {{ __('Link / URL') }}
                            </label>
                            <input
                                type="url"
                                id="wish-url"
                                wire:model="url"
                                placeholder="https://..."
                                class="w-full px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-neutral-100 placeholder-neutral-400 focus:outline-none focus:ring-2 focus:ring-neutral-900 dark:focus:ring-white transition text-base sm:text-sm"
                            >
                            @error('url')
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-neutral-200 dark:border-neutral-800">
                        <button
                            type="button"
                            @click="show = false; $wire.closeFormModal()"
                            class="px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-sm font-medium transition cursor-pointer"
                        >
                            {{ __('Cancel') }}
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 border border-blue-200 dark:border-blue-800/80 text-blue-700 dark:text-blue-300 text-sm font-medium hover:bg-blue-100 dark:hover:bg-blue-900/60 hover:text-blue-800 dark:hover:text-blue-200 disabled:opacity-50 transition cursor-pointer data-loading:opacity-75"
                        >
                            <span
                                wire:loading.remove
                                wire:target="saveWish"
                                x-text="isEditing ? @js(__('Update Wish')) : @js(__('Save Wish'))"
                            >
                                {{ $editingWishId ? __('Update Wish') : __('Save Wish') }}
                            </span>
                            <span wire:loading wire:target="saveWish">
                                {{ __('Saving...') }}
                            </span>
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
