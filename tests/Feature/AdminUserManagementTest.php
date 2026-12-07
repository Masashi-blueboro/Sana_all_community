<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_permanently_delete_a_user_after_confirmation(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Storage::disk('public')->put('avatars/user.png', 'avatar');
        Storage::disk('public')->put('avatars/original.png', 'original avatar');
        Storage::disk('public')->put('covers/user.png', 'cover');
        Storage::disk('public')->put('covers/original.png', 'original cover');
        DB::table('profiles')->insert([
            'user_id' => $user->id,
            'avatar' => 'avatars/user.png',
            'avatar_original' => 'avatars/original.png',
            'cover_image' => 'covers/user.png',
            'cover_image_original' => 'covers/original.png',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('page_views')->insert([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'url' => '/events',
            'category_id' => null,
            'created_at' => now(),
        ]);
        DB::table('category_views')->insert([
            'user_id' => $user->id,
            'session_id' => 'deleted-user-session',
            'category_id' => 1,
            'created_at' => now(),
        ]);
        DB::table('sessions')->insert([
            'id' => 'deleted-user-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => time(),
        ]);
        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => 'reset-token',
            'created_at' => now(),
        ]);
        DB::table('user_blocks')->insert([
            'user_id' => $otherUser->id,
            'blocked_by' => $user->id,
            'reason' => null,
            'blocked_at' => null,
            'expires_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('delete-user-' . $user->id, false)
            ->assertSee(route('admin.users.destroy', $user->id), false)
            ->assertSee('fa-trash', false);

        $this->delete(route('admin.users.destroy', $user->id))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('status', __('User permanently deleted.'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('page_views', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('category_views', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('user_blocks', ['blocked_by' => $user->id]);
        $this->assertFalse(Storage::disk('public')->exists('avatars/user.png'));
        $this->assertFalse(Storage::disk('public')->exists('avatars/original.png'));
        $this->assertFalse(Storage::disk('public')->exists('covers/user.png'));
        $this->assertFalse(Storage::disk('public')->exists('covers/original.png'));
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin->id))
            ->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_a_user_who_owns_content(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();

        DB::table('communities')->insert([
            'owner_id' => $user->id,
            'name' => 'Owned community',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users'))
            ->delete(route('admin.users.destroy', $user->id))
            ->assertRedirect(route('admin.users'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('communities', ['owner_id' => $user->id]);
    }
}
