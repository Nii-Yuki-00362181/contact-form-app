<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\ExportContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Tests\TestCase;

class ExportContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): ValidationValidator
    {
        $request = new ExportContactRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    public function test_accepts_valid_filters(): void
    {
        $category = Category::factory()->create();

        $validator = $this->validate([
            'keyword' => 'example.com',
            'gender' => '2',
            'category_id' => (string) $category->id,
            'date' => '2026-11-29',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_accepts_no_filters(): void
    {
        $this->assertTrue($this->validate([])->passes());
    }

    public function test_rejects_invalid_gender(): void
    {
        $errors = $this->validate(['gender' => '9'])->errors();

        $this->assertSame('性別の値が不正です', $errors->first('gender'));
    }

    public function test_rejects_nonexistent_category_id(): void
    {
        $errors = $this->validate(['category_id' => '9999'])->errors();

        $this->assertSame('選択されたカテゴリーが存在しません', $errors->first('category_id'));
    }
}
