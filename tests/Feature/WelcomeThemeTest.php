<?php

use App\Models\User;

test('the christmas theme is shown with and without a session', function () {
    config(['welcome.theme' => 'navidad']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-test="welcome-navidad"', escape: false)
        ->assertSee(route('login'), escape: false);

    $this->actingAs(User::factory()->create(['name' => 'María Pérez']))
        ->get(route('welcome.user'))
        ->assertOk()
        ->assertSee('data-test="welcome-navidad"', escape: false)
        ->assertSee('María Pérez')
        ->assertSee(route('dashboard'), escape: false);
});

test('the original animation comes back by changing the theme', function (string $theme) {
    config(['welcome.theme' => $theme]);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('id="particulas"', escape: false)
        ->assertDontSee('welcome-navidad');

    $this->actingAs(User::factory()->create())
        ->get(route('welcome.user'))
        ->assertOk()
        ->assertSee('id="particulas"', escape: false)
        ->assertDontSee('welcome-navidad');
})->with([
    'original' => 'original',
    'a theme that does not exist' => 'no-existe',
]);

test('the images of the christmas theme are published', function (string $image) {
    expect(public_path('images/bienvenida/navidad/'.$image))->toBeFile();
})->with(['santa.webp', 'gorro.png', 'regalos-atras.webp', 'regalos-plata.webp', 'regalos-dorado.webp', 'regalos-blanco.webp']);
