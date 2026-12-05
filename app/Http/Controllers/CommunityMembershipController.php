<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Join or leave communities, approve join requests, and invite members as the owner
class CommunityMembershipController extends Controller
{
    /**
     * Invite a member by username as the owner (they join after accepting the invitation)
     */
    public function invite(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === $request->user()->id, 403);

        $validated = $request->validateWithBag('invite', [
            'username' => 'required|string|max:255',
        ]);
        // Keep the input after errors only; clear it after success
        $fail = fn (string $message) => redirect()->to(route('community.show', $community->id) . '#members')
            ->withInput()
            ->withErrors(['username' => $message], 'invite');

        $invitee = User::where('username', ltrim(trim($validated['username']), '@'))->first();
        if (! $invitee) {
            return $fail('No user found with that username.');
        }
        if ($invitee->id === $community->owner_id) {
            return $fail('You are already the organizer of this community.');
        }
        if (! $request->user()->canInteractWith($invitee) || ! $community->canInteractWithMembers($invitee)) {
            return $fail(__('Interactions between teachers and students are disabled.'));
        }

        $membership = $community->memberships()->firstOrNew(['user_id' => $invitee->id]);
        if ($membership->exists && $membership->status === 'approved') {
            return $fail("{$invitee->username} is already a member.");
        }
        if ($membership->exists && $membership->status === 'invited') {
            return $fail("{$invitee->username} has already been invited.");
        }

        if ($membership->exists) {
            // Immediately approve someone who has a pending join request if they are invited
            $membership->update(['status' => 'approved', 'joined_at' => now()]);
            $this->notifyRequestResult($community, $invitee, $request->user(), true);
        } else {
            $membership->fill(['role' => 'member', 'status' => 'invited', 'joined_at' => null])->save();
            $owner = $request->user();
            UserNotification::create([
                'user_id' => $invitee->id,
                'sender_name' => $owner->username ?: 'Unknown user',
                'type' => 'community_invite',
                'title' => 'Community invitation',
                'message' => ($owner->username ?: 'Unknown user') . " invited you to join '{$community->name}'.",
                'related_type' => Community::class,
                'related_id' => $community->id,
            ]);
        }

        return redirect()->to(route('community.show', $community->id) . '#members');
    }

    /**
     * Accept an invitation and join
     */
    public function accept(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $userId = $request->user()->id;

        $invitation = $community->memberships()
            ->where('user_id', $userId)
            ->where('status', 'invited')
            ->firstOrFail();
        abort_unless(
            $community->canInteractWithMembers($request->user()),
            403,
            __('Interactions between teachers and students are disabled.')
        );
        $invitation->update(['status' => 'approved', 'joined_at' => now()]);
        $this->markInvitationRead($community, $userId);

        return redirect()->route('community.show', $community->id);
    }

    // Notify the requester of the approval or rejection and clear remaining request notifications for the owner and moderators
    private function notifyRequestResult(Community $community, User $requester, User $owner, bool $approved): void
    {
        UserNotification::create([
            'user_id' => $requester->id,
            'sender_name' => $owner->username ?: 'Unknown user',
            'type' => $approved ? 'community_join_approved' : 'community_join_declined',
            'title' => $approved ? 'Community join request approved' : 'Community join request declined',
            'message' => $approved
                ? "Your request to join '{$community->name}' was approved."
                : "Your request to join '{$community->name}' was declined.",
            'related_type' => Community::class,
            'related_id' => $community->id,
        ]);

        UserNotification::query()
            ->whereIn('user_id', $community->managerIds())
            ->where('type', 'community_join_request')
            ->where('related_id', $community->id)
            ->where('sender_name', $requester->username ?: 'Unknown user')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    // Mark the invitation notification as read so it disappears from the community notifications in the navbar
    private function markInvitationRead(Community $community, int $userId): void
    {
        UserNotification::query()
            ->where('user_id', $userId)
            ->where('type', 'community_invite')
            ->where('related_id', $community->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Join (public: join immediately; approval: request pending; private: joining is not allowed)
     */
    public function join(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $user = $request->user();
        abort_if($community->owner_id === $user->id, 403);
        abort_if($community->visibility === 'private', 403, 'This community is invite only.');
        abort_unless(
            $community->canInteractWithMembers($user),
            403,
            __('Interactions between teachers and students are disabled.')
        );

        $membership = $community->memberships()->firstOrNew(['user_id' => $user->id]);
        if ($membership->exists) {
            return redirect()->route('community.show', $community->id);
        }

        $approved = $community->visibility === 'public';
        $membership->fill([
            'role' => 'member',
            'status' => $approved ? 'approved' : 'pending',
            'joined_at' => $approved ? now() : null,
        ])->save();

        // Notify all owners and moderators about a join request (any one of them can approve or reject it)
        foreach ($approved ? [] : $community->managerIds() as $managerId) {
            UserNotification::create([
                'user_id' => $managerId,
                'sender_name' => $user->username ?: 'Unknown user',
                'type' => 'community_join_request',
                'title' => 'Community join request',
                'message' => ($user->username ?: 'Unknown user')." requested to join '{$community->name}'.",
                'related_type' => Community::class,
                'related_id' => $community->id,
            ]);
        }

        return redirect()->route('community.show', $community->id);
    }

    /**
     * Leave (also cancels a pending request or declines an invitation)
     */
    public function leave(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $community->memberships()->where('user_id', $request->user()->id)->delete();
        $this->markInvitationRead($community, $request->user()->id);

        // After leaving an invite-only community or declining its invitation, return to the list because access is no longer available
        if (! $community->isVisibleTo($request->user())) {
            return redirect()->route('community.index');
        }

        return redirect()->route('community.show', $community->id);
    }

    /**
     * Approve a join request as the owner or a moderator
     */
    public function approve(Request $request, $id, $userId)
    {
        $community = Community::findOrFail($id);
        abort_unless($community->canManage($request->user()), 403);

        $membership = $community->memberships()
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->firstOrFail();
        $member = $membership->user;
        abort_unless(
            $request->user()->canInteractWith($member)
                && $community->canInteractWithMembers($member),
            403,
            __('Interactions between teachers and students are disabled.')
        );
        $membership->update(['status' => 'approved', 'joined_at' => now()]);
        // Notify the requester of approval and clear the owner's request notifications (including duplicate notifications added on main)
        $this->notifyRequestResult($community, $membership->user, $request->user(), true);

        return redirect()->to(route('community.show', $community->id) . '#members');
    }

    /**
     * Reject a join request (owner or moderator), revoke an invitation, or remove a member (owner only)
     */
    public function remove(Request $request, $id, $userId)
    {
        $community = Community::findOrFail($id);
        $membership = $community->memberships()->where('user_id', $userId)->firstOrFail();
        abort_unless($membership->status === 'pending'
            ? $community->canManage($request->user())
            : $community->owner_id === $request->user()->id, 403);
        $membership->delete();
        // Notify the requester when their join request is rejected
        if ($membership->status === 'pending' && $request->user()->canInteractWith($membership->user)) {
            $this->notifyRequestResult($community, $membership->user, $request->user(), false);
        }
        // Remove any remaining invitation notifications for the invitee when the invitation is revoked
        $this->markInvitationRead($community, (int) $userId);

        return redirect()->to(route('community.show', $community->id) . '#members');
    }

    /**
     * Promote an approved member to moderator or remove moderator status (owner only)
     */
    public function updateRole(Request $request, $id, $userId)
    {
        $community = Community::findOrFail($id);
        abort_unless($community->owner_id === $request->user()->id, 403);

        $validated = $request->validate([
            'role' => 'required|in:member,moderator',
        ]);
        $membership = $community->memberships()
            ->where('user_id', $userId)
            ->where('status', 'approved')
            ->firstOrFail();
        abort_unless(
            $request->user()->canInteractWith($membership->user),
            403,
            __('Interactions between teachers and students are disabled.')
        );

        if ($membership->role !== $validated['role']) {
            $membership->update(['role' => $validated['role']]);

            // Notify the newly promoted moderator about their new capabilities
            if ($validated['role'] === 'moderator') {
                $owner = $request->user();
                UserNotification::create([
                    'user_id' => $membership->user_id,
                    'sender_name' => $owner->username ?: 'Unknown user',
                    'type' => 'community_moderator_added',
                    'title' => 'You are now a moderator',
                    'message' => "You can now approve join requests and delete chat messages in '{$community->name}'.",
                    'related_type' => Community::class,
                    'related_id' => $community->id,
                ]);
            }
        }

        return redirect()->to(route('community.show', $community->id) . '#members');
    }

    /**
     * Transfer ownership to an approved member (the former owner remains a member)
     */
    public function transferOwnership(Request $request, $id)
    {
        $community = Community::findOrFail($id);
        $oldOwner = $request->user();
        abort_unless($community->owner_id === $oldOwner->id, 403);

        $validated = $request->validate([
            'user_id' => 'required|integer',
        ]);
        $membership = $community->memberships()
            ->where('user_id', $validated['user_id'])
            ->where('status', 'approved')
            ->firstOrFail();
        $newOwner = $membership->user;
        abort_unless(
            $oldOwner->canInteractWith($newOwner),
            403,
            __('Interactions between teachers and students are disabled.')
        );

        DB::transaction(function () use ($community, $oldOwner, $membership) {
            // Ensure the owner has no membership row (remove the new owner's row)
            $membership->delete();
            $community->update(['owner_id' => $membership->user_id]);

            // The former owner remains a regular member (they can leave using Leave)
            $community->memberships()->updateOrCreate(
                ['user_id' => $oldOwner->id],
                ['role' => 'member', 'status' => 'approved', 'joined_at' => now()],
            );
        });

        UserNotification::create([
            'user_id' => $newOwner->id,
            'sender_name' => $oldOwner->username ?: 'Unknown user',
            'type' => 'community_ownership_transferred',
            'title' => 'You are now the community owner',
            'message' => ($oldOwner->username ?: 'Unknown user') . " made you the owner of '{$community->name}'.",
            'related_type' => Community::class,
            'related_id' => $community->id,
        ]);

        return redirect()->to(route('community.show', $community->id) . '#members');
    }
}
