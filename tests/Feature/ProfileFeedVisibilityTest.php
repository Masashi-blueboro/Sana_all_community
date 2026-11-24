<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileFeedVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_hides_private_community_events_until_the_viewer_is_invited(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $community = $owner->communitiesOwned()->create(['name' => 'Private club', 'visibility' => 'private']);
        $attributes = ['owner_id' => $owner->id, 'status' => 'published', 'visibility' => 'public',
            'start_at' => now()->addDay(), 'end_at' => now()->addDays(2), 'join_till' => now()];
        $private = Event::create($attributes + ['community_id' => $community->id, 'title' => 'Private club event']);
        $public = Event::create($attributes + ['title' => 'Public event']);
        $viewer->following()->attach($owner->id, ['created_at' => now()]);
        $url = route('profile.show', ['id' => $viewer->id, 'tab' => 'feed']);

        $this->actingAs($viewer)->get($url)->assertOk()->assertDontSee('Private club event')
            ->assertViewHas('followingEvents', fn ($events) => $events->modelKeys() === [$public->id]);

        $community->memberships()->create(['user_id' => $viewer->id, 'status' => 'invited', 'role' => 'member']);
        $this->get($url)->assertOk()->assertSee('Private club event')
            ->assertViewHas('followingEvents', fn ($events) => $events->contains('id', $private->id));
    }
}
