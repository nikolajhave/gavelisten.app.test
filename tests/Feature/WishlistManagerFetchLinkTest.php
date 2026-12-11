<?php

use App\Livewire\WishlistManager;
use App\Models\User;
use App\Models\Wish;
use App\Services\ProductScraper\HostIpResolver;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

/**
 * Bind a deterministic public IP resolver for test hosts.
 *
 * @param  array<string, array<int, string>>  $hostMap
 */
function bindFakeHostIpResolver(array $hostMap = []): void
{
    app()->instance(HostIpResolver::class, new class($hostMap) extends HostIpResolver
    {
        /**
         * @param  array<string, array<int, string>>  $hostMap
         */
        public function __construct(private readonly array $hostMap) {}

        public function resolve(string $host): array
        {
            $normalized = strtolower(trim($host, '[]'));

            if (array_key_exists($normalized, $this->hostMap)) {
                return $this->hostMap[$normalized];
            }

            if (filter_var($normalized, FILTER_VALIDATE_IP) !== false) {
                return [$normalized];
            }

            return ['93.184.216.34'];
        }
    });
}

test('create wish modal defaults to manual tab and displays both tab options', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->assertSet('formTab', 'manual')
        ->assertSet('preferredCreateTab', 'manual')
        ->assertSet('linkDetailsVisible', false)
        ->assertSee(__('Enter new wish'))
        ->assertSee(__('Fetch from link'));
});

test('fetches product title and price via link, keeps description empty, and saves wish', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    Http::fake([
        'https://www.imerco.dk/barsaet' => Http::response(<<<'HTML'
            <html>
            <head>
                <script type="application/ld+json">
                {
                    "@type": "Product",
                    "name": "Casa Living Barsæt - 5 dele",
                    "description": "Lang SEO beskrivelse fra webshoppen",
                    "image": "https://cdn.imerco.dk/barsaet.jpg",
                    "offers": {
                        "@type": "Offer",
                        "price": "299.95",
                        "priceCurrency": "DKK"
                    }
                }
                </script>
            </head>
            </html>
        HTML, 200, ['Content-Type' => 'text/html; charset=utf-8']),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->assertSet('formTab', 'link')
        ->assertSet('linkDetailsVisible', false)
        ->set('url', 'www.imerco.dk/barsaet')
        ->call('fetchProductFromUrl')
        ->assertHasNoErrors()
        ->assertSet('url', 'https://www.imerco.dk/barsaet')
        ->assertSet('title', 'Casa Living Barsæt - 5 dele')
        ->assertSet('price', '299,95')
        ->assertSet('description', null)
        ->assertSet('linkDetailsVisible', true)
        ->assertSet('linkFetched', true)
        ->assertSet('fetchNotice', null)
        ->assertSee(__('Fetched'))
        ->set('description', 'Gerne i børstet stål')
        ->call('saveWish')
        ->assertSet('showFormModal', false);

    $this->assertDatabaseHas('wishes', [
        'wishlist_id' => $user->wishlists()->first()->id,
        'title' => 'Casa Living Barsæt - 5 dele',
        'description' => 'Gerne i børstet stål',
        'url' => 'https://www.imerco.dk/barsaet',
        'price' => 299.95,
    ]);
});

test('reveals fields with warning notice when external website cannot be fetched', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    Http::fake([
        'https://protected.example.dk/item' => Http::response('Access Denied', 403),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', 'https://protected.example.dk/item')
        ->call('fetchProductFromUrl')
        ->assertHasNoErrors()
        ->assertSet('linkDetailsVisible', true)
        ->assertSet('fetchNoticeType', 'warning')
        ->assertSee(__('Could not fetch product details from this link. You can fill in the fields manually below.'))
        ->set('title', 'Manuel titel efter fejl')
        ->set('price', '450')
        ->call('saveWish')
        ->assertSet('showFormModal', false);

    $this->assertDatabaseHas('wishes', [
        'title' => 'Manuel titel efter fejl',
        'url' => 'https://protected.example.dk/item',
        'price' => 450.00,
    ]);
});

test('shows info notice when only title is found and warns when price currency is not DKK', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    Http::fake([
        'https://shop.example.dk/no-price' => Http::response(
            '<html><head><meta property="og:title" content="Keramik Kop"></head></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        ),
        'https://shop.example.de/eur-item' => Http::response(<<<'HTML'
            <html><head><script type="application/ld+json">
            {"@type":"Product","name":"Coffee Grinder","offers":{"price":"199.00","priceCurrency":"EUR"}}
            </script></head></html>
        HTML, 200, ['Content-Type' => 'text/html; charset=utf-8']),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', 'https://shop.example.dk/no-price')
        ->call('fetchProductFromUrl')
        ->assertSet('title', 'Keramik Kop')
        ->assertSet('price', null)
        ->assertSet('fetchNoticeType', 'info')
        ->set('url', 'https://shop.example.de/eur-item')
        ->call('fetchProductFromUrl')
        ->assertSet('title', 'Coffee Grinder')
        ->assertSet('price', '199')
        ->assertSet('fetchNoticeType', 'warning')
        ->assertSee('EUR');
});

test('blocks unsafe SSRF URLs without revealing details or making outbound HTTP requests', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver(['localhost' => ['127.0.0.1']]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', 'http://127.0.0.1/secret')
        ->call('fetchProductFromUrl')
        ->assertHasErrors(['url'])
        ->assertSee(__('This link cannot be fetched for security reasons.'))
        ->assertSet('linkDetailsVisible', false);

    Http::assertNothingSent();
});

test('validates empty and malformed URLs on fetch', function () {
    Http::preventStrayRequests();

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', '')
        ->call('fetchProductFromUrl')
        ->assertHasErrors(['url' => 'required'])
        ->set('url', 'ftp://example.dk/item')
        ->call('fetchProductFromUrl')
        ->assertHasErrors(['url' => 'url']);

    Http::assertNothingSent();
});

test('rate limits product link lookups per user', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    $user = User::factory()->create();
    $this->actingAs($user);

    $rateLimitKey = 'scrape-product-url:'.$user->id;
    RateLimiter::clear($rateLimitKey);

    for ($i = 0; $i < 20; $i++) {
        RateLimiter::increment($rateLimitKey);
    }

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', 'https://shop.example.dk/item')
        ->call('fetchProductFromUrl')
        ->assertHasErrors(['url'])
        ->assertSet('linkDetailsVisible', false);

    Http::assertNothingSent();
    RateLimiter::clear($rateLimitKey);
});

test('remembers fetch-from-link tab only after creating a wish from it and persists across mounts', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    Http::fake([
        'https://shop.example.dk/lamp' => Http::response(
            '<html><head><meta property="og:title" content="Bordlampe"><meta property="product:price:amount" content="599"></head></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        ),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test(WishlistManager::class);

    // Switching to link tab and cancelling should NOT change default tab.
    $component
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->call('closeFormModal')
        ->call('openCreateModal')
        ->assertSet('formTab', 'manual')
        ->assertSet('preferredCreateTab', 'manual');

    // Creating a wish via link tab remembers 'link' as default for next time.
    $component
        ->call('setFormTab', 'link')
        ->set('url', 'https://shop.example.dk/lamp')
        ->call('fetchProductFromUrl')
        ->call('saveWish')
        ->assertSet('preferredCreateTab', 'link')
        ->call('openCreateModal')
        ->assertSet('formTab', 'link')
        ->assertSet('linkDetailsVisible', false);

    expect(session('wish_create_tab'))->toBe('link')
        ->and(Cookie::queued('gavelisten_wish_create_tab')?->getValue())->toBe('link');

    // A freshly mounted component also starts with the remembered tab.
    Livewire::test(WishlistManager::class)
        ->assertSet('preferredCreateTab', 'link')
        ->call('openCreateModal')
        ->assertSet('formTab', 'link');

    // Editing an existing wish uses manual form without overwriting preferredCreateTab.
    $wish = $user->wishlists()->first()->wishes()->first();

    $component
        ->call('openEditModal', $wish->id)
        ->assertSet('formTab', 'manual')
        ->set('title', 'Opdateret Bordlampe')
        ->call('saveWish')
        ->assertSet('preferredCreateTab', 'link')
        ->call('openCreateModal')
        ->assertSet('formTab', 'link');

    // Creating a new wish manually updates preferredCreateTab back to manual.
    $component
        ->call('setFormTab', 'manual')
        ->set('title', 'Manuelt ønske')
        ->call('saveWish')
        ->assertSet('preferredCreateTab', 'manual')
        ->call('openCreateModal')
        ->assertSet('formTab', 'manual');
});

test('preserves entered values when switching between tabs', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->set('title', 'Uldfrakke')
        ->set('description', 'Str. L')
        ->set('price', '1200')
        ->set('url', 'https://shop.example.dk/frakke')
        ->call('setFormTab', 'link')
        ->assertSet('linkDetailsVisible', true)
        ->assertSet('title', 'Uldfrakke')
        ->assertSet('description', 'Str. L')
        ->assertSet('price', '1200')
        ->assertSet('url', 'https://shop.example.dk/frakke');
});

test('sanitizes and escapes potentially malicious scraped titles', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    Http::fake([
        'https://shop.example.dk/xss' => Http::response(
            '<html><head><meta property="og:title" content="Høretelefoner &lt;script&gt;alert(1)&lt;/script&gt;"></head></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        ),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', 'https://shop.example.dk/xss')
        ->call('fetchProductFromUrl')
        ->assertSet('title', 'Høretelefoner alert(1)')
        ->call('saveWish')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

test('clears stale price when fetching a different URL that has no price', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    Http::fake([
        'https://shop.example.dk/product-a' => Http::response(
            '<html><head><meta property="og:title" content="Produkt A"><meta property="product:price:amount" content="999"></head></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        ),
        'https://shop.example.dk/product-b' => Http::response(
            '<html><head><meta property="og:title" content="Produkt B"></head></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        ),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', 'https://shop.example.dk/product-a')
        ->call('fetchProductFromUrl')
        ->assertSet('title', 'Produkt A')
        ->assertSet('price', '999')
        ->set('description', 'Min note')
        ->set('url', 'https://shop.example.dk/product-b')
        ->call('fetchProductFromUrl')
        ->assertSet('title', 'Produkt B')
        ->assertSet('price', null)
        ->assertSet('description', 'Min note');
});

test('resets fetched button state when URL input is edited', function () {
    Http::preventStrayRequests();
    bindFakeHostIpResolver();

    Http::fake([
        'https://www.imerco.dk/barsaet' => Http::response(
            '<html><head><meta property="og:title" content="Barsæt"><meta property="product:price:amount" content="299"></head></html>',
            200,
            ['Content-Type' => 'text/html; charset=utf-8'],
        ),
    ]);

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(WishlistManager::class)
        ->call('openCreateModal')
        ->call('setFormTab', 'link')
        ->set('url', 'https://www.imerco.dk/barsaet')
        ->call('fetchProductFromUrl')
        ->assertSet('linkFetched', true)
        ->assertSee(__('Fetched'))
        ->set('url', 'https://www.imerco.dk/andet-produkt')
        ->assertSet('linkFetched', false)
        ->assertSee(__('Fetch'));
});

test('restores remembered create tab from cookie when session is empty', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->withCookie('gavelisten_wish_create_tab', 'link')
        ->get('/wishlist');

    $response->assertOk();
    $response->assertSee(__('Fetch from link'));

    Livewire::withCookies(['gavelisten_wish_create_tab' => 'link'])
        ->test(WishlistManager::class)
        ->assertSet('preferredCreateTab', 'link')
        ->assertSet('formTab', 'link');
});

test('keeps edit form mounted and toggled via alpine when remembered create tab is link', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::withCookies(['gavelisten_wish_create_tab' => 'link'])
        ->test(WishlistManager::class)
        ->assertSet('preferredCreateTab', 'link')
        ->assertSet('formTab', 'link')
        ->assertSeeHtml('wire:key="wish-form-link"')
        ->assertSeeHtml('x-show="isLinkMode"')
        ->assertSeeHtml('wire:key="wish-form-manual"')
        ->assertSeeHtml('x-show="!isLinkMode"')
        ->assertSeeHtml('id="wish-link-title"')
        ->assertSeeHtml('id="wish-title"')
        ->assertSeeHtml('id="wish-url"')
        ->assertSeeHtml("formTab = 'manual';");
});
