<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\QuickEnquiry;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The same field rules on Book Now, Quick enquiry and Contact. The server rules are the source of truth. */
class InputValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        config(['aa.turnstile.secret' => null, 'aa.turnstile.site_key' => null]);
        $this->seed([MenuSeeder::class, ContentSeeder::class]);
    }

    private function base(string $form): array
    {
        static $n = 0;

        return match ($form) {
            'booking' => ['name' => 'Sara Khan', 'phone' => '03011234567', 'email' => 'sara@example.com', 'event_date' => now()->addDays(6)->toDateString(),
                'event_type' => 'mehndi', 'area' => 'DHA', 'venue' => 'Rose Marquee, Phase 5', 'guests' => 150, 'notes' => 'Evening', 'idempotency_token' => 'tok-'.(++$n)],
            'quick' => ['name' => 'Sara Khan', 'phone' => '03011234567', 'email' => 'sara@example.com'],
            'contact' => ['name' => 'Sara Khan', 'phone' => '03011234567', 'email' => 'sara@example.com', 'message' => 'I would like drinks for my event.'],
        };
    }

    private function submit(string $form, array $o = [])
    {
        Cache::store('array')->flush(); // not rate limited unless a test says so
        $url = ['booking' => '/book-now', 'quick' => '/quick-enquiry', 'contact' => '/contact'][$form];

        // Accept: JSON makes a failed validation come back as 422 with the field errors, which is easy to assert on.
        return $this->withHeader('Accept', 'application/json')->post($url, array_merge($this->base($form), $o));
    }

    private function fieldsFor(string $form, array $cases): array
    {
        return array_map(fn ($c) => [$form, ...$c], $cases);
    }

    public static function rules(): array
    {
        $cases = [
            'valid' => [[], null],
            'name 60 chars ok' => [['name' => str_repeat('a', 60)], null],
            'name 61 chars' => [['name' => str_repeat('a', 61)], 'name'],
            'name 1 char' => [['name' => 'A'], 'name'],
            'name with digits' => [['name' => 'Sara 123'], 'name'],
            'name with symbols' => [['name' => 'Sara <b>@#'], 'name'],
            'name urdu ok' => [['name' => 'عائشہ خان'], null],
            'name apostrophe hyphen dot ok' => [['name' => "Anne-Marie O'Brien Jr."], null],
            'phone 03 ok' => [['phone' => '03211234567'], null],
            'phone 10 digits' => [['phone' => '0301123456'], 'phone'],
            'phone 12 digits' => [['phone' => '030112345678'], 'phone'],
            'phone 30 digits' => [['phone' => str_repeat('3', 30)], 'phone'],
            'phone letters' => [['phone' => '0301abcdefg'], 'phone'],
            'phone not a mobile' => [['phone' => '04235761234'], 'phone'],
            'phone +92 ok' => [['phone' => '+923011234567'], null],
            'phone 92 ok' => [['phone' => '923011234567'], null],
            'phone +92 with 9 digits' => [['phone' => '+92301123456'], 'phone'],
            'email bad' => [['email' => 'kjhsdfkjh'], 'email'],
            'email 101 chars' => [['email' => str_repeat('a', 90).'@example.com'], 'email'],
            'email ok' => [['email' => 'sara.k@example.com'], null],
        ];

        return $cases;
    }

    public static function allForms(): array
    {
        $rows = [];
        foreach (['booking', 'quick', 'contact'] as $form) {
            foreach (self::rules() as $label => [$override, $errorField]) {
                $rows["$form: $label"] = [$form, $override, $errorField];
            }
        }

        return $rows;
    }

    #[DataProvider('allForms')]
    public function test_shared_field_rules(string $form, array $override, ?string $errorField): void
    {
        $res = $this->submit($form, $override);

        if ($errorField) {
            $res->assertStatus(422)->assertJsonValidationErrors($errorField);
            $this->assertSame(0, Booking::count() + QuickEnquiry::count() + ContactMessage::count());
        } else {
            $this->assertNotSame(422, $res->getStatusCode(), $res->getContent());
        }
    }

    public function test_plus_92_phone_is_saved_as_03_on_all_three_forms(): void
    {
        foreach (['booking' => Booking::class, 'quick' => QuickEnquiry::class, 'contact' => ContactMessage::class] as $form => $model) {
            $this->submit($form, ['phone' => '+92 301 1234567'])->assertStatus($form === 'quick' ? 200 : 302);
            $this->assertSame('03011234567', $model::firstOrFail()->phone, $form);
            $model::query()->delete();
            $this->submit($form, ['phone' => '923011234567']);
            $this->assertSame('03011234567', $model::firstOrFail()->phone, $form);
            $model::query()->delete();
        }
    }

    public function test_email_is_optional_on_booking_and_quick_but_required_on_contact(): void
    {
        $this->assertNotSame(422, $this->submit('booking', ['email' => ''])->getStatusCode());
        $this->assertNotSame(422, $this->submit('quick', ['email' => ''])->getStatusCode());
        $this->submit('contact', ['email' => ''])->assertStatus(422)->assertJsonValidationErrors('email');
    }

    public static function guestCases(): array
    {
        return [
            'guests 1 ok' => [1, false], 'guests 50000 ok' => [50000, false], 'guests 50001' => [50001, true], 'guests 0' => [0, true],
            'guests negative' => [-5, true], 'guests decimal' => ['10.5', true], 'guests plus sign' => ['+5', true],
            'guests exponent' => ['1e3', true], 'guests the long junk' => ['5678909876543234567888e777823456734', true],
            'guests text' => ['many', true], 'guests 6 digits' => [100000, true],
        ];
    }

    #[DataProvider('guestCases')]
    public function test_guests_must_be_a_whole_number_from_1_to_50000(mixed $guests, bool $bad): void
    {
        $res = $this->submit('booking', ['guests' => $guests]);
        $bad ? $res->assertStatus(422)->assertJsonValidationErrors('guests') : $this->assertNotSame(422, $res->getStatusCode(), $res->getContent());
        $this->assertSame($bad ? 0 : 1, Booking::count());
    }

    public static function textLimits(): array
    {
        return [
            'booking area other 60 ok' => ['booking', ['area' => '__other', 'area_other' => str_repeat('a', 60)], null],
            'booking area other 61' => ['booking', ['area' => '__other', 'area_other' => str_repeat('a', 61)], 'area_other'],
            'booking event other 60 ok' => ['booking', ['event_type' => 'other', 'event_type_other' => str_repeat('a', 60)], null],
            'booking event other 61' => ['booking', ['event_type' => 'other', 'event_type_other' => str_repeat('a', 61)], 'event_type_other'],
            'booking venue 200 ok' => ['booking', ['venue' => str_repeat('v', 200)], null],
            'booking venue 201' => ['booking', ['venue' => str_repeat('v', 201)], 'venue'],
            'booking notes 1000 ok' => ['booking', ['notes' => str_repeat('n', 1000)], null],
            'booking notes 1001' => ['booking', ['notes' => str_repeat('n', 1001)], 'notes'],
            'quick event other 60 ok' => ['quick', ['event_type' => 'other', 'event_type_other' => str_repeat('a', 60)], null],
            'quick event other 61' => ['quick', ['event_type' => 'other', 'event_type_other' => str_repeat('a', 61)], 'event_type_other'],
            'contact message 1000 ok' => ['contact', ['message' => str_repeat('m', 1000)], null],
            'contact message 1001' => ['contact', ['message' => str_repeat('m', 1001)], 'message'],
        ];
    }

    #[DataProvider('textLimits')]
    public function test_free_text_limits(string $form, array $override, ?string $errorField): void
    {
        $res = $this->submit($form, $override);
        $errorField ? $res->assertStatus(422)->assertJsonValidationErrors($errorField) : $this->assertNotSame(422, $res->getStatusCode(), $res->getContent());
    }

    public function test_input_is_kept_and_errors_shown_under_the_field_after_a_server_error(): void
    {
        $html = $this->from('/book-now')->followingRedirects()->post('/book-now', $this->base('booking') + [])->getContent();
        Cache::store('array')->flush();
        $html = $this->from('/book-now')->followingRedirects()->post('/book-now', array_merge($this->base('booking'), ['phone' => '0301123', 'guests' => 50001, 'name' => 'Sara Khan']))->getContent();
        $this->assertStringContainsString('id="phone-error"', $html);
        $this->assertStringContainsString('id="guests-error"', $html);
        $this->assertStringContainsString('value="0301123"', $html);
        $this->assertStringContainsString('value="Sara Khan"', $html);
    }

    public function test_forms_have_matching_client_side_attributes(): void
    {
        $booking = $this->get('/book-now')->getContent();
        foreach (['maxlength="60"', 'maxlength="13"', 'inputmode="numeric"', 'placeholder="03011234567"', 'maxlength="100"', 'max="50000"', 'data-int-max="50000"', 'maxlength="200"', 'maxlength="1000"'] as $needle) {
            $this->assertStringContainsString($needle, $booking, "booking: $needle");
        }
        $contact = $this->get('/contact')->getContent();
        foreach (['maxlength="60"', 'maxlength="13"', 'placeholder="03011234567"', 'maxlength="100"', 'maxlength="1000"'] as $needle) {
            $this->assertStringContainsString($needle, $contact, "contact: $needle");
        }
        $quick = $this->get('/')->getContent();
        foreach (['maxlength="60"', 'maxlength="13"', 'placeholder="03011234567"', 'maxlength="100"', 'data-filter="phone"', 'data-filter="name"'] as $needle) {
            $this->assertStringContainsString($needle, $quick, "quick: $needle");
        }
    }

    public function test_old_format_phone_numbers_still_display_and_link_to_whatsapp(): void
    {
        $this->submit('booking');
        $b = Booking::firstOrFail();
        Booking::whereKey($b->id)->update(['phone' => '042-35761234', 'guests' => 7000]); // saved under the old rules
        $b->refresh();
        $this->assertSame('042-35761234', $b->phone);
        $this->assertSame('924235761234', $b->whatsappNumber());
        $this->assertSame('923011234567', \App\Rules\PakistaniPhone::international('03011234567'));
        $this->assertSame('923011234567', \App\Rules\PakistaniPhone::international('+92 301 1234567'));
    }
}
