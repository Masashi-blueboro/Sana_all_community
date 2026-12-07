<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventCancellationNotificationTest extends TestCase
{
    use RefreshDatabase;

    // Create a community event when inCommunity is true; otherwise create a regular event
    private function eventWithParticipants(bool $inCommunity = true): array
    {
        $owner = User::factory()->create(['username' => 'host_user']);
        $approved = User::factory()->create();
        $pending = User::factory()->create();
        $rejected = User::factory()->create();
        $community = $owner->communitiesOwned()->create(['name' => 'Beach Club', 'description' => 'Cleanups.']);
        $event = Event::create([
            'title' => 'Beach Cleanup',
            'owner_id' => $owner->id,
            'community_id' => $inCommunity ? $community->id : null,
            'start_at' => now()->addWeek(),
            'end_at' => now()->addWeek()->addHours(2),
            'join_till' => now()->addDays(6),
        ]);
        $event->categories()->attach(Category::create(['name' => 'Outdoors'])->id);
        $event->users()->attach($approved->id, ['status' => 'approved']);
        $event->users()->attach($pending->id, ['status' => 'pending']);
        $event->users()->attach($rejected->id, ['status' => 'rejected']);

        return [$event, $owner, $approved, $pending, $rejected];
    }

    public function test_cancelling_notifies_approved_and_pending_participants_with_the_reason(): void
    {
        [$event, $owner, $approved, $pending, $rejected] = $this->eventWithParticipants();

        $this->actingAs($owner)
            ->patch(route('events.cancel', $event), ['cancel_reason' => 'Storm warning'])
            ->assertRedirect(route('events.show', $event));

        foreach ([$approved, $pending] as $user) {
            $notification = UserNotification::where('user_id', $user->id)->sole();
            $this->assertSame('event_cancelled', $notification->type);
            $this->assertSame('host_user', $notification->sender_name);
            $this->assertStringContainsString('Beach Cleanup', $notification->message);
            $this->assertStringContainsString('Storm warning', $notification->message);
            $this->assertTrue($notification->related->is($event));
        }

        // Do not notify rejected applicants or the host
        $this->assertSame(0, UserNotification::whereIn('user_id', [$rejected->id, $owner->id])->count());
    }

    public function test_community_event_notification_appears_in_the_header_community_dropdown(): void
    {
        [$event, $owner, $approved] = $this->eventWithParticipants();
        $this->actingAs($owner)->patch(route('events.cancel', $event), ['cancel_reason' => 'Storm warning']);

        $this->actingAs($approved)
            ->get(route('profile.show', $approved->id))
            ->assertOk()
            ->assertSeeInOrder(['Beach Club', 'Event cancelled', 'Beach Cleanup', 'Storm warning']);
    }

    public function test_cancelling_an_event_outside_communities_notifies_approved_and_pending_participants(): void
    {
        [$event, $owner, $approved, $pending, $rejected] = $this->eventWithParticipants(inCommunity: false);

        $this->actingAs($owner)
            ->patch(route('events.cancel', $event), ['cancel_reason' => 'Storm warning'])
            ->assertRedirect(route('events.show', $event));

        $this->assertSame('cancelled', $event->fresh()->status);
        foreach ([$approved, $pending] as $user) {
            $notification = UserNotification::where('user_id', $user->id)->sole();
            $this->assertSame('event_cancelled', $notification->type);
            $this->assertStringContainsString('Storm warning', $notification->message);
            $this->assertTrue($notification->related->is($event));
        }
        $this->assertSame(0, UserNotification::whereIn('user_id', [$rejected->id, $owner->id])->count());

        $this->actingAs($approved)
            ->get(route('notifications.index', ['type' => 'community']))
            ->assertViewHas('records', fn ($records) => ! $records->pluck('type')->contains('event_cancelled'));
    }

    public function test_standalone_event_cancellation_appears_in_the_notification_dropdown(): void
    {
        [$event, $owner, $approved] = $this->eventWithParticipants(inCommunity: false);

        $this->actingAs($owner)
            ->patch(route('events.cancel', $event), ['cancel_reason' => 'Storm warning']);

        $this->actingAs($approved)
            ->get(route('profile.show', $approved->id))
            ->assertOk()
            ->assertSeeInOrder(['Event cancelled', 'Beach Cleanup', 'Storm warning']);
    }

    public function test_no_notifications_when_the_cancel_is_refused(): void
    {
        [$event, $owner, $approved] = $this->eventWithParticipants();

        // Only the host can cancel the event
        $this->actingAs($approved)
            ->patch(route('events.cancel', $event), ['cancel_reason' => 'Not mine'])
            ->assertForbidden();

        // A cancellation reason is required
        $this->actingAs($owner)
            ->patch(route('events.cancel', $event), ['cancel_reason' => ''])
            ->assertSessionHasErrors('cancel_reason');

        $this->assertSame(0, UserNotification::count());
        $this->assertNotSame('cancelled', $event->fresh()->status);
    }

    public function test_cancelling_twice_does_not_send_duplicate_notifications(): void
    {
        [$event, $owner] = $this->eventWithParticipants();

        $this->actingAs($owner)->patch(route('events.cancel', $event), ['cancel_reason' => 'Storm warning']);
        $this->actingAs($owner)->patch(route('events.cancel', $event), ['cancel_reason' => 'Again']);

        $this->assertSame(2, UserNotification::count());
    }

    public function test_opening_the_notification_marks_it_read_and_shows_the_event(): void
    {
        [$event, $owner, $approved] = $this->eventWithParticipants();
        $this->actingAs($owner)->patch(route('events.cancel', $event), ['cancel_reason' => 'Storm warning']);
        $notification = UserNotification::where('user_id', $approved->id)->sole();

        $this->actingAs($approved)
            ->get(route('notifications.show', $notification))
            ->assertRedirect(route('events.show', $event->id));

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($approved)
            ->get(route('events.show', $event->id))
            ->assertOk()
            ->assertSee('This event has been cancelled.')
            ->assertSee('Storm warning');
    }
}
