<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LanguageFileWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TranslationPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_translation_page_is_available_to_guests(): void
    {
        $this->get(route('translate'))
            ->assertOk()
            ->assertSee('mirror-translation-form')
            ->assertSee('Detect language')
            ->assertSee('Sana ALL')
            ->assertSee('Community')
            ->assertSee('View All');
    }

    public function test_authenticated_translation_page_keeps_the_full_account_header(): void
    {
        $user = User::factory()->create([
            'username' => 'header_user',
        ]);

        $this->actingAs($user)
            ->get(route('translate'))
            ->assertOk()
            ->assertSee('header_user')
            ->assertSee(route('profile.show', $user), false)
            ->assertSee('fa-circle-user', false)
            ->assertSee('Bookmark')
            ->assertSee('Logout')
            ->assertSee('navbarDropdown');
    }

    public function test_translation_endpoint_uses_google_cloud_translation(): void
    {
        config(['services.google_cloud_translation.api_key' => 'test-key']);
        Http::fake([
            'https://translation.googleapis.com/language/translate/v2' => Http::response([
                'data' => ['translations' => [['translatedText' => 'こんにちは']]],
            ]),
        ]);

        $this->postJson(route('translate.store'), [
            'text' => 'Hello',
            'source' => 'auto',
            'target' => 'ja',
        ])
            ->assertOk()
            ->assertJson([
                'translation' => 'こんにちは',
                'source' => 'auto',
                'target' => 'ja',
            ]);

        Http::assertSent(fn ($request) => $request->url() === 'https://translation.googleapis.com/language/translate/v2'
            && $request->hasHeader('X-Goog-Api-Key', 'test-key')
            && ! isset($request['source'])
            && $request['target'] === 'ja');
    }

    public function test_translation_endpoint_rejects_unsupported_languages(): void
    {
        $this->postJson(route('translate.store'), [
            'text' => 'Hello',
            'source' => 'auto',
            'target' => 'fr',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('target');
    }

    public function test_english_external_translation_is_added_to_supported_language_files(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'translation-catalog-'.uniqid();
        mkdir($directory);
        $this->app->instance(LanguageFileWriter::class, new LanguageFileWriter($directory));
        config(['services.google_cloud_translation.api_key' => 'test-key']);
        Http::fake([
            'https://translation.googleapis.com/language/translate/v2' => fn ($request) => Http::response([
                'data' => ['translations' => [[
                    'translatedText' => 'T:'.$request['target'],
                ]]],
            ]),
        ]);

        $this->postJson(route('translate.store'), [
            'text' => 'A new phrase',
            'source' => 'en',
            'target' => 'ja',
        ])->assertOk()
            ->assertJson(['translation' => 'T:ja']);

        $this->assertSame('A new phrase', app('translation.loader')->load('en', '*', '*')['A new phrase']);
        $this->assertSame('T:ja', app('translation.loader')->load('ja', '*', '*')['A new phrase']);
        $this->assertSame('T:es', app('translation.loader')->load('es', '*', '*')['A new phrase']);

        array_map('unlink', glob($directory.DIRECTORY_SEPARATOR.'*.json'));
        rmdir($directory);
    }
}
