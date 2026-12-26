<?php

namespace Tests\Feature;

use Tests\TestCase;

class RankingsAccessTest extends TestCase
{
    public function test_guest_is_redirected_to_login_to_view_rankings(): void
    {
        $this->get('/rankings')->assertRedirect('/login');
    }
}
