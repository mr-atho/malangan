<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LogoSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('logo.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    private function save(array $data)
    {
        return $this->put(route('admin.settings.update'), $data);
    }

    public function test_upload_shows_logo_everywhere_and_replaces_old_file(): void
    {
        $this->get('/')->assertSee('malangan<span', false);
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('atau seret ke sini')->assertSee('enctype="multipart/form-data"', false);

        $this->save(['logo' => $this->png()])->assertSessionHasNoErrors();
        $first = Setting::get('logo');
        Storage::disk('public')->assertExists($first);
        $url = asset('storage/' . $first);
        $this->get('/')->assertSee('<img src="' . $url . '" alt="malangan.com"', false)->assertDontSee('malangan<span class="text-gold">', false);
        $this->get('/admin')->assertSee($url)->assertSee('bg-white rounded-lg px-2 py-1', false);
        auth()->logout();
        $this->get('/login')->assertSee($url);

        $this->actingAs(User::where('role', 'admin')->first());
        $this->save(['logo' => $this->png()]);
        Storage::disk('public')->assertMissing($first);
        $this->save(['whatsapp_number' => '']);
        $this->assertNotNull(Setting::get('logo'));
    }

    public function test_light_logo_and_removal(): void
    {
        $this->save(['logo' => $this->png(), 'logo_light' => $this->png()]);
        $light = Setting::get('logo_light');
        $this->get('/admin')->assertSee(asset('storage/' . $light))->assertDontSee('bg-white rounded-lg px-2 py-1', false);
        $this->save(['remove_logo_light' => 1]);
        $this->assertNull(Setting::get('logo_light'));
        Storage::disk('public')->assertMissing($light);
        $this->save(['remove_logo' => 1]);
        $this->assertNull(Setting::get('logo'));
        $this->get('/')->assertSee('malangan<span', false);
    }

    public function test_bad_files_rejected(): void
    {
        $this->save(['logo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('logo');
        $this->save(['logo' => UploadedFile::fake()->create('big.png', 2000, 'image/png')])->assertSessionHasErrors('logo');
        foreach (['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', '<svg onload="alert(1)"></svg>', '<svg><a href="javascript:alert(1)">x</a></svg>', '<svg><image href="https://x.test/a.png"/></svg>'] as $bad) {
            $this->save(['logo' => UploadedFile::fake()->createWithContent('x.svg', $bad)])->assertSessionHasErrors('logo');
        }
        $this->assertNull(Setting::get('logo'));
        $this->save(['logo' => UploadedFile::fake()->createWithContent('ok.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10" fill="#123"/></svg>')])->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.svg', Setting::get('logo'));
    }

    public function test_customer_cannot_change_logo(): void
    {
        $this->actingAs(User::factory()->create());
        $this->save(['logo' => $this->png()])->assertForbidden();
    }
}
