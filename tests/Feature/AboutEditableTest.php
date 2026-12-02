<?php

namespace Tests\Feature;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\User;
use App\Support\AboutDefaults;
use App\Support\Html;
use Database\Seeders\ContentSeeder;
use Database\Seeders\MenuSeeder;
use Database\Seeders\PageSeeder;
use Database\Seeders\SeoPagesSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AboutEditableTest extends TestCase
{
    use RefreshDatabase;

    private Page $about;
    private User $owner;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->seed([MenuSeeder::class, ContentSeeder::class, PageSeeder::class, SeoPagesSeeder::class]);
        $this->about = Page::where('slug', 'about')->firstOrFail();
        $this->owner = User::factory()->superAdmin()->create();
        $this->staff = User::factory()->create();
    }

    private function edit(User $as = null)
    {
        $this->actingAs($as ?? $this->owner);

        return Livewire::test(EditPage::class, ['record' => $this->about->getRouteKey()]);
    }

    private function save(array $extras = [], array $more = [], ?User $as = null)
    {
        $page = $this->edit($as);
        // only touch extras when asked; an untouched form keeps the saved picture (like a real edit)
        $page = $page->fillForm(array_merge($extras ? ['extras' => array_merge($page->instance()->data['extras'] ?? [], $extras)] : [], $more))->call('save');

        $this->about->refresh();

        return $page;
    }

    private function page(): string
    {
        return $this->get('/about')->assertOk()->getContent();
    }

    // ---------------- defaults ----------------

    public function test_about_looks_exactly_like_before_until_it_is_edited(): void
    {
        $this->about->update(['extras' => null]); // an old row that has never been edited
        $html = $this->page();

        foreach (AboutDefaults::why() as $c) {
            $this->assertStringContainsString(e($c['title']), $html);
            $this->assertStringContainsString(e($c['text']), $html);
        }
        foreach (AboutDefaults::steps() as $s) {
            $this->assertStringContainsString(e($s['title']), $html);
        }
        $this->assertStringContainsString('placeholder-about.svg', $html, 'illustration fallback');
        $this->assertStringContainsString('Placeholder photo of the AA Events team', $html);
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), 'one H1');
        $this->assertSame(4, preg_match_all('/<article data-reveal class="frame/', $html));
        $this->assertSame(4, preg_match_all('/<li data-reveal/', $html));
        $this->assertStringContainsString('lg:grid-cols-4', $html);
    }

    public function test_the_backfill_adds_defaults_only_where_nothing_was_saved_and_never_overwrites_edits(): void
    {
        $this->about->update(['extras' => null, 'content' => '<p>My own story</p>', 'heading' => 'My heading']);
        $this->assertSame(1, AboutDefaults::backfill());
        $this->about->refresh();
        $this->assertCount(4, $this->about->extras['why']);
        $this->assertSame('<p>My own story</p>', $this->about->content);
        $this->assertSame('My heading', $this->about->heading);

        $this->about->update(['extras' => ['why' => [['title' => 'Mine', 'text' => 'Mine']], 'steps' => []]]);
        $this->assertSame(0, AboutDefaults::backfill());
        $this->assertSame('Mine', $this->about->fresh()->extras['why'][0]['title']);

        $this->artisan('db:seed', ['--class' => PageSeeder::class, '--force' => true]);
        $this->assertSame('My heading', $this->about->fresh()->heading, 'seeding never overwrites edits');
        $this->assertSame('Mine', $this->about->fresh()->extras['why'][0]['title']);
    }

    public function test_opening_the_form_for_an_unedited_page_shows_the_current_text(): void
    {
        $this->about->update(['extras' => null]);
        $data = $this->edit()->instance()->data;

        $this->assertCount(4, $data['extras']['why']);
        $this->assertCount(4, $data['extras']['steps']);
        $this->assertSame('Made fresh, live', array_values($data['extras']['why'])[0]['title']);
    }

    // ---------------- saving text, cards, steps ----------------

    public function test_heading_intro_story_cards_and_steps_save_and_show_in_order(): void
    {
        $this->save(
            ['why' => [['title' => 'Second thing', 'text' => 'B text'], ['title' => 'First thing', 'text' => 'A text']], 'steps' => [['title' => 'Only step', 'text' => 'Do it']]],
            ['heading' => 'Our new heading', 'intro' => 'Our new intro line', 'content' => '<h2>Our story</h2><p>It began with a cup.</p>']
        )->assertHasNoFormErrors();

        $this->assertSame('Our new heading', $this->about->heading);
        $html = $this->page();
        $this->assertStringContainsString('Our new heading', $html);
        $this->assertStringContainsString('Our new intro line', $html);
        $this->assertStringContainsString('It began with a cup.', $html);
        $this->assertLessThan(strpos($html, 'First thing'), strpos($html, 'Second thing'), 'order kept');
        $this->assertSame(2, preg_match_all('/<article data-reveal class="frame/', $html));
        $this->assertSame(1, preg_match_all('/<li data-reveal/', $html));
        $this->assertStringContainsString('lg:grid-cols-2', $html);
        $this->assertStringNotContainsString('Made fresh, live', $html, 'old defaults are replaced');
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    }

    public function test_removing_every_card_or_step_hides_that_block(): void
    {
        $this->save(['why' => [], 'steps' => []])->assertHasNoFormErrors();
        $html = $this->page();

        $this->assertStringNotContainsString('What you can expect from us', $html);
        $this->assertStringNotContainsString('From booking to the last sip', $html);
        $this->assertStringContainsString('Book Your Event', $html, 'call to action stays');
    }

    public function test_at_most_six_cards_and_five_steps_and_titles_are_required(): void
    {
        $cards = fn ($n) => array_map(fn ($i) => ['title' => "Card $i", 'text' => 'text'], range(1, $n));

        $this->save(['why' => $cards(6), 'steps' => $cards(5)])->assertHasNoFormErrors();
        $this->assertCount(6, $this->about->extras['why']);

        $this->save(['why' => $cards(7)])->assertHasFormErrors(['extras.why']);
        $this->save(['steps' => $cards(6)])->assertHasFormErrors(['extras.steps']);
        $this->save(['why' => [['title' => '', 'text' => 'x']]])->assertHasFormErrors();
        $this->assertCount(6, $this->about->fresh()->extras['why'], 'invalid saves change nothing');
    }

    public function test_card_text_is_escaped(): void
    {
        $this->save(['why' => [['title' => '<script>alert(1)</script>', 'text' => '<img src=x onerror=alert(2)>']]])->assertHasNoFormErrors();
        $html = $this->page();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<img src=x onerror', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $html);
    }

    // ---------------- pictures ----------------

    public function test_an_upload_is_converted_to_webp_resized_and_shown_lazy_with_size_and_alt_text(): void
    {
        $this->save(['image' => [UploadedFile::fake()->image('team.jpg', 3000, 2000)], 'image_alt' => 'Our barista at a mehndi'])->assertHasNoFormErrors();

        $x = $this->about->extras;
        $this->assertStringStartsWith('about/', $x['image']);
        $this->assertStringEndsWith('.webp', $x['image']);
        Storage::disk('public')->assertExists($x['image']);
        $this->assertSame('image/webp', mime_content_type(Storage::disk('public')->path($x['image'])));
        $this->assertSame(1800, $x['image_w']);
        $this->assertSame(1200, $x['image_h']);
        $this->assertSame([], Storage::disk('public')->files('about/incoming'), 'original upload removed');

        $html = $this->page();
        $this->assertStringContainsString('storage/'.$x['image'], $html);
        $this->assertMatchesRegularExpression('#<img src="[^"]*storage/about/[^"]+\.webp" alt="Our barista at a mehndi" width="1800" height="1200"\s+loading="lazy" decoding="async"#', $html);
        $this->assertStringNotContainsString('placeholder-about.svg', $html);
    }

    public function test_png_and_webp_uploads_are_accepted_and_converted(): void
    {
        foreach (['a.png', 'b.webp'] as $name) {
            $this->save(['image' => [UploadedFile::fake()->image($name, 800, 1000)]])->assertHasNoFormErrors();
            $this->assertStringEndsWith('.webp', $this->about->extras['image']);
        }
    }

    public function test_wrong_file_types_are_rejected(): void
    {
        foreach ([UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>'), UploadedFile::fake()->createWithContent('x.html', '<script>1</script>'), UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')] as $bad) {
            $this->save(['image' => [$bad]])->assertHasFormErrors(['extras.image']);
        }
        $this->assertEmpty($this->about->fresh()->extras['image'] ?? null);
    }

    public function test_replacing_and_removing_a_picture_deletes_the_old_files_and_brings_back_the_illustration(): void
    {
        $this->save(['image' => [UploadedFile::fake()->image('one.jpg', 1000, 1000)]]);
        $first = $this->about->extras['image'];
        $firstThumb = preg_replace('#/([^/]+)$#', '/thumbs/$1', $first);
        Storage::disk('public')->assertExists([$first, $firstThumb]);

        $this->save(['image' => [UploadedFile::fake()->image('two.jpg', 900, 1200)]]);
        $second = $this->about->extras['image'];
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing([$first, $firstThumb]);
        Storage::disk('public')->assertExists($second);

        $this->save(['image' => null, 'image_alt' => '']);
        $this->assertEmpty($this->about->extras['image'] ?? null);
        Storage::disk('public')->assertMissing($second);
        $this->assertArrayNotHasKey('image_w', $this->about->extras);
        $this->assertStringContainsString('placeholder-about.svg', $this->page());
    }

    public function test_saving_again_without_touching_the_picture_keeps_it_and_its_size(): void
    {
        $this->save(['image' => [UploadedFile::fake()->image('keep.jpg', 2400, 1600)], 'image_alt' => 'Keep me']);
        $path = $this->about->extras['image'];

        $this->save([], ['heading' => 'Edited heading only']); // an unrelated edit
        $this->assertSame($path, $this->about->extras['image']);
        $this->assertSame(1800, $this->about->extras['image_w']);
        Storage::disk('public')->assertExists($path);
        $this->assertSame('Keep me', $this->about->extras['image_alt']);
    }

    public function test_the_second_picture_is_optional_and_lazy_with_its_own_alt_text(): void
    {
        $this->assertStringNotContainsString('w-[38%]', $this->page());

        $this->save(['image2' => [UploadedFile::fake()->image('two.jpg', 1000, 1000)], 'image2_alt' => 'Latte art close-up'])->assertHasNoFormErrors();
        $html = $this->page();

        $this->assertStringContainsString('w-[38%]', $html);
        $this->assertMatchesRegularExpression('#alt="Latte art close-up" width="1000" height="1000"\s+loading="lazy"#', $html);
        $this->assertStringContainsString('placeholder-about.svg', $html, 'main picture still falls back to the illustration');
        $this->assertSame(0, preg_match('/<img(?![^>]*\balt=)[^>]*>/i', $html), 'every image has alt text');
    }

    // ---------------- sanitizer & the dashed box ----------------

    public function test_the_story_is_still_sanitized(): void
    {
        $this->save([], ['content' => '<p>Safe</p><script>window.hacked=1</script><p onmouseover="x()">Hover</p><a href="javascript:alert(1)">bad</a><iframe src="//evil"></iframe>']);
        $html = $this->page();

        foreach (['window.hacked', 'onmouseover', 'javascript:alert', '//evil'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
        $this->assertStringContainsString('Safe', $html);
    }

    public function test_the_dashed_edit_me_box_disappears_once_the_text_no_longer_says_edit_me(): void
    {
        $this->about->update(['content' => '<p>Story.</p><p class="edit-me">[EDIT ME: add your story]</p>']);
        $this->assertStringContainsString('<p class="edit-me">[EDIT ME', $this->page());

        $this->save([], ['content' => '<p>Story.</p><p class="edit-me">My real story is here now.</p>']);
        $html = $this->page();
        $this->assertStringNotContainsString('edit-me"', $html);
        $this->assertStringContainsString('My real story is here now.', $html);

        $this->assertSame('<p>Hi</p>', Html::clean('<p class="edit-me">Hi</p>'));
        $this->assertSame('<p class="edit-me">[EDIT ME] x</p>', Html::clean('<p class="edit-me">[EDIT ME] x</p>'));
        $this->assertSame('<p>x</p>', Html::clean('<p class="edit-me evil">x</p>'));
    }

    // ---------------- permissions ----------------

    public function test_staff_can_edit_everything_on_the_about_page_but_cannot_delete_it(): void
    {
        $this->save(
            ['why' => [['title' => 'Staff card', 'text' => 'by staff']], 'image' => [UploadedFile::fake()->image('s.jpg', 900, 900)]],
            ['heading' => 'Staff heading'],
            $this->staff
        )->assertHasNoFormErrors();

        $this->assertSame('Staff heading', $this->about->heading);
        $this->assertStringContainsString('Staff card', $this->page());
        $this->assertStringEndsWith('.webp', $this->about->extras['image']);

        $this->assertTrue($this->staff->can('update', $this->about));
        $this->assertFalse($this->staff->can('delete', $this->about));
        $this->assertTrue($this->owner->can('delete', $this->about));
        $this->assertFalse(PageResourceHasDeleteAction::check(), 'the edit screen offers no delete button');
    }

    public function test_about_only_sections_are_hidden_on_other_pages_and_faqs_are_hidden_on_about(): void
    {
        $this->edit()->assertFormFieldIsHidden('faqs')->assertFormFieldIsVisible('extras.image')->assertFormFieldIsVisible('extras.why');

        $landing = Page::where('slug', 'coffee-stall-dha-lahore')->first();
        $this->actingAs($this->owner);
        Livewire::test(EditPage::class, ['record' => $landing->getRouteKey()])->assertFormFieldIsHidden('extras.image')->assertFormFieldIsHidden('extras.why')->assertFormFieldIsVisible('faqs');
    }
}

/** Small helper: does the Pages edit screen define any delete header action? */
class PageResourceHasDeleteAction
{
    public static function check(): bool
    {
        $m = new \ReflectionMethod(EditPage::class, 'getHeaderActions');

        return $m->getDeclaringClass()->getName() === EditPage::class; // not overridden here = no delete action added
    }
}
