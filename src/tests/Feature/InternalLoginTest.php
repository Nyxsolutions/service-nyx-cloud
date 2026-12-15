<?php

namespace Tests\Feature;

use Tests\TestCase;

class InternalLoginTest extends TestCase
{
    public function test_login_protects_pages_and_mutations_when_configured(): void
    {
        config(['internal_access.password_hash' => password_hash('test-password-123', PASSWORD_DEFAULT)]);

        $this->get(route('clients.index'))->assertRedirect(route('login'));
        $this->post(route('hosting.sync'))->assertRedirect(route('login'));
        $this->post(route('login.store'), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->assertFalse(session()->has('internal_authenticated'));

        $this->post(route('login.store'), ['password' => 'test-password-123'])->assertRedirect(route('clients.index'));
        $this->assertTrue(session('internal_authenticated'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertFalse(session()->has('internal_authenticated'));
        $this->get(route('clients.index'))->assertRedirect(route('login'));
    }

    public function test_login_rejects_password_without_a_configured_hash(): void
    {
        config(['internal_access.password_hash' => null]);
        $this->post(route('login.store'), ['password' => 'anything'])->assertSessionHasErrors('password');
        $this->assertFalse(session()->has('internal_authenticated'));
    }
}
