<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\SettingsService;
use BackedEnum;
use App\Support\Colors;
use App\Support\YouTube;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/** One simple page with every website setting. Only the owner (Super Admin) can open it. */
class Settings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Website settings';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.settings';

    /** Every setting key this page manages. */
    public const KEYS = [
        'phone', 'whatsapp', 'email', 'notification_email', 'instagram', 'facebook', 'map_embed_url',
        'min_cups', 'min_lead_days', 'max_bookings_per_day', 'cancellation_policy', 'advance_payment_policy',
        'advance_percent', 'advance_round', 'refund_days', 'refund_text', 'advance_note', 'pay_intro', 'estimate_note',
        'footer_about', 'footer_tagline', 'footer_address', 'footer_hours', 'footer_copyright',
        'hero_video_enabled', 'hero_video_file', 'hero_video_url', 'hero_poster',
        'color_primary', 'color_accent', 'color_background', 'color_dark',
        'qe_button', 'qe_auto', 'qe_sound', 'qe_delay', 'qe_title', 'qe_intro',
        'seo_default_description', 'seo_default_og_image', 'google_analytics_id', 'search_console_code',
    ];

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public function getTitle(): string
    {
        return 'Website settings';
    }

    public function getSubheading(): ?string
    {
        return 'Change your phone number, booking rules and more. Press "Save settings" at the bottom when you are done.';
    }

    public function mount(): void
    {
        $settings = app(SettingsService::class);
        $values = [];
        foreach (self::KEYS as $key) {
            $values[$key] = match (true) {
                in_array($key, ['seo_default_og_image', 'hero_poster', 'hero_video_file'], true) => (($v = Setting::where('key', $key)->value('value')) ? [$v] : []),
                $key === 'hero_video_enabled' => (string) ($settings->all()[$key] ?? config('aa.hero_video_enabled')) === '1',
                in_array($key, ['qe_button', 'qe_auto', 'qe_sound'], true) => (string) ($settings->all()[$key] ?? '1') !== '0',
                $key === 'qe_delay' => $settings->qeDelay(),
                $key === 'qe_title' => $settings->qeTitle(),
                $key === 'qe_intro' => $settings->qeIntro(),
                $key === 'advance_round' => (string) ($settings->all()[$key] ?? config('aa.advance_round')) === '1',
                default => $settings->all()[$key] ?? config("aa.{$key}"),
            };
        }

        $hidden = $settings->footerHiddenLinks();
        $nav = \App\Models\Page::navLinks();
        $slugs = fn (array $rows) => array_map(fn ($l) => ltrim($l['path'], '/'), $rows);
        $values['footer_service_links'] = array_values(array_diff($slugs($nav['services']), $hidden));
        $values['footer_area_links'] = array_values(array_diff($slugs($nav['areas']), $hidden));

        $this->form->fill($values);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(1)->components([
            Section::make('Contact details')->description('Shown on your website and in emails.')->icon(Heroicon::OutlinedPhone)->columns(2)->schema([
                TextInput::make('phone')->label('Phone number')->required()->maxLength(30)->helperText('How it is shown to visitors. Example: 0301-8160621'),
                TextInput::make('whatsapp')->label('WhatsApp number')->required()->regex('/^92\d{10}$/')->maxLength(12)
                    ->validationMessages(['regex' => 'Write it with 92 at the start and no spaces, dashes or plus sign. Example: 923018160621'])
                    ->helperText('Numbers only, starting with 92 (no +, no spaces). Example: 923018160621. All WhatsApp buttons use this.'),
                TextInput::make('notification_email')->label('Email for new-booking alerts')->email()->maxLength(120)
                    ->helperText('Where we send "new booking" and "new message" emails. Visitors never see it. If empty, the address from the server setup is used.'),
                Textarea::make('map_embed_url')->label('Map on the Contact page (optional)')->rows(2)->columnSpanFull()
                    ->helperText('In Google Maps press Share → Embed a map → Copy HTML, then paste it here. Leave empty for no map.'),
            ]),
            Section::make('Booking rules')->icon(Heroicon::OutlinedClipboardDocumentCheck)->columns(3)->schema([
                TextInput::make('min_cups')->label('Smallest order')->required()->numeric()->integer()->minValue(1)->maxValue(1000)->suffix('cups')
                    ->helperText('Applies only when a customer chooses drinks. Customers can also send a request with no drinks at all.'),
                TextInput::make('min_lead_days')->label('Notice needed')->required()->numeric()->integer()->minValue(0)->maxValue(365)->suffix('days')
                    ->helperText('How many days from today the earliest bookable date is. Example: 2'),
                TextInput::make('max_bookings_per_day')->label('Most bookings in one day')->numeric()->integer()->minValue(1)->maxValue(100)
                    ->helperText('Leave empty for no limit. When a day is full, customers cannot pick it.'),
                Textarea::make('advance_payment_policy')->label('Advance payment rule')->rows(3)->columnSpan(3)
                    ->helperText('Shown on the booking form, the Terms page and in emails. Example: "A 30% advance is needed to confirm your booking." Replace anything that says [EDIT ME].'),
                Textarea::make('cancellation_policy')->label('Cancellation rule')->rows(3)->columnSpan(3)
                    ->helperText('Shown on the booking form, the Terms page and in emails. Example: "Free cancellation up to 7 days before the event." Replace anything that says [EDIT ME].'),
            ]),
            Section::make('Advance payment')->description('The advance a customer pays to reserve the date. It is worked out for you from the estimated total. Where to send the money is set under "Payment accounts".')->icon(Heroicon::OutlinedBanknotes)->columns(2)->schema([
                TextInput::make('advance_percent')->label('Advance')->required()->numeric()->integer()->minValue(30)->maxValue(100)->suffix('% of the estimate')
                    ->helperText('From 30 to 100. Example: 30 means a Rs. 10,000 estimate asks for Rs. 3,000.'),
                Toggle::make('advance_round')->label('Round the advance up to the next Rs. 100')->helperText('On: Rs. 3,050 becomes Rs. 3,100. Off: the exact amount is used.')->inline(false),
                TextInput::make('refund_days')->label('Refund if cancelled this many days before')->required()->numeric()->integer()->minValue(0)->maxValue(90)->suffix('days')
                    ->helperText('Example: 7. Used in {days} below.'),
                Textarea::make('refund_text')->label('Refund text')->rows(3)->required()->columnSpan(2)
                    ->helperText('Shown on the thank-you page, in emails and on the Terms page. Write {days} where the number of days should appear.'),
                Textarea::make('advance_note')->label('Note under the advance amount')->rows(2)->columnSpan(2)
                    ->helperText('Write {x} where the percentage should appear.'),
                Textarea::make('pay_intro')->label('"How to pay" intro')->rows(2)->columnSpan(2)
                    ->helperText('One or two sentences above your payment accounts.'),
                Textarea::make('estimate_note')->label('Note about the estimate')->rows(2)->columnSpan(2)
                    ->helperText('Shown in step 3 of the booking form and under the estimate.'),
            ]),
            Section::make('Quick enquiry popup')->description('The small "Quick enquiry" button at the bottom-left of your website and the box that opens from it.')->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->columns(2)->schema([
                Toggle::make('qe_button')->label('Show the button')->helperText('Switch off to hide the button and the popup everywhere.'),
                Toggle::make('qe_auto')->label('Open automatically once')->helperText('Opens by itself one time per visitor (not again for 30 days).'),
                Toggle::make('qe_sound')->label('Play a soft sound')->helperText('A tiny pop when a visitor taps the button, and a chime after sending.'),
                TextInput::make('qe_delay')->label('Wait before opening')->required()->numeric()->integer()->minValue(5)->maxValue(60)->suffix('seconds')
                    ->helperText('Between 5 and 60. Example: 12'),
                TextInput::make('qe_title')->label('Popup title')->maxLength(60)->helperText('Example: Quick enquiry'),
                TextInput::make('qe_intro')->label('Popup text')->maxLength(140)->helperText('One short line. Example: Leave your number and we will call you.'),
            ]),
            Section::make('Footer')->description('The bottom of every page of your website.')->icon(Heroicon::OutlinedRectangleGroup)->columns(2)->schema([
                Textarea::make('footer_about')->label('About text')->rows(2)->maxLength(300)->columnSpanFull()->helperText('The short text under your name in the footer.'),
                TextInput::make('footer_tagline')->label('Tagline')->maxLength(80)->helperText('Example: Chill · Sip · Repeat'),
                TextInput::make('footer_address')->label('Address line')->maxLength(150)->helperText('Example: Lahore, Pakistan. Shown under "Talk to us".'),
                TextInput::make('footer_hours')->label('Working hours (optional)')->maxLength(150)->helperText('Example: Daily 10 am to 10 pm. Leave empty to hide.'),
                TextInput::make('email')->label('Email shown to visitors')->email()->maxLength(120)
                    ->helperText('Optional. Leave empty if you do not want to show an email on the Contact page.'),
                TextInput::make('instagram')->label('Instagram link')->url()->maxLength(200)->helperText('The full link to your Instagram page. Example: https://instagram.com/aaevents'),
                TextInput::make('facebook')->label('Facebook link')->url()->maxLength(200)->helperText('The full link to your Facebook page.'),
                \Filament\Forms\Components\CheckboxList::make('footer_service_links')->label('Service links to show')->options(fn () => collect(\App\Models\Page::navLinks()['services'])->mapWithKeys(fn ($l) => [ltrim($l['path'], '/') => $l['title']])->all())->columns(2)->bulkToggleable()
                    ->helperText('Tick the links you want in the footer. Untick to hide a link (the page itself stays online).'),
                \Filament\Forms\Components\CheckboxList::make('footer_area_links')->label('Area links to show')->options(fn () => collect(\App\Models\Page::navLinks()['areas'])->mapWithKeys(fn ($l) => [ltrim($l['path'], '/') => $l['label']])->all())->columns(3)->bulkToggleable()
                    ->helperText('Same idea for the area links.'),
                TextInput::make('footer_copyright')->label('Copyright text')->maxLength(150)->columnSpanFull()->helperText('Write {year} where the year should appear. Example: © {year} AA Events. All rights reserved.'),
            ]),
            Section::make('Home page video')->description('A silent video that plays behind the words at the top of your home page.')->icon(Heroicon::OutlinedPlayCircle)->columns(1)->schema([
                Toggle::make('hero_video_enabled')->label('Show the video')->helperText('Switch off to show only the picture below. Visitors on slow connections or with "reduce motion" always see just the picture.'),
                FileUpload::make('hero_video_file')->label('Your own video file (best choice)')->disk('public')->directory('hero')->visibility('public')
                    ->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(25600)->maxFiles(1)
                    ->helperText('MP4 or WebM, up to 25 MB. For the fastest start and the sharpest picture: 1080p (1920 × 1080), a smooth 5 to 8 second loop, under 8 MB, with no sound. If you upload a file it is used first; the YouTube link below is only a backup.'),
                TextInput::make('hero_video_url')->label('YouTube link (backup)')->maxLength(1000)->live(onBlur: true)
                    ->afterStateUpdated(function ($state, Set $set) {
                        // Pasted embed code or any link format is replaced by the clean link straight away.
                        if (filled($state) && ($url = YouTube::canonicalUrl($state))) {
                            $set('hero_video_url', $url);
                        }
                    })
                    ->required(fn (Get $get) => (bool) $get('hero_video_enabled'))
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        if (filled($value) && YouTube::extractId($value) === null) {
                            $fail('No YouTube video was found in that. On YouTube press Share, then copy either the link or the Embed code, and paste it here.');
                        }
                    })
                    ->helperText(function (Get $get) {
                        $id = YouTube::extractId((string) $get('hero_video_url'));

                        return $id
                            ? "✓ Video found (code: {$id}). It will play muted and repeat. For a smooth look use a video with no talking."
                            : 'Paste a YouTube link or the embed code. Used only when no video file is uploaded above.';
                    }),
                FileUpload::make('hero_poster')->label('Picture shown first (poster)')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->disk('public')->directory('hero')->visibility('public')->maxSize(12288)
                    ->imageResizeMode('cover')->imageResizeTargetWidth('1600')->imageResizeTargetHeight('900')
                    ->helperText('Shown while the video loads, and if it cannot play. Use a landscape photo (1600 × 900 is ideal). If empty, the hero is a plain dark background. Best poster: the first frame of your video, so there is no jump.'),
            ]),
            Section::make('Website colours')->description('Change the colours of the whole website. Changes show on the website as soon as you press Save.')->icon(Heroicon::OutlinedSwatch)->columns(2)
                ->headerActions([
                    Action::make('resetColours')->label('Reset to original colours')->color('gray')->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->requiresConfirmation()->modalHeading('Go back to the original colours?')
                        ->modalDescription('The maroon, gold, cream and coffee colours come back. This is saved straight away.')
                        ->modalSubmitActionLabel('Yes, reset the colours')
                        ->action(fn (Settings $livewire) => $livewire->resetColours()),
                ])->schema([
                    ColorPicker::make('color_primary')->label('Main colour')->hex()->required()->regex('/^#[0-9A-Fa-f]{6}$/')->live(onBlur: true)
                        ->validationMessages(['regex' => 'Use a colour like #6B1F2A.'])->helperText('Buttons, headings and the top banners. Original: deep maroon.'),
                    ColorPicker::make('color_accent')->label('Accent colour')->hex()->required()->regex('/^#[0-9A-Fa-f]{6}$/')->live(onBlur: true)
                        ->validationMessages(['regex' => 'Use a colour like #C9A25B.'])->helperText('Gold lines, highlights and the yellow buttons. Original: gold.'),
                    ColorPicker::make('color_background')->label('Background')->hex()->required()->regex('/^#[0-9A-Fa-f]{6}$/')->live(onBlur: true)
                        ->validationMessages(['regex' => 'Use a colour like #FAF3E3.'])->helperText('The page background and light text. Original: cream.'),
                    ColorPicker::make('color_dark')->label('Dark colour')->hex()->required()->regex('/^#[0-9A-Fa-f]{6}$/')->live(onBlur: true)
                        ->validationMessages(['regex' => 'Use a colour like #2B1810.'])->helperText('Normal text and dark sections. Original: coffee brown.'),
                ]),
            Section::make('Google & sharing (SEO)')->description('Helps people find you on Google. You can leave these empty for now.')->icon(Heroicon::OutlinedMagnifyingGlass)->columns(2)->schema([
                Textarea::make('seo_default_description')->label('Default Google description')->rows(2)->maxLength(320)->columnSpanFull()
                    ->live(debounce: 300)
                    ->hint(fn ($state) => mb_strlen((string) $state).' / 155'.(mb_strlen((string) $state) > 155 ? ' - a little long, Google may cut it' : ''))
                    ->hintColor(fn ($state) => mb_strlen((string) $state) > 155 ? 'warning' : 'gray')
                    ->helperText('Used on pages that do not have their own. 1 or 2 sentences, about 155 letters.'),
                FileUpload::make('seo_default_og_image')->label('Default sharing picture')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->disk('public')->directory('seo')->visibility('public')->maxSize(12288)
                    ->imageResizeMode('cover')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('630')->columnSpanFull()
                    ->helperText('Shown when your link is shared on WhatsApp, Facebook or Google. Best size 1200 x 630. Leave empty to use the AA Events logo.'),
                TextInput::make('google_analytics_id')->label('Google Analytics ID')->regex('/^G-[A-Z0-9]{4,15}$/')->maxLength(20)->placeholder('G-XXXXXXXXXX')
                    ->validationMessages(['regex' => 'It starts with G- followed by letters and numbers, like G-ABC123XYZ.'])
                    ->helperText('Optional. Lets you see how many people visit. Starts with G-.'),
                TextInput::make('search_console_code')->label('Google Search Console code')->maxLength(120)->regex('/^[A-Za-z0-9_\-]*$/')
                    ->validationMessages(['regex' => 'Only paste the code itself (letters, numbers, - and _), not the whole tag.'])
                    ->helperText('Optional. Only the code from the "HTML tag" verification option (the part inside content="…").'),
            ]),
        ]);
    }

    /** Plain-English warnings when a chosen colour combination is hard to read (WCAG contrast). */
    public function contrastWarnings(): array
    {
        $c = [];
        foreach (Colors::DEFAULTS as $name => $default) {
            $v = (string) ($this->data['color_'.$name] ?? '');
            $c[$name] = Colors::isHex($v) ? $v : $default;
        }

        $checks = [
            ['Normal text on the background', $c['dark'], $c['background'], 4.5],
            ['Light text on the main colour (buttons and banners)', $c['background'], $c['primary'], 4.5],
            ['Dark text on the accent colour (yellow buttons)', $c['dark'], $c['accent'], 4.5],
            ['Light text on dark sections', $c['background'], $c['dark'], 4.5],
            ['Accent-coloured words on dark sections', $c['accent'], $c['dark'], 3.0],
        ];

        $warnings = [];
        foreach ($checks as [$label, $fg, $bg, $min]) {
            $ratio = Colors::contrast($fg, $bg);
            if ($ratio < $min) {
                $warnings[] = sprintf('%s is hard to read (score %.1f, it should be at least %s). Try colours that are more different from each other.', $label, $ratio, rtrim(rtrim(number_format($min, 1), '0'), '.'));
            }
        }

        return $warnings;
    }

    /** "Reset to original colours": restores the four design colours and saves them at once. */
    public function resetColours(): void
    {
        foreach (Colors::DEFAULTS as $name => $hex) {
            $this->data['color_'.$name] = $hex;
            Setting::updateOrCreate(['key' => 'color_'.$name], ['value' => $hex]);
        }

        SettingsService::flush();
        $this->form->fill($this->data);

        Notification::make()->success()->title('Original colours restored')->send();
    }

    public function save(): void
    {
        $data = $this->form->getState();

        foreach (self::KEYS as $key) {
            $value = $data[$key] ?? null;
            if (in_array($key, ['hero_video_enabled', 'advance_round', 'qe_button', 'qe_auto', 'qe_sound'], true)) {
                $value = $value ? '1' : '0';
            }
            if ($key === 'color_primary' || $key === 'color_accent' || $key === 'color_background' || $key === 'color_dark') {
                $value = strtoupper((string) $value);
            }
            if (in_array($key, ['seo_default_og_image', 'hero_poster', 'hero_video_file'], true)) {
                $value = is_array($value) ? (reset($value) ?: '') : ($value ?: '');
            }
            if ($key === 'hero_video_url' && filled($value)) {
                $value = YouTube::canonicalUrl((string) $value) ?? ''; // only a clean link is ever stored, never pasted HTML
            }
            Setting::updateOrCreate(['key' => $key], ['value' => is_null($value) ? '' : trim((string) $value)]);
        }

        // Footer links: store the ones that are switched OFF, so new pages show up by default.
        $nav = \App\Models\Page::navLinks();
        $slugs = fn (array $rows) => array_map(fn ($l) => ltrim($l['path'], '/'), $rows);
        $hidden = array_values(array_merge(
            array_diff($slugs($nav['services']), (array) ($data['footer_service_links'] ?? [])),
            array_diff($slugs($nav['areas']), (array) ($data['footer_area_links'] ?? [])),
        ));
        Setting::updateOrCreate(['key' => 'footer_hidden_links'], ['value' => json_encode($hidden)]);

        SettingsService::flush();

        Notification::make()->success()->title('Settings saved')->body('Your website now uses the new settings.')->send();
    }
}
