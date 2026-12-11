<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithPublicWishlist;
use App\Models\Wish;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

class PublicWish extends Component
{
    use InteractsWithPublicWishlist;

    public int $wishId;

    public function mount(string $share_token, int $wish): void
    {
        $this->share_token = $share_token;
        $this->wishId = $wish;

        if (! $this->wishlist || ! $this->wish) {
            abort(404);
        }
    }

    /**
     * Get the single wish belonging to the public wishlist.
     */
    #[Computed]
    public function wish(): Wish
    {
        return $this->wishlist->wishes()
            ->whereKey($this->wishId)
            ->firstOrFail();
    }

    public function render(): View
    {
        $titleParts = array_filter([
            $this->wish->title,
            $this->wishlist->title,
            $this->wishlist->user?->name,
            'Gavelisten',
        ]);

        return view('livewire.public-wish')
            ->title(implode(' / ', $titleParts));
    }
}
