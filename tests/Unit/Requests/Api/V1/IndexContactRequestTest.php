<?php

namespace Tests\Unit\Requests\Api\V1;

use App\Http\Requests\Api\V1\IndexContactRequest;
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

    public function test_accepts_keyword_gender_category_date_page_and_per_page(): void
    {
        $category = Category::factory()->create();

        $validator = $this->validate([
            'keyword' => '山田',
            'gender' => 3,
            'category_id' => $category->id,
            'date' => '2026-11-29',
            'page' => 2,
            'per_page' => 100,
        ]);

        $this->assertTrue($validator->passes());
    }

    public function test_rejects_gender_outside_one_to_three(): void
    {
        foreach ([0, 4, 'male'] as $gender) {
            $errors = $this->validate(['gender' => $gender])->errors();

            $this->assertSame('性別の値が不正です', $errors->first('gender'), (string) $gender);
        }
    }

    public function test_rejects_nonexistent_category_and_invalid_date(): void
    {
        $errors = $this->validate(['category_id' => 9999, 'date' => '2026-13-45'])->errors();

        $this->assertSame('選択されたカテゴリーが存在しません', $errors->first('category_id'));
        $this->assertTrue($errors->has('date'));
    }

    public function test_rejects_out_of_range_page_and_per_page(): void
    {
        foreach ([0, 101, 'ten'] as $perPage) {
            $this->assertTrue($this->validate(['per_page' => $perPage])->errors()->has('per_page'), (string) $perPage);
        }

        $this->assertTrue($this->validate(['page' => 0])->errors()->has('page'));
    }

    public function test_rejects_keyword_longer_than_255_characters(): void
    {
        $this->assertTrue($this->validate(['keyword' => str_repeat('a', 256)])->errors()->has('keyword'));
    }
}
