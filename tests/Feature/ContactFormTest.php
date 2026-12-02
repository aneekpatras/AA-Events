<?php

namespace Tests\Feature;

use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Rules\PakistaniPhone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['aa.notify_email' => 'owner@example.com']);
        Mail::fake();
    }

    private function valid(array $override = []): array
    {
        return array_merge([
            'name' => 'Sara Khan',
            'email' => 'sara@example.com',
            'phone' => '0301-1234567',
            'message' => 'We need a coffee stall for a mehndi in DHA.',
        ], $override);
    }

    public function test_valid_message_is_saved_and_the_admin_email_is_queued(): void
    {
        $this->post('/contact', $this->valid())
            ->assertRedirect(route('contact').'#contact-form')
            ->assertSessionHas('contact_sent');

        $this->assertDatabaseHas('contact_messages', ['email' => 'sara@example.com', 'phone' => '03011234567']);

        Mail::assertQueued(ContactMessageMail::class, fn ($m) => $m->hasTo('owner@example.com') && $m->hasReplyTo('sara@example.com'));
    }

    public function test_phone_is_optional(): void
    {
        $this->post('/contact', $this->valid(['phone' => '']))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('contact_messages', 1);
    }

    public function test_required_fields_and_formats_are_validated(): void
    {
        $this->from('/contact')->post('/contact', ['name' => '', 'email' => 'nope', 'message' => 'short', 'phone' => '12345'])
            ->assertSessionHasErrors(['name', 'email', 'message', 'phone']);

        $this->assertDatabaseCount('contact_messages', 0);
        Mail::assertNothingQueued();
    }

    public function test_honeypot_fakes_success_but_saves_and_sends_nothing(): void
    {
        $this->post('/contact', $this->valid(['website' => 'http://spam.example']))
            ->assertSessionHas('contact_sent') // the bot is told it worked...
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contact_messages', 0);
        Mail::assertNothingQueued();
    }

    public function test_rate_limit_blocks_the_third_message_in_a_minute_with_a_friendly_error(): void
    {
        RateLimiter::clear('contact-m|127.0.0.1');
        $this->post('/contact', $this->valid());
        $this->post('/contact', $this->valid());
        $this->from('/contact')->post('/contact', $this->valid())
            ->assertSessionHasErrors('message')
            ->assertRedirect('/contact');

        $this->assertDatabaseCount('contact_messages', 2);
    }

    public function test_message_is_saved_even_if_no_notification_email_is_configured(): void
    {
        config(['aa.notify_email' => null]);

        $this->post('/contact', $this->valid())->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contact_messages', 1);
        Mail::assertNothingQueued();
    }

    public function test_html_in_the_message_is_stored_as_text_and_escaped_in_the_email(): void
    {
        $this->post('/contact', $this->valid(['message' => '<script>alert(1)</script> hello there friend']));
        $html = (new ContactMessageMail(ContactMessage::first()))->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public static function phones(): array
    {
        return [
            ['0301-8160621', true], ['03018160621', true], ['+92 301 8160621', true], ['923018160621', true],
            ['0092 301 8160621', false], ['042-35761234', false], ['+923018160621', true], ['0301 816 0621', true], ['03018160621x', false], ['03018160621123456789012345678', false], ['030181606211', false], ['0301816062', false], ['+92301816062', false], ['+923018160621', true],
            ['12345', false], ['0201-8160621', false], ['+1 202 555 0100', false], ['0301816062', false], ['abcdefghijk', false],
        ];
    }

    #[DataProvider('phones')]
    public function test_pakistani_phone_rule(string $number, bool $valid): void
    {
        $failed = false;
        (new PakistaniPhone)->validate('phone', $number, function () use (&$failed) { $failed = true; });

        $this->assertSame($valid, ! $failed, $number);
    }
}
