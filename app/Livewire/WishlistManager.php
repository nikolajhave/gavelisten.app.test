<?php

namespace App\Livewire;

use App\Casts\E164PhoneNumberCast;
use App\Exceptions\ProductScraper\ProductScrapeException;
use App\Exceptions\ProductScraper\UnsafeUrlException;
use App\Models\User;
use App\Models\Wish;
use App\Models\Wishlist;
use App\Services\ProductScraper\ProductScraperService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

class WishlistManager extends Component
{
    private const string CREATE_TAB_MANUAL = 'manual';

    private const string CREATE_TAB_LINK = 'link';

    private const string CREATE_TAB_SESSION_KEY = 'wish_create_tab';

    private const string CREATE_TAB_COOKIE_NAME = 'gavelisten_wish_create_tab';

    private const int SCRAPE_RATE_LIMIT_PER_MINUTE = 20;

    #[Validate(['required', 'string', 'max:255'], as: 'title')]
    public string $title = '';

    #[Validate(['nullable', 'string', 'max:5000'], as: 'description')]
    public ?string $description = null;

    #[Validate(['nullable', 'url', 'max:2048'], as: 'link')]
    public ?string $url = null;

    #[Validate(['nullable', 'numeric', 'min:0', 'max:9999999.99'], as: 'price')]
    public ?string $price = null;

    public string $formTab = self::CREATE_TAB_MANUAL;

    public string $preferredCreateTab = self::CREATE_TAB_MANUAL;

    public bool $linkDetailsVisible = false;

    public bool $linkFetched = false;

    public ?string $fetchNotice = null;

    public string $fetchNoticeType = 'info';

    public ?string $lastFetchedUrl = null;

    public string $wishlistTitle = '';

    public bool $isEditingWishlistTitle = false;

    public bool $showFormModal = false;

    public ?int $editingWishId = null;

    public bool $showDeleteModal = false;

    public ?int $deletingWishId = null;

    public ?string $deletingWishTitle = null;

    public bool $showProfileModal = false;

    public string $profileName = '';

    public ?string $profileEmail = null;

    public ?string $profilePhone = null;

    public ?string $profilePassword = null;

    public string $friendSearchQuery = '';

    public ?int $selectedWishlistId = null;

    /**
     * Initialize the component state with current user profile data.
     */
    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        if ($user) {
            $this->profileName = (string) ($user->name ?? '');
            $this->profileEmail = $user->email;
            $this->profilePhone = $user->phone;

            if (request()->has('wishlist')) {
                $wishlistId = (int) request()->query('wishlist');
                if ($this->availableWishlists->contains('id', $wishlistId)) {
                    $this->selectedWishlistId = $wishlistId;
                }
            }
        }

        $rememberedTab = session(
            self::CREATE_TAB_SESSION_KEY,
            request()->cookie(self::CREATE_TAB_COOKIE_NAME),
        );

        if (in_array($rememberedTab, [self::CREATE_TAB_MANUAL, self::CREATE_TAB_LINK], true)) {
            $this->preferredCreateTab = $rememberedTab;
            $this->formTab = $rememberedTab;
        }
    }

    /**
     * Clear the friend search query.
     */
    public function clearFriendSearch(): void
    {
        $this->friendSearchQuery = '';
    }

    /**
     * Get search results for finding friends by name, email, or phone.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function friendSearchResults(): Collection
    {
        $rawQuery = trim($this->friendSearchQuery);

        if ($rawQuery === '') {
            return new Collection;
        }

        /** @var User $user */
        $user = Auth::user();

        $cleanPhone = preg_replace('/[^\d+]/', '', $rawQuery);
        if (str_starts_with($cleanPhone, '00')) {
            $cleanPhone = '+'.substr($cleanPhone, 2);
        }

        return User::query()
            ->where('id', '!=', $user->id)
            ->where(function ($query) use ($rawQuery, $cleanPhone) {
                $query->whereLike('name', "%{$rawQuery}%", caseSensitive: false)
                    ->orWhereLike('email', "%{$rawQuery}%", caseSensitive: false);

                $digitsOnly = preg_replace('/\D/', '', $cleanPhone);
                if (strlen($digitsOnly) >= 2) {
                    $query->orWhereLike('phone', "%{$cleanPhone}%");
                    if (strlen($cleanPhone) === 8 && ctype_digit($cleanPhone)) {
                        $query->orWhereLike('phone', "%+45{$cleanPhone}%");
                    }
                }
            })
            ->with(['wishlists' => fn ($query) => $query->latest('id')->withCount('wishes')])
            ->orderBy('name')
            ->limit(10)
            ->get();
    }

    /**
     * Add a user to the authenticated user's friends list by ID.
     */
    public function addFriend(int $userId): void
    {
        /** @var User $user */
        $user = Auth::user();

        $friend = User::find($userId);

        if ($friend && $friend->id !== $user->id) {
            $user->addFriend($friend);
            unset($this->friends);
        }
    }

    /**
     * Get all wishlists accessible to the authenticated user (owned + delegated).
     *
     * @return Collection<int, Wishlist>
     */
    #[Computed]
    public function availableWishlists(): Collection
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->allEditableWishlists()
            ->orderBy('id')
            ->get();
    }

    /**
     * Get the authenticated user's active wishlist.
     */
    #[Computed]
    public function wishlist(): Wishlist
    {
        /** @var User $user */
        $user = Auth::user();

        if ($this->selectedWishlistId !== null) {
            $selected = $this->availableWishlists->firstWhere('id', $this->selectedWishlistId);
            if ($selected) {
                return $selected;
            }
        }

        $wishlist = $user->wishlists()->first();

        if (! $wishlist) {
            $wishlist = $user->wishlists()->create([
                'title' => __('My Wishlist'),
            ]);
        }

        $this->selectedWishlistId = $wishlist->id;

        return $wishlist;
    }

    /**
     * Select active wishlist to view and manage.
     */
    public function selectWishlist(int $wishlistId): void
    {
        $targetWishlist = $this->availableWishlists->firstWhere('id', $wishlistId);

        if ($targetWishlist) {
            $this->selectedWishlistId = $targetWishlist->id;
            $this->cancelEditingWishlistTitle();
            unset($this->wishlist, $this->wishes);
        }
    }

    /**
     * Get the wishes for the wishlist ordered by sort_order.
     *
     * @return Collection<int, Wish>
     */
    #[Computed]
    public function wishes(): Collection
    {
        return $this->wishlist->wishes()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Get the authenticated user's friends with their wishlists.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function friends(): Collection
    {
        /** @var User $user */
        $user = Auth::user();

        return $user->friends()
            ->with(['wishlists' => fn ($query) => $query->latest('id')->withCount('wishes')])
            ->orderBy('name')
            ->get();
    }

    /**
     * Remove a friend from the authenticated user's friends list.
     */
    public function removeFriend(int $friendId): void
    {
        /** @var User $user */
        $user = Auth::user();

        $user->friends()->detach($friendId);
        unset($this->friends);
    }

    /**
     * Start editing the wishlist title.
     */
    public function startEditingWishlistTitle(): void
    {
        $this->wishlistTitle = $this->wishlist->title;
        $this->isEditingWishlistTitle = true;
        $this->resetErrorBag('wishlistTitle');
    }

    /**
     * Cancel editing the wishlist title.
     */
    public function cancelEditingWishlistTitle(): void
    {
        $this->isEditingWishlistTitle = false;
        $this->wishlistTitle = '';
        $this->resetErrorBag('wishlistTitle');
    }

    /**
     * Save the updated wishlist title.
     */
    public function saveWishlistTitle(): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        $this->validate([
            'wishlistTitle' => ['required', 'string', 'max:255'],
        ], [], [
            'wishlistTitle' => __('Wishlist title'),
        ]);

        $this->wishlist->update([
            'title' => trim($this->wishlistTitle),
        ]);

        unset($this->wishlist);

        $this->isEditingWishlistTitle = false;
    }

    /**
     * Open modal to create a new wish.
     */
    public function openCreateModal(): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        $this->resetForm();
        $this->editingWishId = null;
        $this->formTab = $this->preferredCreateTab;
        $this->showFormModal = true;
    }

    /**
     * Switch the active tab in the create wish modal.
     */
    public function setFormTab(string $tab): void
    {
        if ($this->editingWishId !== null) {
            return;
        }

        if (! in_array($tab, [self::CREATE_TAB_MANUAL, self::CREATE_TAB_LINK], true)) {
            return;
        }

        $this->formTab = $tab;
        $this->resetErrorBag('url');

        if ($tab === self::CREATE_TAB_LINK && filled($this->title)) {
            $this->linkDetailsVisible = true;
        }

        $this->dispatch('wish-tab-changed');
    }

    /**
     * Reset the fetched button state when the user edits the URL field.
     */
    public function updatedUrl(): void
    {
        $this->linkFetched = false;
    }

    /**
     * Fetch product metadata from the provided URL and pre-fill wish fields.
     */
    public function fetchProductFromUrl(ProductScraperService $scraper): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        $rateLimitKey = 'scrape-product-url:'.$user->id;
        if (RateLimiter::tooManyAttempts($rateLimitKey, self::SCRAPE_RATE_LIMIT_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->addError('url', __('Too many link lookups. Please try again in :seconds seconds.', ['seconds' => $seconds]));

            return;
        }

        $normalizedUrl = trim((string) $this->url);
        if (
            $normalizedUrl !== ''
            && preg_match('#^[a-z][a-z0-9+\-.]*://#i', $normalizedUrl) !== 1
            && preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+([\/?#]\S*)?$/i', $normalizedUrl) === 1
        ) {
            $normalizedUrl = 'https://'.$normalizedUrl;
        }

        $this->url = $normalizedUrl;

        $this->validate([
            'url' => ['required', 'url:http,https', 'max:2048'],
        ], [], [
            'url' => __('Link'),
        ]);

        RateLimiter::increment($rateLimitKey);

        $this->linkFetched = false;
        $this->fetchNotice = null;
        $this->fetchNoticeType = 'info';
        $this->resetErrorBag(['title', 'description', 'price']);

        try {
            $scraped = $scraper->scrape($this->url);
        } catch (UnsafeUrlException) {
            $this->addError('url', __('This link cannot be fetched for security reasons.'));

            return;
        } catch (ProductScrapeException) {
            $this->linkDetailsVisible = true;
            $this->fetchNotice = __('Could not fetch product details from this link. You can fill in the fields manually below.');
            $this->fetchNoticeType = 'warning';
            $this->dispatch('wish-link-fetched');

            return;
        }

        $isDifferentUrl = $this->lastFetchedUrl !== null && $this->lastFetchedUrl !== $this->url;
        if ($isDifferentUrl) {
            $this->title = '';
            $this->price = null;
        }

        $this->lastFetchedUrl = $this->url;

        if ($scraped->title !== null) {
            $this->title = $scraped->title;
        }

        $editablePrice = $scraped->editablePrice();
        if ($editablePrice !== null) {
            $this->price = $editablePrice;
        }

        $this->linkDetailsVisible = true;

        if ($scraped->title !== null && $editablePrice !== null) {
            if ($scraped->currency !== null && $scraped->currency !== 'DKK') {
                $this->fetchNotice = __('Product details fetched. Note: the price on the page is in :currency — please verify the amount in kr.', ['currency' => $scraped->currency]);
                $this->fetchNoticeType = 'warning';
            } else {
                $this->linkFetched = true;
            }
        } elseif ($scraped->title !== null) {
            $this->fetchNotice = __('Product title fetched, but no price was found. You can enter the price manually below.');
            $this->fetchNoticeType = 'info';
        } elseif ($editablePrice !== null) {
            $this->fetchNotice = __('Price fetched, but no product title was found. Please enter a title below.');
            $this->fetchNoticeType = 'info';
        } else {
            $this->fetchNotice = __('No product details were found on this page. You can fill in the fields manually below.');
            $this->fetchNoticeType = 'warning';
        }

        $this->dispatch('wish-link-fetched');
    }

    /**
     * Open modal to edit an existing wish.
     */
    public function openEditModal(int $wishId): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        $this->resetForm();
        $this->formTab = self::CREATE_TAB_MANUAL;

        $wish = $this->wishlist->wishes()->findOrFail($wishId);

        $this->editingWishId = $wish->id;
        $this->title = $wish->title;
        $this->description = $wish->description;
        $this->url = $wish->url;
        $this->price = $wish->editable_price;

        $this->showFormModal = true;
    }

    /**
     * Close the create/edit modal and reset form state.
     */
    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->resetForm();
    }

    /**
     * Save the newly created or edited wish.
     */
    public function saveWish(): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        if ($this->price !== null && trim((string) $this->price) !== '') {
            $this->price = str_replace(',', '.', trim((string) $this->price));
        }

        $this->validate();

        $formattedPrice = null;
        if ($this->price !== null && trim((string) $this->price) !== '') {
            $formattedPrice = (float) $this->price;
        }

        $data = [
            'title' => trim($this->title),
            'description' => filled($this->description) ? trim($this->description) : null,
            'url' => filled($this->url) ? trim($this->url) : null,
            'price' => $formattedPrice,
        ];

        $isCreating = ! $this->editingWishId;

        if ($this->editingWishId) {
            $wish = $this->wishlist->wishes()->findOrFail($this->editingWishId);
            $wish->update($data);
        } else {
            DB::transaction(function () use ($data) {
                $this->wishlist->wishes()->increment('sort_order');
                $this->wishlist->wishes()->create([
                    ...$data,
                    'sort_order' => 0,
                ]);
            });
        }

        if ($isCreating) {
            $usedTab = in_array($this->formTab, [self::CREATE_TAB_MANUAL, self::CREATE_TAB_LINK], true)
                ? $this->formTab
                : self::CREATE_TAB_MANUAL;

            $this->preferredCreateTab = $usedTab;
            session()->put(self::CREATE_TAB_SESSION_KEY, $usedTab);
            Cookie::queue(self::CREATE_TAB_COOKIE_NAME, $usedTab, 60 * 24 * 365);
        }

        unset($this->wishes);
        $this->closeFormModal();
    }

    /**
     * Reorder wishes in the wishlist using Livewire 4's wire:sort.
     */
    public function reorderWishes(mixed $order, ?int $position = null): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        $wishlist = $this->wishlist;

        if (is_array($order)) {
            $index = 0;
            foreach ($order as $key => $value) {
                $wishId = is_array($value)
                    ? ($value['value'] ?? $value['id'] ?? $key)
                    : (is_numeric($value) ? (int) $value : (int) $key);

                $wishlist->wishes()->where('id', $wishId)->update(['sort_order' => $index]);
                $index++;
            }
        } elseif (is_numeric($order) && $position !== null) {
            $wishes = $wishlist->wishes()->orderBy('sort_order')->orderBy('id')->get();
            $targetWish = $wishes->firstWhere('id', (int) $order);

            if ($targetWish) {
                $remaining = $wishes->reject(fn (Wish $w) => $w->id === (int) $order)->values();
                $remaining->splice($position, 0, [$targetWish]);

                foreach ($remaining as $idx => $w) {
                    $w->update(['sort_order' => $idx]);
                }
            }
        }

        unset($this->wishes);
    }

    /**
     * Prompt delete confirmation modal for a wish.
     */
    public function confirmDeleteWish(int $wishId): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        $wish = $this->wishlist->wishes()->findOrFail($wishId);
        $this->deletingWishId = $wish->id;
        $this->deletingWishTitle = $wish->title;
        $this->showDeleteModal = true;
    }

    /**
     * Close the delete confirmation modal.
     */
    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
        $this->deletingWishId = null;
        $this->deletingWishTitle = null;
    }

    /**
     * Delete the confirmed wish.
     */
    public function deleteWish(): void
    {
        /** @var User $user */
        $user = Auth::user();

        abort_unless($this->wishlist->canBeEditedBy($user), 403);

        if ($this->deletingWishId) {
            $this->wishlist->wishes()->where('id', $this->deletingWishId)->delete();
            unset($this->wishes);
        }

        $this->closeDeleteModal();
    }

    /**
     * Open modal to edit user profile.
     */
    public function openProfileModal(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->profileName = (string) ($user->name ?? '');
        $this->profileEmail = $user->email;
        $this->profilePhone = $user->phone;
        $this->profilePassword = '';
        $this->resetErrorBag();
        $this->showProfileModal = true;
    }

    /**
     * Close the profile modal and reset state.
     */
    public function closeProfileModal(): void
    {
        $this->showProfileModal = false;
        $this->profilePassword = '';
        $this->resetErrorBag();
    }

    /**
     * Save the updated user profile.
     */
    public function saveProfile(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->profileName = trim($this->profileName);
        $this->profileEmail = filled($this->profileEmail) ? trim($this->profileEmail) : null;
        $this->profilePhone = filled($this->profilePhone) ? trim($this->profilePhone) : null;
        $this->profilePassword = filled($this->profilePassword) ? trim($this->profilePassword) : null;

        $this->validate([
            'profileName' => ['required', 'string', 'max:255'],
            'profileEmail' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'profilePhone' => ['nullable', 'string', 'min:6', 'max:25'],
            'profilePassword' => ['nullable', 'string', 'min:6', 'max:255'],
        ], [], [
            'profileName' => __('Your Name'),
            'profileEmail' => __('Email'),
            'profilePhone' => __('Phone Number'),
            'profilePassword' => __('Password'),
        ]);

        if ($this->profilePhone !== null) {
            $normalizedPhone = (new E164PhoneNumberCast)->set($user, 'phone', $this->profilePhone, []);
            if ($normalizedPhone) {
                $existingPhoneUser = User::query()
                    ->where('phone', $normalizedPhone)
                    ->where('id', '!=', $user->id)
                    ->first();

                if ($existingPhoneUser) {
                    $this->addError('profilePhone', __('validation.unique', ['attribute' => __('Phone Number')]));

                    return;
                }
            }
        }

        $user->name = $this->profileName;
        $user->email = $this->profileEmail;
        $user->phone = $this->profilePhone;

        if (filled($this->profilePassword)) {
            $user->password = Hash::make($this->profilePassword);
        }

        $user->save();
        Auth::setUser($user->fresh());

        unset($this->wishlist);
        $this->closeProfileModal();
    }

    /**
     * Reset form input fields and error messages.
     */
    protected function resetForm(): void
    {
        $this->title = '';
        $this->description = null;
        $this->url = null;
        $this->price = null;
        $this->editingWishId = null;
        $this->linkDetailsVisible = false;
        $this->linkFetched = false;
        $this->fetchNotice = null;
        $this->fetchNoticeType = 'info';
        $this->lastFetchedUrl = null;
        $this->formTab = $this->preferredCreateTab;
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $titleParts = array_filter([
            $this->wishlist->title,
            $this->wishlist->user?->name ?? Auth::user()?->name,
            'Gavelisten',
        ]);

        return view('livewire.wishlist-manager')
            ->title(implode(' / ', $titleParts));
    }
}
