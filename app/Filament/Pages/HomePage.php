<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\HomeContent;
use App\Services\ImageService;
use App\Services\SettingsService;
use App\Support\HomeDefaults;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Slider;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Storage;

/** One simple form for the whole home page: words, buttons, section order and the final call-to-action picture. */
class HomePage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Home page';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.home-editor';

    public ?array $data = [];

    public function getTitle(): string
    {
        return 'Home page';
    }

    public function getSubheading(): ?string
    {
        return 'Change the words, buttons and pictures of your home page, and the order of its sections. Press "Save home page" at the bottom.';
    }

    public function mount(): void
    {
        $c = app(HomeContent::class)->get();
        $s = $c['sections'];
        $data = $s;

        $data['order'] = array_map(fn ($k) => ['key' => $k], $c['order']);
        $data['marquee']['phrases'] = array_map(fn ($p) => ['text' => is_array($p) ? ($p['text'] ?? '') : $p], array_values((array) $s['marquee']['phrases']));
        foreach ([1, 2, 3, 4] as $i) {
            $data['hero']['badge'.$i] = $s['hero']['badges'][$i - 1] ?? '';
        }
        $data['cta']['image'] = $s['cta']['image'] ? [$s['cta']['image']] : [];

        $this->form->fill($data);
    }

    private function toggle(string $key): Toggle
    {
        return Toggle::make("{$key}.enabled")->label('Show this section')->helperText('Switch off to hide it from the home page without losing your words.');
    }

    private function rich(string $name, string $label, string $hint): RichEditor
    {
        return RichEditor::make($name)->label($label)->toolbarButtons(['bold', 'italic', 'link', 'undo', 'redo'])->helperText($hint);
    }

    private function link(string $name, string $label): TextInput
    {
        return TextInput::make($name)->label($label)->maxLength(300)
            ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                if (filled($value) && ! HomeContent::isValidLink((string) $value)) {
                    $fail('Use a page like /menu, a full link starting with https://, or tel: / mailto:.');
                }
            })
            ->helperText('Example: /menu or /book-now or https://example.com');
    }

    public function form(Schema $schema): Schema
    {
        $text = fn (string $n, string $l, string $h = '', int $max = 120) => TextInput::make($n)->label($l)->maxLength($max)->helperText($h ?: null);

        return $schema->statePath('data')->columns(1)->components([
            Section::make('Order of the sections')->icon(Heroicon::OutlinedArrowsUpDown)->collapsible()
                ->description('Drag the rows to change the order of the sections under the top of the page. The top of the page always stays first.')
                ->schema([
                    Repeater::make('order')->label('')->addable(false)->deletable(false)->reorderable()->reorderableWithButtons()->collapsible(false)
                        ->itemLabel(fn (array $state) => HomeDefaults::LABELS[$state['key'] ?? ''] ?? '')
                        ->schema([\Filament\Forms\Components\Hidden::make('key')]),
                ]),

            Section::make('Top of the page (hero)')->icon(Heroicon::OutlinedSparkles)->collapsible()->columns(2)
                ->description(fn () => new HtmlString(Settings::canAccess()
                    ? 'The background video is set in <a class="underline" href="'.e(Settings::getUrl()).'">Website settings &rarr; Home page video</a>.'
                    : 'The background video is set by the owner in Website settings.'))
                ->schema([
                    $text('hero.eyebrow', 'Small line above the heading', 'Example: Good Drinks · Great Vibes · Always', 80),
                    TextInput::make('hero.heading')->label('Main heading')->required()->maxLength(120)->helperText('The big title. There is only one on the page.'),
                    $text('hero.subtitle', 'Subtitle', 'Example: Fresh Drinks Happy Moments'),
                    Textarea::make('hero.text')->label('Short text under it')->rows(2)->maxLength(220)->helperText('Plain text. Leave empty to show only the subtitle.'),
                    $text('hero.button1_label', 'First button: words', 'Leave empty to hide the button.', 40),
                    $this->link('hero.button1_link', 'First button: where it goes'),
                    $text('hero.button2_label', 'Second button: words', 'Leave empty to hide the button.', 40),
                    $this->link('hero.button2_link', 'Second button: where it goes'),
                    $text('hero.badge1', 'Small badge 1', 'The little line with a pin icon.', 60),
                    $text('hero.badge2', 'Small badge 2', 'Write {min_cups} to show your smallest order automatically.', 60),
                    $text('hero.badge3', 'Small badge 3', 'Hidden automatically if you have no bulk discounts.', 60),
                    $text('hero.badge4', 'Small badge 4', 'Shown with a building icon, e.g. Indoor & outdoor.', 60),
                ]),

            Section::make('Moving phrases strip')->icon(Heroicon::OutlinedMegaphone)->collapsible()->collapsed()
                ->schema([
                    $this->toggle('marquee'),
                    Repeater::make('marquee.phrases')->label('Phrases')->addActionLabel('Add a phrase')->reorderable()->maxItems(HomeDefaults::MAX_PHRASES)->defaultItems(0)
                        ->schema([TextInput::make('text')->label('Phrase')->required()->maxLength(60)])
                        ->helperText('They slide across the page in a loop. Up to '.HomeDefaults::MAX_PHRASES.'.'),
                ]),

            Section::make('Menu preview')->icon(Heroicon::OutlinedCake)->collapsible()->collapsed()->columns(2)->schema([
                $this->toggle('menu')->columnSpanFull(),
                $text('menu.eyebrow', 'Small line', '', 60),
                $text('menu.heading', 'Heading'),
                $this->rich('menu.intro', 'Intro text', 'Write {min_cups} to show your smallest order automatically.')->columnSpanFull(),
                TextInput::make('menu.count')->label('How many drinks to show')->numeric()->integer()->minValue(0)->maxValue(60)->default(0)
                    ->helperText('0 shows every drink. Or choose a number, for example 6.'),
            ]),

            Section::make('Why AA Events')->icon(Heroicon::OutlinedHeart)->collapsible()->collapsed()->columns(2)->schema([
                $this->toggle('why')->columnSpanFull(),
                $text('why.eyebrow', 'Small line', '', 60),
                $text('why.heading', 'Heading'),
                $this->rich('why.intro', 'Intro text (optional)', 'A sentence or two under the heading.')->columnSpanFull(),
                Repeater::make('why.cards')->label('Cards')->addActionLabel('Add a card')->reorderable()->collapsible()->maxItems(HomeDefaults::MAX_WHY)->defaultItems(0)->columnSpanFull()
                    ->itemLabel(fn (array $state) => $state['title'] ?? 'New card')
                    ->helperText('Up to '.HomeDefaults::MAX_WHY.' cards. Drag to reorder.')
                    ->schema([
                        TextInput::make('number')->label('Big number')->maxLength(4)->helperText('Example: 01. Leave empty for automatic numbers.'),
                        TextInput::make('title')->label('Title')->required()->maxLength(80),
                        Textarea::make('text')->label('Text')->required()->rows(2)->maxLength(220)->columnSpanFull(),
                    ])->columns(2),
            ]),

            Section::make('How it works')->icon(Heroicon::OutlinedListBullet)->collapsible()->collapsed()->schema([
                $this->toggle('how'),
                $text('how.eyebrow', 'Small line', '', 60),
                $text('how.heading', 'Heading'),
                Repeater::make('how.steps')->label('Steps')->addActionLabel('Add a step')->reorderable()->collapsible()->maxItems(HomeDefaults::MAX_STEPS)->defaultItems(0)
                    ->itemLabel(fn (array $state) => $state['title'] ?? 'New step')
                    ->helperText('Up to '.HomeDefaults::MAX_STEPS.' steps. They are numbered for you.')
                    ->schema([
                        TextInput::make('title')->label('Title')->required()->maxLength(80),
                        Textarea::make('text')->label('Text')->required()->rows(2)->maxLength(220),
                    ]),
            ]),

            Section::make('Gallery preview')->icon(Heroicon::OutlinedPhoto)->collapsible()->collapsed()->columns(2)->schema([
                $this->toggle('gallery')->columnSpanFull(),
                $text('gallery.eyebrow', 'Small line', '', 60),
                $text('gallery.heading', 'Heading'),
                $this->rich('gallery.intro', 'Intro text (optional)', 'A sentence under the heading.')->columnSpanFull(),
                TextInput::make('gallery.count')->label('How many photos to show')->numeric()->integer()->minValue(1)->maxValue(12)->default(6)->helperText('From 1 to 12. The photos come from Gallery.'),
            ]),

            Section::make('Customer reviews')->icon(Heroicon::OutlinedStar)->collapsible()->collapsed()->columns(2)->schema([
                $this->toggle('testimonials')->columnSpanFull(),
                $text('testimonials.eyebrow', 'Small line', '', 60),
                $text('testimonials.heading', 'Heading'),
            ]),

            Section::make('Questions & answers')->icon(Heroicon::OutlinedQuestionMarkCircle)->collapsible()->collapsed()->columns(2)->schema([
                $this->toggle('faq')->columnSpanFull(),
                $text('faq.eyebrow', 'Small line', '', 60),
                $text('faq.heading', 'Heading'),
            ]),

            Section::make('Final call to action (above the footer)')->icon(Heroicon::OutlinedCursorArrowRays)->collapsible()->collapsed()->columns(2)->schema([
                $this->toggle('cta')->columnSpanFull(),
                $text('cta.eyebrow', 'Small line', '', 60),
                $text('cta.heading', 'Heading'),
                $this->rich('cta.text', 'Text', 'One or two short sentences.')->columnSpanFull(),
                FileUpload::make('cta.image')->label('Background picture (optional)')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->disk('public')->directory('home/incoming')->visibility('public')->maxSize(12288)->maxFiles(1)->columnSpanFull()
                    ->helperText('JPG, PNG or WebP, up to 12 MB. It is resized and made web-ready for you. Without a picture, the simple cup illustration is used.'),
                Slider::make('cta.overlay')->label('How dark over the picture')->minValue(0)->maxValue(90)->step(5)->default(55)->columnSpanFull()
                    ->helperText('0 shows the picture as it is, 90 is very dark. Dark makes the words easier to read. Only used when you upload a picture.'),
                $text('cta.button1_label', 'First button: words', 'Leave empty to hide the button.', 40),
                $this->link('cta.button1_link', 'First button: where it goes'),
                $text('cta.button2_label', 'Second button: words', 'Leave empty to hide the button.', 40),
                $this->link('cta.button2_link', 'Second button: where it goes')->helperText('Leave empty to open WhatsApp. Or use /contact, https://... and so on.'),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $old = app(HomeContent::class)->saved();

        $out = [];
        foreach (array_keys(HomeDefaults::all()) as $key) {
            $out[$key] = (array) ($data[$key] ?? []);
        }

        // hero: heading and subtitle live in the two classic settings; badges are stored as a list
        $hero = $out['hero'];
        $out['hero']['badges'] = [trim((string) ($hero['badge1'] ?? '')), trim((string) ($hero['badge2'] ?? '')), trim((string) ($hero['badge3'] ?? '')), trim((string) ($hero['badge4'] ?? ''))];
        unset($out['hero']['badge1'], $out['hero']['badge2'], $out['hero']['badge3'], $out['hero']['badge4'], $out['hero']['heading'], $out['hero']['subtitle']);
        Setting::updateOrCreate(['key' => 'hero_title'], ['value' => trim((string) ($hero['heading'] ?? ''))]);
        Setting::updateOrCreate(['key' => 'hero_subtitle'], ['value' => trim((string) ($hero['subtitle'] ?? ''))]);

        $out['marquee']['phrases'] = array_values(array_filter(array_map(fn ($p) => trim((string) ($p['text'] ?? '')), (array) ($out['marquee']['phrases'] ?? [])), fn ($t) => $t !== ''));
        $out['why']['cards'] = array_values((array) ($out['why']['cards'] ?? []));
        $out['how']['steps'] = array_values((array) ($out['how']['steps'] ?? []));
        $out['order'] = array_values(array_filter(array_map(fn ($r) => $r['key'] ?? null, (array) ($data['order'] ?? [])), fn ($k) => in_array($k, HomeDefaults::ORDER, true)));

        // CTA picture: new uploads become WebP; replaced or removed files are deleted
        $disk = Storage::disk('public');
        $path = $out['cta']['image'] ?? null;
        $path = is_array($path) ? (reset($path) ?: null) : $path;
        $oldPath = $old['cta']['image'] ?? null;
        if ($path && str_starts_with($path, 'home/incoming/')) {
            $converted = app(ImageService::class)->convert($path, 'home');
            $path = $converted['path'];
            $out['cta']['image_w'] = $converted['width'];
            $out['cta']['image_h'] = $converted['height'];
        } elseif ($path && $path === $oldPath) {
            $out['cta']['image_w'] = $old['cta']['image_w'] ?? null;
            $out['cta']['image_h'] = $old['cta']['image_h'] ?? null;
        } else {
            $out['cta']['image_w'] = $out['cta']['image_h'] = null;
        }
        if ($oldPath && $oldPath !== $path) {
            $disk->delete([$oldPath, preg_replace('#/([^/]+)$#', '/thumbs/$1', $oldPath)]);
        }
        $out['cta']['image'] = $path;

        Setting::updateOrCreate(['key' => HomeContent::KEY], ['value' => json_encode($out, JSON_UNESCAPED_UNICODE)]);
        SettingsService::flush();

        Notification::make()->success()->title('Home page saved')->body('Your home page now shows the new words and order.')->send();
        $this->mount(); // reload from what was saved (shows the converted picture)
    }
}
