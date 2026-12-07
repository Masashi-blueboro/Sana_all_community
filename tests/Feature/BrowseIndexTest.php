<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Event;
use App\Models\Help;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BrowseIndexTest extends TestCase
{
    use RefreshDatabase;

    private function event(User $owner, string $title, array $attributes = []): Event
    {
        return Event::create(array_merge([
            'owner_id' => $owner->id,
            'title' => $title,
            'description' => 'A public gathering.',
            'status' => 'published',
            'visibility' => 'public',
            'start_at' => now()->addDays(3),
            'join_till' => now()->addDays(2),
            'end_at' => now()->addDays(3)->addHour(),
        ], $attributes));
    }

    private function help(User $owner, string $title, array $attributes = []): Help
    {
        return Help::create(array_merge([
            'user_id' => $owner->id,
            'title' => $title,
            'company_name' => 'Sana All',
            'description' => 'A public help listing.',
            'location' => 'Cebu City',
            'event_start_at' => now()->addDays(3),
            'event_end_at' => now()->addDays(4),
            'application_deadline' => now()->addDays(2),
            'status' => 'published',
        ], $attributes));
    }

    private function community(User $owner, string $name, array $attributes = []): Community
    {
        return Community::create(array_merge([
            'owner_id' => $owner->id,
            'name' => $name,
            'description' => 'A public community.',
            'visibility' => 'public',
        ], $attributes));
    }

    public function test_home_page_keeps_view_all_in_header_but_not_hero_actions(): void
    {
        $eventsAndHelpUrl = route('browse.index', ['section' => 'events']);
        $allContentUrl = route('browse.index');
        $response = $this->get(route('index'))
            ->assertOk()
            ->assertSee(__('View All'))
            ->assertSee($allContentUrl)
            ->assertDontSee('btn-view-all');

        $content = $response->getContent();
        $this->assertStringContainsString(
            'href="'.$allContentUrl.'"><span class="h6 fw-bold text-dark">'.__('View All').'</span></a>',
            $content,
        );
        $this->assertMatchesRegularExpression(
            '/<a class="dropdown-item nav-link text-dark [^"]*"\s+href="'
                .preg_quote($eventsAndHelpUrl, '/')
                .'">\s*'.preg_quote(__('View All'), '/').'\s*<\/a>/s',
            $content,
        );
    }

    public function test_footer_home_link_returns_to_homepage(): void
    {
        $this->get(route('browse.index'))
            ->assertOk()
            ->assertSee(
                '<a class="link-secondary text-decoration-none" href="'.route('index').'">'.__('Home').'</a>',
                false,
            );
    }

    public function test_fixed_watermark_is_only_added_outside_the_home_page(): void
    {
        $this->get(route('browse.index'))
            ->assertOk()
            ->assertSee('<div class="site-watermark site-watermark--browse"', false);

        $this->get(route('index'))
            ->assertOk()
            ->assertDontSee('<div class="site-watermark', false);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('site-watermark--sidebar', false)
            ->assertSee('site-watermark--events', false);
    }

    public function test_event_all_category_button_opens_event_browse(): void
    {
        $owner = User::factory()->create();
        $this->event($owner, 'Needle Event');
        $this->help($owner, 'Needle Help');
        $eventsAndHelpUrl = route('browse.index', [
            'section' => 'events',
            'search' => 'Needle',
        ]);

        $response = $this->get(route('events.index', [
            'keyword' => 'Needle',
            'sort' => 'date_desc',
        ]))->assertOk();

        $response->assertSee($eventsAndHelpUrl);

        $this->get($eventsAndHelpUrl)
            ->assertOk()
            ->assertSee('Needle Event')
            ->assertDontSee('Needle Help')
            ->assertSee(__('Top Page'))
            ->assertSee('<div class="browse-layout">', false)
            ->assertSee('site-watermark--sidebar', false)
            ->assertSee('site-watermark--events', false);
    }

    public function test_view_all_shows_every_visible_event_help_and_community(): void
    {
        $owner = User::factory()->create();

        for ($index = 1; $index <= 25; $index++) {
            $this->event($owner, 'Public Event '.$index);
        }

        $this->event($owner, 'Draft Event', ['status' => 'draft']);
        $this->help($owner, 'Public Help');
        $this->help($owner, 'Draft Help', ['status' => 'draft']);
        $this->community($owner, 'Public Community');
        $this->community($owner, 'Private Community', ['visibility' => 'private']);

        $this->get(route('browse.index'))
            ->assertOk()
            ->assertSee('<div class="browse-layout browse-layout--with-sidebar">', false)
            ->assertSee(__('Events').' & '.__('Help'))
            ->assertSee(__('Communities'))
            ->assertSee('Public Event 1')
            ->assertSee('Public Help')
            ->assertSee('Public Community')
            ->assertDontSee('Draft Event')
            ->assertDontSee('Draft Help')
            ->assertDontSee('Private Community')
            ->assertViewHas('events', fn ($events) => $events->count() === 25)
            ->assertViewHas('helps', fn ($helps) => $helps->pluck('title')->all() === ['Public Help'])
            ->assertViewHas('activityItems', fn ($items) => $items->count() === 26)
            ->assertViewHas('communities', fn ($communities) => $communities->pluck('name')->all() === ['Public Community']);

        $this->get(route('browse.index', ['section' => 'events']))
            ->assertOk()
            ->assertSee('Public Event 1')
            ->assertDontSee('Public Help')
            ->assertDontSee('Public Community');
    }

    public function test_search_and_sort_apply_to_events_and_help(): void
    {
        $owner = User::factory()->create();
        $olderEvent = $this->event($owner, 'Needle Event Older');
        $newerEvent = $this->event($owner, 'Needle Event Newer');
        $this->event($owner, 'Other Event');
        $this->help($owner, 'Needle Help');

        DB::table('events')->where('id', $olderEvent->id)->update([
            'created_at' => now()->subDays(2),
        ]);
        DB::table('events')->where('id', $newerEvent->id)->update([
            'created_at' => now()->subDay(),
        ]);

        $this->get(route('browse.index', [
            'section' => 'events',
            'search' => 'Needle',
            'sort' => 'newest',
        ]))
            ->assertOk()
            ->assertSee('browse-sort-button', false)
            ->assertSee('Needle Event Newer')
            ->assertSee('Needle Event Older')
            ->assertDontSee('Needle Help')
            ->assertDontSee('Other Event')
            ->assertViewHas('events', fn ($events) => $events->pluck('title')->all() === [
                'Needle Event Newer',
                'Needle Event Older',
            ])
            ->assertViewHas('helps', fn ($helps) => $helps->isEmpty())
            ->assertViewHas('activityItems', fn ($items) => $items->map(
                fn ($activity) => $activity['item']->title,
            )->all() === [
                'Needle Event Newer',
                'Needle Event Older',
            ])
            ->assertViewHas('section', 'events')
            ->assertViewHas('sort', 'newest');
    }

    public function test_organizer_sections_only_show_the_current_users_content(): void
    {
        $organizer = User::factory()->create();
        $otherOrganizer = User::factory()->create();
        $this->event($organizer, 'Organizer Event');
        $this->event($otherOrganizer, 'Other Organizer Event');
        $this->help($organizer, 'Organizer Help');
        $this->help($otherOrganizer, 'Other Organizer Help');
        $this->community($organizer, 'Organizer Community');
        $this->community($otherOrganizer, 'Other Organizer Community');

        $this->actingAs($organizer)
            ->get(route('browse.index', ['section' => 'organizer-events']))
            ->assertOk()
            ->assertSee('Organizer Event')
            ->assertSee('Organizer Help')
            ->assertDontSee('Other Organizer Event')
            ->assertDontSee('Other Organizer Help')
            ->assertDontSee('Organizer Community');

        $this->get(route('browse.index', ['section' => 'organizer-communities']))
            ->assertOk()
            ->assertSee('Organizer Community')
            ->assertDontSee('Other Organizer Community')
            ->assertDontSee('Organizer Event');
    }

    public function test_guest_is_sent_to_login_for_organizer_sections(): void
    {
        $this->get(route('browse.index', ['section' => 'organizer-events']))
            ->assertRedirect(route('login'));
    }
}
