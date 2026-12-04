<?php

namespace Tests\Feature;

use App\Filament\Resources\GalleryVideos\Pages\ManageGalleryVideos;
use App\Models\GalleryImage;
use App\Models\GalleryVideo;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GalleryVideoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function video(array $attrs = []): GalleryVideo
    {
        Storage::disk('public')->put($path = 'gallery/videos/'.uniqid().'.mp4', 'x');

        return GalleryVideo::create($attrs + ['path' => $path, 'alt_text' => 'Latte art video', 'event_type' => 'wedding', 'is_active' => true]);
    }

    public function test_admin_can_upload_a_valid_mp4_with_a_poster_that_becomes_webp(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageGalleryVideos::class)->callAction('create', [
            'path' => UploadedFile::fake()->create('clip.mp4', 2048, 'video/mp4'),
            'poster_path' => UploadedFile::fake()->image('p.jpg', 2400, 1400),
            'alt_text' => 'Clip', 'event_type' => 'mehndi', 'is_active' => true,
        ])->assertHasNoActionErrors();

        $v = GalleryVideo::firstOrFail();
        $this->assertStringStartsWith('gallery/videos/', $v->path);
        $this->assertStringStartsWith('gallery/videos/posters/', $v->poster_path);
        $this->assertStringEndsWith('.webp', $v->poster_path);
        Storage::disk('public')->assertExists([$v->path, $v->poster_path]);
        $this->assertLessThanOrEqual(1200, getimagesize(Storage::disk('public')->path($v->poster_path))[0]);
    }

    public function test_wrong_file_type_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageGalleryVideos::class)->callAction('create', [
            'path' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ])->assertHasActionErrors(['path']);
        $this->assertDatabaseCount('gallery_videos', 0);
    }

    public function test_file_over_50_mb_is_rejected(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManageGalleryVideos::class)->callAction('create', [
            'path' => UploadedFile::fake()->create('big.mp4', 51201, 'video/mp4'),
        ])->assertHasActionErrors(['path']);
        $this->assertDatabaseCount('gallery_videos', 0);
    }

    public function test_livewire_upload_limit_allows_50_mb(): void
    {
        $this->assertContains('max:51200', config('livewire.temporary_file_upload.rules'));
    }

    public function test_deleting_a_video_deletes_its_files(): void
    {
        Storage::disk('public')->put('gallery/videos/posters/p.webp', 'x');
        $v = $this->video(['poster_path' => 'gallery/videos/posters/p.webp']);

        $v->delete();

        Storage::disk('public')->assertMissing([$v->path, 'gallery/videos/posters/p.webp']);
    }

    public function test_replacing_the_file_deletes_the_old_one(): void
    {
        $v = $this->video();
        $old = $v->path;
        Storage::disk('public')->put('gallery/videos/new.mp4', 'y');

        $v->update(['path' => 'gallery/videos/new.mp4']);

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists('gallery/videos/new.mp4');
    }

    public function test_public_page_shows_only_visible_videos_and_renders_tabs(): void
    {
        GalleryImage::create(['path' => 'gallery/a.webp', 'is_active' => true, 'event_type' => 'wedding']);
        $this->video(['alt_text' => 'Visible clip']);
        $this->video(['alt_text' => 'Hidden clip', 'is_active' => false]);

        $this->get('/gallery')->assertOk()
            ->assertSee('Visible clip')
            ->assertDontSee('Hidden clip')
            ->assertSee('role="tablist"', false)
            ->assertSee('id="tab-videos"', false)
            ->assertSee('<video', false)
            ->assertSee('preload="metadata"', false); // no poster
    }

    public function test_poster_video_uses_preload_none_and_no_src_is_in_the_markup(): void
    {
        $this->video(['poster_path' => 'gallery/videos/posters/p.webp', 'alt_text' => 'With poster']);

        $html = $this->get('/gallery?tab=videos')->assertOk()->assertSee('poster="', false)->assertSee('preload="none"', false)->getContent();
        $this->assertStringNotContainsString('<video src=', $html);
        $this->assertDoesNotMatchRegularExpression('/<video[^>]* src=/', $html); // attached by JS only when near the screen
    }

    public function test_gallery_without_videos_has_no_tabs(): void
    {
        GalleryImage::create(['path' => 'gallery/a.webp', 'is_active' => true]);

        $this->get('/gallery')->assertOk()->assertDontSee('role="tablist"', false)->assertDontSee('<video', false);
    }
}
