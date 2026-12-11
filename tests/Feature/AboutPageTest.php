<?php

use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guest can view the about page with preview and login links', function () {
    app()->setLocale('da');

    $response = $this->get(route('about'));

    $response->assertOk()
        ->assertSee('<title>Sådan virker det / Gavelisten</title>', false)
        ->assertSee('Del din gaveliste — dine venner behøver ikke en profil.')
        ->assertSee('Sofies gaveliste')
        ->assertSee('Espressotamper 58 mm')
        ->assertSee('href="'.route('login').'"', false)
        ->assertDontSee('href="'.route('wishlist').'"', false);
});

test('authenticated user visiting the about page sees wishlist links instead of login links', function () {
    app()->setLocale('da');
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('about'));

    $response->assertOk()
        ->assertSee('href="'.route('wishlist').'"', false)
        ->assertSee('Gå til min gaveliste')
        ->assertDontSee('href="'.route('login').'"', false);
});

test('guest visiting the home page sees tagline and link to the about page', function () {
    app()->setLocale('da');

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertSee('Enkle gavelister du kan dele med hvem som helst.')
        ->assertSee('Ny her? Se hvordan Gavelisten virker')
        ->assertSee('href="'.route('about').'"', false);
});

test('public wishlist footer links to the about page', function () {
    app()->setLocale('da');
    $wishlist = Wishlist::factory()->for(User::factory())->create([
        'share_token' => 'aboutfooter1',
    ]);

    $response = $this->get(route('wishlist.public', ['share_token' => $wishlist->share_token]));

    $response->assertOk()
        ->assertSee('Sådan virker det')
        ->assertSee('href="'.route('about').'"', false);
});
