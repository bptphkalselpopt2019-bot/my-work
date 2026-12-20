<?php

use App\Models\User;
use App\Support\PrivateFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('login page does not expose demo credentials', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('123456')
        ->assertDontSee('admin@admin.com /');
});

test('seeders no longer hardcode the shared demo password', function () {
    foreach ([
        'database/seeders/DatabaseSeeder.php',
        'database/seeders/IsoDemoSeeder.php',
    ] as $file) {
        expect(file_get_contents(base_path($file)))
            ->not->toContain("'password' => '123456'");
    }
});

test('forgot password returns the same generic message for known and unknown emails', function () {
    $known = User::factory()->create()->email;
    $generic = 'Jika alamat email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.';

    foreach ([$known, 'tidak-ada@example.test'] as $email) {
        $this->from('/forgot-password')
            ->post(route('password.email'), ['email' => $email])
            ->assertRedirect('/forgot-password')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', $generic);
    }
});

test('forgot password is throttled', function () {
    for ($i = 0; $i < 6; $i++) {
        $response = $this->from('/forgot-password')
            ->post(route('password.email'), ['email' => 'throttle@example.test']);
    }

    $response->assertStatus(429);
});

test('deactivated users lose their session on the next request', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('invalidate sessions removes other sessions and remember tokens', function () {
    $user = User::factory()->create();
    $oldToken = Str::random(60);
    $user->setRememberToken($oldToken);
    $user->save();

    DB::table('sessions')->insert([
        ['id' => 'keep-me', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()],
        ['id' => 'revoke-me', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()],
    ]);

    $user->invalidateSessions('keep-me');

    expect(DB::table('sessions')->where('user_id', $user->id)->pluck('id')->all())
        ->toBe(['keep-me']);
    expect($user->refresh()->getRememberToken())->not->toBe($oldToken);
});

test('private file route requires a signature and an active session', function () {
    Storage::disk('local')->put('commodities/911d-test.txt', 'private-content');

    $user = User::factory()->create();
    $url = PrivateFile::url('commodities/911d-test.txt');

    $this->get($url)->assertRedirect(route('login'));

    $this->actingAs($user)
        ->get('/private-file?path=commodities/911d-test.txt')
        ->assertForbidden();

    $this->actingAs($user)
        ->get($url)
        ->assertOk()
        ->assertStreamedContent('private-content')
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('private file helper rejects traversal and unexpected directories', function () {
    expect(fn () => PrivateFile::url('../.env'))->toThrow(NotFoundHttpException::class);
    expect(fn () => PrivateFile::url('.env'))->toThrow(NotFoundHttpException::class);
    expect(fn () => PrivateFile::url('iso-17025/secret.pdf'))->toThrow(NotFoundHttpException::class);
});

test('baseline security headers are present', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy');
});

afterEach(function () {
    Storage::disk('local')->delete('commodities/911d-test.txt');
});
