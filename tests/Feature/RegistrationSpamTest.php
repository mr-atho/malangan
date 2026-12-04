<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RegistrationGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationSpamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Notification::fake();
    }

    private function register(array $data = [], int $wait = 10)
    {
        static $n = 0;
        $token = RegistrationGuard::formToken();
        $this->travel($wait)->seconds();
        $response = $this->post('/register', $data + ['form_token' => $token, 'name' => 'Budi', 'email' => 'u' . ++$n . '@contoh.id', 'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123']);
        auth()->logout();

        return $response;
    }

    public function test_form_has_trap_and_normal_registration_works(): void
    {
        $this->get('/register')->assertOk()->assertSee('name="website"', false)->assertSee('name="form_token"', false)->assertDontSee('cf-turnstile');
        $this->register()->assertRedirect(route('verification.notice'));
        $this->assertSame(1, User::count());
    }

    public function test_bots_are_rejected(): void
    {
        $this->register(['website' => 'http://x'])->assertSessionHasErrors('register');
        $this->register([], 1)->assertSessionHasErrors('register');
        $this->register(['form_token' => 'palsu'])->assertSessionHasErrors('register');
        $this->register(['form_token' => ['x']])->assertSessionHasErrors('register');
        $this->register([], 90000)->assertSessionHasErrors('register');
        $this->assertSame(0, User::count());
    }

    public function test_bad_names_and_emails_are_rejected(): void
    {
        foreach (['Menang http://x.co', 'www.judi.com', '<b>x</b>'] as $name) {
            $this->register(['name' => $name])->assertSessionHasErrors('name');
        }
        foreach (['a@mailinator.com', 'a@sub.yopmail.com'] as $email) {
            $this->register(['email' => $email])->assertSessionHasErrors('email');
        }
        config(['registration.check_dns' => true]);
        $this->register(['email' => 'a@tidak-ada.invalid'])->assertSessionHasErrors('email');
    }

    public function test_ip_limit(): void
    {
        foreach (range(1, 3) as $i) {
            $this->register()->assertSessionHasNoErrors();
        }
        $this->register()->assertSessionHasErrors('register');
        $this->travel(11)->minutes();
        $this->register()->assertSessionHasNoErrors();
    }

    public function test_turnstile_only_when_configured(): void
    {
        config(['services.turnstile.site_key' => 'S', 'services.turnstile.secret_key' => 'K']);
        $this->get('/register')->assertSee('cf-turnstile', false);
        Http::fakeSequence()->push(['success' => false])->push(['success' => true]);
        $this->register()->assertSessionHasErrors('register');
        $this->register()->assertSessionHasNoErrors();
    }

    public function test_otp_attempts_are_limited_and_resend_works(): void
    {
        $user = User::factory()->unverified()->create();
        $user->forceFill(['otp_code' => '123456', 'otp_expires_at' => now()->addMinutes(10)])->save();
        $this->actingAs($user);
        $this->post(route('verification.otp.resend'))->assertSessionHasErrors('otp');
        $this->travel(2)->minutes();
        $this->post(route('verification.otp.resend'))->assertSessionHasNoErrors();
        $user->refresh();
        foreach (range(1, 5) as $i) {
            $this->post(route('verification.otp.verify'), ['otp' => $user->otp_code === '000000' ? '111111' : '000000']);
        }
        $this->post(route('verification.otp.verify'), ['otp' => $user->otp_code])->assertSessionHasErrors('otp');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
