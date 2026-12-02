<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureTwoFactorVerified;
use App\Mail\BookingReceivedMail;
use App\Mail\ContactMessageMail;
use App\Models\Booking;
use App\Models\ContactMessage;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Support\Html;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\PrivacyPolicySeeder;
use Database\Seeders\SeoPagesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Mail::fake();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        config(['aa.notify_email' => 'owner@example.com']);
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class, SeoPagesSeeder::class, PrivacyPolicySeeder::class]);
        Cache::flush();
    }

    private function payload(array $o = []): array
    {
        static $n = 0;
        $item = MenuItem::where('name', 'Karak Chai')->first();

        return array_merge([
            'name' => 'Sara Khan', 'phone' => '0301-1234567', 'email' => 'sara@example.com',
            'event_date' => now()->addDays(6)->toDateString(), 'event_type' => 'mehndi', 'area' => 'DHA', 'venue' => 'Rose Marquee',
            'guests' => 100, 'drinks' => [$item->id => 12], 'idempotency_token' => 'hard-'.(++$n),
        ], $o);
    }

    private function book(array $o = [])
    {
        Cache::flush(); // not testing the rate limit here

        return $this->from('/book-now')->post('/book-now', $this->payload($o));
    }

    // ---------------- headers ----------------

    public function test_security_headers_are_on_public_admin_and_error_pages(): void
    {
        foreach (['/', '/menu', '/control-panel/login', '/no-such-page', '/robots.txt'] as $path) {
            $r = $this->get($path);
            $r->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $this->assertStringContainsString('camera=()', $r->headers->get('Permissions-Policy'), $path);
        }
    }

    public function test_hsts_only_on_https_in_production(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';
        $this->withServerVariables(['HTTPS' => 'on'])->get('https://aaevents.example/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    // ---------------- HTML sanitizer ----------------

    public static function dangerousHtml(): array
    {
        return [
            'script tag' => ['<p>Hi</p><script>alert(1)</script>', ['<script', 'alert(1)']],
            'onclick' => ['<p onclick="steal()">Hi</p>', ['onclick', 'steal']],
            'javascript link' => ['<a href="javascript:alert(1)">x</a>', ['javascript:']],
            'obfuscated javascript link' => ['<a href="  jav&#x09;ascript:alert(1)">x</a>', ['javascript', 'alert']],
            'data link' => ['<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>', ['data:']],
            'protocol relative link' => ['<a href="//evil.example/x">x</a>', ['evil.example']],
            'iframe' => ['<iframe src="https://evil.example"></iframe><p>ok</p>', ['iframe', 'evil.example']],
            'img onerror' => ['<img src=x onerror=alert(1)>', ['<img', 'onerror']],
            'svg' => ['<svg onload=alert(1)><circle/></svg>', ['svg', 'onload']],
            'style tag' => ['<style>body{display:none}</style><p>ok</p>', ['<style', 'display:none']],
            'form' => ['<form action="//evil"><input name=x></form>', ['<form', '<input']],
            'comment' => ['<!-- secret --><p>ok</p>', ['secret']],
            'style attribute' => ['<p style="background:url(javascript:alert(1))">ok</p>', ['style=', 'javascript']],
            'other class' => ['<p class="fixed inset-0">ok</p>', ['class=']],
        ];
    }

    #[DataProvider('dangerousHtml')]
    public function test_sanitizer_removes_dangerous_html(string $input, array $mustNotContain): void
    {
        $out = Html::clean($input);
        foreach ($mustNotContain as $bad) {
            $this->assertStringNotContainsString($bad, $out, "output was: $out");
        }
    }

    public function test_sanitizer_keeps_normal_formatting_and_the_edit_me_box(): void
    {
        $out = Html::clean('<h2>Title</h2><p>Some <strong>bold</strong> and <em>italic</em> &amp; text.</p><ul><li>One</li></ul><a href="https://example.com/x?a=1&b=2">link</a> <a href="/menu">menu</a> <a href="mailto:a@b.co">mail</a> <a href="tel:+923001234567">call</a><p class="edit-me">[EDIT ME]</p><blockquote>Quote</blockquote>');

        foreach (['<h2>Title</h2>', '<strong>bold</strong>', '<em>italic</em>', '&amp; text', '<li>One</li>', 'href="https://example.com/x?a=1&amp;b=2"', 'href="/menu"', 'href="mailto:a@b.co"', 'href="tel:+923001234567"', '<p class="edit-me">[EDIT ME]</p>', '<blockquote>Quote</blockquote>', 'rel="noopener nofollow"'] as $ok) {
            $this->assertStringContainsString($ok, $out);
        }
        $this->assertSame('', Html::clean(null));
        $this->assertSame('', Html::clean('   '));
        $this->assertSame('<p>Café — ٹھیک ہے</p>', Html::clean('<p>Café — ٹھیک ہے</p>'), 'unicode survives');
    }

    public function test_malicious_page_text_cannot_run_scripts_on_the_public_site(): void
    {
        Page::where('slug', 'about')->first()->update(['content' => '<p>Safe</p><script>window.hacked=1</script><p onmouseover="x()">Hover</p>']);
        Page::where('slug', 'coffee-stall-dha-lahore')->first()->update(['content' => '<h2>Hi</h2><img src=x onerror=alert(1)><iframe src="//evil"></iframe>']);

        foreach (['/about', '/coffee-stall-dha-lahore'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('window.hacked', $html);
            $this->assertStringNotContainsString('onmouseover', $html);
            $this->assertStringNotContainsString('onerror', $html);
            $this->assertStringNotContainsString('//evil', $html);
        }
    }

    // ---------------- XSS escaping ----------------

    public function test_visitor_text_is_escaped_everywhere_it_is_shown(): void
    {
        $xss = '<img src=x onerror=alert(1)>';
        $this->book(['venue' => '"><script>alert(2)</script>', 'notes' => $xss.'<script>alert(3)</script>'])->assertSessionHasNoErrors();
        $b = Booking::firstOrFail();

        $page = $this->get(\Illuminate\Support\Facades\URL::signedRoute('booking.success', ['booking' => $b->reference]))->assertOk()->getContent();
        $this->assertStringNotContainsString('<img src=x onerror', $page);
        $this->assertStringNotContainsString('<script>alert(2)', $page);
        $this->assertStringContainsString('&lt;script&gt;alert(2)', $page);

        $mail = (new BookingReceivedMail($b))->render();
        $this->assertStringNotContainsString('<script>alert', $mail);
        $this->assertStringNotContainsString('<img src=x onerror', $mail);

        // the form re-shows what was typed after an error, escaped
        $html = $this->from('/book-now')->followingRedirects()->post('/book-now', $this->payload(['venue' => '"><script>alert(4)</script>', 'phone' => 'bad']))->getContent();
        $this->assertStringNotContainsString('<script>alert(4)', $html);

        $this->post('/contact', ['name' => '"><script>alert(5)</script>', 'email' => 'bad', 'message' => 'x']);
        $this->assertStringNotContainsString('<script>alert(5)', $this->followingRedirects()->get('/contact')->getContent());
    }

    // ---------------- mass assignment & injection ----------------

    public function test_visitors_cannot_set_hidden_booking_fields(): void
    {
        $this->book([
            'status' => 'confirmed', 'reference' => 'AAE-HACK-0001', 'internal_notes' => 'hacked', 'estimated_total' => 1, 'total_cups' => 999,
            'discount_percent' => 90, 'id' => 999, 'created_at' => '2001-01-01', 'ip_address' => '6.6.6.6', 'is_admin' => true,
        ])->assertSessionHasNoErrors();

        $b = Booking::firstOrFail();
        $this->assertSame('pending', $b->status->value);
        $this->assertMatchesRegularExpression('/^AAE-\d{4}-0001$/', $b->reference);
        $this->assertNull($b->internal_notes);
        $this->assertSame(12, $b->total_cups);
        $this->assertSame(0, $b->discount_percent);
        $this->assertNotSame(999, $b->id);
        $this->assertNotSame('6.6.6.6', $b->ip_address);
        $this->assertGreaterThan(now()->subMinute(), $b->created_at);
    }

    public function test_contact_form_cannot_set_hidden_fields_and_newlines_cannot_inject_email_headers(): void
    {
        $this->post('/contact', ['name' => "Eve\r\nBcc: attacker@example.com", 'email' => 'eve@example.com', 'message' => 'A normal message here.'])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('contact_messages', 0);
        $this->post('/contact', ['name' => "Eve\r\nSara", 'email' => 'eve@example.com', 'message' => 'A normal message here.', 'is_read' => 1, 'id' => 77])->assertSessionHasNoErrors();
        $m = ContactMessage::firstOrFail();
        $this->assertFalse($m->is_read);
        $this->assertStringNotContainsString("\n", $m->name);
        $this->assertStringNotContainsString("\r", $m->name);

        $mail = new ContactMessageMail($m);
        $this->assertStringNotContainsString("\n", $mail->envelope()->subject);

        // A header-injection attempt is refused by the name rules (no colon, @ or other symbols), and nothing is saved.
        $this->book(['name' => "Mal\r\nBcc: attacker@example.com"])->assertSessionHasErrors('name');
        $this->assertDatabaseCount('bookings', 0);
        // A plain line break inside an otherwise valid name is flattened to a space.
        $this->book(['name' => "Mal\r\nSara"])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString("\n", Booking::firstOrFail()->name);
    }

    // ---------------- uploads ----------------

    public function test_menu_photo_upload_rejects_svg_and_non_image_files(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs(User::factory()->superAdmin()->create());
        $cat = MenuItem::first()->menu_category_id;
        $base = ['menu_category_id' => $cat, 'name' => 'Test drink', 'price' => 100, 'is_active' => true];

        foreach ([
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            // (A PHP file renamed .jpg is rejected by content sniffing on real uploads; Laravel's fake files cannot simulate that.)
            UploadedFile::fake()->createWithContent('page.html', '<script>alert(1)</script>'),
        ] as $bad) {
            Livewire::test(\App\Filament\Resources\MenuItems\Pages\ManageMenuItems::class)
                ->callAction('create', $base + ['image' => [$bad]])->assertHasActionErrors(['image']);
        }
        $this->assertSame(0, MenuItem::where('name', 'Test drink')->count());

        Livewire::test(\App\Filament\Resources\MenuItems\Pages\ManageMenuItems::class)
            ->callAction('create', $base + ['image' => [UploadedFile::fake()->image('ok.png', 400, 400)]])->assertHasNoActionErrors();
        $this->assertSame(1, MenuItem::where('name', 'Test drink')->count());
    }

    public function test_gallery_upload_rejects_svg(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(\App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages::class)
            ->callAction('create', ['photos' => [UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>')]])->assertHasActionErrors(['photos']);
        $this->assertDatabaseCount('gallery_images', 0);
    }

    // ---------------- CSRF + rate limits ----------------

    public function test_every_form_carries_a_csrf_token(): void
    {
        foreach (['/book-now', '/contact'] as $path) {
            $html = $this->get($path)->getContent();
            preg_match_all('#<form[^>]*method="POST"[^>]*>(.*?)</form>#si', $html, $forms);
            $this->assertNotEmpty($forms[1], $path);
            foreach ($forms[1] as $f) {
                $this->assertStringContainsString('name="_token"', $f, "$path form without CSRF token");
            }
        }

        $u = User::factory()->superAdmin()->create();
        $html = $this->actingAs($u)->get('/control-panel/verify')->getContent();
        $this->assertSame(substr_count($html, '<form'), substr_count($html, 'name="_token"'));
    }

    public function test_csrf_middleware_is_active_for_the_public_forms(): void
    {
        $stack = collect(Route::getRoutes()->getByName('booking.store')->gatherMiddleware());
        $this->assertTrue($stack->contains('web') || $stack->contains(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class));
        $web = array_map(fn ($m) => class_basename(is_string($m) ? $m : get_debug_type($m)), app('router')->getMiddlewareGroups()['web']);
        $this->assertNotEmpty(array_intersect($web, ['VerifyCsrfToken', 'ValidateCsrfToken', 'PreventRequestForgery']), 'CSRF protection is in the web group: '.implode(', ', $web));
    }

    public function test_admin_login_is_rate_limited(): void
    {
        User::factory()->superAdmin()->create(['email' => 'boss@example.com']);

        $c = Livewire::test(\Filament\Auth\Pages\Login::class);
        foreach (range(1, 6) as $i) {
            $c->fillForm(['email' => 'boss@example.com', 'password' => 'wrong-'.$i])->call('authenticate');
        }
        $c->assertNotified(); // "Too many login attempts"
        $this->assertGuest();
    }

    // ---------------- two-step verification extras ----------------

    private function codeFor(User $user): string
    {
        $code = null;
        $this->actingAs($user)->get('/control-panel/verify')->assertOk();
        Mail::assertSent(\App\Mail\TwoFactorCodeMail::class, function ($m) use (&$code) {
            $code = $m->code;

            return true;
        });

        return $code;
    }

    public function test_code_can_be_typed_with_spaces_and_dashes_but_not_with_letters(): void
    {
        $u = User::factory()->superAdmin()->create();
        $code = $this->codeFor($u);

        $this->post(route('two-factor.verify'), ['code' => 'abcdef'])->assertSessionHasErrors('code');
        $this->post(route('two-factor.verify'), ['code' => substr($code, 0, 3).' - '.substr($code, 3)])->assertSessionHas(EnsureTwoFactorVerified::SESSION_KEY, $u->id);
    }

    public function test_one_admins_code_never_opens_another_admins_session(): void
    {
        $a = User::factory()->superAdmin()->create();
        $b = User::factory()->create();
        $codeA = $this->codeFor($a);
        Mail::fake();
        $this->flushSession();
        $this->codeFor($b);

        $this->actingAs($b)->post(route('two-factor.verify'), ['code' => $codeA])->assertSessionMissing(EnsureTwoFactorVerified::SESSION_KEY);
    }

    public function test_verifying_without_logging_in_first_goes_to_the_login_page(): void
    {
        $this->post(route('two-factor.verify'), ['code' => '123456'])->assertRedirect('/control-panel/login');
        $this->post(route('two-factor.resend'))->assertRedirect('/control-panel/login');
        $this->get('/control-panel/verify')->assertRedirect('/control-panel/login');
    }

    public function test_trusted_device_cookie_is_httponly_samesite_lax_and_secure_on_https(): void
    {
        $u = User::factory()->superAdmin()->create();
        $code = $this->codeFor($u);

        $res = $this->withServerVariables(['HTTPS' => 'on'])->actingAs($u)->post('https://localhost/control-panel/verify', ['code' => $code, 'remember_device' => '1']);
        $cookie = $res->getCookie(TwoFactorService::TRUST_COOKIE, false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertTrue($cookie->isSecure());
        $this->assertEqualsWithDelta(60 * 24 * 30, ($cookie->getExpiresTime() - time()) / 60, 5);
        $this->assertStringNotContainsString($code, $cookie->getValue());
    }

    // ---------------- booking edge cases ----------------

    public static function badBookingInputs(): array
    {
        return [
            'guests too many' => [['guests' => 50001], 'guests'],
            'guests zero' => [['guests' => 0], 'guests'],
            'guests text' => [['guests' => 'many'], 'guests'],
            'name too long' => [['name' => str_repeat('a', 101)], 'name'],
            'venue too long' => [['venue' => str_repeat('v', 201)], 'venue'],
            'notes too long' => [['notes' => str_repeat('n', 1501)], 'notes'],
            'other text too long' => [['event_type' => 'other', 'event_type_other' => str_repeat('x', 81)], 'event_type_other'],
            'email without domain' => [['email' => 'sara@'], 'email'],
            'drinks as text' => [['drinks' => 'lots'], 'drinks'],
            'drink name as key' => [['drinks' => ['abc' => 20]], 'drinks'],
            'negative cups' => [['drinks' => [1 => -5, 2 => 30]], 'drinks.0'],
            'decimal cups' => [['drinks' => [1 => '10.5']], 'drinks.1'],
            'too many cups of one drink' => [['drinks' => [1 => 2001]], 'drinks.1'],
            'date in words' => [['event_date' => 'next friday'], 'event_date'],
            'impossible date' => [['event_date' => '2031-02-31'], 'event_date'],
            'area outside list' => [['area' => 'Islamabad'], 'area'],
            'event type nonsense' => [['event_type' => '../../etc'], 'event_type'],
            'missing token' => [['idempotency_token' => ''], 'idempotency_token'],
        ];
    }

    #[DataProvider('badBookingInputs')]
    public function test_bad_booking_input_is_rejected_with_a_message_not_a_server_error(array $override, string $field): void
    {
        $res = $this->book($override);

        $res->assertSessionHasErrors();
        $this->assertDatabaseCount('bookings', 0);
        $this->assertNotSame(500, $res->getStatusCode());
    }

    public function test_unusual_but_valid_bookings_are_accepted_and_tidied_up(): void
    {
        $this->book(['name' => '  عائشہ خان  ', 'email' => 'SARA@Example.COM', 'phone' => '+92 301 1234567', 'guests' => 5000, 'event_date' => now()->addYears(2)->toDateString()])->assertSessionHasNoErrors();

        $b = Booking::firstOrFail();
        $this->assertSame('عائشہ خان', $b->name);
        $this->assertSame('03011234567', $b->phone);
        $this->assertSame(5000, $b->guests);
        $this->assertSame('sara@example.com', strtolower($b->email));
    }

    public function test_the_same_phone_formats_are_all_normalised_to_one_form(): void
    {
        foreach (['03011234567', '0301-1234567', '+923011234567', '923011234567', '+92 301 1234567'] as $phone) {
            Booking::query()->delete();
            $this->book(['phone' => $phone])->assertSessionHasNoErrors();
            $this->assertSame('03011234567', Booking::firstOrFail()->phone, $phone);
        }
    }

    // ---------------- privacy page, error pages, secrets ----------------

    public function test_privacy_policy_is_a_real_editable_page_with_a_clear_draft_notice(): void
    {
        $html = $this->get('/privacy-policy')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $this->assertStringContainsString('DRAFT', $html);
        $this->assertStringContainsString('edit-me', $html);
        foreach (['What information we collect', 'Cookies', 'YouTube', 'Your choices'] as $topic) {
            $this->assertStringContainsString($topic, $html);
        }
        $this->assertStringContainsString('/privacy-policy', $this->get('/sitemap.xml')->getContent());

        Page::where('slug', 'privacy-policy')->first()->update(['is_active' => false]);
        $this->get('/privacy-policy')->assertNotFound();
    }

    public function test_error_pages_are_friendly_and_never_leak_details(): void
    {
        config(['app.debug' => false]);
        foreach ([500 => 'Something went wrong', 503 => 'right back', 419 => 'This page expired', 429 => 'Too many tries'] as $code => $text) {
            Route::get("/_boom-$code", fn () => abort($code, 'SECRET-INTERNAL-DETAIL'));
            $r = $this->get("/_boom-$code")->assertStatus($code);
            $r->assertSee($text, false);
            $this->assertStringNotContainsString('SECRET-INTERNAL-DETAIL', $r->getContent());
            $this->assertStringNotContainsString('Stack trace', $r->getContent());
            $this->assertStringContainsString('noindex', $r->getContent());
        }
    }

    public function test_no_secrets_or_sample_passwords_are_in_the_project_files(): void
    {
        $root = base_path();
        $files = [];
        foreach (['app', 'config', 'database', 'resources', 'routes', 'bootstrap', 'public'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$dir", \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile() && preg_match('/\.(php|js|css|md|json|txt|htaccess|html|xml|svg)$|\.htaccess$/', $f->getFilename()) && ! str_contains($f->getPathname(), DIRECTORY_SEPARATOR.'build'.DIRECTORY_SEPARATOR) && ! str_contains($f->getPathname(), DIRECTORY_SEPARATOR.'filament'.DIRECTORY_SEPARATOR.'js') && ! str_contains($f->getPathname(), DIRECTORY_SEPARATOR.'storage')) {
                    $files[] = $f->getPathname();
                }
            }
        }
        foreach (['README.md', 'SEO_CHECKLIST.md', 'LAUNCH_CHECKLIST.md', '.env.example', 'composer.json', 'package.json'] as $f) {
            if (is_file("$root/$f")) {
                $files[] = "$root/$f";
            }
        }
        $this->assertNotEmpty($files);

        $patterns = [
            '/AAevents@123/', '/aneekkhokhar90/i', '/AKIA[0-9A-Z]{16}/', '/-----BEGIN (RSA |EC |OPENSSH )?PRIVATE KEY-----/',
            '/sk_live_[0-9a-zA-Z]{10,}/', '/^(MAIL_PASSWORD|DB_PASSWORD|ADMIN_PASSWORD|TURNSTILE_SECRET_KEY)=(?!your|the-|null)\S+/m',
            "/'password'\s*=>\s*'(?!\*|password-field|hashed)[^']{4,}'/",
        ];
        foreach ($files as $file) {
            $text = file_get_contents($file);
            foreach ($patterns as $p) {
                $this->assertDoesNotMatchRegularExpression($p, $text, 'secret-looking text in '.str_replace($root, '', $file));
            }
        }

        $this->assertMatchesRegularExpression('/^\.env\r?$/m', file_get_contents("$root/.gitignore"));
        $this->assertDoesNotMatchRegularExpression("/'password'\s*=>\s*'/", file_get_contents("$root/database/seeders/AdminUserSeeder.php"), 'no literal password in the admin seeder');
        $env = file_get_contents("$root/.env.example");
        $this->assertMatchesRegularExpression('/^APP_KEY=\s*$/m', $env);
        $this->assertMatchesRegularExpression('/^ADMIN_PASSWORD=\s*$/m', $env);
    }

    public function test_the_launch_commands_run(): void
    {
        $this->artisan('aa:mail-test', ['to' => 'me@example.com'])->expectsOutputToContain('NOT really sent')->assertExitCode(0);
        Mail::assertSent(\App\Mail\TestMail::class, fn ($m) => $m->hasTo('me@example.com'));

        $this->artisan('aa:check')->expectsOutputToContain('AA Events launch check')->assertExitCode(1); // local test environment is not "ready"
    }
}
