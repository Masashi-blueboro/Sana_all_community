<?php

namespace Tests\Feature;

use Tests\TestCase;

class FeatureTranslationsTest extends TestCase
{
    public function test_new_call_and_fullscreen_strings_exist_in_every_supported_locale(): void
    {
        $requiredKeys = [
            'Expand conversation',
            'Restore conversation size',
            'Start voice call',
            'Start video call',
            'Voice call',
            'Video call',
            'Incoming call',
            ':name is calling you (:type).',
            'Calling...',
            'Connecting...',
            'Connected',
            'Call ended',
            'Unable to connect the call.',
            'Allow microphone or camera access to make a call.',
            'Peer-to-peer calls may not connect on some networks, and your IP address may be visible to the other participant.',
            'Answer',
            'Decline',
            'Cancel call',
            'End call',
            'Files',
            'Attach a file',
            'Remove attachment',
            'Chat and shared files',
            'No shared files yet.',
            'Download',
            'Share a file or photo. Maximum size: 5 MB.',
            'A message or file is required.',
            'The file must be 5 MB or smaller.',
            'This file type is not supported.',
            'Shared a file: :name',
        ];

        $localeFiles = glob(resource_path('lang/*.json')) ?: [];
        $this->assertNotEmpty($localeFiles);

        foreach ($localeFiles as $localeFile) {
            $translations = json_decode((string) file_get_contents($localeFile), true);
            $this->assertIsArray($translations, basename($localeFile).' must be valid JSON.');

            foreach ($requiredKeys as $key) {
                $this->assertArrayHasKey($key, $translations, basename($localeFile).' is missing '.$key);
                $this->assertNotSame('', $translations[$key], basename($localeFile).' has an empty translation for '.$key);
            }

            $this->assertStringContainsString(':name', $translations[':name is calling you (:type).']);
            $this->assertStringContainsString(':type', $translations[':name is calling you (:type).']);
            $this->assertStringContainsString(':name', $translations['Shared a file: :name']);
        }
    }
}
