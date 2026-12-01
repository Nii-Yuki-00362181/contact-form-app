<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreTagRequest;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Tests\TestCase;

class StoreTagRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): ValidationValidator
    {
        $request = new StoreTagRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    public function test_accepts_new_tag_name_up_to_50_characters(): void
    {
        $this->assertTrue($this->validate(['name' => '新機能の要望'])->passes());
        $this->assertTrue($this->validate(['name' => str_repeat('あ', 50)])->passes());
    }

    public function test_rejects_empty_name(): void
    {
        $errors = $this->validate(['name' => ''])->errors();

        $this->assertSame('タグ名を入力してください', $errors->first('name'));
    }

    public function test_rejects_name_longer_than_50_characters(): void
    {
        $errors = $this->validate(['name' => str_repeat('あ', 51)])->errors();

        $this->assertSame('タグ名は50文字以内で入力してください', $errors->first('name'));
    }

    public function test_rejects_duplicate_name(): void
    {
        Tag::factory()->create(['name' => '質問']);

        $errors = $this->validate(['name' => '質問'])->errors();

        $this->assertSame('そのタグ名は既に使用されています', $errors->first('name'));
    }
}
