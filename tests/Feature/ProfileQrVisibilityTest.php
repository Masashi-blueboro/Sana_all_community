<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileQrVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_only_the_profile_owner_can_see_the_profile_qr_code(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $url = route('profile.show', $owner->id);

        $this->actingAs($owner)
            ->get($url)
            ->assertOk()
            ->assertSee('data-profile-qr-open', false)
            ->assertSee('id="profile-qr-dialog"', false)
            ->assertSee('data-profile-qr-canvas', false);

        $this->actingAs($viewer)
            ->get($url)
            ->assertOk()
            ->assertDontSee('data-profile-qr-open', false)
            ->assertDontSee('id="profile-qr-dialog"', false)
            ->assertDontSee('data-profile-qr-canvas', false)
            ->assertSee('data-profile-share', false);
    }
}
