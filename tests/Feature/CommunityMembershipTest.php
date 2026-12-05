<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityMembershipTest extends TestCase
{
    use RefreshDatabase;

    private function community(string $visibility = 'public'): array
    {
        $owner = User::factory()->create();
        $community = $owner->communitiesOwned()->create([
            'name' => 'Join Club',
            'description' => 'Join us.',
            'visibility' => $visibility,
        ]);

        return [$community, $owner];
    }

    private function membershipStatus(Community $community, User $user): ?string
    {
        return $community->memberships()->where('user_id', $user->id)->value('status');
    }

    public function test_user_joins_public_community_immediately_and_can_chat(): void
    {
        [$community] = $this->community('public');
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('community.join', $community->id))
            ->assertRedirect(route('community.show', $community->id));

        $this->assertSame('approved', $this->membershipStatus($community, $user));
        $this->actingAs($user)
            ->postJson(route('community.chat.store', $community->id), ['message' => 'Hi!'])
            ->assertCreated();
    }

    public function test_approval_community_creates_pending_request_that_owner_can_approve(): void
    {
        [$community, $owner] = $this->community('approval');
        $user = User::factory()->create(['name' => 'Waiting Person']);

        $this->actingAs($user)->post(route('community.join', $community->id));
        $this->assertSame('pending', $this->membershipStatus($community, $user));

        $this->actingAs($user)
            ->get(route('community.show', $community->id))
            ->assertSee('Request pending');

        $this->actingAs($owner)
            ->get(route('community.show', $community->id))
            ->assertSee('Join requests')
            // The navbar's community notification shows "Join request from {username}" with the sender's name
            ->assertSee('Join request from')
            ->assertSee(route('community.members.approve', [$community->id, $user->id]), false);

        $this->actingAs($owner)
            ->patch(route('community.members.approve', [$community->id, $user->id]))
            ->assertRedirect(route('community.show', $community->id) . '#members');

        $this->assertSame('approved', $this->membershipStatus($community, $user));
        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => 'community_join_approved',
            'title' => 'Community join request approved',
            'related_id' => $community->id,
        ]);

        // The approval result appears in the navbar's community notifications
        $this->actingAs($user)
            ->get(route('community.show', $community->id))
            ->assertSee('Your join request was approved');
    }

    public function test_owner_can_decline_request_and_remove_member(): void
    {
        [$community, $owner] = $this->community('approval');
        $pending = User::factory()->create();
        $member = User::factory()->create();
        $community->members()->attach($pending->id, ['role' => 'member', 'status' => 'pending']);
        $community->members()->attach($member->id, ['role' => 'member', 'status' => 'approved', 'joined_at' => now()]);

        $this->actingAs($owner)->delete(route('community.members.remove', [$community->id, $pending->id]));
        $this->actingAs($owner)->delete(route('community.members.remove', [$community->id, $member->id]));

        $this->assertNull($this->membershipStatus($community, $pending));
        $this->assertNull($this->membershipStatus($community, $member));
    }

    public function test_non_owner_cannot_approve_or_remove(): void
    {
        [$community] = $this->community('approval');
        $pending = User::factory()->create();
        $stranger = User::factory()->create();
        $community->members()->attach($pending->id, ['role' => 'member', 'status' => 'pending']);

        $this->actingAs($stranger)
            ->patch(route('community.members.approve', [$community->id, $pending->id]))
            ->assertForbidden();
        $this->actingAs($stranger)
            ->delete(route('community.members.remove', [$community->id, $pending->id]))
            ->assertForbidden();

        $this->assertSame('pending', $this->membershipStatus($community, $pending));
    }

    public function test_private_community_cannot_be_joined(): void
    {
        [$community] = $this->community('private');
        $user = User::factory()->create();

        // Users who were not invited cannot access the invite-only community page
        $this->actingAs($user)
            ->get(route('community.show', $community->id))
            ->assertNotFound();

        $this->actingAs($user)
            ->post(route('community.join', $community->id))
            ->assertForbidden();

        $this->assertNull($this->membershipStatus($community, $user));
    }

    public function test_member_can_leave(): void
    {
        [$community] = $this->community('public');
        $user = User::factory()->create();
        $community->members()->attach($user->id, ['role' => 'member', 'status' => 'approved', 'joined_at' => now()]);

        $this->actingAs($user)
            ->get(route('community.show', $community->id))
            ->assertSee('Joined')
            ->assertSee(route('community.leave', $community->id), false);

        $this->actingAs($user)->delete(route('community.leave', $community->id));

        $this->assertNull($this->membershipStatus($community, $user));
    }

    public function test_teachers_and_students_cannot_join_or_chat_in_the_same_community(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $teacherCommunity = $teacher->communitiesOwned()->create([
            'name' => 'Teacher Club',
            'description' => 'For teachers.',
            'visibility' => 'public',
        ]);

        $this->actingAs($student)
            ->post(route('community.join', $teacherCommunity->id))
            ->assertForbidden();
        $this->assertNull($this->membershipStatus($teacherCommunity, $student));

        $teacherCommunity->members()->attach($student->id, [
            'role' => 'member',
            'status' => 'approved',
            'joined_at' => now(),
        ]);
        $this->postJson(route('community.chat.store', $teacherCommunity->id), ['message' => 'Hello'])
            ->assertForbidden();

        $studentCommunity = $student->communitiesOwned()->create([
            'name' => 'Student Club',
            'description' => 'For students.',
            'visibility' => 'public',
        ]);
        $this->actingAs($teacher)
            ->post(route('community.join', $studentCommunity->id))
            ->assertForbidden();
        $this->assertNull($this->membershipStatus($studentCommunity, $teacher));
    }

    public function test_removing_a_cross_role_pending_request_does_not_notify_the_requester(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = User::factory()->create(['role' => 'student']);
        $community = $teacher->communitiesOwned()->create([
            'name' => 'Teacher Club',
            'description' => 'For teachers.',
            'visibility' => 'approval',
        ]);
        $community->members()->attach($student->id, [
            'role' => 'member',
            'status' => 'pending',
        ]);

        $this->actingAs($teacher)
            ->delete(route('community.members.remove', [$community->id, $student->id]))
            ->assertRedirect();

        $this->assertNull($this->membershipStatus($community, $student));
        $this->assertDatabaseMissing('notifications', [
            'user_id' => $student->id,
            'type' => 'community_join_declined',
        ]);
    }
}
