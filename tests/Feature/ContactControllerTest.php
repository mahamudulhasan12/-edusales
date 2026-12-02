<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_and_contact_pages_show_their_requested_content(): void
    {
        $this->get(route('page', 'about'))
            ->assertOk()
            ->assertSee('How edusales works')
            ->assertSee('Follow edusales')
            ->assertSee('facebook.com/edusales');

        $this->get(route('page', 'contact'))
            ->assertOk()
            ->assertSee('Send us a message')
            ->assertSee('name="email"', false)
            ->assertSee('name="message"', false);
    }

    public function test_valid_contact_submission_sends_a_replyable_email(): void
    {
        Mail::fake();

        $response = $this->from(route('page', 'contact'))->post(route('contact.submit'), [
            'name' => 'Ayesha Rahman',
            'email' => 'ayesha@example.com',
            'message' => 'I have a question about a student package.',
        ]);

        $response->assertRedirect(route('page', 'contact'))
            ->assertSessionHas('success', 'Thanks for contacting edusales. Your message has been sent.');
        Mail::assertSent(ContactMessage::class, fn (ContactMessage $mail): bool => $mail->hasTo(config('contact.email'))
            && $mail->hasReplyTo('ayesha@example.com')
            && str_contains($mail->render(), 'I have a question about a student package.'));
    }

    public function test_contact_submission_requires_a_message_and_does_not_send_email(): void
    {
        Mail::fake();

        $response = $this->from(route('page', 'contact'))->post(route('contact.submit'), [
            'name' => 'Ayesha Rahman',
            'email' => 'ayesha@example.com',
        ]);

        $response->assertRedirect(route('page', 'contact'))
            ->assertSessionHasErrors(['message']);
        Mail::assertNothingSent();
    }
}
