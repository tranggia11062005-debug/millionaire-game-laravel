<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    public function test_guest_can_open_both_password_recovery_pages(): void
    {
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Quên mật khẩu?');

        $this->get('/reset-password/sample-token?email=player@example.com')
            ->assertOk()
            ->assertSee('Đặt lại mật khẩu');
    }

    public function test_unknown_email_gets_a_generic_recovery_confirmation(): void
    {
        Password::shouldReceive('sendResetLink')
            ->once()
            ->with(['email' => 'unknown@example.com'])
            ->andReturn(Password::INVALID_USER);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'unknown@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('success', 'Nếu email tồn tại trong hệ thống, bạn sẽ nhận được hướng dẫn khôi phục.');
    }
}
