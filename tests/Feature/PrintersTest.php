<?php

use App\Models\User;
use App\Services\QzSigner;

/**
 * Creates a signing certificate if this machine has none. Returns true when the test has to delete it afterwards.
 */
function temporaryQzCertificate(): bool
{
    if (app(QzSigner::class)->isConfigured()) {
        return false;
    }

    $files = app(QzSigner::class)->generate('Pruebas');
    @mkdir(QzSigner::directory(), 0700, true);
    file_put_contents(QzSigner::certificatePath(), $files['certificate']);
    file_put_contents(QzSigner::privateKeyPath(), $files['private_key']);

    return true;
}

function removeQzCertificate(bool $created): void
{
    if ($created) {
        @unlink(QzSigner::certificatePath());
        @unlink(QzSigner::privateKeyPath());
    }
}

it('shows the printers page to every signed-in role', function (string $state) {
    $this->actingAs(User::factory()->{$state}()->create())
        ->get(route('printers'))
        ->assertOk()
        ->assertSee('Impresoras')
        ->assertSee('data-test="printers-page"', false)
        ->assertSee(asset('js/ticket-printer.js'), false);
})->with(['superAdmin', 'admin', 'warehouse']);

it('requires signing in to open the printers page', function () {
    $this->get(route('printers'))->assertRedirect(route('login'));
});

it('falls back to the browser dialog while no printer is saved', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('printers'))
        ->assertSee('window.ticketPrinter?.get()', false)
        ->assertSee('printWithBrowser', false);
});

it('signs QZ Tray requests with a key that matches the published certificate', function () {
    $created = temporaryQzCertificate();

    try {
        $user = User::factory()->warehouse()->create();

        $certificate = $this->actingAs($user)->get(route('qz.certificate'))->assertOk()->getContent();
        $signature = $this->actingAs($user)->post(route('qz.sign'), ['request' => 'texto-a-firmar'])->assertOk()->getContent();

        expect(openssl_verify('texto-a-firmar', base64_decode($signature), $certificate, OPENSSL_ALGO_SHA512))->toBe(1);
    } finally {
        removeQzCertificate($created);
    }
});

it('does not sign for guests or invalid requests', function () {
    $this->post(route('qz.sign'), ['request' => 'x'])->assertRedirect(route('login'));
    $this->get(route('qz.certificate'))->assertRedirect(route('login'));

    // Without a certificate the route answers 404 before validating anything.
    $created = temporaryQzCertificate();

    try {
        $this->actingAs(User::factory()->warehouse()->create())
            ->post(route('qz.sign'), [])
            ->assertSessionHasErrors('request');
    } finally {
        removeQzCertificate($created);
    }
});

it('includes the print status dialog with the success and troubleshooting messages', function () {
    $this->actingAs(User::factory()->warehouse()->create())
        ->get(route('printers'))
        ->assertSee('data-test="print-status"', false)
        ->assertSee('Imprimiendo ticket', false)
        ->assertSee('Ticket impreso correctamente', false)
        ->assertSee('misma red', false)
        ->assertSee('QZ Tray', false);
});
