<?php

namespace Tests\Feature;

use Tests\TestCase;

class PasswordFieldTest extends TestCase
{
    public function test_auth_forms_include_accessible_password_toggles(): void
    {
        $this->get(route('masuk'))->assertOk()
            ->assertSee('aria-controls="password-masuk"', false)
            ->assertSee('name="password"', false);
        $this->get(route('daftar'))->assertOk()
            ->assertSee('aria-controls="password-daftar"', false)
            ->assertSee('aria-controls="password-konfirmasi"', false)
            ->assertSee('name="password_confirmation"', false);
    }
}
