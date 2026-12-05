<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\TranslationService;
use App\Support\LanguageFileWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminLanguageWordsTest extends TestCase
{
    use RefreshDatabase;

    private string $languageDirectory;

    private int $googleCloudStatus = 200;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google_cloud_translation.api_key' => 'test-key']);
        config(['app.supported_locales' => [
            'en' => 'English',
            'ja' => '日本語',
            'es' => 'Español',
            'ceb' => 'Cebuano',
        ]]);
        $this->languageDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'admin-languages-'.uniqid();
        mkdir($this->languageDirectory);
        file_put_contents(
            $this->languageDirectory.DIRECTORY_SEPARATOR.'ja.json',
            json_encode(['Hello' => 'こんにちは'], JSON_UNESCAPED_UNICODE)."\n",
        );
        Http::fake(function ($request) {
            if (str_starts_with($request->url(), 'https://translation.googleapis.com/language/translate/v2')) {
                if ($this->googleCloudStatus >= 400) {
                    return Http::response(['error' => 'translation unavailable'], $this->googleCloudStatus);
                }

                $translated = match ($request['target']) {
                    'ja' => 'さようなら',
                    'es' => 'Adiós',
                    default => $request['q'],
                };

                return Http::response([
                    'data' => ['translations' => [['translatedText' => $translated]]],
                ]);
            }

            if (str_starts_with($request->url(), 'https://api.mymemory.translated.net/get')) {
                if (($request['q'] ?? '') === 'Cooking') {
                    return Http::response(['responseStatus' => 429], 429);
                }

                $target = explode('|', (string) ($request['langpair'] ?? ''))[1] ?? '';
                $translated = match (($request['q'] ?? '').'|'.$target) {
                    'Hello|es' => 'Hola',
                    'Goodbye|es' => 'Adiós',
                    default => (string) ($request['q'] ?? ''),
                };

                return Http::response([
                    'responseStatus' => 200,
                    'responseData' => ['translatedText' => $translated],
                ]);
            }

            return Http::response([], 404);
        });
        $this->app->instance(LanguageFileWriter::class, new LanguageFileWriter($this->languageDirectory));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->languageDirectory.DIRECTORY_SEPARATOR.'*') as $file) {
            unlink($file);
        }
        rmdir($this->languageDirectory);

        parent::tearDown();
    }

    public function test_google_cloud_translation_is_used_before_mymemory_fallback(): void
    {
        $this->assertSame('Adiós', app(TranslationService::class)->translate('Hello', 'es'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://translation.googleapis.com/language/translate/v2',
        ) && $request->hasHeader('X-Goog-Api-Key', 'test-key'));
    }

    public function test_mymemory_is_used_when_google_cloud_translation_is_not_configured(): void
    {
        config(['services.google_cloud_translation.api_key' => null]);

        $this->assertSame('Hola', app(TranslationService::class)->translate('Hello', 'es'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://api.mymemory.translated.net/get',
        ));
    }

    public function test_mymemory_is_used_when_google_cloud_translation_fails(): void
    {
        $this->googleCloudStatus = 500;

        $this->assertSame('Hola', app(TranslationService::class)->translate('Hello', 'es'));
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_starts_with(
            $request->url(),
            'https://api.mymemory.translated.net/get',
        ));
    }

    public function test_admin_can_create_read_update_and_delete_language_words(): void
    {
        // Use the fake Google Cloud and MyMemory APIs configured in setUp.

        $admin = User::factory()->create([
            'role' => 'admin',
            'preferred_language' => 'ja',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.languages.index', ['locale' => 'ja']))
            ->assertOk()
            ->assertSee('Hello')
            ->assertSee('こんにちは')
            ->assertSee('data-confirm-message="この単語を削除しますか?"', false)
            ->assertDontSee('onclick="return confirm', false);

        $this->actingAs($admin)
            ->get(route('admin.languages.create'))
            ->assertOk()
            ->assertSee('<option value="ja" selected', false);

        $this->actingAs($admin)
            ->post(route('admin.languages.store'), [
                'locale' => 'ja',
                'key' => 'Goodbye',
                'value' => 'さようなら',
            ])
            ->assertRedirect(route('admin.languages.index', ['locale' => 'ja']));

        $this->actingAs($admin)
            ->post(route('admin.languages.store'), [
                'locale' => 'ja',
                'key' => 'Goodbye',
                'value' => 'さようなら',
            ])
            ->assertRedirect(route('admin.languages.index', ['locale' => 'ja']));

        $this->actingAs($admin)
            ->patch(route('admin.languages.update', ['locale' => 'ja', 'key' => 'Goodbye']), [
                'key' => 'See you',
                'value' => 'またね',
            ])
            ->assertRedirect(route('admin.languages.index', ['locale' => 'ja']))
            ->assertSessionHas('status');

        $this->actingAs($admin)
            ->delete(route('admin.languages.destroy', ['locale' => 'ja', 'key' => 'See you']))
            ->assertRedirect(route('admin.languages.index', ['locale' => 'ja']));

        $words = json_decode(
            file_get_contents($this->languageDirectory.DIRECTORY_SEPARATOR.'ja.json'),
            true,
        );
        $this->assertSame(['Hello' => 'こんにちは'], $words);

        $english = json_decode(
            file_get_contents($this->languageDirectory.DIRECTORY_SEPARATOR.'en.json'),
            true,
        );
        $spanish = json_decode(
            file_get_contents($this->languageDirectory.DIRECTORY_SEPARATOR.'es.json'),
            true,
        );
        $this->assertSame('Goodbye', $english['Goodbye']);
        $this->assertSame('Adiós', $spanish['Goodbye']);

        $cebuanoPath = $this->languageDirectory.DIRECTORY_SEPARATOR.'ceb.json';
        $cebuano = is_file($cebuanoPath)
            ? json_decode(file_get_contents($cebuanoPath), true)
            : [];
        $this->assertArrayNotHasKey('Goodbye', $cebuano);
    }

    public function test_admin_language_word_update_returns_to_index_with_a_success_message(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'preferred_language' => 'ja',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.languages.update', ['locale' => 'ja', 'key' => 'Hello']), [
                'key' => 'Welcome',
                'value' => 'ようこそ',
            ])
            ->assertRedirect(route('admin.languages.index', ['locale' => 'ja']))
            ->assertSessionHas('status');

        $this->get(route('admin.languages.index', ['locale' => 'ja']))
            ->assertOk()
            ->assertSee('alert alert-success', false);
    }

    public function test_language_word_edit_and_delete_icons_use_visible_admin_button_styles(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'preferred_language' => 'ja',
        ]);
        $this->app->make(LanguageFileWriter::class)->write('ja', [
            'Hello' => 'こんにちは',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.languages.index', ['locale' => 'ja']))
            ->assertOk()
            ->assertSee(route('admin.languages.edit', ['locale' => 'ja', 'key' => 'Hello']), false)
            ->assertSee(route('admin.languages.destroy', ['locale' => 'ja', 'key' => 'Hello']), false)
            ->assertSee('btn btn-outline-primary btn-sm', false)
            ->assertSee('btn btn-outline-danger btn-sm', false);
    }

    public function test_language_words_are_paginated_twenty_per_page(): void
    {
        $words = [];
        for ($index = 1; $index <= 45; $index++) {
            $words[sprintf('Word %02d', $index)] = '言葉'.$index;
        }
        $this->app->make(LanguageFileWriter::class)->write('ja', $words);

        $admin = User::factory()->create(['role' => 'admin', 'preferred_language' => 'ja']);
        $response = $this->actingAs($admin)
            ->get(route('admin.languages.index', [
                'locale' => 'ja',
                'search' => 'Word',
                'page' => 2,
            ]))
            ->assertOk();

        $paginator = $response->viewData('words');
        $this->assertSame(45, $paginator->total());
        $this->assertSame(20, $paginator->perPage());
        $this->assertSame(2, $paginator->currentPage());
        $this->assertCount(20, $paginator);
        $response->assertSee('page=3', false);
        $response->assertSee('locale=ja', false);
        $response->assertSee('search=Word', false);
    }
}
