<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_contact_search_requires_opt_in_and_returns_no_contact_fields(): void
    {
        $viewer = User::factory()->create();
        $privateEmail = User::factory()->create([
            'email' => 'private-email@example.com',
            'username' => 'private_email',
        ]);
        $publicEmail = User::factory()->create([
            'email' => 'public-email@example.com',
            'username' => 'public_email',
            'phone_number' => '+1 (415) 555-0100',
            'phone_number_normalized' => '14155550100',
            'allow_email_lookup' => true,
        ]);
        $longEmail = str_repeat('a', 50).'@'.implode('.', array_fill(0, 8, 'subdomain')).'.example.com';
        $publicLongEmail = User::factory()->create([
            'email' => $longEmail,
            'allow_email_lookup' => true,
        ]);
        $privatePhone = User::factory()->create([
            'email' => 'private-phone@example.com',
            'username' => 'private_phone',
            'phone_number' => '+1 (212) 555-0199',
            'phone_number_normalized' => '12125550199',
            'allow_phone_lookup' => false,
        ]);
        $publicPhone = User::factory()->create([
            'email' => 'public-phone@example.com',
            'username' => 'public_phone',
            'phone_number' => '+1 (646) 555-0132',
            'phone_number_normalized' => '16465550132',
            'allow_phone_lookup' => true,
        ]);

        $this->actingAs($viewer)
            ->post(route('people.search'), ['query' => $privateEmail->email])
            ->assertOk()
            ->assertViewHas('people', fn ($people) => $people->isEmpty());

        $this->post(route('people.search'), ['query' => $publicEmail->email])
            ->assertOk()
            ->assertViewHas('people', fn ($people) => $this->containsPublicResult($people, $publicEmail));

        $this->post(route('people.search'), ['query' => $longEmail])
            ->assertOk()
            ->assertViewHas('people', fn ($people) => $this->containsPublicResult($people, $publicLongEmail));

        $this->post(route('people.search'), ['query' => $privatePhone->phone_number])
            ->assertOk()
            ->assertViewHas('people', fn ($people) => $people->isEmpty());

        $this->post(route('people.search'), ['query' => '+1-646-555-0132'])
            ->assertOk()
            ->assertViewHas('people', fn ($people) => $this->containsPublicResult($people, $publicPhone));
    }

    public function test_teachers_and_students_cannot_discover_or_follow_each_other(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'allow_email_lookup' => true,
        ]);
        $student = User::factory()->create([
            'role' => 'student',
            'allow_email_lookup' => true,
        ]);

        $this->actingAs($teacher)
            ->post(route('people.search'), ['query' => $student->email])
            ->assertOk()
            ->assertViewHas('people', fn ($people) => $people->isEmpty());

        $this->actingAs($student)
            ->post(route('people.search'), ['query' => $teacher->email])
            ->assertOk()
            ->assertViewHas('people', fn ($people) => $people->isEmpty());

        $this->actingAs($teacher)
            ->post(route('profile.follow', $student))
            ->assertForbidden();

        $this->actingAs($student)
            ->post(route('profile.follow', $teacher))
            ->assertForbidden();

        $this->assertDatabaseCount('follows', 0);
    }

    private function containsPublicResult($people, User $target): bool
    {
        $person = $people->firstWhere('id', $target->id);
        if (! $person) {
            return false;
        }

        $attributes = $person->getAttributes();

        return ! array_key_exists('email', $attributes)
            && ! array_key_exists('phone_number', $attributes)
            && ! array_key_exists('phone_number_normalized', $attributes)
            && ! array_key_exists('allow_email_lookup', $attributes)
            && ! array_key_exists('allow_phone_lookup', $attributes);
    }
}
