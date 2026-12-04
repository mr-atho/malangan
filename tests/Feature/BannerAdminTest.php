<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerAdminTest extends TestCase
{
    use RefreshDatabase;

    private Banner $banner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Storage::disk('public')->put('banners/lama.png', 'x');
        $this->banner = Banner::create(['title' => 'Lama', 'image' => 'banners/lama.png', 'link' => '/produk', 'is_active' => true, 'sort_order' => 1]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();

        return $user;
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('baru.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    public function test_admin_can_edit_text_and_keep_image(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.banners.index'))->assertOk()->assertSee(route('admin.banners.edit', $this->banner));
        $this->get(route('admin.banners.edit', $this->banner))->assertOk()->assertSee('Lama');
        $this->put(route('admin.banners.update', $this->banner), ['title' => 'Baru', 'link' => 'https://malangan.com', 'sort_order' => 5])
            ->assertRedirect(route('admin.banners.index'));

        $this->banner->refresh();
        $this->assertSame(['Baru', 'banners/lama.png', 5, false], [$this->banner->title, $this->banner->image, (int) $this->banner->sort_order, $this->banner->is_active]);
        Storage::disk('public')->assertExists('banners/lama.png');
    }

    public function test_replacing_image_removes_old_upload(): void
    {
        $this->actingAs($this->admin())->put(route('admin.banners.update', $this->banner), ['title' => 'Baru', 'image' => $this->png(), 'is_active' => 1])->assertSessionHasNoErrors();

        $this->banner->refresh();
        $this->assertNotSame('banners/lama.png', $this->banner->image);
        Storage::disk('public')->assertExists($this->banner->image);
        Storage::disk('public')->assertMissing('banners/lama.png');
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->actingAs($this->admin())->put(route('admin.banners.update', $this->banner), ['title' => '', 'link' => 'javascript:alert(1)', 'image' => UploadedFile::fake()->create('a.txt', 1)])
            ->assertSessionHasErrors(['title', 'link', 'image']);
        $this->assertSame('Lama', $this->banner->fresh()->title);
    }

    public function test_create_requires_image_and_respects_inactive(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.banners.store'), ['title' => 'A'])->assertSessionHasErrors('image');
        $this->post(route('admin.banners.store'), ['title' => 'B', 'image' => $this->png()])->assertSessionHasNoErrors();
        $this->assertFalse(Banner::where('title', 'B')->first()->is_active);
    }

    public function test_customer_cannot_edit(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.banners.edit', $this->banner))->assertForbidden();
        $this->put(route('admin.banners.update', $this->banner), ['title' => 'X'])->assertForbidden();
    }
}
