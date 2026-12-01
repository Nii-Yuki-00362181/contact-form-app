<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class AdminContactTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function contactIdsOn(string $uri): array
    {
        return $this->actingAs($this->user)
            ->get($uri)
            ->assertOk()
            ->viewData('contacts')
            ->pluck('id')
            ->all();
    }

    public function test_contacts_are_paginated_by_seven(): void
    {
        Contact::factory()->count(10)->create();

        $response = $this->actingAs($this->user)->get('/admin');

        $response->assertOk()->assertViewHas('contacts', function (LengthAwarePaginator $contacts) {
            return $contacts->count() === 7 && $contacts->total() === 10 && $contacts->lastPage() === 2;
        });

        $secondPage = $this->contactIdsOn('/admin?page=2');
        $this->assertCount(3, $secondPage);
        $this->assertEmpty(array_intersect($secondPage, $response->viewData('contacts')->pluck('id')->all()));
    }

    public function test_contacts_are_listed_newest_first(): void
    {
        $older = Contact::factory()->create(['created_at' => now()->subDay()]);
        $newer = Contact::factory()->create(['created_at' => now()]);

        $this->assertSame([$newer->id, $older->id], $this->contactIdsOn('/admin'));
    }

    public function test_search_by_keyword_matches_name_and_email_partially(): void
    {
        $yamada = Contact::factory()->create(['first_name' => '山田', 'last_name' => '太郎', 'email' => 'taro@example.com']);
        $sato = Contact::factory()->create(['first_name' => '佐藤', 'last_name' => '花子', 'email' => 'hanako@test.jp']);

        $this->assertSame([$yamada->id], $this->contactIdsOn('/admin?keyword=山'));
        $this->assertSame([$yamada->id], $this->contactIdsOn('/admin?keyword=太郎'));
        $this->assertSame([$sato->id], $this->contactIdsOn('/admin?keyword=test.jp'));
    }

    public function test_search_by_gender(): void
    {
        $male = Contact::factory()->create(['gender' => 1]);
        $female = Contact::factory()->create(['gender' => 2]);

        $this->assertSame([$female->id], $this->contactIdsOn('/admin?gender=2'));
        $this->assertEqualsCanonicalizing([$male->id, $female->id], $this->contactIdsOn('/admin?gender=0'));
    }

    public function test_search_by_category(): void
    {
        $category = Category::factory()->create();
        $target = Contact::factory()->create(['category_id' => $category->id]);
        Contact::factory()->create(['category_id' => Category::factory()->create()->id]);

        $this->assertSame([$target->id], $this->contactIdsOn("/admin?category_id={$category->id}"));
    }

    public function test_search_by_date(): void
    {
        $target = Contact::factory()->create(['created_at' => '2026-11-01 10:00:00']);
        Contact::factory()->create(['created_at' => '2026-11-02 10:00:00']);

        $this->assertSame([$target->id], $this->contactIdsOn('/admin?date=2026-11-01'));
    }

    public function test_search_with_all_conditions_at_once(): void
    {
        $category = Category::factory()->create();
        $attributes = [
            'first_name' => '山田',
            'email' => 'yamada@example.com',
            'gender' => 1,
            'category_id' => $category->id,
            'created_at' => '2026-11-01 10:00:00',
        ];
        $target = Contact::factory()->create($attributes);
        Contact::factory()->create(array_merge($attributes, ['gender' => 2]));
        Contact::factory()->create(array_merge($attributes, ['created_at' => '2026-11-03 10:00:00']));
        Contact::factory()->create(array_merge($attributes, ['first_name' => '佐藤', 'email' => 'sato@example.com']));

        $ids = $this->contactIdsOn("/admin?keyword=山田&gender=1&category_id={$category->id}&date=2026-11-01");

        $this->assertSame([$target->id], $ids);
    }

    public function test_search_rejects_invalid_gender_and_category(): void
    {
        $this->actingAs($this->user)
            ->from('/admin')
            ->get('/admin?gender=9&category_id=9999')
            ->assertRedirect('/admin')
            ->assertSessionHasErrors([
                'gender' => '性別の値が不正です',
                'category_id' => '選択されたカテゴリーが存在しません',
            ]);
    }

    public function test_show_displays_contact_detail_with_category(): void
    {
        $category = Category::factory()->create(['content' => 'ショップへのお問い合わせ']);
        $contact = Contact::factory()->create(['category_id' => $category->id, 'email' => 'detail@example.com']);
        $contact->tags()->attach(Tag::factory()->create(['name' => 'ご意見']));

        $response = $this->actingAs($this->user)->get("/admin/contacts/{$contact->id}");

        $response->assertOk()
            ->assertViewIs('admin.show')
            ->assertViewHas('contact', function (Contact $viewContact) use ($contact) {
                return $viewContact->is($contact)
                    && $viewContact->relationLoaded('category')
                    && $viewContact->relationLoaded('tags');
            })
            ->assertSee('ショップへのお問い合わせ')
            ->assertSee('ご意見')
            ->assertSee('detail@example.com');
    }

    public function test_show_returns_404_for_missing_contact(): void
    {
        $this->actingAs($this->user)->get('/admin/contacts/9999')->assertNotFound();
    }

    public function test_destroy_deletes_contact_and_redirects_to_admin(): void
    {
        $contact = Contact::factory()->create();
        $contact->tags()->attach(Tag::factory()->create());

        $this->actingAs($this->user)
            ->delete("/admin/contacts/{$contact->id}")
            ->assertRedirect('/admin');

        $this->assertModelMissing($contact);
        $this->assertDatabaseMissing('contact_tag', ['contact_id' => $contact->id]);
    }
}
