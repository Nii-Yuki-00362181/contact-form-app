<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Tests\TestCase;

class RegisterRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): ValidationValidator
    {
        $request = new RegisterRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    public function test_accepts_valid_registration_input(): void
    {
        $validator = $this->validate([
            'name' => 'Test User',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_rejects_missing_fields_with_japanese_messages(): void
    {
        $errors = $this->validate([])->errors();

        $this->assertSame('お名前を入力してください', $errors->first('name'));
        $this->assertSame('メールアドレスを入力してください', $errors->first('email'));
        $this->assertSame('パスワードを入力してください', $errors->first('password'));
    }

    public function test_rejects_invalid_email_short_password_and_mismatched_confirmation(): void
    {
        $this->assertSame(
            'メールアドレスはメール形式で入力してください',
            $this->validate(['email' => 'invalid'])->errors()->first('email')
        );
        $this->assertSame(
            'パスワードは8文字以上で入力してください',
            $this->validate(['password' => 'short', 'password_confirmation' => 'short'])->errors()->first('password')
        );
        $this->assertSame(
            'パスワードと一致しません',
            $this->validate(['password' => 'password', 'password_confirmation' => 'different'])->errors()->first('password')
        );
    }

    public function test_rejects_already_registered_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->assertTrue($this->validate(['email' => 'taken@example.com'])->errors()->has('email'));
    }
}
