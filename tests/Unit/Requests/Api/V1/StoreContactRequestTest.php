<?php

namespace Tests\Unit\Requests\Api\V1;

use App\Http\Requests\Api\V1\StoreContactRequest;
use App\Http\Requests\Api\V1\UpdateContactRequest;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidationValidator;
use Tests\TestCase;

class StoreContactRequestTest extends TestCase
{
    use RefreshDatabase;

    private function validate(array $data): ValidationValidator
    {
        $request = new StoreContactRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'test@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => null,
            'category_id' => Category::factory()->create()->id,
            'detail' => '届いた商品が注文した商品ではありませんでした。',
            'tag_ids' => Tag::factory()->count(3)->create()->pluck('id')->all(),
        ], $overrides);
    }

    public function test_accepts_all_required_fields_and_tags(): void
    {
        $this->assertTrue($this->validate($this->validData())->passes());
    }

    public function test_rejects_missing_required_fields(): void
    {
        $errors = $this->validate([])->errors();

        foreach (['first_name', 'last_name', 'gender', 'email', 'tel', 'address', 'category_id', 'detail'] as $field) {
            $this->assertTrue($errors->has($field), $field);
        }
        $this->assertFalse($errors->has('building'));
        $this->assertFalse($errors->has('tag_ids'));
    }

    public function test_rejects_invalid_values_with_japanese_messages(): void
    {
        $errors = $this->validate($this->validData([
            'gender' => 5,
            'email' => 'not-an-email',
            'tel' => '090-1234-5678',
            'category_id' => 9999,
            'detail' => str_repeat('あ', 121),
            'tag_ids' => [9999],
        ]))->errors();

        $this->assertSame('性別の値が不正です', $errors->first('gender'));
        $this->assertSame('メールアドレスはメール形式で入力してください', $errors->first('email'));
        $this->assertSame('電話番号はハイフンなしの10〜11桁で入力してください', $errors->first('tel'));
        $this->assertSame('選択されたカテゴリーが存在しません', $errors->first('category_id'));
        $this->assertSame('お問い合わせ内容は120文字以内で入力してください', $errors->first('detail'));
        $this->assertSame('選択されたタグが存在しません', $errors->first('tag_ids.0'));
    }

    public function test_rejects_non_array_tag_ids_and_non_string_fields(): void
    {
        $errors = $this->validate($this->validData([
            'first_name' => ['山田'],
            'tel' => 8012345678,
            'tag_ids' => 'not-array',
        ]))->errors();

        $this->assertTrue($errors->has('first_name'));
        $this->assertTrue($errors->has('tel'));
        $this->assertSame('選択されたタグが存在しません', $errors->first('tag_ids'));
    }

    public function test_update_request_uses_same_rules_as_store_request(): void
    {
        $this->assertSame((new StoreContactRequest)->rules(), (new UpdateContactRequest)->rules());
    }
}
