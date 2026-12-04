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

        // ログインしていない人にも、他の人にも、公開中のイベントだけが出る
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

        // 自分の下書き・非公開・中止したイベントは出る（中止したものは、主催者が探せるように自分にだけ出す）
        $this->actingAs($host)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('Open Picnic')
            ->assertSee('Draft Picnic')
            ->assertSee('Private Picnic')
            ->assertSee('Cancelled Picnic');

        // My Event の絞り込みでも、自分のイベントは中止したものも含めて全部出る
        $this->get(route('events.index', ['my_event' => 1]))
            ->assertOk()
            ->assertViewHas('events', fn ($events) => $events->count() === 4);
    }

    public function test_old_bookmark_and_joined_addresses_go_to_the_working_pages(): void
    {
        // 前の一覧ページのアドレスは、今の一覧ページへ送る（開いてもエラーにならない）
        $this->actingAs(User::factory()->create());
        $this->get('/bookmarks')->assertRedirect(route('events.index', ['bookmark' => 1]));
        $this->get('/communities/joined')->assertRedirect(route('community.index', ['filter' => 'joined']));
    }
}
