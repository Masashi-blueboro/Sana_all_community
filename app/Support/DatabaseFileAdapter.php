<?php

namespace App\Support;

use App\Models\StoredFile;
use Illuminate\Database\Eloquent\Builder;
use League\Flysystem\Config;
use League\Flysystem\DirectoryAttributes;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\UnableToCopyFile;
use League\Flysystem\UnableToMoveFile;
use League\Flysystem\UnableToReadFile;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToWriteFile;

/**
 * Flysystem adapter that keeps file contents in the stored_files table.
 * Used for the "public" disk so uploads survive container redeploys.
 */
class DatabaseFileAdapter implements FilesystemAdapter
{
    public function fileExists(string $path): bool
    {
        return $this->query($path)->exists();
    }

    public function directoryExists(string $path): bool
    {
        return StoredFile::query()->where('path', 'like', $this->prefix($path).'%')->exists();
    }

    public function write(string $path, string $contents, Config $config): void
    {
        try {
            StoredFile::query()->updateOrCreate(['path' => $path], [
                'mime_type' => (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'application/octet-stream',
                'size' => strlen($contents),
                'content' => $contents,
            ]);
        } catch (\Throwable $e) {
            throw UnableToWriteFile::atLocation($path, $e->getMessage(), $e);
        }
    }

    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->write($path, (string) stream_get_contents($contents), $config);
    }

    public function read(string $path): string
    {
        return $this->find($path, UnableToReadFile::class)->content;
    }

    public function readStream(string $path)
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $this->read($path));
        rewind($stream);

        return $stream;
    }

    public function delete(string $path): void
    {
        $this->query($path)->delete();
    }

    public function deleteDirectory(string $path): void
    {
        StoredFile::query()->where('path', 'like', $this->prefix($path).'%')->delete();
    }

    public function createDirectory(string $path, Config $config): void
    {
        // Directories are implicit in the path column.
    }

    public function setVisibility(string $path, string $visibility): void
    {
        // All files are public.
    }

    public function visibility(string $path): FileAttributes
    {
        $this->find($path, UnableToRetrieveMetadata::class);

        return new FileAttributes($path, null, 'public');
    }

    public function mimeType(string $path): FileAttributes
    {
        return new FileAttributes($path, null, null, null, $this->find($path, UnableToRetrieveMetadata::class)->mime_type);
    }

    public function lastModified(string $path): FileAttributes
    {
        return new FileAttributes($path, null, null, $this->find($path, UnableToRetrieveMetadata::class)->updated_at->getTimestamp());
    }

    public function fileSize(string $path): FileAttributes
    {
        return new FileAttributes($path, (int) $this->find($path, UnableToRetrieveMetadata::class)->size);
    }

    public function listContents(string $path, bool $deep): iterable
    {
        $prefix = $this->prefix($path);
        $seenDirectories = [];

        $paths = StoredFile::query()->where('path', 'like', $prefix.'%')->orderBy('path')->pluck('path');

        foreach ($paths as $filePath) {
            $relative = substr($filePath, strlen($prefix));

            if ($deep || ! str_contains($relative, '/')) {
                yield new FileAttributes($filePath);

                continue;
            }

            $directory = $prefix.strstr($relative, '/', true);

            if (! isset($seenDirectories[$directory])) {
                $seenDirectories[$directory] = true;
                yield new DirectoryAttributes($directory);
            }
        }
    }

    public function move(string $source, string $destination, Config $config): void
    {
        try {
            $file = $this->find($source, UnableToMoveFile::class);
            StoredFile::query()->where('path', $destination)->delete();
            $file->update(['path' => $destination]);
        } catch (\Throwable $e) {
            throw UnableToMoveFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function copy(string $source, string $destination, Config $config): void
    {
        try {
            $file = $this->find($source, UnableToCopyFile::class);
            StoredFile::query()->updateOrCreate(['path' => $destination], [
                'mime_type' => $file->mime_type,
                'size' => $file->size,
                'content' => $file->content,
            ]);
        } catch (\Throwable $e) {
            throw UnableToCopyFile::fromLocationTo($source, $destination, $e);
        }
    }

    public function getUrl(string $path): string
    {
        return url('storage/'.ltrim($path, '/'));
    }

    private function query(string $path): Builder
    {
        return StoredFile::query()->where('path', $path);
    }

    private function find(string $path, string $exceptionClass): StoredFile
    {
        $file = $this->query($path)->first();

        if ($file === null) {
            throw match ($exceptionClass) {
                UnableToReadFile::class => UnableToReadFile::fromLocation($path, 'File not found.'),
                UnableToRetrieveMetadata::class => UnableToRetrieveMetadata::mimeType($path, 'File not found.'),
                default => new \RuntimeException("File not found: {$path}"),
            };
        }

        return $file;
    }

    private function prefix(string $path): string
    {
        $path = trim($path, '/');

        return $path === '' ? '' : $path.'/';
    }
}
