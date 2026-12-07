<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilePrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_private_information_is_visible_only_to_owner_and_can_be_published_independently(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $profile = $owner->profile()->create(['region' => 'Private Sample City', 'country' => 'Private Sample Country',
            'occupation' => 'Private Sample Occupation', 'show_location' => false, 'show_occupation' => false]);
        $url = route('profile.show', $owner->id);
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Private Sample City, Private Sample Country')
            ->assertSee('Private Sample Occupation')->assertSee('Only you');
        $this->actingAs($viewer)->get($url)->assertOk()->assertDontSee('Private Sample City')
            ->assertDontSee('Private Sample Country')->assertDontSee('Private Sample Occupation')
            ->assertDontSee('class="profile-basic-info"', false);
        $profile->update(['show_occupation' => true]);
        $this->get($url)->assertOk()->assertSee('Private Sample Occupation')->assertDontSee('Private Sample City');
        $profile->update(['show_location' => true, 'show_occupation' => false]);
        $this->get($url)->assertOk()->assertSee('Private Sample City, Private Sample Country')->assertDontSee('Private Sample Occupation');
    }

    public function test_edit_form_saves_and_validates_visibility_without_changing_other_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $other->profile()->create(['show_location' => true, 'show_occupation' => true]);
        $data = ['name' => $owner->name, 'username' => $owner->username, 'preferred_language' => 'en',
            'email' => 'updated-profile@example.com',
            'country' => 'Japan', 'region' => 'Tokyo', 'occupation' => 'Designer',
            'show_location' => '0', 'show_occupation' => '0', 'user_id' => $other->id];
        $this->actingAs($owner)->get(route('profile.edit'))->assertOk()
            ->assertSee('Profile visibility')
            ->assertSee('Account discovery')
            ->assertSee('id="email" name="email" type="email"', false)
            ->assertSee('id="phone_number" name="phone_number" type="tel"', false)
            ->assertSee('type="checkbox" id="allow_email_lookup"', false)
            ->assertSee('type="checkbox" id="allow_phone_lookup"', false)
            ->assertSee('Only me');
        $this->patch(route('profile.profile.update'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('updated-profile@example.com', $owner->fresh()->email);
        $profile = $owner->profile()->firstOrFail();
        $this->assertFalse($profile->show_location);
        $this->assertFalse($profile->show_occupation);
        $this->assertSame('Tokyo', $profile->region);
        $this->assertSame('Designer', $profile->occupation);
        $this->assertTrue($other->profile->show_location);
        $this->patch(route('profile.profile.update'), array_replace($data, ['show_location' => 'everyone', 'show_occupation' => 'secret']))
            ->assertSessionHasErrors(['show_location', 'show_occupation']);
        unset($data['show_location'], $data['show_occupation']);
        $this->patch(route('profile.profile.update'), $data)->assertSessionHasNoErrors();
        $this->assertFalse($profile->fresh()->show_location);
        $this->assertFalse($profile->fresh()->show_occupation);
        $this->patch(route('profile.profile.update'), $data + ['show_location' => '1', 'show_occupation' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue($profile->fresh()->show_location);
        $this->assertTrue($profile->fresh()->show_occupation);
    }

    public function test_contact_lookup_is_explicitly_opted_into_and_contact_details_stay_private(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $phoneNumber = '+1 (415) 555-0100';

        $this->actingAs($owner)
            ->patch(route('profile.profile.update'), [
                'name' => $owner->name,
                'username' => $owner->username,
                'preferred_language' => 'en',
                'phone_number' => $phoneNumber,
                'allow_email_lookup' => '1',
                'allow_phone_lookup' => '1',
            ])
            ->assertSessionHasNoErrors();

        $owner->refresh();
        $this->assertTrue($owner->allow_email_lookup);
        $this->assertTrue($owner->allow_phone_lookup);
        $this->assertSame('14155550100', $owner->phone_number_normalized);

        $this->actingAs($viewer)
            ->get(route('profile.show', $owner->id))
            ->assertOk()
            ->assertDontSee($owner->email)
            ->assertDontSee($phoneNumber)
            ->assertDontSee($owner->phone_number_normalized);
    }
}
