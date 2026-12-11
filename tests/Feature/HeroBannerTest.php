<?php
namespace Tests\Feature;

use App\Models\{HeroSlide, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Tests\TestCase;

class HeroBannerTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $extra = []): array
    {
        return array_merge(['eyebrow' => 'New arrivals', 'headline' => 'Build your next project', 'accent' => 'With PSS.',
            'description' => 'Discover our latest products.', 'template' => 'centered', 'primary_label' => 'Shop now',
            'primary_target' => 'shop', 'sort_order' => 10, 'is_active' => 1], $extra);
    }
    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('banner.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    public function test_admin_can_create_preview_edit_and_delete_banner(): void
    {
        Storage::fake('public');
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/hero-slides')->assertOk()->assertSee('Keep moving.');
        $this->get('/admin/hero-slides/create')->assertOk()->assertSee('Layout template');
        $this->post('/admin/hero-slides', $this->data(['template' => 'split', 'image' => $this->image(), 'image_alt' => 'Product banner']))
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.hero-slides.index'));
        $slide = HeroSlide::latest('id')->firstOrFail();
        Storage::disk('public')->assertExists($slide->image);
        $this->get('/admin/hero-slides/'.$slide->id)->assertOk()->assertSee('Build your next project')->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->get('/admin/hero-slides/'.$slide->id.'/edit')->assertOk();
        $old = $slide->image;
        $this->put('/admin/hero-slides/'.$slide->id, $this->data(['headline' => 'Updated banner', 'template' => 'banner', 'image_alt' => 'New banner photo', 'image' => $this->image()]))
            ->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);
        $this->get('/')->assertOk()->assertSee('Updated banner')->assertSee('data-hero-carousel', false);
        $image = $slide->fresh()->image;
        $this->delete('/admin/hero-slides/'.$slide->id)->assertRedirect(route('admin.hero-slides.index'));
        Storage::disk('public')->assertMissing($image);
        $this->assertDatabaseMissing('hero_slides', ['id' => $slide->id]);
        $this->assertDatabaseHas('activity_logs', ['model_type' => HeroSlide::class, 'model_id' => $slide->id, 'action' => 'deleted']);
    }

    public function test_public_page_only_uses_published_slides_in_configured_order(): void
    {
        HeroSlide::query()->update(['is_active' => false]);
        $draft = HeroSlide::create($this->data(['headline' => 'Private draft', 'is_active' => false]));
        $second = HeroSlide::create($this->data(['headline' => 'Second banner', 'sort_order' => 20]));
        $first = HeroSlide::create($this->data(['headline' => 'First banner', 'sort_order' => 0]));
        $this->get('/')->assertOk()->assertDontSee('Private draft')->assertViewHas('heroSlides', fn ($slides) => $slides->pluck('id')->all() === [$first->id, $second->id]);
        $this->get('/?q=parts')->assertOk()->assertDontSee('data-hero-carousel', false);
        HeroSlide::query()->update(['is_active' => false]);
        $this->get('/')->assertOk()->assertDontSee('data-hero-carousel', false);
    }

    public function test_customer_cannot_manage_or_preview_banners(): void
    {
        $slide = HeroSlide::firstOrFail();
        $this->actingAs(User::factory()->create(['role' => 'customer']));
        foreach (['/admin/hero-slides', '/admin/hero-slides/create', '/admin/hero-slides/'.$slide->id, '/admin/hero-slides/'.$slide->id.'/edit'] as $url) $this->get($url)->assertForbidden();
        $this->post('/admin/hero-slides', $this->data())->assertForbidden();
        $this->put('/admin/hero-slides/'.$slide->id, $this->data())->assertForbidden();
        $this->delete('/admin/hero-slides/'.$slide->id)->assertForbidden();
        $this->put('/admin/hero-settings', ['autoplay' => 1, 'interval_seconds' => 7])->assertForbidden();
    }

    public function test_template_images_destinations_and_playback_are_validated(): void
    {
        $this->asVerifiedAdmin(User::factory()->create(['role' => 'super_admin']));
        $this->post('/admin/hero-slides', $this->data(['template' => 'split']))->assertSessionHasErrors('image');
        $this->post('/admin/hero-slides', $this->data(['primary_target' => 'javascript:alert(1)']))->assertSessionHasErrors('primary_target');
        $this->post('/admin/hero-slides', $this->data(['template' => 'html']))->assertSessionHasErrors('template');
        $this->put('/admin/hero-settings', ['autoplay' => 1, 'interval_seconds' => 1])->assertSessionHasErrors('interval_seconds');
        $this->put('/admin/hero-settings', ['autoplay' => 0, 'interval_seconds' => 10])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('hero_settings', ['id' => 1, 'autoplay' => 0, 'interval_seconds' => 10]);
    }

    public function test_banner_content_is_escaped(): void
    {
        HeroSlide::query()->update(['is_active' => false]);
        HeroSlide::create($this->data(['headline' => '<script>alert(1)</script>']));
        $this->get('/')->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }
}
