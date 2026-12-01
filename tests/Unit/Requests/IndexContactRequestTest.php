<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\IndexContactRequest;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Tests\TestCase;

class IndexContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): ValidationValidator
    {
        $request = new IndexContactRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    public function test_accepts_keyword_gender_category_and_date(): void
    {
        $category = Category::factory()->create();

        $validator = $this->validate([
            'keyword' => '山田',
            'gender' => '1',
            'category_id' => (string) $category->id,
            'date' => '2026-11-29',
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_accepts_empty_filters_and_gender_zero_for_all(): void
    {
        $this->assertTrue($this->validate([])->passes());
        $this->assertTrue($this->validate(['gender' => '0'])->passes());
    }

    public function test_rejects_invalid_gender(): void
    {
        foreach (['4', '-1', 'male'] as $gender) {
            $errors = $this->validate(['gender' => $gender])->errors();

            $this->assertSame('性別の値が不正です', $errors->first('gender'), $gender);
        }
    }

    public function test_rejects_nonexistent_category_and_invalid_date(): void
    {
        $validator = $this->validate(['category_id' => '9999', 'date' => 'not-a-date']);

        $this->assertSame('選択されたカテゴリーが存在しません', $validator->errors()->first('category_id'));
        $this->assertTrue($validator->errors()->has('date'));
    }
}
