<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeedingTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_is_skipped_in_production_even_with_force(): void
    {
        $this->app->instance('env', 'production');

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('miners', 0);
    }

    public function test_demo_seed_is_available_in_the_local_environment(): void
    {
        $this->app->instance('env', 'local');

        $this->artisan('db:seed')->assertSuccessful();

        $this->assertDatabaseHas('users', ['email' => 'demo@example.com']);
        $this->assertDatabaseCount('miners', 3);
    }
}
