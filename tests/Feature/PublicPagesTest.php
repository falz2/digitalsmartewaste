<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Illuminate\Mail\Message;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_home_about_and_contact_pages_are_public_and_linked(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Kampala Deserves')
            ->assertSee(route('transparency'))
            ->assertSee(route('reports.create'));

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Built for Kampala.')
            ->assertSee('Why CleanKampala?');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Makerere University Business School')
            ->assertSee('cleankampala@mubs.ac.ug')
            ->assertSee(route('contact.send'));
    }

    public function test_contact_form_validates_and_sends_a_message_to_the_configured_inbox(): void
    {
        config(['services.clean_kampala.contact_email' => 'contact@example.test']);
        Mail::shouldReceive('raw')
            ->once()
            ->withArgs(function (string $body, callable $configure): bool {
                $mail = \Mockery::mock(Message::class);
                $mail->shouldReceive('to')->once()->with('contact@example.test')->andReturnSelf();
                $mail->shouldReceive('replyTo')->once()->with('resident@example.test', 'Kampala Resident')->andReturnSelf();
                $mail->shouldReceive('subject')->once()->with('CleanKampala website contact')->andReturnSelf();
                $configure($mail);

                return str_contains($body, 'Name: Kampala Resident')
                    && str_contains($body, 'Please help with a missed collection.');
            });

        $this->post(route('contact.send'), [
            'name' => 'Kampala Resident',
            'email' => 'resident@example.test',
            'topic' => 'Missed collection',
            'message' => 'Please help with a missed collection.',
        ])
            ->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        $this->from(route('contact'))
            ->post(route('contact.send'), [
                'name' => 'Kampala Resident',
                'email' => 'not-an-email',
                'topic' => 'Question',
                'message' => 'A question for the team.',
            ])
            ->assertRedirect(route('contact'))
            ->assertSessionHasErrors('email');
    }
}
