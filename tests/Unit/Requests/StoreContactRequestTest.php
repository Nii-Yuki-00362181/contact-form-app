<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreContactRequest;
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
            'gender' => '1',
            'email' => 'test@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション101',
            'category_id' => (string) Category::factory()->create()->id,
            'detail' => '届いた商品が注文した商品ではありませんでした。',
            'tag_ids' => Tag::factory()->count(2)->create()->pluck('id')->map(fn (int $id) => (string) $id)->all(),
        ], $overrides);
    }

    public function test_accepts_all_required_fields_and_tags(): void
    {
        $this->assertTrue($this->validate($this->validData())->passes());
    }

    public function test_accepts_ten_digit_tel_without_building_and_tags(): void
    {
        $data = $this->validData(['tel' => '0312345678']);
        unset($data['building'], $data['tag_ids']);

        $this->assertTrue($this->validate($data)->passes());
    }

    public function test_rejects_missing_required_fields_with_japanese_messages(): void
    {
        $errors = $this->validate([])->errors();

        $this->assertSame('姓を入力してください', $errors->first('first_name'));
        $this->assertSame('名を入力してください', $errors->first('last_name'));
        $this->assertSame('性別を選択してください', $errors->first('gender'));
        $this->assertSame('メールアドレスを入力してください', $errors->first('email'));
        $this->assertSame('電話番号を入力してください', $errors->first('tel'));
        $this->assertSame('住所を入力してください', $errors->first('address'));
        $this->assertSame('お問い合わせの種類を選択してください', $errors->first('category_id'));
        $this->assertSame('お問い合わせ内容を入力してください', $errors->first('detail'));
    }

    public function test_rejects_invalid_tel_format(): void
    {
        foreach (['080-1234-5678', '080123456', '080123456789', 'abcdefghijk'] as $tel) {
            $errors = $this->validate($this->validData(['tel' => $tel]))->errors();

            $this->assertSame('電話番号はハイフンなしの10〜11桁で入力してください', $errors->first('tel'), $tel);
        }
    }

    public function test_rejects_invalid_email_format(): void
    {
        $errors = $this->validate($this->validData(['email' => 'invalid-email']))->errors();

        $this->assertSame('メールアドレスはメール形式で入力してください', $errors->first('email'));
    }

    public function test_rejects_detail_longer_than_120_characters(): void
    {
        $this->assertTrue($this->validate($this->validData(['detail' => str_repeat('あ', 120)]))->passes());

        $errors = $this->validate($this->validData(['detail' => str_repeat('あ', 121)]))->errors();

        $this->assertSame('お問い合わせ内容は120文字以内で入力してください', $errors->first('detail'));
    }

    public function test_rejects_invalid_gender_category_and_tags(): void
    {
        $errors = $this->validate($this->validData([
            'gender' => '4',
            'category_id' => '9999',
            'tag_ids' => ['9999'],
        ]))->errors();

        $this->assertSame('性別の値が不正です', $errors->first('gender'));
        $this->assertSame('選択されたカテゴリーが存在しません', $errors->first('category_id'));
        $this->assertSame('選択されたタグが存在しません', $errors->first('tag_ids.0'));
    }
}
