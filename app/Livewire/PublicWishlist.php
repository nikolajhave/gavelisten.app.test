<?php

namespace App\Livewire;

use App\Livewire\Concerns\InteractsWithPublicWishlist;
use App\Models\Wish;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class PublicWishlist extends Component
{
    use InteractsWithPublicWishlist;

    public function mount(string $share_token): void
    {
        $this->share_token = $share_token;

        // Abort with 404 if the wishlist does not exist
        if (! $this->wishlist) {
            abort(404);
        }
    }

    /**
     * Get the wishes for the public wishlist ordered by sort_order.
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

    public function render(): View
    {
        $titleParts = array_filter([
            $this->wishlist->title,
            $this->wishlist->user?->name,
            'Gavelisten',
        ]);

        return view('livewire.public-wishlist')
            ->title(implode(' / ', $titleParts));
    }
}
