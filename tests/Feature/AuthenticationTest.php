<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_are_displayed(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('auth.login');
        $this->get('/register')->assertOk()->assertViewIs('auth.register');
    }

    public function test_user_can_login_and_is_redirected_to_admin(): void
    {
        $user = User::factory()->create(['email' => 'test@example.com', 'password' => Hash::make('password')]);

        $this->post('/login', ['email' => 'test@example.com', 'password' => 'password'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => '', 'password' => ''])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'メールアドレスを入力してください',
                'password' => 'パスワードを入力してください',
            ]);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        User::factory()->create(['email' => 'test@example.com', 'password' => Hash::make('password')]);

        $this->from('/login')
            ->post('/login', ['email' => 'test@example.com', 'password' => 'wrong-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません']);

        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_attempts_per_minute(): void
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
                ->assertRedirect();
        }

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertStatus(429);
    }

    public function test_user_can_register_and_is_redirected_to_admin(): void
    {
        $this->post('/register', [
            'name' => 'New Admin',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect('/admin');

        $user = User::where('email', 'new@example.com')->sole();
        $this->assertSame('New Admin', $user->name);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_rejects_invalid_input_with_japanese_messages(): void
    {
        $this->from('/register')
            ->post('/register', ['name' => '', 'email' => '', 'password' => ''])
            ->assertRedirect('/register')
            ->assertSessionHasErrors([
                'name' => 'お名前を入力してください',
                'email' => 'メールアドレスを入力してください',
                'password' => 'パスワードを入力してください',
            ]);

        $this->from('/register')
            ->post('/register', [
                'name' => 'New Admin',
                'email' => 'invalid',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors([
                'email' => 'メールアドレスはメール形式で入力してください',
                'password' => 'パスワードは8文字以上で入力してください',
            ]);

        $this->from('/register')
            ->post('/register', [
                'name' => 'New Admin',
                'email' => 'new@example.com',
                'password' => 'password',
                'password_confirmation' => 'different',
            ])
            ->assertSessionHasErrors(['password' => 'パスワードと一致しません']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_user_can_logout_and_is_redirected_to_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
