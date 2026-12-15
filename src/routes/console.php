<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('internal:password-hash', function () {
    $password = $this->secret('Password interna (almeno 12 caratteri)');
    $confirmation = $this->secret('Ripeti la password');

    if (! is_string($password) || strlen($password) < 12 || $password !== $confirmation) {
        $this->error('Password troppo corta o conferma non corrispondente.');

        return 1;
    }

    $this->line(password_hash($password, PASSWORD_DEFAULT));

    return 0;
})->purpose('Genera un hash per il login interno');
