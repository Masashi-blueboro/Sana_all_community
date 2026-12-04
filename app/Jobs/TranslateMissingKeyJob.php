<?php

namespace App\Jobs;

use App\Services\MissingTranslationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class TranslateMissingKeyJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Seconds the unique lock is held, in case the worker stops before finishing. */
    public int $uniqueFor = 600;

    public function __construct(public string $key)
    {
    }

    public function uniqueId(): string
    {
        return sha1($this->key);
    }

    public function handle(MissingTranslationService $translations): void
    {
        $translations->persistMissingKey($this->key);
    }
}
