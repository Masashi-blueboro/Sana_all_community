<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MessageAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_conversation_participants_can_preview_and_download_a_shared_photo(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $stranger = User::factory()->create();
        $photo = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Z5QAAAABJRU5ErkJggg==', true);
        $this->assertIsString($photo);

        $response = $this->actingAs($sender)->post(route('messages.send', $receiver), [
            'message' => 'A photo for you',
            'file' => UploadedFile::fake()->createWithContent('photo.png', $photo),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('message.attachment.name', 'photo.png')
            ->assertJsonPath('message.attachment.is_image', true);

        $messageId = $response->json('message.id');
        $message = Message::findOrFail($messageId);
        $this->assertSame('message-attachments/', substr($message->attachment_path, 0, strlen('message-attachments/')));

        $downloadUrl = route('messages.attachments.download', $message);
        $previewUrl = route('messages.attachments.preview', $message);

        $download = $this->actingAs($sender)->get($downloadUrl)->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));
        $download->assertContent($photo);

        $preview = $this->actingAs($receiver)->get($previewUrl)->assertOk();
        $this->assertStringContainsString('inline', $preview->headers->get('Content-Disposition'));
        $preview->assertContent($photo);

        $this->actingAs($stranger)->get($downloadUrl)->assertForbidden();
        $this->get('/storage/'.$message->attachment_path)->assertNotFound();

        $this->assertDatabaseHas('stored_files', ['path' => $message->attachment_path]);
    }

    public function test_direct_messages_reject_missing_unsupported_and_oversized_attachments(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();

        $this->actingAs($sender)
            ->postJson(route('messages.send', $receiver), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message', 'file']);

        $this->post(route('messages.send', $receiver), [
            'file' => UploadedFile::fake()->createWithContent('page.html', '<!doctype html><script>alert(1)</script>'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->post(route('messages.send', $receiver), [
            'file' => UploadedFile::fake()->create('large.txt', 5121, 'text/plain'),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('messages', 0);
        $this->assertDatabaseCount('stored_files', 0);
    }
}
