<?php

namespace Tests\Feature;

use Tests\TestCase;

class RegistrationValidationTest extends TestCase
{
    public function test_registration_requires_a_gmail_address(): void
    {
        $this->from('/register')->post('/register', $this->validRegistration([
            'email' => 'player@example.com',
        ]))->assertSessionHasErrors('email');
    }

    public function test_registration_password_requires_uppercase_lowercase_and_symbol(): void
    {
        $this->from('/register')->post('/register', $this->validRegistration([
            'password' => 'lowercase1!',
            'password_confirmation' => 'lowercase1!',
        ]))->assertSessionHasErrors('password');

        $this->from('/register')->post('/register', $this->validRegistration([
            'password' => 'Uppercase1',
            'password_confirmation' => 'Uppercase1',
        ]))->assertSessionHasErrors('password');
    }

    public function test_registration_form_shows_the_email_and_password_requirements(): void
    {
        $this->from('/register')->post('/register', $this->validRegistration([
            'email' => 'player@example.com',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ]))->assertSessionHasErrors(['email', 'password']);

        $this->get('/register')
            ->assertSee('Email phải sử dụng đuôi @gmail.com.')
            ->assertSee('Mật khẩu phải có ít nhất 8 ký tự.')
            ->assertSee('Mật khẩu phải có ít nhất một chữ hoa và một chữ thường.')
            ->assertSee('Mật khẩu phải có ít nhất một ký tự đặc biệt.');
    }

    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Player Test',
            'username' => 'player_test_'.uniqid(),
            'email' => 'player_'.uniqid().'@gmail.com',
            'password' => 'StrongPass1!',
            'password_confirmation' => 'StrongPass1!',
        ], $overrides);
    }
}
