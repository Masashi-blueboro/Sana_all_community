<?php

namespace Tests\Feature;

use App\Models\StoredFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StoredFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_disk_writes_to_database_and_serves_through_storage_route(): void
    {
        Storage::disk('public')->put('events/sample.png', 'image-bytes');

        $this->assertDatabaseHas('stored_files', ['path' => 'events/sample.png', 'size' => 11]);
        $this->assertTrue(Storage::disk('public')->exists('events/sample.png'));

        $response = $this->get('/storage/events/sample.png');

        $response->assertOk();
        $this->assertSame('image-bytes', $response->getContent());
    }

    public function test_deleting_from_public_disk_removes_the_row_and_missing_files_return_404(): void
    {
        Storage::disk('public')->put('avatars/a.jpg', 'x');
        Storage::disk('public')->delete('avatars/a.jpg');

        $this->assertSame(0, StoredFile::query()->where('path', 'avatars/a.jpg')->count());
        $this->get('/storage/avatars/a.jpg')->assertNotFound();
    }
}
