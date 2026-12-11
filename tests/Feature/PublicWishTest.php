<?php

use App\Livewire\PublicWish;
use App\Models\User;
use App\Models\Wish;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('public wishlist renders wish title as a link to the single wish page', function () {
    $user = User::factory()->create(['name' => 'Nikolaj']);
    $wishlist = Wishlist::factory()->for($user)->create([
        'title' => 'Mine juleønsker',
        'share_token' => 'linktesttoken',
    ]);

    $wish = Wish::factory()->for($wishlist)->create([
        'title' => 'Lego Star Wars Millennium Falcon',
    ]);

    $wishUrl = route('wishlist.public.wish', [
        'share_token' => $wishlist->share_token,
        'wish' => $wish,
    ]);

    $response = $this->get(route('wishlist.public', $wishlist->share_token));

    $response->assertStatus(200);
    $response->assertSee('href="'.$wishUrl.'"', false);
    $response->assertSee('Lego Star Wars Millennium Falcon');
});

test('guest can view a single public wish page with only that wish', function () {
    $user = User::factory()->create([
        'name' => 'Nikolaj',
    ]);
    $wishlist = Wishlist::factory()->for($user)->create([
        'title' => 'Mine juleønsker',
        'share_token' => 'singlewish123',
    ]);

    $wish = Wish::factory()->for($wishlist)->create([
        'title' => 'Lego Star Wars Millennium Falcon',
        'description' => 'Collector edition set 75192',
        'price' => 6499.00,
        'url' => 'https://example.com/lego-falcon',
    ]);

    $otherWish = Wish::factory()->for($wishlist)->create([
        'title' => 'Another Secret Wish',
        'description' => 'Should not appear on single wish page',
    ]);

    $response = $this->get(route('wishlist.public.wish', [
        'share_token' => $wishlist->share_token,
        'wish' => $wish,
    ]));

    $response->assertStatus(200);
    $response->assertSee('<title>Lego Star Wars Millennium Falcon / Mine juleønsker / Nikolaj / Gavelisten</title>', false);
    $response->assertSee('<span class="truncate">Nikolaj: Mine juleønsker</span>', false);
    $response->assertSee('href="'.route('wishlist.public', $wishlist->share_token).'"', false);
    $response->assertDontSee('<p class="text-sm font-medium text-neutral-500 dark:text-neutral-400">', false);
    $response->assertSee('Lego Star Wars Millennium Falcon');
    $response->assertSee('Collector edition set 75192');
    $response->assertSee('6.499 kr');
    $response->assertSee('https://example.com/lego-falcon');
    $response->assertSee('example.com');
    $response->assertSee('target="_blank"', false);
    $response->assertSee('rel="noopener"', false);
    $response->assertDontSee($otherWish->title);
    $response->assertDontSee($otherWish->description);
});

test('single public wish without price, description, or url renders gracefully', function () {
    $user = User::factory()->create(['name' => 'Alice']);
    $wishlist = Wishlist::factory()->for($user)->create([
        'share_token' => 'minimalwish12',
    ]);

    $wish = Wish::factory()->for($wishlist)->create([
        'title' => 'Cozy Warm Socks',
        'description' => null,
        'price' => null,
        'url' => null,
    ]);

    $response = $this->get(route('wishlist.public.wish', [
        'share_token' => $wishlist->share_token,
        'wish' => $wish,
    ]));

    $response->assertStatus(200);
    $response->assertSee('Cozy Warm Socks');
    $response->assertDontSee(' kr');
    $response->assertDontSee(__('See Product'));
});

test('returns 404 when share token does not exist for single wish', function () {
    $wish = Wish::factory()->create();

    $response = $this->get("/w/nonexistenttoken/{$wish->id}");

    $response->assertStatus(404);
});

test('returns 404 when wish does not exist', function () {
    $wishlist = Wishlist::factory()->create([
        'share_token' => 'missingwish12',
    ]);

    $response = $this->get('/w/missingwish12/999999');

    $response->assertStatus(404);
});

test('returns 404 when wish belongs to a different wishlist', function () {
    $wishlist = Wishlist::factory()->create([
        'share_token' => 'firstlist1234',
    ]);
    $otherWishlist = Wishlist::factory()->create([
        'share_token' => 'secondlist123',
    ]);
    $otherWish = Wish::factory()->for($otherWishlist)->create([
        'title' => 'Private Wish On Other List',
    ]);

    $response = $this->get("/w/firstlist1234/{$otherWish->id}");

    $response->assertStatus(404);
});

test('returns 404 when wish route parameter is not numeric', function () {
    Wishlist::factory()->create([
        'share_token' => 'numcheck12345',
    ]);

    $response = $this->get('/w/numcheck12345/not-a-number');

    $response->assertStatus(404);
});

test('authenticated user can view a single public wish page', function () {
    $owner = User::factory()->create(['name' => 'Owner']);
    $viewer = User::factory()->create(['name' => 'Viewer']);
    $wishlist = Wishlist::factory()->for($owner)->create([
        'title' => 'Owner Wishlist',
        'share_token' => 'authsingle123',
    ]);
    $wish = Wish::factory()->for($wishlist)->create([
        'title' => 'Espresso Machine',
    ]);

    $response = $this->actingAs($viewer)->get(route('wishlist.public.wish', [
        'share_token' => $wishlist->share_token,
        'wish' => $wish,
    ]));

    $response->assertStatus(200);
    $response->assertSee('Espresso Machine');
    $response->assertSee('Owner Wishlist');
});

test('single public wish does not display phone number when owner has phone only', function () {
    $userWithPhone = User::factory()->phoneOnly()->create([
        'name' => null,
        'phone' => '+4520231120',
    ]);
    $wishlist = Wishlist::factory()->for($userWithPhone)->create([
        'title' => 'Min ønskeliste',
        'share_token' => 'phonewish1234',
    ]);
    $wish = Wish::factory()->for($wishlist)->create([
        'title' => 'Headphones',
    ]);

    $response = $this->get(route('wishlist.public.wish', [
        'share_token' => $wishlist->share_token,
        'wish' => $wish,
    ]));

    $response->assertStatus(200);
    $response->assertSee('<span class="truncate">Min ønskeliste</span>', false);
    $response->assertDontSee(': Min ønskeliste');
    $response->assertSee('Headphones');
    $response->assertDontSee('+4520231120');
    $response->assertDontSee('20231120');
});

test('livewire public wish component mounts and renders properly', function () {
    $user = User::factory()->create(['name' => 'Christer']);
    $wishlist = Wishlist::factory()->for($user)->create([
        'title' => 'Christmas 2026',
        'share_token' => 'livewirewish1',
    ]);
    $wish = Wish::factory()->for($wishlist)->create([
        'title' => 'Espresso Machine',
        'price' => 4500.00,
        'url' => 'https://example.com/espresso',
    ]);

    Livewire::test(PublicWish::class, ['share_token' => 'livewirewish1', 'wish' => $wish->id])
        ->assertStatus(200)
        ->assertSee('Christer: Christmas 2026')
        ->assertSee('Espresso Machine')
        ->assertSee('4.500 kr');
});
