<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * コミュニティのカバー画像の位置とズーム（イベントと同じ調整画面・同じ出し方）
 */
class CommunityCoverCropTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Category::create(['name' => 'Sports']);
    }

    private function cover(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'cover.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR4nGNgYAAAAAMAASsJTYQAAAAASUVORK5CYII=')
        );
    }

    private function form(array $attributes = []): array
    {
        return array_merge([
            'name' => 'Cover Club',
            'category' => 'Sports',
            'description' => 'We like nice covers.',
            'visibility' => 'public',
        ], $attributes);
    }

    private function communityWithCover(User $owner, ?array $crop = null): Community
    {
        return $owner->communitiesOwned()->create([
            'name' => 'Cover Club',
            'description' => 'We like nice covers.',
            'category' => 'Sports',
            'image' => 'communities/covers/cover.png',
            'image_crop' => $crop,
        ]);
    }

    public function test_position_and_zoom_are_saved_when_creating(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('community.store'), $this->form([
                'cover_image' => $this->cover(),
                'image_crop' => ['zoom' => '2.5', 'x' => '30', 'y' => '70'],
            ]))
            ->assertRedirect(route('community.index'));

        $this->assertEquals(['zoom' => 2.5, 'x' => 30.0, 'y' => 70.0], Community::firstOrFail()->image_crop);
    }

    public function test_nothing_is_saved_without_a_cover_image(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('community.store'), $this->form([
                'image_crop' => ['zoom' => '2', 'x' => '10', 'y' => '10'],
            ]));

        $this->assertNull(Community::firstOrFail()->image_crop);
    }

    public function test_values_follow_the_same_limits_as_events(): void
    {
        // ズームは 1〜10、位置は 0〜100（イベントと同じ）
        $this->actingAs(User::factory()->create())
            ->post(route('community.store'), $this->form([
                'cover_image' => $this->cover(),
                'image_crop' => ['zoom' => '11', 'x' => '-1', 'y' => '120'],
            ]))
            ->assertSessionHasErrors(['image_crop.zoom', 'image_crop.x', 'image_crop.y']);

        $this->post(route('community.store'), $this->form([
            'cover_image' => $this->cover(),
            'image_crop' => ['zoom' => '0.5', 'x' => '50', 'y' => '50'],
        ]))->assertSessionHasErrors(['image_crop.zoom']);

        $this->assertSame(0, Community::count());
    }

    public function test_editing_changes_or_keeps_the_adjustment(): void
    {
        $owner = User::factory()->create();
        $community = $this->communityWithCover($owner, ['zoom' => 1.2, 'x' => 40, 'y' => 60]);
        $update = fn (array $attributes) => $this->actingAs($owner)
            ->put(route('community.update', $community->id), $this->form($attributes))
            ->assertRedirect(route('community.show', $community->id));

        $update(['image_crop' => ['zoom' => '4', 'x' => '10', 'y' => '90']]);
        $this->assertEquals(['zoom' => 4.0, 'x' => 10.0, 'y' => 90.0], $community->fresh()->image_crop);

        // 調整を送らなければそのまま
        $update([]);
        $this->assertEquals(['zoom' => 4.0, 'x' => 10.0, 'y' => 90.0], $community->fresh()->image_crop);
    }

    public function test_pages_show_the_cover_like_events_do(): void
    {
        $owner = User::factory()->create();
        $community = $this->communityWithCover($owner, ['zoom' => 2.5, 'x' => 30, 'y' => 70]);
        // Event::imageStyle と同じ出し方
        $style = 'object-fit: contain; object-position: 30% 70%; transform: scale(2.5); transform-origin: 30% 70%;';

        $this->actingAs($owner);
        $this->get(route('community.show', $community->id))->assertOk()->assertSee($style, false);
        $this->get(route('community.index'))->assertOk()->assertSee($style, false);
        $this->get(route('profile.show', $owner))->assertOk();

        // 編集画面はイベントと同じ調整画面で、保存した値から始まる。プレビューはコミュニティのページの上と同じ形
        $this->get(route('community.edit', $community->id))
            ->assertOk()
            ->assertSee('id="crop-editor"', false)
            ->assertSee('data-file-input="community-cover-image"', false)
            ->assertSee('aspect-ratio: 1100 / 260;', false)
            ->assertSee('name="image_crop[zoom]" id="crop-zoom-input" value="2.5"', false);
    }

    public function test_covers_without_adjustment_still_show_the_whole_photo(): void
    {
        $owner = User::factory()->create();
        $community = $this->communityWithCover($owner);

        $this->assertNull($community->imageStyle());
        $this->actingAs($owner)
            ->get(route('community.show', $community->id))
            ->assertOk()
            ->assertSee('class="d-block w-100 h-100 object-fit-contain"', false)
            ->assertDontSee('object-position:', false);

        // 編集画面は「写真全体」（ズーム1）のまま始まる。名前を直して保存しただけで見え方が変わらない
        $this->get(route('community.edit', $community->id))
            ->assertOk()
            ->assertSee('data-keep-whole="1"', false)
            ->assertSee('name="image_crop[zoom]" id="crop-zoom-input" value="1"', false);

        $this->put(route('community.update', $community->id), $this->form([
            'name' => 'Renamed Club',
            'image_crop' => ['zoom' => '1', 'x' => '50', 'y' => '50'],
        ]))->assertRedirect(route('community.show', $community->id));
        $this->get(route('community.show', $community->id))
            ->assertSee('object-fit: contain; object-position: 50% 50%; transform: scale(1);', false);
    }

    public function test_icon_position_and_zoom_are_saved_and_shown(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner)
            ->post(route('community.store'), $this->form([
                'icon' => $this->cover(),
                'icon_crop' => ['zoom' => '3', 'x' => '20', 'y' => '80'],
            ]))
            ->assertRedirect(route('community.index'));

        $community = Community::firstOrFail();
        $this->assertEquals(['zoom' => 3.0, 'x' => 20.0, 'y' => 80.0], $community->icon_crop);
        // カバー画像はないので、カバーの調整は保存しない
        $this->assertNull($community->image_crop);

        // ページとカードに、カバー画像と同じ出し方で出る
        $style = 'object-fit: contain; object-position: 20% 80%; transform: scale(3); transform-origin: 20% 80%;';
        $this->get(route('community.show', $community->id))->assertOk()->assertSee($style, false);
        $this->get(route('community.index'))->assertOk()->assertSee($style, false);

        // 編集画面にはアイコン用の調整画面（正方形）がカバー用と別にある
        $this->get(route('community.edit', $community->id))
            ->assertOk()
            ->assertSee('id="icon-crop-editor"', false)
            ->assertSee('data-file-input="community-icon"', false)
            ->assertSee('aspect-ratio: 1 / 1;', false)
            ->assertSee('name="icon_crop[zoom]" id="icon-crop-zoom-input" value="3"', false)
            ->assertSee('id="crop-editor"', false);

        // 範囲の外は保存しない
        $this->put(route('community.update', $community->id), $this->form([
            'icon_crop' => ['zoom' => '0.5', 'x' => '101', 'y' => '50'],
        ]))->assertSessionHasErrors(['icon_crop.zoom', 'icon_crop.x']);
    }

    public function test_icons_without_adjustment_still_show_the_whole_photo(): void
    {
        $owner = User::factory()->create();
        $community = $owner->communitiesOwned()->create([
            'name' => 'Icon Club',
            'description' => 'Icons.',
            'category' => 'Sports',
            'icon' => 'communities/icons/icon.png',
        ]);

        $this->assertNull($community->iconStyle());
        $this->actingAs($owner)
            ->get(route('community.show', $community->id))
            ->assertOk()
            ->assertSee('class="d-block w-100 h-100" style="object-fit: contain;"', false);
    }

    public function test_event_editor_is_unchanged_for_events(): void
    {
        // イベントの作成画面は、今までどおり id="image" と 16:9 のプレビュー
        $this->actingAs(User::factory()->create())
            ->get(route('events.create'))
            ->assertOk()
            ->assertSee('data-file-input="image"', false)
            ->assertSee('aspect-ratio: 16 / 9;', false);
    }
}
