<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoadingScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_have_the_loading_screen(): void
    {
        foreach (['/', route('login'), route('visitors.create')] as $url) {
            $this->get($url)->assertOk()->assertSee('id="loading-screen"', false);
        }
    }

    public function test_member_pages_have_the_loading_screen(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="loading-screen"', false);
    }
}
