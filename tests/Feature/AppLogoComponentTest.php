<?php

use Illuminate\Support\Facades\Vite;

test('gift icon component renders svg with default and custom classes', function () {
    $defaultView = $this->blade('<x-icons.gift />');
    $defaultView->assertSee('viewBox="0 0 24 24"', false)
        ->assertSee('stroke-width="1.5"', false)
        ->assertSee('w-6 h-6', false);

    $customView = $this->blade('<x-icons.gift class="w-10 h-10 text-red-500" />');
    $customView->assertSee('w-10 h-10', false)
        ->assertSee('text-red-500', false);
});

test('app logo component renders with default large size, dark mode source, and link', function () {
    $hotFile = null;

    if (! file_exists(public_path('build/manifest.json')) && ! file_exists(public_path('hot'))) {
        $hotFile = tempnam(sys_get_temp_dir(), 'vite-hot-');
        file_put_contents($hotFile, 'http://localhost:5173');
        Vite::useHotFile($hotFile);
    }

    try {
        $view = $this->blade('<x-app-logo />');

        $view->assertSee('href="'.route('home').'"', false)
            ->assertSee('<picture', false)
            ->assertSee('media="(prefers-color-scheme: dark)"', false)
            ->assertSee('gavelisten_logo', false)
            ->assertSee('gavelisten_logo_dark', false)
            ->assertSee('width="640"', false)
            ->assertSee('height="179"', false)
            ->assertSee('h-14 sm:h-16', false)
            ->assertSee('alt="Gavelisten"', false);
    } finally {
        if ($hotFile !== null) {
            Vite::useHotFile(public_path('hot'));
            @unlink($hotFile);
        }
    }
});

test('app logo component renders with small size for navbar', function () {
    $view = $this->blade('<x-app-logo size="sm" />');

    $view->assertSee('href="'.route('home').'"', false)
        ->assertSee('h-9 sm:h-10', false)
        ->assertSee('alt="Gavelisten"', false);
});

test('app logo component renders unlinked when linked is false', function () {
    $view = $this->blade('<x-app-logo :linked="false" />');

    $view->assertDontSee('<a', false)
        ->assertSee('alt="Gavelisten"', false);
});

test('app layout includes favicon and apple touch icon links', function () {
    $view = $this->blade('@component("layouts.app") Content @endcomponent');

    $view->assertSee('rel="icon" href="'.asset('favicon.ico').'"', false)
        ->assertSee('href="'.asset('favicon-32x32.png').'"', false)
        ->assertSee('href="'.asset('favicon-16x16.png').'"', false)
        ->assertSee('rel="apple-touch-icon" sizes="180x180" href="'.asset('apple-touch-icon.png').'"', false);

    expect(public_path('favicon.ico'))->toBeFile()
        ->and(filesize(public_path('favicon.ico')))->toBeGreaterThan(0)
        ->and(public_path('favicon-32x32.png'))->toBeFile()
        ->and(public_path('favicon-16x16.png'))->toBeFile()
        ->and(public_path('apple-touch-icon.png'))->toBeFile();
});
