<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Translation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MessageTranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_english_preference_translates_and_refreshes_stale_message_cache(): void
    {
        config(['services.google_cloud_translation.api_key' => 'test-key']);
        Http::fake([
            'https://translation.googleapis.com/language/translate/v2' => fn ($request) => Http::response([
                'data' => ['translations' => [[
                    'translatedText' => $request['q'] === 'こんにちは' ? 'Hello' : 'Goodbye',
                ]]],
            ]),
        ]);

        $reader = User::factory()->create(['preferred_language' => 'en']);
        $sender = User::factory()->create(['preferred_language' => 'ja']);
        $message = Message::create([
            'sender_id' => $sender->id,
            'receiver_id' => $reader->id,
            'message' => 'こんにちは',
        ]);
        Translation::create([
            'translatable_type' => 'message',
            'translatable_id' => $message->id,
            'field' => 'message',
            'source_language' => 'auto',
            'target_language' => 'en',
            'translated_text' => 'こんにちは',
        ]);

        $this->actingAs($reader)
            ->postJson(route('messages.translate', $message))
            ->assertOk()
            ->assertJson([
                'translation' => 'Hello',
                'target_language' => 'en',
            ]);

        $message->update(['message' => 'さようなら']);

        $this->postJson(route('messages.translate', $message))
            ->assertOk()
            ->assertJson([
                'translation' => 'Goodbye',
                'target_language' => 'en',
            ]);

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->url() === 'https://translation.googleapis.com/language/translate/v2'
            && $request['q'] === 'さようなら'
            && $request['target'] === 'en');
        $this->assertDatabaseHas('translations', [
            'translatable_type' => 'message',
            'translatable_id' => $message->id,
            'field' => 'message',
            'target_language' => 'en',
            'translated_text' => 'Goodbye',
            'source_hash' => hash('sha256', "username-handles-v1\0さようなら"),
        ]);
    }

    public function test_chat_translation_preserves_username_handles(): void
    {
        config(['services.google_cloud_translation.api_key' => 'test-key']);
        Http::fake([
            'https://translation.googleapis.com/language/translate/v2' => fn ($request) => Http::response([
                'data' => ['translations' => [[
                    'translatedText' => str_replace('Hola', 'Hello', $request['q']),
                ]]],
            ]),
        ]);

        $reader = User::factory()->create(['preferred_language' => 'en']);
        $community = $reader->communitiesOwned()->create([
            'name' => 'Translation Club',
            'description' => 'Messages with usernames.',
        ]);
        $message = $community->messages()->create([
            'user_id' => $reader->id,
            'message' => 'Hola, @chat_member and @other-user!',
        ]);

        $this->actingAs($reader)
            ->postJson(route('community.chat.translate', [$community->id, $message->id]))
            ->assertOk()
            ->assertJson([
                'translation' => 'Hello, @chat_member and @other-user!',
                'target_language' => 'en',
            ]);

        Http::assertSent(fn ($request) => $request->url() === 'https://translation.googleapis.com/language/translate/v2'
            && ! str_contains($request['q'], '@chat_member')
            && ! str_contains($request['q'], '@other-user'));
    }
}
