<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_profile_displays_saved_details_and_profile_link(): void
    {
        $customer = User::factory()->create([
            'name' => 'Profile Customer',
            'email' => 'profile@example.com',
            'phone' => '01700000000',
            'address' => '12 Profile Road',
            'description' => 'Profile description text',
        ]);

        $this->actingAs($customer)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Registration Information')
            ->assertSee('Profile Customer')
            ->assertSee('profile@example.com')
            ->assertSee('01700000000')
            ->assertSee('12 Profile Road')
            ->assertSee('Profile description text')
            ->assertSee(route('profile.edit'), false)
            ->assertSee('profile-overview-information', false)
            ->assertSee('profile-actions', false)
            ->assertSee(route('shop'), false)
            ->assertSee('View Products')
            ->assertDontSee('Full name')
            ->assertDontSee('Email address')
            ->assertDontSee('Phone number')
            ->assertDontSee('Address')
            ->assertDontSee('Description')
            ->assertDontSee('Not provided')
            ->assertDontSee('name="profile-name"', false)
            ->assertSee('title="My profile"', false)
            ->assertDontSee('title="Login"', false);
    }

    public function test_customer_can_open_the_edit_page_from_the_profile(): void
    {
        $customer = User::factory()->create([
            'name' => 'Editable Customer',
            'email' => 'editable@example.com',
            'phone' => '01700000014',
        ]);

        $this->actingAs($customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Edit Registration Information')
            ->assertSee('value="Editable Customer"', false)
            ->assertSee('value="editable@example.com"', false)
            ->assertSee('name="description"', false)
            ->assertSee(route('profile.update'), false);
    }

    public function test_customer_can_update_profile_information_and_keep_their_login_contact(): void
    {
        $customer = User::factory()->create([
            'name' => 'Original Customer',
            'email' => 'original@example.com',
            'phone' => '01700000010',
        ]);

        $this->actingAs($customer)
            ->patch(route('profile.update'), [
                'name' => 'Updated Customer',
                'email' => 'updated@example.com',
                'phone' => '01800-000011',
                'address' => '88 New Market Road',
                'description' => 'I am a student.',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Updated Customer',
            'email' => 'updated@example.com',
            'phone' => '01800000011',
            'address' => '88 New Market Road',
            'description' => 'I am a student.',
        ]);
    }

    public function test_customer_must_keep_at_least_one_email_or_phone_for_login(): void
    {
        $customer = User::factory()->create([
            'email' => null,
            'phone' => '01700000012',
        ]);

        $this->actingAs($customer)
            ->from(route('profile'))
            ->patch(route('profile.update'), [
                'name' => 'Phone Customer',
                'email' => '',
                'phone' => '',
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors([
                'email' => 'Provide at least one email or phone number.',
                'phone' => 'Provide at least one email or phone number.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'email' => null,
            'phone' => '01700000012',
        ]);
    }

    public function test_customer_cannot_update_profile_with_another_users_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $customer = User::factory()->create([
            'email' => 'customer@example.com',
            'phone' => '01700000013',
        ]);

        $this->actingAs($customer)
            ->from(route('profile'))
            ->patch(route('profile.update'), [
                'name' => $customer->name,
                'email' => 'taken@example.com',
                'phone' => $customer->phone,
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHasErrors(['email' => 'The email has already been taken.']);

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'email' => 'customer@example.com',
        ]);
    }

    public function test_new_registration_redirects_to_the_customer_profile(): void
    {
        $this->post(route('register'), [
            'name' => 'Registered Customer',
            'contact' => 'registered@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('profile'));

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Registered Customer')
            ->assertSee('registered@example.com')
            ->assertDontSee('Phone number')
            ->assertDontSee('Address')
            ->assertDontSee('Not provided');
    }

    public function test_customer_can_upload_a_profile_image(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->patch(route('profile.photo'), [
                'profile_image' => UploadedFile::fake()->image('avatar.png'),
            ])
            ->assertRedirect(route('profile'))
            ->assertSessionHas('success');

        $customer->refresh();

        $this->assertNotNull($customer->profile_image);
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'profile_image' => $customer->profile_image,
        ]);
        Storage::disk('public')->assertExists($customer->profile_image);
    }

    public function test_customer_cannot_upload_a_non_image_as_a_profile_photo(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->patch(route('profile.photo'), [
                'profile_image' => UploadedFile::fake()->create('avatar.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors(['profile_image']);

        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'profile_image' => null,
        ]);
        Storage::disk('public')->assertEmpty();
    }

    public function test_guest_cannot_open_a_customer_profile(): void
    {
        $this->get(route('profile'))
            ->assertRedirect(route('login'));
    }
}
