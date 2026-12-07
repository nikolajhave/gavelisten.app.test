<?php

namespace App\Services\ProductScraper;

readonly class ScrapedProduct
{
    public function __construct(
        public string $url,
        public ?string $title = null,
        public ?float $price = null,
        public ?string $currency = null,
        public ?string $imageUrl = null,
        public ?string $description = null,
    ) {}

    /**
     * Determine whether any primary wish field (title or price) was extracted.
     */
    public function hasAnyData(): bool
    {
        return $this->title !== null || $this->price !== null;
    }

    /**
     * Format the scraped price for pre-filling editable form inputs (e.g. '299' or '299,95').
     */
    public function editablePrice(): ?string
    {
        if ($this->price === null) {
            return null;
        }

        if (fmod(round($this->price * 100), 100) == 0.0) {
            return (string) (int) round($this->price);
        }

        return number_format($this->price, 2, ',', '');
    }
}
