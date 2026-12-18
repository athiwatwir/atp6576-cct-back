<?php

use App\Models\Role;
use App\Models\User;
use App\Services\Mail\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(function () {
    foreach (['admin', 'staff', 'student'] as $name) {
        Role::query()->create([
            'name' => $name,
            'display_name' => ucfirst($name),
        ]);
    }
});

function createResetUser(string $role, array $overrides = []): User
{
    $user = User::query()->create(array_merge([
        'name' => 'Test User',
        'email' => "{$role}@example.com",
        'password' => Hash::make('password'),
        'status' => 'active',
    ], $overrides));

    $user->roles()->attach(Role::query()->where('name', $role)->firstOrFail());

    return $user;
}

it('shows the forgot password page', function () {
    $this->get(route('password.request'))->assertOk();
});

it('sends a reset link email to backend users', function () {
    $user = createResetUser('admin', ['email' => 'admin@example.com']);

    $this->mock(MailService::class, function ($mock) use ($user) {
        $mock->shouldReceive('sendStaffForgotPassword')
            ->once()
            ->withArgs(function ($to, $url, $minutes) use ($user) {
                return $to->is($user)
                    && str_contains($url, '/reset-password/')
                    && $minutes === 60;
            });
    });

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'admin@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status');
});

it('does not email students from the admin forgot password form', function () {
    createResetUser('student', ['email' => 'student@example.com']);

    $this->mock(MailService::class, function ($mock) {
        $mock->shouldNotReceive('sendStaffForgotPassword');
    });

    $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'student@example.com'])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status');
});

it('resets the password with a valid token', function () {
    $user = createResetUser('staff', ['email' => 'staff@example.com']);
    $token = Password::broker('users')->createToken($user);

    $this->post(route('password.store'), [
        'token' => $token,
        'email' => 'staff@example.com',
        'password' => 'NewPass123!',
        'password_confirmation' => 'NewPass123!',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('status');

    expect(Hash::check('NewPass123!', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid reset token', function () {
    createResetUser('admin', ['email' => 'admin@example.com']);

    $this->from(route('password.reset', ['token' => 'bad-token']))
        ->post(route('password.store'), [
            'token' => 'bad-token',
            'email' => 'admin@example.com',
            'password' => 'NewPass123!',
            'password_confirmation' => 'NewPass123!',
        ])
        ->assertSessionHasErrors('email');
});
