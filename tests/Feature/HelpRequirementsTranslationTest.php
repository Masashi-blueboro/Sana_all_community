<?php

namespace Tests\Feature;

use App\Models\Help;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HelpRequirementsTranslationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_requirements_are_shown_in_the_original_language_with_a_translation_button(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create(['preferred_language' => 'ja']);
        $help = $this->help($owner, ['requirements' => 'Profile QR code']);

        $this->actingAs($viewer)
            ->get(route('helps.show', $help))
            ->assertOk()
            ->assertSee('Profile QR code')
            ->assertDontSee('プロフィールQRコード')
            ->assertSee('data-translation-url="'.route('helps.requirements.translate', $help).'"', false)
            ->assertSee('content-translation-result', false);
    }

    public function test_requirements_translate_only_after_request_and_are_cached_separately(): void
    {
        config(['services.google_cloud_translation.api_key' => 'test-key']);
        Http::fake([
            'https://translation.googleapis.com/language/translate/v2' => Http::response([
                'data' => ['translations' => [['translatedText' => '道具を持参してください。']]],
            ]),
        ]);

        $owner = User::factory()->create();
        $viewer = User::factory()->create(['preferred_language' => 'ja']);
        $help = $this->help($owner, ['requirements' => 'Please bring your own tools.']);

        $this->actingAs($viewer)
            ->postJson(route('helps.requirements.translate', $help))
            ->assertOk()
            ->assertJson([
                'translation' => '道具を持参してください。',
                'target_language' => 'ja',
            ]);

        $this->assertDatabaseHas('translations', [
            'translatable_type' => 'help',
            'translatable_id' => $help->id,
            'field' => 'requirements',
            'target_language' => 'ja',
            'translated_text' => '道具を持参してください。',
        ]);
        $this->assertDatabaseMissing('translations', [
            'translatable_type' => 'help',
            'translatable_id' => $help->id,
            'field' => 'description',
            'target_language' => 'ja',
        ]);
    }

    private function help(User $owner, array $attributes = []): Help
    {
        return Help::create(array_merge([
            'user_id' => $owner->id,
            'title' => 'Community support',
            'company_name' => 'Sana All',
            'description' => 'A help listing description.',
            'location' => 'Cebu City',
            'event_start_at' => now()->addDays(3),
            'event_end_at' => now()->addDays(4),
            'application_deadline' => now()->addDays(2),
            'requirements' => 'Please bring your own tools.',
            'status' => 'published',
        ], $attributes));
    }
}
