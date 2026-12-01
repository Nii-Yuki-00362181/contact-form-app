<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_FOUND = ['error' => 'お問い合わせが見つかりませんでした。'];

    private const CONTACT_STRUCTURE = [
        'id',
        'category' => ['id', 'content'],
        'first_name',
        'last_name',
        'gender',
        'email',
        'tel',
        'address',
        'building',
        'detail',
        'tags' => [['id', 'name']],
        'created_at',
        'updated_at',
    ];

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => '山田',
            'last_name' => '太郎',
            'gender' => 1,
            'email' => 'yamada@example.com',
            'tel' => '08012345678',
            'address' => '東京都渋谷区千駄ヶ谷1-2-3',
            'building' => '千駄ヶ谷マンション101',
            'category_id' => Category::factory()->create()->id,
            'detail' => '届いた商品が注文した商品ではありませんでした。',
            'tag_ids' => Tag::factory()->count(2)->create()->pluck('id')->all(),
        ], $overrides);
    }

    private function createContactWithTag(array $attributes = []): Contact
    {
        $contact = Contact::factory()->create($attributes);
        $contact->tags()->attach(Tag::factory()->create());

        return $contact;
    }

    public function test_index_returns_contacts_as_json_with_pagination_meta(): void
    {
        $this->createContactWithTag();

        $this->getJson('/api/v1/contacts')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [self::CONTACT_STRUCTURE],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
                'links',
            ])
            ->assertJsonMissingPath('data.0.gender_label')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_index_paginates_with_per_page_and_page(): void
    {
        Contact::factory()->count(5)->create();

        $this->getJson('/api/v1/contacts?per_page=2&page=3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 3)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5);
    }

    public function test_index_uses_twenty_per_page_by_default(): void
    {
        Contact::factory()->count(21)->create();

        $this->getJson('/api/v1/contacts')
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.last_page', 2);
    }

    public function test_index_lists_newest_first(): void
    {
        $older = Contact::factory()->create(['created_at' => now()->subDay()]);
        $newer = Contact::factory()->create(['created_at' => now()]);

        $this->getJson('/api/v1/contacts')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id);
    }

    public function test_index_filters_by_search_conditions(): void
    {
        $category = Category::factory()->create();
        $target = Contact::factory()->create([
            'first_name' => '山田',
            'email' => 'yamada@example.com',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-11-01 10:00:00',
        ]);
        Contact::factory()->create(['first_name' => '佐藤', 'email' => 'sato@example.com', 'gender' => 2]);

        $this->getJson('/api/v1/contacts?keyword=yamada')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id);
        $this->getJson('/api/v1/contacts?gender=2')
            ->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/contacts?keyword=山田&gender=1&category_id={$category->id}&date=2026-11-01")
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $target->id);
    }

    public function test_index_returns_422_for_invalid_parameters(): void
    {
        $this->getJson('/api/v1/contacts?gender=0&category_id=9999&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gender', 'category_id', 'per_page'])
            ->assertJsonPath('errors.gender.0', '性別の値が不正です')
            ->assertJsonPath('errors.category_id.0', '選択されたカテゴリーが存在しません');
    }

    public function test_index_returns_json_even_without_accept_header(): void
    {
        $this->get('/api/v1/contacts?gender=9')
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['gender']]);
    }

    public function test_show_returns_contact_with_category_and_tags(): void
    {
        $contact = $this->createContactWithTag();

        $this->getJson("/api/v1/contacts/{$contact->id}")
            ->assertOk()
            ->assertJsonStructure(['data' => self::CONTACT_STRUCTURE])
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.category.id', $contact->category_id)
            ->assertJsonPath('data.tags.0.id', $contact->tags->first()->id);
    }

    public function test_show_returns_404_json_for_missing_contact(): void
    {
        $this->getJson('/api/v1/contacts/9999')
            ->assertNotFound()
            ->assertExactJson(self::NOT_FOUND);
    }

    public function test_store_creates_contact_with_tags_and_returns_201(): void
    {
        $payload = $this->validPayload();

        $response = $this->postJson('/api/v1/contacts', $payload);

        $response->assertCreated()
            ->assertJsonStructure(['data' => self::CONTACT_STRUCTURE])
            ->assertJsonPath('data.first_name', '山田')
            ->assertJsonPath('data.category.id', $payload['category_id'])
            ->assertJsonCount(2, 'data.tags');

        $contactId = $response->json('data.id');
        $this->assertDatabaseHas('contacts', ['id' => $contactId, 'email' => 'yamada@example.com', 'tel' => '08012345678']);
        foreach ($payload['tag_ids'] as $tagId) {
            $this->assertDatabaseHas('contact_tag', ['contact_id' => $contactId, 'tag_id' => $tagId]);
        }
    }

    public function test_store_returns_422_with_japanese_messages(): void
    {
        $this->postJson('/api/v1/contacts', ['tel' => '080-1234-5678'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.first_name.0', '姓を入力してください')
            ->assertJsonPath('errors.last_name.0', '名を入力してください')
            ->assertJsonPath('errors.tel.0', '電話番号はハイフンなしの10〜11桁で入力してください')
            ->assertJsonPath('errors.detail.0', 'お問い合わせ内容を入力してください');

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_update_updates_contact_and_syncs_tags(): void
    {
        $contact = $this->createContactWithTag();
        $oldTagId = $contact->tags->first()->id;
        $payload = $this->validPayload(['first_name' => '佐藤', 'gender' => 3]);

        $this->putJson("/api/v1/contacts/{$contact->id}", $payload)
            ->assertOk()
            ->assertJsonPath('data.id', $contact->id)
            ->assertJsonPath('data.first_name', '佐藤')
            ->assertJsonPath('data.gender', 3)
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('contacts', ['id' => $contact->id, 'first_name' => '佐藤', 'category_id' => $payload['category_id']]);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id, 'tag_id' => $oldTagId]);
        $this->assertEqualsCanonicalizing($payload['tag_ids'], $contact->tags()->pluck('tags.id')->all());
    }

    public function test_update_returns_404_json_for_missing_contact(): void
    {
        $this->putJson('/api/v1/contacts/9999', $this->validPayload())
            ->assertNotFound()
            ->assertExactJson(self::NOT_FOUND);
    }

    public function test_update_returns_422_for_invalid_input(): void
    {
        $contact = Contact::factory()->create(['first_name' => '山田']);

        $this->putJson("/api/v1/contacts/{$contact->id}", $this->validPayload(['first_name' => '', 'gender' => 9]))
            ->assertUnprocessable()
            ->assertJsonPath('errors.first_name.0', '姓を入力してください')
            ->assertJsonPath('errors.gender.0', '性別の値が不正です');

        $this->assertSame('山田', $contact->fresh()->first_name);
    }

    public function test_destroy_deletes_contact_and_returns_204(): void
    {
        $contact = $this->createContactWithTag();

        $this->deleteJson("/api/v1/contacts/{$contact->id}")
            ->assertNoContent();

        $this->assertModelMissing($contact);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
    }

    public function test_destroy_returns_404_json_for_missing_contact(): void
    {
        $this->deleteJson('/api/v1/contacts/9999')
            ->assertNotFound()
            ->assertExactJson(self::NOT_FOUND);
    }
}
