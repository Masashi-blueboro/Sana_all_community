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
            'Call started',
            'Call ended',
            'Unable to connect the call.',
            'Allow microphone or camera access to make a call.',
            'Mute microphone',
            'Unmute microphone',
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

    public function test_account_discovery_strings_are_translated_in_every_supported_locale(): void
    {
        $requiredKeys = [
            'Account discovery',
            'Phone number (optional)',
            'Phone numbers are private and can only be used to find your account if you enable phone lookup in your profile settings.',
            'Phone numbers are private and are never shown on your profile.',
            'Your email address and phone number are never displayed. People can find you by a contact method only when you enable it here.',
            'Allow people to find me by registered email',
            'Allow people to find me by phone number',
            'Find or add people',
            'Search people',
            'Search people by name, username, registered email, or phone number.',
            'Enter a name, username, registered email, or phone number.',
            'Contact details are never shown. Email and phone searches only find accounts whose owners allow them.',
            'Scan QR code',
            'This QR code is not a Sana All Community profile.',
            'Camera access is unavailable. Try searching by name or username.',
            'Scan a profile QR code to open that account.',
            'Start camera',
            'Profile QR code',
            'Unable to generate the QR code. Please try again.',
            'Download QR code',
            'Share QR code',
            'Interactions between teachers and students are disabled.',
            'Phone number must contain between 7 and 15 digits.',
            'Enter a valid phone number.',
        ];

        $localeFiles = glob(resource_path('lang/*.json')) ?: [];
        $this->assertNotEmpty($localeFiles);
        $english = json_decode((string) file_get_contents(resource_path('lang/en.json')), true);

        foreach ($localeFiles as $localeFile) {
            $locale = basename($localeFile);
            $translations = json_decode((string) file_get_contents($localeFile), true);
            $this->assertIsArray($translations, $locale.' must be valid JSON.');

            foreach ($requiredKeys as $key) {
                $this->assertArrayHasKey($key, $translations, $locale.' is missing '.$key);
                $this->assertNotSame('', $translations[$key], $locale.' has an empty translation for '.$key);

                if ($locale !== 'en.json') {
                    $this->assertNotSame($english[$key], $translations[$key], $locale.' has an untranslated value for '.$key);
                }
            }

        }
    }

    public function test_password_recovery_and_change_strings_are_translated_in_every_supported_locale(): void
    {
        $requiredKeys = [
            'Email address or phone number',
            'Enter your registered email address to receive a code by email, or an international phone number starting with + for SMS.',
            'Send reset code',
            'Temporary reset code',
            'Your one-time password reset code is :code. It expires in :minutes minutes.',
            'If you did not request a password reset, you can ignore this message.',
            'If an account matches these details, a password reset code has been sent to the registered contact.',
            'SMS password recovery is not configured. Please use your email address.',
            'Enter your phone number with the country code, starting with +.',
            'We could not send the SMS right now. Please try again or use email.',
            'Enter a valid email address or phone number.',
            'Current Password',
            'New Password',
            'Change Password',
            'Current password is incorrect.',
            'Password changed successfully.',
        ];

        $localeFiles = glob(resource_path('lang/*.json')) ?: [];
        $this->assertNotEmpty($localeFiles);
        $english = json_decode((string) file_get_contents(resource_path('lang/en.json')), true);

        foreach ($localeFiles as $localeFile) {
            $locale = basename($localeFile);
            $translations = json_decode((string) file_get_contents($localeFile), true);
            $this->assertIsArray($translations, $locale.' must be valid JSON.');

            foreach ($requiredKeys as $key) {
                $this->assertArrayHasKey($key, $translations, $locale.' is missing '.$key);
                $this->assertNotSame('', $translations[$key], $locale.' has an empty translation for '.$key);

                if ($locale !== 'en.json') {
                    $this->assertNotSame($english[$key], $translations[$key], $locale.' has an untranslated value for '.$key);
                }
            }

            $this->assertStringContainsString(':code', $translations['Your one-time password reset code is :code. It expires in :minutes minutes.']);
            $this->assertStringContainsString(':minutes', $translations['Your one-time password reset code is :code. It expires in :minutes minutes.']);
        }
    }
}
