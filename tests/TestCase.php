<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function asVerifiedAdmin(\App\Models\User $admin): static
    {
        return $this->actingAs($admin)->withSession(['admin_verified_id' => $admin->id]);
    }
}
