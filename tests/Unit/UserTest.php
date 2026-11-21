<?php

namespace Tests\Unit;

use App\Models\User;
use Tests\TestCase;

class UserTest extends TestCase
{
    public function test_pimpinan_role_returns_true_for_is_pimpinan(): void
    {
        $user = new User(['role' => 'pimpinan']);

        $this->assertTrue($user->isPimpinan());
    }

    public function test_admin_role_returns_false_for_is_pimpinan(): void
    {
        $user = new User(['role' => 'admin']);

        $this->assertFalse($user->isPimpinan());
    }
}
