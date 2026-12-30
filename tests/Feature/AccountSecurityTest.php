<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Payment;
use App\Models\QualificationApproval;
use App\Models\User;
use App\Notifications\AccountCreatedNotification;
use App\Services\User\Reservations\ReservationPlacementService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function facility(): Facility
    {
        return Facility::create([
            'created_by' => $this->admin()->id, 'name' => 'Hall', 'slug' => 'hall', 'facility_type' => 'whole_place', 'description' => 'Hall',
            'rules_and_regulations' => '1. Be on time', 'requirements' => 'facilities/requirements.pdf', 'image' => 'facilities/hall.jpg',
        ]);
    }

    public function test_a_document_gets_a_private_random_name_and_the_extension_of_its_content(): void
    {
        // A real file, because a fake one takes its type from the name.
        $temporary = tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($temporary, "%PDF-1.4\n<script>alert(1)</script>\n%%EOF");
        $file = new UploadedFile($temporary, 'id.html', 'application/pdf', null, true);
        $path = app(ReservationPlacementService::class)->storeAttachment($file, 'qualifications');

        $this->assertMatchesRegularExpression('#^qualifications/\w{40}\.pdf$#', $path);
        Storage::disk('local')->assertExists($path);
        $this->assertSame([], Storage::disk('public')->allFiles());
        unlink($temporary);
    }

    public function test_documents_open_only_for_staff_and_their_owner(): void
    {
        $owner = $this->customer();
        $day = $this->facility()->availabilities()->create(['date_from' => '2030-05-01', 'date_to' => '2030-05-01', 'remaining_capacity' => 0]);
        $payment = Payment::create(['availability_id' => $day->id, 'user_id' => $owner->id, 'status' => 'pending', 'total_price' => 1]);
        $payment->forceFill(['discount_proof_path' => 'discount_proofs/a.png'])->save();
        $qualification = QualificationApproval::create(['availability_id' => $day->id, 'user_id' => $owner->id, 'qualification' => 'qualifications/a.pdf', 'status' => 'pending']);
        Storage::disk('local')->put('qualifications/a.pdf', '%PDF');
        Storage::disk('local')->put('discount_proofs/a.png', 'png');
        $urls = [route('documents.qualification', $qualification), route('documents.payment-proof', $payment)];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        foreach ($urls as $url) {
            $this->actingAs($this->customer())->get($url)->assertForbidden();

            foreach ([$owner, $this->admin(), $this->admin('DIR')] as $user) {
                $this->actingAs($user)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
            }
        }

        // A page that was uploaded before the names were fixed is downloaded, never shown.
        Storage::disk('local')->put('qualifications/old.html', '<script></script>');
        $qualification->update(['qualification' => 'qualifications/old.html']);
        $response = $this->actingAs($owner)->get($urls[0])->assertOk()->assertHeader('Content-Type', 'application/octet-stream');
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
    }

    public function test_existing_documents_move_out_of_the_public_folder(): void
    {
        Storage::disk('public')->put('qualifications/old.pdf', 'content');
        Storage::disk('public')->put('facilities/hall.jpg', 'photo');

        $this->artisan('documents:make-private')->assertSuccessful();
        $this->artisan('documents:make-private')->assertSuccessful();

        $this->assertSame('content', Storage::disk('local')->get('qualifications/old.pdf'));
        $this->assertSame(['facilities/hall.jpg'], Storage::disk('public')->allFiles());
    }

    public function test_a_new_admin_chooses_the_password_through_a_link(): void
    {
        $this->actingAs($this->admin())->post(route('admin.users.store'), [
            'form_type' => 'admin', 'role' => 'employee', 'name' => 'New Admin', 'email' => 'new.admin@cvsu.edu.ph', 'sex' => 'female',
            'position' => 'Clerk', 'password' => 'cvsu-barg-password',
        ])->assertRedirect(route('admin.users'))->assertSessionHasNoErrors();

        $admin = User::where('email', 'new.admin@cvsu.edu.ph')->sole();
        $this->assertFalse(Hash::check('cvsu-barg-password', $admin->password));
        $token = null;
        Notification::assertSentTo($admin, AccountCreatedNotification::class, function ($notification) use (&$token, $admin) {
            $this->assertStringContainsString('password/reset', $notification->toMail($admin)->actionUrl);

            return (bool) $token = $notification->token;
        });

        auth()->logout();
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $admin->email, 'password' => 'Mango-tree-42', 'password_confirmation' => 'Mango-tree-42',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Mango-tree-42', $admin->fresh()->password));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_failed_sign_ins_are_limited_per_address(): void
    {
        $user = $this->customer(['email' => 'student@cvsu.edu.ph', 'password' => Hash::make('Mango-tree-42')]);
        $signIn = fn (string $email, string $password, string $ip = '10.0.0.1') => $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/login', compact('email', 'password'));

        foreach (range(1, 49) as $i) {
            $signIn("nobody{$i}@cvsu.edu.ph", 'wrong')->assertSessionHasErrors(['email' => trans('auth.failed')]);
        }

        // A successful sign-in still works and does not start the count again.
        $signIn($user->email, 'Mango-tree-42');
        $this->assertAuthenticatedAs($user);
        auth()->logout();

        $signIn('nobody50@cvsu.edu.ph', 'wrong');
        $signIn($user->email, 'Mango-tree-42')->assertSessionHasErrors('email');
        $this->assertStringContainsString('from your network', session('errors')->first('email'));
        $this->assertGuest();

        $signIn($user->email, 'Mango-tree-42', '10.0.0.2');
        $this->assertAuthenticatedAs($user);
        auth()->logout();

        $this->travel(11)->minutes();
        $signIn($user->email, 'Mango-tree-42');
        $this->assertAuthenticatedAs($user);
    }

    public function test_registrations_are_limited_per_address(): void
    {
        foreach (range(1, 60) as $i) {
            $this->post('/register', ['email' => 'x'])->assertSessionHasErrors('name');
        }

        $this->post('/register', ['name' => 'New Student', 'email' => 'new@cvsu.edu.ph', 'password' => 'Mango-tree-42', 'password_confirmation' => 'Mango-tree-42'])
            ->assertSessionHasErrors(['email' => 'Too many requests from your network. Please try again later.']);
        $this->assertDatabaseMissing('users', ['email' => 'new@cvsu.edu.ph']);
    }

    public function test_common_passwords_are_refused_everywhere(): void
    {
        $passes = fn (string $password) => validator(['p' => $password], ['p' => Password::defaults()])->passes();

        foreach (['password', 'Password123!', 'P@ssw0rd2026', 'qwertyuiop', '12345678', '987654321', 'aaaaaaaa', 'abababab', 'cvsu2026', 'iloveyou1', 'short1'] as $password) {
            $this->assertFalse($passes($password), $password);
        }

        foreach (['Mango-tree-42', 'passwordless-ferry', 'kape at pandesal', '20231045772', 'ñandú-libro'] as $password) {
            $this->assertTrue($passes($password), $password);
        }

        $common = ['password' => 'password', 'password_confirmation' => 'password'];
        $this->post('/register', $common + ['name' => 'New Student', 'email' => 'new@cvsu.edu.ph'])->assertSessionHasErrors('password');
        $this->post(route('password.update'), $common + ['token' => 'x', 'email' => 'a@cvsu.edu.ph'])->assertSessionHasErrors('password');
        $this->actingAs($this->customer(['password_set' => false]))->post('/password/set', $common)->assertSessionHasErrors('password');
        $this->actingAs($this->admin())->put(route('admin.profile.update'), $common + ['current_password' => 'password'])->assertSessionHasErrors('password');
    }

    public function test_the_reset_page_does_not_tell_which_accounts_exist(): void
    {
        $user = $this->customer();
        $answers = [];

        // The second request for the same account is held back, which must not show either.
        foreach ([$user->email, $user->email, 'nobody@cvsu.edu.ph'] as $email) {
            $this->from('/password/reset')->post(route('password.email'), ['email' => $email])->assertRedirect('/password/reset')->assertSessionHasNoErrors();
            $answers[] = session('status');
        }

        $this->assertCount(1, array_unique($answers));
        $this->get('/password/reset')->assertSee('If this e-mail address has an account');
        Notification::assertSentToTimes($user, ResetPassword::class, 1);

        foreach ([$user->email, 'nobody@cvsu.edu.ph'] as $email) {
            $this->post(route('password.update'), ['token' => 'x', 'email' => $email, 'password' => 'Mango-tree-42', 'password_confirmation' => 'Mango-tree-42'])
                ->assertSessionHasErrors(['email' => trans('passwords.token')]);
        }
    }

    public function test_pages_carry_the_security_headers(): void
    {
        foreach (['/', '/login', '/no-such-page'] as $url) {
            $this->get($url)->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy')->assertHeader('Permissions-Policy')->assertHeader('Content-Security-Policy')
                ->assertHeaderMissing('Strict-Transport-Security');
        }

        $this->app['env'] = 'production';
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_odd_addresses_do_not_break_a_page(): void
    {
        $this->actingAs($this->customer());

        foreach (['/shop?search[]=a&order[]=1&categories[]=1&sex[]=m&priceRange[]=0-50&only[][]=x', '/shop?only=stock', '/facilities/compare?ids[]=1',
            '/user/facilities?search[]=a&date[]=x', '/api/slots?date[]=2030-01-07', '/api/slots?date=abc', '/api/slots'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_google_login_checks_the_state_of_the_browser(): void
    {
        $user = $this->customer(['email' => 'student@cvsu.edu.ph']);

        // An answer that this browser did not ask for is refused.
        $this->get('/auth/google/callback?code=x&state=foreign')->assertRedirect(route('login'));
        $this->assertGuest();

        // Only user() is expected: stateless() would skip that check.
        Socialite::shouldReceive('driver->user')->andReturn((new GoogleUser)->map(['email' => $user->email, 'name' => $user->name]));
        $this->get('/auth/google/callback');
        $this->assertAuthenticatedAs($user);
    }
}
