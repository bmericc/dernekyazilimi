<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_example()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    /** The footer names the release running, so an admin can tell at a glance. */
    public function test_the_footer_shows_the_running_release(): void
    {
        $this->get('/login')->assertSee('v'.\App\Support\AppVersion::current());
    }
}
