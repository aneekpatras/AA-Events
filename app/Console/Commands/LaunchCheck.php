<?php

namespace App\Console\Commands;

use App\Models\Page;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/** A quick health check you can run on the live server: `php artisan aa:check` */
class LaunchCheck extends Command
{
    protected $signature = 'aa:check';

    protected $description = 'Check that the website is ready for the public (settings, security, content)';

    private int $fails = 0;
    private int $warns = 0;

    public function handle(): int
    {
        $this->line('');
        $this->info('AA Events launch check');
        $this->line(str_repeat('-', 60));

        $url = (string) config('app.url');
        $this->check(app()->environment('production'), 'APP_ENV is "production"', 'APP_ENV is "'.config('app.env').'". On the live site set APP_ENV=production.', 'fail');
        $this->check(! config('app.debug'), 'APP_DEBUG is off', 'APP_DEBUG is ON. Visitors could see secret details in error pages. Set APP_DEBUG=false.', 'fail');
        $this->check(filled(config('app.key')), 'APP_KEY is set', 'APP_KEY is empty. Run: php artisan key:generate', 'fail');
        $this->check(str_starts_with($url, 'https://') && ! preg_match('#(localhost|127\.0\.0\.1|\.test|\.local)#', $url), "APP_URL is a real https address ({$url})", "APP_URL is \"{$url}\". Set it to your real address, for example https://www.aaevents.pk", 'fail');
        $this->check(! in_array(config('mail.default'), ['log', 'array'], true), 'Emails are really sent (MAIL_MAILER='.config('mail.default').')', 'MAIL_MAILER is "'.config('mail.default').'": customers get NO emails. Set up SMTP, then run php artisan aa:mail-test you@gmail.com', 'fail');
        $this->check(! str_ends_with((string) config('mail.from.address'), '@example.com'), 'MAIL_FROM_ADDRESS is your own address', 'MAIL_FROM_ADDRESS is still a placeholder (@example.com).', 'warn');
        $this->check(filled(config('aa.notify_email')) || filled(Setting::where('key', 'notification_email')->value('value')), 'A notification email is set (new-booking alerts)', 'No notification email: set ADMIN_NOTIFICATION_EMAIL in .env or Settings > Email for new-booking alerts.', 'fail');
        $this->check(config('queue.default') === 'database', 'Queue uses the database (cron-friendly)', 'QUEUE_CONNECTION is "'.config('queue.default').'". Use "database" on shared hosting.', 'warn');
        $this->check(config('session.secure') === true, 'Session cookie is secure-only (SESSION_SECURE_COOKIE=true)', 'Set SESSION_SECURE_COOKIE=true once your site runs on https.', 'warn');
        $this->check(! config('aa.gallery_placeholders'), 'Gallery placeholders are off (GALLERY_PLACEHOLDERS=false)', 'GALLERY_PLACEHOLDERS is on: visitors see placeholder pictures if you have no photos.', 'warn');
        $this->check(is_link(public_path('storage')) || is_dir(public_path('storage')), 'Uploaded photos are reachable (storage link)', 'Missing public/storage. Run: php artisan storage:link (or copy storage/app/public to public/storage).', 'fail');
        $this->check(is_writable(storage_path()) && is_writable(base_path('bootstrap/cache')), 'storage/ and bootstrap/cache/ are writable', 'storage/ or bootstrap/cache/ is not writable. Set permissions to 775.', 'fail');
        $this->check(! is_dir(base_path('vendor/fakerphp')) && ! is_dir(base_path('vendor/phpunit')), 'No development packages on the server', 'Development packages are installed. Run: composer install --no-dev --optimize-autoloader', 'warn');
        $this->check(config('app.admin_path') !== 'admin', 'Admin address is not the obvious /admin (it is /'.config('app.admin_path').')', 'Admin address is /admin. Set ADMIN_PATH to something less obvious.', 'warn');
        $this->check(blank(env('ADMIN_PASSWORD')), 'ADMIN_PASSWORD is removed from .env', 'ADMIN_PASSWORD is still in .env. After the first login, delete that line (and change the password in the panel if needed).', 'warn');

        try {
            $this->check(User::count() > 0, 'An admin account exists', 'No admin account. Run: php artisan db:seed --class=AdminUserSeeder', 'fail');
            $this->check(! User::where('email', 'admin@aaevents.pk')->orWhere('email', 'admin@example.com')->exists(), 'Admin email is not a sample address', 'An admin account still uses a sample email address.', 'warn');

            $placeholders = Page::where('content', 'like', '%EDIT ME%')->count() + Setting::where('value', 'like', '%EDIT ME%')->count();
            $this->check($placeholders === 0, 'No [EDIT ME] text left', "{$placeholders} item(s) still say [EDIT ME] (About, Privacy Policy, cancellation / advance payment rules).", 'warn');
            $this->check(Page::where('content', 'like', '%[DRAFT%')->count() === 0, 'Privacy Policy draft box removed', 'The Privacy Policy still has its [DRAFT] box. Review the text, then delete the box.', 'warn');

            $accounts = \App\Models\PaymentAccount::count();
            $this->check($accounts > 0, 'Payment accounts are set up (for the advance)', 'No payment accounts: customers cannot see where to send the advance. Add one under Payment accounts in the control panel.', 'warn');
            $dummy = \App\Models\PaymentAccount::where('account_title', 'like', '%DUMMY%')->orWhere('bank_name', 'like', '%DUMMY%')->count();
            $this->check($dummy === 0, 'No DUMMY payment accounts', "{$dummy} payment account(s) still say DUMMY. Customers would be asked to pay into fake details: replace them under Payment accounts.", 'warn');

            $samples = Testimonial::where('name', 'like', 'Sample Customer%')->count();
            $this->check($samples === 0, 'No sample customer reviews', "{$samples} sample review(s) are still on the website. Delete them (Customer reviews).", 'warn');

            foreach (['instagram', 'facebook'] as $key) {
                $v = (string) (Setting::where('key', $key)->value('value') ?: config("aa.{$key}"));
                $this->check(trim((string) parse_url($v, PHP_URL_PATH), '/') !== '', ucfirst($key).' link is your real page', ucfirst($key)." link is still the generic \"{$v}\". Set it in Settings.", 'warn');
            }

            $jobs = DB::table('jobs')->count();
            $failed = DB::table('failed_jobs')->count();
            $this->check($failed === 0, 'No failed email jobs', "{$failed} email job(s) failed. See storage/logs/laravel.log; retry with: php artisan queue:retry all", 'warn');
            $this->line("  info: {$jobs} email job(s) waiting in the queue (the cron job sends them).");
        } catch (Throwable $e) {
            $this->check(false, 'Database reachable', 'Could not read the database: '.$e->getMessage(), 'fail');
        }

        $this->line(str_repeat('-', 60));
        $this->line($this->fails ? "<fg=red>{$this->fails} problem(s) to fix</>, {$this->warns} warning(s)." : "<fg=green>No blocking problems.</> {$this->warns} warning(s) to review.");

        return $this->fails ? self::FAILURE : self::SUCCESS;
    }

    private function check(bool $ok, string $good, string $bad, string $level): void
    {
        if ($ok) {
            $this->line("  <fg=green>PASS</> {$good}");

            return;
        }

        $level === 'fail' ? $this->fails++ : $this->warns++;
        $this->line($level === 'fail' ? "  <fg=red>FAIL</> {$bad}" : "  <fg=yellow>WARN</> {$bad}");
    }
}