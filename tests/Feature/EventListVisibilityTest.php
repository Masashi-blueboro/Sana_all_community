<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventListVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function event(User $owner, string $title, array $attributes = []): Event
    {
        return Event::create(array_merge([
            'owner_id' => $owner->id,
            'title' => $title,
            'description' => 'Come along.',
            'status' => 'published',
            'visibility' => 'public',
            'start_at' => now()->addDays(3),
            'join_till' => now()->addDays(2),
            'end_at' => now()->addDays(3)->addHour(),
        ], $attributes));
    }

    private function seedEvents(User $host): void
    {
        $this->event($host, 'Open Picnic');
        $this->event($host, 'Draft Picnic', ['status' => 'draft']);
        $this->event($host, 'Private Picnic', ['visibility' => 'private']);
        $this->event($host, 'Cancelled Picnic', ['status' => 'cancelled']);
    }

    public function test_others_only_see_published_public_events(): void
    {
        $host = User::factory()->create();
        $this->seedEvents($host);

        // Guests and other users see only published events
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Open Picnic')
            ->assertDontSee('Draft Picnic')
            ->assertDontSee('Private Picnic')
            ->assertDontSee('Cancelled Picnic');

        $this->actingAs(User::factory()->create())
            ->get(route('events.index'))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->pluck('title')->all() === ['Open Picnic']);
    }

    public function test_hosts_still_see_all_their_own_events(): void
    {
        $host = User::factory()->create();
        $this->seedEvents($host);

        // Show the current user's drafts, private events, and cancelled events (cancelled events are visible only to their host)
        $this->actingAs($host)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('Open Picnic')
            ->assertSee('Draft Picnic')
            ->assertSee('Private Picnic')
            ->assertSee('Cancelled Picnic');

        // The My Event filter shows all of the current user's events, including cancelled ones
        $this->get(route('events.index', ['my_event' => 1]))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->count() === 4);
    }

    public function test_old_bookmark_and_joined_addresses_go_to_the_working_pages(): void
    {
        // Redirect the old list URL to the current list page without an error
        $this->actingAs(User::factory()->create());
        $this->get('/bookmarks')->assertRedirect(route('events.index', ['bookmark' => 1]));
        $this->get('/communities/joined')->assertRedirect(route('community.index', ['filter' => 'joined']));
    }
}
