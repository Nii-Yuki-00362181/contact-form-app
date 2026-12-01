<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private Tag $questionTag;

    private Tag $requestTag;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::factory()->create(['content' => '商品の交換について']);
        $this->questionTag = Tag::factory()->create(['name' => '質問']);
        $this->requestTag = Tag::factory()->create(['name' => '要望']);
    }

    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => '1',
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション101',
            'category_id' => (string) $this->category->id,
            'tag_ids' => [(string) $this->questionTag->id, (string) $this->requestTag->id],
            'detail' => '届いた商品が注文した商品ではありませんでした。',
        ], $overrides);
    }

    public function test_contact_form_page_displays_categories_and_tags(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('contact.index')
            ->assertViewHas('categories', fn ($categories) => $categories->contains($this->category))
            ->assertViewHas('tags', fn ($tags) => $tags->count() === 2)
            ->assertSee('商品の交換について')
            ->assertSee('質問')
            ->assertSee('要望');
    }

    public function test_thanks_page_is_displayed(): void
    {
        $this->get('/thanks')->assertOk()->assertViewIs('contact.thanks');
    }

    public function test_confirm_page_displays_input_values(): void
    {
        $response = $this->post('/contacts/confirm', $this->validInput());

        $response->assertOk()
            ->assertViewIs('contact.confirm')
            ->assertViewHas('category', fn (Category $category) => $category->is($this->category))
            ->assertViewHas('tags', fn ($tags) => $tags->count() === 2)
            ->assertSee('山田')
            ->assertSee('太郎')
            ->assertSee('男性')
            ->assertSee('yamada@example.com')
            ->assertSee('08012345678')
            ->assertSee('商品の交換について')
            ->assertSee('質問')
            ->assertSee('届いた商品が注文した商品ではありませんでした。');
    }

    public function test_confirm_redirects_back_with_errors_when_input_is_invalid(): void
    {
        $response = $this->from('/')->post('/contacts/confirm', []);

        $response->assertRedirect('/')
            ->assertSessionHasErrors([
                'first_name' => '姓を入力してください',
                'last_name' => '名を入力してください',
                'gender' => '性別を選択してください',
                'email' => 'メールアドレスを入力してください',
                'tel' => '電話番号を入力してください',
                'address' => '住所を入力してください',
                'category_id' => 'お問い合わせの種類を選択してください',
                'detail' => 'お問い合わせ内容を入力してください',
            ]);
    }

    public function test_confirm_rejects_invalid_formats(): void
    {
        $response = $this->from('/')->post('/contacts/confirm', $this->validInput([
            'email' => 'invalid',
            'tel' => '080-1234-5678',
            'detail' => str_repeat('あ', 121),
        ]));

        $response->assertRedirect('/')
            ->assertSessionHasErrors([
                'email' => 'メールアドレスはメール形式で入力してください',
                'tel' => '電話番号はハイフンなしの10〜11桁で入力してください',
                'detail' => 'お問い合わせ内容は120文字以内で入力してください',
            ]);
    }

    public function test_store_saves_contact_with_tags_and_redirects_to_thanks(): void
    {
        $response = $this->post('/contacts', $this->validInput());

        $response->assertRedirect('/thanks');

        $contact = Contact::sole();
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'category_id' => $this->category->id,
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'building' => '千駄ヶ谷マンション101',
        ]);
        $this->assertDatabaseHas('contact_tag', ['contact_id' => $contact->id, 'tag_id' => $this->questionTag->id]);
        $this->assertDatabaseHas('contact_tag', ['contact_id' => $contact->id, 'tag_id' => $this->requestTag->id]);
    }

    public function test_store_saves_contact_without_tags(): void
    {
        $input = $this->validInput(['building' => '']);
        unset($input['tag_ids']);

        $this->post('/contacts', $input)->assertRedirect('/thanks');

        $this->assertNull(Contact::sole()->building);
        $this->assertDatabaseCount('contact_tag', 0);
    }

    public function test_store_redirects_back_with_errors_when_input_is_invalid(): void
    {
        $response = $this->from('/')->post('/contacts', $this->validInput(['first_name' => '', 'tag_ids' => ['9999']]));

        $response->assertRedirect('/')
            ->assertSessionHasErrors([
                'first_name' => '姓を入力してください',
                'tag_ids.0' => '選択されたタグが存在しません',
            ]);
        $this->assertDatabaseCount('contacts', 0);
    }
}
